@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Vergunningen
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	// $info is sanitized with wp_kses_post() when saved, and again here.
	$info = $info ?? null;
	$label = $label ?? '';
@endphp

@if (!empty($info))
	<details class="owc-mv-info">
		<summary class="owc-mv-info__toggle">
			<span aria-hidden="true">i</span>
			<span class="owc-mv-visually-hidden">{{ sprintf(__('Meer informatie over %s', 'owc-mijn-vergunningen'), $label) }}</span>
		</summary>
		<div class="owc-mv-info__content">{!! wp_kses_post(wpautop($info)) !!}</div>
	</details>
@endif
