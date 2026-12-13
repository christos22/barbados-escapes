<?php
/**
 * Outgoing villa calendar regressions: php tests/villa-calendar-export.php
 * Builds .ics bodies without WordPress, then re-reads them with our own importer
 * so we know the nights other platforms see match the nights we store.
 */
if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'ABSPATH', __DIR__ . '/' );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function wp_timezone() { return new DateTimeZone( 'America/Barbados' ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }
function absint( $value ) { return abs( (int) $value ); }
function __( $text, $domain = '' ) { return $text; }
class WP_Error {
	public function __construct( public $code, public $message ) {}
}

require dirname( __DIR__ ) . '/vendor/autoload.php';
require dirname( __DIR__ ) . '/includes/villa-availability.php';
require dirname( __DIR__ ) . '/includes/villa-calendar-export.php';

$year  = (int) gmdate( 'Y' ) + 1; // Inside the importer's 24-month window.
$check = static function ( $label, $actual, $expected ) {
	if ( $actual !== $expected ) {
		fwrite( STDERR, "FAIL: {$label}\n" . json_encode( array( 'actual' => $actual, 'expected' => $expected ) ) . "\n" );
		exit( 1 );
	}
	echo "PASS: {$label}\n";
};
$span  = static fn ( $start, $end ) => gutenberg_lab_blocks_get_date_span( "{$year}-{$start}", "{$year}-{$end}" );
$build = static fn ( $dates, $name = 'Monkey Hill - Barbados Escapes' ) => gutenberg_lab_blocks_build_villa_calendar_ics(
	array(
		'name'       => $name,
		'uid_prefix' => 'villa-769',
		'domain'     => 'barbadosescapes.com',
		'dates'      => $dates,
		'stamp'      => '20261213T120000Z',
	)
);

// Two stays back to back (one checks out the day the next checks in), a gap,
// then a single night. Unsorted input with a duplicate, as a merged query could return.
$nights = array_merge( $span( '03-10', '03-14' ), $span( '03-14', '03-17' ), $span( '03-20', '03-21' ), array( "{$year}-03-11" ) );
shuffle( $nights );

$check(
	'Consecutive nights merge into one range; checkout day is exclusive',
	gutenberg_lab_blocks_group_villa_calendar_ranges( $nights ),
	array(
		array( 'start' => "{$year}-03-10", 'end' => "{$year}-03-17" ),
		array( 'start' => "{$year}-03-20", 'end' => "{$year}-03-21" ),
	)
);

$ics = $build( $nights );

$check( 'Every line ends in CRLF', 0 === preg_match( "/[^\r]\n/", $ics ), true );
$check( 'Two all-day events', substr_count( $ics, "DTSTART;VALUE=DATE:" ), 2 );
$check( 'First event ends on checkout day', str_contains( $ics, "DTEND;VALUE=DATE:{$year}0317\r\n" ), true );
$check( 'UID is stable and keyed on the first night', str_contains( $ics, "UID:villa-769-{$year}0310@barbadosescapes.com\r\n" ), true );
$check( 'Summary carries no booking details', substr_count( $ics, "SUMMARY:Not available\r\n" ), 2 );

// Round trip through the same importer we use for Airbnb and Vrbo feeds.
$parsed = gutenberg_lab_blocks_parse_ical_availability_dates( $ics, 0, 'https://barbadosescapes.com/villa-calendar/769-x.ics' );
$check( 'Importer reads back exactly the nights we exported', $parsed['dates'], array_merge( $span( '03-10', '03-17' ), $span( '03-20', '03-21' ) ) );

$check( 'No nights still makes a valid empty calendar', substr_count( $build( array() ), 'BEGIN:VEVENT' ), 0 );
$check( 'Empty calendar parses', gutenberg_lab_blocks_parse_ical_availability_dates( $build( array() ) )['dates'], array() );

// Commas, semicolons and long accented names must be escaped and folded.
$long = $build( array(), 'Villa Sainte-Hélène, Sandy Lane; with a very long name that runs past seventy-five octets' );
$check( 'Special characters are escaped', str_contains( str_replace( "\r\n ", '', $long ), 'Hélène\\, Sandy Lane\\; with' ), true );
$too_long = array_filter( explode( "\r\n", $long ), static fn ( $line ) => strlen( $line ) > 75 );
$check( 'No line is longer than 75 octets', array_values( $too_long ), array() );
$check( 'Folding never splits a UTF-8 character', mb_check_encoding( implode( '', explode( "\r\n ", $long ) ), 'UTF-8' ) && ! preg_match( '/[\x80-\xBF]/', implode( "\n", array_map( static fn ( $l ) => substr( $l, 1, 1 ), array_filter( explode( "\r\n", $long ), static fn ( $l ) => str_starts_with( $l, ' ' ) ) ) ) ), true );

echo "All calendar export checks passed.\n";
