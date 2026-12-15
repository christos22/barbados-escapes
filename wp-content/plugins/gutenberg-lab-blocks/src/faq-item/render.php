<?php
/**
 * Server rendering for one FAQ item.
 *
 * Uses <details>/<summary>, so the answers open and close without JavaScript
 * and stay readable to screen readers and search engines.
 *
 * @package GutenbergLabBlocks
 */

$question = trim( wp_strip_all_tags( (string) ( $attributes['question'] ?? '' ) ) );
$answer   = trim( (string) ( $attributes['answer'] ?? '' ) );

if ( '' === $question || '' === $answer ) {
	return;
}

$allowed_answer_html = array(
	'a'      => array( 'href' => true, 'target' => true, 'rel' => true ),
	'strong' => array(),
	'em'     => array(),
	'br'     => array(),
);
?>
<details <?php echo get_block_wrapper_attributes( array( 'class' => 'vvm-faq__item' ) ); ?>>
	<summary class="vvm-faq__question"><?php echo esc_html( html_entity_decode( $question, ENT_QUOTES, 'UTF-8' ) ); ?></summary>
	<div class="vvm-faq__answer"><p><?php echo wp_kses( $answer, $allowed_answer_html ); ?></p></div>
</details>
