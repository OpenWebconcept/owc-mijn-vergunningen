<?php

declare(strict_types=1);

/**
 * The progress of a vergunningsaanvraag through its phases.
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

/**
 * The progress of a vergunningsaanvraag through its phases.
 *
 * @since 0.1.0
 */
final class PhaseProgress
{
	public const CHECKED     = 'checked';
	public const CURRENT     = 'current';
	public const NOT_CHECKED = 'not-checked';

	/**
	 * @param array<int, array{definition: PhaseDefinition, state: string, date: ?DateTimeImmutable}> $steps
	 * @param string                                                                                  $current_key       Key of the current phase.
	 * @param bool                                                                                    $matched_by_status Whether the current phase is derived from Actuele_Status, or from the dates.
	 * @param string                                                                                  $status            Actuele_Status, as received.
	 */
	public function __construct(
		public readonly array $steps,
		public readonly string $current_key,
		public readonly bool $matched_by_status,
		public readonly string $status
	) {
	}

	/**
	 * Whether the status is not (yet) mapped to a phase. Such a status is shown literally and logged.
	 */
	public function has_unknown_status(): bool
	{
		return '' !== $this->status && ! $this->matched_by_status;
	}
}
