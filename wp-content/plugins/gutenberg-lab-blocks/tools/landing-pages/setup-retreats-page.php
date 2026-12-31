<?php
/**
 * Sets up the Retreats landing page (Natalie's brief, 13 Dec 2026).
 *
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/landing-pages/setup-retreats-page.php          # dry run
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/landing-pages/setup-retreats-page.php apply    # write
 *
 * What it does (safe to re-run):
 * 1. Creates the "Retreats" villa tag and adds it to the launch villas. It only
 *    adds the tag; it never removes tags the team added or changes villa content.
 *    Villas Natalie took off the list are untagged (exact name match only).
 * 2. Imports Natalie's photos from retreats-photos/ into the Media Library,
 *    with her titles and alt text. Each photo is imported once; re-runs reuse it.
 * 3. Creates the page /barbados-retreat-villas as a draft from the page text in
 *    "Retreats landing page final" (Google Doc), with the photos, SEO title and
 *    meta description. If the page already exists its content is left alone, so
 *    editor changes survive; pass "content" with "apply" to rebuild it.
 *
 * Run tools/landing-pages/setup-forms.php first so the retreat-enquiry form
 * exists.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

$cli_args        = (array) ( $args ?? array() );
$apply           = in_array( 'apply', $cli_args, true );
$rebuild_content = in_array( 'content', $cli_args, true );
// "villa-block": update only the villa grid's settings on an existing page,
// leaving every other edit on the page as it is.
$update_villa_block = in_array( 'villa-block', $cli_args, true );
$prefix          = $apply ? '' : '[dry run] ';

$tag_slug  = 'retreats';
$page_slug = 'barbados-retreat-villas';

// Launch villas from Natalie's emails, by name as she wrote them. The slider
// sorts them by price, so the order here does not matter. Check the dry run's
// "matched" lines: each name must point at the right villa.
// 17 Dec: Seascape added, "Kaiso" on its own removed (Kaiso and Kai stays).
$launch_villas  = array( 'Kaiso and Kai', 'Seastar House', 'Monkey Hill', 'Ocean Heights', 'Tara House', 'Seascape' );
// Landing card prices where the cards would otherwise show a smaller-villa
// rate (Natalie, 28 Dec 2026).
$landing_prices = array(
	'Seastar House' => 'From $1,900',
	'Seascape'      => 'From $1,290',
);
$removed_villas = array( 'Kaiso' );

// Natalie's photo list: file in retreats-photos/ => title and alt text.
// Hero alt text describes the photo she sent (pool edge, not mats on a deck).
$photos = array(
	// 28 Dec: Natalie's new hero ("Hero 3"). The old hero file stays in the
	// folder but is no longer used.
	'hero'     => array( 'barbados-retreat-villa-pool-hero.jpg', 'Barbados Retreat Villa Pool', 'Guest relaxing by a private villa pool in Barbados, with a tray of fresh fruit' ),
	'feature1' => array( 'barbados-retreat-villa-group-practice-space.jpg', 'Barbados Retreat Villa Group Practice Space', 'Space for a group practice at a Barbados villa' ),
	'feature2' => array( 'barbados-retreat-villa-group-dining.jpg', 'Barbados Retreat Villa Group Dining', 'Outdoor dining table set for a retreat group in Barbados' ),
	'feature3' => array( 'barbados-retreat-villa-viewing.jpg', 'Barbados Retreat Villa Viewing', 'Retreat organiser viewing a villa in Barbados' ),
	'teachers' => array( 'barbados-retreat-teacher.jpg', 'Barbados Retreat Teacher', 'Teacher leading a class at a Barbados villa' ),
	'chefs'    => array( 'barbados-retreat-private-chef.jpg', 'Barbados Retreat Private Chef', 'Private chef preparing a meal for a retreat group in Barbados' ),
	'transfer' => array( 'barbados-retreat-airport-transfer.jpg', 'Barbados Retreat Airport Transfer', 'Driver meeting retreat guests in Barbados' ),
	'island'   => array( 'barbados-retreat-island-experience.jpg', 'Barbados Retreat Island Experience', 'The Barbados coast on a free afternoon' ),
	'quote'    => array( 'barbados-retreat-monkey-hill-pool.jpg', 'Barbados Retreat Monkey Hill Pool', 'Pool and terrace at Monkey Hill villa in Barbados' ),
	'team'     => array( 'natalie-heilling-barbados-escapes.jpg', 'Natalie Heilling Barbados Escapes', 'Natalie Heilling, founder of Barbados Escapes' ),
);

/**
 * Reduces a villa title to the name people use: entities decoded, "&" read as
 * "and", a leading "Villa " and a trailing ", Location" dropped, lower case.
 * "Villa Kaiso &amp; Kai, Fitts Village" becomes "kaiso and kai".
 *
 * @param string $title Villa title or name.
 * @return string
 */
$villa_key = static function ( $title ) {
	$title = html_entity_decode( (string) $title, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$title = preg_replace( '/\s*&\s*/', ' and ', $title );
	$title = preg_replace( '/,.*$/', '', $title );
	$title = preg_replace( '/^villa\s+/i', '', trim( $title ) );

	return strtolower( trim( preg_replace( '/\s+/', ' ', $title ) ) );
};

/**
 * Finds a villa by name: exact slug, then a title whose name matches exactly
 * (see $villa_key), then, unless $exact_only, a name that starts with it
 * ("Seastar House and Cottage"). Exact matches win, so "Kaiso" never picks
 * "Kaiso and Kai", and "Kaiso and Kai" can't match "Kaiso" or "Kai". Any status.
 *
 * @param string $name       Villa name.
 * @param bool   $exact_only Skip the prefix pass.
 * @return WP_Post|null
 */
$find_villa = static function ( $name, $exact_only = false ) use ( $villa_key ) {
	$villa = get_page_by_path( sanitize_title( $name ), OBJECT, 'villa' );
	if ( $villa ) {
		return $villa;
	}

	$villas = get_posts(
		array(
			'post_type'      => 'villa',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	$key = $villa_key( $name );
	foreach ( $exact_only ? array( 'exact' ) : array( 'exact', 'prefix' ) as $mode ) {
		foreach ( $villas as $candidate ) {
			$candidate_key = $villa_key( $candidate->post_title );
			if ( 'exact' === $mode ? $candidate_key === $key : 0 === strpos( $candidate_key, $key . ' ' ) ) {
				return $candidate;
			}
		}
	}

	return null;
};

// 1. Tag.
$term = get_term_by( 'slug', $tag_slug, 'villa_tag' );
if ( ! $term ) {
	WP_CLI::log( "{$prefix}Create villa tag \"Retreats\"" );
	if ( $apply ) {
		$created = wp_insert_term(
			'Retreats',
			'villa_tag',
			array(
				'slug'        => $tag_slug,
				'description' => 'Villas that allow retreats. Feeds the /barbados-retreat-villas page only.',
			)
		);
		if ( is_wp_error( $created ) ) {
			WP_CLI::error( $created->get_error_message() );
		}
	}
}

foreach ( $launch_villas as $villa_name ) {
	$villa = $find_villa( $villa_name );

	if ( ! $villa ) {
		WP_CLI::warning( "No villa called \"{$villa_name}\": tag it by hand in Villas." );
		continue;
	}

	WP_CLI::log( "\"{$villa_name}\" matched {$villa->post_title} (/{$villa->post_name}/)" );

	// The landing cards show the short name from Natalie's mock. A short name
	// someone has already typed in the villa editor is left alone.
	$short_name = (string) get_post_meta( $villa->ID, 'villa_card_short_name', true );
	if ( '' !== $short_name ) {
		WP_CLI::log( "Keep short name \"{$short_name}\" on {$villa->post_title}" );
	} elseif ( html_entity_decode( $villa->post_title ) !== $villa_name ) {
		WP_CLI::log( "{$prefix}Set short name \"{$villa_name}\" on {$villa->post_title}" );
		if ( $apply ) {
			update_post_meta( $villa->ID, 'villa_card_short_name', $villa_name );
		}
	}

	// 28 Dec: Natalie's prices for the whole property on retreat cards. The
	// villa's own card price is left alone; an existing value is kept.
	if ( isset( $landing_prices[ $villa_name ] ) ) {
		$landing_price = (string) get_post_meta( $villa->ID, 'villa_card_landing_price', true );
		if ( '' !== $landing_price ) {
			WP_CLI::log( "Keep landing price \"{$landing_price}\" on {$villa->post_title}" );
		} else {
			WP_CLI::log( "{$prefix}Set landing price \"{$landing_prices[ $villa_name ]}\" on {$villa->post_title}" );
			if ( $apply ) {
				update_post_meta( $villa->ID, 'villa_card_landing_price', $landing_prices[ $villa_name ] );
			}
		}
	}

	if ( has_term( $tag_slug, 'villa_tag', $villa ) ) {
		WP_CLI::log( "Keep {$villa->post_title}: already tagged" );
		continue;
	}

	WP_CLI::log( "{$prefix}Tag {$villa->post_title} (#{$villa->ID}, {$villa->post_status}) as Retreats" );
	if ( $apply ) {
		wp_add_object_terms( $villa->ID, $tag_slug, 'villa_tag' );
	}
}

// Exact name only: a prefix match on "Kaiso" would hit "Kaiso and Kai".
foreach ( $removed_villas as $villa_name ) {
	$villa = $find_villa( $villa_name, true );
	if ( $villa && has_term( $tag_slug, 'villa_tag', $villa ) ) {
		WP_CLI::log( "{$prefix}Untag {$villa->post_title} (#{$villa->ID}): off Natalie's list" );
		if ( $apply ) {
			wp_remove_object_terms( $villa->ID, $tag_slug, 'villa_tag' );
		}
	}
}

// 2. Photos. Matched on a meta key holding the file name, so re-runs reuse them.
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$images = array();
foreach ( $photos as $key => list( $file, $title, $alt ) ) {
	$existing      = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_gutenberg_lab_landing_photo',
			'meta_value'     => $file,
		)
	);
	$attachment_id = $existing ? (int) $existing[0] : 0;

	if ( $attachment_id ) {
		WP_CLI::log( "Keep photo {$file} (#{$attachment_id})" );
	} else {
		WP_CLI::log( "{$prefix}Import photo {$file}" );
		if ( $apply ) {
			// Sideload moves the file it is given, so hand it a temp copy.
			$tmp = wp_tempnam( $file );
			copy( __DIR__ . '/retreats-photos/' . $file, $tmp );
			$attachment_id = media_handle_sideload(
				array(
					'name'     => $file,
					'tmp_name' => $tmp,
				),
				0,
				$title
			);
			if ( is_wp_error( $attachment_id ) ) {
				WP_CLI::error( "{$file}: " . $attachment_id->get_error_message() );
			}
			update_post_meta( $attachment_id, '_gutenberg_lab_landing_photo', $file );
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $alt );
		}
	}

	$images[ $key ] = $attachment_id
		? array(
			'id'  => $attachment_id,
			'url' => wp_get_attachment_url( $attachment_id ),
			'alt' => $alt,
		)
		: null;
}

// The quote's photo links to the villa it shows.
$monkey_hill = $find_villa( 'Monkey Hill' );
if ( ! $monkey_hill ) {
	WP_CLI::warning( 'No Monkey Hill villa: the quote photo will have no link.' );
}

// 3. Page. Text is Natalie's, word for word, in the template's section order.
$content = array(
	'hero'        => array(
		'image'         => $images['hero'],
		'headline'      => 'Private retreat villas in Barbados',
		'subline'          => 'The whole villa for your group. Everything else, handled.',
		'button_label'     => 'Plan your retreat',
		'button_anchor'    => 'plan-your-retreat',
		'secondary_label'  => 'See the villas',
		'secondary_anchor' => 'retreat-villas',
	),
	'intro'       => array(
		'paragraphs' => array(
			'Running a retreat is a business. You put down the deposit, you set the price per place, and you answer for everything that happens while your guests are away.',
			'We handle everything on the ground in Barbados. We help you choose a villa that suits your group and your numbers, plan the week with you, and look after your guests from arrival to departure, so you can put your energy into leading.',
		),
		'link_label'  => 'Tell us about your retreat',
		'link_anchor' => 'plan-your-retreat',
	),
	'features'    => array(
		array(
			'image'       => $images['feature1'],
			'label'       => 'The space',
			'link_label'  => 'See the villas',
			'link_anchor' => 'retreat-villas',
			'heading'    => 'The whole villa is yours',
			'paragraphs' => array( 'Your group has the house, garden and pool to itself, with no other guests sharing the space. Every villa we recommend has an open area where everyone can practise together and bedrooms with room to rest between sessions. Some have a separate cottage for a teacher who needs space of their own.' ),
		),
		array(
			'image'       => $images['feature2'],
			'label'       => 'Looked after',
			'link_label'  => 'Plan your week with us',
			'link_anchor' => 'plan-your-retreat',
			'heading'    => 'We look after the island. You look after the group.',
			'paragraphs' => array( 'Guests land on different flights, eat in different ways and want different things from their afternoon off. We arrange airport pickups, a chef who plans menus around every diet in the group, and outings across the island. If anything goes wrong during the week, you call us, not a booking line overseas.' ),
		),
		array(
			'image'       => $images['feature3'],
			'label'       => 'No surprises',
			'link_label'  => 'Book a walk-round',
			'link_anchor' => 'plan-your-retreat',
			'heading'    => 'See it before you book it',
			'paragraphs' => array( 'Most retreats sell months before anyone travels, so you need to be sure of the space. We will walk you round in person or on a live video call, and measure the practice area for you.' ),
		),
	),
	'villas'      => array(
		'label'       => 'Checked for retreats',
		'heading'     => 'Villas we recommend for retreats',
		'anchor'      => 'retreat-villas',
		'line'        => 'Every villa here allows retreats and has been checked for group space, quiet and privacy. Tell us your group size and we will send a quote.',
		'taxonomy'    => 'villa_tag',
		'term'        => $tag_slug,
		'order'       => 'price-desc',
		// Each card's Enquire button scrolls to the retreat form.
		'enquiry_url' => '#plan-your-retreat',
	),
	'experiences' => array(
		// 30 Dec: Natalie changed the label to "Add to your retreat".
		'label'   => 'Add to your retreat',
		'heading' => 'Everything around the practice',
		'tiles'   => array(
			array(
				'image' => $images['teachers'],
				'title' => 'Teachers and practitioners',
				'text'  => 'Experienced local practitioners to add to your programme.',
			),
			array(
				'image' => $images['chefs'],
				'title' => 'Private chefs',
				'text'  => 'Menus planned around your group and every diet in it.',
			),
			array(
				'image' => $images['transfer'],
				'title' => 'Transfers',
				'text'  => 'Airport pickups for every guest, whatever their flight.',
			),
			array(
				'image' => $images['island'],
				'title' => 'Island experiences',
				'text'  => 'Time away from the villa, arranged for your group.',
			),
		),
		'line'               => 'Nothing is a fixed package. Tell us what your retreat needs and we will arrange it.',
		'line_button_label'  => 'Tell us what you need',
		'line_button_anchor' => 'plan-your-retreat',
	),
	'quote'       => array(
		// Curly quotes (28 Dec: straight ones showed as ticks).
		'headline'   => '“We are already booking next year.”',
		'quote'      => 'Group of 9 ladies on a Pilates / Fitness retreat. We rented the entire villa, cottage as well. It was perfect. From start to finish. Hands down one of the best outdoor spaces I have ever seen.',
		'name'       => 'April S · Pilates and fitness retreat at Monkey Hill',
		// Final design (19 Dec): Monkey Hill photo beside the quote, linked to
		// the villa page.
		'image'      => $images['quote'],
		'image_link' => $monkey_hill ? wp_make_link_relative( get_permalink( $monkey_hill ) ) : '',
	),
	'team'        => array(
		'image'      => $images['team'],
		'label'      => 'Who you’ll work with',
		'heading'    => 'Natalie Heilling and the team',
		'paragraphs' => array(
			'Natalie founded Barbados Escapes after more than ten years living and working on the island. Before that, she spent twenty years in executive search, working out what people genuinely need. She is a certified life coach through Mindvalley and a Level 3 energy practitioner, so she understands what a group needs from a retreat.',
			'Natalie and her team help you plan every detail to make sure your retreat is a success. They help you choose the right villa, walk you round it, and are on call throughout your week.',
		),
	),
	'faq'         => array(
		'heading' => 'Good to know',
		'line'    => 'The questions organisers ask us most.',
		'items'   => array(
			array(
				'question' => 'Can we see the villa before we book?',
				'answer'   => 'Yes. We will show you round in person, or on a live video call if you can’t travel before booking.',
			),
			array(
				'question' => 'Will the villa be just for our group?',
				'answer'   => 'Yes. You book the whole villa for your dates, so no other guests stay while you are there.',
			),
			array(
				'question' => 'How do we price places if some guests share rooms?',
				'answer'   => 'We send each villa’s room layout with your quote, including beds and bathrooms, so you can set prices for private and shared rooms.',
			),
			array(
				'question' => 'What happens if we don’t fill every place?',
				'answer'   => 'You book the whole villa, so the cost stays the same whatever your numbers. That’s why we help you choose a villa sized to the places you can realistically sell.',
			),
			array(
				'question' => 'How far ahead should we book?',
				'answer'   => 'Most retreats sell their places six to twelve months ahead, so the earlier the better, especially for the winter season.',
			),
			array(
				'question' => 'Can we bring our own teachers or facilitators?',
				'answer'   => 'Yes, at every villa on this page. Tell us who is coming and we will let the owner know in advance.',
			),
			array(
				'question' => 'How do deposits and payments work?',
				'answer'   => 'A deposit secures your dates and the balance is due before arrival. Your quote sets out every cost and tax, with the full terms.',
			),
		),
	),
	'form'        => array(
		'anchor'       => 'plan-your-retreat',
		'label'        => 'Plan your retreat',
		'heading'      => 'Tell us about your group',
		'line'         => 'We will come back with the villas that fit.',
		'steps'        => array(
			array(
				'title' => 'We send you villas that fit',
				'text'  => 'Matched to your numbers, dates and budget, with the room layouts.',
			),
			array(
				'title' => 'We talk it through',
				'text'  => 'A call to plan the week and what your group needs.',
			),
			array(
				'title' => 'You see it before you book',
				'text'  => 'A walk-round in person or on a live video call.',
			),
		),
		'contact_html' => 'Prefer to talk?<br><a href="tel:+12468505656">+1 246 850 5656</a> · <a href="https://wa.me/12468505656">WhatsApp</a>',
		'form_slug'    => 'retreat-enquiry',
	),
	// Phones only: a bar fixed to the bottom of the screen.
	'mobile_bar'  => array(
		array(
			'label' => 'Plan your retreat',
			'url'   => 'plan-your-retreat',
		),
		array(
			'label' => 'WhatsApp',
			'url'   => 'https://wa.me/12468505656',
		),
	),
);

$seo = array(
	'landing_seo_title'       => 'Retreat Villas in Barbados | Barbados Escapes',
	'landing_seo_description' => 'Private villas in Barbados for yoga retreats, wellness retreats and company workshops. The whole villa for your group, with transfers, chefs and outings arranged on the island.',
);

$page = get_page_by_path( $page_slug, OBJECT, 'page' );

if ( ! $page ) {
	WP_CLI::log( "{$prefix}Create draft page /{$page_slug}/" );
} elseif ( $rebuild_content ) {
	WP_CLI::log( "{$prefix}Rebuild content of page #{$page->ID} /{$page_slug}/ (a revision keeps the old version)" );
} elseif ( $update_villa_block ) {
	WP_CLI::log( "{$prefix}Update the villa grid settings on page #{$page->ID} /{$page_slug}/ (the rest of the page is kept)" );
} else {
	WP_CLI::log( "Keep content of page #{$page->ID} /{$page_slug}/ (pass \"content\" to rebuild, or \"villa-block\" for the villa grid settings only)" );
}

if ( $apply ) {
	$postarr = array(
		'post_type'  => 'page',
		'post_title' => 'Retreat villas in Barbados',
		'post_name'  => $page_slug,
	);

	if ( ! $page ) {
		$postarr['post_status']  = 'draft';
		$postarr['post_content'] = gutenberg_lab_blocks_get_landing_page_markup( $content );
		$page_id                 = wp_insert_post( wp_slash( $postarr ), true );
	} else {
		$page_id = $page->ID;
		if ( $rebuild_content ) {
			$postarr['ID']           = $page_id;
			$postarr['post_content'] = gutenberg_lab_blocks_get_landing_page_markup( $content );
			$page_id                 = wp_update_post( wp_slash( $postarr ), true );
		} elseif ( $update_villa_block ) {
			// Same settings the template writes for the villas section.
			$villa_settings = array(
				'showVillaDescription' => false,
				'showVillaBathrooms'   => false,
				'villaEnquiryUrl'      => $content['villas']['enquiry_url'] ?? '',
			);
			$updated = 0;
			$walk    = static function ( array $blocks ) use ( &$walk, $villa_settings, &$updated ) {
				foreach ( $blocks as $index => $block ) {
					if (
						'gutenberg-lab-blocks/card-grid' === $block['blockName'] &&
						'villa-tag' === ( $block['attrs']['contentSource'] ?? '' )
					) {
						$blocks[ $index ]['attrs'] = array_merge( $block['attrs'], $villa_settings );
						++$updated;
					}
					if ( ! empty( $block['innerBlocks'] ) ) {
						$blocks[ $index ]['innerBlocks'] = $walk( $block['innerBlocks'] );
					}
				}
				return $blocks;
			};
			$new_content = serialize_blocks( $walk( parse_blocks( $page->post_content ) ) );

			if ( ! $updated ) {
				WP_CLI::warning( 'No "Villas by tag" grid found on the page: nothing changed.' );
			} else {
				$page_id = wp_update_post(
					wp_slash(
						array(
							'ID'           => $page_id,
							'post_content' => $new_content,
						)
					),
					true
				);
				WP_CLI::log( "  Updated {$updated} villa grid(s): description off, bathrooms off, Enquire link set" );
			}
		}
	}

	if ( is_wp_error( $page_id ) ) {
		WP_CLI::error( $page_id->get_error_message() );
	}

	foreach ( $seo as $key => $value ) {
		update_post_meta( $page_id, $key, $value );
	}

	WP_CLI::log( '  Page #' . $page_id . ': ' . get_permalink( $page_id ) );
}

if ( ! get_posts( array( 'post_type' => 'wpcf7_contact_form', 'name' => 'retreat-enquiry', 'posts_per_page' => 1 ) ) ) {
	WP_CLI::warning( 'The retreat-enquiry form does not exist yet: run setup-forms.php apply.' );
}

WP_CLI::success( $apply ? 'Retreats page set up. Review the draft, then publish.' : 'Dry run finished. Run again with "apply" to write.' );
