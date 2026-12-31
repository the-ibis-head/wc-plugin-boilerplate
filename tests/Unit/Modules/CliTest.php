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
