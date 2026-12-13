<?php
/**
 * Outgoing villa calendars: one private iCal link per villa.
 *
 * Agents, Airbnb and Vrbo subscribe to this link. It merges every unavailable
 * night we already store (imported feeds, turnaround buffers and manual blocks)
 * so Natalie only ever hands out one link per villa.
 *
 * URL shape: /villa-calendar/{villa_id}-{token}.ics
 * The token is a random secret saved per villa, so links cannot be guessed.
 *
 * @package GutenbergLabBlocks
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_META = '_gutenberg_lab_villa_calendar_token';
const GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_QUERY_VAR  = 'gblb_villa_calendar';
const GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_VAR  = 'gblb_villa_calendar_token';

// How far back the export reaches. Past stays are useless to other platforms,
// but a short tail keeps a stay that is in progress whole.
const GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_PAST_DAYS = 30;

/**
 * Returns the villa's export token, creating one the first time it is needed.
 *
 * @param int  $villa_id Villa post ID.
 * @param bool $create   Create a token when none is saved yet.
 * @return string Empty string when there is no token and $create is false.
 */
function gutenberg_lab_blocks_get_villa_calendar_token( $villa_id, $create = true ) {
	$villa_id = absint( $villa_id );
	$token    = (string) get_post_meta( $villa_id, GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_META, true );

	if ( '' !== $token || ! $create || ! $villa_id || 'villa' !== get_post_type( $villa_id ) ) {
		return $token;
	}

	// 32 hex characters = 128 random bits. Plenty for a link nobody can guess.
	$token = bin2hex( random_bytes( 16 ) );
	update_post_meta( $villa_id, GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_META, $token );

	return $token;
}

/**
 * Returns the public calendar link for one villa.
 *
 * @param int  $villa_id Villa post ID.
 * @param bool $create   Create the token if the villa has none yet.
 * @return string Empty string when the villa has no token.
 */
function gutenberg_lab_blocks_get_villa_calendar_url( $villa_id, $create = true ) {
	$token = gutenberg_lab_blocks_get_villa_calendar_token( $villa_id, $create );

	if ( '' === $token ) {
		return '';
	}

	return home_url( sprintf( '/villa-calendar/%d-%s.ics', absint( $villa_id ), $token ) );
}

/**
 * Routes /villa-calendar/{id}-{token}.ics to our query vars.
 *
 * nginx sends .ics requests to index.php (only fonts, images, CSS and JS are
 * served as static files), and Cloudflare does not cache .ics by default.
 */
function gutenberg_lab_blocks_register_villa_calendar_rewrite() {
	add_rewrite_rule(
		'^villa-calendar/([0-9]+)-([a-f0-9]{32})\.ics$',
		'index.php?' . GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_QUERY_VAR . '=$matches[1]&' . GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_VAR . '=$matches[2]',
		'top'
	);
}
add_action( 'init', 'gutenberg_lab_blocks_register_villa_calendar_rewrite', 20 );

/**
 * Lets WordPress keep our two values while it parses the request.
 *
 * @param string[] $query_vars Public query variables.
 * @return string[]
 */
function gutenberg_lab_blocks_register_villa_calendar_query_vars( $query_vars ) {
	$query_vars[] = GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_QUERY_VAR;
	$query_vars[] = GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_VAR;

	return $query_vars;
}
add_filter( 'query_vars', 'gutenberg_lab_blocks_register_villa_calendar_query_vars' );

/**
 * Flushes rewrite rules once after deploy so the new route exists on live.
 * Same pattern as the villa card version routes.
 */
function gutenberg_lab_blocks_maybe_flush_villa_calendar_rewrite() {
	$rewrite_version = '20261213-1';

	if ( $rewrite_version === get_option( 'gutenberg_lab_blocks_villa_calendar_rewrites' ) ) {
		return;
	}

	flush_rewrite_rules( false );
	update_option( 'gutenberg_lab_blocks_villa_calendar_rewrites', $rewrite_version, false );
}
add_action( 'init', 'gutenberg_lab_blocks_maybe_flush_villa_calendar_rewrite', 99 );

/**
 * Collapses sorted nights into [start, end) ranges, end being checkout day.
 *
 * @param array<int, string> $dates Y-m-d nights.
 * @return array<int, array{start: string, end: string}>
 */
function gutenberg_lab_blocks_group_villa_calendar_ranges( $dates ) {
	$dates = array_values( array_unique( array_filter( array_map( 'gutenberg_lab_blocks_normalize_iso_date', (array) $dates ) ) ) );
	sort( $dates );

	$ranges = array();

	foreach ( $dates as $date ) {
		$last = count( $ranges ) - 1;

		// The night continues the current range when it starts on that range's checkout day.
		if ( $last >= 0 && $ranges[ $last ]['end'] === $date ) {
			$ranges[ $last ]['end'] = gutenberg_lab_blocks_shift_iso_date( $date, 1 );
			continue;
		}

		$ranges[] = array(
			'start' => $date,
			'end'   => gutenberg_lab_blocks_shift_iso_date( $date, 1 ),
		);
	}

	return $ranges;
}

/**
 * Escapes an iCal TEXT value (RFC 5545 3.3.11).
 *
 * @param string $text Raw text.
 * @return string
 */
function gutenberg_lab_blocks_escape_ical_text( $text ) {
	$text = str_replace( array( '\\', ';', ',' ), array( '\\\\', '\\;', '\\,' ), (string) $text );

	return str_replace( array( "\r\n", "\n", "\r" ), '\\n', $text );
}

/**
 * Folds one content line to 75 octets, as iCal requires, without splitting UTF-8 characters.
 *
 * @param string $line Unfolded line.
 * @return string
 */
function gutenberg_lab_blocks_fold_ical_line( $line ) {
	$folded = '';
	$limit  = 75;

	while ( strlen( $line ) > $limit ) {
		$cut = $limit;

		// Step back off UTF-8 continuation bytes (10xxxxxx).
		while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
			--$cut;
		}

		$folded .= substr( $line, 0, $cut ) . "\r\n ";
		$line    = substr( $line, $cut );
		$limit   = 74; // Continuation lines start with a space.
	}

	return $folded . $line;
}

/**
 * Builds the .ics body. Pure function, so tests can run it without WordPress.
 *
 * Every event is an all-day block with an exclusive end date (checkout day),
 * which is how Airbnb, Vrbo and Google read blocked dates. Summaries are a
 * fixed "Not available": no guest names, labels or source details leave the site.
 *
 * @param array{name: string, uid_prefix: string, domain: string, dates: array<int, string>, stamp?: string} $args
 * @return string
 */
function gutenberg_lab_blocks_build_villa_calendar_ics( $args ) {
	$stamp = isset( $args['stamp'] ) ? $args['stamp'] : gmdate( 'Ymd\THis\Z' );
	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//Barbados Escapes//Villa Availability//EN',
		'CALSCALE:GREGORIAN',
		'METHOD:PUBLISH',
		'X-WR-CALNAME:' . gutenberg_lab_blocks_escape_ical_text( $args['name'] ),
		// Hint for Google and Apple: check again hourly, matching our sync.
		'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
		'X-PUBLISHED-TTL:PT1H',
	);

	foreach ( gutenberg_lab_blocks_group_villa_calendar_ranges( $args['dates'] ) as $range ) {
		$start = str_replace( '-', '', $range['start'] );

		$lines[] = 'BEGIN:VEVENT';
		// UID is keyed on the first night so a stay that grows keeps the same event.
		$lines[] = 'UID:' . $args['uid_prefix'] . '-' . $start . '@' . $args['domain'];
		$lines[] = 'DTSTAMP:' . $stamp;
		$lines[] = 'DTSTART;VALUE=DATE:' . $start;
		$lines[] = 'DTEND;VALUE=DATE:' . str_replace( '-', '', $range['end'] );
		$lines[] = 'SUMMARY:Not available';
		$lines[] = 'TRANSP:OPAQUE';
		$lines[] = 'END:VEVENT';
	}

	$lines[] = 'END:VCALENDAR';

	return implode( "\r\n", array_map( 'gutenberg_lab_blocks_fold_ical_line', $lines ) ) . "\r\n";
}

/**
 * Serves the calendar when the request matches our route.
 *
 * Runs on parse_request, before WordPress builds the main query, so a feed
 * request never loads a theme template.
 *
 * @param WP $wp Current request.
 */
function gutenberg_lab_blocks_serve_villa_calendar( $wp ) {
	if ( empty( $wp->query_vars[ GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_QUERY_VAR ] ) ) {
		return;
	}

	$villa_id = absint( $wp->query_vars[ GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_QUERY_VAR ] );
	$token    = isset( $wp->query_vars[ GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_VAR ] ) ? (string) $wp->query_vars[ GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_TOKEN_VAR ] : '';
	$saved    = gutenberg_lab_blocks_get_villa_calendar_token( $villa_id, false );
	$status   = get_post_status( $villa_id );

	// Never create a token here: only a link copied from the admin is valid.
	// Same 404 for every failure, so the response gives nothing away.
	if (
		'villa' !== get_post_type( $villa_id )
		|| ! $status
		|| 'trash' === $status
		|| '' === $saved
		|| ! hash_equals( $saved, $token )
	) {
		status_header( 404 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo "Calendar not found.\n";
		exit;
	}

	$from  = gutenberg_lab_blocks_shift_iso_date( current_datetime()->format( 'Y-m-d' ), - GUTENBERG_LAB_BLOCKS_VILLA_CALENDAR_PAST_DAYS );
	$title = html_entity_decode( get_the_title( $villa_id ), ENT_QUOTES, 'UTF-8' );
	$body  = gutenberg_lab_blocks_build_villa_calendar_ics(
		array(
			'name'       => $title . ' - Barbados Escapes',
			'uid_prefix' => 'villa-' . $villa_id,
			'domain'     => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			// All sources: imported feeds, turnaround buffers and manual blocks.
			'dates'      => gutenberg_lab_blocks_get_villa_unavailable_dates( $villa_id, $from ),
		)
	);

	status_header( 200 );
	// Platforms poll this link; every fetch must see the latest dates.
	nocache_headers();
	header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: inline; filename="' . sanitize_file_name( get_post_field( 'post_name', $villa_id ) ?: 'villa-' . $villa_id ) . '.ics"' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- iCal body, built from dates and escaped text.
	exit;
}
add_action( 'parse_request', 'gutenberg_lab_blocks_serve_villa_calendar' );

/**
 * Renders the "Calendar link for agents" panel inside the Availability box.
 *
 * @param WP_Post $post Current villa.
 */
function gutenberg_lab_blocks_render_villa_calendar_export_panel( $post ) {
	// Creating the token here means every villa, new ones included, gets a
	// link the first time someone opens it in the admin.
	$url = gutenberg_lab_blocks_get_villa_calendar_url( $post->ID );

	if ( '' === $url ) {
		return;
	}
	?>
	<div class="gblb-villa-availability-admin__export">
		<h3><?php esc_html_e( 'Calendar link for agents', 'gutenberg-lab-blocks' ); ?></h3>
		<p class="description">
			<?php esc_html_e( 'Give this one link to agents, Airbnb and Vrbo. It shows every booked or blocked night for this villa: all the iCal feeds below, the turnaround buffer and any manual blocks. It updates on its own.', 'gutenberg-lab-blocks' ); ?>
		</p>
		<p style="display:flex;gap:8px;align-items:center;max-width:820px;">
			<input
				type="text"
				class="widefat code"
				readonly
				value="<?php echo esc_attr( $url ); ?>"
				aria-label="<?php esc_attr_e( 'Calendar link for agents', 'gutenberg-lab-blocks' ); ?>"
				data-gblb-calendar-link
				onclick="this.select();"
			/>
			<button type="button" class="button" data-gblb-copy-calendar-link>
				<?php esc_html_e( 'Copy link', 'gutenberg-lab-blocks' ); ?>
			</button>
		</p>
		<p class="description"><?php esc_html_e( 'Keep this link private. Anyone who has it can see which dates are booked, but not who booked them.', 'gutenberg-lab-blocks' ); ?></p>
	</div>
	<script>
		document.addEventListener( 'click', function( event ) {
			var button = event.target.closest( '[data-gblb-copy-calendar-link]' );

			if ( ! button ) {
				return;
			}

			var input = button.parentNode.querySelector( '[data-gblb-calendar-link]' );
			var done = function() {
				button.textContent = '<?php echo esc_js( __( 'Copied', 'gutenberg-lab-blocks' ) ); ?>';
				setTimeout( function() {
					button.textContent = '<?php echo esc_js( __( 'Copy link', 'gutenberg-lab-blocks' ) ); ?>';
				}, 2000 );
			};

			input.select();

			// The Clipboard API needs HTTPS; fall back to the older copy command.
			if ( navigator.clipboard && window.isSecureContext ) {
				navigator.clipboard.writeText( input.value ).then( done );
			} else if ( document.execCommand( 'copy' ) ) {
				done();
			}
		} );
	</script>
	<?php
}
