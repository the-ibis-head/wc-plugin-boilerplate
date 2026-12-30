<?php
/**
 * Main plugin bootstrap.
 *
 * @package ThothProcess
 */

namespace ThothProcess;

use ThothProcess\Modules\Admin;
use ThothProcess\Modules\Cli;
use ThothProcess\Modules\Inventory;
use ThothProcess\Modules\Payments;
use ThothProcess\Modules\Pricing;
use ThothProcess\Modules\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Coordinates activation, deactivation, and module registration.
 */
final class Plugin {

	/**
	 * Option name storing the installed plugin version.
	 */
	private const VERSION_OPTION = 'wc_plugin_boilerplate_version';

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Module class names, keyed by module slug.
	 *
	 * @return array<string, class-string>
	 */
	public static function modules(): array {
		return array(
			'pricing'   => Pricing::class,
			'payments'  => Payments::class,
			'inventory' => Inventory::class,
			'admin'     => Admin::class,
			'rest'      => Rest::class,
			'cli'       => Cli::class,
		);
	}

	/**
	 * Boot the plugin on `plugins_loaded`.
	 */
	public static function init(): void {
		if ( self::$instance instanceof self ) {
			return;
		}

		load_plugin_textdomain( 'wc-plugin-boilerplate', false, dirname( plugin_basename( WC_PLUGIN_BOILERPLATE_FILE ) ) . '/languages' );

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( self::class, 'render_missing_woocommerce_notice' ) );

			return;
		}

		self::$instance = new self();
		self::$instance->register_modules();
	}

	/**
	 * Render an admin notice when WooCommerce is not available.
	 */
	public static function render_missing_woocommerce_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		echo esc_html__( 'WC Plugin Boilerplate requires WooCommerce to be installed and active.', 'wc-plugin-boilerplate' );
		echo '</p></div>';
	}

	/**
	 * Register and boot every module.
	 */
	private function register_modules(): void {
		foreach ( self::modules() as $module_class ) {
			$module = new $module_class();
			$module->register();
		}

		do_action( 'wc_plugin_boilerplate_loaded', $this );
	}

	/**
	 * Activation hook callback.
	 */
	public static function activate(): void {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) && ! class_exists( 'WooCommerce' ) ) {
			deactivate_plugins( plugin_basename( WC_PLUGIN_BOILERPLATE_FILE ) );

			wp_die(
				esc_html__( 'WC Plugin Boilerplate requires WooCommerce to be installed and active.', 'wc-plugin-boilerplate' ),
				esc_html__( 'Plugin activation failed', 'wc-plugin-boilerplate' ),
				array( 'back_link' => true )
			);
		}

		update_option( self::VERSION_OPTION, WC_PLUGIN_BOILERPLATE_VERSION );

		if ( false === get_option( 'wc_plugin_boilerplate_activated_at', false ) ) {
			add_option( 'wc_plugin_boilerplate_activated_at', time() );
		}

		do_action( 'wc_plugin_boilerplate_activated' );
	}

	/**
	 * Deactivation hook callback.
	 */
	public static function deactivate(): void {
		delete_transient( 'wc_plugin_boilerplate_status' );

		do_action( 'wc_plugin_boilerplate_deactivated' );
	}
}
