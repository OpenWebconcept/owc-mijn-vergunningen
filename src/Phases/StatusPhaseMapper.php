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
 * There is no fixed list of statuses: they follow the CLO configuration and can change. Therefore:
 * - Afgerond is only used with proof: a final status, or a decision of which the Einddatum has passed;
 * - keywords in the status only select a phase before Afgerond;
 * - for any other status the phase is derived from the dates in the view.
 *
 * The phase can be an estimate, so the status itself should always be shown literally, and logged
 * when it is not in the exact map.
 *
 * @since 0.1.0
 */
class StatusPhaseMapper
{
	/**
	 * Final statuses. These only count when they are the whole status: as a keyword they would also
	 * match a phase that has been completed, e.g. "Toetsing wet- en regelgeving afgerond".
	 */
	public const DEFAULT_STATUS_MAP = array(
		'afgehandeld'        => PhaseDefinition::AFGEROND,
		'afgerond'           => PhaseDefinition::AFGEROND,
		'gesloten'           => PhaseDefinition::AFGEROND,
		'beëindigd'          => PhaseDefinition::AFGEROND,
		'ingetrokken'        => PhaseDefinition::AFGEROND,
		'buiten behandeling' => PhaseDefinition::AFGEROND,
	);

	/**
	 * Keywords per phase, checked in this order: the most specific first, e.g. "ontwerpbesluit"
	 * before "besluit". A keyword can't select Afgerond, see DEFAULT_STATUS_MAP.
	 */
	public const DEFAULT_KEYWORDS = array(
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
		PhaseDefinition::BEZWAARTERMIJN => PhaseDefinition::BEOORDELING,
	);

	public function map( Zaak $zaak, ?DateTimeImmutable $today = null ): PhaseProgress
	{
		$today       = $today ?? new DateTimeImmutable( 'today' );
		$definitions = PhaseSet::for( $zaak )->definitions( $zaak );
		$keys        = array_map( fn ( PhaseDefinition $definition ) => $definition->key, $definitions );
		$status      = $zaak->text( 'Actuele_Status' );

		$normalized  = trim( (string) preg_replace( '/\s+/u', ' ', mb_strtolower( $status ) ) );
		$source      = PhaseProgress::SOURCE_STATUS_MAP;
		$current_key = $this->key_from_status_map( $normalized, $keys, $zaak );

		if ( null === $current_key && $this->is_decided_and_ended( $zaak, $keys, $today ) ) {
			$source      = PhaseProgress::SOURCE_DATES;
			$current_key = PhaseDefinition::AFGEROND;
		}

		if ( null === $current_key ) {
			$source      = PhaseProgress::SOURCE_KEYWORD;
			$current_key = $this->key_from_keywords( $normalized, $keys, $zaak, $today );
		}

		if ( null === $current_key ) {
			$source      = PhaseProgress::SOURCE_DATES;
			$current_key = $this->key_from_dates( $zaak, $keys, $today );
		}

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

			// The Einddatum can be a planned date, so only show it once the zaak has ended.
			$hide_date = PhaseDefinition::AFGEROND === $definition->key && ! ( $is_completed && $this->is_reached( $zaak, 'Einddatum', $today ) );

			$steps[] = array(
				'definition' => $definition,
				'state'      => $state,
				'date'       => $hide_date ? null : $this->date( $zaak, $definition->date_field ),
			);
		}

		return new PhaseProgress( $steps, $current_key, $source, $status );
	}

	/**
	 * Whether the zaak is in the Afgerond phase. Used everywhere a zaak is presented as afgerond, so
	 * the overview and the detail page never contradict each other.
	 */
	public function is_completed( Zaak $zaak, ?DateTimeImmutable $today = null ): bool
	{
		return PhaseDefinition::AFGEROND === $this->map( $zaak, $today )->current_key;
	}

	/**
	 * An Einddatum in the past is no proof by itself: it can be a planned date that has been exceeded.
	 *
	 * @param Zaak              $zaak  The zaak.
	 * @param string[]          $keys  Keys of the phases of the zaak.
	 * @param DateTimeImmutable $today The current date.
	 */
	protected function is_decided_and_ended( Zaak $zaak, array $keys, DateTimeImmutable $today ): bool
	{
		if ( ! $this->is_reached( $zaak, 'Resultaatdatum', $today ) || ! $this->is_reached( $zaak, 'Einddatum', $today ) ) {
			return false;
		}

		$end_of_bezwaar = $this->date( $zaak, 'Einddatum_bezwaartermijn' );

		return ! in_array( PhaseDefinition::BEZWAARTERMIJN, $keys, true )
			|| null === $end_of_bezwaar
			|| $end_of_bezwaar->format( 'Y-m-d' ) < $today->format( 'Y-m-d' );
	}

	/**
	 * @param string   $normalized Normalized Actuele_Status of the zaak.
	 * @param string[] $keys       Keys of the phases of the zaak.
	 * @param Zaak     $zaak       Passed to the filter.
	 */
	protected function key_from_status_map( string $normalized, array $keys, Zaak $zaak ): ?string
	{
		if ( '' === $normalized ) {
			return null;
		}

		/**
		 * Exact mapping of (lowercase) statuses to phase keys, checked before the keywords. Takes
		 * precedence over the default map.
		 *
		 * @param array<string, string> $map
		 */
		$map = (array) apply_filters( 'owcmv::phases/status-map', array(), $zaak ) + self::DEFAULT_STATUS_MAP;

		return isset( $map[ $normalized ] ) && is_string( $map[ $normalized ] ) ? $this->resolve( $map[ $normalized ], $keys ) : null;
	}

	/**
	 * @param string            $normalized Normalized Actuele_Status of the zaak.
	 * @param string[]          $keys       Keys of the phases of the zaak.
	 * @param Zaak              $zaak       The zaak.
	 * @param DateTimeImmutable $today      The current date.
	 */
	protected function key_from_keywords( string $normalized, array $keys, Zaak $zaak, DateTimeImmutable $today ): ?string
	{
		if ( '' === $normalized ) {
			return null;
		}

		/**
		 * Keywords per phase key, checked in order. Keywords for Afgerond are ignored, use the
		 * "owcmv::phases/status-map" filter for final statuses.
		 *
		 * @param array<string, string[]> $keywords
		 */
		$keywords = (array) apply_filters( 'owcmv::phases/status-keywords', self::DEFAULT_KEYWORDS, $zaak );
		unset( $keywords[ PhaseDefinition::AFGEROND ] );

		foreach ( $keywords as $key => $phase_keywords ) {
			foreach ( (array) $phase_keywords as $keyword ) {
				if ( '' !== $keyword && str_contains( $normalized, mb_strtolower( (string) $keyword ) ) ) {
					// There is no bezwaartermijn before there is a decision.
					if ( PhaseDefinition::BEZWAARTERMIJN === $key && ! $this->is_reached( $zaak, 'Resultaatdatum', $today ) ) {
						$key = PhaseDefinition::BESLUITEN;
					}

					return $this->resolve( (string) $key, $keys );
				}
			}
		}

		return null;
	}

	/**
	 * Derives the current phase from the dates in the view, for statuses that are not mapped. Never
	 * returns Afgerond, see is_decided_and_ended().
	 *
	 * @param Zaak              $zaak  The zaak.
	 * @param string[]          $keys  Keys of the phases of the zaak.
	 * @param DateTimeImmutable $today The current date.
	 */
	protected function key_from_dates( Zaak $zaak, array $keys, DateTimeImmutable $today ): string
	{
		if ( $this->is_reached( $zaak, 'Resultaatdatum', $today ) ) {
			return in_array( PhaseDefinition::BEZWAARTERMIJN, $keys, true ) ? PhaseDefinition::BEZWAARTERMIJN : PhaseDefinition::BEOORDELING;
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

	protected function is_reached( Zaak $zaak, string $field, DateTimeImmutable $today ): bool
	{
		$date = $this->date( $zaak, $field );

		return $date instanceof DateTimeImmutable && $date->format( 'Y-m-d' ) <= $today->format( 'Y-m-d' );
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
