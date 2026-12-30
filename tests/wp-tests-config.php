<?php
/**
 * Configuration for the WordPress PHPUnit test suite.
 *
 * @package ThothProcess
 */

$wc_plugin_boilerplate_abspath = getenv( 'WP_TESTS_ABSPATH' );
$wc_plugin_boilerplate_abspath = is_string( $wc_plugin_boilerplate_abspath ) && '' !== $wc_plugin_boilerplate_abspath
	? rtrim( $wc_plugin_boilerplate_abspath, '/\\' ) . '/'
	: '';

if ( '' === $wc_plugin_boilerplate_abspath ) {
	$wc_plugin_boilerplate_candidates = array( getenv( 'PWD' ), getcwd(), dirname( __DIR__ ) );

	foreach ( $wc_plugin_boilerplate_candidates as $wc_plugin_boilerplate_start ) {
		if ( ! is_string( $wc_plugin_boilerplate_start ) || '' === $wc_plugin_boilerplate_start ) {
			continue;
		}

		$wc_plugin_boilerplate_dir = rtrim( $wc_plugin_boilerplate_start, '/\\' );

		for ( $wc_plugin_boilerplate_depth = 0; $wc_plugin_boilerplate_depth < 10; $wc_plugin_boilerplate_depth++ ) {
			if ( file_exists( $wc_plugin_boilerplate_dir . '/wp-settings.php' ) ) {
				$wc_plugin_boilerplate_abspath = rtrim( $wc_plugin_boilerplate_dir, '/\\' ) . '/';
				break 2;
			}

			$wc_plugin_boilerplate_parent = dirname( $wc_plugin_boilerplate_dir );

			if ( $wc_plugin_boilerplate_parent === $wc_plugin_boilerplate_dir ) {
				break;
			}

			$wc_plugin_boilerplate_dir = $wc_plugin_boilerplate_parent;
		}
	}
}

if ( '' === $wc_plugin_boilerplate_abspath || ! file_exists( $wc_plugin_boilerplate_abspath . 'wp-settings.php' ) ) {
	throw new RuntimeException( 'Could not locate the WordPress installation root. Set WP_TESTS_ABSPATH to the WordPress directory.' );
}

$wc_plugin_boilerplate_sqlite_path = getenv( 'WP_TESTS_SQLITE_FILE' );

if ( ! is_string( $wc_plugin_boilerplate_sqlite_path ) || '' === $wc_plugin_boilerplate_sqlite_path ) {
	$wc_plugin_boilerplate_sqlite_path = dirname( __DIR__ ) . '/tests/.phpunit.sqlite';
}

define( 'ABSPATH', $wc_plugin_boilerplate_abspath );
define( 'WP_DEFAULT_THEME', 'default' );
define( 'WP_DEBUG', true );

/*
 * WordPress Studio uses the SQLite Database Integration drop-in.
 * Point WP-PHPUnit at a dedicated SQLite file so the site database is untouched.
 */
define( 'DB_PATH', $wc_plugin_boilerplate_sqlite_path );
define( 'DB_NAME', 'wordpress_test' );
define( 'DB_USER', 'wordpress' );
define( 'DB_PASSWORD', 'wordpress' );
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

define( 'AUTH_KEY', 'wc-plugin-boilerplate-test-auth-key' );
define( 'SECURE_AUTH_KEY', 'wc-plugin-boilerplate-test-secure-auth-key' );
define( 'LOGGED_IN_KEY', 'wc-plugin-boilerplate-test-logged-in-key' );
define( 'NONCE_KEY', 'wc-plugin-boilerplate-test-nonce-key' );
define( 'AUTH_SALT', 'wc-plugin-boilerplate-test-auth-salt' );
define( 'SECURE_AUTH_SALT', 'wc-plugin-boilerplate-test-secure-auth-salt' );
define( 'LOGGED_IN_SALT', 'wc-plugin-boilerplate-test-logged-in-salt' );
define( 'NONCE_SALT', 'wc-plugin-boilerplate-test-nonce-salt' );

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Blog' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );
