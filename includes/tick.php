<?php
/**
 * A five-minute tick for jobs that follow the clock (a show going live,
 * finishing), used by shop products and announcements.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lavabp_schedule_tick', 30 );

/**
 * Run the tick only while something needs it.
 */
function lavabp_schedule_tick() {
	$need = ( function_exists( 'lavabp_woo_on' ) && lavabp_woo_on() ) || ( function_exists( 'lavabp_notify_on' ) && lavabp_notify_on() );
	$next = wp_next_scheduled( 'lavabp_tick' );
	if ( $need && ! $next ) {
		wp_schedule_event( time() + 60, 'lavabp_5min', 'lavabp_tick' );
	} elseif ( ! $need && $next ) {
		wp_clear_scheduled_hook( 'lavabp_tick' );
	}
}
