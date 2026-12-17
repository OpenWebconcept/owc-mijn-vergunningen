<?php

declare(strict_types=1);

use OWC\Centric\Entities\Zaak;
use OWC\MijnVergunningen\Presenters\FieldVisibility;

function fixture_zaak( string $zaaknummer ): Zaak
{
	$json = file_get_contents( dirname( __DIR__, 1 ) . '/Fixtures/zaakoverview-900251682.json' );

	foreach ( json_decode( $json, true )['value'] as $row ) {
		if ( $row['Zaaknr'] === $zaaknummer ) {
			return new Zaak( $row );
		}
	}

	throw new RuntimeException( 'Unknown fixture' );
}

function section_rows( array $sections, string $key ): array
{
	foreach ( $sections as $section ) {
		if ( $section['key'] === $key ) {
			return array_column( $section['rows'], null, 'label' );
		}
	}

	return array();
}

function section_keys( array $sections ): array
{
	return array_column( $sections, 'key' );
}

$today = new DateTimeImmutable( '2025-08-01' );

it( 'shows the sections of an omgevingsvergunning and hides empty ones', function () use ( $today ) {
	$sections = ( new FieldVisibility() )->sections( fixture_zaak( '2025OPA045703' ), $today );

	expect( section_keys( $sections ) )->toBe( array( 'aanvraag', 'termijnen', 'toetsen', 'publicaties', 'leges' ) );
} );

it( 'never shows the bsn', function () use ( $today ) {
	$sections = ( new FieldVisibility() )->sections( fixture_zaak( '2025OPA045703' ), $today );

	expect( json_encode( $sections ) )->not->toContain( '900251682' );
} );

it( 'hides the procedure, publications and objection fields for a conceptverzoek', function () use ( $today ) {
	$zaak     = new Zaak(
		array(
			'Zaaktype'                 => 'Conceptverzoek',
			'Procedure'                => 'Regulier',
			'Publ_Aanvraag'            => '2025-05-01',
			'Resultaat_Label'          => 'Positief advies',
			'Resultaatdatum'           => '2025-05-12',
			'Einddatum_bezwaartermijn' => '2025-06-23',
		)
	);
	$sections = ( new FieldVisibility() )->sections( $zaak, $today );

	expect( section_keys( $sections ) )->toBe( array( 'aanvraag', 'besluit' ) )
		->and( $sections[1]['title'] )->toBe( 'Beoordeling' )
		->and( array_keys( section_rows( $sections, 'besluit' ) ) )->toBe( array( 'Resultaat', 'Datum beoordeling' ) )
		->and( section_rows( $sections, 'aanvraag' ) )->not->toHaveKey( 'Procedure' );
} );

it( 'only labels the einddatum as afgerond when the zaak is afgerond', function ( array $data, array $expected ) use ( $today ) {
	$rows = section_rows( ( new FieldVisibility() )->sections( new Zaak( $data ), $today ), 'aanvraag' );

	expect( array_values( array_intersect( array_keys( $rows ), array( 'Afgerond op', 'Verwachte einddatum' ) ) ) )->toBe( $expected );
} )->with(
	array(
		'future'                => array( array( 'Einddatum' => '2025-08-02' ), array( 'Verwachte einddatum' ) ),
		'past without decision' => array( array( 'Einddatum' => '2025-07-31' ), array( 'Verwachte einddatum' ) ),
		'past with decision'    => array( array( 'Einddatum' => '2025-07-31', 'Resultaatdatum' => '2025-06-01' ), array( 'Afgerond op' ) ),
		'final status'          => array( array( 'Einddatum' => '2025-08-01', 'Actuele_Status' => 'Afgehandeld' ), array( 'Afgerond op' ) ),
		'final status, future'  => array( array( 'Einddatum' => '2025-08-02', 'Actuele_Status' => 'Ingetrokken' ), array() ),
	)
);

it( 'shows a warning while a verlenging applies', function () use ( $today ) {
	$zaak = fixture_zaak( '2025OPA045703' ); // Verlenging AWB from 21 July until 1 September 2025.
	$rows = section_rows( ( new FieldVisibility() )->sections( $zaak, $today ), 'termijnen' );

	expect( $rows['Verlenging (Awb)']['warning'] )->toBeTrue()
		->and( $rows['Verlenging (Awb)']['value'] )->toBe( '21 July 2025 tot en met 1 September 2025' );

	$rows = section_rows( ( new FieldVisibility() )->sections( $zaak, new DateTimeImmutable( '2025-09-02' ) ), 'termijnen' );

	expect( $rows['Verlenging (Awb)']['warning'] )->toBeFalse();
} );

it( 'shows a warning while the aanvraag is opgeschort', function () use ( $today ) {
	$rows = section_rows( ( new FieldVisibility() )->sections( new Zaak( array( 'Indicatie_Opschorting' => 'J' ) ), $today ), 'termijnen' );

	expect( $rows['Opschorting']['warning'] )->toBeTrue()
		->and( $rows['Opschorting']['value'] )->toBe( 'De aanvraag is opgeschort' );
} );

it( 'adds info texts to rows and sections', function () use ( $today ) {
	$presenter = new FieldVisibility(
		array(
			'status'   => 'Uitleg over de status',
			'adviezen' => 'Uitleg over adviezen',
		)
	);
	$sections  = $presenter->sections( fixture_zaak( '2025OPA045703' ), $today );
	$toetsen   = array_values( array_filter( $sections, fn ( $section ) => 'toetsen' === $section['key'] ) )[0];

	expect( section_rows( $sections, 'aanvraag' )['Status']['info'] )->toBe( 'Uitleg over de status' )
		->and( section_rows( $sections, 'aanvraag' )['Procedure']['info'] )->toBeNull()
		->and( $toetsen['info'] )->toBe( 'Uitleg over adviezen' )
		->and( $toetsen['adviezen'] )->toHaveCount( 2 );
} );

it( 'formats leges and links to the legesverordening', function () use ( $today ) {
	$rows = section_rows( ( new FieldVisibility() )->sections( fixture_zaak( '2025OPA045703' ), $today ), 'leges' );

	expect( $rows['Legesbedrag']['value'] )->toBe( '€ 1.234,50' )
		->and( $rows['Legesverordening']['url'] )->toBe( 'https://www.roosendaal.nl/legesverordening-2025' );
} );

it( 'only links to http(s) urls, with a fallback for the legesverordening', function () use ( $today ) {
	$zaak = new Zaak(
		array(
			'Legesbedrag'   => '100',
			'Leges_Url'     => 'javascript:alert(1)',
			'Publ_Aanvraag' => 'data:text/html,<script>alert(1)</script>',
		)
	);
	$sections = ( new FieldVisibility( array(), 'https://example.test/leges' ) )->sections( $zaak, $today );

	expect( section_rows( $sections, 'leges' )['Legesverordening']['url'] )->toBe( 'https://example.test/leges' )
		->and( section_rows( $sections, 'publicaties' )['Publicatie aanvraag']['url'] )->toBeNull();
} );

it( 'hides leges without an amount', function () use ( $today ) {
	$sections = ( new FieldVisibility() )->sections( new Zaak( array( 'Legesbedrag' => 0, 'Leges_Url' => 'https://example.test' ) ), $today );

	expect( section_keys( $sections ) )->not->toContain( 'leges' );
} );

it( 'allows hiding fields with a filter', function () use ( $today ) {
	owcmv_test_filter( 'owcmv::presenter/hidden-fields', fn ( array $hidden ) => array_merge( $hidden, array( 'Behandelaar' ) ) );

	$rows = section_rows( ( new FieldVisibility() )->sections( fixture_zaak( '2025OPA045703' ), $today ), 'aanvraag' );

	expect( $rows )->not->toHaveKey( 'Behandelaar' )->toHaveKey( 'Zaaknummer' );
} );
