@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Vergunningen
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}
@endphp

<div class="owc-mijn-vergunningen owc-mv-vergunning">
	<h1 class="nl-heading nl-heading--level-1">{{ $zaak->title() }}</h1>

	@include('partials.data-age-notice', ['notice' => $data_age_notice])

	<section class="owc-mv-section owc-mv-section--voortgang" aria-labelledby="owc-mv-section-voortgang">
		<h2 class="nl-heading nl-heading--level-2" id="owc-mv-section-voortgang">{{ __('Voortgang', 'owc-mijn-vergunningen') }}</h2>

		@if ($status !== '')
			{{-- The phase can be an estimate, so the status from CLO is always shown as-is. --}}
			<p class="nl-paragraph owc-mv-status">{{ __('Huidige status:', 'owc-mijn-vergunningen') }} <strong>{{ $status }}</strong></p>
		@endif

		@include('partials.nlds.denhaag.status', ['steps' => $steps])
	</section>

	@foreach ($sections as $section)
		@include('partials.section', ['section' => $section])
	@endforeach
</div>
