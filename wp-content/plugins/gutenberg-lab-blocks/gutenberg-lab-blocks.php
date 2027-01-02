<?php
/**
 * Plugin Name: Gutenberg Lab Blocks
 * Description: Custom Gutenberg blocks for learning block development.
 * Version: 0.1.0
 * Author: Your Name
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$gutenberg_lab_blocks_autoload = __DIR__ . '/vendor/autoload.php';

if ( file_exists( $gutenberg_lab_blocks_autoload ) ) {
	require_once $gutenberg_lab_blocks_autoload;
}

require_once __DIR__ . '/includes/video.php';
require_once __DIR__ . '/includes/frontend-assets.php';
require_once __DIR__ . '/includes/images.php';
require_once __DIR__ . '/includes/packages.php';
require_once __DIR__ . '/includes/package-rendering.php';
require_once __DIR__ . '/includes/peeking-carousel.php';
require_once __DIR__ . '/includes/site-messages.php';
require_once __DIR__ . '/includes/villa-search-launch.php';
require_once __DIR__ . '/includes/villa-card-versions.php';
require_once __DIR__ . '/includes/villas.php';
require_once __DIR__ . '/includes/villa-bedroom-selector.php';
require_once __DIR__ . '/includes/villa-rates.php';
require_once __DIR__ . '/includes/villa-availability.php';
require_once __DIR__ . '/includes/villa-calendar-export.php';
require_once __DIR__ . '/includes/villa-search-results.php';
require_once __DIR__ . '/includes/villa-importer.php';
require_once __DIR__ . '/includes/mcp-abilities.php';
require_once __DIR__ . '/includes/block-visibility.php';
require_once __DIR__ . '/includes/landing-pages.php';

/**
 * Registers rewrite-dependent content types before flushing plugin rules.
 *
 * WordPress only flushes what is registered in the current request, so we call
 * the CPT/taxonomy registration functions directly during activation and
 * deactivation to keep `/packages/`, `/villas/`, and their taxonomies stable.
 */
function gutenberg_lab_blocks_register_rewrite_content_types() {
	gutenberg_lab_blocks_register_packages_post_type();
	gutenberg_lab_blocks_register_package_type_taxonomy();
	gutenberg_lab_blocks_register_villas_post_type();
	gutenberg_lab_blocks_register_villa_collection_taxonomy();
	gutenberg_lab_blocks_register_villa_location_taxonomy();
	gutenberg_lab_blocks_register_villa_card_version_rewrites();
}

/**
 * Flushes rewrite rules when the plugin is activated.
 */
function gutenberg_lab_blocks_activate() {
	gutenberg_lab_blocks_register_rewrite_content_types();
	gutenberg_lab_blocks_install_villa_availability();
	gutenberg_lab_blocks_schedule_villa_availability_sync();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'gutenberg_lab_blocks_activate' );

/**
 * Flushes rewrite rules when the plugin is deactivated.
 */
function gutenberg_lab_blocks_deactivate() {
	gutenberg_lab_blocks_register_rewrite_content_types();
	gutenberg_lab_blocks_unschedule_villa_availability_sync();
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'gutenberg_lab_blocks_deactivate' );

/**
 * Return a stable version string for plugin assets.
 *
 * Using filemtime keeps browser caches fresh while we iterate on block styles.
 */
function gutenberg_lab_blocks_asset_version( $relative_path ) {
	$absolute_path = __DIR__ . '/' . ltrim( $relative_path, '/' );

	if ( file_exists( $absolute_path ) ) {
		return (string) filemtime( $absolute_path );
	}

	return '0.1.0';
}

/**
 * Versions generated block assets from their built contents.
 *
 * WordPress uses the static `version` value in block.json for file-based block
 * styles. Browsers cache those URLs aggressively, so the version must change
 * whenever any registered CSS/JS file changes, regardless of server mtimes.
 *
 * @param array<string, mixed> $metadata Block metadata read from block.json.
 * @return array<string, mixed>
 */
function gutenberg_lab_blocks_version_block_metadata_assets( $metadata ) {
	if (
		empty( $metadata['name'] ) ||
		! is_string( $metadata['name'] ) ||
		! str_starts_with( $metadata['name'], 'gutenberg-lab-blocks/' ) ||
		empty( $metadata['file'] )
	) {
		return $metadata;
	}

	$block_dir    = dirname( $metadata['file'] );
	$asset_fields = array(
		'editorScript',
		'script',
		'viewScript',
		'viewScriptModule',
		'editorStyle',
		'style',
		'viewStyle',
	);
	$asset_hashes = array();

	foreach ( $asset_fields as $asset_field ) {
		if ( empty( $metadata[ $asset_field ] ) ) {
			continue;
		}

		foreach ( (array) $metadata[ $asset_field ] as $asset_reference ) {
			if ( ! is_string( $asset_reference ) || ! str_starts_with( $asset_reference, 'file:' ) ) {
				continue;
			}

			$asset_path = realpath( $block_dir . '/' . substr( $asset_reference, 5 ) );

			if ( $asset_path && file_exists( $asset_path ) ) {
				$asset_hash = hash_file( 'sha256', $asset_path );

				if ( is_string( $asset_hash ) ) {
					$asset_hashes[] = $asset_hash;
				}
			}
		}
	}

	if ( ! empty( $asset_hashes ) ) {
		$metadata['version'] = substr( hash( 'sha256', implode( '|', $asset_hashes ) ), 0, 12 );
	}

	return $metadata;
}
add_filter( 'block_type_metadata', 'gutenberg_lab_blocks_version_block_metadata_assets' );

/**
 * Shared chevron icon used by every slider arrow button in the plugin.
 *
 * Keeping the SVG in one PHP helper makes it easier to reuse across blocks
 * without duplicating long inline markup.
 */
function gutenberg_lab_blocks_get_slider_arrow_icon() {
	return '<svg class="vvm-slider-button__icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6" /></svg>';
}

/**
 * Serializes a flat array of HTML attributes.
 *
 * Empty strings and true values become boolean attributes; false and null are
 * skipped. This keeps custom block markup helpers consistent.
 *
 * @param array $attributes Attribute map.
 * @return string
 */
function gutenberg_lab_blocks_get_html_attributes( $attributes ) {
	$markup = '';

	foreach ( (array) $attributes as $attribute_name => $attribute_value ) {
		if ( ! is_string( $attribute_name ) || '' === trim( $attribute_name ) ) {
			continue;
		}

		if ( false === $attribute_value || null === $attribute_value ) {
			continue;
		}

		if ( '' === $attribute_value || true === $attribute_value ) {
			$markup .= ' ' . sanitize_key( $attribute_name );
			continue;
		}

		$markup .= sprintf(
			' %1$s="%2$s"',
			sanitize_key( $attribute_name ),
			esc_attr( (string) $attribute_value )
		);
	}

	return $markup;
}

/**
 * Shared play/pause icons used by custom video controls.
 *
 * These are inline SVGs like the slider arrows above, which keeps small UI
 * artwork reusable without adding another asset loading path.
 *
 * @param string $state Icon state: play or pause.
 * @return string
 */
function gutenberg_lab_blocks_get_video_control_icon( $state ) {
	$state = 'pause' === $state ? 'pause' : 'play';

	if ( 'pause' === $state ) {
		return '<svg class="vvm-video-control__icon vvm-video-control__icon--pause" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" /></svg>';
	}

	return '<svg class="vvm-video-control__icon vvm-video-control__icon--play" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z" /></svg>';
}

/**
 * Returns the shared round play/pause button for block-managed videos.
 *
 * @param array $args Button configuration.
 * @return string
 */
function gutenberg_lab_blocks_get_video_control_button( $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'class_name'  => '',
			'data_attrs'  => array(),
			'state'       => 'playing',
			'play_label'  => __( 'Play video', 'gutenberg-lab-blocks' ),
			'pause_label' => __( 'Pause video', 'gutenberg-lab-blocks' ),
		)
	);

	$state = 'paused' === $args['state'] ? 'paused' : 'playing';
	$label = 'playing' === $state ? $args['pause_label'] : $args['play_label'];
	$class = trim( 'vvm-video-control ' . (string) $args['class_name'] );
	$markup = gutenberg_lab_blocks_get_html_attributes(
		array_merge(
			array(
				'class'                        => $class,
				'type'                         => 'button',
				'data-vvm-video-control'       => '',
				'data-vvm-video-control-state' => $state,
				'data-vvm-video-play-label'    => $args['play_label'],
				'data-vvm-video-pause-label'   => $args['pause_label'],
				'aria-label'                   => $label,
			),
			(array) $args['data_attrs']
		),
	);

	return sprintf(
		'<button%1$s>%2$s%3$s<span class="screen-reader-text" data-vvm-video-control-label>%4$s</span></button>',
		$markup,
		gutenberg_lab_blocks_get_video_control_icon( 'play' ),
		gutenberg_lab_blocks_get_video_control_icon( 'pause' ),
		esc_html( $label )
	);
}

/**
 * Returns the shared control button wired to a native HTML video element.
 *
 * @param array $args Button configuration.
 * @return string
 */
function gutenberg_lab_blocks_get_native_video_control_button( $args = array() ) {
	$args               = wp_parse_args( $args, array( 'data_attrs' => array() ) );
	$args['data_attrs'] = array_merge(
		array(
			'data-vvm-native-video-control' => '',
		),
		(array) $args['data_attrs']
	);

	return gutenberg_lab_blocks_get_video_control_button( $args );
}

/**
 * Returns the shared control button wired to the Vimeo shell transport layer.
 *
 * @param array $args Button configuration.
 * @return string
 */
function gutenberg_lab_blocks_get_vimeo_video_control_button( $args = array() ) {
	$args               = wp_parse_args(
		$args,
		array(
			'data_attrs' => array(),
			'state'      => 'paused',
		)
	);
	$args['data_attrs'] = array_merge(
		array(
			'data-vimeo-transport-control' => '',
		),
		(array) $args['data_attrs']
	);

	return gutenberg_lab_blocks_get_video_control_button( $args );
}

/**
 * Normalizes one slider arrow preset to the supported shared CSS modifiers.
 *
 * @param string $preset Shared preset slug from block attributes.
 * @param string $default Default preset for the current block.
 * @return string
 */
function gutenberg_lab_blocks_normalize_slider_arrow_preset( $preset, $default = 'center' ) {
	$allowed_presets = array( 'center', 'bottom-right', 'bottom-center' );
	$default         = in_array( $default, $allowed_presets, true ) ? $default : 'center';

	return in_array( $preset, $allowed_presets, true ) ? $preset : $default;
}

/**
 * Clamps one slider arrow offset to the supported range and step size.
 *
 * Matching the editor control constraints here prevents unexpected values from
 * bypassing the preset-based layout contract on the front end.
 *
 * @param mixed $offset Raw block attribute value.
 * @return int
 */
function gutenberg_lab_blocks_normalize_slider_arrow_offset( $offset ) {
	$offset = is_numeric( $offset ) ? (int) $offset : 0;
	$offset = (int) round( $offset / 4 ) * 4;

	return max( -64, min( 64, $offset ) );
}

/**
 * Returns the class and inline style attributes for a shared arrow wrapper.
 *
 * @param array $attributes Block attributes.
 * @param array $args Helper configuration.
 * @return string
 */
function gutenberg_lab_blocks_get_slider_controls_attributes( $attributes, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'class_name'   => '',
			'default_preset' => 'center',
			'offset_x_key' => 'arrowOffsetX',
			'offset_y_key' => 'arrowOffsetY',
			'position_key' => 'arrowPositionPreset',
			'style_vars'   => array(),
		)
	);

	$preset = gutenberg_lab_blocks_normalize_slider_arrow_preset(
		(string) ( $attributes[ $args['position_key'] ] ?? '' ),
		$args['default_preset']
	);
	$style_vars = array(
		'--vvm-slider-controls-offset-x' => gutenberg_lab_blocks_normalize_slider_arrow_offset(
			$attributes[ $args['offset_x_key'] ] ?? 0
		) . 'px',
		'--vvm-slider-controls-offset-y' => gutenberg_lab_blocks_normalize_slider_arrow_offset(
			$attributes[ $args['offset_y_key'] ] ?? 0
		) . 'px',
	);

	foreach ( (array) $args['style_vars'] as $property => $value ) {
		if ( ! is_string( $property ) || '' === trim( $property ) ) {
			continue;
		}

		if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
			continue;
		}

		$style_vars[ trim( $property ) ] = trim( (string) $value );
	}

	$style_tokens = array();

	foreach ( $style_vars as $property => $value ) {
		$style_tokens[] = $property . ':' . $value;
	}

	$style_attribute = safecss_filter_attr( implode( ';', $style_tokens ) . ';' );
	$class_names     = array_filter(
		preg_split(
			'/\s+/',
			trim(
				'vvm-slider-controls vvm-slider-controls--preset-' .
				$preset .
				' ' .
				(string) $args['class_name']
			)
		)
	);

	return sprintf(
		'class="%1$s"%2$s',
		esc_attr( implode( ' ', $class_names ) ),
		'' !== $style_attribute ? ' style="' . esc_attr( $style_attribute ) . '"' : ''
	);
}

/**
 * Returns the temporary Dashicon map for the Value Pillars child block.
 *
 * We store semantic slugs in block attributes so the icon artwork can be
 * swapped later without changing saved block content.
 *
 * @return array<string, string>
 */
function gutenberg_lab_blocks_get_value_pillar_icon_map() {
	return array(
		'curated'     => 'dashicons-star-filled',
		'transparency' => 'dashicons-visibility',
		'knowledge'   => 'dashicons-location-alt',
		'availability' => 'dashicons-clock',
		'service'     => 'dashicons-admin-users',
		'privacy'     => 'dashicons-lock',
	);
}

/**
 * Returns the Dashicon class for one semantic Value Pillar icon slug.
 *
 * @param string $icon_slug Stored semantic icon slug.
 * @return string
 */
function gutenberg_lab_blocks_get_value_pillar_dashicon_class( $icon_slug ) {
	$icon_map = gutenberg_lab_blocks_get_value_pillar_icon_map();
	$icon_slug = is_string( $icon_slug ) ? sanitize_key( $icon_slug ) : '';

	return $icon_map[ $icon_slug ] ?? $icon_map['curated'];
}

/**
 * Enqueue shared front-end/editor styles for reusable slider controls.
 *
 * Block-specific styles still handle layout, but the arrow buttons themselves
 * should stay visually consistent wherever we use sliders.
 */
function gutenberg_lab_blocks_enqueue_shared_assets() {
	wp_enqueue_style(
		'gutenberg-lab-blocks-shared',
		plugins_url( 'assets/css/frontend.css', __FILE__ ),
		array(),
		gutenberg_lab_blocks_asset_version( 'assets/css/frontend.css' )
	);

}
add_action( 'enqueue_block_assets', 'gutenberg_lab_blocks_enqueue_shared_assets' );

function gutenberg_lab_blocks_register_blocks() {
	register_block_type( __DIR__ . '/build/icon' );
	register_block_type( __DIR__ . '/build/media-panel' );
	register_block_type( __DIR__ . '/build/package-meta' );
	register_block_type( __DIR__ . '/build/packages-display' );
	register_block_type( __DIR__ . '/build/related-packages' );
	register_block_type( __DIR__ . '/build/site-footer-meta' );
	register_block_type( __DIR__ . '/build/basic-content' );
	register_block_type( __DIR__ . '/build/read-more' );
	register_block_type( __DIR__ . '/build/value-pillars' );
	register_block_type( __DIR__ . '/build/value-pillar' );
	register_block_type( __DIR__ . '/build/split-content' );
	register_block_type( __DIR__ . '/build/editorial-feature' );
	register_block_type( __DIR__ . '/build/editorial-feature-slide' );
	register_block_type( __DIR__ . '/build/testimonial-carousel' );
	register_block_type( __DIR__ . '/build/testimonial-carousel-slide' );
	register_block_type( __DIR__ . '/build/feature-carousel' );
	register_block_type( __DIR__ . '/build/feature-carousel-slide' );
	register_block_type( __DIR__ . '/build/two-up-carousel' );
	register_block_type( __DIR__ . '/build/two-up-carousel-slide' );
	register_block_type( __DIR__ . '/build/card-carousel' );
	register_block_type( __DIR__ . '/build/card-carousel-slide' );
	register_block_type( __DIR__ . '/build/card-grid' );
	register_block_type( __DIR__ . '/build/card-grid-card' );
	register_block_type( __DIR__ . '/build/faq' );
	register_block_type( __DIR__ . '/build/faq-item' );
	register_block_type( __DIR__ . '/build/landing-form' );
	register_block_type( __DIR__ . '/build/jotform-form' );
	register_block_type( __DIR__ . '/build/stack-tabs' );
	register_block_type( __DIR__ . '/build/stack-tab' );
	register_block_type( __DIR__ . '/build/stack-tab-item' );
	register_block_type( __DIR__ . '/build/site-alerts' );
	register_block_type( __DIR__ . '/build/villa-hero-search' );
	register_block_type( __DIR__ . '/build/villa-search-results' );
	register_block_type( __DIR__ . '/build/villa-availability-calendar' );
	register_block_type( __DIR__ . '/build/villa-bedroom-selector' );
	register_block_type( __DIR__ . '/build/villa-rates' );
	register_block_type( __DIR__ . '/build/villa-rate-row' );
	register_block_type( __DIR__ . '/build/villa-gallery-hero' );
	register_block_type( __DIR__ . '/build/villa-gallery-hero-media' );
	register_block_type( __DIR__ . '/build/villa-gallery-hero-content' );
	register_block_type( __DIR__ . '/build/villa-gallery-hero-slide' );
	register_block_type( __DIR__ . '/build/villa-gallery-carousel' );
	register_block_type( __DIR__ . '/build/villa-gallery-carousel-slide' );
	register_block_type( __DIR__ . '/build/villa-specs' );
	register_block_type( __DIR__ . '/build/villa-spec-item' );
}
add_action( 'init', 'gutenberg_lab_blocks_register_blocks' );
