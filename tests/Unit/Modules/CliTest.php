<?php
/**
 * Tests for the CLI module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Unit\Modules;

use ThothProcess\Contracts\ModuleInterface;
use ThothProcess\Modules\Cli;
use WP_UnitTestCase;

/**
 * Covers the WP-CLI module registration guard.
 */
final class CliTest extends WP_UnitTestCase {

	/**
	 * The CLI module implements the module contract.
	 */
	public function test_cli_implements_module_interface(): void {
		$this->assertTrue( is_subclass_of( Cli::class, ModuleInterface::class ) );
	}

	/**
	 * Status data contains the plugin metadata and modules.
	 */
	public function test_get_status_data_returns_plugin_metadata(): void {
		$cli  = new Cli();
		$data = $cli->get_status_data();

		$this->assertSame( 'wc-plugin-boilerplate', $data['plugin'] );
		$this->assertSame( WC_PLUGIN_BOILERPLATE_VERSION, $data['version'] );
		$this->assertSame( array( 'pricing', 'payments', 'inventory', 'admin', 'rest', 'cli' ), $data['modules'] );
	}

	/**
	 * Status data can be filtered by module slug.
	 */
	public function test_get_status_data_filters_modules(): void {
		$cli  = new Cli();
		$data = $cli->get_status_data( array( 'payments', 'cli' ) );

		$this->assertSame( array( 'payments', 'cli' ), $data['modules'] );
	}

	/**
	 * Registering outside WP-CLI is a safe no-op.
	 */
	public function test_register_is_safe_without_wp_cli(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$this->markTestSkipped( 'Running inside WP-CLI.' );
		}

		$cli = new Cli();
		$cli->register();

		$this->assertFalse( defined( 'WP_CLI' ) );
	}
}
