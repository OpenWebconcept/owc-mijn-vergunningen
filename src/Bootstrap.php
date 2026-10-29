<?php

declare(strict_types=1);

/**
 * Bootstrap providers and containers.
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

use OWC\MijnVergunningen\Macros\CentricMacros;
use OWC\MijnVergunningen\Providers\BladeServiceProvider;
use OWC\MijnVergunningen\Providers\BlockServiceProvider;
use OWC\MijnVergunningen\Providers\CacheServiceProvider;
use OWC\MijnVergunningen\Providers\GatekeeperServiceProvider;
use OWC\MijnVergunningen\Providers\ServiceProvider;
use OWC\MijnVergunningen\Providers\SettingsServiceProvider;
use OWC\MijnVergunningen\Vendor_Prefixed\DI\ContainerBuilder;
use OWC\MijnVergunningen\Vendor_Prefixed\Psr\Container\ContainerInterface;

require_once __DIR__ . '/helpers.php';

/**
 * Bootstrap providers and containers.
 *
 * @since 0.1.0
 */
final class Bootstrap
{
	/**
	 * Dependency Injection container.
	 *
	 * @var ContainerInterface
	 */
	private static ContainerInterface $container;

	/**
	 * Dependency providers.
	 *
	 * @var ServiceProvider[]
	 */
	private array $providers;

	/**
	 * Plugin constructor.
	 */
	public function __construct()
	{
		self::$container = $this->build_container();
		$this->providers = $this->get_providers();
		$this->register_providers();
		$this->boot_providers();
		CentricMacros::register();
	}

	/**
	 * Gets all providers.
	 */
	protected function get_providers(): array
	{
		$providers = array(
			SettingsServiceProvider::class,
			BladeServiceProvider::class,
			CacheServiceProvider::class,
			BlockServiceProvider::class,
			GatekeeperServiceProvider::class,
		);

		foreach ( $providers as &$provider ) {
			$provider = self::$container->get( $provider );
		}

		return $providers;
	}

	/**
	 * Registers all providers.
	 */
	protected function register_providers(): void
	{
		foreach ( $this->providers as $provider ) {
			$provider->register();
		}
	}

	/**
	 * Boots all providers.
	 */
	protected function boot_providers(): void
	{
		foreach ( $this->providers as $provider ) {
			$provider->boot();
		}
	}

	/**
	 * Builds the container.
	 */
	protected function build_container(): ContainerInterface
	{
		$builder = new ContainerBuilder();
		$builder->addDefinitions( __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'php-di.php' );

		return $builder->build();
	}

	public static function get_container(): ContainerInterface
	{
		return self::$container;
	}
}
