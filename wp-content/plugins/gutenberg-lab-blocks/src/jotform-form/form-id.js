/**
 * Finds the Jotform form number in whatever the editor pasted: the full embed
 * code, the form's link, or the number on its own.
 *
 * Only the number is saved. WordPress strips <iframe> and <script> from pages
 * saved by users who can't post unfiltered HTML, but a number always survives;
 * render.php builds the iframe from it.
 *
 * @param {string} value Pasted text.
 * @return {string} Form number, or an empty string.
 */
export function getFormId( value ) {
	const text = String( value || '' ).trim();

	if ( /^\d{10,20}$/.test( text ) ) {
		return text;
	}

	const match = text.match( /jotform\.com\/(?:[a-z]+\/)*(\d{10,20})/i );

	return match ? match[ 1 ] : '';
}
