<?php

declare(strict_types=1);

use OWC\Centric\ApiUrlCollection;
use OWC\Centric\Clients\Maatwerkview\Client;
use OWC\Centric\Contracts\TokenAuthenticator;
use OWC\Centric\Http\RequestClientInterface;
use OWC\Centric\Http\RequestOptions;
use OWC\Centric\Http\Response;
use OWC\Centric\Http\SslCertificatesStore;
use OWC\MijnVergunningen\Services\VergunningenService;
use OWC\MijnVergunningen\Services\ZakenCache;

function fake_client( array &$requests, array $rows ): Client
{
	$http = new class() implements RequestClientInterface {
		public array $requests = array();
		public array $rows     = array();
		public function __construct( ?RequestOptions $options = null ) {}
		public function setRequestOptions( RequestOptions $options ): self { return $this; }
		public function getRequestOptions(): RequestOptions { return new RequestOptions(); }
		public function addSslCertificates( SslCertificatesStore $store ): self { return $this; }
		public function post( string $url, mixed $body, ?RequestOptions $options = null ): Response { throw new RuntimeException(); }
		public function delete( string $url, ?RequestOptions $options = null ): Response { throw new RuntimeException(); }
		public function get( string $url, ?RequestOptions $options = null ): Response
		{
			$this->requests[] = $url;

			return new Response( array(), array( 'code' => 200 ), json_encode( array( 'value' => $this->rows ) ) );
		}
	};

	$http->requests = &$requests;
	$http->rows     = $rows;

	$auth = new class() implements TokenAuthenticator {
		public function generateToken(): string { return 'token'; }
		public function getAuthString(): string { return 'Bearer token'; }
		public function invalidate(): void {}
	};

	return new Client( $http, $auth, ( new ApiUrlCollection() )->setBaseUrl( 'https://example.test/odata' ), 'test' );
}

it( 'caches the rows under a key without the bsn', function () {
	$requests = array();
	$service  = new VergunningenService( fake_client( $requests, array( array( 'Burgerservicenummer' => '900251682', 'Zaaknr' => 'A' ) ) ), new ZakenCache( 60 ) );

	$service->for_bsn( '900251682' );
	$zaken = $service->for_bsn( '900251682' );

	expect( $requests )->toHaveCount( 1 )
		->and( $zaken->first()->zaaknummer() )->toBe( 'A' )
		->and( implode( ',', array_keys( $GLOBALS['owcmv_test_transients'] ) ) )->not->toContain( '900251682' )
		->and( serialize( $GLOBALS['owcmv_test_transients'] ) )->not->toContain( 'Client' );
} );

it( 'does not cache when the cache is disabled', function () {
	$requests = array();
	$service  = new VergunningenService( fake_client( $requests, array() ), new ZakenCache( 0 ) );

	$service->for_bsn( '900251682' );
	$service->for_bsn( '900251682' );

	expect( $requests )->toHaveCount( 2 )->and( $GLOBALS['owcmv_test_transients'] )->toBe( array() );
} );

it( 'verifies cached rows belong to the user', function () {
	$requests = array();
	$cache    = new ZakenCache( 60 );
	$service  = new VergunningenService( fake_client( $requests, array() ), $cache );

	$cache->set( 'test', '900251682', 'overview', array( array( 'Burgerservicenummer' => '123456782', 'Zaaknr' => 'B' ) ) );

	expect( $service->for_bsn( '900251682' ) )->toHaveCount( 0 );
} );

it( 'caches a missing zaak as well', function () {
	$requests = array();
	$service  = new VergunningenService( fake_client( $requests, array() ), new ZakenCache( 60 ) );

	expect( $service->find( '900251682', 'X' ) )->toBeNull()
		->and( $service->find( '900251682', 'X' ) )->toBeNull()
		->and( $requests )->toHaveCount( 1 );
} );

it( 'requests the dates that determine whether a zaak is afgerond', function () {
	$requests = array();

	( new VergunningenService( fake_client( $requests, array() ), new ZakenCache( 0 ) ) )->for_bsn( '900251682' );

	expect( rawurldecode( $requests[0] ) )->toContain( 'Actuele_Status' )->toContain( 'Resultaatdatum' )->toContain( 'Einddatum_bezwaartermijn' );
} );
