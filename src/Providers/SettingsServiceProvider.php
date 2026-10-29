<?php

declare(strict_types=1);

/**
 * Register settings service provider.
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

use OWC\Centric\ApiClientManager;
use OWC\Centric\WordPress\ClientProvider;
use OWC\Centric\WordPress\SettingsProvider;
use OWC\MijnVergunningen\Settings\OptionsPageRegistrar;

/**
 * Registers the settings page of this plugin, and the client configuration of owc/centric-api.
 *
 * @since 0.1.0
 */
class SettingsServiceProvider extends ServiceProvider
{
	/**
	 * @inheritDoc
	 */
	public function register(): void
	{
		$manager = new ApiClientManager();
		$manager->container()->get( SettingsProvider::class )->register();
		$manager->container()->get( ClientProvider::class )->register();

		add_action( 'cmb2_admin_init', ( new OptionsPageRegistrar() )->add_settings_fields( ... ) );
	}
}
