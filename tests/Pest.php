<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| WordPress stubs
|--------------------------------------------------------------------------
|
| The tests cover the logic that does not depend on WordPress. These stubs
| replace the few WordPress functions that logic uses.
|
*/

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$GLOBALS['owcmv_test_filters']    = array();
$GLOBALS['owcmv_test_transients'] = array();

function owcmv_test_filter( string $tag, callable $callback ): void
{
	$GLOBALS['owcmv_test_filters'][ $tag ] = $callback;
}

function owcmv_test_reset(): void
{
	$GLOBALS['owcmv_test_filters']    = array();
	$GLOBALS['owcmv_test_transients'] = array();
}

function __( string $text, string $domain = 'default' ): string
{
	return $text;
}

function apply_filters( string $tag, mixed $value, mixed ...$args ): mixed
{
	return isset( $GLOBALS['owcmv_test_filters'][ $tag ] ) ? $GLOBALS['owcmv_test_filters'][ $tag ]( $value, ...$args ) : $value;
}

function wp_date( string $format, int $timestamp ): string
{
	return ( new DateTimeImmutable( '@' . $timestamp ) )->setTimezone( new DateTimeZone( 'Europe/Amsterdam' ) )->format( $format );
}

function wp_parse_url( string $url, int $component = -1 ): mixed
{
	return parse_url( $url, $component );
}

function wp_salt( string $scheme = 'auth' ): string
{
	return 'test-salt';
}

function get_transient( string $key ): mixed
{
	return $GLOBALS['owcmv_test_transients'][ $key ] ?? false;
}

function set_transient( string $key, mixed $value, int $ttl = 0 ): bool
{
	$GLOBALS['owcmv_test_transients'][ $key ] = $value;

	return true;
}

uses()->beforeEach( fn () => owcmv_test_reset() )->in( __DIR__ );
