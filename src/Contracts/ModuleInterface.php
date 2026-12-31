<?php
/**
 * Module contract.
 *
 * @package ThothProcess
 */

namespace ThothProcess\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * Implemented by every ThothProcess module.
 */
interface ModuleInterface {

	/**
	 * Register the module's WordPress hooks.
	 */
	public function register(): void;
}
