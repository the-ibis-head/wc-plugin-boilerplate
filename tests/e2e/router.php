<?php
/**
 * Router for PHP's built-in web server used by the CI Playwright job.
 *
 * This file is copied into the WordPress root before the server starts, so
 * __DIR__ always resolves to the WordPress installation directory.
 *
 * @package ThothProcess
 */

$wc_plugin_boilerplate_request = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
$wc_plugin_boilerplate_path    = explode( '?', $wc_plugin_boilerplate_request, 2 )[0];
$wc_plugin_boilerplate_file    = __DIR__ . $wc_plugin_boilerplate_path;

if ( '/' !== $wc_plugin_boilerplate_path && is_file( $wc_plugin_boilerplate_file ) ) {
	return false;
}

require __DIR__ . '/index.php';
