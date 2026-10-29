<?php

declare(strict_types=1);

/**
 * Retrieve the BSN of the DigiD session.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Auth;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve the social security number (BSN) by integrating with multiple DigiD authentication methods.
 *
 * @since 0.1.0
 */
class DigiD
{
	public static function make(): self
	{
		return new static();
	}

	public function bsn(): string
	{
		$bsn = $this->handle_digid_idp();

		if ( '' === $bsn ) {
			$bsn = $this->handle_digid_saml();
		}

		return $bsn;
	}

	private function handle_digid_idp(): string
	{
		if ( ! class_exists( '\OWC\IdpUserData\DigiDSession' ) ) {
			return '';
		}

		if ( ! \OWC\IdpUserData\DigiDSession::isLoggedIn() || is_null( \OWC\IdpUserData\DigiDSession::getUserData() ) ) {
			return '';
		}

		return (string) \OWC\IdpUserData\DigiDSession::getUserData()->getBsn();
	}

	private function handle_digid_saml(): string
	{
		if ( ! function_exists( '\\Yard\\DigiD\\Foundation\\Helpers\\resolve' ) || ! function_exists( '\\Yard\\DigiD\\Foundation\\Helpers\\decrypt' ) ) {
			return '';
		}

		$bsn = \Yard\DigiD\Foundation\Helpers\resolve( 'session' )->getSegment( 'digid' )->get( 'bsn' );

		return ! empty( $bsn ) && is_string( $bsn ) ? (string) \Yard\DigiD\Foundation\Helpers\decrypt( $bsn ) : '';
	}
}
