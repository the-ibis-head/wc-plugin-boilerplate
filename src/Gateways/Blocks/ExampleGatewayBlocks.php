<?php
/**
 * WooCommerce Blocks integration for the example gateway.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Gateways\Blocks;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;
use ThothProcess\Gateways\ExampleGateway;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the example gateway with the block-based checkout.
 */
final class ExampleGatewayBlocks extends AbstractPaymentMethodType {

	/**
	 * Payment method name matching the gateway ID.
	 *
	 * @var string
	 */
	protected $name = ExampleGateway::ID;

	/**
	 * Script handle for the payment method.
	 */
	private const SCRIPT_HANDLE = 'wc-plugin-boilerplate-example-payment-method';

	/**
	 * Initialize settings from WooCommerce gateway options.
	 */
	public function initialize(): void {
		$settings       = get_option( 'woocommerce_' . ExampleGateway::ID . '_settings', array() );
		$this->settings = is_array( $settings ) ? $settings : array();
	}

	/**
	 * Whether the payment method is active.
	 *
	 * @return bool
	 */
	public function is_active(): bool {
		return 'yes' === $this->get_setting( 'enabled', 'no' );
	}

	/**
	 * Get the payment method script handles.
	 *
	 * @return array<int, string>
	 */
	public function get_payment_method_script_handles(): array {
		$asset_file = realpath( WC_PLUGIN_BOILERPLATE_DIR . 'build/payment-method-example.asset.php' );

		if ( false === $asset_file || ! is_readable( $asset_file ) ) {
			return array();
		}

		$asset        = require $asset_file;
		$dependencies = is_array( $asset ) && isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] )
			? $asset['dependencies']
			: array();
		$version      = is_array( $asset ) && isset( $asset['version'] ) && is_string( $asset['version'] )
			? $asset['version']
			: WC_PLUGIN_BOILERPLATE_VERSION;

		wp_register_script(
			self::SCRIPT_HANDLE,
			WC_PLUGIN_BOILERPLATE_URL . 'build/payment-method-example.js',
			array_merge(
				array( 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n' ),
				$dependencies
			),
			$version,
			true
		);

		if ( function_exists( 'wp_set_script_translations' ) ) {
			wp_set_script_translations( self::SCRIPT_HANDLE, 'wc-plugin-boilerplate' );
		}

		return array( self::SCRIPT_HANDLE );
	}

	/**
	 * Get the data passed to the payment method script.
	 *
	 * @return array<string, mixed>
	 */
	public function get_payment_method_data(): array {
		return array(
			'title'       => (string) $this->get_setting( 'title', __( 'Example Gateway', 'wc-plugin-boilerplate' ) ),
			'description' => (string) $this->get_setting( 'description', '' ),
			'supports'    => $this->get_supported_features(),
		);
	}
}
