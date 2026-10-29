<?php

declare(strict_types=1);

/**
 * Resolve entries from the DI-container.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWC\MijnVergunningen\Vendor_Prefixed\DI\Container;

/**
 * Resolve entries from the DI-container.
 *
 * @since 0.1.0
 */
class ContainerResolver
{
	protected Container $container;

	final private function __construct()
	{
		$this->container = Bootstrap::get_container();
	}

	public static function make(): self
	{
		return new static();
	}

	public function get( string $key ): mixed
	{
		return $this->container->get( $key );
	}

	public function set( string $key, mixed $value ): void
	{
		$this->container->set( $key, $value );
	}
}
