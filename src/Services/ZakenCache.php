<?php

declare(strict_types=1);

/**
 * Short-lived cache of the zaken of a user.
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

/**
 * Short-lived cache of the zaken of a user, disabled by default.
 *
 * The key is an HMAC of the client name, BSN and query with a secret salt, so the BSN can't be
 * derived from the key. Only the raw rows of the view are stored, never objects.
 *
 * @since 0.1.0
 */
class ZakenCache
{
	public const PREFIX = 'owcmv_zaken_';

	public function __construct( protected int $ttl )
	{
	}

	public function enabled(): bool
	{
		return 0 < $this->ttl;
	}

	/**
	 * @return array<int, array<string, mixed>>|null
	 */
	public function get( string $client_name, string $bsn, string $query ): ?array
	{
		if ( ! $this->enabled() ) {
			return null;
		}

		$rows = get_transient( $this->key( $client_name, $bsn, $query ) );

		return is_array( $rows ) ? $rows : null;
	}

	/**
	 * @param string                           $client_name Name of the Centric client.
	 * @param string                           $bsn         BSN of the user.
	 * @param string                           $query       Identifies what is cached, e.g. 'overview'.
	 * @param array<int, array<string, mixed>> $rows        Rows of the view.
	 */
	public function set( string $client_name, string $bsn, string $query, array $rows ): void
	{
		if ( ! $this->enabled() ) {
			return;
		}

		set_transient( $this->key( $client_name, $bsn, $query ), $rows, $this->ttl );
	}

	/**
	 * Deletes all cached zaken. Returns the number of deleted rows.
	 */
	public static function flush(): int
	{
		global $wpdb;

		$deleted = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_' . self::PREFIX ) . '%',
				$wpdb->esc_like( '_transient_timeout_' . self::PREFIX ) . '%'
			)
		);

		wp_cache_flush_group( 'transient' );

		return (int) $deleted;
	}

	protected function key( string $client_name, string $bsn, string $query ): string
	{
		return self::PREFIX . hash_hmac( 'sha256', implode( '|', array( $client_name, $bsn, $query ) ), wp_salt( 'auth' ) );
	}
}
