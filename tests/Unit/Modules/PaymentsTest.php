<?php
/**
 * Tests for the Payments module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit\Modules;

use ThothProcess\Gateways\Blocks\ExampleGatewayBlocks;
use ThothProcess\Gateways\ExampleGateway;
use ThothProcess\Modules\Payments;
use WP_UnitTestCase;

/**
 * Covers gateway registration, validation, and Blocks hook registration.
 */
final class PaymentsTest extends WP_UnitTestCase {

	/**
	 * The example gateway is registered by default.
	 */
	public function test_register_gateways_adds_example_gateway(): void {
		$payments = new Payments();
		$gateways = $payments->register_gateways( array() );

		$this->assertContains( ExampleGateway::class, $gateways );
	}

	/**
	 * The gateways filter can add extra gateways.
	 */
	public function test_register_gateways_accepts_filtered_gateways(): void {
		$callback = static function (): array {
			return array( ExampleGateway::class );
		};
		add_filter( 'wc_plugin_boilerplate_payment_gateways', $callback );

		$payments = new Payments();
		$gateways = $payments->register_gateways( array( 'WC_Gateway_Cheque' ) );

		remove_filter( 'wc_plugin_boilerplate_payment_gateways', $callback );

		$this->assertSame( array( 'WC_Gateway_Cheque', ExampleGateway::class ), $gateways );
	}

	/**
	 * Invalid or non-gateway classes are ignored.
	 */
	public function test_register_gateways_ignores_invalid_classes(): void {
		$callback = static function (): array {
			return array( 'Missing_Gateway_Class', \stdClass::class, ExampleGateway::class );
		};
		add_filter( 'wc_plugin_boilerplate_payment_gateways', $callback );

		$payments = new Payments();
		$gateways = $payments->register_gateways( array() );

		remove_filter( 'wc_plugin_boilerplate_payment_gateways', $callback );

		$this->assertSame( array( ExampleGateway::class ), $gateways );
	}

	/**
	 * Blocks payment method registration is hooked when WooCommerce Blocks is available.
	 */
	public function test_register_hooks_blocks_integration_when_available(): void {
		$payments = new Payments();
		$payments->register();

		if ( class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			$this->assertNotFalse( has_action( 'woocommerce_blocks_payment_method_type_registration', array( $payments, 'register_payment_method_types' ) ) );
		} else {
			$this->assertFalse( has_action( 'woocommerce_blocks_payment_method_type_registration', array( $payments, 'register_payment_method_types' ) ) );
		}
	}

	/**
	 * The Blocks integration can be instantiated.
	 */
	public function test_blocks_integration_class_exists(): void {
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			$this->markTestSkipped( 'WooCommerce Blocks is not available.' );
		}

		$this->assertTrue( class_exists( ExampleGatewayBlocks::class ) );
	}
}
