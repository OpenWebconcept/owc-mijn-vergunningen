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

@if (!empty($notice))
	<p class="nl-paragraph owc-mv-notice" role="note">{{ $notice }}</p>
@endif
