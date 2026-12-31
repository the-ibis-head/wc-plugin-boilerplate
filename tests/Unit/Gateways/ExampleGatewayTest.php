<?php
/**
 * Tests for the example payment gateway.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit\Gateways;

use ThothProcess\Gateways\Blocks\ExampleGatewayBlocks;
use ThothProcess\Gateways\ExampleGateway;
use ThothProcess\Modules\Payments;
use ThothProcess\Tests\Support\GatewayTestCase;
use WC_Order;
use WP_Error;

/**
 * Covers registration, settings, payment processing, refunds, webhooks, logging, and Blocks integration.
 */
final class ExampleGatewayTest extends GatewayTestCase {

	/**
	 * The Payments module registers the example gateway.
	 */
	public function test_gateway_is_registered_by_payments_module(): void {
		$payments = new Payments();
		$gateways = $payments->register_gateways( array() );

		$this->assertContains( ExampleGateway::class, $gateways );
		$this->assertTrue( is_subclass_of( ExampleGateway::class, \WC_Payment_Gateway::class ) );
	}

	/**
	 * Shared settings fields are defined.
	 */
	public function test_form_fields_are_registered(): void {
		$gateway = $this->create_gateway();

		$this->assertSame( ExampleGateway::ID, $gateway->id );
		$this->assertSame( 'Example Gateway', $gateway->method_title );

		foreach ( array( 'enabled', 'title', 'description', 'testmode', 'api_key', 'api_secret', 'webhook_secret', 'debug_log' ) as $key ) {
			$this->assertArrayHasKey( $key, $gateway->form_fields );
		}
	}

	/**
	 * Gateway availability requires enabled status and credentials when not in test mode.
	 */
	public function test_is_available_checks_enabled_and_credentials(): void {
		$gateway = $this->create_gateway( array( 'testmode' => 'no' ) );
		$this->assertTrue( $gateway->is_available() );

		$gateway = $this->create_gateway(
			array(
				'testmode' => 'no',
				'api_key'  => '',
			)
		);
		$this->assertFalse( $gateway->is_available() );

		$gateway = $this->create_gateway( array( 'enabled' => 'no' ) );
		$this->assertFalse( $gateway->is_available() );
	}

	/**
	 * Test mode completes a payment without an HTTP request and empties the cart.
	 */
	public function test_process_payment_in_test_mode_completes_order(): void {
		$gateway = $this->create_gateway();
		$order   = $this->create_order( 10.00 );
		$result  = $gateway->process_payment( $order->get_id() );

		$this->assertSame( 'success', $result['result'] );
		$this->assertArrayHasKey( 'redirect', $result );

		$reloaded = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $reloaded );
		$this->assertTrue( $reloaded->is_paid() );
		$this->assertSame( 'test_' . $order->get_id(), $reloaded->get_transaction_id() );
		$this->assertSame( 'processing', $reloaded->get_status() );
	}

	/**
	 * A successful live API response stores the provider transaction ID.
	 */
	public function test_process_payment_with_api_success(): void {
		$this->mock_http_response( 200, array( 'transaction_id' => 'txn_live_123' ) );
		$gateway = $this->create_gateway( array( 'testmode' => 'no' ) );
		$order   = $this->create_order( 25.00 );
		$result  = $gateway->process_payment( $order->get_id() );

		$this->assertSame( 'success', $result['result'] );

		$reloaded = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $reloaded );
		$this->assertTrue( $reloaded->is_paid() );
		$this->assertSame( 'txn_live_123', $reloaded->get_transaction_id() );
	}

	/**
	 * A failed API response marks the order failed and adds a note.
	 */
	public function test_process_payment_with_api_failure(): void {
		$this->mock_http_response( 500, array( 'error' => 'Server error' ) );
		$gateway = $this->create_gateway( array( 'testmode' => 'no' ) );
		$order   = $this->create_order( 25.00 );
		$result  = $gateway->process_payment( $order->get_id() );

		$this->assertSame( 'failure', $result['result'] );

		$reloaded = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $reloaded );
		$this->assertSame( 'failed', $reloaded->get_status() );
		$this->assertSame( '', $reloaded->get_transaction_id() );

		$notes = wc_get_order_notes( array( 'order_id' => $order->get_id() ) );
		$this->assertNotEmpty( $notes );
		$this->assertStringContainsString( 'HTTP 500', implode( "\n", wp_list_pluck( $notes, 'content' ) ) );
	}

	/**
	 * A WP_Error from the HTTP API also fails safely.
	 */
	public function test_process_payment_with_http_error(): void {
		add_filter(
			'pre_http_request',
			static function () {
				return new WP_Error( 'http_request_failed', 'Connection failed' );
			},
			10,
			3
		);

		$gateway = $this->create_gateway( array( 'testmode' => 'no' ) );
		$order   = $this->create_order( 25.00 );
		$result  = $gateway->process_payment( $order->get_id() );

		$this->assertSame( 'failure', $result['result'] );
	}

	/**
	 * Test-mode refunds add an order note and return true.
	 */
	public function test_refund_in_test_mode(): void {
		$gateway = $this->create_gateway();
		$order   = $this->create_order( 10.00 );
		$order->payment_complete( 'test_refund_order' );
		$result = $gateway->process_refund( $order->get_id(), 5.00, 'Customer request' );

		$this->assertTrue( $result );
		$this->assertStringContainsString( 'Test refund', wc_get_order_notes( array( 'order_id' => $order->get_id() ) )[0]->content );
	}

	/**
	 * Webhooks with invalid signatures are rejected.
	 */
	public function test_webhook_rejects_invalid_signature(): void {
		$gateway = $this->create_gateway();
		$payload = (string) wp_json_encode(
			array(
				'event'          => 'payment.succeeded',
				'order_id'       => 1,
				'transaction_id' => 'txn_1',
			)
		);
		$result  = $gateway->process_webhook( $payload, 'invalid' );

		$this->assertSame( 401, $result['status'] );
		$this->assertSame( 'Invalid webhook signature.', $result['body']['error'] );
	}

	/**
	 * Valid webhooks complete the order and are idempotent.
	 */
	public function test_webhook_completes_order_and_is_idempotent(): void {
		$gateway   = $this->create_gateway();
		$order     = $this->create_order( 12.50 );
		$payload   = (string) wp_json_encode(
			array(
				'event'          => 'payment.succeeded',
				'order_id'       => $order->get_id(),
				'transaction_id' => 'txn_webhook_123',
				'amount'         => 12.50,
				'currency'       => $order->get_currency(),
			)
		);
		$signature = $this->sign_webhook_payload( $payload );

		$result = $gateway->process_webhook( $payload, $signature );
		$this->assertSame( 200, $result['status'] );

		$reloaded = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $reloaded );
		$this->assertTrue( $reloaded->is_paid() );
		$this->assertSame( 'txn_webhook_123', $reloaded->get_transaction_id() );

		$second = $gateway->process_webhook( $payload, $signature );
		$this->assertSame( 200, $second['status'] );
		$this->assertTrue( $second['body']['duplicate'] );
	}

	/**
	 * Webhooks with a mismatched amount are rejected.
	 */
	public function test_webhook_rejects_mismatched_amount(): void {
		$gateway = $this->create_gateway();
		$order   = $this->create_order( 12.50 );
		$payload = (string) wp_json_encode(
			array(
				'event'          => 'payment.succeeded',
				'order_id'       => $order->get_id(),
				'transaction_id' => 'txn_webhook_bad_amount',
				'amount'         => 1.00,
				'currency'       => $order->get_currency(),
			)
		);

		$result = $gateway->process_webhook( $payload, $this->sign_webhook_payload( $payload ) );

		$this->assertSame( 400, $result['status'] );
		$this->assertSame( 'Webhook amount does not match the order total.', $result['body']['error'] );

		$reloaded = wc_get_order( $order->get_id() );
		$this->assertInstanceOf( WC_Order::class, $reloaded );
		$this->assertFalse( $reloaded->is_paid() );
	}

	/**
	 * Log context is redacted when logging is enabled.
	 */
	public function test_log_context_is_redacted(): void {
		$captured = array();
		add_filter(
			'woocommerce_logger_log_message',
			static function ( $message, $level, $context ) use ( &$captured ) {
				$captured = $context;

				return null;
			},
			10,
			3
		);

		$gateway = $this->create_gateway( array( 'debug_log' => 'yes' ) );
		$gateway->log(
			'info',
			'Test message',
			array(
				'api_secret' => 'super-secret',
				'order_id'   => 123,
			)
		);

		$this->assertSame( '[redacted]', $captured['api_secret'] );
		$this->assertSame( 123, $captured['order_id'] );
		$this->assertSame( ExampleGateway::ID, $captured['source'] );
	}

	/**
	 * The WooCommerce Blocks integration exposes the gateway name and data.
	 */
	public function test_blocks_integration_exposes_payment_method_data(): void {
		$this->update_gateway_settings(
			array(
				'title'       => 'Block Gateway Title',
				'description' => 'Block description',
			)
		);
		$integration = new ExampleGatewayBlocks();
		$integration->initialize();

		$this->assertSame( ExampleGateway::ID, $integration->get_name() );
		$this->assertTrue( $integration->is_active() );
		$this->assertSame( 'Block Gateway Title', $integration->get_payment_method_data()['title'] );
		$this->assertSame( 'Block description', $integration->get_payment_method_data()['description'] );
		$this->assertSame( array( 'products' ), $integration->get_payment_method_data()['supports'] );
	}
}
