<?php
/**
 * Puts the final photos on the Collections page: the hero and all 8 sections.
 *
 * Media IDs differ between local, staging and production, so the page can't
 * carry them across. Run this on each site after the page exists there:
 *
 *   wp eval-file .../set-collections-photos.php <photos-dir>                # dry run
 *   wp eval-file .../set-collections-photos.php <photos-dir> apply          # write
 *
 * <photos-dir> holds the WebP files named in $photos below. Each file is
 * imported once (re-runs reuse the attachment with the same file name), gets
 * its alt text, and replaces the image on the hero (first media-panel) or on
 * the split-content section with the matching HTML anchor.
 *
 * Before `ddev push-post`, swap the photos back to two placeholders that
 * exist on every site, because push-post refuses media the target lacks:
 *
 *   wp eval-file .../set-collections-photos.php placeholders apply
 *
 * Both blocks are dynamic, so only block attributes change. The previous
 * content is kept in the page's _collections_photos_backup meta (except in
 * placeholder mode, which removes it so push-post can copy the page).
 */

if ( ! defined( 'WP_CLI' ) ) {
	return;
}

$args         = (array) ( $args ?? array() );
$apply        = in_array( 'apply', $args, true );
$rest         = array_values( array_diff( $args, array( 'apply' ) ) );
$placeholders = array( 'placeholders' ) === $rest;

if ( 1 !== count( $rest ) ) {
	WP_CLI::error( 'Pass the photos folder, or "placeholders".' );
}

// Target => file and alt text. "hero" is the page's first media-panel; the
// rest are split-content HTML anchors (alt text as Jenny wrote it on staging).
$photos = array(
	'hero'              => array(
		'file' => 'collections-hero-barbados-west-coast-aerial.webp',
		'alt'  => 'Aerial view of the west coast of Barbados, with beachfront villas, gardens and turquoise sea',
	),
	'signature'         => array(
		'file' => 'collections-signature-ashton-hall-tara-house-drone.webp',
		'alt'  => 'Aerial view of Tara House at Ashton Hall, with its pool and tropical gardens',
	),
	'beachfront'        => array(
		'file' => 'collections-beachfront-seascape-deck-chairs-ocean.webp',
		'alt'  => 'Deck chairs on a beachfront terrace looking out to the sea at Seascape, Gibbes',
	),
	'beach-club-access' => array(
		'file' => 'collections-beach-club-mullins-bay-coco-13-aerial.webp',
		'alt'  => 'Aerial view of Mullins Beach and the west coast near Coco 13, Mullins Bay',
	),
	'fully-staffed'     => array(
		'file' => 'collections-fully-staffed-dolphin-beach-house-deck-chairs.webp',
		'alt'  => 'Deck chairs beside the sea at Dolphin Beach House, Fitts Village',
	),
	'golf-resort'       => array(
		'file' => 'collections-golf-royal-westmoreland-wild-cane-ridge.webp',
		'alt'  => 'Golf course view from Wild Cane Ridge 2 at Royal Westmoreland',
	),
	'mind-body'         => array(
		'file' => 'collections-mind-body-seastar-cold-water-sauna.webp',
		'alt'  => 'Cold water therapy and infrared sauna at Seastar House and Cottage, Gibbes',
	),
	'family'            => array(
		'file' => 'collections-family-monkey-hill-sugar-hill-aerial.webp',
		'alt'  => 'Aerial view of Monkey Hill and its gardens at Sugar Hill',
	),
	'weddings'          => array(
		'file' => 'collections-weddings-garden-reception-table.webp',
		'alt'  => 'Wedding reception table set in a tropical garden by the sea',
	),
);

// Placeholder mode: existing villa photos present on local, staging and live.
if ( $placeholders ) {
	foreach ( $photos as $key => $photo ) {
		$photos[ $key ]['file'] = 'hero' === $key
			? 'fitts-village-kai-villa-house-surrounding-garden.webp'
			: 'fitts-village-kai-villa-beach-access.webp';
		$photos[ $key ]['alt']  = '';
	}
}

$page = get_page_by_path( 'collections' );
if ( ! $page ) {
	WP_CLI::error( 'The Collections page (slug "collections") does not exist on this site.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$prefix = $apply ? '' : '[dry run] ';
$dir    = $placeholders ? '' : rtrim( $rest[0], '/' );

/**
 * Finds an attachment by file name (any upload month), or 0.
 */
$find_attachment = static function ( $basename ) {
	$ids = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array(
				array(
					'key'     => '_wp_attached_file',
					'value'   => '/' . $basename,
					'compare' => 'LIKE',
				),
			),
		)
	);
	return $ids ? (int) $ids[0] : 0;
};

foreach ( $photos as $key => $photo ) {
	$existing = $find_attachment( $photo['file'] );

	if ( $existing ) {
		$photos[ $key ]['id'] = $existing;
		WP_CLI::log( "Reuse attachment {$existing} for {$key}" );
	} elseif ( $placeholders ) {
		WP_CLI::error( "Placeholder {$photo['file']} is not in this site's media library." );
	} else {
		$path = "{$dir}/{$photo['file']}";
		if ( ! is_readable( $path ) ) {
			WP_CLI::error( "Cannot read {$path}." );
		}

		if ( $apply ) {
			// Sideload from a temp copy, because WordPress moves the file it is given.
			$tmp = wp_tempnam( $photo['file'] );
			copy( $path, $tmp );
			$id = media_handle_sideload(
				array(
					'name'     => $photo['file'],
					'tmp_name' => $tmp,
				),
				$page->ID
			);
			if ( is_wp_error( $id ) ) {
				WP_CLI::error( $id->get_error_message() );
			}
			$photos[ $key ]['id'] = (int) $id;
			WP_CLI::log( "Imported {$photo['file']} for {$key} as attachment {$id}" );
		} else {
			$photos[ $key ]['id'] = 0;
			WP_CLI::log( "{$prefix}Import {$photo['file']} for {$key}" );
		}
	}

	if ( $apply ) {
		// Alt text lives on the attachment too, so the media library matches.
		if ( ! $placeholders ) {
			update_post_meta( $photos[ $key ]['id'], '_wp_attachment_image_alt', $photo['alt'] );
		}
		$photos[ $key ]['url'] = wp_get_attachment_url( $photos[ $key ]['id'] );
	}
}

// Swap the image attributes on the hero and each anchored section.
$blocks = parse_blocks( $page->post_content );
$found  = array();

foreach ( $blocks as &$block ) {
	$target = null;

	if ( ! isset( $found['hero'] ) && 'gutenberg-lab-blocks/media-panel' === $block['blockName'] ) {
		$target = 'hero';
	} elseif ( 'gutenberg-lab-blocks/split-content' === $block['blockName'] ) {
		$anchor = $block['attrs']['anchor'] ?? '';
		$target = isset( $photos[ $anchor ] ) && 'hero' !== $anchor ? $anchor : null;
	}

	if ( null === $target ) {
		continue;
	}

	$found[ $target ] = true;
	$old              = $block['attrs']['imageId'] ?? 'none';
	WP_CLI::log( "{$prefix}Set the {$target} image (was attachment {$old})" );

	if ( $apply ) {
		$block['attrs']['imageId']  = $photos[ $target ]['id'];
		$block['attrs']['imageUrl'] = $photos[ $target ]['url'];
		$block['attrs']['imageAlt'] = $photos[ $target ]['alt'];
	}
}
unset( $block );

// Every target must exist, so a renamed anchor can't silently keep an old photo.
$missing = array_diff( array_keys( $photos ), array_keys( $found ) );
if ( $missing ) {
	WP_CLI::error( 'Not found on the page: ' . implode( ', ', $missing ) . '.' );
}

if ( ! $apply ) {
	WP_CLI::success( 'Dry run finished. Re-run with "apply" to write these changes.' );
	return;
}

// Keep the previous content for a quick rollback, then save (creates a revision too).
// Placeholder mode drops the backup instead: push-post copies post meta and
// refuses any media URL the target lacks, and the revision still has it.
if ( $placeholders ) {
	delete_post_meta( $page->ID, '_collections_photos_backup' );
} else {
	update_post_meta( $page->ID, '_collections_photos_backup', wp_slash( $page->post_content ) );
}
$result = wp_update_post(
	array(
		'ID'           => $page->ID,
		'post_content' => wp_slash( serialize_blocks( $blocks ) ),
	),
	true
);

if ( is_wp_error( $result ) ) {
	WP_CLI::error( $result->get_error_message() );
}

WP_CLI::success(
	$placeholders
		? "Placeholders set on page {$page->ID}. The previous content is in its latest revision."
		: "Photos set on page {$page->ID}. The previous content is in its _collections_photos_backup meta."
);
