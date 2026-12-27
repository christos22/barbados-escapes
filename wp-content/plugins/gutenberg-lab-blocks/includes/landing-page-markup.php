<?php
/**
 * Builds landing page block markup from a plain content array.
 *
 * One builder feeds both the "Landing page" starter pattern (placeholder text)
 * and the setup script for a real page (the client's text), so every landing
 * page starts from the same section structure. After that the page is normal
 * Gutenberg content: editors change, reorder or hide sections in the editor.
 *
 * Content array keys (each section is optional; leave one out to skip it):
 *   hero        headline, subline, button_label, button_anchor, image
 *   intro       paragraphs[]
 *   features    [ heading, paragraphs[], image ]...
 *   villas      heading, line, taxonomy, term, order, enquiry_url
 *   experiences heading, tiles[ title, text, image ], line
 *   quote       headline, quote, name, image, image_link
 *   team        heading, paragraphs[], image
 *   faq         heading, items[ question, answer ]
 *   form        anchor, heading, line, form_slug
 *
 * "image" is optional everywhere: array( 'id' => attachment ID, 'url' => ...,
 * 'alt' => ... ). Without it the section's photo is picked in the editor.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Serializes one block comment + inner HTML.
 *
 * @param string               $name  Block name without the core/ prefix for core blocks.
 * @param array<string, mixed> $attrs Block attributes.
 * @param string               $inner Inner HTML, or '' for a self-closing block.
 * @return string
 */
function gutenberg_lab_blocks_landing_block( $name, $attrs = array(), $inner = null ) {
	$json = $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) : '';

	if ( null === $inner ) {
		return "<!-- wp:{$name}{$json} /-->\n";
	}

	return "<!-- wp:{$name}{$json} -->\n{$inner}\n<!-- /wp:{$name} -->\n";
}

/**
 * A core paragraph.
 *
 * @param string $html Paragraph HTML (already escaped).
 * @param string $align Optional text alignment.
 * @return string
 */
function gutenberg_lab_blocks_landing_paragraph( $html, $align = '' ) {
	$attrs = $align ? array( 'align' => $align ) : array();
	$class = $align ? ' class="has-text-align-' . esc_attr( $align ) . '"' : '';

	return gutenberg_lab_blocks_landing_block( 'paragraph', $attrs, "<p{$class}>{$html}</p>" );
}

/**
 * A core heading.
 *
 * @param string $text  Heading text (plain).
 * @param int    $level Heading level.
 * @param string $align Optional text alignment.
 * @return string
 */
function gutenberg_lab_blocks_landing_heading( $text, $level = 2, $align = '' ) {
	$attrs = array();
	$class = 'wp-block-heading';

	if ( 2 !== $level ) {
		$attrs['level'] = $level;
	}
	if ( $align ) {
		$attrs['textAlign'] = $align;
		$class             .= ' has-text-align-' . $align;
	}

	return gutenberg_lab_blocks_landing_block(
		'heading',
		$attrs,
		sprintf( '<h%1$d class="%2$s">%3$s</h%1$d>', $level, esc_attr( $class ), esc_html( $text ) )
	);
}

/**
 * The short gold line the client's mock puts above headings (theme style).
 *
 * @return string
 */
function gutenberg_lab_blocks_landing_gold_rule() {
	return gutenberg_lab_blocks_landing_block(
		'separator',
		array( 'className' => 'vvm-short-gold-divider' ),
		'<hr class="wp-block-separator has-alpha-channel-opacity vvm-short-gold-divider"/>'
	);
}

/**
 * A core group used as a section wrapper.
 *
 * @param string               $class_name Section class.
 * @param string               $inner      Inner blocks markup.
 * @param array<string, mixed> $extra      Extra attributes (anchor, colors).
 * @return string
 */
function gutenberg_lab_blocks_landing_section( $class_name, $inner, $extra = array() ) {
	$attrs = array_merge(
		array(
			'tagName'   => 'section',
			'className' => 'vvm-landing-section ' . $class_name,
		),
		$extra,
		array( 'layout' => array( 'type' => 'constrained' ) )
	);

	$classes    = array( 'wp-block-group', 'vvm-landing-section', $class_name );
	$html_attrs = '';

	// Coloured bands run edge to edge, like the mock-up.
	if ( ! empty( $extra['backgroundColor'] ) ) {
		$attrs['align'] = 'full';
		$classes[]      = 'alignfull';
	}

	if ( ! empty( $extra['backgroundColor'] ) ) {
		$classes[] = 'has-' . $extra['backgroundColor'] . '-background-color';
		$classes[] = 'has-background';
	}
	if ( ! empty( $extra['textColor'] ) ) {
		$classes[] = 'has-' . $extra['textColor'] . '-color';
		$classes[] = 'has-text-color';
	}
	if ( ! empty( $extra['anchor'] ) ) {
		$html_attrs .= ' id="' . esc_attr( $extra['anchor'] ) . '"';
	}

	return gutenberg_lab_blocks_landing_block(
		'group',
		$attrs,
		sprintf( '<section%1$s class="%2$s">%3$s</section>', $html_attrs, esc_attr( implode( ' ', $classes ) ), "\n" . $inner )
	);
}

/**
 * Paragraphs from a list of plain strings.
 *
 * @param string[] $paragraphs Plain text paragraphs.
 * @param string   $align      Optional alignment.
 * @return string
 */
function gutenberg_lab_blocks_landing_paragraphs( $paragraphs, $align = '' ) {
	$markup = '';
	foreach ( (array) $paragraphs as $paragraph ) {
		$markup .= gutenberg_lab_blocks_landing_paragraph( esc_html( $paragraph ), $align );
	}

	return $markup;
}

/**
 * Maps an optional section image to the imageId / imageUrl / imageAlt
 * attributes that Media Panel, Split Content and Card Grid Card all share.
 *
 * @param array<string, mixed>|null $image id, url, alt.
 * @return array<string, mixed>
 */
function gutenberg_lab_blocks_landing_image_attrs( $image ) {
	if ( empty( $image['url'] ) ) {
		return array();
	}

	return array(
		'imageId'  => (int) ( $image['id'] ?? 0 ),
		'imageUrl' => (string) $image['url'],
		'imageAlt' => (string) ( $image['alt'] ?? '' ),
	);
}

/**
 * Builds the full page markup.
 *
 * @param array<string, mixed> $content See the file header.
 * @return string
 */
function gutenberg_lab_blocks_get_landing_page_markup( $content ) {
	$markup = '';

	// 1. Hero: the site's Media Panel shell, with the photo picked in the editor.
	if ( ! empty( $content['hero'] ) ) {
		$hero  = $content['hero'];
		$inner = gutenberg_lab_blocks_landing_heading( $hero['headline'], 1 );
		$inner .= gutenberg_lab_blocks_landing_paragraph( esc_html( $hero['subline'] ) );

		if ( ! empty( $hero['button_label'] ) ) {
			$inner .= gutenberg_lab_blocks_landing_block(
				'buttons',
				array(),
				'<div class="wp-block-buttons">' . gutenberg_lab_blocks_landing_block(
					'button',
					array(),
					sprintf(
						'<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#%1$s">%2$s</a></div>',
						esc_attr( $hero['button_anchor'] ?? 'enquire' ),
						esc_html( $hero['button_label'] )
					)
				) . '</div>'
			);
		}

		$markup .= gutenberg_lab_blocks_landing_block(
			'gutenberg-lab-blocks/media-panel',
			array(
				'align'           => 'full',
				'className'       => 'vvm-landing-hero',
				'mediaType'       => 'image',
				'darkOverlay'     => true,
				'containerHeight' => 'large',
				'contentPosition' => 'bottom-left',
				'contentWidth'    => 'lg',
			) + gutenberg_lab_blocks_landing_image_attrs( $hero['image'] ?? null ),
			$inner
		);
	}

	// 2. Intro: short gold line, then the opening paragraphs. The gold wave
	// under it comes from the theme CSS (.vvm-landing-intro::after).
	if ( ! empty( $content['intro'] ) ) {
		$paragraphs = (array) $content['intro']['paragraphs'];
		$lead       = array_shift( $paragraphs );
		$inner      = gutenberg_lab_blocks_landing_gold_rule();
		$inner     .= gutenberg_lab_blocks_landing_block(
			'paragraph',
			array(
				'align'     => 'center',
				'className' => 'vvm-landing-intro__lead',
			),
			'<p class="has-text-align-center vvm-landing-intro__lead">' . esc_html( $lead ) . '</p>'
		);
		$inner .= gutenberg_lab_blocks_landing_paragraphs( $paragraphs, 'center' );

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-intro', $inner );
	}

	// 3. Feature blocks: Split Content, photo side alternating.
	if ( ! empty( $content['features'] ) ) {
		$features = '';
		foreach ( array_values( $content['features'] ) as $index => $feature ) {
			$inner  = gutenberg_lab_blocks_landing_gold_rule();
			$inner .= gutenberg_lab_blocks_landing_heading( $feature['heading'], 2 );
			$inner .= gutenberg_lab_blocks_landing_paragraphs( $feature['paragraphs'] );

			$features .= gutenberg_lab_blocks_landing_block(
				'gutenberg-lab-blocks/split-content',
				array(
					'className'            => 'vvm-landing-feature',
					'mediaPositionDesktop' => 0 === $index % 2 ? 'left' : 'right',
					'mediaOnEdge'          => false,
					'sectionHeight'        => 'small',
				) + gutenberg_lab_blocks_landing_image_attrs( $feature['image'] ?? null ),
				$inner
			);
		}

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-features', $features );
	}

	// 4. Villas by tag: every villa with the tag, highest price first.
	if ( ! empty( $content['villas'] ) ) {
		$villas = $content['villas'];
		$inner  = gutenberg_lab_blocks_landing_heading( $villas['heading'], 2, 'center' );
		$inner .= gutenberg_lab_blocks_landing_paragraph( esc_html( $villas['line'] ), 'center' );
		$inner .= gutenberg_lab_blocks_landing_block(
			'gutenberg-lab-blocks/card-grid',
			array(
				'contentSource'        => 'villa-tag',
				'villaTaxonomy'        => $villas['taxonomy'] ?? 'villa_tag',
				'villaTerm'            => $villas['term'] ?? '',
				'villaOrder'           => $villas['order'] ?? 'price-desc',
				// Natalie's mock: no description, and Enquire beside Explore villa.
				'showVillaDescription' => false,
				'villaEnquiryUrl'      => $villas['enquiry_url'] ?? '',
				// The mock shows sleeps and bedrooms only.
				'showVillaBathrooms'   => (bool) ( $villas['show_bathrooms'] ?? false ),
				'columns'              => '4',
				'enableCarousel'       => true,
				'mediaRatio'           => 'landscape',
			),
			''
		);

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-villas', $inner, array( 'backgroundColor' => 'light-gold' ) );
	}

	// 5. Experiences: image tiles with a short line under each.
	if ( ! empty( $content['experiences'] ) ) {
		$experiences = $content['experiences'];
		$cards       = '';

		foreach ( $experiences['tiles'] as $tile ) {
			$card_inner = gutenberg_lab_blocks_landing_heading( $tile['title'], 3 ) . gutenberg_lab_blocks_landing_paragraph( esc_html( $tile['text'] ) );
			$card_attrs = gutenberg_lab_blocks_landing_image_attrs( $tile['image'] ?? null );
			// The card's save() writes the <img> into post content, so the saved
			// HTML must carry it too or the editor flags the block as invalid.
			$card_img = $card_attrs
				? sprintf( '<img class="vvm-card-grid__card-image" src="%1$s" alt="%2$s"/>', esc_url( $card_attrs['imageUrl'] ), esc_attr( $card_attrs['imageAlt'] ) )
				: '';
			$cards .= gutenberg_lab_blocks_landing_block(
				'gutenberg-lab-blocks/card-grid-card',
				$card_attrs,
				'<article class="wp-block-gutenberg-lab-blocks-card-grid-card vvm-card-grid__card"><div class="vvm-card-grid__card-media">' . $card_img . '</div><div class="vvm-card-grid__card-content">' . $card_inner . '</div></article>'
			);
		}

		$inner  = gutenberg_lab_blocks_landing_heading( $experiences['heading'], 2, 'center' );
		$inner .= gutenberg_lab_blocks_landing_block(
			'gutenberg-lab-blocks/card-grid',
			array(
				'className'  => 'vvm-landing-tiles',
				'columns'    => '4',
				'mediaRatio' => 'square',
			),
			$cards
		);

		if ( ! empty( $experiences['line'] ) ) {
			$inner .= gutenberg_lab_blocks_landing_block(
				'paragraph',
				array(
					'align'     => 'center',
					'className' => 'vvm-landing-note',
				),
				'<p class="has-text-align-center vvm-landing-note">' . esc_html( $experiences['line'] ) . '</p>'
			);
		}

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-experiences', $inner );
	}

	// 6. Testimonial: quote on the left (gold line, five gold stars, headline,
	// words, name) on a light band; photo on the right running the band's full
	// height out to the page edge, linked to the villa. On phones it sits below.
	if ( ! empty( $content['quote'] ) ) {
		$quote = $content['quote'];
		$inner = gutenberg_lab_blocks_landing_gold_rule();
		$inner .= gutenberg_lab_blocks_landing_block(
			'paragraph',
			array( 'className' => 'vvm-landing-quote__stars' ),
			'<p class="vvm-landing-quote__stars"><span aria-hidden="true">★★★★★</span><span class="screen-reader-text">' . esc_html__( 'Five stars', 'gutenberg-lab-blocks' ) . '</span></p>'
		);

		if ( ! empty( $quote['headline'] ) ) {
			$inner .= gutenberg_lab_blocks_landing_heading( $quote['headline'], 2 );
		}

		$inner .= gutenberg_lab_blocks_landing_paragraph( esc_html( $quote['quote'] ) );
		$inner .= gutenberg_lab_blocks_landing_block(
			'paragraph',
			array( 'className' => 'vvm-landing-quote__name' ),
			'<p class="vvm-landing-quote__name">' . esc_html( $quote['name'] ) . '</p>'
		);

		$split_attrs = array(
			'className'            => 'vvm-landing-quote__split',
			'mediaPositionDesktop' => 'right',
			'mediaPositionMobile'  => 'bottom',
			'mediaOnEdge'          => true,
			'sectionHeight'        => 'small',
		) + gutenberg_lab_blocks_landing_image_attrs( $quote['image'] ?? null );

		if ( ! empty( $quote['image_link'] ) ) {
			$split_attrs['mediaLink'] = (string) $quote['image_link'];
		}

		$markup .= gutenberg_lab_blocks_landing_section(
			'vvm-landing-quote',
			gutenberg_lab_blocks_landing_block( 'gutenberg-lab-blocks/split-content', $split_attrs, $inner ),
			array( 'backgroundColor' => 'ivory' )
		);
	}

	// 7. Who you'll work with: portrait beside text on the dark green band.
	if ( ! empty( $content['team'] ) ) {
		$team   = $content['team'];
		$inner  = gutenberg_lab_blocks_landing_heading( $team['heading'], 2 );
		$inner .= gutenberg_lab_blocks_landing_paragraphs( $team['paragraphs'] );

		$markup .= gutenberg_lab_blocks_landing_section(
			'vvm-landing-team',
			gutenberg_lab_blocks_landing_block(
				'gutenberg-lab-blocks/split-content',
				array(
					'className'            => 'vvm-landing-feature vvm-landing-team__split',
					'mediaPositionDesktop' => 'left',
					'mediaWidth'           => '25',
					'mediaOnEdge'          => false,
					'sectionHeight'        => 'small',
				) + gutenberg_lab_blocks_landing_image_attrs( $team['image'] ?? null ),
				$inner
			),
			array(
				'backgroundColor' => 'dark-green',
				'textColor'       => 'light-gold',
			)
		);
	}

	// 8. Good to know: questions and answers, with FAQ schema from the same text.
	if ( ! empty( $content['faq'] ) ) {
		$faq   = $content['faq'];
		$items = '';
		foreach ( $faq['items'] as $item ) {
			$items .= gutenberg_lab_blocks_landing_block(
				'gutenberg-lab-blocks/faq-item',
				array(
					'question' => $item['question'],
					'answer'   => esc_html( $item['answer'] ),
				)
			);
		}

		$inner  = gutenberg_lab_blocks_landing_heading( $faq['heading'], 2, 'center' );
		$inner .= gutenberg_lab_blocks_landing_block( 'gutenberg-lab-blocks/faq', array(), $items );

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-faq', $inner );
	}

	// 9. Enquiry form: picked by slug so the page works on every environment.
	if ( ! empty( $content['form'] ) ) {
		$form   = $content['form'];
		$inner  = gutenberg_lab_blocks_landing_heading( $form['heading'], 2, 'center' );
		$inner .= gutenberg_lab_blocks_landing_paragraph( esc_html( $form['line'] ), 'center' );
		$inner .= gutenberg_lab_blocks_landing_block(
			'gutenberg-lab-blocks/landing-form',
			array( 'formSlug' => $form['form_slug'] ?? '' )
		);

		$markup .= gutenberg_lab_blocks_landing_section(
			'vvm-landing-form',
			$inner,
			array(
				'anchor'          => $form['anchor'] ?? 'enquire',
				'backgroundColor' => 'light-gold',
			)
		);
	}

	return $markup;
}

/**
 * Placeholder text for the starter pattern: says what goes where.
 *
 * @return array<string, mixed>
 */
function gutenberg_lab_blocks_get_landing_page_placeholder_content() {
	return array(
		'hero'        => array(
			'headline'      => __( 'Page headline', 'gutenberg-lab-blocks' ),
			'subline'       => __( 'One or two lines that say who this page is for and what we do for them.', 'gutenberg-lab-blocks' ),
			'button_label'  => __( 'Enquire', 'gutenberg-lab-blocks' ),
			'button_anchor' => 'enquire',
		),
		'intro'       => array(
			'paragraphs' => array(
				__( 'Opening line in larger type.', 'gutenberg-lab-blocks' ),
				__( 'A short paragraph on what we handle and why it matters to this reader.', 'gutenberg-lab-blocks' ),
			),
		),
		'features'    => array(
			array(
				'heading'    => __( 'Feature heading', 'gutenberg-lab-blocks' ),
				'paragraphs' => array( __( 'Two or three sentences. Duplicate this block for more features; the photo side alternates.', 'gutenberg-lab-blocks' ) ),
			),
			array(
				'heading'    => __( 'Feature heading', 'gutenberg-lab-blocks' ),
				'paragraphs' => array( __( 'Two or three sentences.', 'gutenberg-lab-blocks' ) ),
			),
		),
		'villas'      => array(
			'heading'  => __( 'Villas we recommend', 'gutenberg-lab-blocks' ),
			'line'     => __( 'One line under the heading. Choose the villa tag in the grid settings.', 'gutenberg-lab-blocks' ),
			'taxonomy' => 'villa_tag',
			'term'     => '',
		),
		'experiences' => array(
			'heading' => __( 'Experiences', 'gutenberg-lab-blocks' ),
			'tiles'   => array_fill(
				0,
				4,
				array(
					'title' => __( 'Tile title', 'gutenberg-lab-blocks' ),
					'text'  => __( 'One short line.', 'gutenberg-lab-blocks' ),
				)
			),
			'line'    => __( 'Optional line under the tiles.', 'gutenberg-lab-blocks' ),
		),
		'quote'       => array(
			'headline' => __( '"Short headline from the review."', 'gutenberg-lab-blocks' ),
			'quote'    => __( 'The guest\'s words.', 'gutenberg-lab-blocks' ),
			'name'     => __( 'Name, trip type', 'gutenberg-lab-blocks' ),
		),
		'team'        => array(
			'heading'    => __( 'Who you\'ll work with', 'gutenberg-lab-blocks' ),
			'paragraphs' => array( __( 'A short introduction to the team.', 'gutenberg-lab-blocks' ) ),
		),
		'faq'         => array(
			'heading' => __( 'Good to know', 'gutenberg-lab-blocks' ),
			'items'   => array(
				array(
					'question' => __( 'Question?', 'gutenberg-lab-blocks' ),
					'answer'   => __( 'Answer. Add 3 to 7 questions; Google reads them as FAQ.', 'gutenberg-lab-blocks' ),
				),
				array(
					'question' => __( 'Question?', 'gutenberg-lab-blocks' ),
					'answer'   => __( 'Answer.', 'gutenberg-lab-blocks' ),
				),
				array(
					'question' => __( 'Question?', 'gutenberg-lab-blocks' ),
					'answer'   => __( 'Answer.', 'gutenberg-lab-blocks' ),
				),
			),
		),
		'form'        => array(
			'anchor'    => 'enquire',
			'heading'   => __( 'Enquire', 'gutenberg-lab-blocks' ),
			'line'      => __( 'One line inviting the enquiry.', 'gutenberg-lab-blocks' ),
			'form_slug' => 'landing-guest-enquiry',
		),
	);
}
