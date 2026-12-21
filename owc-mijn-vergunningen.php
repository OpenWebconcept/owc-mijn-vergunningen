<?php

declare(strict_types=1);

/**
 * OWC Mijn Vergunningen.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 *
 * Plugin Name:       OWC | Mijn Vergunningen
 * Plugin URI:        https://github.com/OpenWebconcept/plugin-owc-mijn-vergunningen
 * Description:       Toon vergunningsaanvragen uit Centric CLO (via het Centric Dataplatform) in de Mijn-omgeving.
 * Version:           0.1.1
 * Author:            Yard | Digital Agency
 * Author URI:        https://www.yard.nl
 * License:           EUPL
 * License URI:       https://github.com/OpenWebconcept/plugin-owc-mijn-vergunningen/LICENSE.txt
 * Text Domain:       owc-mijn-vergunningen
 * Domain Path:       /languages
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Requires Plugins:  cmb2
 */

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'OWC_MIJN_VERGUNNINGEN_VERSION', '0.1.1' );
define( 'OWC_MIJN_VERGUNNINGEN_FILE', __FILE__ );
define( 'OWC_MIJN_VERGUNNINGEN_DIR_PATH', plugin_dir_path( OWC_MIJN_VERGUNNINGEN_FILE ) );
define( 'OWC_MIJN_VERGUNNINGEN_PLUGIN_URL', plugins_url( '/', OWC_MIJN_VERGUNNINGEN_FILE ) );
define( 'OWC_MIJN_VERGUNNINGEN_PLUGIN_SLUG', 'owc-mijn-vergunningen' );
define( 'OWC_MIJN_VERGUNNINGEN_SETTINGS_KEY', 'owc_mijn_vergunningen_settings' );
define( 'OWC_MIJN_VERGUNNINGEN_LOGGER_DEFAULT_MAX_FILES', 7 );

$owc_mijn_vergunningen_autoloaders = array(
	__DIR__ . '/vendor-prefixed/autoload.php',
	__DIR__ . '/vendor/autoload.php',
);

foreach ( $owc_mijn_vergunningen_autoloaders as $owc_mijn_vergunningen_autoloader ) {
	if ( file_exists( $owc_mijn_vergunningen_autoloader ) ) {
		require_once $owc_mijn_vergunningen_autoloader;
	}
}

if ( ! file_exists( __DIR__ . '/vendor/autoload.php' ) ) {
	require_once __DIR__ . '/src/autoload.php';
}

add_action(
	'after_setup_theme',
	function () {
		new \OWC\MijnVergunningen\Bootstrap();
	}
);

register_activation_hook( __FILE__, ( new \OWC\MijnVergunningen\PluginLifecycle() )->activate( ... ) );
register_deactivation_hook( __FILE__, ( new \OWC\MijnVergunningen\PluginLifecycle() )->deactivate( ... ) );
