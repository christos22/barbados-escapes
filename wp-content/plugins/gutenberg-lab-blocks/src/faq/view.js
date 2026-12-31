/**
 * Good to know: slide each answer open and closed.
 *
 * The items are plain <details> elements, so they still work without this
 * script. Here a click on the question animates the answer's height instead
 * of letting the browser show or hide it at once.
 */
const DURATION = 320;
const EASING = 'cubic-bezier(0.22, 1, 0.36, 1)';

function setUp( item ) {
	const summary = item.querySelector( ':scope > .vvm-faq__question' );
	const answer = item.querySelector( ':scope > .vvm-faq__answer' );

	if ( ! summary || ! answer || ! answer.animate ) {
		return;
	}

	let animation = null;

	const slide = ( from, to, onFinish ) => {
		if ( animation ) {
			animation.cancel();
		}
		animation = answer.animate(
			[ { height: `${ from }px` }, { height: `${ to }px` } ],
			{ duration: DURATION, easing: EASING }
		);
		animation.onfinish = () => {
			animation = null;
			onFinish();
		};
	};

	summary.addEventListener( 'click', ( event ) => {
		if (
			window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches
		) {
			return;
		}

		event.preventDefault();

		// Start from where the answer is now, even mid-slide. A closed item's
		// answer can still report its old size, so count that as 0.
		const current = item.open
			? answer.getBoundingClientRect().height
			: 0;

		if ( item.open && ! item.classList.contains( 'is-closing' ) ) {
			item.classList.add( 'is-closing' );
			slide( current, 0, () => {
				item.open = false;
				item.classList.remove( 'is-closing' );
			} );
			return;
		}

		item.classList.remove( 'is-closing' );
		item.open = true;
		slide( current, answer.scrollHeight, () => {} );
	} );
}

function init() {
	document.querySelectorAll( '.vvm-faq__item' ).forEach( setUp );
}

if ( document.readyState === 'loading' ) {
	document.addEventListener( 'DOMContentLoaded', init );
} else {
	init();
}
