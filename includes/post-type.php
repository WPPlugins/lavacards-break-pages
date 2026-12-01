<?php
/**
 * The Shows post type.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'lavabp_register_post_type' );

/**
 * Register the Shows post type.
 */
function lavabp_register_post_type() {
	$labels = array(
		'name'               => __( 'Shows', 'lavacards-break-pages' ),
		'singular_name'      => __( 'Show', 'lavacards-break-pages' ),
		'menu_name'          => __( 'Shows', 'lavacards-break-pages' ),
		'add_new'            => __( 'Add New', 'lavacards-break-pages' ),
		'add_new_item'       => __( 'Add New Show', 'lavacards-break-pages' ),
		'edit_item'          => __( 'Edit Show', 'lavacards-break-pages' ),
		'new_item'           => __( 'New Show', 'lavacards-break-pages' ),
		'view_item'          => __( 'View Show', 'lavacards-break-pages' ),
		'view_items'         => __( 'View Shows', 'lavacards-break-pages' ),
		'search_items'       => __( 'Search Shows', 'lavacards-break-pages' ),
		'not_found'          => __( 'No shows found.', 'lavacards-break-pages' ),
		'not_found_in_trash' => __( 'No shows found in Trash.', 'lavacards-break-pages' ),
		'all_items'          => __( 'All Shows', 'lavacards-break-pages' ),
		'featured_image'     => __( 'Show image', 'lavacards-break-pages' ),
		'set_featured_image' => __( 'Set show image', 'lavacards-break-pages' ),
	);

	register_post_type(
		LAVABP_POST_TYPE,
		array(
			'labels'       => $labels,
			'public'       => true,
			'show_in_rest' => true,
			'has_archive'  => false,
			'rewrite'      => array(
				'slug'       => lavabp_get_setting( 'slug' ),
				'with_front' => false,
			),
			'menu_icon'    => 'dashicons-tickets-alt',
			'supports'     => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
		)
	);

	$meta = array(
		'_lavabp_start'       => 'integer',
		'_lavabp_whatnot_url' => 'string',
		'_lavabp_ended'       => 'boolean',
	);
	foreach ( $meta as $key => $type ) {
		register_post_meta(
			LAVABP_POST_TYPE,
			$key,
			array(
				'type'          => $type,
				'single'        => true,
				'show_in_rest'  => false,
				'auth_callback' => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}

add_filter( 'use_block_editor_for_post_type', 'lavabp_use_classic_editor', 10, 2 );

/**
 * Use the classic editor for shows, so the show details and spots are right
 * there on screen rather than folded away under the block editor.
 *
 * @param bool   $use_block_editor Use block editor.
 * @param string $post_type Post type.
 * @return bool
 */
function lavabp_use_classic_editor( $use_block_editor, $post_type ) {
	if ( LAVABP_POST_TYPE === $post_type ) {
		return (bool) apply_filters( 'lavabp_use_block_editor', false );
	}
	return $use_block_editor;
}
