<?php

declare(strict_types=1);

/**
 * Autoloader for classes, used when the plugin is installed without its own vendor directory.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

spl_autoload_register(
	function ( string $candidate_autoload_class ): void {
		$prefix   = 'OWC\\MijnVergunningen\\';
		$base_dir = trailingslashit( OWC_MIJN_VERGUNNINGEN_DIR_PATH ) . 'src/';

		if ( ! str_starts_with( $candidate_autoload_class, $prefix ) ) {
			return;
		}

		$relative_class = substr( $candidate_autoload_class, strlen( $prefix ) );
		$file           = $base_dir . str_replace( '\\', DIRECTORY_SEPARATOR, $relative_class ) . '.php';

		if ( file_exists( $file ) ) {
			require_once $file;
		}
	}
);
