#!/usr/bin/env php
<?php
/**
 * Scaffolds a new plugin from this boilerplate.
 *
 * Wired to Composer's `post-create-project-cmd` hook. Accepts CLI options,
 * environment variables, or interactive prompts.
 *
 * @package ThothProcess
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals, WordPress.WP.AlternativeFunctions, WordPress.Security.EscapeOutput.OutputNotEscaped -- Standalone CLI scaffold script.

declare( strict_types = 1 );

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$root    = dirname( __DIR__ );
$options = array();

foreach ( array_slice( $argv, 1 ) as $argument ) {
	if ( str_starts_with( (string) $argument, '--' ) ) {
		$parts                = explode( '=', substr( (string) $argument, 2 ), 2 );
		$options[ $parts[0] ] = $parts[1] ?? '1';
	}
}

$non_interactive = isset( $options['no-interaction'] )
	|| '1' === getenv( 'SCAFFOLD_NO_INTERACTION' )
	|| ( function_exists( 'posix_isatty' ) && ! posix_isatty( STDIN ) );

/**
 * Read a value from CLI options, environment, prompt, or a default.
 *
 * @param string $option  CLI option name.
 * @param string $env_key Environment variable name.
 * @param string $fallback Default value.
 * @param string $label   Prompt label.
 * @return string
 */
function scaffold_input( string $option, string $env_key, string $fallback, string $label ): string {
	global $options, $non_interactive;

	if ( isset( $options[ $option ] ) && '' !== trim( (string) $options[ $option ] ) ) {
		return trim( (string) $options[ $option ] );
	}

	$env_value = getenv( $env_key );

	if ( is_string( $env_value ) && '' !== trim( $env_value ) ) {
		return trim( $env_value );
	}

	if ( $non_interactive ) {
		return $fallback;
	}

	echo "{$label} [{$fallback}]: ";
	$answer = fgets( STDIN );
	$answer = is_string( $answer ) ? trim( $answer ) : '';

	return '' === $answer ? $fallback : $answer;
}

$default_slug = strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '-', basename( $root ) ) );
$default_slug = trim( $default_slug, '-' );

if ( '' === $default_slug ) {
	$default_slug = 'wc-plugin-boilerplate';
}

$default_namespace = str_replace( ' ', '', ucwords( str_replace( '-', ' ', $default_slug ) ) );

if ( '' === $default_namespace || preg_match( '/^\d/', $default_namespace ) ) {
	$default_namespace = 'Plugin' . $default_namespace;
}

$default_name        = ucwords( str_replace( '-', ' ', $default_slug ) );
$default_description = 'A modular WooCommerce integration plugin for WordPress.';

$plugin_name        = scaffold_input( 'name', 'PLUGIN_NAME', $default_name, 'Plugin name' );
$plugin_slug        = scaffold_input( 'slug', 'PLUGIN_SLUG', $default_slug, 'Plugin slug' );
$plugin_namespace   = scaffold_input( 'namespace', 'PLUGIN_NAMESPACE', $default_namespace, 'PHP namespace' );
$plugin_prefix      = scaffold_input( 'prefix', 'PLUGIN_PREFIX', str_replace( '-', '_', $plugin_slug ), 'Global prefix (snake_case)' );
$plugin_vendor      = scaffold_input( 'vendor', 'PLUGIN_VENDOR', strtolower( (string) preg_replace( '/[^a-z0-9]+/i', '', $plugin_namespace ) ), 'Composer vendor' );
$plugin_author      = scaffold_input( 'author', 'PLUGIN_AUTHOR', $plugin_name, 'Author' );
$plugin_description = scaffold_input( 'description', 'PLUGIN_DESCRIPTION', $default_description, 'Description' );

$plugin_namespace = ltrim( $plugin_namespace, '\\' );

if ( ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $plugin_slug ) ) {
	fwrite( STDERR, "Invalid plugin slug. Use lowercase letters, numbers, and hyphens.\n" );
	exit( 1 );
}

if ( ! preg_match( '/^[A-Za-z_][A-Za-z0-9_]*(?:\\\\[A-Za-z_][A-Za-z0-9_]*)*$/', $plugin_namespace ) ) {
	fwrite( STDERR, "Invalid PHP namespace. Example: Acme\\\\Payments\n" );
	exit( 1 );
}

if ( ! preg_match( '/^[a-z][a-z0-9_]*$/', $plugin_prefix ) ) {
	fwrite( STDERR, "Invalid prefix. Use lowercase letters, numbers, and underscores, starting with a letter.\n" );
	exit( 1 );
}

if ( ! preg_match( '/^[a-z0-9](?:[a-z0-9._-]*[a-z0-9])?$/', $plugin_vendor ) ) {
	fwrite( STDERR, "Invalid Composer vendor name.\n" );
	exit( 1 );
}

$constant_prefix = strtoupper( $plugin_prefix );

$replacements = array(
	'thothprocess/wc-plugin-boilerplate'       => $plugin_vendor . '/' . $plugin_slug,
	'the-ibis-head'                            => $plugin_vendor,
	'Modular WooCommerce integration for pricing, payments, inventory, admin, REST, and WP-CLI.' => $plugin_description,
	'Modular WooCommerce integration plugin for WordPress.' => $plugin_description,
	'Author:            WC Plugin Boilerplate' => 'Author:            ' . $plugin_author,
	'WC Plugin Boilerplate'                    => $plugin_name,
	'ThothProcess'                             => $plugin_namespace,
	'WC_PLUGIN_BOILERPLATE'                    => $constant_prefix,
	'wc_plugin_boilerplate'                    => $plugin_prefix,
	'wc-plugin-boilerplate'                    => $plugin_slug,
);

$json_replacements                 = $replacements;
$json_replacements['ThothProcess'] = str_replace( '\\', '\\\\', $plugin_namespace );
$json_replacements['Modular WooCommerce integration for pricing, payments, inventory, admin, REST, and WP-CLI.'] = str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $plugin_description );
$json_replacements['Modular WooCommerce integration plugin for WordPress.']                                      = str_replace( array( '\\', '"' ), array( '\\\\', '\\"' ), $plugin_description );

$skip_dirs  = array( 'vendor', 'node_modules', 'build', '.git', '.agents', 'test-results', 'playwright-report' );
$skip_files = array( 'bin/scaffold-plugin.php' );
$extensions = array( 'php', 'md', 'json', 'yml', 'yaml', 'xml', 'neon', 'dist', 'js', 'ts', 'tsx', 'css', 'sh', 'txt', 'gitignore' );

$main_file  = null;
$root_files = glob( $root . '/*.php' );

if ( is_array( $root_files ) ) {
	foreach ( $root_files as $root_file ) {
		$contents = file_get_contents( $root_file );

		if ( is_string( $contents ) && false !== strpos( $contents, 'Plugin Name:' ) ) {
			$main_file = $root_file;
			break;
		}
	}
}

if ( null === $main_file ) {
	fwrite( STDERR, "Could not locate the main plugin file (Plugin Name header).\n" );
	exit( 1 );
}

/**
 * Recursively replace boilerplate identifiers in text files.
 *
 * @param string                $directory    Directory to scan.
 * @param string                $root         Repository root.
 * @param array<string, string> $replacements      Search/replace map.
 * @param array<string, string> $json_replacements JSON-specific search/replace map.
 * @param array<int, string>    $skip_dirs         Directory names to skip.
 * @param array<int, string>    $skip_files   Relative file paths to skip.
 * @param array<int, string>    $extensions   File extensions to process.
 */
function scaffold_replace_in_files(
	string $directory,
	string $root,
	array $replacements,
	array $json_replacements,
	array $skip_dirs,
	array $skip_files,
	array $extensions
): void {
	$entries = scandir( $directory );

	if ( ! is_array( $entries ) ) {
		return;
	}

	foreach ( $entries as $entry ) {
		if ( '.' === $entry || '..' === $entry ) {
			continue;
		}

		$path = $directory . DIRECTORY_SEPARATOR . $entry;
		$rel  = ltrim( substr( $path, strlen( $root ) ), DIRECTORY_SEPARATOR );

		if ( is_link( $path ) ) {
			continue;
		}

		if ( is_dir( $path ) ) {
			if ( in_array( $entry, $skip_dirs, true ) || in_array( $rel, $skip_files, true ) ) {
				continue;
			}

			scaffold_replace_in_files( $path, $root, $replacements, $json_replacements, $skip_dirs, $skip_files, $extensions );
			continue;
		}

		if ( ! is_file( $path ) || in_array( $rel, $skip_files, true ) ) {
			continue;
		}

		$extension = pathinfo( $path, PATHINFO_EXTENSION );

		if ( ! in_array( $extension, $extensions, true ) && '.gitignore' !== basename( $path ) ) {
			continue;
		}

		$contents = file_get_contents( $path );

		if ( false === $contents ) {
			continue;
		}

		$map     = 'json' === $extension ? $json_replacements : $replacements;
		$updated = str_replace( array_keys( $map ), array_values( $map ), $contents );

		if ( $updated !== $contents ) {
			file_put_contents( $path, $updated );
		}
	}
}

scaffold_replace_in_files( $root, $root, $replacements, $json_replacements, $skip_dirs, $skip_files, $extensions );

$target_main_file = $root . DIRECTORY_SEPARATOR . $plugin_slug . '.php';

if ( $main_file !== $target_main_file ) {
	if ( ! rename( $main_file, $target_main_file ) ) {
		fwrite( STDERR, "Could not rename the main plugin file.\n" );
		exit( 1 );
	}
}

if ( ! isset( $options['skip-composer'] ) ) {
	$composer_binary = getenv( 'COMPOSER_BINARY' );
	$composer_binary = is_string( $composer_binary ) && '' !== $composer_binary ? $composer_binary : 'composer';

	chdir( $root );
	passthru( escapeshellarg( $composer_binary ) . ' dump-autoload --no-interaction --no-ansi' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.system_calls_passthru -- Runs Composer after scaffolding.
}

echo "\nScaffolded plugin:\n";
echo "  Name:      {$plugin_name}\n";
echo "  Slug:      {$plugin_slug}\n";
echo "  Namespace: {$plugin_namespace}\n";
echo "  Prefix:    {$plugin_prefix}\n";
echo "  Main file: {$plugin_slug}.php\n";
echo "  Description: {$plugin_description}\n";
echo "\nNext steps:\n";
echo "  1. Review README.md, composer.json, and package.json.\n";
echo "  2. Run: composer install && pnpm install --frozen-lockfile && pnpm run build\n";
echo "  3. Run: composer verify\n";
