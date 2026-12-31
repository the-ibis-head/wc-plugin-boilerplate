<?php
/**
 * WP-CLI module.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Modules;

use ThothProcess\Contracts\ModuleInterface;
use ThothProcess\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Registers WP-CLI commands for the plugin.
 */
final class Cli implements ModuleInterface {

	/**
	 * Register the module's hooks.
	 */
	public function register(): void {
		if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! class_exists( '\WP_CLI' ) ) {
			return;
		}

		\WP_CLI::add_command( 'wc-plugin-boilerplate', $this );
	}

	/**
	 * Show WC Plugin Boilerplate plugin status.
	 *
	 * ## EXAMPLES
	 *
	 *     wp wc-plugin-boilerplate status
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 */
	public function status( array $args = array(), array $assoc_args = array() ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		\WP_CLI::line( 'WC Plugin Boilerplate ' . WC_PLUGIN_BOILERPLATE_VERSION );
		\WP_CLI::line( 'Modules: ' . implode( ', ', array_keys( Plugin::modules() ) ) );
	}
}
