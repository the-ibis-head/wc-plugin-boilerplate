<?php
/**
 * REST API module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Modules;

use ThothProcess\Contracts\ModuleInterface;
use ThothProcess\Plugin;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin's REST API routes.
 */
final class Rest implements ModuleInterface {

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register REST routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			'wc-plugin-boilerplate/v1',
			'/status',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_status' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Return plugin status information.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return WP_REST_Response
	 */
	public function get_status( WP_REST_Request $request ): WP_REST_Response { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		return rest_ensure_response(
			array(
				'plugin'  => 'wc-plugin-boilerplate',
				'version' => WC_PLUGIN_BOILERPLATE_VERSION,
				'modules' => array_keys( Plugin::modules() ),
			)
		);
	}
}
