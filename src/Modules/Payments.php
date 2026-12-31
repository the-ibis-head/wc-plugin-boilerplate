<?php
/**
 * Payments module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Modules;

use ThothProcess\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Registers payment gateway hooks.
 */
final class Payments implements ModuleInterface {

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateways' ) );
	}

	/**
	 * Add custom payment gateways to WooCommerce.
	 *
	 * @param array<int, string> $gateways Registered gateway class names.
	 * @return array<int, string>
	 */
	public function register_gateways( $gateways ): array {
		$gateways = is_array( $gateways ) ? $gateways : array();

		/**
		 * Filter the custom gateways added by WC Plugin Boilerplate.
		 *
		 * @param array $custom_gateways Gateway class names.
		 */
		$custom_gateways = (array) apply_filters( 'wc_plugin_boilerplate_payment_gateways', array() );

		return array_merge( $gateways, $custom_gateways );
	}
}
