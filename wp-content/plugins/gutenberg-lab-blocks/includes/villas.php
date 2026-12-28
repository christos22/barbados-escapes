<?php
/**
 * Villa content model and hero-search helpers.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the Villas content type used by the homepage hero search.
 *
 * Single villa URLs live under `/villas/{slug}/`, while `/villas/` is the
 * server-rendered collection and search-results page.
 */
function gutenberg_lab_blocks_register_villas_post_type() {
	register_post_type(
		'villa',
		array(
			'labels'       => array(
				'name'                  => __( 'Villas', 'gutenberg-lab-blocks' ),
				'singular_name'         => __( 'Villa', 'gutenberg-lab-blocks' ),
				'add_new'               => __( 'Add Villa', 'gutenberg-lab-blocks' ),
				'add_new_item'          => __( 'Add New Villa', 'gutenberg-lab-blocks' ),
				'edit_item'             => __( 'Edit Villa', 'gutenberg-lab-blocks' ),
				'new_item'              => __( 'New Villa', 'gutenberg-lab-blocks' ),
				'view_item'             => __( 'View Villa', 'gutenberg-lab-blocks' ),
				'view_items'            => __( 'View Villas', 'gutenberg-lab-blocks' ),
				'search_items'          => __( 'Search Villas', 'gutenberg-lab-blocks' ),
				'not_found'             => __( 'No villas found.', 'gutenberg-lab-blocks' ),
				'not_found_in_trash'    => __( 'No villas found in Trash.', 'gutenberg-lab-blocks' ),
				'all_items'             => __( 'Villas', 'gutenberg-lab-blocks' ),
				'archives'              => __( 'Villa Archives', 'gutenberg-lab-blocks' ),
				'attributes'            => __( 'Villa Attributes', 'gutenberg-lab-blocks' ),
				'insert_into_item'      => __( 'Insert into villa', 'gutenberg-lab-blocks' ),
				'uploaded_to_this_item' => __( 'Uploaded to this villa', 'gutenberg-lab-blocks' ),
				'featured_image'        => __( 'Villa Image', 'gutenberg-lab-blocks' ),
				'set_featured_image'    => __( 'Set villa image', 'gutenberg-lab-blocks' ),
				'remove_featured_image' => __( 'Remove villa image', 'gutenberg-lab-blocks' ),
				'use_featured_image'    => __( 'Use as villa image', 'gutenberg-lab-blocks' ),
				'menu_name'             => __( 'Villas', 'gutenberg-lab-blocks' ),
				'filter_items_list'     => __( 'Filter villas list', 'gutenberg-lab-blocks' ),
				'items_list_navigation' => __( 'Villas list navigation', 'gutenberg-lab-blocks' ),
				'items_list'            => __( 'Villas list', 'gutenberg-lab-blocks' ),
			),
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => 'villas',
			'rewrite'      => array(
				'slug'       => 'villas',
				'with_front' => false,
			),
			'menu_icon'    => 'dashicons-admin-home',
			'supports'     => array(
				'title',
				'editor',
				'excerpt',
				'thumbnail',
				'page-attributes',
				'custom-fields',
			),
			'taxonomies'   => array(
				'villa_amenity',
				'villa_collection',
				'villa_location',
			),
		)
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_villas_post_type' );

/**
 * Returns the shared icon registry used by amenity terms and icon-capable blocks.
 *
 * To add a new asset-backed icon, add one entry here with its label and asset
 * path. The term selector, block selectors, editor previews, and front-end
 * renderers all derive their options from this registry.
 *
 * @return array<string, array<string, string>>
 */
function gutenberg_lab_blocks_get_villa_amenity_icon_registry() {
	$asset_dir       = dirname( __DIR__ ) . '/assets/icons/villa-amenities/';
	$theme_asset_dir = trailingslashit( get_stylesheet_directory() ) . 'assets/icons/';

	return array(
		'aircon'             => array(
			'label' => __( 'Air Conditioning', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'aircon.svg',
		),
		'bathtub'            => array(
			'label' => __( 'Bathtub', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'bathtub.svg',
		),
		'bathtub-alt'        => array(
			'label' => __( 'Bathtub Alt', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'bathtub-alt.svg',
		),
		'bathtub-thick'      => array(
			'label' => __( 'Bathtub Thick', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'bathtub-thick.svg',
		),
		'bbq'                => array(
			'label' => __( 'BBQ', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'bbq.svg',
		),
		'beach-club-access'  => array(
			'label' => __( 'Beach Club Access', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'beach-club-access.svg',
		),
		'bed'                => array(
			'label'    => __( 'Bed', 'gutenberg-lab-blocks' ),
			'paths'    => '<path d="M4 11.5V7.8c0-.9.7-1.6 1.6-1.6h4.1c1 0 1.8.8 1.8 1.8v3.5"></path><path d="M11.5 11.5V9.2h5.3c1.8 0 3.2 1.4 3.2 3.2v4.1"></path><path d="M4 16.5h16"></path><path d="M4 18.5v-7"></path><path d="M20 18.5v-2"></path>',
			'view_box' => '3 5.2 18 14.3',
		),
		'bedrooms'           => array(
			'label' => __( 'Bedrooms', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'bedrooms.svg',
		),
		'bedrooms-line'      => array(
			'label'    => __( 'Bedrooms Line', 'gutenberg-lab-blocks' ),
			'paths'    => '<path d="M4 18.5V9.2c0-1.4 1.1-2.5 2.5-2.5h11c1.4 0 2.5 1.1 2.5 2.5v9.3"></path><path d="M4 14.5h16"></path><path d="M6.2 14.5v-3.1c0-.8.6-1.4 1.4-1.4h3c.8 0 1.4.6 1.4 1.4v3.1"></path><path d="M12 14.5v-3.1c0-.8.6-1.4 1.4-1.4h3c.8 0 1.4.6 1.4 1.4v3.1"></path><path d="M4 18.5h16"></path><path d="M6 18.5V20M18 18.5V20"></path>',
			'view_box' => '2.8 5.5 18.4 15.5',
		),
		'breakfast-bar'      => array(
			'label' => __( 'Breakfast Bar', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'breakfast-bar.svg',
		),
		'cafe-table'         => array(
			'label' => __( 'Cafe Table', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'cafe-table.svg',
		),
		'car'                => array(
			'label' => __( 'Car', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'car.svg',
		),
		'ceiling-fan'        => array(
			'label' => __( 'Ceiling Fan', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'ceiling-fan.svg',
		),
		'closet'             => array(
			'label' => __( 'Closet', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'closet.svg',
		),
		// Reuse the footer artwork. Explicit strokes keep its weight and allow native text colours.
		'contact-email'      => array(
			'label' => __( 'Contact - Email', 'gutenberg-lab-blocks' ),
			'paths' => '<path d="M4 6.5h16a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.75"/><path d="m4 8 8 5 8-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"/>',
		),
		'contact-location'   => array(
			'label' => __( 'Contact - Location', 'gutenberg-lab-blocks' ),
			'paths' => '<path d="M12 21s6-4.35 6-10a6 6 0 1 0-12 0c0 5.65 6 10 6 10Z" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.75"/><circle cx="12" cy="11" r="2" fill="none" stroke="currentColor" stroke-width="1.75"/>',
		),
		'contact-phone'      => array(
			'label' => __( 'Contact - Phone', 'gutenberg-lab-blocks' ),
			'paths' => '<path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1-.24 11.72 11.72 0 0 0 3.68.59 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.47a1 1 0 0 1 1 1 11.72 11.72 0 0 0 .59 3.68 1 1 0 0 1-.24 1Z" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75"/>',
		),
		'cooking-pot'        => array(
			'label' => __( 'Cooking Pot', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'cooking-pot.svg',
		),
		'covered-terrace'    => array(
			'label' => __( 'Covered Terrace', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'covered-terrace.svg',
		),
		'curated'            => array(
			'label' => __( 'Curated', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'Curated.svg',
		),
		'default'            => array(
			'label' => __( 'Default', 'gutenberg-lab-blocks' ),
			'paths' => '<circle cx="12" cy="12" r="6.5"></circle><path d="M12 5.5v13M5.5 12h13"></path>',
		),
		'desk'               => array(
			'label' => __( 'Desk', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'desk.svg',
		),
		'dishwasher'         => array(
			'label' => __( 'Dishwasher', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'dishwasher.svg',
		),
		'dollar'             => array(
			'label' => __( 'Dollar', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'dollar.svg',
		),
		'dollar-line'        => array(
			'label'    => __( 'Dollar Line', 'gutenberg-lab-blocks' ),
			'paths'    => '<path d="M16.5 7.2c-.9-1.1-2.3-1.7-4-1.7-2.2 0-3.7 1.1-3.7 2.9 0 1.7 1.4 2.6 3.9 3.2 2.4.6 3.8 1.5 3.8 3.4 0 2-1.7 3.4-4.2 3.4-1.9 0-3.5-.8-4.6-2.1"></path><path d="M12.5 3.5v17"></path>',
			'view_box' => '7.175 2.975 9.85 18.05',
		),
		'dvd'                => array(
			'label' => __( 'DVD', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'dvd.svg',
		),
		'ev-charging'        => array(
			'label' => __( 'EV Charging', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'ev-charging.svg',
		),
		'experience'         => array(
			'label' => __( 'Experience', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'Experience.svg',
		),
		'finance-and'        => array(
			'label' => __( 'Finance & Administration', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'Finance and.svg',
		),
		'fitness-studio'     => array(
			'label' => __( 'Fitness Studio', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'fitness-studio.svg',
		),
		'golf'               => array(
			'label' => __( 'Golf', 'gutenberg-lab-blocks' ),
			'paths' => '<path d="M10 21V4"></path><path d="M10 4l8 2.3-8 2.4"></path><ellipse cx="10" cy="21" rx="6.5" ry="1.7"></ellipse><circle cx="17.5" cy="18.8" r="1"></circle>',
		),
		'gym'                => array(
			'label' => __( 'Gym', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'gym.svg',
		),
		'hair-dryer'         => array(
			'label' => __( 'Hair Dryer', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'hair-dryer.svg',
		),
		'handpicked'         => array(
			'label' => __( 'Handpicked', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'handpicked.svg',
		),
		'hillside-retreat'   => array(
			'label' => __( 'Hillside Retreat', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'hillside-retreat.svg',
		),
		'ice-maker'          => array(
			'label' => __( 'Ice Maker', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'ice-maker.svg',
		),
		'infinity-pool'      => array(
			'label' => __( 'Infinity Pool', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'infinity-pool.svg',
		),
		'in-room-safe'       => array(
			'label' => __( 'In-room Safe', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'in-room-safe.svg',
		),
		'ipod'               => array(
			'label' => __( 'iPod', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'ipod.svg',
		),
		'local'              => array(
			'label' => __( 'Local', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'Local.svg',
		),
		'lounge-chair'       => array(
			'label' => __( 'Lounge Chair', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'lounge-chair.svg',
		),
		'martin'             => array(
			'label' => __( 'Martini', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'martin.svg',
		),
		'media-room'         => array(
			'label' => __( 'Media Room', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'media-room.svg',
		),
		'ocean'              => array(
			'label' => __( 'Ocean', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'ocean.svg',
		),
		'ocean-front'        => array(
			'label' => __( 'Ocean Front', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'ocean-front.svg',
		),
		'ocean-view'         => array(
			'label' => __( 'Ocean View', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'ocean-view.svg',
		),
		'outdoor-shower'     => array(
			'label' => __( 'Outdoor Shower', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'outdoor-shower.svg',
		),
		'people'             => array(
			'label'    => __( 'People', 'gutenberg-lab-blocks' ),
			'paths'    => '<circle cx="12" cy="7.5" r="3"></circle><path d="M7.2 18.8c.7-3 2.3-4.5 4.8-4.5s4.1 1.5 4.8 4.5"></path><circle cx="5.8" cy="10" r="2.1"></circle><path d="M2.8 18.2c.3-2 1.3-3.2 3-3.7"></path><circle cx="18.2" cy="10" r="2.1"></circle><path d="M21.2 18.2c-.3-2-1.3-3.2-3-3.7"></path>',
			'view_box' => '2.275 3.975 19.45 15.35',
		),
		'pergola'            => array(
			'label' => __( 'Pergola', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'pergola.svg',
		),
		'personal-new'       => array(
			'label' => __( 'Personal New', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'personal-new.svg',
		),
		'pool'               => array(
			'label' => __( 'Pool', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'pool.svg',
		),
		'pool-alternative'   => array(
			'label' => __( 'Pool Alternative', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'pool-alternative.svg',
		),
		'pool-bar'           => array(
			'label' => __( 'Pool Bar', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'pool-bar.svg',
		),
		'poolside-washroom'  => array(
			'label' => __( 'Poolside Washroom', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'poolside-washroom.svg',
		),
		'private-entry-gates' => array(
			'label' => __( 'Private Entry Gates', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'private-entry-gates.svg',
		),
		'saltwater-pool'     => array(
			'label' => __( 'Saltwater Pool', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'saltwater-pool.svg',
		),
		'sauna'              => array(
			'label' => __( 'Sauna', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'sauna.svg',
		),
		'security-cameras'   => array(
			'label' => __( 'Security Cameras', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'security-cameras.svg',
		),
		'security-system'    => array(
			'label' => __( 'Security System', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'security-system.svg',
		),
		'shower'             => array(
			'label' => __( 'Shower', 'gutenberg-lab-blocks' ),
			'paths' => '<path d="M8 5.5c1.1-1.5 2.5-2.2 4.1-2.2 2.7 0 4.9 2.2 4.9 4.9v1.1"></path><path d="M12 9.5h8"></path><path d="M13.2 12.8l-1 1.7"></path><path d="M16 12.8l-1 1.7"></path><path d="M18.8 12.8l-1 1.7"></path><path d="M12 18.2l-1 1.7"></path><path d="M14.8 18.2l-1 1.7"></path><path d="M17.6 18.2l-1 1.7"></path>',
		),
		'speakers'           => array(
			'label' => __( 'Speakers', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'speakers.svg',
		),
		'sun-deck'           => array(
			'label' => __( 'Sun Deck', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'sun-deck.svg',
		),
		'telephone'          => array(
			'label' => __( 'Telephone', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'telephone.svg',
		),
		'temple'             => array(
			'label' => __( 'Temple', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'temple.svg',
		),
		'tennis'             => array(
			'label' => __( 'Tennis', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'tennis.svg',
		),
		'tropical'           => array(
			'label' => __( 'Tropical', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'tropical.svg',
		),
		'trusted'            => array(
			'label' => __( 'Trusted', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'Trusted.svg',
		),
		'tv'                 => array(
			'label' => __( 'TV', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'tv.svg',
		),
		'view'               => array(
			'label' => __( 'View', 'gutenberg-lab-blocks' ),
			'paths' => '<path d="M3.5 13c2.2-4.1 5-6.2 8.5-6.2s6.3 2.1 8.5 6.2"></path><path d="M5.8 14.5c1.7 1.8 3.8 2.7 6.2 2.7s4.5-.9 6.2-2.7"></path><path d="M8.5 12.8c.9.7 2.1 1.1 3.5 1.1s2.6-.4 3.5-1.1"></path>',
		),
		'villa-partners-2'   => array(
			'label' => __( 'Villa Partners', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'Villa Partners 2.svg',
		),
		'wellness'           => array(
			'label' => __( 'Wellness', 'gutenberg-lab-blocks' ),
			'paths' => '<path d="M12 19.5c-3.8-2-5.7-4.6-5.7-7.8 0-2.3 1.5-4.1 3.5-4.1 1.1 0 1.9.4 2.2 1.1.3-.7 1.1-1.1 2.2-1.1 2 0 3.5 1.8 3.5 4.1 0 3.2-1.9 5.8-5.7 7.8Z"></path><path d="M4.5 11.2c-1.3.8-2 2-2 3.6 0 2.1 1.8 3.8 4.1 3.8"></path><path d="M19.5 11.2c1.3.8 2 2 2 3.6 0 2.1-1.8 3.8-4.1 3.8"></path>',
		),
		'whatsapp'           => array(
			'label' => __( 'WhatsApp', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'whatsapp.svg',
		),
		'wifi'               => array(
			'label' => __( 'WiFi', 'gutenberg-lab-blocks' ),
			'asset' => $theme_asset_dir . 'wifi.svg',
		),
		'yoga'               => array(
			'label' => __( 'Yoga', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'yoga.svg',
		),
		'yoga-pavilion'      => array(
			'label' => __( 'Yoga Pavilion', 'gutenberg-lab-blocks' ),
			'asset' => $asset_dir . 'yoga-pavilion.svg',
		),
	);
}

/**
 * Returns the fixed icon choices for villa amenity terms.
 *
 * The selected icon belongs to the term, not the block instance. That keeps the
 * same amenity visually consistent everywhere it is reused.
 *
 * @return array<string, string>
 */
function gutenberg_lab_blocks_get_villa_amenity_icon_choices() {
	$choices = array();

	foreach ( gutenberg_lab_blocks_get_villa_amenity_icon_registry() as $icon_key => $icon_definition ) {
		$choices[ $icon_key ] = $icon_definition['label'] ?? ucwords( str_replace( '-', ' ', $icon_key ) );
	}

	// Keep translated editor labels alphabetized even when localization changes.
	uasort(
		$choices,
		static function ( $first_label, $second_label ) {
			return strnatcasecmp( (string) $first_label, (string) $second_label );
		}
	);

	return $choices;
}

/**
 * Sanitizes amenity icon keys against the fixed icon map.
 *
 * @param string $icon_key Raw icon key.
 * @return string
 */
function gutenberg_lab_blocks_sanitize_villa_amenity_icon_key( $icon_key ) {
	$icon_key = sanitize_key( $icon_key );
	$choices  = gutenberg_lab_blocks_get_villa_amenity_icon_choices();

	return isset( $choices[ $icon_key ] ) ? $icon_key : 'default';
}

/**
 * Sanitizes icon size controls before rendering them as CSS.
 *
 * A saved value of 0 means "use the block's responsive default". Positive
 * values are rem units clamped to the range exposed in the editor controls.
 *
 * @param mixed $icon_size Raw block attribute value.
 * @param float $min       Smallest allowed custom size.
 * @param float $max       Largest allowed custom size.
 * @return float
 */
function gutenberg_lab_blocks_sanitize_icon_size( $icon_size, $min = 1.0, $max = 12.0 ) {
	if ( ! is_numeric( $icon_size ) ) {
		return 0.0;
	}

	$icon_size = (float) $icon_size;

	if ( $icon_size <= 0 ) {
		return 0.0;
	}

	return min( (float) $max, max( (float) $min, $icon_size ) );
}

/**
 * Builds a CSS custom-property style for a block icon size.
 *
 * @param string $css_variable_name CSS custom property name, including `--`.
 * @param mixed  $icon_size         Raw block attribute value.
 * @param float  $min               Smallest allowed custom size.
 * @param float  $max               Largest allowed custom size.
 * @return string
 */
function gutenberg_lab_blocks_get_icon_size_css_var_style( $css_variable_name, $icon_size, $min = 1.0, $max = 12.0 ) {
	if ( ! is_string( $css_variable_name ) || ! preg_match( '/^--[a-z0-9_-]+$/i', $css_variable_name ) ) {
		return '';
	}

	$icon_size = gutenberg_lab_blocks_sanitize_icon_size( $icon_size, $min, $max );

	if ( $icon_size <= 0 ) {
		return '';
	}

	$formatted_size = rtrim( rtrim( number_format( $icon_size, 2, '.', '' ), '0' ), '.' );

	return sprintf( '%1$s:%2$srem;', $css_variable_name, $formatted_size );
}

/**
 * Sanitizes decimal coordinate input for schema metadata.
 *
 * We store coordinates as strings so WordPress does not trim meaningful
 * decimal precision before the SEO renderer validates them.
 *
 * @param string $coordinate Raw latitude or longitude.
 * @return string
 */
function gutenberg_lab_blocks_sanitize_villa_schema_coordinate( $coordinate ) {
	$coordinate = sanitize_text_field( (string) $coordinate );
	$coordinate = trim( $coordinate );

	if ( '' === $coordinate ) {
		return '';
	}

	return preg_match( '/^-?\d+(?:\.\d+)?$/', $coordinate ) ? $coordinate : '';
}

/**
 * Sanitizes the positive whole numbers used by villa search.
 *
 * Zero represents "not supplied", which lets the query ignore incomplete
 * records instead of deriving business data from presentation copy.
 *
 * @param mixed $value Raw numeric value.
 * @return int
 */
function gutenberg_lab_blocks_sanitize_villa_search_integer( $value ) {
	if ( ! is_scalar( $value ) || is_bool( $value ) ) {
		return 0;
	}

	$value = trim( (string) $value );

	// Reject signs, decimals, scientific notation and mixed strings instead of
	// silently turning malformed input such as `-5` or `12abc` into a filter.
	if ( '' === $value || ! preg_match( '/^\d+$/D', $value ) ) {
		return 0;
	}

	$normalized = ltrim( $value, '0' );

	if ( '' === $normalized ) {
		return 0;
	}

	$integer = filter_var(
		$normalized,
		FILTER_VALIDATE_INT,
		array( 'options' => array( 'min_range' => 1 ) )
	);

	return false === $integer ? 0 : (int) $integer;
}

/**
 * Returns the supported guest age policies for villa search.
 *
 * A single policy avoids contradictory checkbox combinations in the editor.
 * Existing villas with no saved value remain unrestricted through the
 * `all_ages` default.
 *
 * @return array<string, string>
 */
function gutenberg_lab_blocks_get_villa_guest_age_policy_choices() {
	return array(
		'all_ages'       => __( 'All ages', 'gutenberg-lab-blocks' ),
		'ages_12_plus'   => __( 'Ages 12+ only', 'gutenberg-lab-blocks' ),
		'adults_18_plus' => __( 'Adults 18+ only', 'gutenberg-lab-blocks' ),
	);
}

/**
 * Normalizes a guest age policy from the editor or workbook importer.
 *
 * @param mixed $value Raw policy key or client-facing label.
 * @return string
 */
function gutenberg_lab_blocks_sanitize_villa_guest_age_policy( $value ) {
	if ( ! is_scalar( $value ) || is_bool( $value ) ) {
		return 'all_ages';
	}

	$normalized = strtolower( trim( sanitize_text_field( (string) $value ) ) );
	$normalized = preg_replace( '/[^a-z0-9]+/', '_', $normalized );
	$normalized = trim( (string) $normalized, '_' );

	$aliases = array(
		''                 => 'all_ages',
		'all_ages'         => 'all_ages',
		'ages_12_only'     => 'ages_12_plus',
		'ages_12_plus'     => 'ages_12_plus',
		'adults_18_only'   => 'adults_18_plus',
		'adults_18_plus'   => 'adults_18_plus',
	);

	return $aliases[ $normalized ] ?? 'all_ages';
}

/**
 * Registers the reusable Amenity taxonomy for villa posts.
 */
function gutenberg_lab_blocks_register_villa_amenity_taxonomy() {
	register_taxonomy(
		'villa_amenity',
		array( 'villa' ),
		array(
			'labels'            => array(
				'name'                       => __( 'Villa Amenities', 'gutenberg-lab-blocks' ),
				'singular_name'              => __( 'Villa Amenity', 'gutenberg-lab-blocks' ),
				'search_items'               => __( 'Search Villa Amenities', 'gutenberg-lab-blocks' ),
				'popular_items'              => __( 'Popular Villa Amenities', 'gutenberg-lab-blocks' ),
				'all_items'                  => __( 'All Villa Amenities', 'gutenberg-lab-blocks' ),
				'edit_item'                  => __( 'Edit Villa Amenity', 'gutenberg-lab-blocks' ),
				'update_item'                => __( 'Update Villa Amenity', 'gutenberg-lab-blocks' ),
				'add_new_item'               => __( 'Add New Villa Amenity', 'gutenberg-lab-blocks' ),
				'new_item_name'              => __( 'New Villa Amenity Name', 'gutenberg-lab-blocks' ),
				'separate_items_with_commas' => __( 'Separate amenities with commas', 'gutenberg-lab-blocks' ),
				'add_or_remove_items'        => __( 'Add or remove amenities', 'gutenberg-lab-blocks' ),
				'choose_from_most_used'      => __( 'Choose from the most used amenities', 'gutenberg-lab-blocks' ),
				'not_found'                  => __( 'No amenities found.', 'gutenberg-lab-blocks' ),
				'menu_name'                  => __( 'Amenities', 'gutenberg-lab-blocks' ),
			),
			// Amenities are reusable CMS metadata, not standalone landing pages.
			// Keep them editable in admin/REST, but do not create public archives.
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
add_action( 'init', 'gutenberg_lab_blocks_register_villa_amenity_taxonomy' );

/**
 * Registers the icon key stored on each amenity term.
 */
function gutenberg_lab_blocks_register_villa_amenity_meta() {
	register_term_meta(
		'villa_amenity',
		'villa_amenity_icon',
		array(
			'type'              => 'string',
			'single'            => true,
			'default'           => 'default',
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_amenity_icon_key',
			'show_in_rest'      => true,
		)
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_villa_amenity_meta' );

/**
 * Renders the amenity icon picker field on the add-term screen.
 */
function gutenberg_lab_blocks_render_villa_amenity_add_icon_field() {
	?>
	<div class="form-field term-villa-amenity-icon-wrap">
		<label for="gutenberg-lab-villa-amenity-icon">
			<?php esc_html_e( 'Amenity icon', 'gutenberg-lab-blocks' ); ?>
		</label>
		<select id="gutenberg-lab-villa-amenity-icon" name="gutenberg_lab_villa_amenity_icon">
			<?php foreach ( gutenberg_lab_blocks_get_villa_amenity_icon_choices() as $icon_key => $icon_label ) : ?>
				<option value="<?php echo esc_attr( $icon_key ); ?>">
					<?php echo esc_html( $icon_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p>
			<?php esc_html_e( 'The term name is the label visitors see; this icon is reused anywhere the amenity appears.', 'gutenberg-lab-blocks' ); ?>
		</p>
	</div>
	<?php
}
add_action( 'villa_amenity_add_form_fields', 'gutenberg_lab_blocks_render_villa_amenity_add_icon_field' );

/**
 * Renders the amenity icon picker field on the edit-term screen.
 *
 * @param WP_Term $term Current amenity term.
 */
function gutenberg_lab_blocks_render_villa_amenity_edit_icon_field( $term ) {
	$selected_icon = gutenberg_lab_blocks_sanitize_villa_amenity_icon_key(
		(string) get_term_meta( $term->term_id, 'villa_amenity_icon', true )
	);
	?>
	<tr class="form-field term-villa-amenity-icon-wrap">
		<th scope="row">
			<label for="gutenberg-lab-villa-amenity-icon">
				<?php esc_html_e( 'Amenity icon', 'gutenberg-lab-blocks' ); ?>
			</label>
		</th>
		<td>
			<select id="gutenberg-lab-villa-amenity-icon" name="gutenberg_lab_villa_amenity_icon">
				<?php foreach ( gutenberg_lab_blocks_get_villa_amenity_icon_choices() as $icon_key => $icon_label ) : ?>
					<option
						value="<?php echo esc_attr( $icon_key ); ?>"
						<?php selected( $selected_icon, $icon_key ); ?>
					>
						<?php echo esc_html( $icon_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<p class="description">
				<?php esc_html_e( 'The term name is the label visitors see; this icon is reused anywhere the amenity appears.', 'gutenberg-lab-blocks' ); ?>
			</p>
		</td>
	</tr>
	<?php
}
add_action( 'villa_amenity_edit_form_fields', 'gutenberg_lab_blocks_render_villa_amenity_edit_icon_field' );

/**
 * Saves the selected icon on amenity term create/update.
 *
 * @param int $term_id Current amenity term ID.
 */
function gutenberg_lab_blocks_save_villa_amenity_icon_field( $term_id ) {
	if ( ! isset( $_POST['gutenberg_lab_villa_amenity_icon'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	$icon_key = gutenberg_lab_blocks_sanitize_villa_amenity_icon_key(
		wp_unslash( $_POST['gutenberg_lab_villa_amenity_icon'] )
	);

	update_term_meta( $term_id, 'villa_amenity_icon', $icon_key );
}
add_action( 'created_villa_amenity', 'gutenberg_lab_blocks_save_villa_amenity_icon_field' );
add_action( 'edited_villa_amenity', 'gutenberg_lab_blocks_save_villa_amenity_icon_field' );

/**
 * Exposes the amenity icon registry to block editor scripts.
 *
 * Spec Item blocks use the same semantic icon keys as amenity terms. Passing
 * the registry through PHP keeps the block selector and taxonomy selector in
 * one source of truth.
 */
function gutenberg_lab_blocks_enqueue_villa_amenity_icon_editor_settings() {
	$choices = array();
	$icons   = array();

	foreach ( gutenberg_lab_blocks_get_villa_amenity_icon_choices() as $icon_key => $icon_label ) {
		$choices[] = array(
			'value' => $icon_key,
			'label' => $icon_label,
		);

		$icons[ $icon_key ] = gutenberg_lab_blocks_get_villa_amenity_icon_svg( $icon_key );
	}

	wp_add_inline_script(
		'wp-blocks',
		sprintf(
			'window.gutenbergLabBlocksVillaAmenityIcons = %s;',
			wp_json_encode(
				array(
					'choices' => $choices,
					'icons'   => $icons,
				)
			)
		),
		'after'
	);
}
add_action( 'enqueue_block_editor_assets', 'gutenberg_lab_blocks_enqueue_villa_amenity_icon_editor_settings' );

/**
 * Returns the registered villa meta schema.
 *
 * Keeping the CTA override in explicit post meta makes the card-grid query
 * deterministic while defaulting cleanly back to the villa permalink.
 *
 * @return array<string, array<string, mixed>>
 */
function gutenberg_lab_blocks_get_villa_meta_schema() {
	return array(
		'villa_search_bedrooms' => array(
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_search_integer',
		),
		'villa_search_sleeps' => array(
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_search_integer',
		),
		'villa_search_starting_price_usd' => array(
			'type'              => 'integer',
			'default'           => 0,
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_search_integer',
		),
		'villa_search_guest_age_policy' => array(
			'type'              => 'string',
			'default'           => 'all_ages',
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_guest_age_policy',
		),
		'villa_card_short_name' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_card_landing_price' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_card_eyebrow'    => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_card_descriptor' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_card_facts'      => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_card_price'      => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_plain_hyphens' => array(
			'type'              => 'boolean',
			'default'           => false,
			'sanitize_callback' => 'rest_sanitize_boolean',
		),
		'villa_card_cta_label' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_card_cta_url'   => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		),
		'villa_schema_latitude' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_schema_coordinate',
		),
		'villa_schema_longitude' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_schema_coordinate',
		),
		'villa_schema_street_address' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_schema_postal_code' => array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		),
		'villa_bedroom_selector_enabled' => array(
			'type'              => 'boolean',
			'default'           => false,
			'sanitize_callback' => 'rest_sanitize_boolean',
		),
		'villa_bedroom_selector_choices' => array(
			'type'              => 'array',
			'default'           => array(),
			'sanitize_callback' => 'gutenberg_lab_blocks_sanitize_villa_bedroom_choice_rows',
			'show_in_rest'      => array(
				'schema' => array(
					'type'     => 'array',
					'maxItems' => 30,
					'items'    => array(
						'type'                 => 'object',
						'additionalProperties' => false,
						'properties'           => array(
							'label' => array(
								'type'      => 'string',
								'maxLength' => 120,
							),
							// Stable link between an option and its rate rows.
							'key'   => array(
								'type'      => 'string',
								'maxLength' => 80,
							),
						),
					),
				),
			),
		),
	);
}

/**
 * Registers the Villa meta fields used by the dynamic card grid.
 */
function gutenberg_lab_blocks_register_villa_meta() {
	foreach ( gutenberg_lab_blocks_get_villa_meta_schema() as $meta_key => $meta_args ) {
		$show_in_rest = true;

		if ( array_key_exists( 'show_in_rest', $meta_args ) ) {
			$show_in_rest = $meta_args['show_in_rest'];
			unset( $meta_args['show_in_rest'] );
		}

		register_post_meta(
			'villa',
			$meta_key,
			array_merge(
				$meta_args,
				array(
					'show_in_rest' => $show_in_rest,
					'single'       => true,
				)
			)
		);
	}
}
add_action( 'init', 'gutenberg_lab_blocks_register_villa_meta' );

/**
 * Keep an opted-in villa's short hyphens after WordPress typography runs.
 * HTML text tokens exclude attributes, comments, scripts and styles.
 */
function gutenberg_lab_blocks_villa_plain_hyphens( $content ) {
	if ( ! is_singular( 'villa' ) || ! get_post_meta( get_queried_object_id(), 'villa_plain_hyphens', true ) ) {
		return $content;
	}

	// Block templates run wptexturize again after the_content. Protect text
	// hyphens with an entity without touching URLs or raw script/style content.
	$marker = 'VVMHYPHEN' . str_replace( '-', '', wp_generate_uuid4() );
	$processor = new WP_HTML_Tag_Processor( $content );
	while ( $processor->next_token() ) {
		if ( '#text' !== $processor->get_token_type() ) {
			continue;
		}
		$text = $processor->get_modifiable_text();
		$plain = str_replace( array( "\u{2013}", "\u{2014}", '-' ), $marker, $text );
		if ( $plain !== $text ) {
			$processor->set_modifiable_text( $plain );
		}
	}
	return str_replace( $marker, '&#45;', $processor->get_updated_html() );
}
add_filter( 'the_content', 'gutenberg_lab_blocks_villa_plain_hyphens', 99 );

/**
 * The editable Site Map uses a native Query Loop, restricted to public villas.
 */
function gutenberg_lab_blocks_public_villa_sitemap_query( $query, $block ) {
	if ( 'gutenberg-lab/public-villa-sitemap' !== ( $block->context['query']['namespace'] ?? '' ) ) {
		return $query;
	}
	$query['post_type'] = 'villa';
	$query['post_status'] = 'publish';
	$query['has_password'] = false;
	$query['posts_per_page'] = -1;
	$query['orderby'] = 'title';
	$query['order'] = 'ASC';
	$query['offset'] = 0;
	return $query;
}
add_filter( 'query_loop_block_query_vars', 'gutenberg_lab_blocks_public_villa_sitemap_query', 10, 2 );

/** Refresh the public sitemap when Nginx Helper handles a publication change. */
function gutenberg_lab_blocks_villa_sitemap_purge_urls( $urls ) {
	$urls[] = wp_parse_url( home_url( '/site-map/' ), PHP_URL_PATH );
	return array_values( array_unique( $urls ) );
}
add_filter( 'rt_nginx_helper_purge_urls', 'gutenberg_lab_blocks_villa_sitemap_purge_urls' );

/**
 * Adds focused villa meta boxes instead of relying on generic custom fields.
 */
function gutenberg_lab_blocks_add_villa_meta_boxes() {
	add_meta_box(
		'gutenberg-lab-villa-card-content',
		__( 'Card Content', 'gutenberg-lab-blocks' ),
		'gutenberg_lab_blocks_render_villa_card_content_meta_box',
		'villa',
		'normal',
		'default'
	);

	add_meta_box(
		'gutenberg-lab-villa-schema',
		__( 'Holiday Rental Schema', 'gutenberg-lab-blocks' ),
		'gutenberg_lab_blocks_render_villa_schema_meta_box',
		'villa',
		'side',
		'default'
	);
}
add_action( 'add_meta_boxes_villa', 'gutenberg_lab_blocks_add_villa_meta_boxes' );

/**
 * Renders the reusable card text fields.
 *
 * These fields keep post-driven card grids editable without hardcoding copy in
 * the block instance that happens to display the villa.
 *
 * @param WP_Post $post Current villa post object.
 */
function gutenberg_lab_blocks_render_villa_card_content_meta_box( $post ) {
	$search_bedrooms = get_post_meta( $post->ID, 'villa_search_bedrooms', true );
	$search_sleeps   = get_post_meta( $post->ID, 'villa_search_sleeps', true );
	$search_price    = get_post_meta( $post->ID, 'villa_search_starting_price_usd', true );
	$guest_age_policy = gutenberg_lab_blocks_sanitize_villa_guest_age_policy(
		get_post_meta( $post->ID, 'villa_search_guest_age_policy', true )
	);
	$short_name      = get_post_meta( $post->ID, 'villa_card_short_name', true );
	$landing_price   = get_post_meta( $post->ID, 'villa_card_landing_price', true );
	$eyebrow         = get_post_meta( $post->ID, 'villa_card_eyebrow', true );
	$descriptor      = get_post_meta( $post->ID, 'villa_card_descriptor', true );
	$facts           = get_post_meta( $post->ID, 'villa_card_facts', true );
	$price           = get_post_meta( $post->ID, 'villa_card_price', true );
	$cta_label       = get_post_meta( $post->ID, 'villa_card_cta_label', true );
	$cta_url         = get_post_meta( $post->ID, 'villa_card_cta_url', true );

	wp_nonce_field( 'gutenberg_lab_blocks_save_villa_fields', 'gutenberg_lab_blocks_villa_fields_nonce' );
	?>
	<h3><?php esc_html_e( 'Search details', 'gutenberg-lab-blocks' ); ?></h3>
	<p class="description">
		<?php esc_html_e( 'Structured numbers used for fast search filtering. Keep display wording in the card fields below.', 'gutenberg-lab-blocks' ); ?>
	</p>
	<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:16px;">
		<p>
			<label for="gutenberg-lab-villa-search-bedrooms">
				<?php esc_html_e( 'Bedrooms', 'gutenberg-lab-blocks' ); ?>
			</label>
			<input
				type="number"
				id="gutenberg-lab-villa-search-bedrooms"
				name="gutenberg_lab_villa_search_bedrooms"
				class="widefat"
				min="1"
				step="1"
				inputmode="numeric"
				value="<?php echo esc_attr( $search_bedrooms ); ?>"
			/>
		</p>
		<p>
			<label for="gutenberg-lab-villa-search-sleeps">
				<?php esc_html_e( 'Guest capacity', 'gutenberg-lab-blocks' ); ?>
			</label>
			<input
				type="number"
				id="gutenberg-lab-villa-search-sleeps"
				name="gutenberg_lab_villa_search_sleeps"
				class="widefat"
				min="1"
				step="1"
				inputmode="numeric"
				value="<?php echo esc_attr( $search_sleeps ); ?>"
			/>
		</p>
		<p>
			<label for="gutenberg-lab-villa-search-price">
				<?php esc_html_e( 'Starting nightly price (USD)', 'gutenberg-lab-blocks' ); ?>
			</label>
			<input
				type="number"
				id="gutenberg-lab-villa-search-price"
				name="gutenberg_lab_villa_search_starting_price_usd"
				class="widefat"
				min="1"
				step="1"
				inputmode="numeric"
				value="<?php echo esc_attr( $search_price ); ?>"
			/>
		</p>
		<p>
			<label for="gutenberg-lab-villa-search-guest-age-policy">
				<?php esc_html_e( 'Guest age policy', 'gutenberg-lab-blocks' ); ?>
			</label>
			<select
				id="gutenberg-lab-villa-search-guest-age-policy"
				name="gutenberg_lab_villa_search_guest_age_policy"
				class="widefat"
			>
				<?php foreach ( gutenberg_lab_blocks_get_villa_guest_age_policy_choices() as $policy_key => $policy_label ) : ?>
					<option value="<?php echo esc_attr( $policy_key ); ?>" <?php selected( $guest_age_policy, $policy_key ); ?>>
						<?php echo esc_html( $policy_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<span class="description">
				<?php esc_html_e( 'All ages is the default. Restrictions are applied only when the search includes children.', 'gutenberg-lab-blocks' ); ?>
			</span>
		</p>
	</div>
	<hr />
	<h3><?php esc_html_e( 'Card presentation', 'gutenberg-lab-blocks' ); ?></h3>
	<p>
		<label for="gutenberg-lab-villa-card-short-name">
			<?php esc_html_e( 'Short name', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-card-short-name"
		name="gutenberg_lab_villa_card_short_name"
		class="widefat"
		value="<?php echo esc_attr( $short_name ); ?>"
		placeholder="<?php echo esc_attr( get_the_title( $post ) ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Shorter title for villa cards on landing pages, such as "Kaiso and Kai". Leave blank to use the villa title.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-card-landing-price">
			<?php esc_html_e( 'Landing page price', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-card-landing-price"
		name="gutenberg_lab_villa_card_landing_price"
		class="widefat"
		value="<?php echo esc_attr( $landing_price ); ?>"
		placeholder="<?php echo esc_attr__( 'From $1,900', 'gutenberg-lab-blocks' ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Price for villa cards on landing pages, when it differs from the card price (for example the whole property rather than the main house). Also used to order landing grids by price. Leave blank to use the card price.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-card-eyebrow">
			<?php esc_html_e( 'Card eyebrow', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-card-eyebrow"
		name="gutenberg_lab_villa_card_eyebrow"
		class="widefat"
		value="<?php echo esc_attr( $eyebrow ); ?>"
		placeholder="<?php echo esc_attr( gutenberg_lab_blocks_get_villa_card_default_eyebrow() ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Small label above the villa title on collection-style cards. Leave blank to use the default.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-card-descriptor">
			<?php esc_html_e( 'Card descriptor', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-card-descriptor"
		name="gutenberg_lab_villa_card_descriptor"
		class="widefat"
		value="<?php echo esc_attr( $descriptor ); ?>"
		placeholder="<?php echo esc_attr__( 'Luxury Oceanfront Estate - West Coast, St James', 'gutenberg-lab-blocks' ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Short location or positioning line. Leave blank to use the villa excerpt.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-card-facts">
			<?php esc_html_e( 'Card facts', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-card-facts"
		name="gutenberg_lab_villa_card_facts"
		class="widefat"
		value="<?php echo esc_attr( $facts ); ?>"
		placeholder="<?php echo esc_attr__( '7 Bedrooms - Sleeps 12', 'gutenberg-lab-blocks' ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Compact facts line used by collection-style villa cards. Keep pricing in the separate price field below.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-card-price">
			<?php esc_html_e( 'Card price', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-card-price"
		name="gutenberg_lab_villa_card_price"
		class="widefat"
		value="<?php echo esc_attr( $price ); ?>"
		placeholder="<?php echo esc_attr__( 'From $1,300/night', 'gutenberg-lab-blocks' ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Price line shown beneath card facts on collection-style villa cards.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-card-cta-label">
			<?php esc_html_e( 'CTA Label', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-card-cta-label"
		name="gutenberg_lab_villa_card_cta_label"
		class="widefat"
		value="<?php echo esc_attr( $cta_label ); ?>"
		placeholder="<?php echo esc_attr__( 'View Villa', 'gutenberg-lab-blocks' ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Leave blank to use the default card label.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-card-cta-url">
			<?php esc_html_e( 'CTA URL', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="url"
		id="gutenberg-lab-villa-card-cta-url"
		name="gutenberg_lab_villa_card_cta_url"
		class="widefat"
		value="<?php echo esc_attr( $cta_url ); ?>"
		placeholder="<?php echo esc_attr__( 'Leave blank to use the villa permalink.', 'gutenberg-lab-blocks' ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Use this to override the default permalink on villa cards.', 'gutenberg-lab-blocks' ); ?>
	</p>
	<?php
}

/**
 * Renders the Google Holiday rental schema fields.
 *
 * Google requires real coordinates for VacationRental rich-result eligibility.
 * These fields keep that precise property data in the CMS instead of PHP.
 *
 * @param WP_Post $post Current villa post object.
 */
function gutenberg_lab_blocks_render_villa_schema_meta_box( $post ) {
	$latitude       = get_post_meta( $post->ID, 'villa_schema_latitude', true );
	$longitude      = get_post_meta( $post->ID, 'villa_schema_longitude', true );
	$street_address = get_post_meta( $post->ID, 'villa_schema_street_address', true );
	$postal_code    = get_post_meta( $post->ID, 'villa_schema_postal_code', true );

	wp_nonce_field( 'gutenberg_lab_blocks_save_villa_fields', 'gutenberg_lab_blocks_villa_fields_nonce' );
	?>
	<p>
		<label for="gutenberg-lab-villa-schema-latitude">
			<?php esc_html_e( 'Latitude', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-schema-latitude"
		name="gutenberg_lab_villa_schema_latitude"
		class="widefat"
		value="<?php echo esc_attr( $latitude ); ?>"
		placeholder="<?php echo esc_attr__( '13.19345', 'gutenberg-lab-blocks' ); ?>"
	/>

	<p>
		<label for="gutenberg-lab-villa-schema-longitude">
			<?php esc_html_e( 'Longitude', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-schema-longitude"
		name="gutenberg_lab_villa_schema_longitude"
		class="widefat"
		value="<?php echo esc_attr( $longitude ); ?>"
		placeholder="<?php echo esc_attr__( '-59.63721', 'gutenberg-lab-blocks' ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Use real coordinates with at least five decimal places. Leave blank if the exact villa location should not be public.', 'gutenberg-lab-blocks' ); ?>
	</p>

	<p>
		<label for="gutenberg-lab-villa-schema-street-address">
			<?php esc_html_e( 'Street address', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-schema-street-address"
		name="gutenberg_lab_villa_schema_street_address"
		class="widefat"
		value="<?php echo esc_attr( $street_address ); ?>"
	/>

	<p>
		<label for="gutenberg-lab-villa-schema-postal-code">
			<?php esc_html_e( 'Postal code', 'gutenberg-lab-blocks' ); ?>
		</label>
	</p>
	<input
		type="text"
		id="gutenberg-lab-villa-schema-postal-code"
		name="gutenberg_lab_villa_schema_postal_code"
		class="widefat"
		value="<?php echo esc_attr( $postal_code ); ?>"
	/>
	<p class="description">
		<?php esc_html_e( 'Street address and postal code are optional, but improve Google structured data completeness.', 'gutenberg-lab-blocks' ); ?>
	</p>
	<?php
}

/**
 * Saves the focused villa CTA fields.
 *
 * @param int $post_id Current villa ID.
 */
function gutenberg_lab_blocks_save_villa_meta( $post_id ) {
	if ( ! isset( $_POST['gutenberg_lab_blocks_villa_fields_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['gutenberg_lab_blocks_villa_fields_nonce'] ) );

	if ( ! wp_verify_nonce( $nonce, 'gutenberg_lab_blocks_save_villa_fields' ) ) {
		return;
	}

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}

	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$field_map = array(
		'villa_search_bedrooms' => 'gutenberg_lab_villa_search_bedrooms',
		'villa_search_sleeps' => 'gutenberg_lab_villa_search_sleeps',
		'villa_search_starting_price_usd' => 'gutenberg_lab_villa_search_starting_price_usd',
		'villa_search_guest_age_policy' => 'gutenberg_lab_villa_search_guest_age_policy',
		'villa_card_short_name' => 'gutenberg_lab_villa_card_short_name',
		'villa_card_landing_price' => 'gutenberg_lab_villa_card_landing_price',
		'villa_card_eyebrow'    => 'gutenberg_lab_villa_card_eyebrow',
		'villa_card_descriptor' => 'gutenberg_lab_villa_card_descriptor',
		'villa_card_facts'      => 'gutenberg_lab_villa_card_facts',
		'villa_card_price'      => 'gutenberg_lab_villa_card_price',
		'villa_card_cta_label'  => 'gutenberg_lab_villa_card_cta_label',
		'villa_card_cta_url'    => 'gutenberg_lab_villa_card_cta_url',
		'villa_schema_latitude' => 'gutenberg_lab_villa_schema_latitude',
		'villa_schema_longitude' => 'gutenberg_lab_villa_schema_longitude',
		'villa_schema_street_address' => 'gutenberg_lab_villa_schema_street_address',
		'villa_schema_postal_code' => 'gutenberg_lab_villa_schema_postal_code',
	);
	$meta_schema = gutenberg_lab_blocks_get_villa_meta_schema();

	foreach ( $field_map as $meta_key => $input_name ) {
		if ( ! array_key_exists( $input_name, $_POST ) ) {
			continue;
		}

		$value = wp_unslash( $_POST[ $input_name ] );

		if (
			isset( $meta_schema[ $meta_key ]['sanitize_callback'] ) &&
			is_callable( $meta_schema[ $meta_key ]['sanitize_callback'] )
		) {
			$value = call_user_func( $meta_schema[ $meta_key ]['sanitize_callback'], $value );
		}

		if ( '' === $value || ( str_starts_with( $meta_key, 'villa_search_' ) && 0 === $value ) ) {
			delete_post_meta( $post_id, $meta_key );
			continue;
		}

		update_post_meta( $post_id, $meta_key, $value );
	}
}
add_action( 'save_post_villa', 'gutenberg_lab_blocks_save_villa_meta' );

/**
 * Registers the structured location taxonomy for Villas.
 *
 * A taxonomy is the most WordPress-native way to power the first search field
 * because it gives us term management, archive filtering, and REST visibility
 * without custom tables or bespoke option lists.
 */
function gutenberg_lab_blocks_register_villa_location_taxonomy() {
	register_taxonomy(
		'villa_location',
		array( 'villa' ),
		array(
			'labels'            => array(
				'name'              => __( 'Villa Locations', 'gutenberg-lab-blocks' ),
				'singular_name'     => __( 'Villa Location', 'gutenberg-lab-blocks' ),
				'search_items'      => __( 'Search Villa Locations', 'gutenberg-lab-blocks' ),
				'all_items'         => __( 'All Villa Locations', 'gutenberg-lab-blocks' ),
				'parent_item'       => __( 'Parent Villa Location', 'gutenberg-lab-blocks' ),
				'parent_item_colon' => __( 'Parent Villa Location:', 'gutenberg-lab-blocks' ),
				'edit_item'         => __( 'Edit Villa Location', 'gutenberg-lab-blocks' ),
				'update_item'       => __( 'Update Villa Location', 'gutenberg-lab-blocks' ),
				'add_new_item'      => __( 'Add New Villa Location', 'gutenberg-lab-blocks' ),
				'new_item_name'     => __( 'New Villa Location Name', 'gutenberg-lab-blocks' ),
				'menu_name'         => __( 'Locations', 'gutenberg-lab-blocks' ),
			),
			// Locations power filtering/search today. They can become public SEO
			// landing pages later, once we have real location archive templates.
			'public'            => false,
			'hierarchical'      => true,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'query_var'         => false,
			'rewrite'           => false,
		)
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_villa_location_taxonomy' );

/**
 * Registers editorial villa collections used by search.
 *
 * Collections are managed in WordPress and can be reused across homepage and
 * results-page searches without exposing thin public taxonomy archives.
 */
function gutenberg_lab_blocks_register_villa_collection_taxonomy() {
	register_taxonomy(
		'villa_collection',
		array( 'villa' ),
		array(
			'labels'            => array(
				'name'          => __( 'Villa Collections', 'gutenberg-lab-blocks' ),
				'singular_name' => __( 'Villa Collection', 'gutenberg-lab-blocks' ),
				'search_items'  => __( 'Search Villa Collections', 'gutenberg-lab-blocks' ),
				'all_items'     => __( 'All Villa Collections', 'gutenberg-lab-blocks' ),
				'edit_item'     => __( 'Edit Villa Collection', 'gutenberg-lab-blocks' ),
				'update_item'   => __( 'Update Villa Collection', 'gutenberg-lab-blocks' ),
				'add_new_item'  => __( 'Add New Villa Collection', 'gutenberg-lab-blocks' ),
				'new_item_name' => __( 'New Villa Collection Name', 'gutenberg-lab-blocks' ),
				'menu_name'     => __( 'Collections', 'gutenberg-lab-blocks' ),
			),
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
add_action( 'init', 'gutenberg_lab_blocks_register_villa_collection_taxonomy' );

/**
 * Registers the opt-in flag used by the predefined Area and Collection lists.
 *
 * Existing broad editorial terms can remain attached to villas without
 * automatically appearing as public search choices.
 */
function gutenberg_lab_blocks_register_villa_search_term_meta() {
	foreach ( array( 'villa_location', 'villa_collection' ) as $taxonomy ) {
		register_term_meta(
			$taxonomy,
			'villa_search_enabled',
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'sanitize_callback' => 'rest_sanitize_boolean',
				'show_in_rest'      => true,
			)
		);
	}
}
add_action( 'init', 'gutenberg_lab_blocks_register_villa_search_term_meta' );

/**
 * Adds the search-list checkbox when creating an Area or Collection term.
 */
function gutenberg_lab_blocks_render_villa_search_term_add_field() {
	?>
	<div class="form-field term-villa-search-enabled-wrap">
		<input type="hidden" name="gutenberg_lab_villa_search_visibility_present" value="1">
		<label>
			<input type="checkbox" name="gutenberg_lab_villa_search_enabled" value="1">
			<?php esc_html_e( 'Show in the public villa search', 'gutenberg-lab-blocks' ); ?>
		</label>
		<p>
			<?php esc_html_e( 'Use this only for the concise, client-approved search list.', 'gutenberg-lab-blocks' ); ?>
		</p>
	</div>
	<?php
}
add_action( 'villa_location_add_form_fields', 'gutenberg_lab_blocks_render_villa_search_term_add_field' );
add_action( 'villa_collection_add_form_fields', 'gutenberg_lab_blocks_render_villa_search_term_add_field' );

/**
 * Adds the search-list checkbox when editing an Area or Collection term.
 *
 * @param WP_Term $term Current taxonomy term.
 */
function gutenberg_lab_blocks_render_villa_search_term_edit_field( $term ) {
	$is_enabled = (bool) get_term_meta( $term->term_id, 'villa_search_enabled', true );
	?>
	<tr class="form-field term-villa-search-enabled-wrap">
		<th scope="row">
			<?php esc_html_e( 'Villa search', 'gutenberg-lab-blocks' ); ?>
		</th>
		<td>
			<input type="hidden" name="gutenberg_lab_villa_search_visibility_present" value="1">
			<label>
				<input
					type="checkbox"
					name="gutenberg_lab_villa_search_enabled"
					value="1"
					<?php checked( $is_enabled ); ?>
				>
				<?php esc_html_e( 'Show in the public villa search', 'gutenberg-lab-blocks' ); ?>
			</label>
			<p class="description">
				<?php esc_html_e( 'Only enabled terms appear in the Area or Collection field.', 'gutenberg-lab-blocks' ); ?>
			</p>
		</td>
	</tr>
	<?php
}
add_action( 'villa_location_edit_form_fields', 'gutenberg_lab_blocks_render_villa_search_term_edit_field' );
add_action( 'villa_collection_edit_form_fields', 'gutenberg_lab_blocks_render_villa_search_term_edit_field' );

/**
 * Saves the public-search visibility flag from the taxonomy form.
 *
 * @param int $term_id Current taxonomy term ID.
 */
function gutenberg_lab_blocks_save_villa_search_term_field( $term_id ) {
	if ( ! isset( $_POST['gutenberg_lab_villa_search_visibility_present'] ) ) {
		return;
	}

	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}

	update_term_meta(
		$term_id,
		'villa_search_enabled',
		isset( $_POST['gutenberg_lab_villa_search_enabled'] ) ? 1 : 0
	);
}
add_action( 'created_villa_location', 'gutenberg_lab_blocks_save_villa_search_term_field' );
add_action( 'edited_villa_location', 'gutenberg_lab_blocks_save_villa_search_term_field' );
add_action( 'created_villa_collection', 'gutenberg_lab_blocks_save_villa_search_term_field' );
add_action( 'edited_villa_collection', 'gutenberg_lab_blocks_save_villa_search_term_field' );

/**
 * Returns the normalized public request path.
 *
 * @return string|null
 */
function gutenberg_lab_blocks_get_current_request_path() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path        = wp_parse_url( $request_uri, PHP_URL_PATH );

	if ( ! is_string( $path ) ) {
		return null;
	}

	return trim( strtolower( $path ), '/' );
}

/**
 * Checks whether the current request is for a removed public villa taxonomy URL.
 *
 * Villa amenities and locations remain useful CMS metadata, but their public
 * archive URLs were retired because they were thin SEO surfaces.
 *
 * @return bool
 */
function gutenberg_lab_blocks_is_legacy_public_villa_taxonomy_request() {
	if ( is_admin() || wp_doing_ajax() ) {
		return false;
	}

	$path = gutenberg_lab_blocks_get_current_request_path();
	if ( null === $path ) {
		return false;
	}

	$segments = explode( '/', $path );
	$base     = $segments[0] ?? '';

	return in_array( $base, array( 'villa-amenity', 'villa-location' ), true );
}

/**
 * Checks whether the current request is for the removed legacy lander URL.
 *
 * @return bool
 */
function gutenberg_lab_blocks_is_legacy_lander_request() {
	if ( is_admin() || wp_doing_ajax() ) {
		return false;
	}

	return 'lander' === gutenberg_lab_blocks_get_current_request_path();
}

/**
 * Checks whether the current request is for a retired public URL.
 *
 * @return bool
 */
function gutenberg_lab_blocks_is_retired_public_url_request() {
	return gutenberg_lab_blocks_is_legacy_public_villa_taxonomy_request()
		|| gutenberg_lab_blocks_is_legacy_lander_request();
}

/**
 * Adds explicit noindex/nofollow metadata to retired public URL responses.
 *
 * @param array<string, mixed> $robots Existing robots directives.
 * @return array<string, mixed>
 */
function gutenberg_lab_blocks_retired_public_url_robots( $robots ) {
	if ( ! gutenberg_lab_blocks_is_retired_public_url_request() ) {
		return $robots;
	}

	unset( $robots['index'], $robots['follow'] );

	$robots['noindex']  = true;
	$robots['nofollow'] = true;

	return $robots;
}
add_filter( 'wp_robots', 'gutenberg_lab_blocks_retired_public_url_robots', 20 );

/**
 * Serves retired public URLs as 410 Gone before canonical redirects run.
 */
function gutenberg_lab_blocks_serve_retired_public_url_gone() {
	if ( ! gutenberg_lab_blocks_is_retired_public_url_request() ) {
		return;
	}

	global $wp_query;

	if ( $wp_query instanceof WP_Query ) {
		$wp_query->set_404();
	}

	status_header( 410 );
	nocache_headers();

	$template = get_404_template();

	if ( $template ) {
		include $template;
		exit;
	}

	wp_die(
		esc_html__( 'This page is no longer available.', 'gutenberg-lab-blocks' ),
		esc_html__( 'Gone', 'gutenberg-lab-blocks' ),
		array( 'response' => 410 )
	);
}
add_action( 'template_redirect', 'gutenberg_lab_blocks_serve_retired_public_url_gone', 0 );

/**
 * Sanitizes a villa-search date without accepting partial or impossible dates.
 *
 * @param mixed $value Raw request value.
 * @return string
 */
function gutenberg_lab_blocks_sanitize_villa_search_date( $value ) {
	$value = sanitize_text_field( (string) $value );
	$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value, wp_timezone() );

	return $date && $date->format( 'Y-m-d' ) === $value ? $value : '';
}

/**
 * Returns the normalized villa-search request.
 *
 * This is the shared contract for the form, archive query and enquiry links.
 * Unknown query parameters never reach the villa query.
 *
 * @return array<string, int|string>
 */
function gutenberg_lab_blocks_get_villa_search_request() {
	$request = array(
		'arrival'           => '',
		'departure'         => '',
		'villa_location'    => '',
		'villa_collection'  => '',
		'min_bedrooms'      => 0,
		'guests'            => 0,
		'adults'            => 0,
		'children_under_12' => 0,
		'children_12_17'    => 0,
		'min_price'         => 0,
		'max_price'         => 0,
	);

	foreach ( array( 'arrival', 'departure' ) as $date_key ) {
		if ( isset( $_GET[ $date_key ] ) && is_scalar( $_GET[ $date_key ] ) ) {
			$request[ $date_key ] = gutenberg_lab_blocks_sanitize_villa_search_date(
				wp_unslash( $_GET[ $date_key ] )
			);
		}
	}

	foreach ( array( 'villa_location', 'villa_collection' ) as $taxonomy_key ) {
		if ( isset( $_GET[ $taxonomy_key ] ) && is_scalar( $_GET[ $taxonomy_key ] ) ) {
			$request[ $taxonomy_key ] = sanitize_title( wp_unslash( $_GET[ $taxonomy_key ] ) );
		}
	}

	foreach ( array( 'min_bedrooms', 'guests', 'adults', 'children_under_12', 'children_12_17', 'min_price', 'max_price' ) as $number_key ) {
		if ( isset( $_GET[ $number_key ] ) && is_scalar( $_GET[ $number_key ] ) ) {
			$request[ $number_key ] = gutenberg_lab_blocks_sanitize_villa_search_integer(
				wp_unslash( $_GET[ $number_key ] )
			);
		}
	}

	// The villa capacity query only needs one total, but retaining the party
	// breakdown lets the enquiry journey carry useful, unambiguous detail.
	$party_keys               = array( 'adults', 'children_under_12', 'children_12_17' );
	$has_party_breakdown      = false;
	$children_in_party        = $request['children_under_12'] + $request['children_12_17'];

	foreach ( $party_keys as $party_key ) {
		if ( isset( $_GET[ $party_key ] ) && is_scalar( $_GET[ $party_key ] ) ) {
			$has_party_breakdown = true;
			break;
		}
	}

	if ( $has_party_breakdown ) {
		// A party containing children must include at least one responsible adult.
		if ( $children_in_party > 0 && 0 === $request['adults'] ) {
			$request['adults'] = 1;
		}

		$request['guests'] = $request['adults'] + $children_in_party;
	} elseif ( $request['guests'] > 0 ) {
		// Preserve old bookmarks and links that only contain the original total.
		$request['adults'] = $request['guests'];
	}

	$bedroom_options = range( 3, 8 );
	if ( ! in_array( $request['min_bedrooms'], $bedroom_options, true ) ) {
		$request['min_bedrooms'] = 0;
	}

	// Availability is meaningful only for a complete, chronological stay.
	// Clear malformed or partial pairs so the visible summary cannot imply that
	// an availability filter was applied when it was not.
	$date_range_is_invalid = '' === $request['arrival'] ||
		'' === $request['departure'] ||
		$request['arrival'] < wp_date( 'Y-m-d' ) ||
		$request['departure'] <= $request['arrival'];

	if ( ! $date_range_is_invalid ) {
		$arrival_date   = new DateTimeImmutable( $request['arrival'], wp_timezone() );
		$departure_date = new DateTimeImmutable( $request['departure'], wp_timezone() );
		$date_range_is_invalid = (int) $arrival_date->diff( $departure_date )->format( '%a' ) > 1095;
	}

	if ( $date_range_is_invalid ) {
		$request['arrival']   = '';
		$request['departure'] = '';
	}

	// A hand-edited URL may reverse the price inputs. Normalize it to the same
	// usable range the enhanced form requires rather than showing an impossible
	// summary and returning an accidental empty set.
	if (
		$request['min_price'] &&
		$request['max_price'] &&
		$request['min_price'] > $request['max_price']
	) {
		$minimum              = $request['max_price'];
		$request['max_price'] = $request['min_price'];
		$request['min_price'] = $minimum;
	}

	return $request;
}

/**
 * Returns filter terms without repeating taxonomy queries in one request.
 *
 * @param string $taxonomy Supported villa filter taxonomy.
 * @return WP_Term[]
 */
function gutenberg_lab_blocks_get_villa_filter_terms( $taxonomy ) {
	static $terms_by_taxonomy = array();

	if ( ! in_array( $taxonomy, array( 'villa_location', 'villa_collection' ), true ) ) {
		return array();
	}

	if ( isset( $terms_by_taxonomy[ $taxonomy ] ) ) {
		return $terms_by_taxonomy[ $taxonomy ];
	}

	$terms = get_terms(
		array(
			'taxonomy'   => $taxonomy,
			// Enabled but unused terms would lead visitors to a guaranteed empty
			// result set, so keep those options out of the public form.
			'hide_empty' => true,
			'meta_key'   => 'villa_search_enabled',
			'meta_value' => '1',
			// Alphabetical is only the fallback. On the frontend, Intuitive Custom
			// Post Order replaces this with its drag-and-drop term_order for every
			// taxonomy enabled in Settings > Intuitive CPO (Areas and Collections),
			// so editors set the public order in the admin list, not in code.
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);

	$terms_by_taxonomy[ $taxonomy ] = is_wp_error( $terms ) ? array() : $terms;

	return $terms_by_taxonomy[ $taxonomy ];
}

/**
 * Returns the Villa Location terms used by search.
 *
 * @return WP_Term[]
 */
function gutenberg_lab_blocks_get_villa_location_terms() {
	return gutenberg_lab_blocks_get_villa_filter_terms( 'villa_location' );
}

/**
 * Returns the Villa Collection terms used by search.
 *
 * @return WP_Term[]
 */
function gutenberg_lab_blocks_get_villa_collection_terms() {
	return gutenberg_lab_blocks_get_villa_filter_terms( 'villa_collection' );
}

/**
 * Returns a concise public label for Area search options.
 *
 * Location taxonomy names and slugs remain untouched; only the dropdown copy
 * omits the repetitive word "Villas". A leading "with" is also removed when it
 * would be left behind.
 *
 * @param string $term_name Stored taxonomy term name.
 * @return string
 */
function gutenberg_lab_blocks_format_villa_search_term_label( $term_name ) {
	$term_name = trim( (string) $term_name );
	$label     = preg_replace( '/\bVillas\b/ui', '', $term_name );

	if ( null === $label ) {
		return $term_name;
	}

	$label = preg_replace( '/^\s*with\s+/ui', '', $label );
	$label = preg_replace( '/\s+/u', ' ', trim( (string) $label ) );

	return is_string( $label ) && '' !== $label ? $label : $term_name;
}

/**
 * Returns the client-facing label for a Villa Collection search option.
 *
 * Collection term names are the client-approved public labels (for example
 * "Beachfront" or "Beach Club Access"), so editors control the wording in
 * Villas > Collections. The stored slug stays stable for shared search links.
 * This function remains the single place to adjust labels if ever needed.
 *
 * @param string $term_name Stored taxonomy term name.
 * @return string
 */
function gutenberg_lab_blocks_format_villa_search_collection_label( $term_name ) {
	return trim( (string) $term_name );
}

/**
 * Formats an active search range for the visible date field.
 *
 * @param string $arrival   Normalized arrival date.
 * @param string $departure Normalized departure date.
 * @return string
 */
function gutenberg_lab_blocks_format_villa_search_date_range( $arrival, $departure ) {
	if ( '' === $arrival && '' === $departure ) {
		return '';
	}

	$formatted_dates = array();

	foreach ( array( $arrival, $departure ) as $date_value ) {
		if ( '' === $date_value ) {
			continue;
		}

		$date = DateTimeImmutable::createFromFormat( '!Y-m-d', $date_value, wp_timezone() );
		if ( $date ) {
			$formatted_dates[] = wp_date( 'j M Y', $date->getTimestamp() );
		}
	}

	return implode( ' – ', $formatted_dates );
}

/**
 * Returns the default eyebrow label used by collection-style villa cards.
 *
 * @return string
 */
function gutenberg_lab_blocks_get_villa_card_default_eyebrow() {
	return __( 'Curated Villa', 'gutenberg-lab-blocks' );
}

/**
 * Returns the default CTA label used by villa cards.
 *
 * @return string
 */
function gutenberg_lab_blocks_get_villa_card_default_cta_label() {
	return __( 'View Villa', 'gutenberg-lab-blocks' );
}

/**
 * Splits legacy one-line card facts into facts and price.
 *
 * Older villa cards stored strings like `5 Bedrooms - Sleeps 10 - From
 * $2,000/night` in one field. New collection cards render facts and price as
 * separate lines, so this keeps existing content looking right while new
 * imports write the fields separately.
 *
 * @param string $facts Existing card facts text.
 * @param string $price Existing card price text.
 * @return array{facts:string,price:string}
 */
function gutenberg_lab_blocks_normalize_villa_card_facts_price( $facts, $price ) {
	$facts = sanitize_text_field( (string) $facts );
	$price = sanitize_text_field( (string) $price );

	if ( '' !== $price || '' === $facts ) {
		return array(
			'facts' => $facts,
			'price' => $price,
		);
	}

	if ( preg_match( '/^(.*?)(?:\s+[–—-]\s+)(from\s+.+)$/i', $facts, $matches ) ) {
		$maybe_facts = trim( $matches[1] );
		$maybe_price = trim( $matches[2] );

		if ( '' !== $maybe_facts && '' !== $maybe_price ) {
			return array(
				'facts' => $maybe_facts,
				'price' => ucfirst( $maybe_price ),
			);
		}
	}

	return array(
		'facts' => $facts,
		'price' => '',
	);
}

/**
 * Maps the standard villa facts line to compact icon-and-label items.
 *
 * Card facts remain one editor-managed string, so the renderer only enhances
 * the three known fact types. If the string contains anything unexpected, an
 * empty result tells the card to preserve the original text instead of hiding
 * content it does not understand.
 *
 * @param string $facts    Normalized villa card facts.
 * @param int    $bedrooms Structured bedroom count used when legacy facts omit it.
 * @param int    $sleeps   Structured occupancy used when legacy facts omit it.
 * @return array<int, array{icon:string,label:string}>
 */
function gutenberg_lab_blocks_get_villa_card_fact_icon_items( $facts, $bedrooms = 0, $sleeps = 0 ) {
	$facts    = sanitize_text_field( (string) $facts );
	$bedrooms = absint( $bedrooms );
	$sleeps   = absint( $sleeps );

	if ( '' === $facts && 0 === $bedrooms && 0 === $sleeps ) {
		return array();
	}

	$matched = preg_match_all(
		'/\b(?:\d+(?:\.\d+)?\s+Bedrooms?|\d+(?:\.\d+)?\s+Bathrooms?|(?:Sleeps?|Guests?|Occupancy)\s*(?:up\s+to\s+)?\d+)\b/ui',
		$facts,
		$fact_matches
	);

	if ( false === $matched ) {
		return array();
	}

	$remaining_facts = preg_replace(
		'/\b(?:\d+(?:\.\d+)?\s+Bedrooms?|\d+(?:\.\d+)?\s+Bathrooms?|(?:Sleeps?|Guests?|Occupancy)\s*(?:up\s+to\s+)?\d+)\b/ui',
		'',
		$facts
	);

	if ( ! is_string( $remaining_facts ) || preg_match( '/[^\s,|\/–—-]/u', $remaining_facts ) ) {
		return array();
	}

	$items = array();

	foreach ( $fact_matches[0] as $fact_label ) {
		if ( preg_match( '/\bBedrooms?\b/ui', $fact_label ) ) {
			$items['bedrooms'] = $fact_label;
		} elseif ( preg_match( '/\bBathrooms?\b/ui', $fact_label ) ) {
			$items['bathtub-thick'] = $fact_label;
		} elseif ( preg_match( '/\b(?:Sleeps?|Guests?|Occupancy)\b/ui', $fact_label ) ) {
			$items['people'] = $fact_label;
		}
	}

	if ( ! isset( $items['bedrooms'] ) && $bedrooms > 0 ) {
		$items['bedrooms'] = sprintf(
			/* translators: %s: number of bedrooms. */
			_n( '%s Bedroom', '%s Bedrooms', $bedrooms, 'gutenberg-lab-blocks' ),
			number_format_i18n( $bedrooms )
		);
	}

	if ( ! isset( $items['people'] ) && $sleeps > 0 ) {
		$items['people'] = sprintf(
			/* translators: %s: maximum villa occupancy. */
			__( 'Sleeps %s', 'gutenberg-lab-blocks' ),
			number_format_i18n( $sleeps )
		);
	}

	$icon_items = array();

	// Search cards use the lightweight bedroom outline so it visually matches
	// the other fact icons. The shared filled bedroom asset remains unchanged.
	$icon_map = array(
		'bedrooms'      => 'bedrooms-line',
		'bathtub-thick' => 'bathtub-thick',
		'people'        => 'people',
	);

	foreach ( $icon_map as $fact_key => $icon_key ) {
		if ( isset( $items[ $fact_key ] ) ) {
			$icon_items[] = array(
				'icon'  => $icon_key,
				'label' => $items[ $fact_key ],
			);
		}
	}

	return $icon_items;
}

/**
 * Returns the normalized CTA payload for one villa card.
 *
 * @param int $villa_id Villa post ID.
 * @return array<string, string>
 */
function gutenberg_lab_blocks_get_villa_card_cta( $villa_id ) {
	$cta_label = get_post_meta( $villa_id, 'villa_card_cta_label', true );
	$cta_url   = get_post_meta( $villa_id, 'villa_card_cta_url', true );
	$permalink = get_permalink( $villa_id );

	if ( '' === $cta_label ) {
		$cta_label = gutenberg_lab_blocks_get_villa_card_default_cta_label();
	}

	if ( '' === $cta_url && is_string( $permalink ) ) {
		$cta_url = $permalink;
	}

	return array(
		'label' => $cta_label,
		'url'   => is_string( $cta_url ) ? $cta_url : '',
	);
}

/**
 * Returns the normalized amenities assigned to one villa.
 *
 * @param int $villa_id Villa post ID.
 * @return array<int, array<string, string>>
 */
function gutenberg_lab_blocks_get_villa_amenities( $villa_id ) {
	$terms = wp_get_object_terms(
		$villa_id,
		'villa_amenity',
		array(
			// Keep name as the WordPress fallback; Intuitive Custom Post Order
			// filters configured villa_amenity terms into the saved admin order.
			'orderby' => 'name',
			'order'   => 'ASC',
		)
	);

	if ( is_wp_error( $terms ) || empty( $terms ) ) {
		return array();
	}

	$amenities = array();

	foreach ( $terms as $term ) {
		if ( ! $term instanceof WP_Term ) {
			continue;
		}

		$amenities[] = array(
			'id'       => (string) $term->term_id,
			'name'     => $term->name,
			'slug'     => $term->slug,
			'icon_key' => gutenberg_lab_blocks_sanitize_villa_amenity_icon_key(
				(string) get_term_meta( $term->term_id, 'villa_amenity_icon', true )
			),
		);
	}

	return $amenities;
}

/**
 * Returns custom SVG asset paths for villa amenity icons.
 *
 * These files live in the block plugin because the amenity taxonomy and icon
 * selector are plugin-owned, not theme-owned.
 *
 * @return array<string, string>
 */
function gutenberg_lab_blocks_get_villa_amenity_icon_asset_paths() {
	$asset_paths = array();

	foreach ( gutenberg_lab_blocks_get_villa_amenity_icon_registry() as $icon_key => $icon_definition ) {
		if ( ! empty( $icon_definition['asset'] ) && is_string( $icon_definition['asset'] ) ) {
			$asset_paths[ $icon_key ] = $icon_definition['asset'];
		}
	}

	return $asset_paths;
}

/**
 * Returns a trusted SVG asset for a villa amenity icon key.
 *
 * The source files are committed assets. We normalize them here so they behave
 * like the path-based icons: no white artboard, inherited text color, and no
 * accidental strokes from the shared icon CSS.
 *
 * @param string $icon_key Amenity icon key.
 * @return string
 */
function gutenberg_lab_blocks_get_villa_amenity_icon_asset_svg( $icon_key ) {
	$asset_paths = gutenberg_lab_blocks_get_villa_amenity_icon_asset_paths();

	if ( ! isset( $asset_paths[ $icon_key ] ) || ! is_readable( $asset_paths[ $icon_key ] ) ) {
		return '';
	}

	$svg = file_get_contents( $asset_paths[ $icon_key ] );

	if ( ! is_string( $svg ) || '' === trim( $svg ) ) {
		return '';
	}

	$classes = sprintf(
		'vvm-villa-amenity-icon vvm-villa-amenity-icon--%s',
		esc_attr( $icon_key )
	);

	$replacements = array(
		'/<\?xml.*?\?>/is'              => '',
		'/<rect\b[^>]*\/?>/i'           => '',
		'/\s(?:width|height)="[^"]*"/i' => '',
		'/\sxmlns:xlink="[^"]*"/i'      => '',
		'/<path\b(?![^>]*\bstroke=)/i'  => '<path stroke="none"',
	);

	foreach ( $replacements as $pattern => $replacement ) {
		$updated_svg = preg_replace( $pattern, $replacement, $svg );

		if ( ! is_string( $updated_svg ) ) {
			return '';
		}

		$svg = $updated_svg;
	}

	$svg = preg_replace(
		'/<svg\b/i',
		sprintf(
			'<svg class="%s" aria-hidden="true" focusable="false"',
			$classes
		),
		$svg,
		1
	);

	if ( ! is_string( $svg ) ) {
		return '';
	}

	$svg = str_replace(
		array(
			'fill="#000000"',
			'fill="#000"',
			'fill="black"',
		),
		'fill="currentColor"',
		$svg
	);

	return trim( $svg );
}

/**
 * Returns an SVG for a villa amenity icon key.
 *
 * @param string $icon_key Amenity icon key.
 * @return string
 */
function gutenberg_lab_blocks_get_villa_amenity_icon_svg( $icon_key ) {
	$icon_key = gutenberg_lab_blocks_sanitize_villa_amenity_icon_key( $icon_key );

	$asset_svg = gutenberg_lab_blocks_get_villa_amenity_icon_asset_svg( $icon_key );

	if ( '' !== $asset_svg ) {
		return $asset_svg;
	}

	$icon_registry = gutenberg_lab_blocks_get_villa_amenity_icon_registry();
	$default_paths = $icon_registry['default']['paths'] ?? '';
	$icon_paths    = $icon_registry[ $icon_key ]['paths'] ?? $default_paths;
	$icon_view_box = $icon_registry[ $icon_key ]['view_box'] ?? '0 0 24 24';

	return sprintf(
		'<svg class="vvm-villa-amenity-icon vvm-villa-amenity-icon--%1$s" viewBox="%2$s" aria-hidden="true" focusable="false">%3$s</svg>',
		esc_attr( $icon_key ),
		esc_attr( $icon_view_box ),
		$icon_paths
	);
}

/**
 * Renders a reusable amenity list for villa cards and future villa blocks.
 *
 * @param array $amenities Normalized amenities from `gutenberg_lab_blocks_get_villa_amenities()`.
 * @param array $args      Rendering options.
 * @return string
 */
function gutenberg_lab_blocks_render_villa_amenities( $amenities, $args = array() ) {
	if ( empty( $amenities ) ) {
		return '';
	}

	$args = wp_parse_args(
		$args,
		array(
			'class_name' => 'vvm-villa-amenities',
			'limit'      => 4,
		)
	);

	$limit     = max( 1, (int) $args['limit'] );
	$amenities = array_slice( $amenities, 0, $limit );

	ob_start();
	?>
	<ul class="<?php echo esc_attr( $args['class_name'] ); ?>">
		<?php foreach ( $amenities as $amenity ) : ?>
			<li class="<?php echo esc_attr( $args['class_name'] . '__item' ); ?>">
				<span class="<?php echo esc_attr( $args['class_name'] . '__icon' ); ?>">
					<?php echo gutenberg_lab_blocks_get_villa_amenity_icon_svg( $amenity['icon_key'] ?? 'default' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</span>
				<span class="<?php echo esc_attr( $args['class_name'] . '__label' ); ?>">
					<?php echo esc_html( $amenity['name'] ?? '' ); ?>
				</span>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php

	return trim( (string) ob_get_clean() );
}

/**
 * Returns the structured data used by the villa-driven card grid.
 *
 * @param int $villa_id Villa post ID.
 * @return array<string, mixed>|null
 */
function gutenberg_lab_blocks_get_villa_data( $villa_id ) {
	$villa = get_post( $villa_id );

	if ( ! $villa instanceof WP_Post || 'villa' !== $villa->post_type ) {
		return null;
	}

	$image_id  = (int) get_post_thumbnail_id( $villa_id );
	$image_url = $image_id ? get_the_post_thumbnail_url( $villa_id, 'large' ) : '';
	$image_alt = $image_id ? get_post_meta( $image_id, '_wp_attachment_image_alt', true ) : '';
	$excerpt   = get_the_excerpt( $villa_id );
	$eyebrow   = get_post_meta( $villa_id, 'villa_card_eyebrow', true );
	$descriptor = get_post_meta( $villa_id, 'villa_card_descriptor', true );
	$facts      = get_post_meta( $villa_id, 'villa_card_facts', true );
	$price      = get_post_meta( $villa_id, 'villa_card_price', true );
	$bedrooms   = absint( get_post_meta( $villa_id, 'villa_search_bedrooms', true ) );
	$sleeps     = absint( get_post_meta( $villa_id, 'villa_search_sleeps', true ) );
	$card_meta  = gutenberg_lab_blocks_normalize_villa_card_facts_price( $facts, $price );

	if ( '' === $excerpt ) {
		$excerpt = wp_trim_words( wp_strip_all_tags( $villa->post_content ), 24 );
	}

	if ( '' === $descriptor ) {
		$descriptor = $excerpt;
	}

	if ( '' === $eyebrow ) {
		$eyebrow = gutenberg_lab_blocks_get_villa_card_default_eyebrow();
	}

	if ( '' === $image_alt && $image_id ) {
		$image_alt = get_the_title( $image_id );
	}

	return array(
		'id'        => $villa_id,
		'title'     => get_the_title( $villa_id ),
		'permalink' => get_permalink( $villa_id ),
		'excerpt'   => $excerpt,
		'eyebrow'   => $eyebrow,
		'descriptor' => $descriptor,
		'facts'     => $card_meta['facts'],
		'price'     => $card_meta['price'],
		'bedrooms'  => $bedrooms,
		'sleeps'    => $sleeps,
		'amenities' => gutenberg_lab_blocks_get_villa_amenities( $villa_id ),
		'image_id'  => $image_id,
		'image_url' => $image_url,
		'image_alt' => $image_alt,
		'cta'       => gutenberg_lab_blocks_get_villa_card_cta( $villa_id ),
	);
}

/**
 * Renders one villa card using the shared card-grid markup contract.
 *
 * The card-grid already owns the responsive layout. This helper just maps
 * villa fields onto the same shell so manual and queried cards stay aligned.
 *
 * @param int   $villa_id Villa post ID.
 * @param array $args     Render overrides for the active block variation.
 * @return string
 */
function gutenberg_lab_blocks_render_villa_card( $villa_id, $args = array() ) {
	$villa_data = gutenberg_lab_blocks_get_villa_data( $villa_id );

	if ( ! $villa_data ) {
		return '';
	}

	$args = wp_parse_args(
		$args,
		array(
			'cta_label_override' => '',
			'enquiry_url'        => '',
			'explore_cta_style'  => 'link',
			'fact_style'         => '',
			'heading_level'      => 3,
			'presentation'       => 'standard',
			'show_description'   => true,
			'show_details'       => true,
			'show_fact_icons'    => false,
			'show_price'         => true,
			'use_short_name'     => false,
			'hidden_facts'       => array(),
			'trim_price_cents'   => false,
		)
	);

	// Landing page grids may show the villa's optional short name instead of
	// its full title. Labels for screen readers keep the full title.
	$card_title = $villa_data['title'];

	if ( $args['use_short_name'] ) {
		$short_name = trim( (string) get_post_meta( $villa_id, 'villa_card_short_name', true ) );

		if ( '' !== $short_name ) {
			$card_title = $short_name;
		}

		// Landing grids also take the villa's optional landing price.
		$landing_price = trim( (string) get_post_meta( $villa_id, 'villa_card_landing_price', true ) );

		if ( '' !== $landing_price ) {
			$villa_data['price'] = preg_match( '/^\d/', $landing_price ) ? '$' . $landing_price : $landing_price;
			if ( ! preg_match( '/^from\s/i', $villa_data['price'] ) ) {
				$villa_data['price'] = 'From ' . $villa_data['price'];
			}
		}
	}

	// Landing grids show "$2,650" rather than "$2,650.00". Display only: the
	// stored price is unchanged.
	if ( $args['trim_price_cents'] && '' !== $villa_data['price'] ) {
		$villa_data['price'] = preg_replace( '/(\d)\.00(?!\d)/', '$1', $villa_data['price'] );
	}

	// The cinematic variation uses a fixed CTA label in the mock while still
	// honoring the villa-level CTA destination override.
	if ( '' !== $args['cta_label_override'] ) {
		$villa_data['cta']['label'] = $args['cta_label_override'];
	}

	if ( 'collection' === $args['presentation'] ) {
		$villa_data['cta']['label'] = __( 'Explore villa', 'gutenberg-lab-blocks' );
	}

	$show_description = ! empty( $args['show_description'] );
	$show_details     = ! empty( $args['show_details'] );
	$show_fact_icons  = ! empty( $args['show_fact_icons'] );
	$show_price       = ! empty( $args['show_price'] );
	$fact_style       = function_exists( 'gutenberg_lab_blocks_sanitize_villa_card_style' )
		? gutenberg_lab_blocks_sanitize_villa_card_style(
			'' !== $args['fact_style']
				? $args['fact_style']
				: gutenberg_lab_blocks_get_villa_card_style()
		)
		: 'separate';
	$heading_tag      = 2 === (int) $args['heading_level'] ? 'h2' : 'h3';
	$fact_icon_items  = $show_fact_icons
		? gutenberg_lab_blocks_get_villa_card_fact_icon_items(
			$villa_data['facts'],
			$villa_data['bedrooms'],
			$villa_data['sleeps']
		)
		: array();

	// A block can switch single facts off (icon keys: people, bedrooms-line,
	// bathtub-thick). The price stays, attached to the remaining facts.
	if ( $fact_icon_items && ! empty( $args['hidden_facts'] ) ) {
		$fact_icon_items = array_values(
			array_filter(
				$fact_icon_items,
				static function ( $item ) use ( $args ) {
					return ! in_array( $item['icon'], (array) $args['hidden_facts'], true );
				}
			)
		);
	}

	$icon_price       = $fact_icon_items && $show_price && '' !== $villa_data['price']
		? $villa_data['price']
		: '';
	$icon_price_label = '';
	$icon_price_aria  = $icon_price;
	$icon_price_suffix = __( '/night + tax', 'gutenberg-lab-blocks' );
	$display_fact_icon_items = $fact_icon_items;
	$new_comparison_fact_styles = array(
		'inline_gold_icons_lg',
		'inline_gold_icons_xl',
		'inline_gold_all_lg',
		'inline_gold_all_xl',
		'inline_gold_icons_lg_text',
		'inline_gold_icons_xl_text',
		'inline_green_icons_lg',
		'inline_green_icons_xl',
		'inline_green_icons_xl_gold_rule_sans_price',
	);
	$green_fact_styles = array(
		'inline_green_icons_lg',
		'inline_green_icons_xl',
		'inline_green_icons_xl_gold_rule_sans_price',
	);
	$is_inline_fact_style = in_array(
		$fact_style,
		array_merge( array( 'inline', 'inline_faint', 'inline_faint_facts' ), $new_comparison_fact_styles ),
		true
	);
	$uses_abbreviated_inline_labels = in_array( $fact_style, array( 'inline', 'inline_faint' ), true );
	$uses_green_fact_icons = in_array( $fact_style, $green_fact_styles, true );
	$uses_gold_fact_icons = ! $uses_green_fact_icons
		&& in_array( $fact_style, $new_comparison_fact_styles, true );
	$uses_xlarge_fact_icons = in_array(
		$fact_style,
		array(
			'inline_gold_icons_xl',
			'inline_gold_all_xl',
			'inline_gold_icons_xl_text',
			'inline_green_icons_xl',
			'inline_green_icons_xl_gold_rule_sans_price',
		),
		true
	);
	$is_version_thirteen = 'inline_green_icons_xl_gold_rule_sans_price' === $fact_style;
	$uses_gold_fact_labels = in_array( $fact_style, array( 'inline_gold_all_lg', 'inline_gold_all_xl' ), true );
	$uses_large_fact_labels = in_array(
		$fact_style,
		array( 'inline_gold_icons_lg_text', 'inline_gold_icons_xl_text' ),
		true
	);
	$explore_cta_style = in_array(
		$args['explore_cta_style'],
		array( 'link', 'outline', 'outline-glow' ),
		true
	)
		? $args['explore_cta_style']
		: 'link';
	$uses_glow_only_explore_cta = 'collection' === $args['presentation']
		&& 'outline-glow' === $explore_cta_style;
	$uses_outline_explore_cta = 'collection' === $args['presentation']
		&& in_array( $explore_cta_style, array( 'outline', 'outline-glow' ), true );
	$explore_button_class = 'is-style-vvm-ghost';

	if ( 'collection' === $args['presentation'] ) {
		$explore_button_class = $uses_outline_explore_cta
			? 'is-style-outline'
			: 'is-style-vvm-link-primary';
	}

	if ( $uses_glow_only_explore_cta ) {
		$explore_button_class .= ' vvm-card-grid__explore-cta--glow-only';
	}

	// Keep the compact visual order identical to the DOM reading order.
	if ( $is_inline_fact_style ) {
		$inline_fact_order = array(
			'people'        => 1,
			'bedrooms-line' => 2,
			'bathtub-thick' => 3,
		);

		usort(
			$display_fact_icon_items,
			static function ( $first_item, $second_item ) use ( $inline_fact_order ) {
				$first_order  = $inline_fact_order[ $first_item['icon'] ] ?? 99;
				$second_order = $inline_fact_order[ $second_item['icon'] ] ?? 99;

				return $first_order <=> $second_order;
			}
		);
	}

	// Result cards give pricing its own line, so remove presentation copy that
	// would otherwise repeat the visible "From" label or the nightly context.
	if ( '' !== $icon_price ) {
		$compact_price = preg_replace( '/\/night\s*$/i', '', $icon_price );

		if ( is_string( $compact_price ) ) {
			$icon_price = trim( $compact_price );
		}

		if ( preg_match( '/^From\s+(.+)$/i', $icon_price, $price_matches ) ) {
			$icon_price_label = __( 'From', 'gutenberg-lab-blocks' );
			$icon_price       = trim( $price_matches[1] );
		}

		$icon_price_aria = trim(
			sprintf(
				'%1$s %2$s %3$s',
				$icon_price_label,
				$icon_price,
				$icon_price_suffix
			)
		);
	}
	$has_card_meta    = 'collection' === $args['presentation'] &&
		(
			( $show_details && '' !== $villa_data['facts'] ) ||
			( $show_price && '' !== $villa_data['price'] )
		);

	$card_image_size  = 'collection' === $args['presentation']
		? 'medium_large'
		: 'gutenberg-lab-card-landscape';
	$card_image_sizes = 'collection' === $args['presentation']
		? '(max-width: 480px) calc(100vw - 3rem), (max-width: 781px) 400px, (max-width: 900px) calc((100vw - 5rem) / 2), 400px'
		: '(max-width: 782px) 100vw, 33vw';

	$media_classes = array(
		'vvm-card-grid__card-media',
		'' !== $villa_data['image_url']
			? 'vvm-card-grid__card-media--background'
			: 'vvm-card-grid__card-media--placeholder',
	);
	$media_link_label = '' !== $villa_data['image_url']
		? sprintf( __( 'View %s', 'gutenberg-lab-blocks' ), $villa_data['title'] )
		: sprintf(
			/* translators: %s: villa title. */
			__( 'Villa image coming soon: View %s', 'gutenberg-lab-blocks' ),
			$villa_data['title']
		);
	$card_classes = array(
		'vvm-card-grid__card',
		'vvm-card-grid__card--villa',
	);

	if ( $fact_icon_items ) {
		$card_classes[] = 'vvm-card-grid__card--facts-' . $fact_style;

		if ( $is_inline_fact_style ) {
			$card_classes[] = 'vvm-card-grid__card--facts-inline-layout';
		}

		if ( in_array( $fact_style, $new_comparison_fact_styles, true ) ) {
			$card_classes[] = 'vvm-card-grid__card--fact-strip-roomy';
			$card_classes[] = $uses_xlarge_fact_icons
				? 'vvm-card-grid__card--fact-icons-xlarge'
				: 'vvm-card-grid__card--fact-icons-large';
		}

		if ( $uses_gold_fact_icons ) {
			$card_classes[] = 'vvm-card-grid__card--fact-icons-gold';
		}

		if ( $uses_green_fact_icons ) {
			$card_classes[] = 'vvm-card-grid__card--fact-icons-green';
		}

		if ( $uses_gold_fact_labels ) {
			$card_classes[] = 'vvm-card-grid__card--fact-labels-gold';
		}

		if ( $uses_large_fact_labels ) {
			$card_classes[] = 'vvm-card-grid__card--fact-labels-large';
		}

		if ( $is_version_thirteen ) {
			$card_classes[] = 'vvm-card-grid__card--fact-rules-muted-gold';
			$card_classes[] = 'vvm-card-grid__card--price-refined-sans';
		}

	}

	ob_start();
	?>
	<article class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>">
		<a
			class="<?php echo esc_attr( implode( ' ', $media_classes ) ); ?>"
			href="<?php echo esc_url( $villa_data['permalink'] ); ?>"
			aria-label="<?php echo esc_attr( $media_link_label ); ?>"
		>
			<?php if ( '' !== $villa_data['image_url'] ) : ?>
				<?php
				echo gutenberg_lab_blocks_render_responsive_image(
					array(
						'alt'           => $villa_data['image_alt'],
						'attachment_id' => $villa_data['image_id'],
						'class'         => 'vvm-card-grid__card-image',
						'fallback_url'  => $villa_data['image_url'],
						'size'          => $card_image_size,
						'sizes'         => $card_image_sizes,
					)
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			<?php else : ?>
				<span class="vvm-card-grid__card-placeholder-label">
					<?php esc_html_e( 'Villa image coming soon', 'gutenberg-lab-blocks' ); ?>
				</span>
			<?php endif; ?>
		</a>

		<div class="vvm-card-grid__card-content">
			<?php if ( 'collection' === $args['presentation'] && '' !== $villa_data['eyebrow'] ) : ?>
				<p class="vvm-card-grid__card-eyebrow">
					<?php echo esc_html( $villa_data['eyebrow'] ); ?>
				</p>
			<?php endif; ?>

			<<?php echo esc_html( $heading_tag ); ?> class="wp-block-heading">
				<a href="<?php echo esc_url( $villa_data['permalink'] ); ?>">
					<?php echo esc_html( $card_title ); ?>
				</a>
			</<?php echo esc_html( $heading_tag ); ?>>

			<?php if ( $show_description && 'collection' === $args['presentation'] && '' !== $villa_data['descriptor'] ) : ?>
				<p class="vvm-card-grid__card-descriptor"><?php echo esc_html( $villa_data['descriptor'] ); ?></p>
			<?php elseif ( $show_description && '' !== $villa_data['excerpt'] ) : ?>
				<p><?php echo esc_html( $villa_data['excerpt'] ); ?></p>
			<?php endif; ?>

			<?php if ( $has_card_meta ) : ?>
				<div class="vvm-card-grid__card-meta">
					<?php if ( $show_details && ( '' !== $villa_data['facts'] || $fact_icon_items ) ) : ?>
						<?php if ( $fact_icon_items ) : ?>
							<ul class="vvm-card-grid__card-facts vvm-card-grid__card-facts--icons" aria-label="<?php esc_attr_e( 'Villa details', 'gutenberg-lab-blocks' ); ?>">
								<?php foreach ( $display_fact_icon_items as $fact_icon_item ) : ?>
									<?php
									$fact_label = $fact_icon_item['label'];

									if ( $uses_abbreviated_inline_labels ) {
										$fact_label = preg_replace(
											array( '/\s+Bedrooms?$/i', '/\s+Bathrooms?$/i', '/^Sleeps\s+/i' ),
											array( ' bed', ' bath', '' ),
											$fact_label
										);
									}
									?>
									<li class="vvm-card-grid__card-fact vvm-card-grid__card-fact--<?php echo esc_attr( sanitize_html_class( $fact_icon_item['icon'] ) ); ?>" aria-label="<?php echo esc_attr( $fact_icon_item['label'] ); ?>">
										<span class="vvm-card-grid__card-fact-icon">
											<?php echo gutenberg_lab_blocks_get_villa_amenity_icon_svg( $fact_icon_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
										</span>
										<span class="vvm-card-grid__card-fact-label">
											<?php echo esc_html( $fact_label ); ?>
										</span>
									</li>
								<?php endforeach; ?>
								<?php if ( $is_inline_fact_style && '' !== $icon_price ) : ?>
									<li class="vvm-card-grid__card-fact vvm-card-grid__card-fact--price" aria-label="<?php echo esc_attr( $icon_price_aria ); ?>">
										<span class="vvm-card-grid__card-fact-label"><?php echo esc_html( $icon_price ); ?></span>
										<span class="vvm-card-grid__card-price-suffix"><?php echo esc_html( $icon_price_suffix ); ?></span>
									</li>
								<?php endif; ?>
							</ul>
							<?php if ( 'separate' === $fact_style && '' !== $icon_price ) : ?>
								<p class="vvm-card-grid__card-price-detail" aria-label="<?php echo esc_attr( $icon_price_aria ); ?>">
									<?php if ( '' !== $icon_price_label ) : ?>
										<span class="vvm-card-grid__card-price-prefix"><?php echo esc_html( $icon_price_label ); ?></span>
									<?php endif; ?>
									<span class="vvm-card-grid__card-price-value"><?php echo esc_html( $icon_price ); ?></span>
									<span class="vvm-card-grid__card-price-suffix"><?php echo esc_html( $icon_price_suffix ); ?></span>
								</p>
							<?php endif; ?>
						<?php else : ?>
							<p class="vvm-card-grid__card-facts"><strong><?php echo esc_html( $villa_data['facts'] ); ?></strong></p>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( $show_price && '' !== $villa_data['price'] && ! $fact_icon_items ) : ?>
						<p class="vvm-card-grid__card-price"><strong><?php echo esc_html( $villa_data['price'] ); ?></strong></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( ! empty( $villa_data['cta']['url'] ) && ! empty( $villa_data['cta']['label'] ) ) : ?>
				<div class="wp-block-buttons<?php echo '' !== $args['enquiry_url'] ? ' vvm-card-grid__card-actions' : ''; ?>">
					<div class="wp-block-button <?php echo esc_attr( $explore_button_class ); ?>">
						<a
							class="wp-block-button__link wp-element-button<?php echo $uses_outline_explore_cta && ! $uses_glow_only_explore_cta ? ' has-dark-green-color has-text-color has-background has-border-color' : ''; ?>"
							href="<?php echo esc_url( $villa_data['cta']['url'] ); ?>"
							aria-label="<?php echo esc_attr( sprintf(
								/* translators: 1: CTA label, 2: villa title. */
								__( '%1$s: %2$s', 'gutenberg-lab-blocks' ),
								$villa_data['cta']['label'],
								$villa_data['title']
							) ); ?>"
						>
							<?php echo esc_html( $villa_data['cta']['label'] ); ?>
						</a>
					</div>

					<?php if ( '' !== $args['enquiry_url'] ) : ?>
						<div class="wp-block-button is-style-vvm-primary">
							<a
								class="wp-block-button__link wp-element-button"
								href="<?php echo esc_url( $args['enquiry_url'] ); ?>"
								aria-label="<?php echo esc_attr( sprintf( __( 'Enquire about %s', 'gutenberg-lab-blocks' ), $villa_data['title'] ) ); ?>"
							>
								<?php esc_html_e( 'Enquire', 'gutenberg-lab-blocks' ); ?>
							</a>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</article>
	<?php

	return trim( (string) ob_get_clean() );
}

/**
 * Renders one villa slide using the Card Carousel shell.
 *
 * The carousel keeps the same villa content mapping as the card grid while
 * swapping in the taller portrait card composition required by the new block.
 *
 * @param int $villa_id Villa post ID.
 * @return string
 */
function gutenberg_lab_blocks_render_villa_carousel_slide( $villa_id ) {
	$villa_data = gutenberg_lab_blocks_get_villa_data( $villa_id );

	if ( ! $villa_data ) {
		return '';
	}

	$has_image = '' !== $villa_data['image_url'];

	ob_start();
	?>
	<article class="vvm-card-carousel__slide vvm-card-carousel__slide--villa">
		<div class="vvm-card-carousel__slide-media<?php echo $has_image ? '' : ' vvm-card-carousel__slide-media--placeholder'; ?>">
			<?php if ( $has_image ) : ?>
				<?php
				echo gutenberg_lab_blocks_render_responsive_image(
					array(
						'alt'           => $villa_data['image_alt'],
						'attachment_id' => $villa_data['image_id'],
						'class'         => 'vvm-card-carousel__slide-image',
						'fallback_url'  => $villa_data['image_url'],
						'size'          => 'gutenberg-lab-card-portrait',
						'sizes'         => '(max-width: 782px) 82vw, 28vw',
					)
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			<?php else : ?>
				<span class="vvm-card-carousel__slide-placeholder-label">
					<?php esc_html_e( 'Villa image coming soon', 'gutenberg-lab-blocks' ); ?>
				</span>
			<?php endif; ?>
		</div>

		<div class="vvm-card-carousel__slide-content">
			<h3 class="wp-block-heading"><?php echo esc_html( $villa_data['title'] ); ?></h3>

			<?php if ( '' !== $villa_data['excerpt'] ) : ?>
				<p><?php echo esc_html( $villa_data['excerpt'] ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $villa_data['cta']['url'] ) && ! empty( $villa_data['cta']['label'] ) ) : ?>
				<div class="wp-block-buttons">
					<div class="wp-block-button is-style-vvm-ghost">
						<a
							class="wp-block-button__link wp-element-button"
							href="<?php echo esc_url( $villa_data['cta']['url'] ); ?>"
						>
							<?php echo esc_html( $villa_data['cta']['label'] ); ?>
						</a>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</article>
	<?php

	return trim( (string) ob_get_clean() );
}

/**
 * Renders the shared hero search form markup.
 *
 * Keeping the form rendering in PHP means the archive template and the block
 * preview both stay in sync with the live term list and active query value.
 *
 * @param array  $attributes         Block attributes.
 * @param string $wrapper_attributes Wrapper attributes from `get_block_wrapper_attributes()`.
 * @return string
 */
function gutenberg_lab_blocks_render_villa_hero_search_markup( $attributes = array(), $wrapper_attributes = '' ) {
	if ( ! gutenberg_lab_blocks_should_render_villa_search() ) {
		return '';
	}

	$button_label = isset( $attributes['buttonLabel'] ) && is_string( $attributes['buttonLabel'] )
		? sanitize_text_field( $attributes['buttonLabel'] )
		: __( 'Search', 'gutenberg-lab-blocks' );
	$location_placeholder = isset( $attributes['locationPlaceholder'] ) && is_string( $attributes['locationPlaceholder'] )
		? sanitize_text_field( $attributes['locationPlaceholder'] )
		: __( 'Area', 'gutenberg-lab-blocks' );
	// Preserve existing blocks while upgrading the former default prompt.
	if ( 'Search by Area' === $location_placeholder ) {
		$location_placeholder = __( 'Area', 'gutenberg-lab-blocks' );
	}
	$request                = gutenberg_lab_blocks_get_villa_search_request();
	$locations              = gutenberg_lab_blocks_get_villa_location_terms();
	$collections            = gutenberg_lab_blocks_get_villa_collection_terms();
	$show_field_labels      = is_post_type_archive( 'villa' );
	$field_label_class      = $show_field_labels
		? 'vvm-villa-hero-search__label'
		: 'screen-reader-text';
	$empty_filter_prompt    = $show_field_labels
		? __( 'Select', 'gutenberg-lab-blocks' )
		: '';
	$date_placeholder      = $show_field_labels
		? $empty_filter_prompt
		: __( 'Select dates', 'gutenberg-lab-blocks' );
	// Keep the desktop grid aligned with only the filters that can be used.
	$visible_filter_count   = 3 + ( empty( $locations ) ? 0 : 1 ) + ( empty( $collections ) ? 0 : 1 );
	$archive_url            = function_exists( 'gutenberg_lab_blocks_get_villa_search_results_url' )
		? gutenberg_lab_blocks_get_villa_search_results_url()
		: get_post_type_archive_link( 'villa' );
	$date_field_id          = wp_unique_id( 'villa-search-dates-' );
	$arrival_field_id       = wp_unique_id( 'villa-search-arrival-' );
	$departure_field_id     = wp_unique_id( 'villa-search-departure-' );
	$location_field_id      = wp_unique_id( 'villa-search-location-' );
	$collection_field_id    = wp_unique_id( 'villa-search-collection-' );
	$bedrooms_field_id      = wp_unique_id( 'villa-search-bedrooms-' );
	$guests_field_id        = wp_unique_id( 'villa-search-guests-' );
	$adults_field_id        = wp_unique_id( 'villa-search-adults-' );
	$children_under_12_id   = wp_unique_id( 'villa-search-children-under-12-' );
	$children_12_17_id      = wp_unique_id( 'villa-search-children-12-17-' );
	$min_price_field_id     = wp_unique_id( 'villa-search-min-price-' );
	$max_price_field_id     = wp_unique_id( 'villa-search-max-price-' );
	$price_error_id         = wp_unique_id( 'villa-search-price-error-' );
	$advanced_filters_id    = wp_unique_id( 'villa-search-advanced-' );
	$form_id                = wp_unique_id( 'villa-search-form-' );
	$date_display           = gutenberg_lab_blocks_format_villa_search_date_range(
		$request['arrival'],
		$request['departure']
	);
	$today                  = wp_date( 'Y-m-d' );
	$price_placeholder      = $show_field_labels
		? $empty_filter_prompt
		: __( 'Price', 'gutenberg-lab-blocks' );
	$price_summary          = $price_placeholder;
	$has_advanced_filters   = ! empty( $request['villa_collection'] )
		|| ! empty( $request['min_bedrooms'] )
		|| ! empty( $request['guests'] )
		|| ! empty( $request['min_price'] )
		|| ! empty( $request['max_price'] );

	if ( $request['min_price'] && $request['max_price'] ) {
		$price_summary = sprintf(
			/* translators: 1: minimum nightly price, 2: maximum nightly price. */
			__( '$%1$s–$%2$s', 'gutenberg-lab-blocks' ),
			number_format_i18n( $request['min_price'] ),
			number_format_i18n( $request['max_price'] )
		);
	} elseif ( $request['min_price'] ) {
		$price_summary = sprintf(
			/* translators: %s: minimum nightly price. */
			__( 'From $%s', 'gutenberg-lab-blocks' ),
			number_format_i18n( $request['min_price'] )
		);
	} elseif ( $request['max_price'] ) {
		$price_summary = sprintf(
			/* translators: %s: maximum nightly price. */
			__( 'Up to $%s', 'gutenberg-lab-blocks' ),
			number_format_i18n( $request['max_price'] )
		);
	}

	if ( ! $archive_url ) {
		return '';
	}

	ob_start();
	?>
	<section <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<button
			class="vvm-villa-hero-search__launcher"
			type="button"
			aria-controls="<?php echo esc_attr( $form_id ); ?>"
			aria-expanded="false"
			hidden
			data-vvm-villa-search-launcher
		>
			<span class="vvm-villa-hero-search__launcher-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" focusable="false">
					<circle cx="11" cy="11" r="6.5"></circle>
					<path d="M16 16l4 4"></path>
				</svg>
			</span>
			<span><?php esc_html_e( 'Search Our Villas', 'gutenberg-lab-blocks' ); ?></span>
		</button>
		<form
			id="<?php echo esc_attr( $form_id ); ?>"
			class="vvm-villa-hero-search__form"
			tabindex="-1"
			style="--vvm-search-filter-count: <?php echo esc_attr( $visible_filter_count ); ?>;"
			action="<?php echo esc_url( $archive_url ); ?>"
			method="get"
			role="search"
			aria-label="<?php esc_attr_e( 'Search villas', 'gutenberg-lab-blocks' ); ?>"
			data-vvm-villa-search
			data-vvm-villa-search-has-visible-labels="<?php echo $show_field_labels ? 'true' : 'false'; ?>"
			data-vvm-villa-search-price-placeholder="<?php echo esc_attr( $price_placeholder ); ?>"
			data-vvm-villa-search-date-error="<?php esc_attr_e( 'Choose both an arrival and departure date.', 'gutenberg-lab-blocks' ); ?>"
			data-vvm-villa-search-price-error="<?php esc_attr_e( 'The maximum price must not be lower than the minimum price.', 'gutenberg-lab-blocks' ); ?>"
		>
			<div class="vvm-villa-hero-search__field vvm-villa-hero-search__field--dates">
				<label class="<?php echo esc_attr( $field_label_class ); ?>" for="<?php echo esc_attr( $date_field_id ); ?>">
					<?php esc_html_e( 'Dates', 'gutenberg-lab-blocks' ); ?>
				</label>
				<div class="vvm-villa-hero-search__date-fallback" data-vvm-villa-search-date-fallback>
					<label class="screen-reader-text" for="<?php echo esc_attr( $arrival_field_id ); ?>">
						<?php esc_html_e( 'Arrival date', 'gutenberg-lab-blocks' ); ?>
					</label>
					<input
						id="<?php echo esc_attr( $arrival_field_id ); ?>"
						class="vvm-villa-hero-search__date-input"
						type="date"
						name="arrival"
						min="<?php echo esc_attr( $today ); ?>"
						value="<?php echo esc_attr( $request['arrival'] ); ?>"
						data-vvm-villa-search-arrival-fallback
					/>
					<span aria-hidden="true">–</span>
					<label class="screen-reader-text" for="<?php echo esc_attr( $departure_field_id ); ?>">
						<?php esc_html_e( 'Departure date', 'gutenberg-lab-blocks' ); ?>
					</label>
					<input
						id="<?php echo esc_attr( $departure_field_id ); ?>"
						class="vvm-villa-hero-search__date-input"
						type="date"
						name="departure"
						min="<?php echo esc_attr( $today ); ?>"
						value="<?php echo esc_attr( $request['departure'] ); ?>"
						data-vvm-villa-search-departure-fallback
					/>
				</div>
				<input
					id="<?php echo esc_attr( $date_field_id ); ?>"
					class="vvm-villa-hero-search__control vvm-villa-hero-search__date-trigger"
					type="text"
					placeholder="<?php echo esc_attr( $date_placeholder ); ?>"
					value="<?php echo esc_attr( $date_display ); ?>"
					readonly
					hidden
					data-vvm-villa-search-date-trigger
				/>
				<input
					type="hidden"
					value="<?php echo esc_attr( $request['arrival'] ); ?>"
					data-vvm-villa-search-arrival
				/>
				<input
					type="hidden"
					value="<?php echo esc_attr( $request['departure'] ); ?>"
					data-vvm-villa-search-departure
				/>
			</div>

			<?php if ( ! empty( $locations ) ) : ?>
				<div class="vvm-villa-hero-search__field">
					<label class="<?php echo esc_attr( $field_label_class ); ?>" for="<?php echo esc_attr( $location_field_id ); ?>">
						<?php esc_html_e( 'Area', 'gutenberg-lab-blocks' ); ?>
					</label>
					<select
						id="<?php echo esc_attr( $location_field_id ); ?>"
						name="villa_location"
						class="vvm-villa-hero-search__control vvm-villa-hero-search__select"
					>
						<option value="">
							<?php echo esc_html( $show_field_labels ? $empty_filter_prompt : $location_placeholder ); ?>
						</option>
						<?php foreach ( $locations as $location ) : ?>
							<option
								value="<?php echo esc_attr( $location->slug ); ?>"
								<?php selected( $request['villa_location'], $location->slug ); ?>
							>
								<?php echo esc_html( gutenberg_lab_blocks_format_villa_search_term_label( $location->name ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<button
				class="vvm-villa-hero-search__more-toggle"
				type="button"
				aria-controls="<?php echo esc_attr( $advanced_filters_id ); ?>"
				aria-expanded="<?php echo $has_advanced_filters ? 'true' : 'false'; ?>"
				hidden
				data-vvm-villa-search-more-toggle
			>
				<span data-vvm-villa-search-more-label>
					<?php esc_html_e( 'More filters', 'gutenberg-lab-blocks' ); ?>
				</span>
				<span hidden data-vvm-villa-search-fewer-label>
					<?php esc_html_e( 'Fewer filters', 'gutenberg-lab-blocks' ); ?>
				</span>
				<span class="vvm-villa-hero-search__more-toggle-icon" aria-hidden="true"></span>
			</button>

			<div
				id="<?php echo esc_attr( $advanced_filters_id ); ?>"
				class="vvm-villa-hero-search__advanced"
				data-vvm-villa-search-advanced
				data-vvm-villa-search-has-active="<?php echo $has_advanced_filters ? 'true' : 'false'; ?>"
			>
				<?php if ( ! empty( $collections ) ) : ?>
					<div class="vvm-villa-hero-search__field">
						<label class="<?php echo esc_attr( $field_label_class ); ?>" for="<?php echo esc_attr( $collection_field_id ); ?>">
							<?php esc_html_e( 'Collections', 'gutenberg-lab-blocks' ); ?>
						</label>
						<select
							id="<?php echo esc_attr( $collection_field_id ); ?>"
							name="villa_collection"
							class="vvm-villa-hero-search__control vvm-villa-hero-search__select"
						>
							<option value="">
								<?php echo esc_html( $show_field_labels ? $empty_filter_prompt : __( 'Collections', 'gutenberg-lab-blocks' ) ); ?>
							</option>
							<?php foreach ( $collections as $collection ) : ?>
								<option
									value="<?php echo esc_attr( $collection->slug ); ?>"
									<?php selected( $request['villa_collection'], $collection->slug ); ?>
								>
									<?php echo esc_html( gutenberg_lab_blocks_format_villa_search_collection_label( $collection->name ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				<?php endif; ?>

				<div class="vvm-villa-hero-search__field">
					<label class="<?php echo esc_attr( $field_label_class ); ?>" for="<?php echo esc_attr( $bedrooms_field_id ); ?>">
						<?php esc_html_e( 'Bedrooms', 'gutenberg-lab-blocks' ); ?>
					</label>
					<select
						id="<?php echo esc_attr( $bedrooms_field_id ); ?>"
						name="min_bedrooms"
						class="vvm-villa-hero-search__control vvm-villa-hero-search__select"
					>
						<option value="">
							<?php echo esc_html( $show_field_labels ? $empty_filter_prompt : __( 'Bedrooms', 'gutenberg-lab-blocks' ) ); ?>
						</option>
						<?php foreach ( range( 3, 8 ) as $bedroom_count ) : ?>
							<option
								value="<?php echo esc_attr( $bedroom_count ); ?>"
								<?php selected( $request['min_bedrooms'], $bedroom_count ); ?>
							>
								<?php
								if ( $show_field_labels ) {
									printf( '%d+', $bedroom_count );
								} else {
									printf(
										/* translators: %d: minimum number of bedrooms. */
										esc_html__( '%d+ bedrooms', 'gutenberg-lab-blocks' ),
										$bedroom_count
									);
								}
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div
					class="vvm-villa-hero-search__field"
					data-vvm-villa-search-guest-field
					data-vvm-villa-search-singular="<?php esc_attr_e( 'Guest', 'gutenberg-lab-blocks' ); ?>"
					data-vvm-villa-search-plural="<?php esc_attr_e( 'Guests', 'gutenberg-lab-blocks' ); ?>"
				>
					<label class="<?php echo esc_attr( $field_label_class ); ?>" for="<?php echo esc_attr( $guests_field_id ); ?>">
						<?php esc_html_e( 'Guests', 'gutenberg-lab-blocks' ); ?>
					</label>
					<input
						id="<?php echo esc_attr( $guests_field_id ); ?>"
						name="guests"
						class="vvm-villa-hero-search__control"
						type="number"
						min="1"
						step="1"
						inputmode="numeric"
						placeholder="<?php echo esc_attr( $show_field_labels ? $empty_filter_prompt : __( 'Guests', 'gutenberg-lab-blocks' ) ); ?>"
						value="<?php echo $request['guests'] ? esc_attr( $request['guests'] ) : ''; ?>"
						data-vvm-villa-search-guest-total
					/>
					<input
						id="<?php echo esc_attr( $adults_field_id ); ?>"
						type="hidden"
						min="0"
						step="1"
						value="<?php echo esc_attr( $request['adults'] ); ?>"
						data-vvm-villa-search-guest-count
						data-vvm-villa-search-guest-name="adults"
						data-vvm-villa-search-guest-label="<?php esc_attr_e( 'Adults', 'gutenberg-lab-blocks' ); ?>"
						data-vvm-villa-search-guest-description="<?php esc_attr_e( '18+', 'gutenberg-lab-blocks' ); ?>"
						data-vvm-villa-search-guest-adults
					/>
					<input
						id="<?php echo esc_attr( $children_12_17_id ); ?>"
						type="hidden"
						min="0"
						step="1"
						value="<?php echo esc_attr( $request['children_12_17'] ); ?>"
						data-vvm-villa-search-guest-count
						data-vvm-villa-search-guest-name="children_12_17"
						data-vvm-villa-search-guest-label="<?php esc_attr_e( 'Children', 'gutenberg-lab-blocks' ); ?>"
						data-vvm-villa-search-guest-description="<?php esc_attr_e( '12–17', 'gutenberg-lab-blocks' ); ?>"
					/>
					<input
						id="<?php echo esc_attr( $children_under_12_id ); ?>"
						type="hidden"
						min="0"
						step="1"
						value="<?php echo esc_attr( $request['children_under_12'] ); ?>"
						data-vvm-villa-search-guest-count
						data-vvm-villa-search-guest-name="children_under_12"
						data-vvm-villa-search-guest-label="<?php esc_attr_e( 'Children', 'gutenberg-lab-blocks' ); ?>"
						data-vvm-villa-search-guest-description="<?php esc_attr_e( 'Under 12', 'gutenberg-lab-blocks' ); ?>"
					/>
				</div>

				<details class="vvm-villa-hero-search__field vvm-villa-hero-search__field--price">
					<summary class="vvm-villa-hero-search__price-summary">
						<span class="<?php echo esc_attr( $field_label_class ); ?>">
							<?php esc_html_e( 'Nightly price', 'gutenberg-lab-blocks' ); ?>
						</span>
						<span class="vvm-villa-hero-search__price-summary-value" data-vvm-villa-search-price-summary>
							<?php echo esc_html( $price_summary ); ?>
						</span>
					</summary>
					<div class="vvm-villa-hero-search__price-panel">
						<label for="<?php echo esc_attr( $min_price_field_id ); ?>">
							<?php esc_html_e( 'Minimum USD / night', 'gutenberg-lab-blocks' ); ?>
						</label>
						<input
							id="<?php echo esc_attr( $min_price_field_id ); ?>"
							name="min_price"
							type="number"
							min="500"
							<?php if ( $request['max_price'] ) : ?>
								max="<?php echo esc_attr( $request['max_price'] ); ?>"
							<?php endif; ?>
							step="500"
							inputmode="numeric"
							placeholder="<?php esc_attr_e( 'No minimum', 'gutenberg-lab-blocks' ); ?>"
							value="<?php echo $request['min_price'] ? esc_attr( $request['min_price'] ) : ''; ?>"
							data-vvm-villa-search-min-price
						/>
						<label for="<?php echo esc_attr( $max_price_field_id ); ?>">
							<?php esc_html_e( 'Maximum USD / night', 'gutenberg-lab-blocks' ); ?>
						</label>
						<input
							id="<?php echo esc_attr( $max_price_field_id ); ?>"
							name="max_price"
							type="number"
							min="<?php echo esc_attr( $request['min_price'] ?: 500 ); ?>"
							step="500"
							inputmode="numeric"
							placeholder="<?php esc_attr_e( 'No maximum', 'gutenberg-lab-blocks' ); ?>"
							value="<?php echo $request['max_price'] ? esc_attr( $request['max_price'] ) : ''; ?>"
							data-vvm-villa-search-max-price
						/>
						<p
							id="<?php echo esc_attr( $price_error_id ); ?>"
							class="screen-reader-text"
							role="alert"
							hidden
							data-vvm-villa-search-price-error
						>
							<?php esc_html_e( 'The maximum price must not be lower than the minimum price.', 'gutenberg-lab-blocks' ); ?>
						</p>
					</div>
				</details>
			</div>

			<div class="vvm-villa-hero-search__actions">
				<button
					class="vvm-villa-hero-search__submit"
					type="submit"
					aria-label="<?php echo esc_attr( $button_label ); ?>"
				>
					<span class="vvm-villa-hero-search__submit-label">
						<?php echo esc_html( $button_label ); ?>
					</span>
					<span class="vvm-villa-hero-search__submit-icon" aria-hidden="true">
						<svg viewBox="0 0 24 24" focusable="false">
							<circle cx="11" cy="11" r="6.5"></circle>
							<path d="M16 16l4 4"></path>
						</svg>
					</span>
				</button>
			</div>
		</form>
	</section>
	<?php

	return (string) ob_get_clean();
}

/**
 * Registers a reusable homepage hero pattern that composes the media shell and search block.
 *
 * The pattern gives editors a ready-made starting point while preserving the
 * Gutenberg principle that structure is assembled from blocks instead of being
 * hidden inside a monolithic custom hero.
 */
function gutenberg_lab_blocks_register_villa_hero_pattern() {
	if ( ! function_exists( 'register_block_pattern' ) ) {
		return;
	}

	register_block_pattern(
		'gutenberg-lab-blocks/villa-home-hero',
		array(
			'title'       => __( 'Villa Home Hero', 'gutenberg-lab-blocks' ),
			'description' => __( 'A full-screen homepage hero with a centered headline and villa search bar.', 'gutenberg-lab-blocks' ),
			'categories'  => array( 'featured' ),
			'content'     =>
				'<!-- wp:gutenberg-lab-blocks/media-panel {"align":"full","className":"vvm-media-panel--villa-hero","mediaType":"image","darkOverlay":true,"containerHeight":"full","contentPosition":"bottom-center","contentWidth":"lg"} -->' .
				'<!-- wp:heading {"textAlign":"center","level":1,"fontSize":"six-xl"} --><h1 class="wp-block-heading has-text-align-center has-six-xl-font-size">' . esc_html__( 'Your Perfect Place in Barbados', 'gutenberg-lab-blocks' ) . '</h1><!-- /wp:heading -->' .
				'<!-- wp:gutenberg-lab-blocks/villa-hero-search /-->' .
				'<!-- /wp:gutenberg-lab-blocks/media-panel -->',
		)
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_villa_hero_pattern', 20 );
