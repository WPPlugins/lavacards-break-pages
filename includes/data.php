<?php
/**
 * Show data: one shape used by every view.
 *
 * Every template renders from lavabp_get_show_data(). The 'lavabp_show_data'
 * filter lets an add-on supply the same shape from another source (for
 * example live spots from a feed) without changing the templates.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read the spots saved on a show.
 *
 * @param int $post_id Show ID.
 * @return array[] List of { name, price, status }.
 */
function lavabp_get_spots( $post_id ) {
	$raw = get_post_meta( $post_id, '_lavabp_spots', true );
	if ( ! is_array( $raw ) ) {
		return array();
	}
	$spots = array();
	foreach ( $raw as $spot ) {
		if ( ! is_array( $spot ) || ! isset( $spot['name'] ) || '' === $spot['name'] ) {
			continue;
		}
		$spots[] = array(
			'name'   => (string) $spot['name'],
			'price'  => isset( $spot['price'] ) && '' !== $spot['price'] ? (float) $spot['price'] : null,
			'status' => ( isset( $spot['status'] ) && 'sold' === $spot['status'] ) ? 'sold' : 'available',
		);
	}
	return $spots;
}

/**
 * Clean spots from the editor before saving.
 *
 * @param mixed $input Raw rows.
 * @return array[]
 */
function lavabp_sanitize_spots( $input ) {
	$out = array();
	if ( ! is_array( $input ) ) {
		return $out;
	}
	foreach ( $input as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$name = isset( $row['name'] ) ? sanitize_text_field( (string) $row['name'] ) : '';
		if ( '' === $name ) {
			continue;
		}
		$price = isset( $row['price'] ) ? trim( (string) $row['price'] ) : '';
		$price = str_replace( array( '$', ',', ' ' ), '', $price );
		$out[] = array(
			'name'   => mb_substr( $name, 0, 500 ),
			'price'  => is_numeric( $price ) ? round( max( 0, (float) $price ), 2 ) : '',
			'status' => ! empty( $row['sold'] ) ? 'sold' : 'available',
		);
		if ( count( $out ) >= 500 ) {
			break;
		}
	}
	return $out;
}

/**
 * Work out whether a show is upcoming, live or ended.
 *
 * @param int  $start UTC timestamp (0 = not set).
 * @param bool $ended Marked finished by hand.
 * @return string upcoming|live|ended|unscheduled
 */
function lavabp_show_status( $start, $ended ) {
	if ( $ended ) {
		return 'ended';
	}
	if ( ! $start ) {
		return 'unscheduled';
	}
	$now      = time();
	$duration = (int) round( (float) lavabp_get_setting( 'duration_hours' ) * HOUR_IN_SECONDS );
	if ( $now < $start ) {
		return 'upcoming';
	}
	if ( $now < $start + $duration ) {
		return 'live';
	}
	return 'ended';
}

/**
 * All the data needed to show one show.
 *
 * @param int|WP_Post $post Show.
 * @return array|null
 */
function lavabp_get_show_data( $post ) {
	$post = get_post( $post );
	if ( ! $post || LAVABP_POST_TYPE !== $post->post_type ) {
		return null;
	}

	$start    = (int) get_post_meta( $post->ID, '_lavabp_start', true );
	$ended    = (bool) get_post_meta( $post->ID, '_lavabp_ended', true );
	$list_id  = (int) get_post_meta( $post->ID, '_lavabp_list_id', true );
	$spots    = $list_id ? lavabp_list_spots( $list_id ) : lavabp_get_spots( $post->ID );
	$duration = (int) round( (float) lavabp_get_setting( 'duration_hours' ) * HOUR_IN_SECONDS );

	$total = count( $spots );
	$left  = 0;
	$min   = null;
	$max   = null;
	foreach ( $spots as $spot ) {
		if ( 'available' === $spot['status'] ) {
			++$left;
		}
		if ( null !== $spot['price'] ) {
			$min = null === $min ? $spot['price'] : min( $min, $spot['price'] );
			$max = null === $max ? $spot['price'] : max( $max, $spot['price'] );
		}
	}

	$data = array(
		'id'          => $post->ID,
		'title'       => get_the_title( $post ),
		'url'         => get_permalink( $post ),
		'start'       => $start,
		'end'         => $start ? $start + $duration : 0,
		'status'      => lavabp_show_status( $start, $ended ),
		'whatnot_url' => (string) get_post_meta( $post->ID, '_lavabp_whatnot_url', true ),
		'image_id'    => (int) get_post_thumbnail_id( $post ),
		'image_url'   => '',
		'spots'       => $spots,
		'spots_total' => $total,
		'spots_left'  => $left,
		'price_min'   => $min,
		'price_max'   => $max,
		'source'      => 'manual',
		'list_id'     => $list_id,
		'look'        => lavabp_show_look( $post->ID ),
		'mode'        => 'list',
		'pending'     => 0,
		'extra'       => array(),
	);

	/**
	 * Filter a show's data before it is displayed.
	 *
	 * @param array   $data Show data.
	 * @param WP_Post $post Show post.
	 */
	return apply_filters( 'lavabp_show_data', $data, $post );
}

/**
 * Format a price with the site's currency symbol.
 *
 * @param float|null $price Price.
 * @return string
 */
function lavabp_format_price( $price ) {
	if ( null === $price || '' === $price ) {
		return '';
	}
	$price    = (float) $price;
	$decimals = ( floor( $price ) === $price ) ? 0 : 2;
	return lavabp_get_setting( 'currency' ) . number_format_i18n( $price, $decimals );
}

/**
 * Whether a URL is a Whatnot link.
 *
 * @param string $url URL.
 * @return bool
 */
function lavabp_is_whatnot_url( $url ) {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $host ) {
		return false;
	}
	$host = strtolower( $host );
	return 'whatnot.com' === $host || '.whatnot.com' === substr( $host, -12 );
}

/**
 * Ready-made spot lists for the editor.
 *
 * @return array
 */
function lavabp_spot_presets() {
	$presets = array(
		'nba' => array(
			'label' => 'NBA (30)',
			'spots' => array( 'Atlanta Hawks', 'Boston Celtics', 'Brooklyn Nets', 'Charlotte Hornets', 'Chicago Bulls', 'Cleveland Cavaliers', 'Dallas Mavericks', 'Denver Nuggets', 'Detroit Pistons', 'Golden State Warriors', 'Houston Rockets', 'Indiana Pacers', 'LA Clippers', 'Los Angeles Lakers', 'Memphis Grizzlies', 'Miami Heat', 'Milwaukee Bucks', 'Minnesota Timberwolves', 'New Orleans Pelicans', 'New York Knicks', 'Oklahoma City Thunder', 'Orlando Magic', 'Philadelphia 76ers', 'Phoenix Suns', 'Portland Trail Blazers', 'Sacramento Kings', 'San Antonio Spurs', 'Toronto Raptors', 'Utah Jazz', 'Washington Wizards' ),
		),
		'nfl' => array(
			'label' => 'NFL (32)',
			'spots' => array( 'Arizona Cardinals', 'Atlanta Falcons', 'Baltimore Ravens', 'Buffalo Bills', 'Carolina Panthers', 'Chicago Bears', 'Cincinnati Bengals', 'Cleveland Browns', 'Dallas Cowboys', 'Denver Broncos', 'Detroit Lions', 'Green Bay Packers', 'Houston Texans', 'Indianapolis Colts', 'Jacksonville Jaguars', 'Kansas City Chiefs', 'Las Vegas Raiders', 'Los Angeles Chargers', 'Los Angeles Rams', 'Miami Dolphins', 'Minnesota Vikings', 'New England Patriots', 'New Orleans Saints', 'New York Giants', 'New York Jets', 'Philadelphia Eagles', 'Pittsburgh Steelers', 'San Francisco 49ers', 'Seattle Seahawks', 'Tampa Bay Buccaneers', 'Tennessee Titans', 'Washington Commanders' ),
		),
		'mlb' => array(
			'label' => 'MLB (30)',
			'spots' => array( 'Arizona Diamondbacks', 'Athletics', 'Atlanta Braves', 'Baltimore Orioles', 'Boston Red Sox', 'Chicago Cubs', 'Chicago White Sox', 'Cincinnati Reds', 'Cleveland Guardians', 'Colorado Rockies', 'Detroit Tigers', 'Houston Astros', 'Kansas City Royals', 'Los Angeles Angels', 'Los Angeles Dodgers', 'Miami Marlins', 'Milwaukee Brewers', 'Minnesota Twins', 'New York Mets', 'New York Yankees', 'Philadelphia Phillies', 'Pittsburgh Pirates', 'San Diego Padres', 'San Francisco Giants', 'Seattle Mariners', 'St. Louis Cardinals', 'Tampa Bay Rays', 'Texas Rangers', 'Toronto Blue Jays', 'Washington Nationals' ),
		),
		'nhl' => array(
			'label' => 'NHL (32)',
			'spots' => array( 'Anaheim Ducks', 'Boston Bruins', 'Buffalo Sabres', 'Calgary Flames', 'Carolina Hurricanes', 'Chicago Blackhawks', 'Colorado Avalanche', 'Columbus Blue Jackets', 'Dallas Stars', 'Detroit Red Wings', 'Edmonton Oilers', 'Florida Panthers', 'Los Angeles Kings', 'Minnesota Wild', 'Montreal Canadiens', 'Nashville Predators', 'New Jersey Devils', 'New York Islanders', 'New York Rangers', 'Ottawa Senators', 'Philadelphia Flyers', 'Pittsburgh Penguins', 'San Jose Sharks', 'Seattle Kraken', 'St. Louis Blues', 'Tampa Bay Lightning', 'Toronto Maple Leafs', 'Utah Mammoth', 'Vancouver Canucks', 'Vegas Golden Knights', 'Washington Capitals', 'Winnipeg Jets' ),
		),
		'afl' => array(
			'label' => 'AFL (18)',
			'spots' => array( 'Adelaide Crows', 'Brisbane Lions', 'Carlton', 'Collingwood', 'Essendon', 'Fremantle', 'Geelong Cats', 'Gold Coast Suns', 'GWS Giants', 'Hawthorn', 'Melbourne', 'North Melbourne', 'Port Adelaide', 'Richmond', 'St Kilda', 'Sydney Swans', 'West Coast Eagles', 'Western Bulldogs' ),
		),
		'nrl' => array(
			'label' => 'NRL (17)',
			'spots' => array( 'Brisbane Broncos', 'Canberra Raiders', 'Canterbury-Bankstown Bulldogs', 'Cronulla-Sutherland Sharks', 'Dolphins', 'Gold Coast Titans', 'Manly Warringah Sea Eagles', 'Melbourne Storm', 'Newcastle Knights', 'New Zealand Warriors', 'North Queensland Cowboys', 'Parramatta Eels', 'Penrith Panthers', 'South Sydney Rabbitohs', 'St George Illawarra Dragons', 'Sydney Roosters', 'Wests Tigers' ),
		),
	);

	/**
	 * Filter the ready-made spot lists in the show editor.
	 *
	 * @param array $presets Presets keyed by id: { label, spots[] }.
	 */
	return apply_filters( 'lavabp_spot_presets', $presets );
}
