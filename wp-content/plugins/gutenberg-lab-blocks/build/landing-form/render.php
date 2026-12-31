<?php
/**
 * Server rendering for the Landing Enquiry Form block.
 *
 * Looks the Contact Form 7 form up by its slug and renders it through CF7's
 * own shortcode, so validation, mail and spam protection stay CF7's job.
 *
 * @package GutenbergLabBlocks
 */

$form_slug = sanitize_title( $attributes['formSlug'] ?? '' );

if ( '' === $form_slug || ! shortcode_exists( 'contact-form-7' ) ) {
	return;
}

$forms = get_posts(
	array(
		'post_type'      => 'wpcf7_contact_form',
		'name'           => $form_slug,
		'post_status'    => 'publish',
		'posts_per_page' => 1,
	)
);

if ( ! $forms ) {
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'vvm-landing-form-block' ) ); ?>>
	<?php echo do_shortcode( sprintf( '[contact-form-7 id="%d" html_class="vvm-contact-form vvm-landing-form"]', (int) $forms[0]->ID ) ); ?>
</div>
