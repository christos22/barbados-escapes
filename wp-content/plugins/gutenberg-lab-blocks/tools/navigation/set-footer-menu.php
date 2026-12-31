<?php
/**
 * Replaces the links in one footer menu column.
 *
 *   wp eval-file .../tools/navigation/set-footer-menu.php villas "All Villas=/villas/" "Collections=collections" "Locations=locations"          # dry run
 *   wp eval-file .../tools/navigation/set-footer-menu.php explore "About Us=about-us" "Experiences=experiences" "Retreats=barbados-retreat-villas" "Contact=contact" apply
 *
 * First argument: the column, "villas" (Our Villas) or "explore" (Explore).
 * Then one "Label=target" per link, in order. A target that is the slug of a
 * page on this site becomes a page link (its URL follows the page); a slug
 * with no page becomes "/slug/", and a path or URL (such as "/villas/") is
 * kept as a custom link.
 *
 * The footer menus are wp_navigation DB posts, found through the footer
 * template part (the navigation block with the vvm-footer__nav--<column>
 * class), so no environment-specific ID is needed. The menu's previous
 * content is saved in its _footer_menu_backup meta before writing.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

$cli_args = array_values( (array) ( $args ?? array() ) );
$apply    = in_array( 'apply', $cli_args, true );
$prefix   = $apply ? '' : '[dry run] ';
$column   = $cli_args[0] ?? '';
$items    = array_values(
	array_filter(
		array_slice( $cli_args, 1 ),
		static function ( $arg ) {
			return 'apply' !== $arg;
		}
	)
);

if ( ! in_array( $column, array( 'villas', 'explore' ), true ) || ! $items ) {
	WP_CLI::error( 'Usage: set-footer-menu.php <villas|explore> "Label=target" ... [apply]' );
}

/**
 * Finds the navigation ref for a footer column inside a list of blocks.
 *
 * @param array<int, array<string, mixed>> $blocks Parsed blocks.
 * @param string                           $class  Class to look for.
 * @return int
 */
$find_ref = static function ( $blocks, $class ) use ( &$find_ref ) {
	foreach ( $blocks as $block ) {
		if (
			'core/navigation' === ( $block['blockName'] ?? '' )
			&& str_contains( (string) ( $block['attrs']['className'] ?? '' ), $class )
		) {
			return (int) ( $block['attrs']['ref'] ?? 0 );
		}
		if ( ! empty( $block['innerBlocks'] ) ) {
			$ref = $find_ref( $block['innerBlocks'], $class );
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

$menu_id = $find_ref( parse_blocks( $footer->content ), 'vvm-footer__nav--' . $column );
$menu    = $menu_id ? get_post( $menu_id ) : null;

if ( ! $menu || 'wp_navigation' !== $menu->post_type ) {
	WP_CLI::error( "Could not find the footer {$column} menu (navigation ref {$menu_id})." );
}

$current = array();
foreach ( parse_blocks( $menu->post_content ) as $block ) {
	if ( ! empty( $block['blockName'] ) ) {
		$current[] = wp_strip_all_tags( (string) ( $block['attrs']['label'] ?? $block['blockName'] ) );
	}
}
WP_CLI::log( "\"{$menu->post_title}\" (#{$menu->ID}) now: " . implode( ', ', $current ) );

$blocks = array();
foreach ( $items as $item ) {
	if ( ! str_contains( $item, '=' ) ) {
		WP_CLI::error( "\"{$item}\" is not Label=target." );
	}

	list( $label, $target ) = array_map( 'trim', explode( '=', $item, 2 ) );
	$page                   = preg_match( '~^[a-z0-9-]+(/[a-z0-9-]+)*$~', $target ) ? get_page_by_path( $target, OBJECT, 'page' ) : null;

	if ( $page ) {
		if ( 'publish' !== $page->post_status ) {
			WP_CLI::warning( "Page \"{$target}\" is {$page->post_status}: the \"{$label}\" link will only work once it is published." );
		}
		WP_CLI::log( "  {$label}: page #{$page->ID} " . get_permalink( $page ) );
		// Same shape the Site Editor saves for a page link, bound to the page
		// so the URL follows the page if its slug changes.
		$attrs = array(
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
		);
	} else {
		if ( ! preg_match( '~^(/|https?://)~', $target ) ) {
			WP_CLI::warning( "No page with slug \"{$target}\" on this site: linking to /{$target}/ instead." );
			$target = '/' . $target . '/';
		}
		WP_CLI::log( "  {$label}: custom link {$target}" );
		$attrs = array(
			'label' => $label,
			'url'   => $target,
			'kind'  => 'custom',
		);
	}

	$blocks[] = array(
		'blockName'    => 'core/navigation-link',
		'attrs'        => $attrs,
		'innerBlocks'  => array(),
		'innerHTML'    => '',
		'innerContent' => array(),
	);
}

$content = implode( "\n\n", array_map( 'serialize_block', $blocks ) );

if ( $content === $menu->post_content ) {
	WP_CLI::success( 'The menu already has these links.' );
	return;
}

WP_CLI::log( "{$prefix}Replace the links in \"{$menu->post_title}\" (#{$menu->ID}) with: " . implode( ', ', array_map( static fn( $b ) => $b['attrs']['label'], $blocks ) ) );

if ( ! $apply ) {
	WP_CLI::success( 'Dry run finished. Re-run with "apply" to write.' );
	return;
}

add_post_meta( $menu->ID, '_footer_menu_backup', wp_slash( $menu->post_content ) );
$result = wp_update_post(
	wp_slash(
		array(
			'ID'           => $menu->ID,
			'post_content' => $content,
		)
	),
	true
);
if ( is_wp_error( $result ) ) {
	WP_CLI::error( $result->get_error_message() );
}
WP_CLI::success( "Menu {$menu->ID} updated. The previous content is in its _footer_menu_backup meta." );
