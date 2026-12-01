<?php
/**
 * Next show bar: a thin bar at the top of every page with the next show,
 * a countdown and the Join button. Shows "Live now" while a show is live.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The show for the bar: a live show first, else the next one within 7 days.
 *
 * @return array|null Show data.
 */
function lavabp_bar_show() {
	static $cache = false;
	if ( false !== $cache ) {
		return $cache;
	}
	$cache = null;
	$ids   = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 10,
			'fields'         => 'ids',
			'meta_key'       => '_lavabp_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_lavabp_start',
					'value'   => array( time() - 12 * HOUR_IN_SECONDS, time() + 7 * DAY_IN_SECONDS ),
					'compare' => 'BETWEEN',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	$next  = null;
	foreach ( $ids as $id ) {
		$data = lavabp_get_show_data( $id );
		if ( ! $data || ! $data['whatnot_url'] ) {
			continue;
		}
		if ( 'live' === $data['status'] ) {
			$cache = $data;
			return $cache;
		}
		if ( 'upcoming' === $data['status'] && ! $next ) {
			$next = $data;
		}
	}
	$cache = $next;
	return $cache;
}

/**
 * Whether the bar shows on this page.
 *
 * @return array|null Show data when it shows.
 */
function lavabp_bar_for_page() {
	if ( is_admin() || ! lavabp_get_setting( 'bar' ) || is_feed() || is_embed() ) {
		return null;
	}
	$data = lavabp_bar_show();
	if ( ! $data || ( is_singular( LAVABP_POST_TYPE ) && get_queried_object_id() === $data['id'] ) ) {
		return null; // Not needed on that show's own page.
	}
	/**
	 * Whether to show the next show bar on this page.
	 *
	 * @param bool  $show Show it.
	 * @param array $data Show data.
	 */
	return apply_filters( 'lavabp_show_bar', true, $data ) ? $data : null;
}

add_action( 'wp_enqueue_scripts', 'lavabp_bar_assets', 20 );

/**
 * Bar styles (and the default look's fonts) only when the bar shows.
 */
function lavabp_bar_assets() {
	if ( ! lavabp_bar_for_page() ) {
		return;
	}
	$look = lavabp_get_setting( 'theme' );
	$deps = array();
	if ( wp_style_is( 'lavabp-look-' . $look, 'registered' ) ) {
		$deps[] = 'lavabp-look-' . $look; // For the look's fonts.
	}
	wp_enqueue_style( 'lavabp-bar', LAVABP_URL . 'assets/css/bar.css', $deps, LAVABP_VERSION );
	wp_enqueue_script( 'lavabp-front' );
}

add_action( 'wp_body_open', 'lavabp_print_bar', 5 );
add_action( 'wp_footer', 'lavabp_print_bar_late', 5 );

/**
 * Print the bar at the top of the page.
 */
function lavabp_print_bar() {
	static $done = false;
	$data        = $done ? null : lavabp_bar_for_page();
	if ( ! $data ) {
		return;
	}
	$done = true;
	echo lavabp_bar_html( $data, doing_action( 'wp_footer' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
}

/**
 * Themes without wp_body_open: print in the footer and let the script move it to the top.
 */
function lavabp_print_bar_late() {
	if ( ! did_action( 'wp_body_open' ) ) {
		lavabp_print_bar();
	}
}

/**
 * Bar HTML.
 *
 * @param array $data  Show data.
 * @param bool  $moved Printed in the footer (move to top with script).
 * @return string
 */
function lavabp_bar_html( $data, $moved = false ) {
	$live  = 'live' === $data['status'];
	$look  = lavabp_get_setting( 'theme' );
	$tag   = $live ? lavabp_label( 'live' ) : lavabp_label( 'next_show' );
	$btn   = $live ? lavabp_label( 'bar_watch' ) : lavabp_label( 'bar_join' );
	$count = '';
	if ( ! $live && $data['start'] ) {
		$count = '<span class="lavabp-countdown lavabp-bar__count" data-start="' . esc_attr( $data['start'] ) . '" data-end="0"'
			. ' data-live="' . esc_attr( lavabp_label( 'live' ) ) . '" data-ended="" data-starts="' . esc_attr( lavabp_label( 'starts' ) ) . '"></span>';
	}
	$classes = 'lavabp-bar lavabp-bar--' . $look . ( $live ? ' is-live' : '' ) . ( $moved ? ' is-moved' : '' );
	$custom  = lavabp_custom_wrapper();
	$style   = '';
	if ( false !== strpos( $custom['class'], 'lavabp--cx-btn' ) ) {
		$classes .= ' has-cx-btn';
		$style    = ' style="' . esc_attr( $custom['style'] ) . '"';
	}
	return '<div class="' . esc_attr( $classes ) . '"' . $style . ' role="region" aria-label="' . esc_attr__( 'Next show', 'lavacards-break-pages' ) . '" data-lavabp-bar="' . esc_attr( $data['id'] . '-' . $data['status'] ) . '">'
		. '<div class="lavabp-bar__in">'
		. '<span class="lavabp-bar__tag">' . esc_html( $tag ) . '</span>'
		. '<a class="lavabp-bar__title" href="' . esc_url( $data['url'] ) . '">' . esc_html( html_entity_decode( $data['title'], ENT_QUOTES, 'UTF-8' ) ) . '</a>'
		. $count
		. '<a class="lavabp-bar__btn" href="' . esc_url( $data['whatnot_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $btn ) . '</a>'
		. '<button type="button" class="lavabp-bar__close" aria-label="' . esc_attr__( 'Hide', 'lavacards-break-pages' ) . '">&times;</button>'
		. '</div></div>';
}
