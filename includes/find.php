<?php
/**
 * Find a spot: buyers search "Lakers" (or a character, a player…) and see
 * every upcoming show where a matching spot is still open.
 * [lava_find_spot] or the Find a Spot block.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lavabp_register_find' );

/**
 * Shortcode and block.
 */
function lavabp_register_find() {
	add_shortcode( 'lava_find_spot', 'lavabp_find_shortcode' );
	register_block_type(
		LAVABP_DIR . 'blocks/find',
		array( 'render_callback' => 'lavabp_find_block' )
	);
}

/**
 * Block render.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function lavabp_find_block( $attrs ) {
	return '<div ' . get_block_wrapper_attributes() . '>' . lavabp_find_shortcode( array( 'title' => isset( $attrs['title'] ) ? $attrs['title'] : '' ) ) . '</div>';
}

/**
 * Open spots matching a search, grouped by show.
 *
 * @param string $q Search.
 * @return array List of array( data, spots ).
 */
function lavabp_find_spots( $q ) {
	$needle = lavabp_spot_key( $q, 'k1' );
	if ( strlen( $needle ) < 2 ) {
		return array();
	}
	$cutoff = time() - (int) round( (float) lavabp_get_setting( 'duration_hours' ) * HOUR_IN_SECONDS );
	$ids    = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 50,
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
	$found  = array();
	foreach ( $ids as $id ) {
		$data = lavabp_get_show_data( $id );
		if ( ! $data || 'ended' === $data['status'] || 'sold_only' === $data['mode'] ) {
			continue;
		}
		$hits = array();
		foreach ( $data['spots'] as $spot ) {
			if ( 'sold' !== $spot['status'] && false !== strpos( lavabp_spot_key( $spot['name'], 'k1' ), $needle ) ) {
				$hits[] = $spot;
			}
		}
		if ( $hits ) {
			$found[] = array(
				'data'  => $data,
				'spots' => $hits,
			);
		}
	}
	return $found;
}

/**
 * [lava_find_spot title="Find your team"]
 *
 * @param array $atts Attributes.
 * @return string
 */
function lavabp_find_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'title' => '' ), $atts, 'lava_find_spot' );
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public search form.
	$q     = isset( $_GET['lavabp_q'] ) ? sanitize_text_field( wp_unslash( $_GET['lavabp_q'] ) ) : '';
	$q     = mb_substr( $q, 0, 60 );
	$title = '' !== $atts['title'] ? $atts['title'] : __( 'Find your spot', 'lavacards-break-pages' );

	$html  = '<form class="lavabp-find" method="get" action="#lavabp-find" role="search">'
		. '<label class="lavabp-h" for="lavabp-find-q">' . esc_html( $title ) . '</label>'
		. '<div class="lavabp-find__row">'
		. '<input type="search" id="lavabp-find-q" name="lavabp_q" value="' . esc_attr( $q ) . '" placeholder="' . esc_attr__( 'Team, player or character', 'lavacards-break-pages' ) . '" minlength="2" required>'
		. '<button type="submit" class="' . esc_attr( 'theme' === lavabp_get_setting( 'theme' ) ? 'lavabp-btn wp-element-button' : 'lavabp-btn' ) . '">' . esc_html__( 'Search', 'lavacards-break-pages' ) . '</button>'
		. '</div></form>';
	$html .= '<div id="lavabp-find" class="lavabp-find__results" aria-live="polite">';

	if ( '' !== $q ) {
		$found = lavabp_find_spots( $q );
		if ( ! $found ) {
			$html .= '<p class="lavabp-note">' . esc_html(
				sprintf(
					/* translators: %s: search. */
					__( 'No open spots for "%s" in upcoming shows right now. Check back when the next shows are booked.', 'lavacards-break-pages' ),
					$q
				)
			) . '</p>';
		} else {
			$html .= '<p class="lavabp-note">' . esc_html(
				sprintf(
					/* translators: 1: number of shows, 2: search. */
					_n( '%1$s show with open spots for "%2$s":', '%1$s shows with open spots for "%2$s":', count( $found ), 'lavacards-break-pages' ),
					number_format_i18n( count( $found ) ),
					$q
				)
			) . '</p>';
			foreach ( $found as $row ) {
				$data  = $row['data'];
				$names = array();
				foreach ( $row['spots'] as $spot ) {
					$names[] = '<li class="lavabp-spot">' . lavabp_spot_name_html( $spot['name'] )
						. ( null !== $spot['price'] && ! lavabp_hidden( 'tile_price' ) ? '<span class="lavabp-spot__meta"><span class="lavabp-spot__price">' . esc_html( lavabp_format_price( $spot['price'] ) ) . '</span></span>' : '' )
						. '</li>';
				}
				$html .= '<article class="lavabp-find__show lavabp-card">'
					. '<div class="lavabp-card__body">'
					. lavabp_status_html( $data )
					. '<h3 class="lavabp-title"><a href="' . esc_url( $data['url'] ) . '">' . esc_html( $data['title'] ) . '</a></h3>'
					. lavabp_time_html( $data )
					. '<ul class="lavabp-grid">' . implode( '', $names ) . '</ul>'
					. '<div class="lavabp-card__actions"><a class="lavabp-link" href="' . esc_url( $data['url'] ) . '">' . esc_html( lavabp_label( 'see_spots' ) ) . '</a>' . lavabp_button_html( $data ) . '</div>'
					. '</div></article>';
			}
		}
	}
	$html .= '</div>';
	return lavabp_wrap( $html, 'lavabp--find' );
}
