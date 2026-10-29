<?php

declare(strict_types=1);

/**
 * Container definitions.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

use OWC\Centric\Http\Logger\FilterBsnProcessor;
use OWC\MijnVergunningen\Presenters\FieldVisibility;
use OWC\MijnVergunningen\Services\Logger;
use OWC\MijnVergunningen\Services\ZakenCache;
use OWC\MijnVergunningen\Settings\Settings;
use OWC\MijnVergunningen\Vendor_Prefixed\DI\Container;

return array(
	/**
	 * Display settings.
	 */
	'settings'                 => function () {
		return Settings::make( OWC_MIJN_VERGUNNINGEN_SETTINGS_KEY );
	},
	'display.cache-minutes'    => function ( Container $container ) {
		return max( 0, min( 15, (int) $container->get( 'settings' )->get( 'owc-mijn-vergunningen-cache-minutes' ) ) );
	},
	'display.data-age-hours'   => function ( Container $container ) {
		$hours = (int) $container->get( 'settings' )->get( 'owc-mijn-vergunningen-data-age-hours' );

		return 0 < $hours ? $hours : 1;
	},
	'display.leges-url'        => function ( Container $container ) {
		return (string) $container->get( 'settings' )->get( 'owc-mijn-vergunningen-leges-url' );
	},
	'display.info-texts'       => function ( Container $container ) {
		$texts = array();

		foreach ( array_keys( FieldVisibility::INFO_KEYS ) as $key ) {
			$text = (string) $container->get( 'settings' )->get( 'owc-mijn-vergunningen-info-' . $key );

			if ( '' !== trim( $text ) ) {
				$texts[ $key ] = $text;
			}
		}

		return $texts;
	},
	'gatekeeper.login-page-id' => function ( Container $container ) {
		return (int) $container->get( 'settings' )->get( 'owc-mijn-vergunningen-login-page' );
	},

	/**
	 * Services.
	 */
	ZakenCache::class          => function ( Container $container ) {
		return new ZakenCache( $container->get( 'display.cache-minutes' ) * MINUTE_IN_SECONDS );
	},
	FieldVisibility::class     => function ( Container $container ) {
		return new FieldVisibility( $container->get( 'display.info-texts' ), $container->get( 'display.leges-url' ) );
	},

	/**
	 * Logging. Every request to the Dataplatform contains a BSN, so BSNs are always filtered.
	 */
	'message.logger.active'    => function ( Container $container ) {
		return 'on' === $container->get( 'settings' )->get( 'owc-mijn-vergunningen-enable-logging' );
	},
	'message.logger.path'      => sprintf( '%s/owc-mijn-vergunningen-log.json', dirname( ABSPATH ) ),
	'message.logger'           => function ( Container $container ) {
		$logger    = new \Monolog\Logger( 'owc_mijn_vergunningen_log' );
		$max_files = apply_filters( 'owcmv::logger/rotating_filer_handler_max_files', OWC_MIJN_VERGUNNINGEN_LOGGER_DEFAULT_MAX_FILES );

		$handler = ( new \Monolog\Handler\RotatingFileHandler(
			filename: $container->get( 'message.logger.path' ),
			maxFiles: is_int( $max_files ) && 0 < $max_files ? $max_files : OWC_MIJN_VERGUNNINGEN_LOGGER_DEFAULT_MAX_FILES,
			level: \Monolog\Level::Debug
		) )->setFormatter( new \Monolog\Formatter\JsonFormatter() );

		$logger->pushHandler( $handler );
		$logger->pushProcessor( new FilterBsnProcessor() );

		return $logger;
	},
	'logger'                   => function ( Container $container ) {
		return new Logger( $container->get( 'message.logger' ), (bool) $container->get( 'message.logger.active' ) );
	},
);
