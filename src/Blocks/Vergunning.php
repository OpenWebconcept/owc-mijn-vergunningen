<?php

declare(strict_types=1);

/**
 * Detail page of a vergunningsaanvraag.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Blocks;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use OWC\Centric\Entities\Zaak;
use OWC\MijnVergunningen\ContainerResolver;
use OWC\MijnVergunningen\Phases\PhaseDefinition;
use OWC\MijnVergunningen\Phases\PhaseProgress;
use OWC\MijnVergunningen\Phases\StatusPhaseMapper;
use OWC\MijnVergunningen\Presenters\FieldVisibility;
use OWC\MijnVergunningen\Providers\BlockServiceProvider;
use OWC\MijnVergunningen\Services\LoggerService;
use OWC\MijnVergunningen\Services\VergunningenService;
use Throwable;

/**
 * Detail page of a vergunningsaanvraag: progress, details, adviezen and leges.
 *
 * @since 0.1.0
 */
class Vergunning extends Block
{
	/**
	 * @inheritDoc
	 */
	protected function render_block( array $attributes, string $bsn, VergunningenService $service ): string
	{
		$zaaknummer = (string) get_query_var( BlockServiceProvider::QUERY_VAR );

		if ( 1 !== preg_match( '/^' . BlockServiceProvider::ZAAKNUMMER_PATTERN . '$/', $zaaknummer ) ) {
			return $this->render_error( __( 'Er is geen geldig zaaknummer opgegeven.', 'owc-mijn-vergunningen' ) );
		}

		try {
			$zaak = $service->find( $bsn, $zaaknummer );
		} catch ( Throwable $e ) {
			LoggerService::log_exception( $e, array( 'context' => 'Retrieving a vergunningsaanvraag failed.' ) );

			return $this->render_error( __( 'De aanvraag kan op dit moment niet worden opgehaald. Probeer het later opnieuw.', 'owc-mijn-vergunningen' ) );
		}

		if ( ! $zaak instanceof Zaak ) {
			return $this->render_error( __( 'De opgevraagde aanvraag is niet gevonden.', 'owc-mijn-vergunningen' ) );
		}

		$progress = ( new StatusPhaseMapper() )->map( $zaak );

		$this->log_unmapped_status( $progress );

		return owc_mijn_vergunningen_render_view(
			'owc-vergunning',
			array(
				'zaak'            => $zaak,
				'steps'           => $this->map_steps( $progress ),
				'status'          => $progress->status,
				'sections'        => ContainerResolver::make()->get( FieldVisibility::class )->sections( $zaak ),
				'data_age_notice' => $this->data_age_notice(),
			)
		);
	}

	/**
	 * @inheritDoc
	 */
	protected function render_placeholder(): string
	{
		return owc_mijn_vergunningen_render_view(
			'owc-block-editor-placeholder',
			array(
				'title'       => __( 'Detailpagina van een vergunningsaanvraag', 'owc-mijn-vergunningen' ),
				'description' => __( 'Toont de voortgang en details van een vergunningsaanvraag.', 'owc-mijn-vergunningen' ),
			)
		);
	}

	/**
	 * Logs every status that is not in the exact map, so the map can be completed from practice.
	 */
	protected function log_unmapped_status( PhaseProgress $progress ): void
	{
		if ( ! $progress->has_unmapped_status() ) {
			return;
		}

		$by_keyword = PhaseProgress::SOURCE_KEYWORD === $progress->source;

		LoggerService::log_once_per_day(
			$by_keyword ? 'info' : 'warning',
			sprintf(
				'Unmapped CLO status "%s", phase "%s" is derived from %s. Add it to the "owcmv::phases/status-map" filter.',
				$progress->status,
				$progress->current_key,
				$by_keyword ? 'a keyword' : 'the dates'
			)
		);
	}

	/**
	 * Props of the process steps component.
	 */
	protected function map_steps( PhaseProgress $progress ): array
	{
		return array_map(
			function ( array $step ) {
				/** @var PhaseDefinition $definition */
				$definition = $step['definition'];
				$date       = FieldVisibility::format_date( $step['date'] );

				return array(
					'id'     => 'step-' . $definition->key,
					'title'  => $definition->label,
					'status' => $step['state'],
					'date'   => $definition->date_is_deadline || '' === $date ? null : $date,
					/* translators: %s: date */
					'meta'   => $definition->date_is_deadline && '' !== $date ? sprintf( __( 'Tot en met %s', 'owc-mijn-vergunningen' ), $date ) : null,
				);
			},
			$progress->steps
		);
	}
}
