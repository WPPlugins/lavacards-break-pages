<?php
/**
 * Add to calendar, share previews (Open Graph / Twitter cards) and the Share button.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One line about a show for previews and calendars: "Live on Whatnot · Sat 29 Nov, 7:30 pm ACDT · 12 of 30 spots left".
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_share_text( $data ) {
	$bits = array();
	if ( 'live' === $data['status'] ) {
		$bits[] = __( 'Live now on Whatnot', 'lavacards-break-pages' );
	} elseif ( 'ended' === $data['status'] ) {
		$bits[] = __( 'Live break on Whatnot (ended)', 'lavacards-break-pages' );
	} else {
		$bits[] = __( 'Live break on Whatnot', 'lavacards-break-pages' );
	}
	if ( $data['start'] && 'ended' !== $data['status'] ) {
		$bits[] = wp_date( 'D j M, ' . get_option( 'time_format' ) . ' T', $data['start'] );
	}
	if ( 'list' === $data['mode'] && $data['spots_total'] && 'ended' !== $data['status'] ) {
		$bits[] = 0 === $data['spots_left']
			? __( 'Sold out', 'lavacards-break-pages' )
			/* translators: 1: spots left, 2: total spots. */
			: sprintf( _n( '%1$s of %2$s spot left', '%1$s of %2$s spots left', $data['spots_left'], 'lavacards-break-pages' ), number_format_i18n( $data['spots_left'] ), number_format_i18n( $data['spots_total'] ) );
	}
	return implode( ' · ', $bits );
}

/* ---------- Add to calendar ---------- */

/**
 * Google Calendar link for a show.
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_google_calendar_url( $data ) {
	$end = $data['start'] + (int) round( (float) lavabp_get_setting( 'duration_hours' ) * HOUR_IN_SECONDS );
	return add_query_arg(
		array(
			'action'   => 'TEMPLATE',
			'text'     => rawurlencode( html_entity_decode( $data['title'], ENT_QUOTES, 'UTF-8' ) ),
			'dates'    => gmdate( 'Ymd\THis\Z', $data['start'] ) . '/' . gmdate( 'Ymd\THis\Z', $end ),
			'details'  => rawurlencode( lavabp_calendar_details( $data ) ),
			'location' => rawurlencode( $data['whatnot_url'] ? $data['whatnot_url'] : $data['url'] ),
		),
		'https://calendar.google.com/calendar/render'
	);
}

/**
 * Calendar event description.
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_calendar_details( $data ) {
	$lines = array();
	if ( $data['whatnot_url'] ) {
		/* translators: %s: Whatnot link. */
		$lines[] = sprintf( __( 'Join on Whatnot: %s', 'lavacards-break-pages' ), $data['whatnot_url'] );
	}
	/* translators: %s: show page link. */
	$lines[] = sprintf( __( 'Spots: %s', 'lavacards-break-pages' ), $data['url'] );
	return implode( "\n", $lines );
}

/**
 * Link to download the .ics file (Apple Calendar, Outlook).
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_ics_url( $data ) {
	return add_query_arg( 'lavabp_ics', (int) $data['id'], home_url( '/' ) );
}

add_action( 'template_redirect', 'lavabp_serve_ics' );

/**
 * Serve a show as an .ics calendar file.
 */
function lavabp_serve_ics() {
	if ( empty( $_GET['lavabp_ics'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- public, read-only download.
		return;
	}
	$id = absint( $_GET['lavabp_ics'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( LAVABP_POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return;
	}
	$data = lavabp_get_show_data( $id );
	if ( ! $data || ! $data['start'] ) {
		return;
	}
	$end   = $data['start'] + (int) round( (float) lavabp_get_setting( 'duration_hours' ) * HOUR_IN_SECONDS );
	$esc   = function ( $text ) {
		$text = html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
		return str_replace( array( '\\', ';', ',', "\r\n", "\n" ), array( '\\\\', '\;', '\,', '\n', '\n' ), $text );
	};
	$host  = wp_parse_url( home_url(), PHP_URL_HOST );
	$lines = array(
		'BEGIN:VCALENDAR',
		'VERSION:2.0',
		'PRODID:-//lava.cards//lava.cards Break Pages//EN',
		'CALSCALE:GREGORIAN',
		'METHOD:PUBLISH',
		'BEGIN:VEVENT',
		'UID:show-' . $data['id'] . '@' . $host,
		'DTSTAMP:' . gmdate( 'Ymd\THis\Z' ),
		'DTSTART:' . gmdate( 'Ymd\THis\Z', $data['start'] ),
		'DTEND:' . gmdate( 'Ymd\THis\Z', $end ),
		'SUMMARY:' . $esc( $data['title'] ),
		'DESCRIPTION:' . $esc( lavabp_calendar_details( $data ) ),
		'LOCATION:' . $esc( $data['whatnot_url'] ? $data['whatnot_url'] : $data['url'] ),
		'URL:' . ( $data['whatnot_url'] ? $data['whatnot_url'] : $data['url'] ),
		'BEGIN:VALARM',
		'TRIGGER:-PT15M',
		'ACTION:DISPLAY',
		'DESCRIPTION:' . $esc( $data['title'] ),
		'END:VALARM',
		'END:VEVENT',
		'END:VCALENDAR',
	);
	nocache_headers();
	header( 'Content-Type: text/calendar; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( get_post_field( 'post_name', $id ) ) . '.ics"' );
	echo implode( "\r\n", $lines ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- calendar file, each field escaped for iCalendar above.
	exit;
}

/**
 * Add to calendar + Share, under the Join button on a show's page.
 *
 * @param array $data Show data.
 * @return string
 */
function lavabp_actions_html( $data ) {
	$html = '';
	if ( $data['start'] && 'upcoming' === $data['status'] && ! lavabp_hidden( 'cal' ) ) {
		$html .= '<details class="lavabp-cal"><summary>' . esc_html__( 'Add to calendar', 'lavacards-break-pages' ) . '</summary><div class="lavabp-cal__menu">'
			. '<a href="' . esc_url( lavabp_google_calendar_url( $data ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'Google Calendar', 'lavacards-break-pages' ) . '</a>'
			. '<a href="' . esc_url( lavabp_ics_url( $data ) ) . '" download>' . esc_html__( 'Apple / Outlook (.ics)', 'lavacards-break-pages' ) . '</a>'
			. '</div></details>';
	}
	if ( 'ended' !== $data['status'] && ! lavabp_hidden( 'share' ) ) {
		$html .= '<button type="button" class="lavabp-share" data-url="' . esc_url( $data['url'] ) . '" data-title="' . esc_attr( html_entity_decode( $data['title'], ENT_QUOTES, 'UTF-8' ) ) . '" data-text="' . esc_attr( lavabp_share_text( $data ) ) . '" data-copied="' . esc_attr__( 'Link copied', 'lavacards-break-pages' ) . '">' . esc_html__( 'Share', 'lavacards-break-pages' ) . '</button>';
	}
	return '' !== $html ? '<div class="lavabp-actions">' . $html . '</div>' : '';
}

/* ---------- Share previews ---------- */

/**
 * Whether an SEO plugin already prints Open Graph tags.
 *
 * @return bool
 */
function lavabp_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || class_exists( 'Jetpack_Open_Graph' );
}

add_action( 'wp_head', 'lavabp_open_graph', 4 );

/**
 * Open Graph and Twitter card tags on a show's page, so shared links show the image, title and time.
 */
function lavabp_open_graph() {
	if ( ! is_singular( LAVABP_POST_TYPE ) ) {
		return;
	}
	/**
	 * Whether Break Pages prints its own share tags (off when an SEO plugin does it).
	 *
	 * @param bool $print Print tags.
	 */
	if ( ! apply_filters( 'lavabp_output_og_tags', ! lavabp_seo_plugin_active() ) ) {
		return;
	}
	$data = lavabp_get_show_data( get_queried_object_id() );
	if ( ! $data ) {
		return;
	}
	$title = html_entity_decode( $data['title'], ENT_QUOTES, 'UTF-8' );
	$desc  = lavabp_share_text( $data );
	$tags  = array(
		'og:type'             => 'website',
		'og:site_name'        => get_bloginfo( 'name' ),
		'og:title'            => $title,
		'og:description'      => $desc,
		'og:url'              => $data['url'],
		'twitter:card'        => 'summary_large_image',
		'twitter:title'       => $title,
		'twitter:description' => $desc,
	);
	if ( $data['image_id'] ) {
		$img = wp_get_attachment_image_src( $data['image_id'], 'large' );
		if ( $img ) {
			$tags['og:image']        = $img[0];
			$tags['og:image:width']  = $img[1];
			$tags['og:image:height'] = $img[2];
			$tags['twitter:image']   = $img[0];
		}
	} elseif ( ! empty( $data['image_url'] ) ) {
		$tags['og:image']      = $data['image_url'];
		$tags['twitter:image'] = $data['image_url'];
	}
	foreach ( $tags as $prop => $value ) {
		$attr = 0 === strpos( $prop, 'og:' ) ? 'property' : 'name';
		printf( '<meta %1$s="%2$s" content="%3$s">' . "\n", esc_attr( $attr ), esc_attr( $prop ), esc_attr( $value ) );
	}
	printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );
}

/* With an SEO plugin, put the show's time and spots into its share description. */
add_filter( 'wpseo_opengraph_desc', 'lavabp_seo_desc' );
add_filter( 'wpseo_twitter_description', 'lavabp_seo_desc' );
add_filter( 'rank_math/opengraph/facebook/og_description', 'lavabp_seo_desc' );
add_filter( 'rank_math/opengraph/twitter/twitter_description', 'lavabp_seo_desc' );

/**
 * Share description from SEO plugins, for show pages.
 *
 * @param string $desc Description.
 * @return string
 */
function lavabp_seo_desc( $desc ) {
	if ( ! is_singular( LAVABP_POST_TYPE ) ) {
		return $desc;
	}
	$data = lavabp_get_show_data( get_queried_object_id() );
	return $data ? lavabp_share_text( $data ) : $desc;
}
