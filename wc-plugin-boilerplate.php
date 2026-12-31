<?php
/**
 * Plugin Name:       WC Plugin Boilerplate
 * Plugin URI:        https://example.com/wc-plugin-boilerplate
 * Description:       Modular WooCommerce integration for pricing, payments, inventory, admin, REST, and WP-CLI.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Requires Plugins:  woocommerce
 * Author:            WC Plugin Boilerplate
 * Author URI:        https://example.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       wc-plugin-boilerplate
 * Domain Path:       /languages
 *
 * @package ThothProcess
 */

defined( 'ABSPATH' ) || exit;

define( 'WC_PLUGIN_BOILERPLATE_FILE', __FILE__ );
define( 'WC_PLUGIN_BOILERPLATE_DIR', plugin_dir_path( __FILE__ ) );
define( 'WC_PLUGIN_BOILERPLATE_URL', plugin_dir_url( __FILE__ ) );

$wc_plugin_boilerplate_autoloader = WC_PLUGIN_BOILERPLATE_DIR . 'vendor/autoload.php';

if ( ! file_exists( $wc_plugin_boilerplate_autoloader ) ) {
	add_action(
		'admin_notices',
		static function () {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'WC Plugin Boilerplate is missing its Composer autoloader. Run "composer install" in the plugin directory.', 'wc-plugin-boilerplate' );
			echo '</p></div>';
		}
	);

	return;
}

require_once $wc_plugin_boilerplate_autoloader;

define( 'WC_PLUGIN_BOILERPLATE_VERSION', \ThothProcess\Plugin::VERSION );

register_activation_hook( __FILE__, array( \ThothProcess\Plugin::class, 'activate' ) );
register_deactivation_hook( __FILE__, array( \ThothProcess\Plugin::class, 'deactivate' ) );

add_action( 'plugins_loaded', array( \ThothProcess\Plugin::class, 'init' ) );
