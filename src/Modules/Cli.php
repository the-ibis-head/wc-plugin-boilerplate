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
	 * ## OPTIONS
	 *
	 * [<module>...]
	 * : Optional module slugs to filter the output.
	 *
	 * [--format=<format>]
	 * : Output format. Default: text.
	 * ---
	 * default: text
	 * options:
	 *   - text
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp wc-plugin-boilerplate status
	 *     wp wc-plugin-boilerplate status payments --format=json
	 *
	 * @param array<int, string>   $args       Positional arguments.
	 * @param array<string, mixed> $assoc_args Associative arguments.
	 */
	public function status( array $args = array(), array $assoc_args = array() ): void {
		$data   = $this->get_status_data( $args );
		$format = isset( $assoc_args['format'] ) && is_string( $assoc_args['format'] ) ? $assoc_args['format'] : 'text';

		if ( 'json' === $format ) {
			\WP_CLI::line( (string) wp_json_encode( $data ) );

			return;
		}

		\WP_CLI::line( sprintf( '%s %s', 'WC Plugin Boilerplate', (string) $data['version'] ) );
		\WP_CLI::line( 'Modules: ' . implode( ', ', (array) $data['modules'] ) );
	}

	/**
	 * Build the status payload.
	 *
	 * @param array<int, string> $args Optional module slugs to filter by.
	 * @return array{plugin: string, version: string, modules: array<int, string>}
	 */
	public function get_status_data( array $args = array() ): array {
		$modules = array_keys( Plugin::modules() );

		if ( array() !== $args ) {
			$requested = array_map( 'sanitize_key', $args );
			$modules   = array_values( array_intersect( $modules, $requested ) );
		}

		return array(
			'plugin'  => 'wc-plugin-boilerplate',
			'version' => WC_PLUGIN_BOILERPLATE_VERSION,
			'modules' => $modules,
		);
	}
}
