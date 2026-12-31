import { registerBlockType } from '@wordpress/blocks';
import { RichText, useBlockProps } from '@wordpress/block-editor';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';

registerBlockType( metadata.name, {
	// Question and answer are attributes (not inner blocks) so PHP can read
	// them directly for both the page and the FAQ schema.
	edit( { attributes, setAttributes } ) {
		const { question, answer } = attributes;
		const blockProps = useBlockProps( { className: 'vvm-faq__item vvm-faq__item--editor' } );

		return (
			<div { ...blockProps }>
				<RichText
					tagName="p"
					className="vvm-faq__question"
					value={ question }
					onChange={ ( value ) => setAttributes( { question: value } ) }
					placeholder={ __( 'Question…', 'gutenberg-lab-blocks' ) }
					allowedFormats={ [] }
					disableLineBreaks
				/>
				<RichText
					tagName="p"
					className="vvm-faq__answer"
					value={ answer }
					onChange={ ( value ) => setAttributes( { answer: value } ) }
					placeholder={ __( 'Answer…', 'gutenberg-lab-blocks' ) }
					allowedFormats={ [ 'core/bold', 'core/italic', 'core/link' ] }
				/>
			</div>
		);
	},

	// Dynamic block: nothing saved but the attributes.
	save: () => null,
} );
