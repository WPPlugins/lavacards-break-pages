<?php
/**
 * Uninstall: remove settings and the Whatnot key. Shows and the Shows page are kept, as they are the site owner's content.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'lavabp_settings' );
delete_option( 'lavabp_page_id' );
delete_option( 'lavabp_page_created' );
delete_option( 'lavabp_flush_rewrite' );
delete_option( 'lavabp_whatnot_key' );
delete_option( 'lavabp_wn_state' );
delete_option( 'lavabp_version' );
delete_option( 'lavabp_notify_keys' );
delete_option( 'lavabp_setup' );
delete_option( 'lavabp_setup_look' );
delete_option( 'lavabp_setup_dismissed' );
wp_clear_scheduled_hook( 'lavabp_wn_cron' );
wp_clear_scheduled_hook( 'lavabp_tick' );
