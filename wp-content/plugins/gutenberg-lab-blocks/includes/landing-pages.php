<?php
/**
 * Landing page template support.
 *
 * Landing pages are ordinary WordPress pages built from blocks. This file adds
 * the few pieces Gutenberg doesn't give us out of the box:
 *
 * - Villa Tags: a private tag list that feeds villa grids on landing pages only.
 * - Villa lookups by tag, sorted by price, for the Card Grid "Villas by tag" source.
 * - Editable SEO title and meta description fields on pages, plus a switch that
 *   hides a page from search engines and the sitemap.
 * - FAQPage schema built from the FAQ blocks on the page.
 * - The "Landing page" starter pattern offered when a new page is created.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers Villa Tags.
 *
 * Tags are separate from Collections and Locations on purpose: Collections
 * drive the public Collections page and the /villas/ filter, while a tag such
 * as "Retreats" should only feed a landing page. A separate taxonomy keeps that
 * true by design instead of relying on a per-term switch.
 */
function gutenberg_lab_blocks_register_villa_tag_taxonomy() {
	register_taxonomy(
		'villa_tag',
		array( 'villa' ),
		array(
			'labels'            => array(
				'name'                       => __( 'Villa Tags', 'gutenberg-lab-blocks' ),
				'singular_name'              => __( 'Villa Tag', 'gutenberg-lab-blocks' ),
				'search_items'               => __( 'Search Villa Tags', 'gutenberg-lab-blocks' ),
				'popular_items'              => __( 'Popular Villa Tags', 'gutenberg-lab-blocks' ),
				'all_items'                  => __( 'All Villa Tags', 'gutenberg-lab-blocks' ),
				'edit_item'                  => __( 'Edit Villa Tag', 'gutenberg-lab-blocks' ),
				'update_item'                => __( 'Update Villa Tag', 'gutenberg-lab-blocks' ),
				'add_new_item'               => __( 'Add New Villa Tag', 'gutenberg-lab-blocks' ),
				'new_item_name'              => __( 'New Villa Tag Name', 'gutenberg-lab-blocks' ),
				'separate_items_with_commas' => __( 'Separate tags with commas', 'gutenberg-lab-blocks' ),
				'add_or_remove_items'        => __( 'Add or remove tags', 'gutenberg-lab-blocks' ),
				'choose_from_most_used'      => __( 'Choose from the most used tags', 'gutenberg-lab-blocks' ),
				'not_found'                  => __( 'No tags found.', 'gutenberg-lab-blocks' ),
				'menu_name'                  => __( 'Tags', 'gutenberg-lab-blocks' ),
			),
			'description'       => __( 'Private tags that choose which villas appear on landing pages. Not shown on the Collections page or in the villa search.', 'gutenberg-lab-blocks' ),
			// No public archives: the landing page is the public page for a tag.
			'public'            => false,
			'hierarchical'      => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
		)
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_villa_tag_taxonomy' );

/**
 * Taxonomies a landing page villa grid may filter by.
 *
 * Area pages use Locations and themed pages can reuse a Collection, so the grid
 * accepts all three. Order matters: it is the order shown in the editor.
 *
 * @return array<string, string> Taxonomy slug => label.
 */
function gutenberg_lab_blocks_get_landing_villa_taxonomies() {
	return array(
		'villa_tag'        => __( 'Villa Tags', 'gutenberg-lab-blocks' ),
		'villa_collection' => __( 'Collections', 'gutenberg-lab-blocks' ),
		'villa_location'   => __( 'Locations', 'gutenberg-lab-blocks' ),
	);
}

/**
 * Returns published villa IDs that have one term, in the requested order.
 *
 * Price order uses villa_search_starting_price_usd, the same number the /villas/
 * price filter and sort use. Villas without a price go last, by name.
 *
 * @param string $taxonomy Taxonomy slug.
 * @param string $term     Term slug.
 * @param string $order    price-desc, price-asc or title.
 * @return int[]
 */
function gutenberg_lab_blocks_get_villa_ids_by_term( $taxonomy, $term, $order = 'price-desc' ) {
	if ( '' === $term || ! array_key_exists( $taxonomy, gutenberg_lab_blocks_get_landing_villa_taxonomies() ) ) {
		return array();
	}

	$ids = get_posts(
		array(
			'post_type'        => 'villa',
			'post_status'      => 'publish',
			'posts_per_page'   => 100,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'orderby'          => 'title',
			'order'            => 'ASC',
			'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy'         => $taxonomy,
					'field'            => 'slug',
					'terms'            => $term,
					// Child areas belong to their parent area's page.
					'include_children' => 'villa_location' === $taxonomy,
				),
			),
		)
	);

	$ids = array_map( 'intval', $ids );

	if ( 'title' === $order ) {
		return $ids; // Already sorted by name.
	}

	// Sort in PHP so villas without a price stay in the list (a meta_key orderby
	// would drop them). usort is stable on PHP 8, so ties keep name order.
	$prices = array();
	foreach ( $ids as $id ) {
		// A landing page price (see the villa's "Landing page price") wins.
		$price   = get_post_meta( $id, 'villa_search_starting_price_usd', true );
		$landing = preg_replace( '/[^\d.]/', '', (string) get_post_meta( $id, 'villa_card_landing_price', true ) );
		if ( is_numeric( $landing ) && (float) $landing > 0 ) {
			$price = $landing;
		}

		$prices[ $id ] = is_numeric( $price ) && (float) $price > 0 ? (float) $price : null;
	}

	$direction = 'price-asc' === $order ? 1 : -1;
	usort(
		$ids,
		static function ( $a, $b ) use ( $prices, $direction ) {
			if ( null === $prices[ $a ] || null === $prices[ $b ] ) {
				return ( null === $prices[ $a ] ) <=> ( null === $prices[ $b ] );
			}

			return $direction * ( $prices[ $a ] <=> $prices[ $b ] );
		}
	);

	return $ids;
}

/**
 * Card settings shared by the /villas/ results and landing page villa grids.
 *
 * @param array<string, mixed> $overrides Settings to change for one caller.
 * @return array<string, mixed>
 */
function gutenberg_lab_blocks_get_listing_villa_card_args( $overrides = array() ) {
	return array_merge(
		array(
			'explore_cta_style' => function_exists( 'gutenberg_lab_blocks_get_villa_card_explore_cta_style' )
				? gutenberg_lab_blocks_get_villa_card_explore_cta_style()
				: 'outline',
			'heading_level'     => 3,
			'presentation'      => 'collection',
			'show_description'  => true,
			'show_details'      => true,
			'show_fact_icons'   => true,
			'show_price'        => true,
		),
		$overrides
	);
}

/**
 * Registers the editable SEO fields for pages.
 *
 * Empty fields fall back to the theme's existing SEO rules, so existing pages
 * are unchanged until someone fills them in.
 */
function gutenberg_lab_blocks_register_page_seo_meta() {
	$fields = array(
		'landing_seo_title'       => 'sanitize_text_field',
		'landing_seo_description' => 'sanitize_textarea_field',
	);

	foreach ( $fields as $key => $sanitize ) {
		register_post_meta(
			'page',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => true,
				'sanitize_callback' => $sanitize,
				'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
					return current_user_can( 'edit_post', $post_id );
				},
			)
		);
	}

	// "Hide from search engines": the theme's inc/seo.php reads this for the
	// robots tag and the sitemap.
	register_post_meta(
		'page',
		'landing_seo_noindex',
		array(
			'type'              => 'boolean',
			'single'            => true,
			'default'           => false,
			'show_in_rest'      => true,
			'sanitize_callback' => 'rest_sanitize_boolean',
			'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
				return current_user_can( 'edit_post', $post_id );
			},
		)
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_page_seo_meta' );

/**
 * Loads the SEO sidebar panel in the page editor.
 */
function gutenberg_lab_blocks_enqueue_landing_seo_panel() {
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

	if ( $screen && 'page' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_script(
		'gutenberg-lab-blocks-landing-seo-panel',
		plugins_url( 'assets/js/landing-seo-panel.js', dirname( __DIR__ ) . '/gutenberg-lab-blocks.php' ),
		array( 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins' ),
		gutenberg_lab_blocks_asset_version( 'assets/js/landing-seo-panel.js' ),
		array( 'in_footer' => true )
	);
}
add_action( 'enqueue_block_editor_assets', 'gutenberg_lab_blocks_enqueue_landing_seo_panel' );

/**
 * Collects FAQ questions and answers from a list of parsed blocks.
 *
 * Hidden blocks are skipped so the schema never describes text visitors can't
 * see. Reusable blocks are not followed: FAQ items live on the page itself.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @param array<int, array<string, string>> $items Collected items (by reference).
 */
function gutenberg_lab_blocks_collect_faq_items( $blocks, &$items ) {
	foreach ( $blocks as $block ) {
		if ( ! empty( $block['attrs']['vvmHidden'] ) ) {
			continue;
		}

		if ( 'gutenberg-lab-blocks/faq-item' === ( $block['blockName'] ?? '' ) ) {
			$question = trim( wp_strip_all_tags( (string) ( $block['attrs']['question'] ?? '' ) ) );
			$answer   = trim( wp_kses( (string) ( $block['attrs']['answer'] ?? '' ), array( 'a' => array( 'href' => true ), 'strong' => array(), 'em' => array(), 'br' => array() ) ) );

			if ( '' !== $question && '' !== $answer ) {
				$items[] = array(
					'question' => html_entity_decode( $question, ENT_QUOTES, 'UTF-8' ),
					'answer'   => $answer,
				);
			}
		}

		if ( ! empty( $block['innerBlocks'] ) ) {
			gutenberg_lab_blocks_collect_faq_items( $block['innerBlocks'], $items );
		}
	}
}

/**
 * Returns FAQPage schema for a post, or null when it has no FAQ items.
 *
 * @param WP_Post|null $post    Current post.
 * @param string       $page_id The WebPage @id the FAQ belongs to.
 * @return array<string, mixed>|null
 */
function gutenberg_lab_blocks_get_faq_schema( $post, $page_id = '' ) {
	if ( ! $post instanceof WP_Post || ! has_block( 'gutenberg-lab-blocks/faq-item', $post ) ) {
		return null;
	}

	$items = array();
	gutenberg_lab_blocks_collect_faq_items( parse_blocks( $post->post_content ), $items );

	if ( ! $items ) {
		return null;
	}

	return array(
		'@type'      => 'FAQPage',
		'@id'        => get_permalink( $post ) . '#faq',
		'isPartOf'   => $page_id ? array( '@id' => $page_id ) : null,
		'mainEntity' => array_map(
			static function ( $item ) {
				return array(
					'@type'          => 'Question',
					'name'           => $item['question'],
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => $item['answer'],
					),
				);
			},
			$items
		),
	);
}

/**
 * Adds FAQPage schema to the theme's JSON-LD graph.
 *
 * @param array<int, array<string, mixed>> $graph   Schema graph nodes.
 * @param array<string, mixed>             $context Theme SEO context.
 * @return array<int, array<string, mixed>>
 */
function gutenberg_lab_blocks_add_faq_schema_to_graph( $graph, $context ) {
	$faq = gutenberg_lab_blocks_get_faq_schema( $context['object'] ?? null, ( $context['url'] ?? '' ) . '#webpage' );

	if ( $faq ) {
		$graph[] = $faq;
	}

	return $graph;
}
add_filter( 'gutenberg_lab_vvm_seo_schema_graph', 'gutenberg_lab_blocks_add_faq_schema_to_graph', 10, 2 );

/**
 * Lists the Contact Form 7 forms the Landing Enquiry Form block can show.
 *
 * Forms are matched by slug, not ID, because IDs differ between local,
 * staging and live while the slugs our setup script creates stay the same.
 *
 * @return array<int, array{slug: string, title: string}>
 */
function gutenberg_lab_blocks_get_enquiry_form_options() {
	if ( ! post_type_exists( 'wpcf7_contact_form' ) ) {
		return array();
	}

	$forms = get_posts(
		array(
			'post_type'      => 'wpcf7_contact_form',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	return array_map(
		static function ( $form ) {
			return array(
				'slug'  => $form->post_name,
				'title' => html_entity_decode( get_the_title( $form ), ENT_QUOTES, 'UTF-8' ),
			);
		},
		$forms
	);
}

/**
 * Passes the form list and villa taxonomies to the block editor.
 */
function gutenberg_lab_blocks_localize_landing_editor_data() {
	$data = array(
		'enquiryForms'    => gutenberg_lab_blocks_get_enquiry_form_options(),
		'villaTaxonomies' => array_map(
			static function ( $slug, $label ) {
				return array(
					'value' => $slug,
					'label' => $label,
				);
			},
			array_keys( gutenberg_lab_blocks_get_landing_villa_taxonomies() ),
			gutenberg_lab_blocks_get_landing_villa_taxonomies()
		),
	);

	wp_add_inline_script(
		'wp-blocks',
		'window.gutenbergLabLanding = ' . wp_json_encode( $data ) . ';',
		'before'
	);
}
add_action( 'enqueue_block_editor_assets', 'gutenberg_lab_blocks_localize_landing_editor_data' );

/**
 * Registers the "Landing page" starter pattern.
 *
 * Because it targets core/post-content on pages, WordPress offers it in the
 * "Choose a pattern" window when someone creates a new page.
 */
function gutenberg_lab_blocks_register_landing_page_pattern() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern_category(
		'barbados-escapes-landing',
		array( 'label' => __( 'Landing pages', 'gutenberg-lab-blocks' ) )
	);

	register_block_pattern(
		'gutenberg-lab-blocks/landing-page',
		array(
			'title'       => __( 'Landing page', 'gutenberg-lab-blocks' ),
			'description' => __( 'The master landing page: hero, intro, feature blocks, villas by tag, experiences, testimonial, who you will work with, Good to know and an enquiry form. Hide or delete any section.', 'gutenberg-lab-blocks' ),
			'categories'  => array( 'barbados-escapes-landing' ),
			'blockTypes'  => array( 'core/post-content' ),
			'postTypes'   => array( 'page' ),
			'content'     => gutenberg_lab_blocks_get_landing_page_markup( gutenberg_lab_blocks_get_landing_page_placeholder_content() ),
		)
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_landing_page_pattern', 20 );

require_once __DIR__ . '/landing-page-markup.php';
