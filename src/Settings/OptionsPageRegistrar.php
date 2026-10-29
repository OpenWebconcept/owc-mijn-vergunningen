<?php

declare(strict_types=1);

/**
 * Options page registrar for settings.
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

use OWC\MijnVergunningen\Presenters\FieldVisibility;
use OWC\MijnVergunningen\Providers\CacheServiceProvider;

/**
 * Options page registrar for settings.
 *
 * @since 0.1.0
 */
class OptionsPageRegistrar
{
	public function add_settings_fields(): void
	{
		if ( ! function_exists( 'new_cmb2_box' ) ) {
			return;
		}

		$options = new_cmb2_box(
			array(
				'id'           => 'owc-mijn-vergunningen-settings',
				'title'        => __( 'OWC Mijn Vergunningen', 'owc-mijn-vergunningen' ),
				'object_types' => array( 'options-page' ),
				'option_key'   => OWC_MIJN_VERGUNNINGEN_SETTINGS_KEY,
				'parent_slug'  => 'options-general.php',
				'capability'   => 'manage_options',
			)
		);

		$options->add_field(
			array(
				'name' => __( 'Weergave', 'owc-mijn-vergunningen' ),
				'id'   => 'owc-mijn-vergunningen-title-display',
				'type' => 'title',
			)
		);

		$options->add_field(
			array(
				'name'            => __( 'Actualiteit van de gegevens (uren)', 'owc-mijn-vergunningen' ),
				'desc'            => __( 'Bij de aanvragen staat de melding dat de gegevens tot dit aantal uur oud kunnen zijn. Centric ververst de gegevens ongeveer elk kwartier.', 'owc-mijn-vergunningen' ),
				'id'              => 'owc-mijn-vergunningen-data-age-hours',
				'type'            => 'text_small',
				'default'         => '1',
				'attributes'      => array(
					'type' => 'number',
					'min'  => '1',
					'max'  => '48',
				),
				'sanitization_cb' => function ( $value ) {
					return (string) max( 1, min( 48, (int) $value ) );
				},
			)
		);

		$options->add_field(
			array(
				'name'      => __( 'Legesverordening', 'owc-mijn-vergunningen' ),
				'desc'      => __( 'Link naar de legesverordening, gebruikt wanneer een aanvraag zelf geen link naar de legesverordening van het jaar van indienen heeft.', 'owc-mijn-vergunningen' ),
				'id'        => 'owc-mijn-vergunningen-leges-url',
				'type'      => 'text_url',
				'protocols' => array( 'https' ),
			)
		);

		$options->add_field(
			array(
				'name'             => __( 'Inlogpagina', 'owc-mijn-vergunningen' ),
				'desc'             => __( 'Bezoekers zonder DigiD-sessie worden van pagina\'s met een Mijn Vergunningen-blok naar deze pagina gestuurd. Laat leeg om in plaats daarvan een melding te tonen.', 'owc-mijn-vergunningen' ),
				'id'               => 'owc-mijn-vergunningen-login-page',
				'type'             => 'select',
				'show_option_none' => true,
				'options_cb'       => function () {
					return wp_list_pluck( get_pages( array( 'post_status' => 'publish' ) ), 'post_title', 'ID' );
				},
			)
		);

		$options->add_field(
			array(
				'name' => __( 'Infoteksten', 'owc-mijn-vergunningen' ),
				'desc' => __( 'Teksten achter de i-icoontjes bij een aanvraag. Laat een tekst leeg om het icoontje niet te tonen.', 'owc-mijn-vergunningen' ),
				'id'   => 'owc-mijn-vergunningen-title-info',
				'type' => 'title',
			)
		);

		foreach ( FieldVisibility::INFO_KEYS as $key => $label ) {
			$options->add_field(
				array(
					'name'            => $label,
					'id'              => 'owc-mijn-vergunningen-info-' . $key,
					'type'            => 'textarea_small',
					'sanitization_cb' => function ( $value ) {
						return wp_kses_post( (string) $value );
					},
				)
			);
		}

		$options->add_field(
			array(
				'name' => __( 'Privacy en techniek', 'owc-mijn-vergunningen' ),
				'id'   => 'owc-mijn-vergunningen-title-technical',
				'type' => 'title',
			)
		);

		$options->add_field(
			array(
				'name'    => __( 'Cache per gebruiker (minuten)', 'owc-mijn-vergunningen' ),
				'desc'    => __( 'Bewaar de opgehaalde aanvragen kort, zodat het overzicht en de detailpagina niet elk een request doen. De cachesleutel is een hash; het BSN wordt niet opgeslagen. Kies 0 om niet te cachen.', 'owc-mijn-vergunningen' ),
				'id'      => 'owc-mijn-vergunningen-cache-minutes',
				'type'    => 'select',
				'default' => '0',
				'options' => array(
					'0'  => __( 'Niet cachen', 'owc-mijn-vergunningen' ),
					'1'  => '1',
					'5'  => '5',
					'10' => '10',
					'15' => '15',
				),
				'after'   => array( CacheServiceProvider::class, 'render_clear_cache_button' ),
			)
		);

		$options->add_field(
			array(
				'name' => __( 'Logboek', 'owc-mijn-vergunningen' ),
				'desc' => __( 'Log fouten en onbekende statussen. BSN\'s worden uit het logboek gefilterd.', 'owc-mijn-vergunningen' ),
				'id'   => 'owc-mijn-vergunningen-enable-logging',
				'type' => 'checkbox',
			)
		);
	}
}
