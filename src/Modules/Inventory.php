<?php
/**
 * Inventory module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Modules;

use ThothProcess\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Registers inventory-related WooCommerce hooks.
 */
final class Inventory implements ModuleInterface {

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		add_action( 'woocommerce_reduce_order_stock', array( $this, 'sync_stock' ), 10, 1 );
	}

	/**
	 * Sync stock after an order reduces inventory.
	 *
	 * @param object $order WooCommerce order object.
	 */
	public function sync_stock( $order ): void {
		if ( ! is_object( $order ) ) {
			return;
		}

		do_action( 'wc_plugin_boilerplate_inventory_sync', $order );
	}
}
