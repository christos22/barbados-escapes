/**
 * "SEO" panel in the page sidebar: title and meta description for search, and a
 * switch that hides the page from search engines.
 *
 * Plain script (no build step), like block-visibility-editor.js. The values are
 * page meta registered in includes/landing-pages.php; the theme's inc/seo.php
 * prints them. Leaving a field empty keeps the theme's default.
 */
( ( wp ) => {
	const { components, data, editor, element, i18n, plugins } = wp;

	if ( ! components || ! data || ! editor || ! element || ! i18n || ! plugins ) {
		return;
	}

	const { TextControl, TextareaControl, ToggleControl } = components;
	const { useDispatch, useSelect } = data;
	const { PluginDocumentSettingPanel } = editor;
	const { createElement: el } = element;
	const { __, sprintf } = i18n;

	// Google shows roughly this many characters before cutting off.
	const TITLE_LIMIT = 60;
	const DESCRIPTION_LIMIT = 155;

	function countHelp( value, limit ) {
		return sprintf(
			/* translators: 1: characters used, 2: suggested limit. */
			__( '%1$d of about %2$d characters.', 'gutenberg-lab-blocks' ),
			( value || '' ).length,
			limit
		);
	}

	function LandingSeoPanel() {
		const { postType, meta } = useSelect( ( select ) => ( {
			postType: select( 'core/editor' ).getCurrentPostType(),
			meta: select( 'core/editor' ).getEditedPostAttribute( 'meta' ) || {},
		} ) );
		const { editPost } = useDispatch( 'core/editor' );

		if ( 'page' !== postType ) {
			return null;
		}

		const setMeta = ( key, value ) => editPost( { meta: { [ key ]: value } } );
		const title = meta.landing_seo_title || '';
		const description = meta.landing_seo_description || '';

		return el(
			PluginDocumentSettingPanel,
			{
				name: 'gutenberg-lab-landing-seo',
				title: __( 'SEO', 'gutenberg-lab-blocks' ),
			},
			el( TextControl, {
				label: __( 'SEO title', 'gutenberg-lab-blocks' ),
				value: title,
				onChange: ( value ) => setMeta( 'landing_seo_title', value ),
				help: countHelp( title, TITLE_LIMIT ),
				__nextHasNoMarginBottom: true,
			} ),
			el( TextareaControl, {
				label: __( 'Meta description', 'gutenberg-lab-blocks' ),
				value: description,
				onChange: ( value ) => setMeta( 'landing_seo_description', value ),
				help: countHelp( description, DESCRIPTION_LIMIT ),
				__nextHasNoMarginBottom: true,
			} ),
			el( ToggleControl, {
				label: __( 'Hide from search engines', 'gutenberg-lab-blocks' ),
				checked: !! meta.landing_seo_noindex,
				onChange: ( value ) => setMeta( 'landing_seo_noindex', value ),
				help: __( 'Adds noindex and leaves the page out of the sitemap. Anyone with the link can still open it.', 'gutenberg-lab-blocks' ),
				__nextHasNoMarginBottom: true,
			} ),
			el(
				'p',
				{ className: 'components-base-control__help' },
				__( 'Leave empty to use the default. The URL is the page\'s slug; image alt text is set on each image.', 'gutenberg-lab-blocks' )
			)
		);
	}

	plugins.registerPlugin( 'gutenberg-lab-landing-seo', { render: LandingSeoPanel } );
} )( window.wp );
