<?php
/**
 * Tests for the Pricing module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit\Modules;

use ThothProcess\Modules\Pricing;
use WP_UnitTestCase;

/**
 * Covers pricing hooks and cart action behavior.
 */
final class PricingTest extends WP_UnitTestCase {

	/**
	 * Registering attaches the WooCommerce cart totals hook.
	 */
	public function test_register_attaches_hook(): void {
		$pricing = new Pricing();
		$pricing->register();

		$this->assertNotFalse( has_action( 'woocommerce_before_calculate_totals', array( $pricing, 'apply_cart_pricing' ) ) );
	}

	/**
	 * Applying pricing to a cart object fires the plugin action.
	 */
	public function test_apply_cart_pricing_fires_action(): void {
		$fired = 0;
		add_action(
			'wc_plugin_boilerplate_pricing_calculate',
			static function ( $cart ) use ( &$fired ): void {
				if ( is_object( $cart ) ) {
					++$fired;
				}
			},
			10,
			1
		);

		$pricing = new Pricing();
		$pricing->apply_cart_pricing( new \stdClass() );

		$this->assertSame( 1, $fired );
	}

	/**
	 * Non-object cart values are ignored.
	 */
	public function test_apply_cart_pricing_ignores_non_object(): void {
		$fired = 0;
		add_action(
			'wc_plugin_boilerplate_pricing_calculate',
			static function () use ( &$fired ): void {
				++$fired;
			}
		);

		$pricing = new Pricing();
		$pricing->apply_cart_pricing( 'not-an-object' );

		$this->assertSame( 0, $fired );
	}
}
