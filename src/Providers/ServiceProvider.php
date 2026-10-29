<?php

declare(strict_types=1);

/**
 * Base service provider.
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

/**
 * Base service provider.
 *
 * @since 0.1.0
 */
abstract class ServiceProvider
{
	/**
	 * Registers the hooks of the provider.
	 */
	abstract public function register(): void;

	/**
	 * Runs after all providers are registered.
	 */
	public function boot(): void
	{
	}
}
