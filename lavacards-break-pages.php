<?php
/**
 * Plugin Name:       lava.cards Break Pages for Whatnot
 * Plugin URI:        https://lava.cards/break-pages/
 * Description:       Show pages for live card breakers. Connect Whatnot and every show gets its own page on your site, with a countdown, join button and spots crossed off live as they sell.
 * Version:           1.0.3
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            lava.cards
 * Author URI:        https://lava.cards/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       lavacards-break-pages
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LAVABP_VERSION', '1.0.3' );
define( 'LAVABP_FILE', __FILE__ );
define( 'LAVABP_DIR', plugin_dir_path( __FILE__ ) );
define( 'LAVABP_URL', plugin_dir_url( __FILE__ ) );
define( 'LAVABP_POST_TYPE', 'lavabp_show' );

require_once LAVABP_DIR . 'includes/settings.php';
require_once LAVABP_DIR . 'includes/customise.php';
require_once LAVABP_DIR . 'includes/data.php';
require_once LAVABP_DIR . 'includes/matching.php';
require_once LAVABP_DIR . 'includes/lists.php';
require_once LAVABP_DIR . 'includes/whatnot.php';
require_once LAVABP_DIR . 'includes/post-type.php';
require_once LAVABP_DIR . 'includes/admin.php';
require_once LAVABP_DIR . 'includes/render.php';
require_once LAVABP_DIR . 'includes/frontend.php';
require_once LAVABP_DIR . 'includes/sharing.php';
require_once LAVABP_DIR . 'includes/bar.php';
require_once LAVABP_DIR . 'includes/blocks.php';
require_once LAVABP_DIR . 'includes/find.php';
require_once LAVABP_DIR . 'includes/elementor.php';
require_once LAVABP_DIR . 'includes/setup.php';
require_once LAVABP_DIR . 'includes/tick.php';
require_once LAVABP_DIR . 'includes/woocommerce.php';
require_once LAVABP_DIR . 'includes/notify.php';

add_action( 'admin_init', 'lavabp_maybe_upgrade' );

/**
 * One-off jobs after an update.
 */
function lavabp_maybe_upgrade() {
	$was = (string) get_option( 'lavabp_version', '0' );
	if ( version_compare( $was, LAVABP_VERSION, '>=' ) ) {
		return;
	}
	update_option( 'lavabp_version', LAVABP_VERSION );
	// 0.7.0: spot names were cut at 120 characters before; read sheet lists again in full.
	if ( version_compare( $was, '0.7.0', '<' ) && function_exists( 'lavabp_all_lists' ) ) {
		foreach ( lavabp_all_lists() as $list ) {
			if ( 'sheet' === get_post_meta( $list->ID, '_lavabp_list_source', true ) ) {
				lavabp_refresh_sheet_list( $list->ID );
			}
		}
	}
	// 0.8.2: shows fit the theme's width by default instead of going edge to edge.
	if ( '0' !== $was && version_compare( $was, '0.8.2', '<' ) ) {
		$s = get_option( 'lavabp_settings' );
		if ( is_array( $s ) && ! empty( $s['full_width'] ) ) {
			$s['full_width'] = 0;
			update_option( 'lavabp_settings', $s );
		}
	}
}

register_activation_hook( __FILE__, 'lavabp_activate' );
register_deactivation_hook( __FILE__, 'lavabp_deactivate' );

/**
 * Register the post type and flush rewrite rules so show URLs work straight away.
 */
function lavabp_activate() {
	lavabp_register_post_type();
	lavabp_create_listing_page();
	flush_rewrite_rules();
}

/**
 * Make a "Shows" page with the shows listing on it, once.
 */
function lavabp_create_listing_page() {
	$page_id = (int) get_option( 'lavabp_page_id' );
	if ( $page_id && get_post( $page_id ) ) {
		return;
	}
	if ( get_option( 'lavabp_page_created' ) ) {
		return; // Made before and since deleted by the site owner: leave it.
	}
	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => __( 'Shows', 'lavacards-break-pages' ),
			'post_name'    => lavabp_get_setting( 'slug' ),
			'post_content' => "<!-- wp:lavacards-break-pages/shows {\"align\":\"wide\"} /-->\n\n<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html__( 'Past shows', 'lavacards-break-pages' ) . "</h2>\n<!-- /wp:heading -->\n\n<!-- wp:lavacards-break-pages/shows {\"when\":\"past\",\"limit\":6,\"align\":\"wide\"} /-->",
		)
	);
	if ( $page_id && ! is_wp_error( $page_id ) ) {
		update_option( 'lavabp_page_id', (int) $page_id );
		update_option( 'lavabp_page_created', 1 );
	}
}

/**
 * Remove our rewrite rules on deactivation.
 */
function lavabp_deactivate() {
	wp_clear_scheduled_hook( 'lavabp_wn_cron' );
	wp_clear_scheduled_hook( 'lavabp_tick' );
	unregister_post_type( LAVABP_POST_TYPE );
	flush_rewrite_rules();
}
