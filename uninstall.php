<?php
/**
 * Uninstall cleanup.
 *
 * Removes plugin lifecycle metadata while preserving WooCommerce gateway settings.
 *
 * @package ThothProcess
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wc_plugin_boilerplate_version' );
delete_option( 'wc_plugin_boilerplate_activated_at' );
delete_transient( 'wc_plugin_boilerplate_status' );
