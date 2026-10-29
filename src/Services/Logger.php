<?php

declare(strict_types=1);

/**
 * Wrapper around the Monolog logger, which only logs when logging is enabled.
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

use Monolog\Logger as Monolog;
use Throwable;

/**
 * Wrapper around the Monolog logger, which only logs when logging is enabled.
 *
 * @since 0.1.0
 */
class Logger
{
	public function __construct( protected Monolog $logger, protected bool $active )
	{
	}

	public function log( string $level, string $message, array $context = array() ): void
	{
		if ( ! $this->active ) {
			return;
		}

		if ( ! in_array( $level, array( 'debug', 'info', 'notice', 'warning', 'error' ), true ) ) {
			$level = 'error';
		}

		$this->logger->{$level}( sprintf( 'OWC\MijnVergunningen: %s', $message ), $context );
	}

	public function log_exception( Throwable $exception, array $context = array() ): void
	{
		/**
		 * Intercept the exception for further processing, such as logging to e.g. Sentry from the project itself.
		 *
		 * @param Throwable $exception The exception to intercept.
		 */
		do_action( 'owcmv::exception/intercept', $exception );

		$this->log( 'error', $exception->getMessage(), $context + array( 'exception' => get_class( $exception ) ) );
	}
}
