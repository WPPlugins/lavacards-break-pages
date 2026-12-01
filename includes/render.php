<?php
/**
 * HTML for show cards, spot grids and the shows listing.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Display overrides for one render (Elementor widgets, shortcode options):
 * look, layout, labels, no_custom (skip Customise colours), no_image.
 *
 * @param array|null $view Overrides to push; null to pop.
 * @return array The current overrides.
 */
function lavabp_view( $view = false ) {
	static $stack = array();
	if ( is_array( $view ) ) {
		$stack[] = $view;
	} elseif ( null === $view ) {
		array_pop( $stack );
	}
	return $stack ? end( $stack ) : array();
}

/**
 * One display override, or null.
 *
 * @param string $key Key.
 * @return mixed
 */
function lavabp_view_get( $key ) {
	$view = lavabp_view();
	return isset( $view[ $key ] ) && '' !== $view[ $key ] && null !== $view[ $key ] ? $view[ $key ] : null;
}

/**
 * Header layouts.
 *
 * @return array Key => label.
 */
function lavabp_layouts() {
	return array(
		'side'     => __( 'Image left, details right', 'lavacards-break-pages' ),
		'side-rev' => __( 'Details left, image right', 'lavacards-break-pages' ),
		'stack'    => __( 'Banner: image on top', 'lavacards-break-pages' ),
		'overlay'  => __( 'Hero: details over the image', 'lavacards-break-pages' ),
	);
}

/**
 * Outer wrapper with the look.
 *
 * @param string      $inner HTML.
 * @param string      $extra Extra class.
 * @param string|null $look  Look (default the site's).
 * @return string
 */
function lavabp_wrap( $inner, $extra = '', $look = null ) {
	$theme = null === $look ? lavabp_get_setting( 'theme' ) : $look;
	$force = lavabp_view_get( 'look' );
	if ( $force && array_key_exists( $force, lavabp_looks() ) ) {
		$theme = $force;
	}
	$layout = lavabp_view_get( 'layout' );
	if ( ! $layout && false !== strpos( $extra, 'lavabp--single' ) ) {
		$layout = (string) lavabp_get_setting( 'layout' );
	}
	if ( $layout && 'side' !== $layout && array_key_exists( $layout, lavabp_layouts() ) ) {
		$extra .= ' lavabp--layout-' . $layout;
	}
	$accent = lavabp_get_setting( 'accent' );
	$custom = lavabp_custom_wrapper();
	$class  = 'lavabp lavabp--' . $theme . ( $extra ? ' ' . $extra : '' ) . ' ' . $custom['class'];

	/**
	 * Filter the wrapper classes (an add-on can add its own style classes).
	 *
	 * @param string $class Classes.
	 */
	$class = apply_filters( 'lavabp_wrapper_class', $class );

	lavabp_enqueue_front( $theme );
	if ( 'theme' === $theme ) {
		return '<div class="' . esc_attr( $class ) . '"' . ( $custom['style'] ? ' style="' . esc_attr( $custom['style'] ) . '"' : '' ) . '>' . $inner . '</div>';
	}
	$style = '--lavabp-accent:' . $accent . ';--lavabp-on-accent:' . lavabp_text_on( $accent ) . ( $custom['style'] ? ';' . $custom['style'] : '' );
	return '<div class="' . esc_attr( $class ) . '" style="' . esc_attr( $style ) . '">' . $inner . '</div>';
}

/**
 * Black or white text, whichever reads better on a colour.
 *
 * @param string $hex Colour.
 * @return string
 */
function lavabp_text_on( $hex ) {
	$hex = ltrim( (string) $hex, '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) ) {
		return '#fff';
	}
	$lum = 0;
	foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $w ) {
		$c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
		$c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		$lum += $w * $c;
	}
	// Contrast with white vs. with black.
	return ( 1.05 / ( $lum + 0.05 ) ) >= ( ( $lum + 0.05 ) / 0.05 ) ? '#fff' : '#111';
}

/**
 * Show image HTML.
 *
 * @param array  $data Show data.
 * @param string $size Image size.
 * @return string
 */
function lavabp_image_html( $data, $size = 'large' ) {
	if ( $data['image_id'] ) {
		return wp_get_attachment_image(
			$data['image_id'],
			$size,
			false,
			array(
				'class' => 'lavabp-img',
				'alt'   => $data['title'],
			)
		);
	}
	if ( ! empty( $data['image_url'] ) ) {
		return '<img class="lavabp-img" src="' . esc_url( $data['image_url'] ) . '" alt="' . esc_attr( $data['title'] ) . '" loading="lazy">';
	}
	return '<div class="lavabp-img lavabp-img--none" aria-hidden="true"></div>';
}

/**
 * Start time HTML (rewritten to the visitor's own time by the script if enabled).
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_time_html( $data ) {
	if ( lavabp_hidden( 'time' ) ) {
		return '';
	}
	if ( ! $data['start'] ) {
		return '<p class="lavabp-time">' . esc_html__( 'Time to be announced', 'lavacards-break-pages' ) . '</p>';
	}
	$site = wp_date( 'D j M, ' . get_option( 'time_format' ) . ' T', $data['start'] );
	return '<p class="lavabp-time"><time datetime="' . esc_attr( gmdate( 'c', $data['start'] ) ) . '" data-lavabp-local="' . ( lavabp_get_setting( 'local_time' ) ? '1' : '0' ) . '" title="' . esc_attr( $site ) . '">' . esc_html( $site ) . '</time></p>';
}

/**
 * Status badge and countdown.
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_status_html( $data ) {
	$badge = lavabp_status_label( $data['status'] );
	if ( in_array( $data['status'], array( 'live', 'upcoming' ), true ) ) {
		$badge = lavabp_label( $data['status'] );
	}
	$html = '<span class="lavabp-badge lavabp-badge--' . esc_attr( $data['status'] ) . '">' . esc_html( $badge ) . '</span>';
	if ( lavabp_get_setting( 'show_countdown' ) && in_array( $data['status'], array( 'upcoming', 'live' ), true ) ) {
		$html .= '<span class="lavabp-countdown" data-start="' . esc_attr( $data['start'] ) . '" data-end="' . esc_attr( 'whatnot' === $data['source'] ? 0 : $data['end'] ) . '"'
			. ' data-live="' . esc_attr( lavabp_label( 'live' ) ) . '"'
			. ' data-ended="' . esc_attr__( 'Ended', 'lavacards-break-pages' ) . '"'
			. ' data-starts="' . esc_attr( lavabp_label( 'starts' ) ) . '"></span>';
	}
	return '<div class="lavabp-status">' . $html . '</div>';
}

/**
 * "12 of 30 spots left · $25–$60".
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_stats_html( $data ) {
	$parts = array();
	if ( lavabp_hidden( 'left' ) ) {
		$parts = array(); // Spots left hidden: price only.
	} elseif ( 'sold_only' === $data['mode'] ) {
		$parts[] = '<strong>' . esc_html(
			sprintf(
				/* translators: %s: number of spots sold. */
				_n( '%s spot sold', '%s spots sold', $data['spots_total'], 'lavacards-break-pages' ),
				number_format_i18n( $data['spots_total'] )
			)
		) . '</strong>';
	} elseif ( $data['spots_total'] ) {
		if ( 0 === $data['spots_left'] ) {
			$parts[] = '<strong class="lavabp-soldout">' . esc_html__( 'Sold out', 'lavacards-break-pages' ) . '</strong>';
		} else {
			$parts[] = '<strong>' . esc_html(
				sprintf(
					/* translators: 1: spots left, 2: total spots. */
					_n( '%1$s of %2$s spot left', '%1$s of %2$s spots left', $data['spots_left'], 'lavacards-break-pages' ),
					number_format_i18n( $data['spots_left'] ),
					number_format_i18n( $data['spots_total'] )
				)
			) . '</strong>';
		}
	}
	if ( null !== $data['price_min'] && ! lavabp_hidden( 'price' ) ) {
		$parts[] = esc_html(
			$data['price_min'] === $data['price_max']
				? lavabp_format_price( $data['price_min'] )
				/* translators: 1: lowest price, 2: highest price. */
				: sprintf( __( '%1$s – %2$s', 'lavacards-break-pages' ), lavabp_format_price( $data['price_min'] ), lavabp_format_price( $data['price_max'] ) )
		);
	}
	$html = $parts ? '<p class="lavabp-stats">' . implode( ' <span aria-hidden="true">·</span> ', $parts ) . '</p>' : '';
	return $html . lavabp_progress_html( $data );
}

/**
 * "Only 3 spots left!" badge and a bar showing how much has sold.
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_progress_html( $data ) {
	if ( 'sold_only' === $data['mode'] || ! $data['spots_total'] || 'ended' === $data['status'] || lavabp_hidden( 'left' ) ) {
		return '';
	}
	$html = '';
	$low  = (int) lavabp_get_setting( 'low_left' );
	if ( $low > 0 && $data['spots_left'] > 0 && $data['spots_left'] <= $low ) {
		$html .= '<p class="lavabp-low"><span class="lavabp-low__badge">' . esc_html(
			sprintf(
				/* translators: %s: number of spots left. */
				_n( 'Only %s spot left!', 'Only %s spots left!', $data['spots_left'], 'lavacards-break-pages' ),
				number_format_i18n( $data['spots_left'] )
			)
		) . '</span></p>';
	}
	if ( lavabp_get_setting( 'progress' ) ) {
		$sold  = $data['spots_total'] - $data['spots_left'];
		$pct   = (int) round( 100 * $sold / $data['spots_total'] );
		$html .= '<div class="lavabp-progress" role="img" aria-label="' . esc_attr(
			sprintf(
				/* translators: 1: spots sold, 2: total spots. */
				__( '%1$s of %2$s spots sold', 'lavacards-break-pages' ),
				number_format_i18n( $sold ),
				number_format_i18n( $data['spots_total'] )
			)
		) . '"><span class="lavabp-progress__bar" style="width:' . esc_attr( $pct ) . '%"></span></div>';
	}
	return $html;
}

/**
 * Join on Whatnot button.
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_button_html( $data ) {
	if ( ! $data['whatnot_url'] || 'ended' === $data['status'] ) {
		return '';
	}
	$label = lavabp_label( 'live' === $data['status'] ? 'watch' : 'join' );
	$class = 'theme' === $data['look'] ? 'lavabp-btn wp-element-button wp-block-button__link' : 'lavabp-btn';
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $data['whatnot_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
}

/**
 * Spot grid.
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_spots_html( $data ) {
	if ( lavabp_hidden( 'spots' ) ) {
		return '';
	}
	$sold_only = 'sold_only' === $data['mode'];
	$no_price  = lavabp_hidden( 'tile_price' );
	$items     = '';
	foreach ( $data['spots'] as $spot ) {
		$sold = 'sold' === $spot['status'];
		if ( $sold && $sold_only ) {
			$meta = ! $no_price && null !== $spot['price'] && $spot['price'] > 0 ? '<span class="lavabp-spot__state">' . esc_html( lavabp_format_price( $spot['price'] ) ) . '</span>' : '<span class="lavabp-spot__state">' . esc_html( lavabp_label( 'sold' ) ) . '</span>';
		} elseif ( $sold ) {
			$meta = '<span class="lavabp-spot__state">' . esc_html( lavabp_label( 'sold' ) ) . '</span>';
		} elseif ( null !== $spot['price'] && ! $no_price ) {
			$meta = '<span class="lavabp-spot__price">' . esc_html( lavabp_format_price( $spot['price'] ) ) . '</span>';
		} else {
			$meta = '<span class="lavabp-spot__state">' . esc_html( lavabp_label( 'available' ) ) . '</span>';
		}
		$items .= '<li class="lavabp-spot' . ( $sold ? ' is-sold' : '' ) . ( $sold_only ? ' is-tally' : '' ) . '">'
			. lavabp_spot_name_html( $spot['name'] )
			. '<span class="lavabp-spot__meta">' . $meta . '</span>'
			. '</li>';
	}

	$notes = '';
	if ( ! empty( $data['pending'] ) ) {
		$notes .= '<p class="lavabp-note">' . esc_html(
			sprintf(
				/* translators: %s: number of spots. */
				_n( '%s random spot sold, waiting for the draw.', '%s random spots sold, waiting for the draw.', $data['pending'], 'lavacards-break-pages' ),
				number_format_i18n( $data['pending'] )
			)
		) . '</p>';
	}
	if ( ! empty( $data['extra'] ) && ! lavabp_hidden( 'extra' ) ) {
		$notes .= '<p class="lavabp-note">' . esc_html__( 'Also sold:', 'lavacards-break-pages' ) . ' ' . esc_html( implode( ', ', array_slice( $data['extra'], 0, 30 ) ) ) . '</p>';
	}

	if ( '' === $items && '' === $notes ) {
		return ''; // No spots and nothing sold: no Spots section at all.
	}

	$heading = $sold_only ? __( 'Sold so far', 'lavacards-break-pages' ) : lavabp_label( 'spots' );
	if ( $sold_only && 'ended' === $data['status'] ) {
		$heading = __( 'Spots sold', 'lavacards-break-pages' );
	}
	return '<section class="lavabp-spots"><h2 class="lavabp-h">' . esc_html( $heading ) . '</h2>'
		. ( '' !== $items ? '<ul class="lavabp-grid">' . $items . '</ul>' : '' )
		. $notes . '</section>';
}

/**
 * A spot's name: the first part big, the rest small underneath
 * ("Obi-Wan Kenobi" over "D-O · Dryden Vos · …"), with the full name on hover.
 *
 * @param string $name Spot name.
 * @return string
 */
function lavabp_spot_name_html( $name ) {
	$label = lavabp_spot_label( $name );
	$rest  = trim( (string) preg_replace( '/^' . preg_quote( $label, '/' ) . '\s*[-\x{2013}\x{2014}]?\s*/u', '', trim( (string) $name ) ) );
	$html  = '<span class="lavabp-spot__name" title="' . esc_attr( $name ) . '">' . esc_html( '' !== $label ? $label : $name ) . '</span>';
	if ( '' !== $rest && $label !== $name ) {
		$rest  = preg_replace( '/\s+[-\x{2013}\x{2014}]\s+/u', ' · ', $rest );
		$html .= '<span class="lavabp-spot__more">' . esc_html( $rest ) . '</span>';
	}
	return '<span class="lavabp-spot__label">' . $html . '</span>';
}

/**
 * Full show: header card plus spot grid.
 *
 * @param int|WP_Post $post       Show.
 * @param array       $args       { show_title: bool, show_spots: bool }.
 * @return string
 */
function lavabp_render_show( $post, $args = array() ) {
	$args = wp_parse_args(
		$args,
		array(
			'show_title' => true,
			'show_spots' => true,
			'wide'       => false,
			'actions'    => null,
		)
	);
	if ( null === $args['actions'] ) {
		$args['actions'] = ! $args['show_title'];
	}
	$data = lavabp_get_show_data( $post );
	if ( ! $data ) {
		return '';
	}

	$show_img = ! lavabp_view_get( 'no_image' ) && lavabp_get_setting( 'image_page' ) && ! get_post_meta( $data['id'], '_lavabp_hide_image', true ) && ( $data['image_id'] || ! empty( $data['image_url'] ) );

	$title = $args['show_title'] ? '<h2 class="lavabp-title"><a href="' . esc_url( $data['url'] ) . '">' . esc_html( $data['title'] ) . '</a></h2>' : '';

	$html = '<article class="lavabp-show lavabp-show--' . esc_attr( $data['status'] ) . ( $show_img ? '' : ' lavabp-show--noimg' ) . '">'
		. ( $show_img ? '<div class="lavabp-media">' . lavabp_image_html( $data, 'large' ) . '</div>' : '' )
		. '<div class="lavabp-info">'
		. '<div data-lavabp-part="status">' . lavabp_status_html( $data ) . '</div>'
		. $title
		. lavabp_time_html( $data )
		. '<div data-lavabp-part="stats">' . lavabp_stats_html( $data ) . '</div>'
		. lavabp_button_html( $data )
		. ( $args['actions'] ? lavabp_actions_html( $data ) : '' )
		. '</div>'
		. '</article>';

	if ( $args['show_spots'] ) {
		$html .= '<div data-lavabp-part="spots">' . lavabp_spots_html( $data ) . '</div>';
	}

	// Pages for Whatnot shows refresh themselves while the show is selling.
	if ( 'whatnot' === $data['source'] && in_array( $data['status'], array( 'upcoming', 'live' ), true ) ) {
		$html = '<div class="lavabp-live" data-lavabp-refresh="' . esc_url( rest_url( 'lavacards-break-pages/v1/show/' . $data['id'] ) ) . '" data-lavabp-status="' . esc_attr( $data['status'] ) . '" data-lavabp-start="' . esc_attr( $data['start'] ) . '">' . $html . '</div>';
	}

	$wide = $args['wide'] && 'theme' !== $data['look'] && lavabp_get_setting( 'full_width' ) && ! lavabp_view();
	return lavabp_wrap( $html, 'lavabp--single' . ( $wide ? ' lavabp--wide' : '' ), $data['look'] );
}

/**
 * Shows listing.
 *
 * @param array $args { limit, when: upcoming|past|all, columns }.
 * @return string
 */
function lavabp_render_list( $args = array() ) {
	$args    = wp_parse_args(
		$args,
		array(
			'limit'   => 12,
			'when'    => 'upcoming',
			'columns' => 3,
		)
	);
	$limit   = max( 1, min( 100, (int) $args['limit'] ) );
	$columns = max( 1, min( 4, (int) $args['columns'] ) );
	$when    = in_array( $args['when'], array( 'upcoming', 'past', 'all' ), true ) ? $args['when'] : 'upcoming';

	$query = array(
		'post_type'      => LAVABP_POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => $limit,
		'meta_key'       => '_lavabp_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
		'orderby'        => 'meta_value_num',
		'order'          => 'upcoming' === $when ? 'ASC' : 'DESC',
		'no_found_rows'  => true,
	);

	// "Upcoming" includes shows that are live now.
	$cutoff = time() - (int) round( (float) lavabp_get_setting( 'duration_hours' ) * HOUR_IN_SECONDS );
	if ( 'upcoming' === $when ) {
		$query['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_lavabp_start',
				'value'   => $cutoff,
				'compare' => '>',
				'type'    => 'NUMERIC',
			),
		);
	} elseif ( 'past' === $when ) {
		$query['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			array(
				'key'     => '_lavabp_start',
				'value'   => array( 1, $cutoff ),
				'compare' => 'BETWEEN',
				'type'    => 'NUMERIC',
			),
		);
	}

	$posts = get_posts( apply_filters( 'lavabp_list_query', $query, $args ) );

	// Hide shows marked finished from the upcoming list.
	$cards = '';
	foreach ( $posts as $post ) {
		$data = lavabp_get_show_data( $post );
		if ( ! $data || ( 'upcoming' === $when && 'ended' === $data['status'] ) ) {
			continue;
		}
		$cards .= '<article class="lavabp-card lavabp-show--' . esc_attr( $data['status'] ) . '">'
			. ( lavabp_get_setting( 'image_list' ) && ! lavabp_view_get( 'no_image' ) ? '<a class="lavabp-card__media" href="' . esc_url( $data['url'] ) . '" tabindex="-1" aria-hidden="true">' . lavabp_image_html( $data, 'medium_large' ) . '</a>' : '' )
			. '<div class="lavabp-card__body">'
			. lavabp_status_html( $data )
			. '<h3 class="lavabp-title"><a href="' . esc_url( $data['url'] ) . '">' . esc_html( $data['title'] ) . '</a></h3>'
			. lavabp_time_html( $data )
			. lavabp_stats_html( $data )
			. '<div class="lavabp-card__actions">'
			. '<a class="lavabp-link" href="' . esc_url( $data['url'] ) . '">' . esc_html( lavabp_label( 'see_spots' ) ) . '</a>'
			. lavabp_button_html( $data )
			. '</div>'
			. '</div>'
			. '</article>';
	}

	if ( '' === $cards ) {
		$empty = 'past' === $when ? __( 'No past shows yet.', 'lavacards-break-pages' ) : __( 'No shows booked right now. Check back soon!', 'lavacards-break-pages' );
		return lavabp_wrap( '<p class="lavabp-empty">' . esc_html( $empty ) . '</p>', 'lavabp--list' );
	}

	return lavabp_wrap( '<div class="lavabp-cards" style="--lavabp-cols:' . (int) $columns . '">' . $cards . '</div>', 'lavabp--list' );
}

/**
 * Just the spot grid of a show (with spots left), for product pages and page builders.
 * Updates itself while a Whatnot show is selling.
 *
 * @param int|WP_Post $post Show.
 * @return string
 */
function lavabp_render_spots( $post ) {
	$data = lavabp_get_show_data( $post );
	if ( ! $data ) {
		return '';
	}
	$spots = lavabp_spots_html( $data );
	if ( '' === $spots ) {
		return '';
	}
	$html = '<div class="lavabp-info lavabp-info--slim" data-lavabp-part="stats">' . lavabp_stats_html( $data ) . '</div>'
		. '<div data-lavabp-part="spots">' . $spots . '</div>';
	if ( 'whatnot' === $data['source'] && in_array( $data['status'], array( 'upcoming', 'live' ), true ) ) {
		$html = '<div class="lavabp-live" data-lavabp-refresh="' . esc_url( rest_url( 'lavacards-break-pages/v1/show/' . $data['id'] ) ) . '" data-lavabp-status="' . esc_attr( $data['status'] ) . '" data-lavabp-start="' . esc_attr( $data['start'] ) . '">' . $html . '</div>';
	}
	return lavabp_wrap( $html, 'lavabp--spots-only', $data['look'] );
}
