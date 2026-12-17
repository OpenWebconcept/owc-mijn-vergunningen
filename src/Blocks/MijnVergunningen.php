<?php

declare(strict_types=1);

/**
 * Overview of the vergunningsaanvragen of the logged in user.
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

use DateTimeImmutable;
use OWC\Centric\Entities\Zaak;
use OWC\MijnVergunningen\Phases\StatusPhaseMapper;
use OWC\MijnVergunningen\Services\LoggerService;
use OWC\MijnVergunningen\Services\VergunningenService;
use Throwable;

/**
 * Overview of the vergunningsaanvragen of the logged in user, split into lopende and afgeronde aanvragen.
 *
 * @since 0.1.0
 */
class MijnVergunningen extends Block
{
	/**
	 * @inheritDoc
	 */
	protected function render_block( array $attributes, string $bsn, VergunningenService $service ): string
	{
		try {
			$zaken = $service->for_bsn( $bsn );
		} catch ( Throwable $e ) {
			LoggerService::log_exception( $e, array( 'context' => 'Retrieving the vergunningsaanvragen failed.' ) );

			return $this->render_error( __( 'Je aanvragen kunnen op dit moment niet worden opgehaald. Probeer het later opnieuw.', 'owc-mijn-vergunningen' ) );
		}

		$zaken = $zaken->sortBy(
			function ( Zaak $zaak ) {
				$start = $zaak->getValue( 'Startdatum' );

				return $start instanceof DateTimeImmutable ? $start->getTimestamp() : null;
			},
			true
		);

		$per_page = max( 1, (int) ( $attributes['perPage'] ?? 20 ) );
		$mapper   = new StatusPhaseMapper();
		$current  = $zaken->filter( fn ( Zaak $zaak ) => ! $mapper->is_completed( $zaak ) )->take( $per_page );
		$finished = $zaken->filter( fn ( Zaak $zaak ) => $mapper->is_completed( $zaak ) )->take( $per_page );

		return owc_mijn_vergunningen_render_view(
			'owc-mijn-vergunningen-overview',
			array(
				'show_tabs'       => (bool) ( $attributes['showTabs'] ?? true ),
				'all_zaken'       => array_map( array( $this, 'map_zaak' ), $zaken->take( $per_page )->all() ),
				'current_zaken'   => array_map( array( $this, 'map_zaak' ), $current->all() ),
				'completed_zaken' => array_map( array( $this, 'map_zaak' ), $finished->all() ),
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
				'title'       => __( 'Mijn vergunningen', 'owc-mijn-vergunningen' ),
				'description' => __( 'Toont een overzicht van de vergunningsaanvragen van de ingelogde inwoner.', 'owc-mijn-vergunningen' ),
			)
		);
	}

	/**
	 * Props of the case card component.
	 */
	public function map_zaak( Zaak $zaak ): array
	{
		$sub_title = $zaak->text( 'Actuele_Status' );

		if ( $zaak->isOpgeschort() ) {
			$sub_title = trim( $sub_title . ' – ' . __( 'opgeschort', 'owc-mijn-vergunningen' ), ' –' );
		}

		return array(
			'appearance' => '',
			'title'      => $zaak->title(),
			'subTitle'   => $sub_title,
			'context'    => $zaak->formattedDate( 'Startdatum' ),
			'datetime'   => $zaak->formattedDate( 'Startdatum', 'Y-m-d' ),
			'href'       => $zaak->permalink(),
		);
	}
}
