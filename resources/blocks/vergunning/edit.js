/**
 * External dependencies.
 */
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Placeholder } from '@wordpress/components';
import { __ } from '@wordpress/i18n';

/**
 * Internal dependencies.
 */
import { ClientControl } from '../../js/utils/ClientControl';
import './editor.css';

export default function Edit( { attributes, setAttributes } ) {
	const { client } = attributes;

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
				</PanelBody>
			</InspectorControls>
			<div { ...useBlockProps() }>
				<Placeholder
					icon="media-document"
					label={ __(
						'Detailpagina van een vergunningsaanvraag',
						'owc-mijn-vergunningen'
					) }
					instructions={ __(
						'Toont de voortgang en details van de vergunningsaanvraag uit de URL: /vergunning/{zaaknummer}/.',
						'owc-mijn-vergunningen'
					) }
				/>
			</div>
		</>
	);
}
