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
 * 2. Creates the page /barbados-retreat-villas as a draft from the page text in
 *    "Retreats landing page final" (Google Doc), with its SEO title and meta
 *    description. If the page already exists its content is left alone, so
 *    editor changes survive; pass "content" with "apply" to rebuild it.
 *
 * Run tools/landing-pages/setup-forms.php first so the retreat-enquiry form
 * exists. Photos are added in the editor when Natalie sends them.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

$cli_args        = (array) ( $args ?? array() );
$apply           = in_array( 'apply', $cli_args, true );
$rebuild_content = in_array( 'content', $cli_args, true );
$prefix          = $apply ? '' : '[dry run] ';

$tag_slug  = 'retreats';
$page_slug = 'barbados-retreat-villas';

// Launch villas from Natalie's email, by name as she wrote them. The slider
// sorts them by price, so the order here does not matter. Check the dry run's
// "matched" lines: each name must point at the right villa.
$launch_villas = array( 'Kaiso and Kai', 'Kaiso', 'Seastar House', 'Monkey Hill', 'Ocean Heights', 'Tara House' );

/**
 * Finds a villa by name: exact slug, then exact title, then a title that starts
 * with the name (e.g. "Seastar House and Cottage"). Any post status.
 *
 * @param string $name Villa name.
 * @return WP_Post|null
 */
$find_villa = static function ( $name ) {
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

	foreach ( array( 'exact', 'prefix' ) as $mode ) {
		foreach ( $villas as $candidate ) {
			$title = html_entity_decode( $candidate->post_title, ENT_QUOTES, 'UTF-8' );
			if ( 'exact' === $mode ? 0 === strcasecmp( $title, $name ) : 0 === stripos( $title, $name . ' ' ) ) {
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

	if ( has_term( $tag_slug, 'villa_tag', $villa ) ) {
		WP_CLI::log( "Keep {$villa->post_title}: already tagged" );
		continue;
	}

	WP_CLI::log( "{$prefix}Tag {$villa->post_title} (#{$villa->ID}, {$villa->post_status}) as Retreats" );
	if ( $apply ) {
		wp_add_object_terms( $villa->ID, $tag_slug, 'villa_tag' );
	}
}

// 2. Page. Text is Natalie's, word for word, in the template's section order.
$content = array(
	'hero'        => array(
		'headline'      => 'Private retreat villas in Barbados',
		'subline'       => 'Room for the whole group to practise, quiet spaces for individual time, and someone on the island looking after everything else.',
		'button_label'  => 'Plan your retreat',
		'button_anchor' => 'plan-your-retreat',
	),
	'intro'       => array(
		'paragraphs' => array(
			'Running a retreat is a business. You put down the deposit, you set the price per place, and you answer for everything that happens while your guests are away.',
			'We handle everything on the ground in Barbados. We help you choose a villa that suits your group and your numbers, plan the week with you, and look after your guests from arrival to departure, so you can put your energy into leading.',
		),
	),
	'features'    => array(
		array(
			'heading'    => 'The whole villa is yours',
			'paragraphs' => array( 'Your group has the house, garden and pool to itself, with no other guests sharing the space. Every villa we recommend has an open area where everyone can practise together and bedrooms with room to rest between sessions. Some have a separate cottage for a teacher who needs space of their own.' ),
		),
		array(
			'heading'    => 'We look after the island. You look after the group.',
			'paragraphs' => array( 'Guests land on different flights, eat in different ways and want different things from their afternoon off. We arrange airport pickups, a chef who plans menus around every diet in the group, and outings across the island. If anything goes wrong during the week, you call us, not a booking line overseas.' ),
		),
		array(
			'heading'    => 'See it before you book it',
			'paragraphs' => array( 'Most retreats sell months before anyone travels, so you need to be sure of the space. We will walk you round in person or on a live video call, and measure the practice area for you.' ),
		),
	),
	'villas'      => array(
		'heading'  => 'Villas we recommend for retreats',
		'line'     => 'Every villa here allows retreats and has been checked for group space, quiet and privacy. Tell us your group size and we will send a quote.',
		'taxonomy' => 'villa_tag',
		'term'     => $tag_slug,
		'order'    => 'price-desc',
	),
	'experiences' => array(
		'heading' => 'Add to your programme',
		'tiles'   => array(
			array(
				'title' => 'Teachers and practitioners',
				'text'  => 'Experienced local practitioners to add to your programme.',
			),
			array(
				'title' => 'Private chefs',
				'text'  => 'Menus planned around your group and every diet in it.',
			),
			array(
				'title' => 'Transfers',
				'text'  => 'Airport pickups for every guest, whatever their flight.',
			),
			array(
				'title' => 'Island experiences',
				'text'  => 'Time away from the villa, arranged for your group.',
			),
		),
		'line'    => 'Nothing is a fixed package. Tell us what your retreat needs and we will arrange it.',
	),
	'quote'       => array(
		'headline' => '"We are already booking next year."',
		'quote'    => 'Group of 9 ladies on a Pilates / Fitness retreat. We rented the entire villa, cottage as well. It was perfect. From start to finish. Hands down one of the best outdoor spaces I have ever seen.',
		'name'     => 'April S, Pilates and fitness retreat',
	),
	'team'        => array(
		'heading'    => 'Who you’ll work with',
		'paragraphs' => array(
			'Natalie Heilling founded Barbados Escapes after more than ten years living and working on the island. Before that, she spent twenty years in executive search, working out what people genuinely need. She is a certified life coach through Mindvalley and a Level 3 energy practitioner, certified through Love Healing, so she understands what a group needs from a retreat.',
			'Natalie and her team help you plan every detail to make sure your retreat is a success. They help you choose the right villa, walk you round it, and are on call throughout your week.',
		),
	),
	'faq'         => array(
		'heading' => 'Good to know',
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
		'anchor'    => 'plan-your-retreat',
		'heading'   => 'Plan your retreat',
		'line'      => 'Tell us about your group and we will come back with the villas that fit.',
		'form_slug' => 'retreat-enquiry',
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
} else {
	WP_CLI::log( "Keep content of page #{$page->ID} /{$page_slug}/ (pass \"content\" to rebuild)" );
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

WP_CLI::success( $apply ? 'Retreats page set up. Review the draft, add photos, then publish.' : 'Dry run finished. Run again with "apply" to write.' );
