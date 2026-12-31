<?php
/**
 * Example payment gateway.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Gateways;

use WC_Order;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * A copyable example WooCommerce payment gateway.
 */
final class ExampleGateway extends AbstractGateway {

	/**
	 * WooCommerce gateway ID.
	 */
	public const ID = 'wc_plugin_boilerplate_example';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id = self::ID;

		parent::__construct();

		$this->supports = array( 'products', 'refunds' );
	}

	/**
	 * Default admin title.
	 *
	 * @return string
	 */
	protected function get_default_title(): string {
		return __( 'Example Gateway', 'wc-plugin-boilerplate' );
	}

	/**
	 * Default admin description.
	 *
	 * @return string
	 */
	protected function get_default_description(): string {
		return __( 'An example payment gateway demonstrating the WC Plugin Boilerplate gateway layer.', 'wc-plugin-boilerplate' );
	}

	/**
	 * Process an order payment.
	 *
	 * @param WC_Order $order Order.
	 * @return array{result: string, redirect?: string}
	 */
	protected function process_order( WC_Order $order ): array {
		$payment = $this->request_payment( $order );

		if ( $payment instanceof WP_Error ) {
			$this->log(
				'error',
				'Payment request failed.',
				array(
					'order_id' => $order->get_id(),
					'error'    => $payment->get_error_message(),
				)
			);
			$this->fail_payment( $order, $payment->get_error_message() );

			return array( 'result' => 'failure' );
		}

		$transaction_id = isset( $payment['transaction_id'] ) && is_string( $payment['transaction_id'] ) ? $payment['transaction_id'] : '';

		if ( '' === $transaction_id ) {
			$message = __( 'The payment provider did not return a transaction ID.', 'wc-plugin-boilerplate' );
			$this->fail_payment( $order, $message );

			return array( 'result' => 'failure' );
		}

		$this->complete_payment(
			$order,
			$transaction_id,
			sprintf(
				/* translators: %s: transaction ID. */
				__( 'Payment completed via Example Gateway. Transaction ID: %s', 'wc-plugin-boilerplate' ),
				$transaction_id
			)
		);

		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}

	/**
	 * Request a payment from the provider.
	 *
	 * @param WC_Order $order Order.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function request_payment( WC_Order $order ) {
		if ( $this->is_test_mode() ) {
			return array( 'transaction_id' => 'test_' . $order->get_id() );
		}

		$response = wp_remote_post(
			$this->get_api_url( 'payments' ),
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->get_setting( 'api_secret' ),
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'amount'     => (float) $order->get_total(),
						'currency'   => $order->get_currency(),
						'order_id'   => $order->get_id(),
						'return_url' => $this->get_return_url( $order ),
					)
				),
			)
		);

		return $this->parse_api_response( $response );
	}

	/**
	 * Refund an order.
	 *
	 * @param WC_Order $order  Order.
	 * @param float    $amount Refund amount.
	 * @param string   $reason Refund reason.
	 * @return bool|WP_Error
	 */
	protected function refund_order( WC_Order $order, float $amount, string $reason ) {
		if ( $this->is_test_mode() ) {
			$order->add_order_note(
				sprintf(
					/* translators: 1: refund amount, 2: order ID. */
					__( 'Test refund of %1$s completed for order %2$d.', 'wc-plugin-boilerplate' ),
					wc_format_decimal( $amount ),
					$order->get_id()
				)
			);

			return true;
		}

		$response = wp_remote_post(
			$this->get_api_url( 'refunds' ),
			array(
				'timeout' => 30,
				'headers' => array(
					'Authorization' => 'Bearer ' . $this->get_setting( 'api_secret' ),
					'Content-Type'  => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'amount'         => $amount,
						'order_id'       => $order->get_id(),
						'transaction_id' => $order->get_transaction_id(),
						'reason'         => $reason,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );

		if ( $status_code < 200 || $status_code >= 300 ) {
			return new WP_Error( 'wc_plugin_boilerplate_refund_failed', __( 'The payment provider rejected the refund request.', 'wc-plugin-boilerplate' ) );
		}

		$order->add_order_note(
			sprintf(
				/* translators: 1: refund amount, 2: transaction ID. */
				__( 'Refund of %1$s completed. Original transaction ID: %2$s', 'wc-plugin-boilerplate' ),
				wc_format_decimal( $amount ),
				$order->get_transaction_id()
			)
		);

		return true;
	}

	/**
	 * Build the example provider API URL.
	 *
	 * @param string $endpoint Endpoint path.
	 * @return string
	 */
	protected function get_api_url( string $endpoint ): string {
		$base_url = (string) apply_filters( 'wc_plugin_boilerplate_example_api_base_url', 'https://api.example.com/v1/' );

		return rtrim( $base_url, '/' ) . '/' . ltrim( $endpoint, '/' );
	}

	/**
	 * Parse a provider HTTP response.
	 *
	 * @param array<string, mixed>|WP_Error $response HTTP response.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function parse_api_response( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );

		if ( $status_code < 200 || $status_code >= 300 ) {
			return new WP_Error(
				'wc_plugin_boilerplate_api_error',
				sprintf(
					/* translators: %d: HTTP status code. */
					__( 'The payment provider returned HTTP %d.', 'wc-plugin-boilerplate' ),
					$status_code
				)
			);
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) ) {
			return new WP_Error( 'wc_plugin_boilerplate_invalid_response', __( 'The payment provider returned an invalid response.', 'wc-plugin-boilerplate' ) );
		}

		return $body;
	}
}
