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
 *   hero        headline, subline, button_label, button_anchor,
 *               secondary_label, secondary_anchor, image
 *   intro       paragraphs[], link_label, link_anchor
 *   features    [ label, heading, paragraphs[], link_label, link_anchor, image ]...
 *   villas      label, heading, line, anchor, taxonomy, term, order, enquiry_url
 *   experiences label, heading, tiles[ title, text, image ], line,
 *               line_button_label, line_button_anchor
 *   quote       headline, quote, name, image, image_link
 *   team        label, heading, paragraphs[], image
 *   faq         heading, line, items[ question, answer ]
 *   form        anchor, label, heading, line, steps[ title, text ],
 *               contact_html, form_slug
 *   mobile_bar  [ label, url ]... (phones only, fixed to the bottom)
 *
 * Anchors and links take a bare anchor name ("plan-your-retreat") or a URL.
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
 * The small gold capitals label above a heading (the Collections "h4" label).
 *
 * @param string $text  Label text (plain).
 * @param string $align Optional text alignment.
 * @return string
 */
function gutenberg_lab_blocks_landing_label( $text, $align = '' ) {
	$attrs = array(
		'level'     => 4,
		'textColor' => 'gold',
		'className' => 'h4 vvm-landing-label',
	);
	$class = 'wp-block-heading';

	if ( $align ) {
		$attrs['textAlign'] = $align;
		$class             .= ' has-text-align-' . $align;
	}

	return gutenberg_lab_blocks_landing_block(
		'heading',
		$attrs,
		sprintf( '<h4 class="%1$s h4 vvm-landing-label has-gold-color has-text-color">%2$s</h4>', esc_attr( $class ), esc_html( $text ) )
	);
}

/**
 * A row of buttons. Each button: label, url, style (a block style slug such as
 * "outline", "vvm-link-primary"; empty for the default gold button).
 *
 * @param array<int, array<string, string>> $buttons Buttons.
 * @param string                            $class   Optional class on the row.
 * @return string
 */
function gutenberg_lab_blocks_landing_buttons( $buttons, $class = '' ) {
	$inner = '';

	foreach ( $buttons as $button ) {
		if ( empty( $button['label'] ) ) {
			continue;
		}

		$style = $button['style'] ?? '';
		$attrs = $style ? array( 'className' => 'is-style-' . $style ) : array();
		$inner .= gutenberg_lab_blocks_landing_block(
			'button',
			$attrs,
			sprintf(
				'<div class="wp-block-button%1$s"><a class="wp-block-button__link wp-element-button" href="%2$s">%3$s</a></div>',
				$style ? ' is-style-' . esc_attr( $style ) : '',
				esc_url( $button['url'] ?? '#' ),
				esc_html( $button['label'] )
			)
		);
	}

	if ( '' === $inner ) {
		return '';
	}

	return gutenberg_lab_blocks_landing_block(
		'buttons',
		$class ? array( 'className' => $class ) : array(),
		'<div class="wp-block-buttons' . ( $class ? ' ' . esc_attr( $class ) : '' ) . '">' . $inner . '</div>'
	);
}

/**
 * A core group (div) with a class, holding inner blocks.
 *
 * @param string $class_name Class.
 * @param string $inner      Inner blocks.
 * @return string
 */
function gutenberg_lab_blocks_landing_group( $class_name, $inner ) {
	return gutenberg_lab_blocks_landing_block(
		'group',
		array(
			'className' => $class_name,
			'layout'    => array( 'type' => 'default' ),
		),
		'<div class="wp-block-group ' . esc_attr( $class_name ) . '">' . $inner . '</div>'
	);
}

/**
 * Core columns: one entry per column, each an array( class, inner ).
 *
 * @param string                     $class_name Class on the columns block.
 * @param array<int, array{0:string,1:string}> $columns Columns.
 * @return string
 */
function gutenberg_lab_blocks_landing_columns( $class_name, $columns ) {
	$inner = '';

	foreach ( $columns as $column ) {
		$inner .= gutenberg_lab_blocks_landing_block(
			'column',
			array( 'className' => $column[0] ),
			'<div class="wp-block-column ' . esc_attr( $column[0] ) . '">' . $column[1] . '</div>'
		);
	}

	return gutenberg_lab_blocks_landing_block(
		'columns',
		array( 'className' => $class_name ),
		'<div class="wp-block-columns ' . esc_attr( $class_name ) . '">' . $inner . '</div>'
	);
}

/**
 * "#anchor" for a bare anchor name, or the value as given for a full URL.
 *
 * @param string $target Anchor name or URL.
 * @return string
 */
function gutenberg_lab_blocks_landing_href( $target ) {
	$target = (string) $target;

	return preg_match( '~^(#|/|https?:|tel:|mailto:)~', $target ) ? $target : '#' . $target;
}

/**
 * Builds the full page markup.
 *
 * Layout follows Natalie's 28 Dec 2026 design: Collections-style feature
 * blocks, a dark villa slider, caption-card tiles, 50/50 photo sections and a
 * form with a side panel.
 *
 * @param array<string, mixed> $content See the file header.
 * @return string
 */
function gutenberg_lab_blocks_get_landing_page_markup( $content ) {
	$markup = '';

	// 1. Hero: the site's Media Panel shell, a gold button and an outline one.
	if ( ! empty( $content['hero'] ) ) {
		$hero  = $content['hero'];
		$inner = gutenberg_lab_blocks_landing_heading( $hero['headline'], 1 );
		$inner .= gutenberg_lab_blocks_landing_paragraph( esc_html( $hero['subline'] ) );
		$inner .= gutenberg_lab_blocks_landing_buttons(
			array(
				array(
					'label' => $hero['button_label'] ?? '',
					'url'   => gutenberg_lab_blocks_landing_href( $hero['button_anchor'] ?? 'enquire' ),
				),
				array(
					'label' => $hero['secondary_label'] ?? '',
					'url'   => gutenberg_lab_blocks_landing_href( $hero['secondary_anchor'] ?? '' ),
					'style' => 'outline',
				),
			),
			'vvm-landing-hero__buttons'
		);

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

	// 2. Intro: the opening statement on the left under a short gold line, and
	// the paragraph on the right after a thin gold line, with a link under it.
	if ( ! empty( $content['intro'] ) ) {
		$intro      = $content['intro'];
		$paragraphs = (array) $intro['paragraphs'];
		$lead       = array_shift( $paragraphs );
		$left       = gutenberg_lab_blocks_landing_gold_rule();
		$left      .= gutenberg_lab_blocks_landing_block(
			'paragraph',
			array( 'className' => 'vvm-landing-intro__lead' ),
			'<p class="vvm-landing-intro__lead">' . esc_html( $lead ) . '</p>'
		);
		$right      = gutenberg_lab_blocks_landing_paragraphs( $paragraphs );

		if ( ! empty( $intro['link_label'] ) ) {
			$right .= gutenberg_lab_blocks_landing_buttons(
				array(
					array(
						'label' => $intro['link_label'],
						'url'   => gutenberg_lab_blocks_landing_href( $intro['link_anchor'] ?? 'enquire' ),
						'style' => 'vvm-link-primary',
					),
				)
			);
		}

		$markup .= gutenberg_lab_blocks_landing_section(
			'vvm-landing-intro',
			gutenberg_lab_blocks_landing_columns(
				'vvm-landing-intro__columns',
				array(
					array( 'vvm-landing-intro__statement', $left ),
					array( 'vvm-landing-intro__body', $right ),
				)
			),
			array( 'backgroundColor' => 'ivory' )
		);
	}

	// 3. Feature blocks: the Collections "feature" layout (photo edge to edge,
	// white text box on cream, gold band between blocks), photo side alternating.
	if ( ! empty( $content['features'] ) ) {
		$features = '';
		foreach ( array_values( $content['features'] ) as $index => $feature ) {
			$inner = ! empty( $feature['label'] ) ? gutenberg_lab_blocks_landing_label( $feature['label'] ) : '';
			$inner .= gutenberg_lab_blocks_landing_heading( $feature['heading'], 2 );
			$inner .= gutenberg_lab_blocks_landing_paragraphs( $feature['paragraphs'] );

			if ( ! empty( $feature['link_label'] ) ) {
				$inner .= gutenberg_lab_blocks_landing_buttons(
					array(
						array(
							'label' => $feature['link_label'],
							'url'   => gutenberg_lab_blocks_landing_href( $feature['link_anchor'] ?? '' ),
							'style' => 'vvm-link-primary',
						),
					)
				);
			}

			$features .= gutenberg_lab_blocks_landing_block(
				'gutenberg-lab-blocks/split-content',
				array(
					'className'            => 'vvm-landing-feature',
					'layoutStyle'          => 'feature',
					'mediaPositionDesktop' => 0 === $index % 2 ? 'left' : 'right',
					'mediaOnEdge'          => true,
				) + gutenberg_lab_blocks_landing_image_attrs( $feature['image'] ?? null ),
				$inner
			);
		}

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-features', $features );
	}

	// 4. Villas by tag on the dark green band: label, heading and line on the
	// left, arrows top right, every villa with the tag, highest price first.
	if ( ! empty( $content['villas'] ) ) {
		$villas = $content['villas'];
		$inner  = ! empty( $villas['label'] ) ? gutenberg_lab_blocks_landing_label( $villas['label'] ) : '';
		$inner .= gutenberg_lab_blocks_landing_heading( $villas['heading'], 2 );
		$inner .= gutenberg_lab_blocks_landing_paragraph( esc_html( $villas['line'] ) );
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

		$extra = array(
			'backgroundColor' => 'dark-green',
			'textColor'       => 'white',
		);
		if ( ! empty( $villas['anchor'] ) ) {
			$extra['anchor'] = $villas['anchor'];
		}

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-villas', $inner, $extra );
	}

	// 5. Experiences: portrait photo tiles with white caption cards over their
	// bottom edge, then a green band with a button.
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

		$inner  = ! empty( $experiences['label'] ) ? gutenberg_lab_blocks_landing_label( $experiences['label'], 'center' ) : '';
		$inner .= gutenberg_lab_blocks_landing_heading( $experiences['heading'], 2, 'center' );
		$inner .= gutenberg_lab_blocks_landing_block(
			'gutenberg-lab-blocks/card-grid',
			array(
				'className'  => 'vvm-landing-tiles',
				'columns'    => '4',
				'mediaRatio' => 'portrait',
			),
			$cards
		);

		if ( ! empty( $experiences['line'] ) ) {
			$band = gutenberg_lab_blocks_landing_block(
				'paragraph',
				array( 'className' => 'vvm-landing-band__text' ),
				'<p class="vvm-landing-band__text">' . esc_html( $experiences['line'] ) . '</p>'
			);
			$band .= gutenberg_lab_blocks_landing_buttons(
				array(
					array(
						'label' => $experiences['line_button_label'] ?? '',
						'url'   => gutenberg_lab_blocks_landing_href( $experiences['line_button_anchor'] ?? 'enquire' ),
					),
				)
			);
			$inner .= gutenberg_lab_blocks_landing_group( 'vvm-landing-band', $band );
		}

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-experiences', $inner, array( 'backgroundColor' => 'ivory' ) );
	}

	// 6. Testimonial: five gold stars, headline, words and name on cream on the
	// left; the photo fills the right half, linked to the villa. On phones the
	// photo sits below.
	if ( ! empty( $content['quote'] ) ) {
		$quote = $content['quote'];
		$inner = gutenberg_lab_blocks_landing_block(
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

	// 7. Who you'll work with: portrait filling the left half, text on the
	// dark green band on the right.
	if ( ! empty( $content['team'] ) ) {
		$team   = $content['team'];
		$inner  = ! empty( $team['label'] ) ? gutenberg_lab_blocks_landing_label( $team['label'] ) : '';
		$inner .= gutenberg_lab_blocks_landing_heading( $team['heading'], 2 );
		$inner .= gutenberg_lab_blocks_landing_paragraphs( $team['paragraphs'] );

		$markup .= gutenberg_lab_blocks_landing_section(
			'vvm-landing-team',
			gutenberg_lab_blocks_landing_block(
				'gutenberg-lab-blocks/split-content',
				array(
					'className'            => 'vvm-landing-team__split',
					'mediaPositionDesktop' => 'left',
					'mediaOnEdge'          => true,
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

	// 8. Good to know: a white box with a gold line on top, questions and
	// answers inside, with FAQ schema from the same text.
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

		$box  = gutenberg_lab_blocks_landing_heading( $faq['heading'], 2, 'center' );
		$box .= ! empty( $faq['line'] ) ? gutenberg_lab_blocks_landing_paragraph( esc_html( $faq['line'] ), 'center' ) : '';
		$box .= gutenberg_lab_blocks_landing_block( 'gutenberg-lab-blocks/faq', array(), $items );

		$markup .= gutenberg_lab_blocks_landing_section( 'vvm-landing-faq', gutenberg_lab_blocks_landing_group( 'vvm-landing-faq__box', $box ), array( 'backgroundColor' => 'ivory' ) );
	}

	// 9. Enquiry form in a white box, with a green panel on the left: label,
	// heading, line, numbered steps and a phone line. The form is picked by
	// slug so the page works on every environment.
	if ( ! empty( $content['form'] ) ) {
		$form  = $content['form'];
		$panel = ! empty( $form['label'] ) ? gutenberg_lab_blocks_landing_label( $form['label'] ) : '';
		$panel .= gutenberg_lab_blocks_landing_heading( $form['heading'], 2 );
		$panel .= gutenberg_lab_blocks_landing_paragraph( esc_html( $form['line'] ) );

		if ( ! empty( $form['steps'] ) ) {
			$steps = '';
			foreach ( $form['steps'] as $step ) {
				$steps .= gutenberg_lab_blocks_landing_block(
					'list-item',
					array(),
					'<li><strong>' . esc_html( $step['title'] ) . '</strong> ' . esc_html( $step['text'] ) . '</li>'
				);
			}
			$panel .= gutenberg_lab_blocks_landing_block(
				'list',
				array(
					'ordered'   => true,
					'className' => 'vvm-landing-steps',
				),
				'<ol class="wp-block-list vvm-landing-steps">' . $steps . '</ol>'
			);
		}

		if ( ! empty( $form['contact_html'] ) ) {
			$panel .= gutenberg_lab_blocks_landing_block(
				'paragraph',
				array( 'className' => 'vvm-landing-form__contact' ),
				'<p class="vvm-landing-form__contact">' . $form['contact_html'] . '</p>'
			);
		}

		$form_column = gutenberg_lab_blocks_landing_block(
			'gutenberg-lab-blocks/landing-form',
			array( 'formSlug' => $form['form_slug'] ?? '' )
		);

		$markup .= gutenberg_lab_blocks_landing_section(
			'vvm-landing-form',
			gutenberg_lab_blocks_landing_columns(
				'vvm-landing-form__box',
				array(
					array( 'vvm-landing-form__panel', $panel ),
					array( 'vvm-landing-form__fields', $form_column ),
				)
			),
			array(
				'anchor'          => $form['anchor'] ?? 'enquire',
				'backgroundColor' => 'light-gold',
			)
		);
	}

	// Phones: a bar fixed to the bottom of the screen with two buttons.
	if ( ! empty( $content['mobile_bar'] ) ) {
		$buttons = array();
		foreach ( (array) $content['mobile_bar'] as $index => $button ) {
			$buttons[] = array(
				'label' => $button['label'] ?? '',
				'url'   => gutenberg_lab_blocks_landing_href( $button['url'] ?? '' ),
				'style' => 0 === $index ? '' : 'outline',
			);
		}
		$markup .= gutenberg_lab_blocks_landing_group( 'vvm-landing-mobile-bar', gutenberg_lab_blocks_landing_buttons( $buttons ) );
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
