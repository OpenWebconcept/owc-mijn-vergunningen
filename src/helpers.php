<?php

declare(strict_types=1);

/**
 * Plugin helpers.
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

use OWC\MijnVergunningen\ContainerResolver;

/**
 * Generates a full plugin URL by appending the given path to the base plugin URL.
 */
if ( ! function_exists( 'owc_mijn_vergunningen_url' ) ) {
	function owc_mijn_vergunningen_url( string $path ): string
	{
		return OWC_MIJN_VERGUNNINGEN_PLUGIN_URL . $path;
	}
}

/**
 * Generates a full asset path by appending the given path to the plugin's build directory.
 */
if ( ! function_exists( 'owc_mijn_vergunningen_asset_path' ) ) {
	function owc_mijn_vergunningen_asset_path( string $path ): string
	{
		return OWC_MIJN_VERGUNNINGEN_DIR_PATH . 'build/' . $path;
	}
}

/**
 * Render a view file.
 */
if ( ! function_exists( 'owc_mijn_vergunningen_render_view' ) ) {
	function owc_mijn_vergunningen_render_view( string $file_path, array $data = array() ): string
	{
		try {
			return ContainerResolver::make()->get( 'view' )->run( $file_path, $data );
		} catch ( Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Blade render error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}

			return '';
		}
	}
}
