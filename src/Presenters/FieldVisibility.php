<?php

declare(strict_types=1);

/**
 * Decides which fields of a vergunningsaanvraag are shown, and how.
 *
 * @package OWC_Mijn_Vergunningen
 * @author  Yard | Digital Agency
 * @since   0.1.0
 */

namespace OWC\MijnVergunningen\Presenters;

/**
 * Exit when accessed directly.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use DateTimeImmutable;
use OWC\Centric\Entities\Advies;
use OWC\Centric\Entities\Zaak;
use OWC\MijnVergunningen\Phases\PhaseSet;
use OWC\MijnVergunningen\Phases\StatusPhaseMapper;

/**
 * Turns a zaak into sections of rows for the detail page:
 * - fields are shown or hidden per zaaktype (a conceptverzoek has no procedure, publications or objection period);
 * - empty fields and empty sections are hidden, including the Toetsen section without adviezen;
 * - opschorting and verlenging get a warning (red exclamation mark) while they apply;
 * - rows can get an info text (the i-icons), managed on the settings page.
 *
 * All values are plain text, to be escaped in the view. URLs are only used when they are http(s).
 *
 * @since 0.1.0
 */
class FieldVisibility
{
	/**
	 * Keys of the info texts, with their label on the settings page.
	 */
	public const INFO_KEYS = array(
		'status'           => 'Status',
		'procedure'        => 'Procedure',
		'vergunning_nodig' => 'Vergunning nodig',
		'opschorting'      => 'Opschorting',
		'verlenging'       => 'Verlenging',
		'adviezen'         => 'Adviezen',
		'ontwerpbesluit'   => 'Ontwerpbesluit',
		'bezwaartermijn'   => 'Bezwaartermijn',
		'leges'            => 'Leges',
	);

	/**
	 * Fields that are never shown. The BSN is only used to verify that a zaak belongs to the user.
	 */
	public const ALWAYS_HIDDEN = array( 'Burgerservicenummer', 'Adviezen' );

	public const HIDDEN_FOR_CONCEPTVERZOEK = array(
		'Procedure',
		'Publ_Aanvraag',
		'Publ_Besluit',
		'Publ_Verlengen',
		'Verzenddatum_Ontwerpbesluit',
		'Publicatiedatum_Ontwerpbesluit',
		'Einddatum_ter_inzage_legging_Ontwerpbesluit',
		'Besluit',
		'Einddatum_bezwaartermijn',
		'Aantal_Bezwaren',
	);

	protected array $hidden = array();

	/**
	 * @param array<string, string> $info_texts         Info text per key of INFO_KEYS.
	 * @param string                $leges_fallback_url Link to the legesverordening when the zaak has none.
	 */
	public function __construct( protected array $info_texts = array(), protected string $leges_fallback_url = '' )
	{
	}

	/**
	 * @return array<int, array{key: string, title: string, info: ?string, rows: array<int, array{label: string, value: string, url: ?string, warning: bool, info: ?string}>, adviezen: Advies[]}>
	 */
	public function sections( Zaak $zaak, ?DateTimeImmutable $today = null ): array
	{
		$today             = $today ?? new DateTimeImmutable( 'today' );
		$is_conceptverzoek = PhaseSet::is_conceptverzoek( $zaak );

		/**
		 * Fields of the view that are not shown for this zaak.
		 *
		 * @param string[] $hidden
		 */
		$this->hidden = (array) apply_filters(
			'owcmv::presenter/hidden-fields',
			array_merge( self::ALWAYS_HIDDEN, $is_conceptverzoek ? self::HIDDEN_FOR_CONCEPTVERZOEK : array() ),
			$zaak
		);

		$sections = array(
			$this->section( 'aanvraag', __( 'Gegevens aanvraag', 'owc-mijn-vergunningen' ), $this->aanvraag_rows( $zaak, $today ) ),
			$this->section( 'termijnen', __( 'Opschorting en verlenging', 'owc-mijn-vergunningen' ), $this->termijn_rows( $zaak, $today ) ),
			$this->section( 'toetsen', __( 'Toetsen', 'owc-mijn-vergunningen' ), array(), $zaak->adviezen(), 'adviezen' ),
			$this->section( 'publicaties', __( 'Publicaties', 'owc-mijn-vergunningen' ), $this->publicatie_rows( $zaak ) ),
			$this->section( 'ontwerpbesluit', __( 'Ontwerpbesluit', 'owc-mijn-vergunningen' ), $this->ontwerpbesluit_rows( $zaak ), array(), 'ontwerpbesluit' ),
			$this->section(
				'besluit',
				$is_conceptverzoek ? __( 'Beoordeling', 'owc-mijn-vergunningen' ) : __( 'Besluit', 'owc-mijn-vergunningen' ),
				$this->besluit_rows( $zaak, $is_conceptverzoek )
			),
			$this->section( 'leges', __( 'Leges', 'owc-mijn-vergunningen' ), $this->leges_rows( $zaak ), array(), 'leges' ),
		);

		return array_values(
			array_filter(
				$sections,
				fn ( array $section ) => array() !== $section['rows'] || array() !== $section['adviezen']
			)
		);
	}

	public static function format_date( ?DateTimeImmutable $date, string $format = 'j F Y' ): string
	{
		return $date instanceof DateTimeImmutable ? (string) wp_date( $format, $date->getTimestamp() ) : '';
	}

	public static function format_money( ?float $amount ): string
	{
		return null === $amount ? '' : '€ ' . number_format( $amount, 2, ',', '.' );
	}

	/**
	 * Returns the URL when it is a valid http(s) URL, otherwise an empty string.
	 */
	public static function safe_url( string $url ): string
	{
		$url    = trim( $url );
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );

		return false !== filter_var( $url, FILTER_VALIDATE_URL ) && in_array( $scheme, array( 'http', 'https' ), true ) ? $url : '';
	}

	protected function aanvraag_rows( Zaak $zaak, DateTimeImmutable $today ): array
	{
		return array(
			$this->text_row( $zaak, 'Zaaknr', __( 'Zaaknummer', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Zaaktype', __( 'Soort aanvraag', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Zaakomschrijving', __( 'Omschrijving', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Locatie', __( 'Locatie', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Activiteit', __( 'Activiteit', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Soort_Monument', __( 'Soort monument', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Procedure', __( 'Procedure', 'owc-mijn-vergunningen' ), 'procedure' ),
			$this->text_row( $zaak, 'Vergunning_Nodig', __( 'Vergunning nodig', 'owc-mijn-vergunningen' ), 'vergunning_nodig' ),
			$this->text_row( $zaak, 'Naam', __( 'Aanvrager', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Emailadres', __( 'E-mailadres', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Behandelaar', __( 'Behandelaar', 'owc-mijn-vergunningen' ) ),
			$this->date_row( $zaak, 'Startdatum', __( 'Datum aanvraag', 'owc-mijn-vergunningen' ) ),
			$this->date_row( $zaak, 'Verzenddatum_Ontvangstbevestiging', __( 'Ontvangstbevestiging verstuurd', 'owc-mijn-vergunningen' ) ),
			$this->text_row( $zaak, 'Actuele_Status', __( 'Status', 'owc-mijn-vergunningen' ), 'status' ),
			$this->einddatum_row( $zaak, $today ),
		);
	}

	/**
	 * The Einddatum can be a planned date. It is only the date the zaak was afgerond once the zaak is
	 * in that phase, and a planned date in the future is not relevant anymore by then.
	 */
	protected function einddatum_row( Zaak $zaak, DateTimeImmutable $today ): ?array
	{
		if ( ! ( new StatusPhaseMapper() )->is_completed( $zaak, $today ) ) {
			return $this->date_row( $zaak, 'Einddatum', __( 'Verwachte einddatum', 'owc-mijn-vergunningen' ) );
		}

		$end = $zaak->getValue( 'Einddatum' );

		if ( $end instanceof DateTimeImmutable && $end->format( 'Y-m-d' ) > $today->format( 'Y-m-d' ) ) {
			return null;
		}

		return $this->date_row( $zaak, 'Einddatum', __( 'Afgerond op', 'owc-mijn-vergunningen' ) );
	}

	protected function termijn_rows( Zaak $zaak, DateTimeImmutable $today ): array
	{
		$rows = array();

		if ( ! $this->is_hidden( 'Indicatie_Opschorting' ) ) {
			$period = $this->period( $zaak, 'Opschorting_Start', 'Opschorting_Eind' );

			if ( '' === $period && true === $zaak->getValue( 'Indicatie_Opschorting' ) ) {
				$period = __( 'De aanvraag is opgeschort', 'owc-mijn-vergunningen' );
			}

			$rows[] = $this->row( __( 'Opschorting', 'owc-mijn-vergunningen' ), $period, 'opschorting', $zaak->isOpgeschort( $today ) );
		}

		$verlengingen = array(
			array( 'Verlenging_AWB_Start', 'Verlenging_AWB_Eind', __( 'Verlenging (Awb)', 'owc-mijn-vergunningen' ) ),
			array( 'Verlenging_AMvB_Start', 'Verlenging_AMvB_Eind', __( 'Verlenging (AMvB)', 'owc-mijn-vergunningen' ) ),
		);
		$info_shown   = false;

		foreach ( $verlengingen as list( $start, $end, $label ) ) {
			$period = $this->is_hidden( $start ) ? '' : $this->period( $zaak, $start, $end );

			if ( '' === $period ) {
				continue;
			}

			$rows[]     = $this->row( $label, $period, $info_shown ? null : 'verlenging', $this->is_within( $zaak, $start, $end, $today ) );
			$info_shown = true;
		}

		return $rows;
	}

	protected function publicatie_rows( Zaak $zaak ): array
	{
		return array(
			$this->publication_row( $zaak, 'Publ_Aanvraag', __( 'Publicatie aanvraag', 'owc-mijn-vergunningen' ) ),
			$this->publication_row( $zaak, 'Publ_Verlengen', __( 'Publicatie verlenging', 'owc-mijn-vergunningen' ) ),
			$this->publication_row( $zaak, 'Publ_Besluit', __( 'Publicatie besluit', 'owc-mijn-vergunningen' ) ),
		);
	}

	protected function ontwerpbesluit_rows( Zaak $zaak ): array
	{
		return array(
			$this->date_row( $zaak, 'Verzenddatum_Ontwerpbesluit', __( 'Ontwerpbesluit verstuurd', 'owc-mijn-vergunningen' ) ),
			$this->date_row( $zaak, 'Publicatiedatum_Ontwerpbesluit', __( 'Ontwerpbesluit gepubliceerd', 'owc-mijn-vergunningen' ) ),
			$this->date_row( $zaak, 'Einddatum_ter_inzage_legging_Ontwerpbesluit', __( 'Ter inzage tot en met', 'owc-mijn-vergunningen' ) ),
		);
	}

	protected function besluit_rows( Zaak $zaak, bool $is_conceptverzoek ): array
	{
		$bezwaren = $this->is_hidden( 'Aantal_Bezwaren' ) ? null : $zaak->getValue( 'Aantal_Bezwaren' );

		return array(
			$this->text_row( $zaak, 'Resultaat_Label', __( 'Resultaat', 'owc-mijn-vergunningen' ) ),
			$this->date_row(
				$zaak,
				'Resultaatdatum',
				$is_conceptverzoek ? __( 'Datum beoordeling', 'owc-mijn-vergunningen' ) : __( 'Datum besluit', 'owc-mijn-vergunningen' )
			),
			$this->text_row( $zaak, 'Besluit', __( 'Besluit', 'owc-mijn-vergunningen' ) ),
			$this->date_row( $zaak, 'Einddatum_bezwaartermijn', __( 'Einde bezwaartermijn', 'owc-mijn-vergunningen' ), 'bezwaartermijn' ),
			is_int( $bezwaren ) && 0 < $bezwaren ? $this->row( __( 'Aantal bezwaren', 'owc-mijn-vergunningen' ), (string) $bezwaren ) : null,
		);
	}

	/**
	 * The view gives the sum of the definitive amounts. Leges are only shown once there is an amount.
	 */
	protected function leges_rows( Zaak $zaak ): array
	{
		$amount = $this->is_hidden( 'Legesbedrag' ) ? null : $zaak->getValue( 'Legesbedrag' );

		if ( ! is_float( $amount ) || 0.0 >= $amount ) {
			return array();
		}

		$url = $this->is_hidden( 'Leges_Url' ) ? '' : self::safe_url( $zaak->text( 'Leges_Url' ) );
		$url = '' !== $url ? $url : self::safe_url( $this->leges_fallback_url );

		return array(
			$this->row( __( 'Legesbedrag', 'owc-mijn-vergunningen' ), self::format_money( $amount ) ),
			'' !== $url ? $this->row( __( 'Legesverordening', 'owc-mijn-vergunningen' ), __( 'Bekijk de legesverordening', 'owc-mijn-vergunningen' ), null, false, $url ) : null,
		);
	}

	protected function section( string $key, string $title, array $rows, array $adviezen = array(), ?string $info_key = null ): array
	{
		return array(
			'key'      => $key,
			'title'    => $title,
			'info'     => $this->info( $info_key ),
			'rows'     => array_values( array_filter( $rows ) ),
			'adviezen' => $adviezen,
		);
	}

	protected function text_row( Zaak $zaak, string $field, string $label, ?string $info_key = null ): ?array
	{
		return $this->is_hidden( $field ) ? null : $this->row( $label, $zaak->text( $field ), $info_key );
	}

	protected function date_row( Zaak $zaak, string $field, string $label, ?string $info_key = null ): ?array
	{
		if ( $this->is_hidden( $field ) ) {
			return null;
		}

		$date = $zaak->getValue( $field );

		return $this->row( $label, self::format_date( $date instanceof DateTimeImmutable ? $date : null ), $info_key );
	}

	/**
	 * The data type of the publication fields is not known yet: a link, a date or text.
	 */
	protected function publication_row( Zaak $zaak, string $field, string $label ): ?array
	{
		if ( $this->is_hidden( $field ) ) {
			return null;
		}

		$value = $zaak->text( $field );
		$url   = self::safe_url( $value );

		if ( '' !== $url ) {
			return $this->row( $label, __( 'Bekijk de publicatie', 'owc-mijn-vergunningen' ), null, false, $url );
		}

		$date = $zaak->getValue( $field );
		$date = $date instanceof DateTimeImmutable ? $date : \OWC\Centric\Entities\Casts\NullableDate::parse( $value );

		return $this->row( $label, $date ? self::format_date( $date ) : $value );
	}

	protected function row( string $label, string $value, ?string $info_key = null, bool $warning = false, ?string $url = null ): ?array
	{
		if ( '' === trim( $value ) ) {
			return null;
		}

		return array(
			'label'   => $label,
			'value'   => $value,
			'url'     => $url,
			'warning' => $warning,
			'info'    => $this->info( $info_key ),
		);
	}

	protected function period( Zaak $zaak, string $start_field, string $end_field ): string
	{
		$start = $zaak->getValue( $start_field );
		$end   = $zaak->getValue( $end_field );

		if ( ! $start instanceof DateTimeImmutable ) {
			return '';
		}

		if ( ! $end instanceof DateTimeImmutable ) {
			/* translators: %s: start date */
			return sprintf( __( 'Vanaf %s', 'owc-mijn-vergunningen' ), self::format_date( $start ) );
		}

		/* translators: 1: start date, 2: end date */
		return sprintf( __( '%1$s tot en met %2$s', 'owc-mijn-vergunningen' ), self::format_date( $start ), self::format_date( $end ) );
	}

	protected function is_within( Zaak $zaak, string $start_field, string $end_field, DateTimeImmutable $today ): bool
	{
		$start = $zaak->getValue( $start_field );
		$end   = $zaak->getValue( $end_field );

		return $start instanceof DateTimeImmutable && $start <= $today && ( ! $end instanceof DateTimeImmutable || $end >= $today );
	}

	protected function is_hidden( string $field ): bool
	{
		return in_array( $field, $this->hidden, true );
	}

	protected function info( ?string $key ): ?string
	{
		if ( null === $key ) {
			return null;
		}

		$text = trim( (string) ( $this->info_texts[ $key ] ?? '' ) );

		return '' === $text ? null : $text;
	}
}
