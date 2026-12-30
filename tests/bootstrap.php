<?php
/**
 * PHPUnit bootstrap for the WordPress test suite.
 *
 * @package ThothProcess
 */

$plugin_dir = dirname( __DIR__ );
$tests_dir  = getenv( 'WP_TESTS_DIR' );

if ( ! is_string( $tests_dir ) || '' === $tests_dir ) {
	$tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $tests_dir . '/includes/functions.php' ) ) {
	fwrite(
		STDERR,
		"WordPress test suite not found in {$tests_dir}.\n" .
		"Run bin/install-wp-tests.sh or set WP_TESTS_DIR to an existing WordPress tests library.\n"
	);
	exit( 1 );
}

define( 'WP_TESTS_CONFIG_FILE_PATH', __DIR__ . '/wp-tests-config.php' );
define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', $plugin_dir . '/vendor/yoast/phpunit-polyfills' );

require_once $tests_dir . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $plugin_dir ): void {
		if ( defined( 'WP_INSTALLING' ) && WP_INSTALLING ) {
			return;
		}

		$woocommerce = WP_PLUGIN_DIR . '/woocommerce/woocommerce.php';

		if ( file_exists( $woocommerce ) ) {
			require_once $woocommerce;

			if ( class_exists( '\WC_Install' ) && ! get_option( 'woocommerce_version' ) ) {
				\WC_Install::create_tables();
			}
		}

		require_once $plugin_dir . '/wc-plugin-boilerplate.php';
	}
);

require $tests_dir . '/includes/bootstrap.php';
