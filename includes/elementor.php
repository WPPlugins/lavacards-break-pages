<?php
/**
 * Elementor: Break Shows, Break Show and Find a Spot widgets.
 * Loaded only when Elementor is active.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'elementor/widgets/register', 'lavabp_elementor_widgets' );

/**
 * Register the widgets.
 *
 * @param object $manager Elementor widgets manager.
 */
function lavabp_elementor_widgets( $manager ) {
	if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
		return;
	}
	require_once LAVABP_DIR . 'includes/elementor-widgets.php';
	$manager->register( new LAVABP_Elementor_Shows() );
	$manager->register( new LAVABP_Elementor_Show() );
	$manager->register( new LAVABP_Elementor_Find() );
	$manager->register( new LAVABP_Elementor_Spots() );
}

add_action( 'elementor/elements/categories_registered', 'lavabp_elementor_category' );

/**
 * A "Break Pages" group in the Elementor panel.
 *
 * @param object $elements Elements manager.
 */
function lavabp_elementor_category( $elements ) {
	$elements->add_category(
		'lavacards-break-pages',
		array(
			'title' => __( 'Break Pages', 'lavacards-break-pages' ),
			'icon'  => 'eicon-calendar',
		)
	);
}

add_action( 'elementor/editor/after_enqueue_styles', 'lavabp_elementor_preview_styles' );
add_action( 'elementor/preview/enqueue_styles', 'lavabp_elementor_preview_styles' );

/**
 * Styles inside the Elementor editor preview.
 */
function lavabp_elementor_preview_styles() {
	lavabp_register_front_assets();
	wp_enqueue_style( 'lavabp-front' );
	foreach ( array_keys( lavabp_looks() ) as $look ) {
		if ( wp_style_is( 'lavabp-look-' . $look, 'registered' ) ) {
			wp_enqueue_style( 'lavabp-look-' . $look );
		}
	}
	wp_enqueue_script( 'lavabp-front' );
}

/**
 * Shows for a picker: id => title.
 *
 * @return array
 */
function lavabp_elementor_show_options() {
	$out   = array(
		'current' => __( 'This page\'s show (for show page and product templates)', 'lavacards-break-pages' ),
		0         => __( 'Next show (changes automatically)', 'lavacards-break-pages' ),
	);
	$posts = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 50,
		)
	);
	foreach ( $posts as $p ) {
		$out[ $p->ID ] = html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' );
	}
	return $out;
}
