<?php
/**
 * Tests for the Inventory module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit\Modules;

use ThothProcess\Modules\Inventory;
use WP_UnitTestCase;

/**
 * Covers inventory hooks and stock synchronization action behavior.
 */
final class InventoryTest extends WP_UnitTestCase {

	/**
	 * Registering attaches the WooCommerce stock reduction hook.
	 */
	public function test_register_attaches_hook(): void {
		$inventory = new Inventory();
		$inventory->register();

		$this->assertNotFalse( has_action( 'woocommerce_reduce_order_stock', array( $inventory, 'sync_stock' ) ) );
	}

	/**
	 * Syncing stock fires the plugin action for an order object.
	 */
	public function test_sync_stock_fires_action(): void {
		$fired = 0;
		add_action(
			'wc_plugin_boilerplate_inventory_sync',
			static function ( $order ) use ( &$fired ): void {
				if ( is_object( $order ) ) {
					++$fired;
				}
			},
			10,
			1
		);

		$inventory = new Inventory();
		$inventory->sync_stock( new \stdClass() );

		$this->assertSame( 1, $fired );
	}

	/**
	 * Non-object order values are ignored.
	 */
	public function test_sync_stock_ignores_non_object(): void {
		$fired = 0;
		add_action(
			'wc_plugin_boilerplate_inventory_sync',
			static function () use ( &$fired ): void {
				++$fired;
			}
		);

		$inventory = new Inventory();
		$inventory->sync_stock( null );

		$this->assertSame( 0, $fired );
	}
}
