<?php
/**
 * Creates the landing page enquiry forms in Contact Form 7.
 *
 * Forms are DB content, so this runs once per environment:
 *
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/landing-pages/setup-forms.php          # dry run
 *   wp eval-file wp-content/plugins/gutenberg-lab-blocks/tools/landing-pages/setup-forms.php apply    # write
 *
 * Forms are matched by slug. A form that already exists is left alone, so the
 * team's later edits in Contact > Contact Forms are never overwritten. Pass
 * "update" with "apply" to rewrite the fields of existing forms on purpose.
 * Add one or more form slugs to touch only those forms:
 *
 *   wp eval-file .../setup-forms.php apply update retreat-enquiry
 *
 * Every form mails Natalie (natalie@barbadosescapes.com): the retreat form
 * since 17 Dec, the guest, trade and owner forms since 31 Dec 2026 (Christos).
 * Change a recipient in the form's Mail tab.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

if ( ! class_exists( 'WPCF7_ContactForm' ) ) {
	WP_CLI::error( 'Contact Form 7 is not active.' );
}

$cli_args = (array) ( $args ?? array() );
$apply    = in_array( 'apply', $cli_args, true );
$update   = in_array( 'update', $cli_args, true );
$prefix   = $apply ? '' : '[dry run] ';

/**
 * Wraps one field in the two-column layout used by the Contact page form.
 *
 * @param string $label Visible label.
 * @param string $tag   CF7 form tag.
 * @param bool   $wide  Span both columns.
 * @return string
 */
$field = static function ( $label, $tag, $wide = false ) {
	return sprintf(
		"<p%s><label>%s\n    %s</label></p>\n",
		$wide ? ' class="vvm-contact-form__wide"' : '',
		$label,
		$tag
	);
};

$submit = static function ( $label ) {
	return sprintf( "<div class=\"vvm-contact-form__actions vvm-contact-form__wide\">[submit class:vvm-contact-form__submit \"%s\"]</div>\n", $label );
};

$common_start = $field( 'Name', '[text* your-name autocomplete:name]' );
$email        = $field( 'Email', '[email* your-email autocomplete:email]' );
$phone        = $field( 'Phone or WhatsApp', '[tel your-phone autocomplete:tel]' );
$dates        = $field( 'Preferred dates', '[text preferred-dates placeholder "Or \'flexible\'"]' );
$guests       = $field( 'Number of guests', '[number guests min:1 max:60]' );
$message      = $field( 'Anything else we should know', '[textarea your-message]', true );

// Retreats form dropdowns, from Natalie's final design (Google Doc, 19 Dec 2026).
// Budget is per person per night, before tax.
$retreat_budget_ranges = array( 'Under $200', '$200 to $300', '$300 to $500', '$500 to $800', '$800 to $1,200', '$1,200+', 'Not sure yet' );
$retreat_nights        = array( '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15+', 'Not sure yet' );
$retreat_bedrooms      = array( '4', '5', '6', '7', '8+' );

$forms = array(
	'landing-guest-enquiry'  => array(
		'title'   => 'Landing page: guest enquiry',
		'subject' => 'Guest enquiry from [_post_title]',
		'recipient' => 'natalie@barbadosescapes.com',
		'fields'  => $common_start . $email . $phone . $dates . $guests . $message . $submit( 'Send enquiry' ),
	),
	'landing-trade-enquiry'  => array(
		'title'   => 'Landing page: trade enquiry',
		'subject' => 'Trade enquiry from [_post_title]',
		'recipient' => 'natalie@barbadosescapes.com',
		'fields'  => $common_start
			. $field( 'Company', '[text* company autocomplete:organization]' )
			. $email . $phone . $dates . $guests . $message . $submit( 'Send enquiry' ),
	),
	'landing-owner-enquiry'  => array(
		'title'   => 'Landing page: villa owner enquiry',
		'subject' => 'Villa owner enquiry from [_post_title]',
		'recipient' => 'natalie@barbadosescapes.com',
		'fields'  => $common_start . $email . $phone
			. $field( 'Villa name and location', '[text* villa-name]' )
			. $field( 'Bedrooms', '[number bedrooms min:1 max:30]' )
			. $message . $submit( 'Send enquiry' ),
	),
	// The retreats page form: the trade form plus Natalie's extra fields
	// (Retreats landing page doc, section 9), in her order.
	'retreat-enquiry'        => array(
		'title'     => 'Retreats: plan your retreat',
		'subject'   => 'Retreat enquiry from [your-name]',
		'recipient' => 'natalie@barbadosescapes.com',
		'fields'  => $common_start
			. $field( 'Company or retreat name', '[text company autocomplete:organization]' )
			. $email . $phone
			. $field( 'Type of retreat', '[select retreat-type "Yoga" "Wellness" "Workshop or company offsite" "Other"]' )
			. $dates
			// Final design order: nights beside guests, then bedrooms beside budget.
			. $field( 'Number of nights', '[select nights include_blank "' . implode( '" "', $retreat_nights ) . '"]' )
			. $guests
			. $field( 'Number of bedrooms', '[select bedrooms include_blank "' . implode( '" "', $retreat_bedrooms ) . '"]' )
			// 30 Dec: a short label so it fits one line like "Number of bedrooms",
			// with the currency note in the first option. first_as_label sends
			// nothing unless the guest picks a range.
			. $field( 'Budget per person per night', '[select budget-per-night first_as_label "Choose a range (USD, before tax)" "' . implode( '" "', $retreat_budget_ranges ) . '"]' )
			. $message . $submit( 'Send enquiry' ),
	),
);

// Form slugs named on the command line limit the run to those forms.
$only = array_values( array_intersect( $cli_args, array_keys( $forms ) ) );
if ( $only ) {
	$forms = array_intersect_key( $forms, array_flip( $only ) );
}

foreach ( $forms as $slug => $form ) {
	$existing = get_posts(
		array(
			'post_type'      => 'wpcf7_contact_form',
			'name'           => $slug,
			'post_status'    => 'any',
			'posts_per_page' => 1,
		)
	);

	if ( $existing && ! $update ) {
		WP_CLI::log( "Keep \"{$form['title']}\" ({$slug}, #{$existing[0]->ID}): already exists" );
		continue;
	}

	WP_CLI::log( sprintf( '%s%s "%s" (%s)', $prefix, $existing ? 'Update' : 'Create', $form['title'], $slug ) );

	if ( ! $apply ) {
		continue;
	}

	$contact_form = $existing
		? WPCF7_ContactForm::get_instance( $existing[0]->ID )
		: WPCF7_ContactForm::get_template( array( 'title' => $form['title'] ) );

	$mail            = $contact_form->prop( 'mail' );
	$mail['subject'] = $form['subject'];
	if ( ! empty( $form['recipient'] ) ) {
		$mail['recipient'] = $form['recipient'];
	}
	// One line per field, in form order, read from the labels above.
	preg_match_all( '/<label>(.*?)\n\s*\[\w+\*? ([\w-]+)/', $form['fields'], $pairs, PREG_SET_ORDER );
	$lines = array_map(
		static function ( $pair ) {
			return "{$pair[1]}: [{$pair[2]}]";
		},
		$pairs
	);
	$mail['body'] = implode( "\n", $lines ) . "\n\n--\nSent from [_post_title] ([_post_url])";
	$mail['additional_headers'] = 'Reply-To: [your-email]';

	$contact_form->set_title( $form['title'] );
	$contact_form->set_properties(
		array(
			'form' => '<div class="vvm-contact-form__fields">' . "\n" . $form['fields'] . '</div>',
			'mail' => $mail,
		)
	);
	$form_id = $contact_form->save();

	if ( ! $form_id ) {
		WP_CLI::error( "Could not save {$slug}." );
	}

	// CF7 names new forms after their title; set our stable slug.
	wp_update_post(
		array(
			'ID'        => $form_id,
			'post_name' => $slug,
		)
	);
	WP_CLI::log( "  Saved #{$form_id}" );
}

WP_CLI::success( $apply ? 'Forms set up.' : 'Dry run finished. Run again with "apply" to write.' );
