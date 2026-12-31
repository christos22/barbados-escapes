<?php
/**
 * Server rendering for the Card Grid block.
 *
 * The block stores each card as a nested child block so editors keep a native
 * Gutenberg experience, while PHP owns the shared wrapper and villa queries.
 */

if ( ! function_exists( 'gutenberg_lab_card_grid_normalize_spacing_preset_slug' ) ) {
	/**
	 * Convert Gutenberg spacing slugs like `2xl` into the CSS preset slug `2-xl`.
	 */
	function gutenberg_lab_card_grid_normalize_spacing_preset_slug( $spacing_slug ) {
		$spacing_slug = sanitize_title( $spacing_slug );

		return preg_replace( '/^([0-9]+)([a-z])/', '$1-$2', $spacing_slug );
	}
}

if ( ! function_exists( 'gutenberg_lab_card_grid_resolve_block_gap_value' ) ) {
	/**
	 * Resolve Gutenberg preset tokens into the CSS value used by the grid wrapper.
	 */
	function gutenberg_lab_card_grid_resolve_block_gap_value( $block_gap ) {
		if ( ! is_string( $block_gap ) || '' === $block_gap ) {
			return '';
		}

		if ( str_starts_with( $block_gap, 'var:preset|spacing|' ) ) {
			$spacing_slug = substr( $block_gap, strlen( 'var:preset|spacing|' ) );
			$spacing_slug = gutenberg_lab_card_grid_normalize_spacing_preset_slug( $spacing_slug );

			if ( '' !== $spacing_slug ) {
				return sprintf( 'var(--wp--preset--spacing--%s)', $spacing_slug );
			}
		}

		return $block_gap;
	}
}

$content_source          = in_array( $attributes['contentSource'] ?? 'manual', array( 'villas', 'villa-tag' ), true )
	? $attributes['contentSource']
	: 'manual';
// "Villas by tag" pulls every villa with one term, so pages update on their own
// when the team tags a villa. It shares the villa branch below.
$is_villa_tag_source     = 'villa-tag' === $content_source;
$selected_villa_ids      = isset( $attributes['selectedVillaIds'] ) && is_array( $attributes['selectedVillaIds'] )
	? array_values( array_unique( array_filter( array_map( 'absint', $attributes['selectedVillaIds'] ) ) ) )
	: array();
$villa_presentation      = $attributes['villaPresentation'] ?? 'cinematic';
$columns                 = $attributes['columns'] ?? '2';
$is_villa_cinematic      = 'villas' === $content_source && 'cinematic' === $villa_presentation;
$villa_taxonomy          = sanitize_key( $attributes['villaTaxonomy'] ?? 'villa_tag' );
$villa_term              = sanitize_title( $attributes['villaTerm'] ?? '' );
$villa_order             = sanitize_key( $attributes['villaOrder'] ?? 'price-desc' );
$show_villa_description  = ! array_key_exists( 'showVillaDescription', $attributes ) ||
	! empty( $attributes['showVillaDescription'] );
$show_villa_details      = ! array_key_exists( 'showVillaDetails', $attributes ) ||
	! empty( $attributes['showVillaDetails'] );
$show_villa_price        = ! array_key_exists( 'showVillaPrice', $attributes ) ||
	! empty( $attributes['showVillaPrice'] );
// Facts a page has switched off, by their icon key on the villa card.
$hidden_villa_facts      = array();
foreach ( array(
	'showVillaSleeps'    => 'people',
	'showVillaBedrooms'  => 'bedrooms-line',
	'showVillaBathrooms' => 'bathtub-thick',
) as $fact_attribute => $fact_icon ) {
	if ( array_key_exists( $fact_attribute, $attributes ) && empty( $attributes[ $fact_attribute ] ) ) {
		$hidden_villa_facts[] = $fact_icon;
	}
}
$enable_carousel         = ! empty( $attributes['enableCarousel'] );
$stretch_to_edges        = ! $is_villa_cinematic && ! empty( $attributes['stretchToEdges'] );
$media_ratio             = $attributes['mediaRatio'] ?? 'landscape';
$block_gap               = $attributes['style']['spacing']['blockGap'] ?? '';

$allowed_columns = array( '2', '3', '4' );
$allowed_villa_presentations = array(
	'cinematic',
	'standard',
	'collection',
);
$allowed_ratios  = array(
	'landscape',
	'widescreen',
	'square',
	'portrait',
	'portrait-tall',
);

if ( ! in_array( $columns, $allowed_columns, true ) ) {
	$columns = '2';
}

if ( ! in_array( $villa_presentation, $allowed_villa_presentations, true ) ) {
	$villa_presentation = 'cinematic';
}

if ( ! in_array( $media_ratio, $allowed_ratios, true ) ) {
	$media_ratio = 'landscape';
}

$styles = array(
	// The theme sets the page-level block gap to zero. Card grids need their
	// own default so an unset block gap still renders like the normal grid.
	'--vvm-card-grid-gap:var(--wp--preset--spacing--lg);',
);

if ( is_string( $block_gap ) && '' !== $block_gap ) {
	$block_gap = gutenberg_lab_card_grid_resolve_block_gap_value( $block_gap );
	// Keep a trailing semicolon so WordPress can safely append native support
	// styles like padding/margin without producing an invalid style attribute.
	$styles[] = '--wp--style--block-gap:' . esc_attr( $block_gap ) . ';';
	$styles[] = '--vvm-card-grid-gap:' . esc_attr( $block_gap ) . ';';
}

$card_markup = '';
$card_count  = 0;

if ( 'manual' !== $content_source ) {
	$villa_ids = $is_villa_tag_source
		? gutenberg_lab_blocks_get_villa_ids_by_term( $villa_taxonomy, $villa_term, $villa_order )
		: $selected_villa_ids;

	if ( $is_villa_tag_source ) {
		// The villa card facts and price styles live with the search results
		// block; load its stylesheet(s) whatever handle WordPress gave them.
		$results_block = WP_Block_Type_Registry::get_instance()->get_registered( 'gutenberg-lab-blocks/villa-search-results' );
		foreach ( $results_block ? (array) $results_block->style_handles : array() as $style_handle ) {
			wp_enqueue_style( $style_handle );
		}
	}

	if ( ! empty( $villa_ids ) ) {
		$villas_query = new WP_Query(
			array(
				'post_type'           => 'villa',
				'post_status'         => 'publish',
				'posts_per_page'      => count( $villa_ids ),
				'ignore_sticky_posts' => true,
				'post__in'            => $villa_ids,
				'orderby'             => 'post__in',
			)
		);

		if ( $villas_query->have_posts() ) {
			while ( $villas_query->have_posts() ) {
				$villas_query->the_post();

				// Tag-driven grids use the same card as the /villas/ results, so a
				// landing page shows exactly what guests see in search.
				$card_markup .= gutenberg_lab_blocks_render_villa_card(
					get_the_ID(),
					$is_villa_tag_source
						? gutenberg_lab_blocks_get_listing_villa_card_args(
							array(
								'enquiry_url'      => trim( (string) ( $attributes['villaEnquiryUrl'] ?? '' ) ),
								'use_short_name'   => true,
								'trim_price_cents' => true,
								'show_description' => $show_villa_description,
								'show_details'     => $show_villa_details,
								'show_price'       => $show_villa_price,
								'hidden_facts'     => $hidden_villa_facts,
							)
						)
						: array(
							'cta_label_override' => $is_villa_cinematic
								? __( 'Enquire', 'gutenberg-lab-blocks' )
								: '',
							'presentation'       => $villa_presentation,
							'show_description'   => $show_villa_description,
							'show_details'       => $show_villa_details,
							'show_price'         => $show_villa_price,
							'hidden_facts'       => $hidden_villa_facts,
						)
				);
			}

			$card_count = (int) $villas_query->post_count;
		}

		wp_reset_postdata();
	}

	if ( 0 === $card_count ) {
		$is_editor_preview =
			is_admin() ||
			( function_exists( 'wp_is_serving_rest_request' ) && wp_is_serving_rest_request() ) ||
			( defined( 'REST_REQUEST' ) && REST_REQUEST );

		if ( ! $is_editor_preview ) {
			return;
		}

		$card_markup = sprintf(
			'<p class="vvm-card-grid__empty-state">%s</p>',
			$is_villa_tag_source
				? esc_html__( 'Choose a tag. Villas with that tag will appear here.', 'gutenberg-lab-blocks' )
				: esc_html__( 'Select villa posts to populate this card grid.', 'gutenberg-lab-blocks' )
		);
	}
} else {
	$card_markup = $content;
	$card_count  = preg_match_all(
		'/wp-block-gutenberg-lab-blocks-card-grid-card\b/',
		$content,
		$matches
	);
	$card_count  = false === $card_count ? 0 : $card_count;
}

$columns_int   = (int) $columns;
$use_carousel = ! $is_villa_cinematic && $enable_carousel && $columns_int > 0 && $card_count > $columns_int;

$wrapper_attributes = get_block_wrapper_attributes(
	array(
		'class' => implode(
			' ',
			array(
				'vvm-card-grid',
				$is_villa_cinematic ? 'alignfull' : '',
				$enable_carousel ? 'vvm-card-grid--carousel-enabled' : '',
				$stretch_to_edges ? 'vvm-card-grid--stretch-to-edges' : '',
				$use_carousel ? 'vvm-card-grid--display-carousel' : 'vvm-card-grid--display-grid',
				'vvm-card-grid--source-' . sanitize_html_class( $content_source ),
				'villas' === $content_source ? 'vvm-card-grid--villa-presentation-' . sanitize_html_class( $villa_presentation ) : '',
				// Tag grids reuse every style of the collection villa cards.
				$is_villa_tag_source ? 'vvm-card-grid--source-villas vvm-card-grid--villa-presentation-collection' : '',
				'vvm-card-grid--columns-' . sanitize_html_class( $columns ),
				'vvm-card-grid--ratio-' . sanitize_html_class( $media_ratio ),
			)
		),
		'style' => implode( ';', $styles ),
	)
);

if ( '' === trim( $card_markup ) ) {
	return;
}
?>

<section <?php echo $wrapper_attributes; ?>>
	<?php if ( $use_carousel ) : ?>
		<div
			class="vvm-card-grid__carousel vvm-slider-surface"
			data-card-grid-carousel
			data-columns="<?php echo esc_attr( $columns_int ); ?>"
		>
			<div
				<?php
				echo gutenberg_lab_blocks_get_slider_controls_attributes(
					$attributes,
					array(
						'class_name' => 'vvm-card-grid__carousel-controls',
					)
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			>
				<button
					type="button"
					class="vvm-card-grid__carousel-button vvm-slider-button vvm-slider-button--prev"
					data-card-grid-prev
					aria-label="<?php esc_attr_e( 'Previous cards', 'gutenberg-lab-blocks' ); ?>"
				>
					<?php echo gutenberg_lab_blocks_get_slider_arrow_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
				<button
					type="button"
					class="vvm-card-grid__carousel-button vvm-slider-button vvm-slider-button--next"
					data-card-grid-next
					aria-label="<?php esc_attr_e( 'Next cards', 'gutenberg-lab-blocks' ); ?>"
				>
					<?php echo gutenberg_lab_blocks_get_slider_arrow_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</button>
			</div>
			<div class="vvm-card-grid__viewport" data-card-grid-viewport>
				<div class="vvm-card-grid__items" data-card-grid-track>
					<?php echo $card_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>
	<?php else : ?>
		<div class="vvm-card-grid__items">
			<?php echo $card_markup; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</div>
	<?php endif; ?>
</section>
