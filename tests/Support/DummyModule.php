<?php
/**
 * Dummy module used in tests.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Tests\Support;

use ThothProcess\Contracts\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * Minimal module implementation for registry tests.
 */
final class DummyModule implements ModuleInterface {

	/**
	 * Number of times register() has been called.
	 *
	 * @var int
	 */
	public static int $register_count = 0;

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		++self::$register_count;
	}
}
