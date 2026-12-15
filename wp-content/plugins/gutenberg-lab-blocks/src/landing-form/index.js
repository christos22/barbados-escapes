import { registerBlockType } from '@wordpress/blocks';
import { InspectorControls, useBlockProps } from '@wordpress/block-editor';
import { PanelBody, Placeholder, SelectControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';

import metadata from './block.json';

// PHP passes the site's Contact Form 7 forms in (includes/landing-pages.php).
const getForms = () => window.gutenbergLabLanding?.enquiryForms ?? [];

registerBlockType( metadata.name, {
	edit( { attributes, setAttributes } ) {
		const { formSlug } = attributes;
		const forms = getForms();
		const selected = forms.find( ( form ) => form.slug === formSlug );
		const options = [
			{ label: __( 'Choose a form…', 'gutenberg-lab-blocks' ), value: '' },
			...forms.map( ( form ) => ( { label: form.title, value: form.slug } ) ),
		];
		const picker = (
			<SelectControl
				label={ __( 'Form', 'gutenberg-lab-blocks' ) }
				value={ formSlug }
				options={ options }
				onChange={ ( value ) => setAttributes( { formSlug: value } ) }
				help={ __( 'Guest, trade, owner or a page\'s own form. Edit the fields in Contact > Contact Forms.', 'gutenberg-lab-blocks' ) }
				__nextHasNoMarginBottom
			/>
		);

		// The editor shows a summary card; the real form renders on the page.
		return (
			<div { ...useBlockProps() }>
				<InspectorControls>
					<PanelBody title={ __( 'Enquiry form', 'gutenberg-lab-blocks' ) }>
						{ picker }
					</PanelBody>
				</InspectorControls>
				<Placeholder
					icon="feedback"
					label={ __( 'Enquiry form', 'gutenberg-lab-blocks' ) }
					instructions={
						selected
							? sprintf(
									/* translators: %s: form title. */
									__( 'Shows "%s" here on the page.', 'gutenberg-lab-blocks' ),
									selected.title
							  )
							: formSlug
							? sprintf(
									/* translators: %s: form slug. */
									__( 'The form "%s" doesn\'t exist on this site yet.', 'gutenberg-lab-blocks' ),
									formSlug
							  )
							: __( 'Choose which form to show.', 'gutenberg-lab-blocks' )
					}
				>
					{ picker }
				</Placeholder>
			</div>
		);
	},

	save: () => null,
} );
