<?php
/**
 * Tests for the plugin bootstrap.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit;

use ThothProcess\Contracts\ModuleInterface;
use ThothProcess\Plugin;
use ThothProcess\Tests\Support\DummyModule;
use WP_REST_Request;
use WP_UnitTestCase;

/**
 * Covers plugin bootstrap, module hooks, REST route, activation and deactivation.
 */
final class PluginTest extends WP_UnitTestCase {

	/**
	 * The plugin constants and main classes are loaded.
	 */
	public function test_plugin_is_loaded(): void {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$plugin_data = get_plugin_data( WC_PLUGIN_BOILERPLATE_FILE, false, false );

		$this->assertTrue( defined( 'WC_PLUGIN_BOILERPLATE_VERSION' ) );
		$this->assertSame( Plugin::VERSION, WC_PLUGIN_BOILERPLATE_VERSION );
		$this->assertSame( Plugin::VERSION, $plugin_data['Version'] );
		$this->assertTrue( class_exists( Plugin::class ) );
		$this->assertTrue( class_exists( 'WooCommerce' ) );
	}

	/**
	 * Every requested module is registered with exactly one class.
	 */
	public function test_modules_are_registered(): void {
		$modules = Plugin::modules();

		$this->assertSame(
			array( 'pricing', 'payments', 'inventory', 'admin', 'rest', 'cli' ),
			array_keys( $modules )
		);

		foreach ( $modules as $module_class ) {
			$this->assertTrue( class_exists( $module_class ), $module_class );
			$this->assertTrue( is_subclass_of( $module_class, ModuleInterface::class ), $module_class );
		}
	}

	/**
	 * Modules can be added or removed through the modules filter.
	 */
	public function test_modules_filter_can_extend_registry(): void {
		$callback = static function ( array $modules ): array {
			$modules['dummy'] = DummyModule::class;

			return $modules;
		};

		add_filter( 'wc_plugin_boilerplate_modules', $callback );
		$modules = Plugin::modules();
		remove_filter( 'wc_plugin_boilerplate_modules', $callback );

		$this->assertArrayHasKey( 'dummy', $modules );
		$this->assertSame( DummyModule::class, $modules['dummy'] );
	}

	/**
	 * Each module class lives in its own file under src/Modules.
	 */
	public function test_each_module_file_contains_one_class(): void {
		$module_dir = dirname( __DIR__, 2 ) . '/src/Modules';
		$files      = glob( $module_dir . '/*.php' );

		$this->assertIsArray( $files );
		$this->assertCount( 6, $files );

		foreach ( $files as $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file, not a remote URL.
			$contents = (string) file_get_contents( $file );
			$count    = preg_match_all( '/^(?:final\s+|abstract\s+)?class\s+\w+/m', $contents );

			$this->assertSame( 1, $count, basename( $file ) );
		}
	}

	/**
	 * Core module hooks are attached.
	 */
	public function test_module_hooks_are_registered(): void {
		$this->assertNotFalse( has_action( 'woocommerce_before_calculate_totals' ) );
		$this->assertNotFalse( has_filter( 'woocommerce_payment_gateways' ) );
		$this->assertNotFalse( has_action( 'woocommerce_reduce_order_stock' ) );
		$this->assertNotFalse( has_action( 'rest_api_init' ) );
	}

	/**
	 * REST health route is public.
	 */
	public function test_rest_health_route_is_public(): void {
		wp_set_current_user( 0 );
		$response = rest_do_request( new WP_REST_Request( 'GET', '/wc-plugin-boilerplate/v1/health' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( array( 'status' => 'ok' ), $response->get_data() );
	}

	/**
	 * REST status route requires manage_woocommerce.
	 */
	public function test_rest_status_route_requires_capability(): void {
		wp_set_current_user( 0 );
		$response = rest_do_request( new WP_REST_Request( 'GET', '/wc-plugin-boilerplate/v1/status' ) );

		$this->assertSame( 401, $response->get_status() );
	}

	/**
	 * REST status route returns plugin metadata to an administrator.
	 */
	public function test_rest_status_route(): void {
		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$user    = get_user_by( 'id', $user_id );
		$this->assertNotFalse( $user );
		$user->add_cap( 'manage_woocommerce' );
		wp_set_current_user( $user_id );

		$response = rest_do_request( new WP_REST_Request( 'GET', '/wc-plugin-boilerplate/v1/status' ) );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame(
			array(
				'plugin'  => 'wc-plugin-boilerplate',
				'version' => WC_PLUGIN_BOILERPLATE_VERSION,
				'modules' => array( 'pricing', 'payments', 'inventory', 'admin', 'rest', 'cli' ),
			),
			$response->get_data()
		);
	}

	/**
	 * Missing WooCommerce notice is only rendered for users who can activate plugins.
	 */
	public function test_missing_woocommerce_notice_checks_capability(): void {
		wp_set_current_user( 0 );
		ob_start();
		Plugin::render_missing_woocommerce_notice();
		$this->assertSame( '', (string) ob_get_clean() );

		$user_id = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $user_id );
		ob_start();
		Plugin::render_missing_woocommerce_notice();
		$output = (string) ob_get_clean();

		$this->assertStringContainsString( 'WC Plugin Boilerplate requires WooCommerce', $output );
	}

	/**
	 * Activation stores the version and deactivation clears the status transient.
	 */
	public function test_activation_and_deactivation_hooks(): void {
		Plugin::activate();
		$this->assertSame( WC_PLUGIN_BOILERPLATE_VERSION, get_option( 'wc_plugin_boilerplate_version' ) );

		set_transient( 'wc_plugin_boilerplate_status', 'cached', 60 );
		Plugin::deactivate();
		$this->assertFalse( get_transient( 'wc_plugin_boilerplate_status' ) );
	}
}
