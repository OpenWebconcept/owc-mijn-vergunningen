<?php

declare(strict_types=1);

/**
 * Settings.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Settings;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings.
 *
 * @since 0.1.0
 */
class Settings
{
	protected array $options = array();

	final private function __construct( string $settings_key )
	{
		$options       = get_option( $settings_key, array() );
		$this->options = is_array( $options ) ? $options : array();
	}

	public static function make( string $settings_key ): self
	{
		return new static( $settings_key );
	}

	public function get( string $key ): mixed
	{
		return $this->options[ $key ] ?? '';
	}
}
