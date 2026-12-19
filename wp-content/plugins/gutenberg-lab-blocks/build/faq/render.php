<?php
/**
 * Server rendering for the FAQ block: a plain wrapper around its items.
 *
 * The FAQPage schema is added in includes/landing-pages.php from the same item
 * attributes, so the visible answers and Google's copy can't drift apart.
 *
 * @package GutenbergLabBlocks
 */

if ( '' === trim( (string) $content ) ) {
	return;
}
?>
<div <?php echo get_block_wrapper_attributes( array( 'class' => 'vvm-faq' ) ); ?>>
	<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>
