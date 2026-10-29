/**
 * External dependencies.
 */
import { SelectControl } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Select the Centric client, as configured under Instellingen → Centric API instellingen.
 */
export const ClientControl = ( { value, onChange } ) => {
	const clients = window?.owcMijnVergunningen?.clientOptions ?? [];

	if ( clients.length === 0 ) {
		return (
			<p>
				{ __(
					'Er is nog geen Centric client geconfigureerd.',
					'owc-mijn-vergunningen'
				) }
			</p>
		);
	}

	return (
		<SelectControl
			label={ __( 'Centric client', 'owc-mijn-vergunningen' ) }
			help={ __(
				'Laat leeg om de eerste geconfigureerde client te gebruiken.',
				'owc-mijn-vergunningen'
			) }
			value={ value }
			options={ [
				{ value: '', label: __( 'Standaard', 'owc-mijn-vergunningen' ) },
				...clients,
			] }
			onChange={ onChange }
			__nextHasNoMarginBottom
		/>
	);
};
