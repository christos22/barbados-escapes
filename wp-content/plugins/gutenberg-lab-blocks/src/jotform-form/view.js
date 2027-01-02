/**
 * Jotform form: show the thank you message after sending.
 *
 * The frame loads once with the page and again after the guest sends the form.
 * Jotform's stock embed code jumps to the very top of the page each time, which
 * hides the message below the hero. Skip the first load, then scroll to the box.
 */
document.querySelectorAll( '.vvm-jotform' ).forEach( ( box ) => {
	const frame = box.querySelector( '.vvm-jotform__frame' );
	let pageLoaded = document.readyState === 'complete';

	window.addEventListener( 'load', () => {
		// After this turn, so the frame's own first load isn't counted.
		setTimeout( () => {
			pageLoaded = true;
		} );
	} );

	frame?.addEventListener( 'load', () => {
		if ( pageLoaded ) {
			box.scrollIntoView( { block: 'start' } );
		}
	} );
} );
