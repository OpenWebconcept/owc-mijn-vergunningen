import { createRoot } from '@wordpress/element';
import { datasetToProps } from './../../js/utils/dataset-to-props';

import { Status } from './components/Status';

document.addEventListener( 'DOMContentLoaded', () => {
	document
		.querySelectorAll( '.js-nlds-denhaag-status-component' )
		.forEach( ( el ) => {
			const props = datasetToProps( el.dataset );
			createRoot( el ).render( <Status { ...props } /> );
		} );
} );
