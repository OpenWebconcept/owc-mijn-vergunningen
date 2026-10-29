@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Vergunningen
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$header_text = $header_text ?? __('Mijn vergunningen', 'owc-mijn-vergunningen');
	$message = $message ?? __('Er is een onbekende fout opgetreden. Probeer het later opnieuw.', 'owc-mijn-vergunningen');
@endphp

<div class="owc-mijn-vergunningen owc-mv-error">
	<h2 class="nl-heading nl-heading--level-2">{{ $header_text }}</h2>
	<p class="nl-paragraph">{{ $message }}</p>
</div>
