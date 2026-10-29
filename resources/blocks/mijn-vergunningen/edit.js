/**
 * External dependencies.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	Placeholder,
	RangeControl,
	ToggleControl,
} from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies.
 */
import { ClientControl } from '../../js/utils/ClientControl';
import './editor.css';

export default function Edit( { attributes, setAttributes } ) {
	const { client, showTabs, perPage } = attributes;

	return (
		<>
			<InspectorControls>
				<PanelBody
					title={ __( 'Instellingen', 'owc-mijn-vergunningen' ) }
					initialOpen={ true }
				>
					<ClientControl
						value={ client }
						onChange={ ( value ) => setAttributes( { client: value } ) }
					/>
					<ToggleControl
						label={ __(
							'Tabbladen lopend en afgerond tonen',
							'owc-mijn-vergunningen'
						) }
						checked={ showTabs }
						onChange={ ( value ) =>
							setAttributes( { showTabs: value } )
						}
						__nextHasNoMarginBottom
					/>
					<RangeControl
						label={ __(
							'Maximaal aantal aanvragen',
							'owc-mijn-vergunningen'
						) }
						value={ perPage }
						min={ 1 }
						max={ 100 }
						onChange={ ( value ) =>
							setAttributes( { perPage: value } )
						}
						__nextHasNoMarginBottom
					/>
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Placeholder
					icon="list-view"
					label={ __( 'Mijn vergunningen', 'owc-mijn-vergunningen' ) }
					instructions={ __(
						'Toont een overzicht van de vergunningsaanvragen van de ingelogde inwoner.',
						'owc-mijn-vergunningen'
					) }
				/>
			</div>
		</>
	);
}
