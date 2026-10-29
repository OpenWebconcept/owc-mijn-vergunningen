<?php

declare(strict_types=1);

/**
 * Phases of a conceptverzoek.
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
 * Aanvraag → Intake → Toetsen → Beoordeling → Afgerond.
 *
 * A conceptverzoek ends with an assessment instead of a decision, so there is no
 * ontwerpbesluit and no objection period.
 *
 * @since 0.1.0
 */
class ConceptverzoekPhases extends PhaseSet
{
	/**
	 * @inheritDoc
	 */
	public function definitions( Zaak $zaak ): array
	{
		return array(
			new PhaseDefinition( PhaseDefinition::AANVRAAG, __( 'Aanvraag', 'owc-mijn-vergunningen' ), 'Startdatum' ),
			new PhaseDefinition( PhaseDefinition::INTAKE, __( 'Intake', 'owc-mijn-vergunningen' ), 'Verzenddatum_Ontvangstbevestiging' ),
			new PhaseDefinition( PhaseDefinition::TOETSEN, __( 'Toetsen', 'owc-mijn-vergunningen' ) ),
			new PhaseDefinition( PhaseDefinition::BEOORDELING, __( 'Beoordeling', 'owc-mijn-vergunningen' ), 'Resultaatdatum' ),
			new PhaseDefinition( PhaseDefinition::AFGEROND, __( 'Afgerond', 'owc-mijn-vergunningen' ), 'Einddatum' ),
		);
	}
}
