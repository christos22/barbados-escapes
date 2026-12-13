<?php
/**
 * Sets up the 8 client-approved villa collections (Collections brief, 6 Dec 2026).
 *
 * Collections are DB content, so the same script runs on every environment:
 *
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/villa-search/setup-collections.php          # dry run
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/villa-search/setup-collections.php apply    # write
 *
 * What it does (idempotent, safe to re-run):
 * - Renames existing collections to the short public names, keeping their slugs
 *   so existing shared search links such as ?villa_collection=family-villas work.
 * - Creates Signature and Mind & Body if they don't exist.
 * - Shows the 8 in the public search and hides the excluded ones.
 * - Sets the public order through Intuitive Custom Post Order's term_order and
 *   enables drag-and-drop ordering for Collections in that plugin.
 *
 * It never deletes terms and never changes which villas are tagged: tagging is
 * done by the client's team.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

$apply = in_array( 'apply', (array) ( $args ?? array() ), true );

// Public order = array order. Existing slugs are kept (they match live), so
// renaming never breaks old links and never creates a duplicate term.
$approved = array(
	array( 'slug' => 'signature-villas', 'name' => 'Signature' ), // created on live by Natalie's team
	array( 'slug' => 'beachfront-villas', 'name' => 'Beachfront' ),
	array( 'slug' => 'villas-with-beach-club-access', 'name' => 'Beach Club Access' ),
	array( 'slug' => 'fully-staffed-villas', 'name' => 'Fully Staffed' ),
	array( 'slug' => 'golf-resort-villas', 'name' => 'Golf Resort' ),
	array( 'slug' => 'mind-body-villas', 'name' => 'Mind & Body' ), // created on live by Natalie's team
	array( 'slug' => 'family-villas', 'name' => 'Family' ),
	array( 'slug' => 'wedding-villas', 'name' => 'Weddings' ),
);

// Kept on villas for internal use, but no longer offered in the public search.
$hidden_slugs = array(
	'eco-friendly-villas',
	'ridgefront-villas',
	'villas-with-community-gym',
	'villas-with-private-gym-gym-equipment',
	'villas-with-pools',
	'villas-for-couples',
);

$taxonomy = 'villa_collection';
$prefix   = $apply ? '' : '[dry run] ';

global $wpdb;

// ICPO adds this column on activation; without it the order step can't work.
$has_term_order = (bool) $wpdb->get_var( "SHOW COLUMNS FROM {$wpdb->terms} LIKE 'term_order'" );
if ( ! $has_term_order ) {
	WP_CLI::error( 'The term_order column is missing. Activate Intuitive Custom Post Order first.' );
}

$position = 0;
foreach ( $approved as $collection ) {
	++$position;
	$term = get_term_by( 'slug', $collection['slug'], $taxonomy );

	if ( ! $term ) {
		WP_CLI::log( "{$prefix}Create \"{$collection['name']}\" ({$collection['slug']})" );
		if ( $apply ) {
			$created = wp_insert_term( $collection['name'], $taxonomy, array( 'slug' => $collection['slug'] ) );
			if ( is_wp_error( $created ) ) {
				WP_CLI::error( $created->get_error_message() );
			}
			$term = get_term( (int) $created['term_id'], $taxonomy );
		}
	} elseif ( html_entity_decode( $term->name, ENT_QUOTES ) !== $collection['name'] ) {
		// WordPress stores "&" as "&amp;" in term names, so compare decoded text.
		WP_CLI::log( "{$prefix}Rename \"{$term->name}\" to \"{$collection['name']}\" (slug {$term->slug} kept)" );
		if ( $apply ) {
			wp_update_term( $term->term_id, $taxonomy, array( 'name' => $collection['name'] ) );
		}
	}

	if ( ! $term ) {
		// Dry run of a term that doesn't exist yet: nothing more to report.
		continue;
	}

	if ( '1' !== (string) get_term_meta( $term->term_id, 'villa_search_enabled', true ) ) {
		WP_CLI::log( "{$prefix}Show \"{$collection['name']}\" in the public search" );
		if ( $apply ) {
			update_term_meta( $term->term_id, 'villa_search_enabled', 1 );
		}
	}

	$current_order = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT term_order FROM {$wpdb->terms} WHERE term_id = %d", $term->term_id )
	);
	if ( $current_order !== $position ) {
		WP_CLI::log( "{$prefix}Set \"{$collection['name']}\" to position {$position}" );
		if ( $apply ) {
			$wpdb->update( $wpdb->terms, array( 'term_order' => $position ), array( 'term_id' => $term->term_id ) );
		}
	}
}

// Excluded collections go after the approved 8 so the admin list stays tidy.
foreach ( $hidden_slugs as $slug ) {
	++$position;
	$term = get_term_by( 'slug', $slug, $taxonomy );
	if ( ! $term ) {
		continue;
	}

	// The meta is registered as boolean, so "off" is stored as an empty string.
	if ( (bool) get_term_meta( $term->term_id, 'villa_search_enabled', true ) ) {
		WP_CLI::log( "{$prefix}Hide \"{$term->name}\" from the public search" );
		if ( $apply ) {
			update_term_meta( $term->term_id, 'villa_search_enabled', 0 );
		}
	}

	$current_order = (int) $wpdb->get_var(
		$wpdb->prepare( "SELECT term_order FROM {$wpdb->terms} WHERE term_id = %d", $term->term_id )
	);
	if ( $current_order !== $position ) {
		if ( $apply ) {
			$wpdb->update( $wpdb->terms, array( 'term_order' => $position ), array( 'term_id' => $term->term_id ) );
		}
	}
}

// Let editors drag Collections into order, like Areas, in Villas > Collections.
$icpo_options = get_option( 'hicpo_options', array() );
$icpo_tags    = isset( $icpo_options['tags'] ) ? (array) $icpo_options['tags'] : array();
if ( ! in_array( $taxonomy, $icpo_tags, true ) ) {
	WP_CLI::log( "{$prefix}Enable drag-and-drop ordering for Collections in Intuitive CPO" );
	if ( $apply ) {
		$icpo_options['tags'] = array_values( array_merge( $icpo_tags, array( $taxonomy ) ) );
		update_option( 'hicpo_options', $icpo_options );
	}
}

// Direct term_order writes bypass the term API, so flush cached term queries.
if ( $apply ) {
	clean_taxonomy_cache( $taxonomy );
}

WP_CLI::success( $apply ? 'Collections are set up.' : 'Dry run finished. Re-run with "apply" to write these changes.' );
