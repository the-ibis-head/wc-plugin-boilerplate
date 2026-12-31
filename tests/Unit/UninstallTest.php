<?php
/**
 * Tests for plugin uninstall cleanup.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit;

use ThothProcess\Gateways\ExampleGateway;
use WP_UnitTestCase;

/**
 * Covers uninstall metadata cleanup.
 */
final class UninstallTest extends WP_UnitTestCase {

	/**
	 * Uninstall removes plugin metadata but keeps WooCommerce gateway settings.
	 */
	public function test_uninstall_removes_metadata_and_keeps_gateway_settings(): void {
		$gateway_option   = 'woocommerce_' . ExampleGateway::ID . '_settings';
		$gateway_settings = array(
			'enabled' => 'yes',
			'title'   => 'Keep me',
		);

		update_option( 'wc_plugin_boilerplate_version', '0.1.0' );
		update_option( 'wc_plugin_boilerplate_activated_at', 1234567890 );
		set_transient( 'wc_plugin_boilerplate_status', 'cached', 60 );
		update_option( $gateway_option, $gateway_settings );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'wc-plugin-boilerplate/wc-plugin-boilerplate.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- WordPress uninstall constant.
		}

		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFalse( get_option( 'wc_plugin_boilerplate_version' ) );
		$this->assertFalse( get_option( 'wc_plugin_boilerplate_activated_at' ) );
		$this->assertFalse( get_transient( 'wc_plugin_boilerplate_status' ) );
		$this->assertSame( $gateway_settings, get_option( $gateway_option ) );
	}
}
