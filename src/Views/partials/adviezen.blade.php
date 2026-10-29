@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Vergunningen
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$format_date = [\OWC\MijnVergunningen\Presenters\FieldVisibility::class, 'format_date'];
@endphp

{{-- Only the text of the adviezen is shown: the HTML of the Adviezen field is never output. --}}
<div class="owc-mv-table-wrapper">
	<table class="owc-mv-table">
		<caption class="owc-mv-visually-hidden">{{ __('Adviezen', 'owc-mijn-vergunningen') }}</caption>
		<thead>
			<tr>
				<th scope="col">{{ __('Adviestype', 'owc-mijn-vergunningen') }}</th>
				<th scope="col">{{ __('Startdatum', 'owc-mijn-vergunningen') }}</th>
				<th scope="col">{{ __('Einddatum', 'owc-mijn-vergunningen') }}</th>
				<th scope="col">{{ __('Resultaat', 'owc-mijn-vergunningen') }}</th>
				<th scope="col">{{ __('Meer informatie', 'owc-mijn-vergunningen') }}</th>
			</tr>
		</thead>
		<tbody>
			@foreach ($adviezen as $advies)
				<tr>
					<td>{{ $advies->Adviestype ?? '' }}</td>
					<td>{{ $format_date($advies->Startdatum) }}</td>
					<td>{{ $format_date($advies->Einddatum) }}</td>
					<td>{{ $advies->Resultaat ?? '' }}</td>
					<td>{{ $advies->Meer_informatie ?? '' }}</td>
				</tr>
			@endforeach
		</tbody>
	</table>
</div>
