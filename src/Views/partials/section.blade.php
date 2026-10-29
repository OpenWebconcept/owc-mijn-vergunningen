@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Vergunningen
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$heading_id = 'owc-mv-section-' . $section['key'];
@endphp

<section class="owc-mv-section owc-mv-section--{{ $section['key'] }}" aria-labelledby="{{ $heading_id }}">
	<div class="owc-mv-section__header">
		<h2 class="nl-heading nl-heading--level-2" id="{{ $heading_id }}">{{ $section['title'] }}</h2>
		@include('partials.info', ['info' => $section['info'], 'label' => $section['title']])
	</div>

	@if (!empty($section['rows']))
		<dl class="owc-mv-description-list">
			@foreach ($section['rows'] as $row)
				<div class="owc-mv-description-list__row">
					<dt class="owc-mv-description-list__term">{{ $row['label'] }}</dt>
					<dd class="owc-mv-description-list__detail">
						@if ($row['warning'])
							<span class="owc-mv-warning" aria-hidden="true">!</span>
							<span class="owc-mv-visually-hidden">{{ __('Let op:', 'owc-mijn-vergunningen') }}</span>
						@endif
						@if (!empty($row['url']))
							<a class="nl-link" href="{{ esc_url($row['url']) }}" rel="noopener noreferrer">{{ $row['value'] }}</a>
						@else
							{{ $row['value'] }}
						@endif
						@include('partials.info', ['info' => $row['info'], 'label' => $row['label']])
					</dd>
				</div>
			@endforeach
		</dl>
	@endif

	@if (!empty($section['adviezen']))
		@include('partials.adviezen', ['adviezen' => $section['adviezen']])
	@endif
</section>
