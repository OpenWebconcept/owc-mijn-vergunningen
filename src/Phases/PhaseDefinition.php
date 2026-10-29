<?php

declare(strict_types=1);

/**
 * A phase in the progress of a vergunningsaanvraag.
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

/**
 * A phase in the progress of a vergunningsaanvraag.
 *
 * @since 0.1.0
 */
final class PhaseDefinition
{
	public const AANVRAAG       = 'aanvraag';
	public const INTAKE         = 'intake';
	public const TOETSEN        = 'toetsen';
	public const ONTWERPBESLUIT = 'ontwerpbesluit';
	public const BESLUITEN      = 'besluiten';
	public const BEOORDELING    = 'beoordeling';
	public const BEZWAARTERMIJN = 'bezwaartermijn';
	public const AFGEROND       = 'afgerond';

	/**
	 * @param string      $key              One of the constants of this class.
	 * @param string      $label            Shown to the user.
	 * @param string|null $date_field       Field of the view with the date this phase was reached.
	 * @param bool        $date_is_deadline Whether the date is the end of the phase instead of its start.
	 */
	public function __construct(
		public readonly string $key,
		public readonly string $label,
		public readonly ?string $date_field = null,
		public readonly bool $date_is_deadline = false
	) {
	}
}
