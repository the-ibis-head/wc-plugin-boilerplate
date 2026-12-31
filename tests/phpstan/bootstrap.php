<?php
/**
 * Defines plugin constants for static analysis.
 *
 * @package ThothProcess
 */

$wc_plugin_boilerplate_header = (string) file_get_contents( dirname( __DIR__, 2 ) . '/wc-plugin-boilerplate.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reads a local plugin file during static analysis.
preg_match( '/^\s*\*\s*Version:\s*(\S+)/m', $wc_plugin_boilerplate_header, $wc_plugin_boilerplate_version );
define( 'WC_PLUGIN_BOILERPLATE_VERSION', $wc_plugin_boilerplate_version[1] ?? '0.0.0' );
define( 'WC_PLUGIN_BOILERPLATE_FILE', dirname( __DIR__, 2 ) . '/wc-plugin-boilerplate.php' );
define( 'WC_PLUGIN_BOILERPLATE_DIR', dirname( __DIR__, 2 ) . '/' );
define( 'WC_PLUGIN_BOILERPLATE_URL', 'https://example.com/wp-content/plugins/wc-plugin-boilerplate/' );
