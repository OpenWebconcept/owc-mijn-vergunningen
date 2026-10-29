@php
	/**
	 * Exit when accessed directly.
	 *
	 * @package OWC_Mijn_Vergunningen
	 */
	if (!defined('ABSPATH')) {
	    exit();
	}

	$steps ??= [];
	$collapsible ??= false;
@endphp

<div class="js-nlds-denhaag-status-component" data-steps='@json($steps)' data-collapsible='@json($collapsible)'></div>
