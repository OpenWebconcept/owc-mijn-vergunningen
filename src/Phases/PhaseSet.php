<?php

declare(strict_types=1);

/**
 * The phases of a type of vergunningsaanvraag.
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

use OWC\Centric\Entities\Zaak;

/**
 * The phases of a type of vergunningsaanvraag.
 *
 * @since 0.1.0
 */
abstract class PhaseSet
{
	/**
	 * @return PhaseDefinition[]
	 */
	abstract public function definitions( Zaak $zaak ): array;

	public static function for( Zaak $zaak ): self
	{
		return self::is_conceptverzoek( $zaak ) ? new ConceptverzoekPhases() : new OmgevingsvergunningPhases();
	}

	/**
	 * The zaaktypen follow the CLO configuration, so a conceptverzoek is recognized by name.
	 */
	public static function is_conceptverzoek( Zaak $zaak ): bool
	{
		$is_conceptverzoek = str_contains( mb_strtolower( $zaak->text( 'Zaaktype' ) ), 'concept' );

		return (bool) apply_filters( 'owcmv::phases/is-conceptverzoek', $is_conceptverzoek, $zaak );
	}
}
