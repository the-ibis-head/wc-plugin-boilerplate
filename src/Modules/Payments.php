<?php
/**
 * Payments module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Modules;

use Automattic\WooCommerce\Blocks\Payments\PaymentMethodRegistry;
use ThothProcess\Contracts\ModuleInterface;
use ThothProcess\Gateways\Blocks\ExampleGatewayBlocks;
use ThothProcess\Gateways\ExampleGateway;
use WC_Payment_Gateway;

defined( 'ABSPATH' ) || exit;

/**
 * Registers payment gateways and their WooCommerce Blocks integrations.
 */
final class Payments implements ModuleInterface {

	/**
	 * Gateway classes provided by this plugin.
	 *
	 * @var array<int, class-string<WC_Payment_Gateway>>
	 */
	private const GATEWAYS = array(
		ExampleGateway::class,
	);

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		add_filter( 'woocommerce_payment_gateways', array( $this, 'register_gateways' ) );

		if ( class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) ) {
			add_action( 'woocommerce_blocks_payment_method_type_registration', array( $this, 'register_payment_method_types' ) );
		}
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
		 * @param array<int, class-string<WC_Payment_Gateway>> $custom_gateways Gateway class names.
		 */
		$custom_gateways = (array) apply_filters( 'wc_plugin_boilerplate_payment_gateways', self::GATEWAYS );

		foreach ( $custom_gateways as $gateway_class ) {
			if (
				is_string( $gateway_class )
				&& class_exists( $gateway_class )
				&& is_subclass_of( $gateway_class, WC_Payment_Gateway::class )
			) {
				$gateways[] = $gateway_class;
			}
		}

		return $gateways;
	}

	/**
	 * Register the plugin's WooCommerce Blocks payment method types.
	 *
	 * @param PaymentMethodRegistry $registry Payment method registry.
	 */
	public function register_payment_method_types( PaymentMethodRegistry $registry ): void {
		$registry->register( new ExampleGatewayBlocks() );
	}
}
