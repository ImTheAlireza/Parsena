<?php
/**
 * Autoloader for the licensed distribution. The merged runtime checks the
 * official license independently before declaring any functionality class.
 * This file itself is deliberately unencoded; it is not a security boundary.
 *
 * @package Ashna
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Ashna_Autoloader {
	/** Register the autoloader once. */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/** Load the independently licensed runtime on the first Ashna class. */
	public static function autoload( $class_name ) {
		if ( 0 !== strpos( $class_name, 'Ashna_' ) ) {
			return;
		}

		$core_path = __DIR__ . '/class-ashna-protected-core.php';

		if ( class_exists( 'Ashna_License_Guard', false ) ) {
			if ( ! method_exists( 'Ashna_License_Guard', 'is_active' ) || true !== Ashna_License_Guard::is_active() ) {
				return;
			}
		}

		// A missing runtime leaves the class undefined, allowing the bootstrap to
		// fail closed instead of issuing a fatal require error.
		if ( is_file( $core_path ) && is_readable( $core_path ) ) {
			require_once $core_path;
		}
	}
}
