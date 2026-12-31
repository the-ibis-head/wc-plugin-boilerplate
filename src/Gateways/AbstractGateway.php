<?php
/**
 * Shared base class for payment gateways.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Gateways;

use WC_Order;
use WC_Payment_Gateway;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Provides shared settings, API, logging, refund, and webhook handling.
 */
abstract class AbstractGateway extends WC_Payment_Gateway {

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->has_fields         = false;
		$this->method_title       = $this->get_default_title();
		$this->method_description = $this->get_default_description();

		$this->init_form_fields();
		$this->init_settings();

		$this->enabled     = $this->get_setting( 'enabled', 'no' );
		$this->title       = $this->get_setting( 'title', $this->get_default_title() );
		$this->description = $this->get_setting( 'description', $this->get_default_description() );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'save_settings' ) );
		add_action( 'woocommerce_api_' . $this->id, array( $this, 'handle_webhook' ) );
	}

	/**
	 * Default admin title for the gateway.
	 *
	 * @return string
	 */
	protected function get_default_title(): string {
		return __( 'Payment Gateway', 'wc-plugin-boilerplate' );
	}

	/**
	 * Default admin description for the gateway.
	 *
	 * @return string
	 */
	protected function get_default_description(): string {
		return '';
	}

	/**
	 * Register the shared gateway settings fields.
	 */
	public function init_form_fields(): void {
		$this->form_fields = array(
			'enabled'        => array(
				'title'   => __( 'Enable/Disable', 'wc-plugin-boilerplate' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable this gateway', 'wc-plugin-boilerplate' ),
				'default' => 'no',
			),
			'title'          => array(
				'title'       => __( 'Title', 'wc-plugin-boilerplate' ),
				'type'        => 'text',
				'description' => __( 'Title shown to customers during checkout.', 'wc-plugin-boilerplate' ),
				'default'     => $this->get_default_title(),
				'desc_tip'    => true,
			),
			'description'    => array(
				'title'       => __( 'Description', 'wc-plugin-boilerplate' ),
				'type'        => 'textarea',
				'description' => __( 'Description shown to customers during checkout.', 'wc-plugin-boilerplate' ),
				'default'     => $this->get_default_description(),
			),
			'testmode'       => array(
				'title'       => __( 'Test mode', 'wc-plugin-boilerplate' ),
				'type'        => 'checkbox',
				'label'       => __( 'Enable test mode', 'wc-plugin-boilerplate' ),
				'description' => __( 'In test mode, API requests are simulated and no live payment is made.', 'wc-plugin-boilerplate' ),
				'default'     => 'no',
				'desc_tip'    => true,
			),
			'api_key'        => array(
				'title'       => __( 'API key', 'wc-plugin-boilerplate' ),
				'type'        => 'text',
				'description' => __( 'Public API key supplied by the payment provider.', 'wc-plugin-boilerplate' ),
				'default'     => '',
			),
			'api_secret'     => array(
				'title'       => __( 'API secret', 'wc-plugin-boilerplate' ),
				'type'        => 'password',
				'description' => __( 'Private API secret supplied by the payment provider.', 'wc-plugin-boilerplate' ),
				'default'     => '',
			),
			'webhook_secret' => array(
				'title'       => __( 'Webhook secret', 'wc-plugin-boilerplate' ),
				'type'        => 'password',
				'description' => __( 'Secret used to verify incoming webhook signatures.', 'wc-plugin-boilerplate' ),
				'default'     => '',
			),
			'debug_log'      => array(
				'title'   => __( 'Debug log', 'wc-plugin-boilerplate' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable logging', 'wc-plugin-boilerplate' ),
				'default' => 'no',
			),
		);
	}

	/**
	 * Save gateway settings from the WooCommerce settings screen.
	 */
	public function save_settings(): void {
		$this->process_admin_options();
	}

	/**
	 * Get a string gateway setting.
	 *
	 * @param string $key      Setting key.
	 * @param string $fallback Fallback value.
	 * @return string
	 */
	protected function get_setting( string $key, string $fallback = '' ): string {
		$value = $this->get_option( $key, $fallback );

		return is_scalar( $value ) ? (string) $value : $fallback;
	}

	/**
	 * Whether test mode is enabled.
	 *
	 * @return bool
	 */
	public function is_test_mode(): bool {
		return 'yes' === $this->get_setting( 'testmode', 'no' );
	}

	/**
	 * Whether the gateway is available at checkout.
	 *
	 * @return bool
	 */
	public function is_available(): bool {
		if ( ! parent::is_available() || 'yes' !== $this->enabled ) {
			return false;
		}

		if ( $this->is_test_mode() ) {
			return true;
		}

		return '' !== $this->get_setting( 'api_key' ) && '' !== $this->get_setting( 'api_secret' );
	}

	/**
	 * Process a payment for an order.
	 *
	 * @param int $order_id Order ID.
	 * @return array{result: string, redirect?: string}
	 */
	public function process_payment( $order_id ): array {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order ) {
			wc_add_notice( __( 'Unable to locate the order for payment.', 'wc-plugin-boilerplate' ), 'error' );

			return array( 'result' => 'failure' );
		}

		return $this->process_order( $order );
	}

	/**
	 * Process a refund for an order.
	 *
	 * @param int         $order_id Order ID.
	 * @param float|null  $amount   Refund amount.
	 * @param string|null $reason   Refund reason.
	 * @return bool|WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof WC_Order ) {
			return new WP_Error( 'wc_plugin_boilerplate_invalid_order', __( 'Unable to locate the order for refund.', 'wc-plugin-boilerplate' ) );
		}

		if ( ! $this->supports( 'refunds' ) ) {
			return new WP_Error( 'wc_plugin_boilerplate_refund_unsupported', __( 'This gateway does not support refunds.', 'wc-plugin-boilerplate' ) );
		}

		$refund_amount = null === $amount ? (float) $order->get_total() : (float) $amount;

		if ( $refund_amount <= 0 ) {
			return new WP_Error( 'wc_plugin_boilerplate_invalid_refund_amount', __( 'The refund amount must be greater than zero.', 'wc-plugin-boilerplate' ) );
		}

		return $this->refund_order( $order, $refund_amount, (string) $reason );
	}

	/**
	 * Mark an order as paid.
	 *
	 * @param WC_Order $order          Order.
	 * @param string   $transaction_id Provider transaction ID.
	 * @param string   $note           Optional order note.
	 */
	protected function complete_payment( WC_Order $order, string $transaction_id, string $note = '' ): void {
		$order->payment_complete( $transaction_id );

		if ( '' !== $note ) {
			$order->add_order_note( $note );
		}

		if ( function_exists( 'WC' ) && WC()->cart ) {
			WC()->cart->empty_cart();
		}
	}

	/**
	 * Mark an order as failed and record a safe note.
	 *
	 * @param WC_Order $order   Order.
	 * @param string   $message Human-readable failure message.
	 */
	protected function fail_payment( WC_Order $order, string $message ): void {
		$order->update_status( 'failed', $message );
	}

	/**
	 * Handle an incoming gateway webhook request.
	 */
	public function handle_webhook(): void {
		$payload   = (string) file_get_contents( 'php://input' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads the raw HTTP request body.
		$signature = isset( $_SERVER['HTTP_X_WCPB_SIGNATURE'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['HTTP_X_WCPB_SIGNATURE'] ) ) : '';

		$result = $this->process_webhook( $payload, $signature );

		wp_send_json( $result['body'], $result['status'] );
	}

	/**
	 * Validate and process a webhook payload.
	 *
	 * @param string $payload   Raw JSON payload.
	 * @param string $signature HMAC-SHA256 signature from the X-WCPB-Signature header.
	 * @return array{status: int, body: array<string, mixed>}
	 */
	public function process_webhook( string $payload, string $signature ): array {
		$secret = $this->get_setting( 'webhook_secret' );

		if ( '' === $secret ) {
			return array(
				'status' => 400,
				'body'   => array( 'error' => __( 'Webhook secret is not configured.', 'wc-plugin-boilerplate' ) ),
			);
		}

		$expected = hash_hmac( 'sha256', $payload, $secret );

		if ( '' === $signature || ! hash_equals( $expected, $signature ) ) {
			$this->log( 'warning', 'Rejected webhook with an invalid signature.' );

			return array(
				'status' => 401,
				'body'   => array( 'error' => __( 'Invalid webhook signature.', 'wc-plugin-boilerplate' ) ),
			);
		}

		$data = json_decode( $payload, true );

		if ( ! is_array( $data ) ) {
			return array(
				'status' => 400,
				'body'   => array( 'error' => __( 'Invalid webhook payload.', 'wc-plugin-boilerplate' ) ),
			);
		}

		$event = isset( $data['event'] ) && is_string( $data['event'] ) ? $data['event'] : '';

		if ( 'payment.succeeded' !== $event ) {
			return array(
				'status' => 200,
				'body'   => array(
					'received' => true,
					'ignored'  => true,
				),
			);
		}

		$order_id       = isset( $data['order_id'] ) ? absint( $data['order_id'] ) : 0;
		$transaction_id = isset( $data['transaction_id'] ) && is_string( $data['transaction_id'] ) ? $data['transaction_id'] : '';
		$order          = $order_id > 0 ? wc_get_order( $order_id ) : false;

		if ( ! $order instanceof WC_Order ) {
			return array(
				'status' => 404,
				'body'   => array( 'error' => __( 'Order not found.', 'wc-plugin-boilerplate' ) ),
			);
		}

		if ( '' === $transaction_id ) {
			return array(
				'status' => 400,
				'body'   => array( 'error' => __( 'Missing transaction ID.', 'wc-plugin-boilerplate' ) ),
			);
		}

		if ( isset( $data['amount'] ) && is_numeric( $data['amount'] ) && abs( (float) $data['amount'] - (float) $order->get_total() ) > 0.0001 ) {
			return array(
				'status' => 400,
				'body'   => array( 'error' => __( 'Webhook amount does not match the order total.', 'wc-plugin-boilerplate' ) ),
			);
		}

		if ( isset( $data['currency'] ) && is_string( $data['currency'] ) && strtoupper( $data['currency'] ) !== strtoupper( $order->get_currency() ) ) {
			return array(
				'status' => 400,
				'body'   => array( 'error' => __( 'Webhook currency does not match the order currency.', 'wc-plugin-boilerplate' ) ),
			);
		}

		if ( $order->is_paid() && $order->get_transaction_id() === $transaction_id ) {
			return array(
				'status' => 200,
				'body'   => array(
					'received'  => true,
					'duplicate' => true,
				),
			);
		}

		$this->complete_payment(
			$order,
			$transaction_id,
			sprintf(
				/* translators: %s: transaction ID. */
				__( 'Payment confirmed via webhook. Transaction ID: %s', 'wc-plugin-boilerplate' ),
				$transaction_id
			)
		);

		return array(
			'status' => 200,
			'body'   => array( 'received' => true ),
		);
	}

	/**
	 * Log a message through the WooCommerce logger when debug logging is enabled.
	 *
	 * @param string               $level   Log level.
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Context.
	 */
	public function log( string $level, string $message, array $context = array() ): void {
		if ( 'yes' !== $this->get_setting( 'debug_log', 'no' ) || ! function_exists( 'wc_get_logger' ) ) {
			return;
		}

		$context['source'] = $this->id;
		$context           = $this->redact_secrets( $context );

		wc_get_logger()->log( $level, $message, $context );
	}

	/**
	 * Redact sensitive values from log context.
	 *
	 * @param array<string, mixed> $context Context.
	 * @return array<string, mixed>
	 */
	protected function redact_secrets( array $context ): array {
		foreach ( $context as $key => $value ) {
			if ( is_array( $value ) ) {
				$context[ $key ] = $this->redact_secrets( $value );
				continue;
			}

			if ( preg_match( '/secret|password|token|api_key|authorization/i', (string) $key ) ) {
				$context[ $key ] = '[redacted]';
			}
		}

		return $context;
	}

	/**
	 * Process an order payment.
	 *
	 * @param WC_Order $order Order.
	 * @return array{result: string, redirect?: string}
	 */
	abstract protected function process_order( WC_Order $order ): array;

	/**
	 * Refund an order.
	 *
	 * @param WC_Order $order  Order.
	 * @param float    $amount Refund amount.
	 * @param string   $reason Refund reason.
	 * @return bool|WP_Error
	 */
	protected function refund_order( WC_Order $order, float $amount, string $reason ) {
		return new WP_Error( 'wc_plugin_boilerplate_refund_unsupported', __( 'This gateway does not support refunds.', 'wc-plugin-boilerplate' ) );
	}
}
