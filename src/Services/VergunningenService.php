<?php

declare(strict_types=1);

/**
 * Retrieves the vergunningsaanvragen of the logged in user.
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

use OWC\Centric\Contracts\Client;
use OWC\Centric\Entities\Zaak;
use OWC\Centric\Repositories\VergunningRepository;
use OWC\Centric\Support\Collection;

/**
 * Retrieves the vergunningsaanvragen of the logged in user, optionally through the cache.
 *
 * @since 0.1.0
 */
class VergunningenService
{
	/**
	 * The overview also needs the dates that determine whether a zaak is afgerond.
	 */
	protected const OVERVIEW_FIELDS = array( ...Zaak::OVERVIEW_FIELDS, 'Resultaatdatum', 'Einddatum_bezwaartermijn' );

	protected VergunningRepository $repository;

	public function __construct( protected Client $client, protected ZakenCache $cache )
	{
		$this->repository = new VergunningRepository( $client );
	}

	/**
	 * @return Collection<Zaak>
	 */
	public function for_bsn( string $bsn ): Collection
	{
		$rows = $this->cache->get( $this->client->getName(), $bsn, 'overview' );

		if ( null === $rows ) {
			$zaken = $this->client->zaakoverview()->forBsn( $bsn, self::OVERVIEW_FIELDS );
			$this->cache->set( $this->client->getName(), $bsn, 'overview', $this->to_rows( $zaken->all() ) );

			return $zaken;
		}

		return Collection::collect( $this->to_zaken( $rows, $bsn ) );
	}

	public function find( string $bsn, string $zaaknummer ): ?Zaak
	{
		$query = 'zaak:' . $zaaknummer;
		$rows  = $this->cache->get( $this->client->getName(), $bsn, $query );

		if ( null === $rows ) {
			$zaak = $this->repository->find( $bsn, $zaaknummer );
			$this->cache->set( $this->client->getName(), $bsn, $query, $this->to_rows( $zaak ? array( $zaak ) : array() ) );

			return $zaak;
		}

		return $this->to_zaken( $rows, $bsn )[0] ?? null;
	}

	/**
	 * @param Zaak[] $zaken
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function to_rows( array $zaken ): array
	{
		return array_values( array_map( fn ( Zaak $zaak ) => $zaak->attributesToArray(), $zaken ) );
	}

	/**
	 * Rebuilds the entities from cached rows, verifying again that they belong to the user.
	 *
	 * @param array<int, array<string, mixed>> $rows
	 *
	 * @return Zaak[]
	 */
	protected function to_zaken( array $rows, string $bsn ): array
	{
		return array_values(
			array_filter(
				array_map( fn ( array $row ) => new Zaak( $row ), array_filter( $rows, 'is_array' ) ),
				fn ( Zaak $zaak ) => $zaak->belongsTo( $bsn )
			)
		);
	}
}
