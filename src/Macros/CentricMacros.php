<?php

declare(strict_types=1);

/**
 * Macros on the entities of owc/centric-api.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Macros;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use DateTimeImmutable;
use OWC\Centric\Entities\Zaak;
use OWC\MijnVergunningen\Phases\PhaseSet;
use OWC\MijnVergunningen\Presenters\FieldVisibility;
use OWC\MijnVergunningen\Providers\BlockServiceProvider;

/**
 * Macros on the entities of owc/centric-api.
 *
 * @since 0.1.0
 */
class CentricMacros
{
	public static function register(): void
	{
		Zaak::macro(
			'permalink',
			function (): string {
				return BlockServiceProvider::permalink( $this->zaaknummer() );
			}
		);

		Zaak::macro(
			'title',
			function (): string {
				foreach ( array( 'Zaakomschrijving', 'Zaaktype', 'Zaaknr' ) as $field ) {
					if ( '' !== $this->text( $field ) ) {
						return $this->text( $field );
					}
				}

				return '';
			}
		);

		Zaak::macro(
			'formattedDate',
			function ( string $field, string $format = 'j F Y' ): string {
				$date = $this->getValue( $field );

				return FieldVisibility::format_date( $date instanceof DateTimeImmutable ? $date : null, $format );
			}
		);

		Zaak::macro(
			'isConceptverzoek',
			function (): bool {
				return PhaseSet::is_conceptverzoek( $this );
			}
		);

		Zaak::macro(
			'legesFormatted',
			function (): string {
				$amount = $this->getValue( 'Legesbedrag' );

				return FieldVisibility::format_money( is_float( $amount ) ? $amount : null );
			}
		);
	}
}
