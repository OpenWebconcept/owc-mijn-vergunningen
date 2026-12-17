<?php

declare(strict_types=1);

/**
 * Maps the status and dates of a zaak to its current phase.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Phases;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use DateTimeImmutable;
use OWC\Centric\Entities\Zaak;

/**
 * Maps Actuele_Status to the current phase.
 *
 * There is no fixed list of statuses: they follow the CLO configuration and can change. Known
 * statuses are mapped with an exact map and keywords (both filterable). For an unknown status the
 * phase is derived from the dates in the view; the status itself is still shown literally, and
 * should be logged so the mapping can be updated.
 *
 * @since 0.1.0
 */
class StatusPhaseMapper
{
	/**
	 * Keywords per phase, checked in this order: the most specific first, e.g. "ontwerpbesluit"
	 * before "besluit". Verify against the actual CLO statuses in phase 1.
	 */
	public const DEFAULT_KEYWORDS = array(
		PhaseDefinition::AFGEROND       => array( 'afgehandeld', 'afgerond', 'gesloten', 'beëindigd', 'ingetrokken', 'buiten behandeling' ),
		PhaseDefinition::BEZWAARTERMIJN => array( 'bezwaar' ),
		PhaseDefinition::ONTWERPBESLUIT => array( 'ontwerp', 'zienswijze', 'ter inzage' ),
		PhaseDefinition::BEOORDELING    => array( 'beoordel' ),
		PhaseDefinition::BESLUITEN      => array( 'besluit', 'beschikking' ),
		PhaseDefinition::TOETSEN        => array( 'toets', 'advies', 'inhoudelijk' ),
		PhaseDefinition::INTAKE         => array( 'intake', 'volledigheid', 'ontvankelijk', 'aanvull' ),
		PhaseDefinition::AANVRAAG       => array( 'ontvangen', 'ingediend', 'registr', 'nieuw' ),
	);

	/**
	 * Phase to use when a status maps to a phase this type of aanvraag does not have.
	 */
	protected const FALLBACKS = array(
		PhaseDefinition::BEOORDELING    => PhaseDefinition::BESLUITEN,
		PhaseDefinition::BESLUITEN      => PhaseDefinition::BEOORDELING,
		PhaseDefinition::ONTWERPBESLUIT => PhaseDefinition::TOETSEN,
		PhaseDefinition::BEZWAARTERMIJN => PhaseDefinition::AFGEROND,
	);

	public function map( Zaak $zaak, ?DateTimeImmutable $today = null ): PhaseProgress
	{
		$today       = $today ?? new DateTimeImmutable( 'today' );
		$definitions = PhaseSet::for( $zaak )->definitions( $zaak );
		$keys        = array_map( fn ( PhaseDefinition $definition ) => $definition->key, $definitions );
		$status      = $zaak->text( 'Actuele_Status' );

		$current_key       = $this->key_from_status( $status, $keys, $zaak );
		$matched_by_status = null !== $current_key;
		$current_key       = $current_key ?? $this->key_from_dates( $zaak, $keys, $today );

		$current_index = (int) array_search( $current_key, $keys, true );
		$is_completed  = PhaseDefinition::AFGEROND === $current_key;
		$steps         = array();

		foreach ( $definitions as $index => $definition ) {
			if ( $index < $current_index || $is_completed ) {
				$state = PhaseProgress::CHECKED;
			} elseif ( $index === $current_index ) {
				$state = PhaseProgress::CURRENT;
			} else {
				$state = PhaseProgress::NOT_CHECKED;
			}

			// The Einddatum can be set before the zaak has ended, so only show it once it has.
			$hide_date = PhaseDefinition::AFGEROND === $definition->key && ! $is_completed;

			$steps[] = array(
				'definition' => $definition,
				'state'      => $state,
				'date'       => $hide_date ? null : $this->date( $zaak, $definition->date_field ),
			);
		}

		return new PhaseProgress( $steps, $current_key, $matched_by_status, $status );
	}

	/**
	 * @param string   $status Actuele_Status of the zaak.
	 * @param string[] $keys   Keys of the phases of the zaak.
	 * @param Zaak     $zaak   Passed to the filters.
	 */
	protected function key_from_status( string $status, array $keys, Zaak $zaak ): ?string
	{
		$normalized = trim( (string) preg_replace( '/\s+/u', ' ', mb_strtolower( $status ) ) );

		if ( '' === $normalized ) {
			return null;
		}

		/**
		 * Exact mapping of (lowercase) statuses to phase keys, checked before the keywords.
		 *
		 * @param array<string, string> $map
		 */
		$map = (array) apply_filters( 'owcmv::phases/status-map', array(), $zaak );

		if ( isset( $map[ $normalized ] ) && is_string( $map[ $normalized ] ) ) {
			return $this->resolve( $map[ $normalized ], $keys );
		}

		/**
		 * Keywords per phase key, checked in order.
		 *
		 * @param array<string, string[]> $keywords
		 */
		$keywords = (array) apply_filters( 'owcmv::phases/status-keywords', self::DEFAULT_KEYWORDS, $zaak );

		foreach ( $keywords as $key => $phase_keywords ) {
			foreach ( (array) $phase_keywords as $keyword ) {
				if ( '' !== $keyword && str_contains( $normalized, mb_strtolower( (string) $keyword ) ) ) {
					return $this->resolve( (string) $key, $keys );
				}
			}
		}

		return null;
	}

	/**
	 * Derives the current phase from the dates in the view, for statuses that are not mapped.
	 *
	 * @param Zaak              $zaak  The zaak.
	 * @param string[]          $keys  Keys of the phases of the zaak.
	 * @param DateTimeImmutable $today The current date.
	 */
	protected function key_from_dates( Zaak $zaak, array $keys, DateTimeImmutable $today ): string
	{
		$has_bezwaartermijn  = in_array( PhaseDefinition::BEZWAARTERMIJN, $keys, true );
		$end_of_bezwaar      = $this->date( $zaak, 'Einddatum_bezwaartermijn' );
		$bezwaar_not_expired = ! $end_of_bezwaar instanceof DateTimeImmutable || $end_of_bezwaar >= $today;

		if ( $zaak->isAfgerond( $today ) ) {
			return $has_bezwaartermijn && $end_of_bezwaar && $end_of_bezwaar >= $today ? PhaseDefinition::BEZWAARTERMIJN : PhaseDefinition::AFGEROND;
		}

		if ( $this->date( $zaak, 'Resultaatdatum' ) ) {
			return $has_bezwaartermijn && $bezwaar_not_expired ? PhaseDefinition::BEZWAARTERMIJN : PhaseDefinition::AFGEROND;
		}

		if ( $this->date( $zaak, 'Verzenddatum_Ontwerpbesluit' ) && in_array( PhaseDefinition::ONTWERPBESLUIT, $keys, true ) ) {
			return PhaseDefinition::ONTWERPBESLUIT;
		}

		if ( '' !== $zaak->text( 'Adviezen' ) && array() !== $zaak->adviezen() ) {
			return PhaseDefinition::TOETSEN;
		}

		if ( $this->date( $zaak, 'Verzenddatum_Ontvangstbevestiging' ) ) {
			return PhaseDefinition::INTAKE;
		}

		return PhaseDefinition::AANVRAAG;
	}

	/**
	 * @param string   $key  Phase key from the status mapping.
	 * @param string[] $keys Keys of the phases of the zaak.
	 */
	protected function resolve( string $key, array $keys ): ?string
	{
		if ( in_array( $key, $keys, true ) ) {
			return $key;
		}

		$fallback = self::FALLBACKS[ $key ] ?? null;

		return null !== $fallback && in_array( $fallback, $keys, true ) ? $fallback : null;
	}

	protected function date( Zaak $zaak, ?string $field ): ?DateTimeImmutable
	{
		if ( null === $field ) {
			return null;
		}

		$value = $zaak->getValue( $field );

		return $value instanceof DateTimeImmutable ? $value : null;
	}
}
