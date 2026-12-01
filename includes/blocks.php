<?php
/**
 * Blocks: Break Show and Break Shows List (rendered on the server).
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lavabp_register_blocks' );

/**
 * Register both blocks.
 */
function lavabp_register_blocks() {
	wp_register_script(
		'lavabp-blocks',
		LAVABP_URL . 'assets/js/blocks.js',
		array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-data', 'wp-i18n' ),
		LAVABP_VERSION,
		true
	);
	wp_set_script_translations( 'lavabp-blocks', 'lavacards-break-pages' );

	register_block_type(
		LAVABP_DIR . 'blocks/show',
		array( 'render_callback' => 'lavabp_render_show_block' )
	);
	register_block_type(
		LAVABP_DIR . 'blocks/shows',
		array( 'render_callback' => 'lavabp_render_shows_block' )
	);
}

add_action( 'enqueue_block_assets', 'lavabp_block_editor_styles' );

/**
 * Front-end styles inside the editor so previews look right.
 */
function lavabp_block_editor_styles() {
	if ( ! is_admin() ) {
		return; // On the front end styles load only where a show is shown.
	}
	wp_enqueue_style( 'lavabp-front', LAVABP_URL . 'assets/css/front-base.css', array(), LAVABP_VERSION );
	foreach ( array_keys( lavabp_looks() ) as $look ) {
		if ( lavabp_look_css( $look ) ) {
			wp_enqueue_style( 'lavabp-look-' . $look, LAVABP_URL . lavabp_look_css( $look ), array( 'lavabp-front' ), LAVABP_VERSION );
		}
	}
}

/**
 * Break Show block.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function lavabp_render_show_block( $attrs ) {
	$html = lavabp_shortcode_show(
		array(
			'id'    => isset( $attrs['showId'] ) ? (int) $attrs['showId'] : 0,
			'spots' => ( ! isset( $attrs['spots'] ) || $attrs['spots'] ) ? 'yes' : 'no',
		)
	);
	return $html ? '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>' : '';
}

/**
 * Break Shows List block.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function lavabp_render_shows_block( $attrs ) {
	$html = lavabp_render_list(
		array(
			'when'    => isset( $attrs['when'] ) ? $attrs['when'] : 'upcoming',
			'limit'   => isset( $attrs['limit'] ) ? (int) $attrs['limit'] : 12,
			'columns' => isset( $attrs['columns'] ) ? (int) $attrs['columns'] : 3,
		)
	);
	return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
}
