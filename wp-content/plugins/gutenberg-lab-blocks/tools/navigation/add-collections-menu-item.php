<?php
/**
 * Adds "Collections" to the side menu and applies the brief's order.
 *
 * Menus are wp_navigation DB posts (the hamburger drawer is "Primary
 * Navigation"), so this runs per environment after the Collections page is
 * published there:
 *
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/navigation/add-collections-menu-item.php          # dry run
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/navigation/add-collections-menu-item.php apply    # write
 *
 * Idempotent: items are matched by label, so re-running changes nothing.
 * Items not named in $order (for example ones added later in the Site Editor)
 * are kept, after the ordered ones, in their current order.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

$apply  = in_array( 'apply', (array) ( $args ?? array() ), true );
$prefix = $apply ? '' : '[dry run] ';

// Side menu order from the Collections brief (6 Dec 2026). Neighbourhoods,
// List Your Villa and Travel Professionals join once their pages exist.
$order = array( 'Our Villas', 'Collections', 'Experiences', 'About Us', 'Contact' );

$menus = get_posts(
	array(
		'post_type'      => 'wp_navigation',
		'title'          => 'Primary Navigation',
		'post_status'    => 'publish',
		'posts_per_page' => 2,
	)
);
if ( 1 !== count( $menus ) ) {
	WP_CLI::error( 'Expected exactly one published "Primary Navigation" menu, found ' . count( $menus ) . '.' );
}
$menu = $menus[0];

$page = get_page_by_path( 'collections', OBJECT, 'page' );
if ( ! $page || 'publish' !== $page->post_status ) {
	WP_CLI::error( 'Publish the Collections page (slug "collections") on this site first.' );
}

$blocks   = parse_blocks( $menu->post_content );
$by_label = array();
$others   = array();

foreach ( $blocks as $block ) {
	if ( empty( $block['blockName'] ) ) {
		continue; // Whitespace between blocks.
	}
	$label = isset( $block['attrs']['label'] ) ? wp_strip_all_tags( $block['attrs']['label'] ) : '';
	if ( '' !== $label && in_array( $label, $order, true ) && ! isset( $by_label[ $label ] ) ) {
		$by_label[ $label ] = $block;
	} else {
		$others[] = $block;
	}
}

if ( ! isset( $by_label['Collections'] ) ) {
	WP_CLI::log( "{$prefix}Add \"Collections\" linking to page {$page->ID}" );
	// Same shape the Site Editor saves for a page link, bound to the page so the
	// URL follows the page if its slug ever changes.
	$by_label['Collections'] = array(
		'blockName'    => 'core/navigation-link',
		'attrs'        => array(
			'label'    => 'Collections',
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
}

$ordered = array();
foreach ( $order as $label ) {
	if ( isset( $by_label[ $label ] ) ) {
		$ordered[] = $by_label[ $label ];
	} else {
		WP_CLI::warning( "\"{$label}\" is not in the menu; skipped." );
	}
}
$ordered = array_merge( $ordered, $others );

$new_content = implode( "\n\n", array_map( 'serialize_block', $ordered ) );

// Compare with the current menu serialized the same way, so formatting
// differences from the Site Editor never count as a change.
$current_blocks  = array_filter(
	$blocks,
	static function ( $block ) {
		return ! empty( $block['blockName'] );
	}
);
$current_content = implode( "\n\n", array_map( 'serialize_block', $current_blocks ) );

if ( $new_content === $current_content ) {
	WP_CLI::success( 'Menu already up to date.' );
	return;
}

$labels = array_map(
	static function ( $block ) {
		return $block['attrs']['label'] ?? $block['blockName'];
	},
	$ordered
);
WP_CLI::log( "{$prefix}New order: " . implode( ', ', $labels ) );

if ( $apply ) {
	// Keep a copy next to the menu as a revision-free backup in post meta.
	add_post_meta( $menu->ID, '_collections_menu_backup', wp_slash( $menu->post_content ) );
	$result = wp_update_post(
		wp_slash(
			array(
				'ID'           => $menu->ID,
				'post_content' => $new_content,
			)
		),
		true
	);
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( $result->get_error_message() );
	}
	WP_CLI::success( "Menu {$menu->ID} updated. The previous content is in its _collections_menu_backup meta." );
} else {
	WP_CLI::success( 'Dry run finished. Re-run with "apply" to write these changes.' );
}
