<?php
/**
 * Admin module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Modules;

use ThothProcess\Contracts\ModuleInterface;
use ThothProcess\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the WordPress admin screen for the plugin.
 */
final class Admin implements ModuleInterface {

	/**
	 * Hook suffix of the plugin admin page.
	 *
	 * @var string|null
	 */
	private ?string $page_hook = null;

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		if ( ! is_admin() ) {
			return;
		}

		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Add the plugin page under the WooCommerce admin menu.
	 */
	public function register_menu(): void {
		$this->page_hook = add_submenu_page(
			'woocommerce',
			__( 'WC Plugin Boilerplate', 'wc-plugin-boilerplate' ),
			__( 'WC Plugin Boilerplate', 'wc-plugin-boilerplate' ),
			'manage_woocommerce',
			'wc-plugin-boilerplate',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Enqueue the compiled React admin app on the plugin page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		if ( null === $this->page_hook || $hook_suffix !== $this->page_hook ) {
			return;
		}

		$asset_file = realpath( WC_PLUGIN_BOILERPLATE_DIR . 'build/index.asset.php' );

		if ( false === $asset_file || ! is_readable( $asset_file ) ) {
			return;
		}

		$asset = require $asset_file;

		if ( ! is_array( $asset ) ) {
			return;
		}

		$dependencies = isset( $asset['dependencies'] ) && is_array( $asset['dependencies'] ) ? $asset['dependencies'] : array();
		$version      = isset( $asset['version'] ) && is_string( $asset['version'] ) ? $asset['version'] : WC_PLUGIN_BOILERPLATE_VERSION;

		wp_enqueue_script(
			'wc-plugin-boilerplate-admin',
			WC_PLUGIN_BOILERPLATE_URL . 'build/index.js',
			$dependencies,
			$version,
			true
		);

		$style_file = realpath( WC_PLUGIN_BOILERPLATE_DIR . 'build/index.css' );

		if ( false !== $style_file && is_readable( $style_file ) ) {
			wp_enqueue_style(
				'wc-plugin-boilerplate-admin-style',
				WC_PLUGIN_BOILERPLATE_URL . 'build/index.css',
				array(),
				$version
			);
		}
	}

	/**
	 * Render the admin status page.
	 */
	public function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'WC Plugin Boilerplate', 'wc-plugin-boilerplate' ) . '</h1>';
		echo '<p>' . esc_html(
			sprintf(
				/* translators: %s: plugin version. */
				__( 'Version %s', 'wc-plugin-boilerplate' ),
				WC_PLUGIN_BOILERPLATE_VERSION
			)
		) . '</p>';
		if ( ! $this->has_admin_assets() ) {
			echo '<h2>' . esc_html__( 'Modules', 'wc-plugin-boilerplate' ) . '</h2>';
			echo '<ul>';

			foreach ( array_keys( Plugin::modules() ) as $module ) {
				echo '<li>' . esc_html( ucfirst( $module ) ) . '</li>';
			}

			echo '</ul>';
		}

		echo '<div id="wc-plugin-boilerplate-root"></div>';
		echo '</div>';
	}

	/**
	 * Whether the compiled React admin assets are available.
	 *
	 * @return bool
	 */
	private function has_admin_assets(): bool {
		$asset_file = realpath( WC_PLUGIN_BOILERPLATE_DIR . 'build/index.asset.php' );

		return false !== $asset_file && is_readable( $asset_file );
	}
}
