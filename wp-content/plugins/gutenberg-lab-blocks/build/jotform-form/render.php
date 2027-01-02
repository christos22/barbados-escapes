<?php
/**
 * Server rendering for the Jotform Form block.
 *
 * The page stores only the form number, so nothing is lost when an editor
 * without the "unfiltered HTML" permission saves. The iframe and Jotform's own
 * resize script are added here.
 *
 * @package GutenbergLabBlocks
 */

$form_id = (string) ( $attributes['formId'] ?? '' );

if ( ! preg_match( '/^\d{10,20}$/', $form_id ) ) {
	return;
}

$form_title = trim( (string) ( $attributes['formTitle'] ?? '' ) );
$form_title = '' !== $form_title ? $form_title : __( 'Guest form', 'gutenberg-lab-blocks' );
$frame_id   = 'JotFormIFrame-' . $form_id;
$form_url   = 'https://form.jotform.com/' . $form_id;

// Jotform's script listens for height messages from the form, so the frame
// always fits its content on phones and desktop. Loaded only with this block.
wp_enqueue_script( 'jotform-embed-handler', 'https://cdn.jotfor.ms/s/umd/latest/for-form-embed-handler.js', array(), null, array( 'in_footer' => true ) ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
wp_add_inline_script(
	'jotform-embed-handler',
	sprintf(
		'window.jotformEmbedHandler && window.jotformEmbedHandler(%s, "https://form.jotform.com/");',
		wp_json_encode( "iframe[id='" . $frame_id . "']" )
	)
);
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'vvm-jotform' ) ); ?>>
	<iframe
		id="<?php echo esc_attr( $frame_id ); ?>"
		class="vvm-jotform__frame"
		title="<?php echo esc_attr( $form_title ); ?>"
		src="<?php echo esc_url( $form_url ); ?>"
		allow="geolocation; microphone; camera; fullscreen"
		scrolling="no"
	></iframe>
	<noscript>
		<p><a href="<?php echo esc_url( $form_url ); ?>"><?php esc_html_e( 'Open the form', 'gutenberg-lab-blocks' ); ?></a></p>
	</noscript>
</div>
