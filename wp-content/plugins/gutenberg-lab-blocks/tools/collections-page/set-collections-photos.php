<?php
/**
 * Puts the final hero and Signature photos on the Collections page.
 *
 * Media IDs differ between local, staging and production, so the page can't
 * carry them across. Run this on each site after the page exists there:
 *
 *   wp eval-file .../set-collections-photos.php <hero.webp> <signature.webp>          # dry run
 *   wp eval-file .../set-collections-photos.php <hero.webp> <signature.webp> apply    # write
 *
 * It imports each file once (re-runs reuse the existing attachment), sets
 * its alt text, then updates the hero (media-panel) and the Signature
 * split-content block. Both blocks are dynamic, so only attributes change.
 */

if ( ! defined( 'WP_CLI' ) ) {
	return;
}

$args  = (array) ( $args ?? array() );
$apply = in_array( 'apply', $args, true );
$files = array_values( array_diff( $args, array( 'apply' ) ) );

if ( 2 !== count( $files ) ) {
	WP_CLI::error( 'Pass the hero file and the Signature file.' );
}

// Alt text is set on the attachment and copied into the block attributes.
$photos = array(
	'hero'      => array(
		'file' => $files[0],
		'alt'  => 'Aerial view of the west coast of Barbados, with beachfront villas, gardens and turquoise sea',
	),
	'signature' => array(
		'file' => $files[1],
		'alt'  => 'Aerial view of Tara House at Ashton Hall, with its pool and tropical gardens',
	),
);

$page = get_page_by_path( 'collections' );
if ( ! $page ) {
	WP_CLI::error( 'The Collections page (slug "collections") does not exist on this site.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$prefix = $apply ? '' : '[dry run] ';

foreach ( $photos as $key => $photo ) {
	if ( ! is_readable( $photo['file'] ) ) {
		WP_CLI::error( "Cannot read {$photo['file']}." );
	}

	// Reuse an attachment imported by an earlier run (matched by file name).
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'numberposts' => 1,
			'fields'      => 'ids',
			'meta_query'  => array(
				array(
					'key'     => '_wp_attached_file',
					'value'   => '/' . basename( $photo['file'] ),
					'compare' => 'LIKE',
				),
			),
		)
	);

	if ( $existing ) {
		$photos[ $key ]['id'] = (int) $existing[0];
		WP_CLI::log( "Reuse attachment {$existing[0]} for the {$key} photo" );
	} elseif ( $apply ) {
		// Sideload from a temp copy, because WordPress moves the file it is given.
		$tmp = wp_tempnam( basename( $photo['file'] ) );
		copy( $photo['file'], $tmp );
		$id = media_handle_sideload(
			array(
				'name'     => basename( $photo['file'] ),
				'tmp_name' => $tmp,
			),
			$page->ID
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id->get_error_message() );
		}
		$photos[ $key ]['id'] = (int) $id;
		WP_CLI::log( "Imported the {$key} photo as attachment {$id}" );
	} else {
		$photos[ $key ]['id'] = 0;
		WP_CLI::log( "{$prefix}Import " . basename( $photo['file'] ) . " for the {$key} photo" );
	}

	if ( $apply ) {
		update_post_meta( $photos[ $key ]['id'], '_wp_attachment_image_alt', $photo['alt'] );
		$photos[ $key ]['url'] = wp_get_attachment_url( $photos[ $key ]['id'] );
	}
}

// Swap the image attributes on the first hero and the Signature section only.
$blocks        = parse_blocks( $page->post_content );
$hero_done     = false;
$signature_set = false;

foreach ( $blocks as &$block ) {
	if ( ! $hero_done && 'gutenberg-lab-blocks/media-panel' === $block['blockName'] ) {
		$hero_done = true;
		$target    = 'hero';
	} elseif ( 'gutenberg-lab-blocks/split-content' === $block['blockName'] && 'signature' === ( $block['attrs']['anchor'] ?? '' ) ) {
		$signature_set = true;
		$target        = 'signature';
	} else {
		continue;
	}

	$old = $block['attrs']['imageId'] ?? 'none';
	WP_CLI::log( "{$prefix}Set the {$target} image (was attachment {$old})" );

	if ( $apply ) {
		$block['attrs']['imageId']  = $photos[ $target ]['id'];
		$block['attrs']['imageUrl'] = $photos[ $target ]['url'];
		$block['attrs']['imageAlt'] = $photos[ $target ]['alt'];
	}
}
unset( $block );

if ( ! $hero_done || ! $signature_set ) {
	WP_CLI::error( 'Could not find both the hero and the Signature section on the page.' );
}

if ( ! $apply ) {
	WP_CLI::success( 'Dry run finished. Re-run with "apply" to write these changes.' );
	return;
}

// Keep the previous content for a quick rollback, then save (creates a revision too).
update_post_meta( $page->ID, '_collections_photos_backup', wp_slash( $page->post_content ) );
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

WP_CLI::success( "Photos set on page {$page->ID}. The previous content is in its _collections_photos_backup meta." );
