<?php

declare(strict_types=1);

use OWC\Centric\Entities\Zaak;
use OWC\MijnVergunningen\Phases\PhaseDefinition;
use OWC\MijnVergunningen\Phases\PhaseProgress;
use OWC\MijnVergunningen\Phases\StatusPhaseMapper;

function phase_states( PhaseProgress $progress ): array
{
	$states = array();

	foreach ( $progress->steps as $step ) {
		$states[ $step['definition']->key ] = $step['state'];
	}

	return $states;
}

$today = new DateTimeImmutable( '2025-07-01' );

it( 'uses the phases of an omgevingsvergunning with a regular procedure', function () use ( $today ) {
	$progress = ( new StatusPhaseMapper() )->map( new Zaak( array( 'Zaaktype' => 'Omgevingsvergunning', 'Actuele_Status' => 'Toetsen aanvraag' ) ), $today );

	expect( phase_states( $progress ) )->toBe(
		array(
			'aanvraag'       => 'checked',
			'intake'         => 'checked',
			'toetsen'        => 'current',
			'besluiten'      => 'not-checked',
			'bezwaartermijn' => 'not-checked',
			'afgerond'       => 'not-checked',
		)
	)->and( $progress->matched_by_status )->toBeTrue()
		->and( $progress->has_unknown_status() )->toBeFalse();
} );

it( 'adds the ontwerpbesluit phase for the uitgebreide procedure', function () use ( $today ) {
	$zaak     = new Zaak( array( 'Zaaktype' => 'Omgevingsvergunning', 'Procedure' => 'Uitgebreide procedure', 'Actuele_Status' => 'Ontwerpbesluit ter inzage' ) );
	$progress = ( new StatusPhaseMapper() )->map( $zaak, $today );

	expect( array_keys( phase_states( $progress ) ) )->toContain( 'ontwerpbesluit' )
		->and( $progress->current_key )->toBe( PhaseDefinition::ONTWERPBESLUIT );
} );

it( 'uses beoordeling instead of besluiten for a conceptverzoek', function () use ( $today ) {
	$zaak     = new Zaak( array( 'Zaaktype' => 'Conceptverzoek', 'Actuele_Status' => 'Besluit nemen' ) );
	$progress = ( new StatusPhaseMapper() )->map( $zaak, $today );

	expect( array_keys( phase_states( $progress ) ) )->toBe( array( 'aanvraag', 'intake', 'toetsen', 'beoordeling', 'afgerond' ) )
		->and( $progress->current_key )->toBe( PhaseDefinition::BEOORDELING );
} );

it( 'marks every phase as checked when the zaak is afgerond', function () use ( $today ) {
	$progress = ( new StatusPhaseMapper() )->map( new Zaak( array( 'Zaaktype' => 'Conceptverzoek', 'Actuele_Status' => 'Afgehandeld' ) ), $today );

	expect( array_unique( phase_states( $progress ) ) )->toBe( array( 'aanvraag' => 'checked' ) );
} );

it( 'derives the phase from the dates for an unknown status, and reports it', function ( array $data, string $expected ) use ( $today ) {
	$progress = ( new StatusPhaseMapper() )->map( new Zaak( array( 'Zaaktype' => 'Omgevingsvergunning', 'Actuele_Status' => 'Stap 7b' ) + $data ), $today );

	expect( $progress->current_key )->toBe( $expected )
		->and( $progress->has_unknown_status() )->toBeTrue()
		->and( $progress->status )->toBe( 'Stap 7b' );
} )->with(
	array(
		'only started'             => array( array( 'Startdatum' => '2025-05-26' ), 'aanvraag' ),
		'ontvangstbevestiging'     => array( array( 'Verzenddatum_Ontvangstbevestiging' => '2025-05-27' ), 'intake' ),
		'adviezen'                 => array( array( 'Adviezen' => '<table><tr><th>Adviestype</th></tr><tr><td>Welstand</td></tr></table>' ), 'toetsen' ),
		'decision, bezwaar open'   => array( array( 'Resultaatdatum' => '2025-06-20', 'Einddatum_bezwaartermijn' => '2025-08-01' ), 'bezwaartermijn' ),
		'decision, bezwaar closed' => array( array( 'Resultaatdatum' => '2025-04-01', 'Einddatum_bezwaartermijn' => '2025-05-13' ), 'afgerond' ),
		'einddatum'                => array( array( 'Einddatum' => '2025-06-01' ), 'afgerond' ),
		'einddatum today'          => array( array( 'Einddatum' => '2025-07-01' ), 'afgerond' ),
		'einddatum in the future'  => array( array( 'Einddatum' => '2025-09-01', 'Verzenddatum_Ontvangstbevestiging' => '2025-05-27' ), 'intake' ),
	)
);

it( 'uses the exact status map before the keywords', function () use ( $today ) {
	owcmv_test_filter( 'owcmv::phases/status-map', fn () => array( 'stap 7b' => PhaseDefinition::INTAKE ) );

	$progress = ( new StatusPhaseMapper() )->map( new Zaak( array( 'Actuele_Status' => '  Stap   7B ' ) ), $today );

	expect( $progress->current_key )->toBe( PhaseDefinition::INTAKE )
		->and( $progress->has_unknown_status() )->toBeFalse();
} );

it( 'does not report an empty status as unknown', function () use ( $today ) {
	expect( ( new StatusPhaseMapper() )->map( new Zaak( array() ), $today )->has_unknown_status() )->toBeFalse();
} );

it( 'shows the deadline of the bezwaartermijn as its date', function () use ( $today ) {
	$progress = ( new StatusPhaseMapper() )->map( new Zaak( array( 'Einddatum_bezwaartermijn' => '2025-08-01', 'Actuele_Status' => 'Bezwaartermijn loopt' ) ), $today );
	$step     = array_values( array_filter( $progress->steps, fn ( $step ) => 'bezwaartermijn' === $step['definition']->key ) )[0];

	expect( $step['definition']->date_is_deadline )->toBeTrue()
		->and( $step['date']->format( 'Y-m-d' ) )->toBe( '2025-08-01' )
		->and( $step['state'] )->toBe( 'current' );
} );

it( 'only gives the afgerond phase a date once the zaak is afgerond', function ( string $status, string $end, ?string $expected ) use ( $today ) {
	$zaak     = new Zaak( array( 'Zaaktype' => 'Omgevingsvergunning', 'Actuele_Status' => $status, 'Einddatum' => $end ) );
	$progress = ( new StatusPhaseMapper() )->map( $zaak, $today );
	$step     = array_values( array_filter( $progress->steps, fn ( $step ) => 'afgerond' === $step['definition']->key ) )[0];

	expect( $step['date']?->format( 'Y-m-d' ) )->toBe( $expected );
} )->with(
	array(
		'ontwerpbesluit, future einddatum' => array( 'Ontwerpbesluit ter inzage', '2025-09-01', null ),
		'ontwerpbesluit, past einddatum'   => array( 'Ontwerpbesluit ter inzage', '2025-06-01', null ),
		'afgehandeld'                      => array( 'Afgehandeld', '2025-06-01', '2025-06-01' ),
	)
);
