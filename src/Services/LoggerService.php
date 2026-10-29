<?php

declare(strict_types=1);

/**
 * Static access to the logger.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Services;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWC\MijnVergunningen\ContainerResolver;
use Throwable;

/**
 * Static access to the logger.
 *
 * @since 0.1.0
 */
class LoggerService
{
	public static function log( string $level, string $message, array $context = array() ): void
	{
		try {
			ContainerResolver::make()->get( 'logger' )->log( $level, $message, $context );
		} catch ( Throwable $e ) {
			self::debug_fallback( $e ); // Logging must never break the page.
		}
	}

	public static function log_exception( Throwable $exception, array $context = array() ): void
	{
		try {
			ContainerResolver::make()->get( 'logger' )->log_exception( $exception, $context );
		} catch ( Throwable $e ) {
			self::debug_fallback( $e ); // Logging must never break the page.
		}
	}

	private static function debug_fallback( Throwable $e ): void
	{
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'OWC Mijn Vergunningen logger failed: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}

	/**
	 * Logs a message at most once per day, e.g. for an unknown status that occurs on every page view.
	 */
	public static function log_once_per_day( string $level, string $message, array $context = array() ): void
	{
		$key = 'owcmv_logged_' . md5( $message );

		if ( false !== get_transient( $key ) ) {
			return;
		}

		set_transient( $key, 1, DAY_IN_SECONDS );
		self::log( $level, $message, $context );
	}
}
