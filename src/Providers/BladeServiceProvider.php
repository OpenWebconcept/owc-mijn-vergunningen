<?php

declare(strict_types=1);

/**
 * Register blade service provider.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Providers;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWC\MijnVergunningen\ContainerResolver;
use OWC\MijnVergunningen\Vendor_Prefixed\eftec\bladeone\BladeOne;

/**
 * Register blade service provider.
 *
 * @since 0.1.0
 */
class BladeServiceProvider extends ServiceProvider
{
	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		ContainerResolver::make()->set(
			'view',
			function () {
				$default_views = array( OWC_MIJN_VERGUNNINGEN_DIR_PATH . 'src/Views' );
				$views         = apply_filters( 'owcmv::view/template-paths', $default_views );

				if ( ! is_array( $views ) || array() === $views ) {
					$views = $default_views;
				}

				$uploads   = wp_upload_dir();
				$cache_dir = trailingslashit( $uploads['basedir'] ) . 'owc-mijn-vergunningen-blade';

				if ( ! file_exists( $cache_dir ) ) {
					wp_mkdir_p( $cache_dir );
				}

				$blade = new BladeOne( array_filter( $views, 'is_dir' ), $cache_dir, BladeOne::MODE_AUTO );

				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					$blade->setMode( BladeOne::MODE_DEBUG );
				}

				return $blade;
			}
		);
	}
}
