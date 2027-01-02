import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import {
	PanelBody,
	Placeholder,
	TextareaControl,
	TextControl,
} from '@wordpress/components';
import { useState } from '@wordpress/element';
import { __, sprintf } from '@wordpress/i18n';

import { getFormId } from './form-id';
import metadata from './block.json';
import './style.scss';

registerBlockType( metadata.name, {
	edit( { attributes, setAttributes } ) {
		const { formId, formTitle } = attributes;
		// Keep the raw text on screen while typing; only the number is saved.
		const [ pasted, setPasted ] = useState( formId );

		const onPaste = ( value ) => {
			setPasted( value );
			setAttributes( { formId: getFormId( value ) } );
		};

		let instructions = __( 'Paste the form\'s link or embed code from Jotform.', 'gutenberg-lab-blocks' );
		if ( formId ) {
			instructions = sprintf(
				/* translators: %s: Jotform form number. */
				__( 'Form %s shows here on the page.', 'gutenberg-lab-blocks' ),
				formId
			);
		} else if ( pasted ) {
			instructions = __( 'No Jotform form number found. Paste the link from Jotform > Publish.', 'gutenberg-lab-blocks' );
		}

		// The editor shows a summary card; the real form loads on the page.
		return (
			<div { ...useBlockProps() }>
				<InspectorControls>
					<PanelBody title={ __( 'Jotform form', 'gutenberg-lab-blocks' ) }>
						<TextControl
							label={ __( 'Form name for screen readers', 'gutenberg-lab-blocks' ) }
							value={ formTitle }
							onChange={ ( value ) => setAttributes( { formTitle: value } ) }
							__nextHasNoMarginBottom
						/>
					</PanelBody>
				</InspectorControls>
				<Placeholder
					icon="clipboard"
					label={ __( 'Jotform form', 'gutenberg-lab-blocks' ) }
					instructions={ instructions }
				>
					<TextareaControl
						label={ __( 'Form link or embed code', 'gutenberg-lab-blocks' ) }
						value={ pasted }
						onChange={ onPaste }
						rows={ 3 }
						__nextHasNoMarginBottom
					/>
				</Placeholder>
			</div>
		);
	},

	save: () => null,
} );
