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
	 * How the current phase was determined.
	 */
	public const SOURCE_STATUS_MAP = 'status-map';
	public const SOURCE_KEYWORD    = 'keyword';
	public const SOURCE_DATES      = 'dates';

	/**
	 * @param array<int, array{definition: PhaseDefinition, state: string, date: ?DateTimeImmutable}> $steps
	 * @param string                                                                                  $current_key Key of the current phase.
	 * @param string                                                                                  $source      One of the SOURCE_ constants.
	 * @param string                                                                                  $status      Actuele_Status, as received.
	 */
	public function __construct(
		public readonly array $steps,
		public readonly string $current_key,
		public readonly string $source,
		public readonly string $status
	) {
	}

	/**
	 * Whether the status is not in the exact map, so the phase is an estimate. Such a status is logged.
	 */
	public function has_unmapped_status(): bool
	{
		return '' !== $this->status && self::SOURCE_STATUS_MAP !== $this->source;
	}
}
