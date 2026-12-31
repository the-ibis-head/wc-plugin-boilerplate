<?php
/**
 * Pricing module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Modules;

use ThothProcess\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Registers pricing-related WooCommerce hooks.
 */
final class Pricing implements ModuleInterface {

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_cart_pricing' ), 20 );
	}

	/**
	 * Apply custom pricing to the cart.
	 *
	 * @param object $cart WooCommerce cart object.
	 */
	public function apply_cart_pricing( $cart ): void {
		if ( ! is_object( $cart ) ) {
			return;
		}

		do_action( 'wc_plugin_boilerplate_pricing_calculate', $cart );
	}
}
