<?php
/**
 * Tests for the Admin module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit\Modules;

use ThothProcess\Modules\Admin;
use WP_UnitTestCase;

/**
 * Covers the admin page rendering and asset enqueue guards.
 */
final class AdminTest extends WP_UnitTestCase {

	/**
	 * The admin status page always renders the React mount point.
	 */
	public function test_render_page_includes_react_root(): void {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$user    = get_user_by( 'id', $user_id );
		$this->assertNotFalse( $user );
		$user->add_cap( 'manage_woocommerce' );
		wp_set_current_user( $user_id );

		$admin = new Admin();
		ob_start();
		$admin->render_page();
		$output = (string) ob_get_clean();

		$this->assertStringContainsString( 'id="wc-plugin-boilerplate-root"', $output );
		$this->assertStringContainsString( 'WC Plugin Boilerplate', $output );
	}

	/**
	 * Assets are only enqueued for the plugin page hook.
	 */
	public function test_enqueue_assets_ignores_other_pages(): void {
		$admin = new Admin();
		$admin->enqueue_assets( 'dashboard' );

		$this->assertFalse( wp_script_is( 'wc-plugin-boilerplate-admin', 'enqueued' ) );
		$this->assertFalse( wp_style_is( 'wc-plugin-boilerplate-admin-style', 'enqueued' ) );
	}
}
