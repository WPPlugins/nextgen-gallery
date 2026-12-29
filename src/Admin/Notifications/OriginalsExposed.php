<?php

namespace Imagely\NGG\Admin\Notifications;

use Imagely\NGG\DataStorage\Manager as StorageManager;
use Imagely\NGG\DataStorage\OriginalsAccessCheck;

/**
 * Tells the site owner when the web server does not block direct downloads of the image
 * originals, and gives the server rule that does (#1288).
 *
 * Driven by OriginalsAccessCheck. Shown until an admin dismisses it; a later check that finds the
 * originals served again shows it again.
 */
class OriginalsExposed {

	public function is_renderable() {
		if ( ! OriginalsAccessCheck::current_user_can_manage() ) {
			return false;
		}

		$exposure = OriginalsAccessCheck::get_exposure( OriginalsAccessCheck::get_result() );

		return $exposure['originals'] || $exposure['backups'];
	}

	public function is_dismissable() {
		return true;
	}

	public function get_css_class() {
		return 'error';
	}

	public function render() {
		$result   = OriginalsAccessCheck::get_result();
		$exposure = OriginalsAccessCheck::get_exposure( $result );
		$server   = $result['server'];

		$names = [
			'nginx'  => 'Nginx',
			'iis'    => 'IIS',
			'apache' => 'Apache / LiteSpeed',
			'other'  => __( 'this web server', 'nggallery' ),
		];
		$name  = isset( $names[ $server ] ) ? $names[ $server ] : $names['other'];

		$parts = [];
		if ( $exposure['originals'] ) {
			$parts[] = sprintf(
				/* translators: %s: URL path of the originals folder, e.g. /wp-content/uploads/ngg-originals/ */
				esc_html__( 'the full-size originals in %s', 'nggallery' ),
				'<code>' . esc_html( OriginalsAccessCheck::get_originals_url_path() ) . '</code>'
			);
		}
		if ( $exposure['backups'] ) {
			$parts[] = sprintf(
				/* translators: %s: the file-name ending "_backup" */
				esc_html__( 'original files ending in %s left in gallery folders', 'nggallery' ),
				'<code>_backup</code>'
			);
		}
		$what = implode( esc_html__( ' and ', 'nggallery' ), $parts );

		if ( $exposure['confirmed'] ) {
			$lead = sprintf(
				/* translators: 1: what is exposed, 2: web server name */
				esc_html__( 'NextGEN Gallery: your web server lets anyone download %1$s. NextGEN tested this with a request to your own site. %2$s does not apply the .htaccess rules NextGEN writes to block them.', 'nggallery' ),
				$what,
				esc_html( $name )
			);
		} else {
			$lead = sprintf(
				/* translators: 1: what may be exposed, 2: web server name */
				esc_html__( 'NextGEN Gallery: %2$s does not apply the .htaccess rules NextGEN writes, and NextGEN could not test your site (it could not reach itself), so %1$s may be downloadable by anyone.', 'nggallery' ),
				$what,
				esc_html( $name )
			);
		}

		$why = esc_html__( 'The originals are protected only by a random folder name. Anyone who learns the full path, for example from a server backup or a log, can download every full-size image, including the ones you sell. Add these rules to your server configuration:', 'nggallery' );

		$after = esc_html__( 'NextGEN Pro digital downloads and print-lab orders keep working with these rules in place: they read the files from disk.', 'nggallery' );

		return '<strong>' . $lead . '</strong><br />'
			. $why
			. '<code style="display:block;white-space:pre;overflow:auto;margin:6px 0;padding:6px 8px;">' . esc_html( self::get_rules( $server ) ) . '</code>'
			. $after . ' '
			. '<a href="' . esc_url( OriginalsAccessCheck::get_recheck_url() ) . '">' . esc_html__( 'Check again', 'nggallery' ) . '</a>';
	}

	/**
	 * Server rules that deny the originals base and every "*_backup" file.
	 *
	 * @param string $server Server from OriginalsAccessCheck::get_server().
	 * @return string
	 */
	public static function get_rules( $server ) {
		if ( 'nginx' === $server ) {
			// ^~ so no regex location (a static-file cache block, say) is tried for this folder.
			return 'location ^~ ' . OriginalsAccessCheck::get_originals_url_path() . " { deny all; }\n"
				. 'location ~ _backup$ { deny all; }';
		}

		if ( 'iis' === $server ) {
			// URL Rewrite, which WordPress on IIS already needs for permalinks. Goes in the
			// <rules> section of web.config, above the WordPress rule.
			return '<rule name="NextGEN Gallery originals" stopProcessing="true">' . "\n"
				. '  <match url="(^|/)' . StorageManager::ORIGINALS_DIRNAME . '/|_backup$" />' . "\n"
				. '  <action type="CustomResponse" statusCode="403" statusReason="Forbidden" statusDescription="Forbidden" />' . "\n"
				. '</rule>';
		}

		// Apache or LiteSpeed with .htaccess turned off (AllowOverride None), or an unknown server:
		// the same deny NextGEN writes to .htaccess, for the server or virtual-host configuration.
		return '<Directory "' . StorageManager::get_instance()->get_originals_base() . '">' . "\n"
			. "    Require all denied\n"
			. "</Directory>\n"
			. '<FilesMatch "_backup$">' . "\n"
			. "    Require all denied\n"
			. '</FilesMatch>';
	}
}
