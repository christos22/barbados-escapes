import { registerBlockType } from '@wordpress/blocks';
import { InnerBlocks, useBlockProps, useInnerBlocksProps } from '@wordpress/block-editor';

import './style.scss';
import metadata from './block.json';

const TEMPLATE = [
	[ 'gutenberg-lab-blocks/faq-item' ],
	[ 'gutenberg-lab-blocks/faq-item' ],
	[ 'gutenberg-lab-blocks/faq-item' ],
];

registerBlockType( metadata.name, {
	// The list only holds FAQ items; each item owns its question and answer.
	edit() {
		const blockProps = useBlockProps( { className: 'vvm-faq' } );
		const innerBlocksProps = useInnerBlocksProps( blockProps, {
			allowedBlocks: [ 'gutenberg-lab-blocks/faq-item' ],
			template: TEMPLATE,
			renderAppender: InnerBlocks.ButtonBlockAppender,
			__experimentalCaptureToolbars: true,
		} );

		return (
			<div { ...innerBlocksProps } />
		);
	},

	// Save the items into post content; PHP renders the wrapper.
	save() {
		return <InnerBlocks.Content />;
	},
} );
