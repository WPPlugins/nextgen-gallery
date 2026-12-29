<?php

namespace Imagely\NGG\DataStorage;

use Imagely\NGG\DataMappers\Image as ImageMapper;
use Imagely\NGG\DataStorage\Manager as StorageManager;
use Imagely\NGG\Util\Security;

/**
 * Checks whether the web server really blocks direct downloads of the image originals (#1288).
 *
 * The originals live under uploads/ngg-originals/<random key>/ and a "*_backup" file can still sit
 * in a gallery folder when the #1107 relocation could not move it. NextGEN protects both with
 * .htaccess rules, which Nginx, IIS and some Apache/LiteSpeed setups ignore. On those servers the
 * random key in the path is the only protection, and nothing told the site owner.
 *
 * Reading the server name is not enough: an Nginx site may already have the deny rule, and an
 * Apache host with AllowOverride None ignores the .htaccess. So the site asks itself for two small
 * test files, one in the originals folder and one named "*_backup" in a gallery folder, and looks
 * at what comes back. A control file next to each, which nothing blocks, has to come back first;
 * when it does not (the site cannot reach itself, the uploads URL points at a CDN), the result is
 * "unknown" and the server name decides.
 *
 * The test files are written under a random name and deleted at once. The originals test file sits
 * in the originals base, never under the random key, so the check can never disclose the key.
 */
class OriginalsAccessCheck {

	/**
	 * Option holding the last result. Not autoloaded: read on admin requests only.
	 */
	const OPTION = 'ngg_originals_access_check';

	/**
	 * Transient that keeps two admin requests from probing at the same time.
	 */
	const LOCK = 'ngg_originals_access_check_running';

	/**
	 * Notice name in the admin notification manager, also the key its dismissals are stored under.
	 */
	const NOTICE = 'ngg_originals_exposed';

	/**
	 * How long a result is trusted before an admin page load checks again, in seconds.
	 *
	 * A day, so a server rule added (or removed) shows up without anyone having to ask.
	 */
	const MAX_AGE = 86400;

	/**
	 * Per-request timeout of the self-requests, in seconds. Up to four requests run on one admin
	 * page load a day, so this is kept short.
	 */
	const TIMEOUT = 3;

	/**
	 * Prefix of the test files, so a leftover one is recognisable.
	 */
	const FILE_PREFIX = 'ngg-access-check-';

	/**
	 * Admin-post action that runs the check again on demand.
	 */
	const RECHECK_ACTION = 'ngg_originals_access_recheck';

	/**
	 * Results of one probe.
	 */
	const OPEN    = 'open';
	const BLOCKED = 'blocked';
	const UNKNOWN = 'unknown';
	const NONE    = 'none';

	/**
	 * Registers the hooks.
	 *
	 * @return void
	 */
	public static function register_hooks() {
		add_action( 'admin_init', [ self::class, 'maybe_run' ] );
		add_action( 'admin_post_' . self::RECHECK_ACTION, [ self::class, 'handle_recheck' ] );
	}

	/**
	 * Whether the current user may see the result and run the check.
	 *
	 * The fix is a server-configuration change, so this is the NextGEN settings capability.
	 *
	 * @return bool
	 */
	public static function current_user_can_manage() {
		return is_user_logged_in()
			&& ( Security::is_allowed( 'NextGEN Change options' ) || current_user_can( 'manage_options' ) );
	}

	/**
	 * Runs the check on a real admin page load when there is no recent result.
	 *
	 * @return void
	 */
	public static function maybe_run() {
		// Not on AJAX (admin_init runs there before WordPress knows who is calling), not from cron,
		// and not on admin-post.php, whose handlers redirect away (the Check again link runs the
		// check itself, so it would otherwise run twice).
		if ( wp_doing_ajax() || wp_doing_cron() || ( isset( $GLOBALS['pagenow'] ) && 'admin-post.php' === $GLOBALS['pagenow'] ) ) {
			return;
		}

		if ( ! self::current_user_can_manage() ) {
			return;
		}

		if ( ! self::is_stale( self::get_result() ) ) {
			return;
		}

		if ( false !== get_transient( self::LOCK ) ) {
			return;
		}

		set_transient( self::LOCK, 1, MINUTE_IN_SECONDS );

		try {
			self::run();
		} finally {
			delete_transient( self::LOCK );
		}
	}

	/**
	 * Runs the check again now, then goes back to the page the admin came from.
	 *
	 * @return void
	 */
	public static function handle_recheck() {
		if ( ! self::current_user_can_manage() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'nggallery' ), 403 );
		}

		check_admin_referer( self::RECHECK_ACTION );

		self::run();

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url() );
		exit;
	}

	/**
	 * URL of the "Check again" link.
	 *
	 * @return string
	 */
	public static function get_recheck_url() {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . self::RECHECK_ACTION ), self::RECHECK_ACTION );
	}

	/**
	 * The stored result, or an empty one when the check has not run.
	 *
	 * @return array{checked:int,server:string,originals:string,backups:string}
	 */
	public static function get_result() {
		$stored = get_option( self::OPTION, [] );
		$stored = is_array( $stored ) ? $stored : [];

		return [
			'checked'   => isset( $stored['checked'] ) ? (int) $stored['checked'] : 0,
			'server'    => isset( $stored['server'] ) ? (string) $stored['server'] : self::get_server(),
			'originals' => isset( $stored['originals'] ) ? (string) $stored['originals'] : self::NONE,
			'backups'   => isset( $stored['backups'] ) ? (string) $stored['backups'] : self::NONE,
		];
	}

	/**
	 * Whether a result is missing or too old to trust.
	 *
	 * @param array $result A get_result() array.
	 * @return bool
	 */
	public static function is_stale( array $result ) {
		$checked = isset( $result['checked'] ) ? (int) $result['checked'] : 0;

		return $checked <= 0 || ( time() - $checked ) >= self::MAX_AGE || $checked > time() + HOUR_IN_SECONDS;
	}

	/**
	 * The web server, from the globals WordPress sets in wp-includes/vars.php.
	 *
	 * LiteSpeed counts as Apache there, which is right for what this decides: both read .htaccess
	 * unless configured not to.
	 *
	 * @return string 'nginx', 'iis', 'apache' or 'other'.
	 */
	public static function get_server() {
		global $is_nginx, $is_iis7, $is_IIS, $is_apache; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- WordPress core global.

		if ( ! empty( $is_nginx ) ) {
			return 'nginx';
		}
		if ( ! empty( $is_iis7 ) || ! empty( $is_IIS ) ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.VariableNotSnakeCase -- WordPress core global.
			return 'iis';
		}
		if ( ! empty( $is_apache ) ) {
			return 'apache';
		}

		return 'other';
	}

	/**
	 * Runs both probes and stores the result.
	 *
	 * @return array The stored result.
	 */
	public static function run() {
		$before = self::get_exposure( self::get_result() );

		$result = [
			'checked'   => time(),
			'server'    => self::get_server(),
			'originals' => self::probe_originals(),
			'backups'   => self::probe_backups(),
		];

		update_option( self::OPTION, $result, false );

		// A notice dismissed for an earlier exposure comes back when the server goes from
		// blocking the originals to serving them, the same way WatermarkUploadFailed::record()
		// re-arms its notice on a new miss.
		$after = self::get_exposure( $result );
		if ( ( $after['originals'] && ! $before['originals'] ) || ( $after['backups'] && ! $before['backups'] ) ) {
			self::clear_dismissals();
		}

		return $result;
	}

	/**
	 * What a result means for the site owner.
	 *
	 * "unknown" counts as exposed only on Nginx and IIS: those never read .htaccess, while on
	 * Apache and LiteSpeed the rule NextGEN writes is in force unless the host turned it off.
	 *
	 * @param array $result A get_result() array.
	 * @return array{originals:bool,backups:bool,confirmed:bool}
	 */
	public static function get_exposure( array $result ) {
		$ignores_htaccess = in_array( isset( $result['server'] ) ? $result['server'] : '', [ 'nginx', 'iis' ], true );
		$exposed          = [];
		$confirmed        = false;

		foreach ( [ 'originals', 'backups' ] as $part ) {
			$state            = isset( $result[ $part ] ) ? $result[ $part ] : self::NONE;
			$exposed[ $part ] = self::OPEN === $state || ( self::UNKNOWN === $state && $ignores_htaccess );
			$confirmed        = $confirmed || self::OPEN === $state;
		}

		$exposed['confirmed'] = $confirmed;

		return $exposed;
	}

	/**
	 * Probes the originals base, uploads/ngg-originals/.
	 *
	 * @return string One of the probe results.
	 */
	protected static function probe_originals() {
		$storage = StorageManager::get_instance();
		$base    = $storage->get_originals_base();

		if ( empty( $base ) || ! @is_dir( $base ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			return self::NONE;
		}

		$uploads = wp_get_upload_dir();
		if ( empty( $uploads['basedir'] ) || empty( $uploads['baseurl'] ) ) {
			return self::UNKNOWN;
		}

		$basedir = untrailingslashit( wp_normalize_path( $uploads['basedir'] ) );
		$baseurl = untrailingslashit( $uploads['baseurl'] );

		// The originals base is built from the same basedir; if a filter moved one and not the
		// other, the URL below would not point at the folder being tested.
		if ( wp_normalize_path( $base ) !== $basedir . '/' . StorageManager::ORIGINALS_DIRNAME ) {
			return self::UNKNOWN;
		}

		$name = self::FILE_PREFIX . strtolower( wp_generate_password( 16, false ) );

		return self::probe(
			[
				'path' => $basedir . '/' . $name . '.txt',
				'url'  => $baseurl . '/' . $name . '.txt',
			],
			[
				'path' => $base . '/' . $name . '.txt',
				'url'  => $baseurl . '/' . StorageManager::ORIGINALS_DIRNAME . '/' . $name . '.txt',
			]
		);
	}

	/**
	 * Probes a "*_backup" file in a gallery folder.
	 *
	 * Uses the folder of the newest image whose published file is on disk, and that image's URL to
	 * know the folder's address. Newest first: an old row is the one most likely to point at a
	 * file that was deleted or moved by hand.
	 *
	 * @return string One of the probe results.
	 */
	protected static function probe_backups() {
		global $wpdb;

		$storage = StorageManager::get_instance();
		$mapper  = ImageMapper::get_instance();
		$table   = $wpdb->prefix . 'ngg_pictures';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Ids only, bounded; table name from $wpdb->prefix.
		$ids = $wpdb->get_col( "SELECT pid FROM {$table} ORDER BY pid DESC LIMIT 20" );

		foreach ( array_map( 'intval', (array) $ids ) as $pid ) {
			$image = $mapper->find( $pid );
			if ( ! $image ) {
				continue;
			}

			$file = $storage->get_image_abspath( $image, 'full', true );
			$url  = $storage->get_image_url( $image, 'full' );
			if ( empty( $file ) || empty( $url ) || ! @is_file( $file ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				continue;
			}

			$dir = dirname( wp_normalize_path( $file ) );
			if ( ! wp_is_writable( $dir ) ) {
				continue;
			}

			// The image URL minus its query string and file name is the folder's URL. The file name
			// must be the last path segment, or the URL is a router or CDN address that does not
			// map to this folder.
			$url_path = preg_replace( '/[?#].*$/', '', $url );
			if ( rawurldecode( basename( $url_path ) ) !== basename( $file ) ) {
				continue;
			}
			$dir_url = substr( $url_path, 0, strrpos( $url_path, '/' ) );
			$name    = self::FILE_PREFIX . strtolower( wp_generate_password( 16, false ) );

			return self::probe(
				[
					'path' => $dir . '/' . $name . '.txt',
					'url'  => $dir_url . '/' . $name . '.txt',
				],
				[
					'path' => $dir . '/' . $name . '.txt_backup',
					'url'  => $dir_url . '/' . $name . '.txt_backup',
				]
			);
		}

		return self::NONE;
	}

	/**
	 * Writes a control and a target file, asks the site for both, deletes both.
	 *
	 * @param array{path:string,url:string} $control A file nothing blocks.
	 * @param array{path:string,url:string} $target  The file that should be blocked.
	 * @return string One of the probe results.
	 */
	protected static function probe( array $control, array $target ) {
		$token = wp_generate_password( 32, false );

		try {
			// phpcs:disable WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			if ( false === @file_put_contents( $control['path'], $token ) || false === @file_put_contents( $target['path'], $token ) ) {
				return self::UNKNOWN;
			}
			// phpcs:enable WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents

			// Without the control coming back, a refused target says nothing: the request may never
			// have reached this site.
			if ( true !== self::fetch_matches( $control['url'], $token ) ) {
				return self::UNKNOWN;
			}

			$served = self::fetch_matches( $target['url'], $token );

			if ( null === $served ) {
				return self::UNKNOWN;
			}

			return $served ? self::OPEN : self::BLOCKED;
		} finally {
			foreach ( [ $control['path'], $target['path'] ] as $path ) {
				if ( @file_exists( $path ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
					wp_delete_file( $path );
				}
			}
		}
	}

	/**
	 * Requests a URL and compares the body with the token.
	 *
	 * @param string $url   URL on this site.
	 * @param string $token Expected body.
	 * @return bool|null True when served, false when refused or something else came back, null
	 *                   when the request failed.
	 */
	protected static function fetch_matches( $url, $token ) {
		$response = wp_safe_remote_get(
			$url,
			[
				'timeout'     => self::TIMEOUT,
				'redirection' => 2,
				// Same as core's own loopback checks: a self-signed certificate on the site's own
				// host is not a reason to report nothing.
				'sslverify'   => apply_filters( 'https_local_ssl_verify', false ),
				'headers'     => [ 'Cache-Control' => 'no-cache' ],
			]
		);

		if ( is_wp_error( $response ) ) {
			return null;
		}

		return 200 === (int) wp_remote_retrieve_response_code( $response )
			&& trim( (string) wp_remote_retrieve_body( $response ) ) === $token;
	}

	/**
	 * Shows the notice again to everyone who dismissed it.
	 *
	 * @return void
	 */
	public static function clear_dismissals() {
		$settings  = \Imagely\NGG\Settings\Settings::get_instance();
		$dismissed = $settings->get( 'dismissed_notifications', [] );

		if ( is_array( $dismissed ) && isset( $dismissed[ self::NOTICE ] ) ) {
			unset( $dismissed[ self::NOTICE ] );
			$settings->set( 'dismissed_notifications', $dismissed );
			$settings->save();
		}
	}

	/**
	 * URL path of the originals base, e.g. "/wp-content/uploads/ngg-originals/" or, on a
	 * multisite subsite, "/wp-content/uploads/sites/2/ngg-originals/".
	 *
	 * @return string
	 */
	public static function get_originals_url_path() {
		$uploads = wp_get_upload_dir();
		$path    = ! empty( $uploads['baseurl'] ) ? (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH ) : '/wp-content/uploads';

		return trailingslashit( untrailingslashit( $path ) ) . StorageManager::ORIGINALS_DIRNAME . '/';
	}
}
