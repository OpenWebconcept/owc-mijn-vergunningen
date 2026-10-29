<?php

declare(strict_types=1);

/**
 * Phases of an omgevingsvergunning.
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
 * Aanvraag → Intake → Toetsen → (Ontwerpbesluit) → Besluiten → Bezwaartermijn → Afgerond.
 *
 * The Ontwerpbesluit phase only applies to the uitgebreide procedure.
 *
 * @since 0.1.0
 */
class OmgevingsvergunningPhases extends PhaseSet
{
	/**
	 * @inheritDoc
	 */
	public function definitions( Zaak $zaak ): array
	{
		$definitions = array(
			new PhaseDefinition( PhaseDefinition::AANVRAAG, __( 'Aanvraag', 'owc-mijn-vergunningen' ), 'Startdatum' ),
			new PhaseDefinition( PhaseDefinition::INTAKE, __( 'Intake', 'owc-mijn-vergunningen' ), 'Verzenddatum_Ontvangstbevestiging' ),
			new PhaseDefinition( PhaseDefinition::TOETSEN, __( 'Toetsen', 'owc-mijn-vergunningen' ) ),
		);

		if ( $this->has_ontwerpbesluit( $zaak ) ) {
			$definitions[] = new PhaseDefinition( PhaseDefinition::ONTWERPBESLUIT, __( 'Ontwerpbesluit', 'owc-mijn-vergunningen' ), 'Verzenddatum_Ontwerpbesluit' );
		}

		$definitions[] = new PhaseDefinition( PhaseDefinition::BESLUITEN, __( 'Besluiten', 'owc-mijn-vergunningen' ), 'Resultaatdatum' );
		$definitions[] = new PhaseDefinition( PhaseDefinition::BEZWAARTERMIJN, __( 'Bezwaartermijn', 'owc-mijn-vergunningen' ), 'Einddatum_bezwaartermijn', true );
		$definitions[] = new PhaseDefinition( PhaseDefinition::AFGEROND, __( 'Afgerond', 'owc-mijn-vergunningen' ), 'Einddatum' );

		return $definitions;
	}

	protected function has_ontwerpbesluit( Zaak $zaak ): bool
	{
		return $zaak->hasOntwerpbesluit()
			|| str_contains( mb_strtolower( $zaak->text( 'Procedure' ) ), 'uitgebreid' )
			|| str_contains( mb_strtolower( $zaak->text( 'Actuele_Status' ) ), 'ontwerp' );
	}
}
