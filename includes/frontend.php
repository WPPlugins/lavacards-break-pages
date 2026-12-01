<?php
/**
 * Front end: single show pages, shortcodes, assets, event data.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'wp_enqueue_scripts', 'lavabp_register_front_assets' );

/**
 * Register front-end assets (loaded only where a show is shown).
 */
function lavabp_register_front_assets() {
	wp_register_style( 'lavabp-front', LAVABP_URL . 'assets/css/front-base.css', array(), LAVABP_VERSION );
	foreach ( array_keys( lavabp_looks() ) as $look ) {
		if ( lavabp_look_css( $look ) ) {
			wp_register_style( 'lavabp-look-' . $look, LAVABP_URL . lavabp_look_css( $look ), array( 'lavabp-front' ), LAVABP_VERSION );
		}
	}
	wp_register_script( 'lavabp-front', LAVABP_URL . 'assets/js/front.js', array(), LAVABP_VERSION, true );
	if ( is_singular( LAVABP_POST_TYPE ) ) {
		lavabp_enqueue_front( lavabp_show_look( get_queried_object_id() ) );
	}
}

/**
 * The looks: "Use my theme's look" plus the lava.cards board looks.
 *
 * @return array Key => label.
 */
function lavabp_looks() {
	return array(
		'theme'     => __( 'Use my theme\'s look', 'lavacards-break-pages' ),
		'lava'      => __( 'Lava Neon: black, gold and ember (the lava.cards house board)', 'lavacards-break-pages' ),
		'stadium'   => __( 'Stadium: turf, scoreboard and jerseys, for sports breaks', 'lavacards-break-pages' ),
		'electric'  => __( 'Electric: navy with yellow and cyan lightning, for TCG nights', 'lavacards-break-pages' ),
		'storybook' => __( 'Storybook: pastel and sparkles, for Disney and Lorcana nights', 'lavacards-break-pages' ),
		'hero'      => __( 'Hero: comic-book halftone and POW! bursts, for Marvel and DC', 'lavacards-break-pages' ),
		'arcade'    => __( 'Arcade: 8-bit pixels and CRT scanlines, for Pokémon and gaming TCGs', 'lavacards-break-pages' ),
		'refractor' => __( 'Refractor: chrome with a rainbow prism shine, for Topps Chrome and Prizm', 'lavacards-break-pages' ),
		'cosmic'    => __( 'Cosmic: nebula and glowing stars, for sci-fi and space sets', 'lavacards-break-pages' ),
		'treasure'  => __( 'Treasure: parchment, gold and red X marks, for One Piece and pirate nights', 'lavacards-break-pages' ),
	);
}

/**
 * Short names for the looks, for pickers.
 *
 * @return array Key => name.
 */
function lavabp_look_names() {
	return array(
		'theme'     => __( 'My theme\'s look', 'lavacards-break-pages' ),
		'lava'      => __( 'Lava Neon', 'lavacards-break-pages' ),
		'stadium'   => __( 'Stadium', 'lavacards-break-pages' ),
		'electric'  => __( 'Electric', 'lavacards-break-pages' ),
		'storybook' => __( 'Storybook', 'lavacards-break-pages' ),
		'hero'      => __( 'Hero', 'lavacards-break-pages' ),
		'arcade'    => __( 'Arcade', 'lavacards-break-pages' ),
		'refractor' => __( 'Refractor', 'lavacards-break-pages' ),
		'cosmic'    => __( 'Cosmic', 'lavacards-break-pages' ),
		'treasure'  => __( 'Treasure', 'lavacards-break-pages' ),
	);
}

/**
 * The look a show uses: its own choice, else its spot list's, else the site's.
 *
 * @param int $post_id Show.
 * @return string Look key.
 */
function lavabp_show_look( $post_id ) {
	$looks = lavabp_looks();
	$own   = (string) get_post_meta( $post_id, '_lavabp_look', true );
	if ( isset( $looks[ $own ] ) ) {
		return $own;
	}
	$list_id = (int) get_post_meta( $post_id, '_lavabp_list_id', true );
	if ( $list_id ) {
		$from_list = (string) get_post_meta( $list_id, '_lavabp_list_look', true );
		if ( isset( $looks[ $from_list ] ) ) {
			return $from_list;
		}
	}
	return (string) lavabp_get_setting( 'theme' );
}

/**
 * Extra stylesheet for a board look ('' for "Use my theme's look").
 *
 * @param string|null $look Look (default the site's).
 * @return string Path inside the plugin.
 */
function lavabp_look_css( $look = null ) {
	$look = null === $look ? lavabp_get_setting( 'theme' ) : $look;
	return ( 'theme' !== $look && array_key_exists( (string) $look, lavabp_looks() ) ) ? 'assets/css/look-' . $look . '.css' : '';
}

/**
 * Enqueue front-end assets for a look.
 *
 * @param string|null $look Look (default the site's).
 */
function lavabp_enqueue_front( $look = null ) {
	if ( ! wp_style_is( 'lavabp-front', 'registered' ) ) {
		lavabp_register_front_assets();
	}
	$look = null === $look ? lavabp_get_setting( 'theme' ) : $look;
	wp_enqueue_style( 'lavabp-front' );
	if ( wp_style_is( 'lavabp-look-' . $look, 'registered' ) ) {
		wp_enqueue_style( 'lavabp-look-' . $look );
	}
	wp_enqueue_script( 'lavabp-front' );
}

add_filter( 'the_content', 'lavabp_single_content', 20 );

/**
 * On a show's own page, put the show card and spots above the description.
 *
 * @param string $content Content.
 * @return string
 */
function lavabp_single_content( $content ) {
	if ( ! is_singular( LAVABP_POST_TYPE ) || ! in_the_loop() || ! is_main_query() || get_the_ID() !== get_queried_object_id() ) {
		return $content;
	}
	$before = lavabp_render_show(
		get_the_ID(),
		array(
			'show_title' => false,
			'wide'       => true,
		)
	);
	$after  = '';
	if ( lavabp_get_setting( 'powered_by' ) ) {
		$after = '<p class="lavabp-credit"><a href="https://lava.cards/" target="_blank" rel="noopener">' . esc_html__( 'Powered by lava.cards', 'lavacards-break-pages' ) . '</a></p>';
	}
	$desc = trim( $content ) ? '<div class="lavabp-desc">' . $content . '</div>' : '';
	return $before . $desc . $after;
}

add_filter( 'post_thumbnail_html', 'lavabp_hide_theme_thumbnail', 10, 2 );

/**
 * The show card already shows the image, so hide the theme's own featured
 * image on a show's page to avoid showing it twice.
 *
 * @param string $html    Thumbnail HTML.
 * @param int    $post_id Post ID.
 * @return string
 */
function lavabp_hide_theme_thumbnail( $html, $post_id ) {
	if ( is_singular( LAVABP_POST_TYPE ) && get_queried_object_id() === (int) $post_id && apply_filters( 'lavabp_hide_theme_featured_image', true ) ) {
		return '';
	}
	return $html;
}

add_action( 'init', 'lavabp_register_shortcodes' );

/**
 * Register [lava_shows] and [lava_show].
 */
function lavabp_register_shortcodes() {
	add_shortcode( 'lava_shows', 'lavabp_shortcode_shows' );
	add_shortcode( 'lava_show', 'lavabp_shortcode_show' );
	add_shortcode( 'lava_spots', 'lavabp_shortcode_spots' );
}

/**
 * [lava_shows limit="12" when="upcoming|past|all" columns="3"]
 *
 * @param array $atts Attributes.
 * @return string
 */
function lavabp_shortcode_shows( $atts ) {
	$atts = shortcode_atts(
		array(
			'limit'   => 12,
			'when'    => 'upcoming',
			'columns' => 3,
			'look'    => '',
			'layout'  => '',
		),
		$atts,
		'lava_shows'
	);
	lavabp_view( lavabp_atts_view( $atts ) );
	$html = lavabp_render_list( $atts );
	lavabp_view( null );
	return $html;
}

/**
 * [lava_show id="123" spots="yes"] — id can be left out to show the next upcoming show.
 *
 * @param array $atts Attributes.
 * @return string
 */
function lavabp_shortcode_show( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'     => 0,
			'spots'  => 'yes',
			'look'   => '',
			'layout' => '',
		),
		$atts,
		'lava_show'
	);
	$id   = 'current' === $atts['id'] ? lavabp_context_show_id() : absint( $atts['id'] );
	if ( ! $id ) {
		$id = lavabp_next_show_id();
	}
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	lavabp_view( lavabp_atts_view( $atts ) );
	$html = lavabp_render_show( $id, array( 'show_spots' => 'no' !== $atts['spots'] ) );
	lavabp_view( null );
	return $html;
}

/**
 * Look/layout options from shortcode attributes.
 *
 * @param array $atts Attributes.
 * @return array
 */
function lavabp_atts_view( $atts ) {
	return array(
		'look'   => isset( $atts['look'] ) ? sanitize_key( $atts['look'] ) : '',
		'layout' => isset( $atts['layout'] ) ? sanitize_key( $atts['layout'] ) : '',
	);
}

/**
 * [lava_spots id="123"] — just the spot grid. Without an id it uses the show of the
 * page it's on (a show page, or a shop product made from a show), else the next show.
 *
 * @param array $atts Attributes.
 * @return string
 */
function lavabp_shortcode_spots( $atts ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'lava_spots' );
	$id   = absint( $atts['id'] );
	if ( ! $id ) {
		$id = lavabp_context_show_id();
	}
	if ( ! $id ) {
		$id = lavabp_next_show_id();
	}
	if ( ! $id || LAVABP_POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return '';
	}
	return lavabp_render_spots( $id );
}

/**
 * The show this page is about: a show page, or a shop product made from a show.
 *
 * @return int Show ID or 0.
 */
function lavabp_context_show_id() {
	$id = (int) get_the_ID();
	if ( ! $id ) {
		$id = (int) get_queried_object_id();
	}
	if ( ! $id ) {
		return 0;
	}
	if ( LAVABP_POST_TYPE === get_post_type( $id ) ) {
		return $id;
	}
	$show = (int) get_post_meta( $id, '_lavabp_show_id', true );
	return $show && LAVABP_POST_TYPE === get_post_type( $show ) ? $show : 0;
}

/**
 * The next upcoming (or live) show.
 *
 * @return int
 */
function lavabp_next_show_id() {
	$cutoff = time() - (int) round( (float) lavabp_get_setting( 'duration_hours' ) * HOUR_IN_SECONDS );
	$ids    = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 5,
			'fields'         => 'ids',
			'meta_key'       => '_lavabp_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_lavabp_start',
					'value'   => $cutoff,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		if ( ! get_post_meta( $id, '_lavabp_ended', true ) ) {
			return (int) $id;
		}
	}
	return 0;
}

add_action( 'wp_head', 'lavabp_event_schema' );

/**
 * Event structured data on a show's page, so search engines can show the date.
 */
function lavabp_event_schema() {
	if ( ! is_singular( LAVABP_POST_TYPE ) ) {
		return;
	}
	$data = lavabp_get_show_data( get_queried_object_id() );
	if ( ! $data || ! $data['start'] ) {
		return;
	}
	$event = array(
		'@context'            => 'https://schema.org',
		'@type'               => 'Event',
		'name'                => $data['title'],
		'startDate'           => gmdate( 'c', $data['start'] ),
		'endDate'             => gmdate( 'c', $data['end'] ),
		'eventStatus'         => 'https://schema.org/EventScheduled',
		'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode',
		'location'            => array(
			'@type' => 'VirtualLocation',
			'url'   => $data['whatnot_url'] ? $data['whatnot_url'] : $data['url'],
		),
		'organizer'           => array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		),
		'url'                 => $data['url'],
	);
	$image = $data['image_id'] ? wp_get_attachment_image_url( $data['image_id'], 'large' ) : ( $data['image_url'] ? $data['image_url'] : '' );
	if ( $image ) {
		$event['image'] = array( $image );
	}
	$excerpt = get_the_excerpt( $data['id'] );
	if ( $excerpt ) {
		$event['description'] = wp_strip_all_tags( $excerpt );
	}
	$currency = apply_filters( 'lavabp_currency_code', lavabp_get_setting( 'currency_code' ) );
	if ( null !== $data['price_min'] && $currency ) {
		$event['offers'] = array(
			'@type'         => 'AggregateOffer',
			'lowPrice'      => $data['price_min'],
			'highPrice'     => $data['price_max'],
			'offerCount'    => $data['spots_total'],
			'availability'  => $data['spots_left'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
			'url'           => $data['url'],
			'priceCurrency' => $currency,
		);
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $event, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . '</script>' . "\n";
}
