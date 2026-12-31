<?php
/**
 * Adds a page link to the end of the footer "Explore" menu.
 *
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/navigation/add-footer-link.php Retreats barbados-retreat-villas          # dry run
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/navigation/add-footer-link.php Retreats barbados-retreat-villas apply    # write
 *
 * The footer menus are wp_navigation DB posts. The Explore one is found through
 * the footer template part (the navigation block with the
 * vvm-footer__nav--explore class), so no environment-specific ID is needed.
 * Idempotent: a link with the same label is never added twice.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

$cli_args = array_values( (array) ( $args ?? array() ) );
$apply    = in_array( 'apply', $cli_args, true );
$prefix   = $apply ? '' : '[dry run] ';
$label    = $cli_args[0] ?? '';
$slug     = $cli_args[1] ?? '';

if ( '' === $label || '' === $slug || 'apply' === $slug ) {
	WP_CLI::error( 'Usage: add-footer-link.php <label> <page-slug> [apply]' );
}

$page = get_page_by_path( $slug, OBJECT, 'page' );
if ( ! $page ) {
	WP_CLI::error( "No page with slug \"{$slug}\" on this site." );
}
if ( 'publish' !== $page->post_status ) {
	WP_CLI::warning( "Page \"{$slug}\" is {$page->post_status}: the link will only work once it is published." );
}

/**
 * Finds the navigation ref inside a list of blocks.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @return int
 */
$find_explore_ref = static function ( $blocks ) use ( &$find_explore_ref ) {
	foreach ( $blocks as $block ) {
		if (
			'core/navigation' === ( $block['blockName'] ?? '' )
			&& str_contains( (string) ( $block['attrs']['className'] ?? '' ), 'vvm-footer__nav--explore' )
		) {
			return (int) ( $block['attrs']['ref'] ?? 0 );
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$ref = $find_explore_ref( $block['innerBlocks'] );
			if ( $ref ) {
				return $ref;
			}
		}
	}

	return 0;
};

// The Site Editor's saved copy wins over the theme file.
$footer = get_block_template( get_stylesheet() . '//footer', 'wp_template_part' );
if ( ! $footer ) {
	WP_CLI::error( 'Could not load the footer template part.' );
}

$menu_id = $find_explore_ref( parse_blocks( $footer->content ) );
$menu    = $menu_id ? get_post( $menu_id ) : null;

if ( ! $menu || 'wp_navigation' !== $menu->post_type ) {
	WP_CLI::error( 'Could not find the footer Explore menu (navigation ref ' . $menu_id . ').' );
}

$blocks = array_values(
	array_filter(
		parse_blocks( $menu->post_content ),
		static function ( $block ) {
			return ! empty( $block['blockName'] );
		}
	)
);

foreach ( $blocks as $block ) {
	if ( $label === wp_strip_all_tags( (string) ( $block['attrs']['label'] ?? '' ) ) ) {
		WP_CLI::success( "\"{$label}\" is already in the {$menu->post_title} menu." );
		return;
	}
}

WP_CLI::log( "{$prefix}Add \"{$label}\" (page {$page->ID}) to the end of \"{$menu->post_title}\" (#{$menu->ID})" );

// Same shape the Site Editor saves for a page link, bound to the page so the
// URL follows the page if its slug changes.
$blocks[] = array(
	'blockName'    => 'core/navigation-link',
	'attrs'        => array(
		'label'    => $label,
		'type'     => 'page',
		'id'       => $page->ID,
		'url'      => get_permalink( $page ),
		'kind'     => 'post-type',
		'metadata' => array(
			'bindings' => array(
				'url' => array(
					'source' => 'core/post-data',
					'args'   => array( 'field' => 'link' ),
				),
			),
		),
	),
	'innerBlocks'  => array(),
	'innerHTML'    => '',
	'innerContent' => array(),
);

if ( ! $apply ) {
	WP_CLI::success( 'Dry run finished. Re-run with "apply" to write.' );
	return;
}

add_post_meta( $menu->ID, '_footer_menu_backup', wp_slash( $menu->post_content ) );
$result = wp_update_post(
	wp_slash(
		array(
			'ID'           => $menu->ID,
			'post_content' => implode( "\n\n", array_map( 'serialize_block', $blocks ) ),
		)
	),
	true
);
if ( is_wp_error( $result ) ) {
	WP_CLI::error( $result->get_error_message() );
}
WP_CLI::success( "Menu {$menu->ID} updated. The previous content is in its _footer_menu_backup meta." );
