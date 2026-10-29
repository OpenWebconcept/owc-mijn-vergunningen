@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Vergunningen
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$show_tabs = $show_tabs ?? true;

	$tabs = [
	    [
	        'label' => __('Lopende aanvragen', 'owc-mijn-vergunningen'),
	        'cards' => $current_zaken,
	        'emptyMessage' => __('Je hebt op dit moment geen lopende aanvragen.', 'owc-mijn-vergunningen'),
	    ],
	    [
	        'label' => __('Afgeronde aanvragen', 'owc-mijn-vergunningen'),
	        'cards' => $completed_zaken,
	        'emptyMessage' => __('Je hebt nog geen afgeronde aanvragen.', 'owc-mijn-vergunningen'),
	    ],
	];
@endphp

<div class="owc-mijn-vergunningen">
	@include('partials.data-age-notice', ['notice' => $data_age_notice])

	@if (empty($all_zaken))
		<p class="nl-paragraph">{{ __('Er zijn geen vergunningsaanvragen gevonden.', 'owc-mijn-vergunningen') }}</p>
	@elseif ($show_tabs)
		<div class="js-nlds-denhaag-tab-component" data-tabs-enabled="true" data-tabs='@json($tabs)'></div>
	@else
		<div class="js-nlds-denhaag-tab-component" data-tabs-enabled="false" data-cards='@json($all_zaken)'></div>
	@endif
</div>
