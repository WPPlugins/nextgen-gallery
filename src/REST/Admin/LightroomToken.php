<?php

namespace Imagely\NGG\REST\Admin;

use Imagely\NGG\Lightroom\API;
use Imagely\NGG\Lightroom\Controller;

/**
 * Reads and regenerates the current user's Lightroom access token, so sites without a local
 * password (SSO, 2FA) can still connect Lightroom.
 */
class LightroomToken extends \WP_REST_Controller {

	public function __construct() {
		$this->namespace = 'imagely/v1';
		$this->rest_base = 'lightroom-token';
	}

	public function register_routes() {
		\register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			[
				[
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => [ $this, 'get_token' ],
					'permission_callback' => [ $this, 'permissions_check' ],
				],
				[
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => [ $this, 'regenerate_token' ],
					'permission_callback' => [ $this, 'permissions_check' ],
				],
			]
		);
	}

	/**
	 * Lightroom publishing needs this capability, so the token is useless without it.
	 */
	public function permissions_check( $request ) {
		return current_user_can( 'NextGEN Manage gallery' ); // phpcs:ignore WordPress.WP.Capabilities.Unknown
	}

	public function get_token( $request ) {
		return new \WP_REST_Response(
			[ 'token' => (string) get_user_meta( get_current_user_id(), 'nextgen_api_token', true ) ]
		);
	}

	public function regenerate_token( $request ) {
		class_exists( Controller::class ); // API lives in Controller.php, which the autoloader only finds by this name.

		return new \WP_REST_Response( [ 'token' => API::regenerate_token( get_current_user_id() ) ] );
	}
}
