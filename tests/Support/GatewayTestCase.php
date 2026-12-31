<?php
/**
 * Shared helpers for payment gateway tests.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Support;

use ThothProcess\Gateways\ExampleGateway;
use WC_Order;
use WC_Product_Simple;
use WP_UnitTestCase;

defined( 'ABSPATH' ) || exit;

/**
 * Base test case for gateway tests.
 */
abstract class GatewayTestCase extends WP_UnitTestCase {

	/**
	 * Set up default gateway settings.
	 */
	protected function setUp(): void {
		parent::setUp();

		$this->update_gateway_settings();
	}

	/**
	 * Remove test hooks and settings.
	 */
	protected function tearDown(): void {
		delete_option( 'woocommerce_' . ExampleGateway::ID . '_settings' );
		remove_all_filters( 'pre_http_request' );
		remove_all_filters( 'woocommerce_logger_log_message' );

		parent::tearDown();
	}

	/**
	 * Update the example gateway settings option.
	 *
	 * @param array<string, string> $overrides Settings overrides.
	 */
	protected function update_gateway_settings( array $overrides = array() ): void {
		update_option(
			'woocommerce_' . ExampleGateway::ID . '_settings',
			array_merge(
				array(
					'enabled'        => 'yes',
					'title'          => 'Example Gateway',
					'description'    => 'Pay with Example Gateway.',
					'testmode'       => 'yes',
					'api_key'        => 'pk_test_123',
					'api_secret'     => 'sk_test_123',
					'webhook_secret' => 'whsec_test_123',
					'debug_log'      => 'no',
				),
				$overrides
			)
		);
	}

	/**
	 * Create a fresh gateway instance.
	 *
	 * @param array<string, string> $overrides Settings overrides.
	 * @return ExampleGateway
	 */
	protected function create_gateway( array $overrides = array() ): ExampleGateway {
		$this->update_gateway_settings( $overrides );

		return new ExampleGateway();
	}

	/**
	 * Create a pending order with a product line item.
	 *
	 * @param float $price Product price.
	 * @return WC_Order
	 */
	protected function create_order( float $price = 10.00 ): WC_Order {
		$product = new WC_Product_Simple();
		$product->set_name( 'Test product' );
		$product->set_regular_price( (string) $price );
		$product->set_status( 'publish' );
		$product->set_manage_stock( false );
		$product_id = $product->save();

		$order = wc_create_order();
		$this->assertInstanceOf( WC_Order::class, $order );

		$order->add_product( wc_get_product( $product_id ), 1 );
		$order->calculate_totals();
		$order->set_status( 'pending' );
		$order->save();

		return $order;
	}

	/**
	 * Mock WordPress HTTP requests for a test.
	 *
	 * @param int                  $status HTTP status code.
	 * @param array<string, mixed> $body   Decoded response body to encode as JSON.
	 */
	protected function mock_http_response( int $status = 200, array $body = array() ): void {
		add_filter(
			'pre_http_request',
			static function () use ( $status, $body ): array {
				return array(
					'headers'  => array(),
					'body'     => (string) wp_json_encode( $body ),
					'response' => array(
						'code'    => $status,
						'message' => 200 === $status ? 'OK' : 'Error',
					),
					'cookies'  => array(),
					'filename' => null,
				);
			},
			10,
			3
		);
	}

	/**
	 * Sign a webhook payload with the test webhook secret.
	 *
	 * @param string $payload JSON payload.
	 * @return string
	 */
	protected function sign_webhook_payload( string $payload ): string {
		return hash_hmac( 'sha256', $payload, 'whsec_test_123' );
	}
}
