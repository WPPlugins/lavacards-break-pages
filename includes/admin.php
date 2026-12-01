<?php
/**
 * Show editor: details and spots meta box, list columns, duplicate action.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'add_meta_boxes', 'lavabp_add_meta_boxes' );

/**
 * Add the show details and spots boxes.
 */
function lavabp_add_meta_boxes() {
	add_meta_box( 'lavabp-details', __( 'Show details', 'lavacards-break-pages' ), 'lavabp_details_box', LAVABP_POST_TYPE, 'normal', 'high' );
	add_meta_box( 'lavabp-spots', __( 'Spots', 'lavacards-break-pages' ), 'lavabp_spots_box', LAVABP_POST_TYPE, 'normal', 'high' );
	global $post;
	if ( $post && get_post_meta( $post->ID, '_lavabp_wn_id', true ) ) {
		add_meta_box( 'lavabp-wn', __( 'From Whatnot', 'lavacards-break-pages' ), 'lavabp_wn_box', LAVABP_POST_TYPE, 'side', 'high' );
	}
}

/**
 * Side box for shows brought in from Whatnot.
 *
 * @param WP_Post $post Show.
 */
function lavabp_wn_box( $post ) {
	$data  = lavabp_get_show_data( $post );
	$sales = get_post_meta( $post->ID, '_lavabp_sales', true );
	$count = is_array( $sales ) ? count( $sales ) : 0;
	$state = array(
		'scheduled' => __( 'Scheduled', 'lavacards-break-pages' ),
		'live'      => __( 'Live', 'lavacards-break-pages' ),
		'ended'     => __( 'Ended', 'lavacards-break-pages' ),
		'stopped'   => __( 'Ended', 'lavacards-break-pages' ),
		'cancelled' => __( 'Cancelled', 'lavacards-break-pages' ),
	);
	$wn    = isset( $state[ $data['wn_state'] ] ) ? $state[ $data['wn_state'] ] : $data['wn_state'];
	echo '<div class="lavabp-wn-box">';
	/* translators: %s: show status on Whatnot. */
	echo '<p>' . esc_html( sprintf( __( 'On Whatnot: %s', 'lavacards-break-pages' ), $wn ) ) . '</p>';
	/* translators: %s: number of spots. */
	echo '<p>' . esc_html( sprintf( _n( '%s spot sold so far.', '%s spots sold so far.', $count, 'lavacards-break-pages' ), number_format_i18n( $count ) ) ) . '</p>';
	if ( $data['pending'] ) {
		/* translators: %s: number of spots. */
		echo '<p>' . esc_html( sprintf( _n( '%s random spot waiting for its draw.', '%s random spots waiting for their draw.', $data['pending'], 'lavacards-break-pages' ), number_format_i18n( $data['pending'] ) ) ) . '</p>';
	}
	if ( $data['extra'] ) {
		echo '<p><strong>' . esc_html__( 'Sold but not on your spot list:', 'lavacards-break-pages' ) . '</strong> ' . esc_html( implode( ', ', array_slice( $data['extra'], 0, 20 ) ) ) . '</p>';
		echo '<p class="description">' . esc_html__( 'Check the spot names match the names used in your Whatnot listings.', 'lavacards-break-pages' ) . '</p>';
	}
	echo '<p class="description">' . esc_html__( 'Title, start time, image and link follow Whatnot. Change the title or image here and they stay as you set them.', 'lavacards-break-pages' ) . '</p>';
	echo '</div>';
}

/**
 * Show details box: start time, Whatnot link, finished.
 *
 * @param WP_Post $post Show.
 */
function lavabp_details_box( $post ) {
	wp_nonce_field( 'lavabp_save_show', 'lavabp_nonce' );
	$start = (int) get_post_meta( $post->ID, '_lavabp_start', true );
	$local = $start ? wp_date( 'Y-m-d\TH:i', $start ) : '';
	$url   = (string) get_post_meta( $post->ID, '_lavabp_whatnot_url', true );
	$ended = (bool) get_post_meta( $post->ID, '_lavabp_ended', true );
	$tz    = wp_timezone_string();
	?>
	<table class="form-table lavabp-details" role="presentation">
		<tr>
			<th scope="row"><label for="lavabp-start"><?php esc_html_e( 'Start time', 'lavacards-break-pages' ); ?></label></th>
			<td>
				<input type="datetime-local" id="lavabp-start" name="lavabp_start" value="<?php echo esc_attr( $local ); ?>">
				<p class="description">
					<?php
					/* translators: %s: time zone name. */
					printf( esc_html__( 'In your site\'s time zone (%s).', 'lavacards-break-pages' ), esc_html( $tz ) );
					?>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="lavabp-whatnot-url"><?php esc_html_e( 'Whatnot link', 'lavacards-break-pages' ); ?></label></th>
			<td>
				<input type="url" id="lavabp-whatnot-url" class="large-text" name="lavabp_whatnot_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://www.whatnot.com/live/…">
				<p class="description"><?php esc_html_e( 'The show\'s link from Whatnot (Share → Copy link). The "Join on Whatnot" button opens it.', 'lavacards-break-pages' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="lavabp-look"><?php esc_html_e( 'Look', 'lavacards-break-pages' ); ?></label></th>
			<td>
				<?php
				$own_look = (string) get_post_meta( $post->ID, '_lavabp_look', true );
				$list_id  = (int) get_post_meta( $post->ID, '_lavabp_list_id', true );
				$inherit  = $list_id ? (string) get_post_meta( $list_id, '_lavabp_list_look', true ) : '';
				$names    = lavabp_look_names();
				$default  = isset( $names[ $inherit ] ) ? $names[ $inherit ] : $names[ lavabp_get_setting( 'theme' ) ];
				?>
				<select id="lavabp-look" name="lavabp_look">
					<option value="" <?php selected( $own_look, '' ); ?>>
						<?php
						/* translators: %s: look name. */
						echo esc_html( sprintf( isset( $names[ $inherit ] ) ? __( 'Same as its spot list (%s)', 'lavacards-break-pages' ) : __( 'Site default (%s)', 'lavacards-break-pages' ), $default ) );
						?>
					</option>
					<?php foreach ( $names as $key => $name ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $own_look, $key ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php esc_html_e( 'How this show\'s page looks. Pick a board look to match the board you use on stream for this break.', 'lavacards-break-pages' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Image', 'lavacards-break-pages' ); ?></th>
			<td><label><input type="checkbox" name="lavabp_hide_image" value="1" <?php checked( (bool) get_post_meta( $post->ID, '_lavabp_hide_image', true ) ); ?>> <?php esc_html_e( 'Hide the image on this show\'s page', 'lavacards-break-pages' ); ?></label></td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Finished', 'lavacards-break-pages' ); ?></th>
			<td><label><input type="checkbox" name="lavabp_ended" value="1" <?php checked( $ended ); ?>> <?php esc_html_e( 'Show has finished', 'lavacards-break-pages' ); ?></label></td>
		</tr>
	</table>
	<?php
}

/**
 * Spots box: editable table plus paste and ready-made lists.
 *
 * @param WP_Post $post Show.
 */
function lavabp_spots_box( $post ) {
	$spots   = lavabp_get_spots( $post->ID );
	$is_list = LAVABP_LIST_TYPE === $post->post_type;
	$list_id = $is_list ? 0 : (int) get_post_meta( $post->ID, '_lavabp_list_id', true );
	if ( ! $is_list ) :
		$lists = lavabp_all_lists();
		?>
		<div class="lavabp-list-pick">
			<label for="lavabp-list-id"><strong><?php esc_html_e( 'Spot list', 'lavacards-break-pages' ); ?></strong></label>
			<select id="lavabp-list-id" name="lavabp_list_id">
				<option value="0" <?php selected( $list_id, 0 ); ?>><?php esc_html_e( 'Spots for this show only (below)', 'lavacards-break-pages' ); ?></option>
				<?php foreach ( $lists as $list ) : ?>
					<option value="<?php echo esc_attr( $list->ID ); ?>" <?php selected( $list_id, $list->ID ); ?>>
						<?php
						echo esc_html( $list->post_title ? $list->post_title : __( '(no name)', 'lavacards-break-pages' ) );
						echo 'sheet' === get_post_meta( $list->ID, '_lavabp_list_source', true ) ? ' — ' . esc_html__( 'Google Sheet', 'lavacards-break-pages' ) : '';
						?>
					</option>
				<?php endforeach; ?>
			</select>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . LAVABP_LIST_TYPE ) ); ?>" target="_blank"><?php esc_html_e( 'Create a new list', 'lavacards-break-pages' ); ?></a>
			<?php if ( $list_id ) : ?>
				· <a href="<?php echo esc_url( get_edit_post_link( $list_id ) ); ?>" target="_blank"><?php esc_html_e( 'Edit this list', 'lavacards-break-pages' ); ?></a>
			<?php endif; ?>
			<p class="description">
				<?php
				echo get_post_meta( $post->ID, '_lavabp_wn_id', true )
					? esc_html__( 'Every spot shows as available until it sells on Whatnot, then it\'s crossed off by itself. With no spots at all, the page shows the spots sold so far.', 'lavacards-break-pages' )
					: esc_html__( 'Use a saved list (typed in or from a Google Sheet) or give this show its own spots below.', 'lavacards-break-pages' );
				?>
			</p>
			<?php if ( $list_id ) : ?>
				<p class="lavabp-list-preview">
					<?php
					$list_spots = lavabp_list_spots( $list_id );
					/* translators: %s: number of spots. */
					echo '<strong>' . esc_html( sprintf( _n( '%s spot:', '%s spots:', count( $list_spots ), 'lavacards-break-pages' ), number_format_i18n( count( $list_spots ) ) ) ) . '</strong> ';
					echo esc_html( implode( ', ', wp_list_pluck( array_slice( $list_spots, 0, 40 ), 'name' ) ) . ( count( $list_spots ) > 40 ? ' …' : '' ) );
					?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	endif;
	?>
	<div class="lavabp-spots-editor<?php echo $is_list ? ' is-list' : ''; ?>" data-currency="<?php echo esc_attr( lavabp_get_setting( 'currency' ) ); ?>" <?php echo $list_id ? 'hidden' : ''; ?>>
		<div class="lavabp-tools">
			<button type="button" class="button lavabp-add"><?php esc_html_e( 'Add spot', 'lavacards-break-pages' ); ?></button>
			<button type="button" class="button lavabp-paste-toggle"><?php esc_html_e( 'Paste a list', 'lavacards-break-pages' ); ?></button>
			<select class="lavabp-preset" aria-label="<?php esc_attr_e( 'Add a ready-made list', 'lavacards-break-pages' ); ?>">
				<option value=""><?php esc_html_e( 'Add a ready-made list…', 'lavacards-break-pages' ); ?></option>
				<option value="__numbers"><?php esc_html_e( 'Numbered spots (1 to …)', 'lavacards-break-pages' ); ?></option>
				<?php foreach ( lavabp_spot_presets() as $key => $preset ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $preset['label'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<span class="lavabp-price-all">
				<label><?php esc_html_e( 'Price for all empty:', 'lavacards-break-pages' ); ?> <input type="text" inputmode="decimal" class="small-text lavabp-price-all-input"></label>
				<button type="button" class="button lavabp-price-all-apply"><?php esc_html_e( 'Apply', 'lavacards-break-pages' ); ?></button>
			</span>
		</div>

		<div class="lavabp-paste" hidden>
			<label for="lavabp-paste-text"><?php esc_html_e( 'One spot per line. Add a price after a | or a tab if you like, e.g. "Boston Celtics | 45".', 'lavacards-break-pages' ); ?></label>
			<textarea id="lavabp-paste-text" rows="8" class="large-text code"></textarea>
			<button type="button" class="button button-primary lavabp-paste-add"><?php esc_html_e( 'Add these spots', 'lavacards-break-pages' ); ?></button>
			<button type="button" class="button-link lavabp-paste-replace"><?php esc_html_e( 'Replace all spots with these', 'lavacards-break-pages' ); ?></button>
		</div>

		<p class="lavabp-summary" aria-live="polite"></p>

		<table class="widefat striped lavabp-table">
			<thead>
				<tr>
					<th class="lavabp-col-move"><span class="screen-reader-text"><?php esc_html_e( 'Order', 'lavacards-break-pages' ); ?></span></th>
					<th><?php esc_html_e( 'Spot', 'lavacards-break-pages' ); ?></th>
					<th class="lavabp-col-price"><?php esc_html_e( 'Price', 'lavacards-break-pages' ); ?></th>
					<th class="lavabp-col-sold"><?php esc_html_e( 'Sold', 'lavacards-break-pages' ); ?></th>
					<th class="lavabp-col-remove"><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'lavacards-break-pages' ); ?></span></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $spots as $i => $spot ) : ?>
					<?php lavabp_spot_row( $i, $spot ); ?>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="lavabp-empty" <?php echo $spots ? 'hidden' : ''; ?>><?php esc_html_e( 'No spots yet. Add them one by one, paste a list, or pick a ready-made list.', 'lavacards-break-pages' ); ?></p>

		<template class="lavabp-row-template">
			<?php
			lavabp_spot_row(
				'__i__',
				array(
					'name'   => '',
					'price'  => null,
					'status' => 'available',
				)
			);
			?>
		</template>
	</div>
	<?php
}

/**
 * One editable spot row.
 *
 * @param int|string $i    Row index.
 * @param array      $spot Spot.
 */
function lavabp_spot_row( $i, $spot ) {
	$base = 'lavabp_spots[' . $i . ']';
	?>
	<tr class="lavabp-row<?php echo 'sold' === $spot['status'] ? ' is-sold' : ''; ?>">
		<td class="lavabp-col-move">
			<button type="button" class="button-link lavabp-up" aria-label="<?php esc_attr_e( 'Move up', 'lavacards-break-pages' ); ?>">▲</button>
			<button type="button" class="button-link lavabp-down" aria-label="<?php esc_attr_e( 'Move down', 'lavacards-break-pages' ); ?>">▼</button>
		</td>
		<td><input type="text" class="widefat lavabp-name" name="<?php echo esc_attr( $base ); ?>[name]" value="<?php echo esc_attr( $spot['name'] ); ?>" aria-label="<?php esc_attr_e( 'Spot name', 'lavacards-break-pages' ); ?>"></td>
		<td class="lavabp-col-price"><input type="text" inputmode="decimal" class="lavabp-price" name="<?php echo esc_attr( $base ); ?>[price]" value="<?php echo esc_attr( null === $spot['price'] ? '' : $spot['price'] ); ?>" aria-label="<?php esc_attr_e( 'Price', 'lavacards-break-pages' ); ?>"></td>
		<td class="lavabp-col-sold"><input type="checkbox" class="lavabp-sold" name="<?php echo esc_attr( $base ); ?>[sold]" value="1" <?php checked( 'sold', $spot['status'] ); ?> aria-label="<?php esc_attr_e( 'Sold', 'lavacards-break-pages' ); ?>"></td>
		<td class="lavabp-col-remove"><button type="button" class="button-link button-link-delete lavabp-remove" aria-label="<?php esc_attr_e( 'Remove spot', 'lavacards-break-pages' ); ?>">✕</button></td>
	</tr>
	<?php
}

add_action( 'save_post_' . LAVABP_POST_TYPE, 'lavabp_save_show' );

/**
 * Save show details and spots.
 *
 * @param int     $post_id Post ID.
 */
function lavabp_save_show( $post_id ) {
	if ( ! isset( $_POST['lavabp_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lavabp_nonce'] ) ), 'lavabp_save_show' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	// Start time, entered in the site's time zone.
	$start_raw = isset( $_POST['lavabp_start'] ) ? sanitize_text_field( wp_unslash( $_POST['lavabp_start'] ) ) : '';
	$start     = 0;
	if ( '' !== $start_raw ) {
		$dt = date_create_immutable_from_format( 'Y-m-d\TH:i', $start_raw, wp_timezone() );
		if ( $dt ) {
			$start = $dt->getTimestamp();
		}
	}
	// Always stored (0 = no time yet) so shows can be sorted by start time.
	update_post_meta( $post_id, '_lavabp_start', $start );

	// Whatnot link: only whatnot.com addresses.
	$url = isset( $_POST['lavabp_whatnot_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['lavabp_whatnot_url'] ) ), array( 'https', 'http' ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw sanitizes.
	if ( $url && lavabp_is_whatnot_url( $url ) ) {
		update_post_meta( $post_id, '_lavabp_whatnot_url', $url );
	} else {
		delete_post_meta( $post_id, '_lavabp_whatnot_url' );
	}

	$look = isset( $_POST['lavabp_look'] ) ? sanitize_key( wp_unslash( $_POST['lavabp_look'] ) ) : '';
	if ( '' !== $look && isset( lavabp_looks()[ $look ] ) ) {
		update_post_meta( $post_id, '_lavabp_look', $look );
	} else {
		delete_post_meta( $post_id, '_lavabp_look' );
	}

	if ( ! empty( $_POST['lavabp_hide_image'] ) ) {
		update_post_meta( $post_id, '_lavabp_hide_image', 1 );
	} else {
		delete_post_meta( $post_id, '_lavabp_hide_image' );
	}

	if ( ! empty( $_POST['lavabp_ended'] ) ) {
		update_post_meta( $post_id, '_lavabp_ended', 1 );
	} else {
		delete_post_meta( $post_id, '_lavabp_ended' );
	}

	// Spot list.
	$old_list = (int) get_post_meta( $post_id, '_lavabp_list_id', true );
	$list_id  = isset( $_POST['lavabp_list_id'] ) ? absint( $_POST['lavabp_list_id'] ) : 0;
	if ( $list_id && LAVABP_LIST_TYPE !== get_post_type( $list_id ) ) {
		$list_id = 0;
	}
	update_post_meta( $post_id, '_lavabp_list_id', $list_id );
	if ( ! $list_id && $old_list ) {
		update_post_meta( $post_id, '_lavabp_list_auto_off', 1 ); // Unlinked by hand: don't link again.
	}

	// Spots. Each row is cleaned in lavabp_sanitize_spots().
	$rows = isset( $_POST['lavabp_spots'] ) && is_array( $_POST['lavabp_spots'] ) ? array_values( wp_unslash( $_POST['lavabp_spots'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
	update_post_meta( $post_id, '_lavabp_spots', lavabp_sanitize_spots( $rows ) );
}

add_action( 'admin_notices', 'lavabp_bad_url_notice' );

/**
 * Warn when a saved show has no Whatnot link.
 */
function lavabp_bad_url_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'post' !== $screen->base || LAVABP_POST_TYPE !== $screen->post_type ) {
		return;
	}
	global $post;
	if ( ! $post || 'auto-draft' === $post->post_status ) {
		return;
	}
	if ( ! get_post_meta( $post->ID, '_lavabp_whatnot_url', true ) ) {
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'This show has no Whatnot link yet, so its page has no "Join on Whatnot" button. Paste the show\'s whatnot.com link in Show details.', 'lavacards-break-pages' ) . '</p></div>';
	}
}

add_action( 'admin_enqueue_scripts', 'lavabp_admin_assets' );

/**
 * Editor and settings assets.
 *
 * @param string $hook Admin page.
 */
function lavabp_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->post_type, array( LAVABP_POST_TYPE, LAVABP_LIST_TYPE ), true ) ) {
		return;
	}
	wp_enqueue_style( 'lavabp-admin', LAVABP_URL . 'assets/css/admin.css', array(), LAVABP_VERSION );

	if ( false !== strpos( (string) $hook, 'lavabp-customise' ) ) {
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );
		wp_add_inline_script( 'wp-color-picker', 'jQuery(function($){$(".lavabp-colour").wpColorPicker();});' );
	}

	if ( 'post.php' === $hook || 'post-new.php' === $hook ) {
		$presets = array();
		foreach ( lavabp_spot_presets() as $key => $preset ) {
			$presets[ $key ] = array_values( $preset['spots'] );
		}
		wp_enqueue_script( 'lavabp-admin', LAVABP_URL . 'assets/js/admin.js', array(), LAVABP_VERSION, true );
		wp_localize_script(
			'lavabp-admin',
			'lavabpAdmin',
			array(
				'presets' => $presets,
				'i18n'    => array(
					'howMany'    => __( 'How many numbered spots?', 'lavacards-break-pages' ),
					'replace'    => __( 'Replace all current spots with this list?', 'lavacards-break-pages' ),
					/* translators: 1: spots left, 2: total spots. */
					'summary'    => __( '%1$s of %2$s spots left', 'lavacards-break-pages' ),
					'spotPrefix' => __( 'Spot', 'lavacards-break-pages' ),
				),
			)
		);
	}
}

/* ---------- Shows list: columns ---------- */

add_filter( 'manage_' . LAVABP_POST_TYPE . '_posts_columns', 'lavabp_columns' );

/**
 * Add start time and spots columns.
 *
 * @param array $cols Columns.
 * @return array
 */
function lavabp_columns( $cols ) {
	$new = array();
	foreach ( $cols as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['lavabp_start'] = __( 'Start', 'lavacards-break-pages' );
			$new['lavabp_spots'] = __( 'Spots left', 'lavacards-break-pages' );
		}
	}
	unset( $new['date'] );
	return $new;
}

add_action( 'manage_' . LAVABP_POST_TYPE . '_posts_custom_column', 'lavabp_column_content', 10, 2 );

/**
 * Column content.
 *
 * @param string $col     Column.
 * @param int    $post_id Post ID.
 */
function lavabp_column_content( $col, $post_id ) {
	$data = lavabp_get_show_data( $post_id );
	if ( ! $data ) {
		return;
	}
	if ( 'lavabp_start' === $col ) {
		echo $data['start'] ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $data['start'] ) ) : '—';
		echo '<br><span class="lavabp-pill lavabp-pill--' . esc_attr( $data['status'] ) . '">' . esc_html( lavabp_status_label( $data['status'] ) ) . '</span>';
	} elseif ( 'lavabp_spots' === $col ) {
		echo $data['spots_total'] ? esc_html( $data['spots_left'] . ' / ' . $data['spots_total'] ) : '—';
	}
}

add_filter( 'manage_edit-' . LAVABP_POST_TYPE . '_sortable_columns', 'lavabp_sortable_columns' );

/**
 * Make Start sortable.
 *
 * @param array $cols Columns.
 * @return array
 */
function lavabp_sortable_columns( $cols ) {
	$cols['lavabp_start'] = 'lavabp_start';
	return $cols;
}

add_action( 'pre_get_posts', 'lavabp_admin_order' );

/**
 * Sort the admin list by start time (newest first by default).
 *
 * @param WP_Query $query Query.
 */
function lavabp_admin_order( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || LAVABP_POST_TYPE !== $query->get( 'post_type' ) ) {
		return;
	}
	$orderby = $query->get( 'orderby' );
	if ( ! $orderby || 'lavabp_start' === $orderby ) {
		$query->set( 'meta_key', '_lavabp_start' );
		$query->set( 'orderby', 'meta_value_num' );
		if ( ! $query->get( 'order' ) ) {
			$query->set( 'order', 'DESC' );
		}
	}
}

/* ---------- Duplicate a show ---------- */

add_filter( 'post_row_actions', 'lavabp_row_actions', 10, 2 );

/**
 * Add a Duplicate link to each show.
 *
 * @param array   $actions Actions.
 * @param WP_Post $post    Post.
 * @return array
 */
function lavabp_row_actions( $actions, $post ) {
	if ( LAVABP_POST_TYPE !== $post->post_type || ! current_user_can( 'edit_posts' ) ) {
		return $actions;
	}
	$url                   = wp_nonce_url( admin_url( 'admin-post.php?action=lavabp_duplicate&post=' . $post->ID ), 'lavabp_duplicate_' . $post->ID );
	$actions['lavabp_dup'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Duplicate', 'lavacards-break-pages' ) . '</a>';
	return $actions;
}

add_action( 'admin_post_lavabp_duplicate', 'lavabp_duplicate_show' );

/**
 * Copy a show as a draft with all spots set back to available.
 */
function lavabp_duplicate_show() {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0;
	check_admin_referer( 'lavabp_duplicate_' . $id );
	$src = get_post( $id );
	if ( ! $src || LAVABP_POST_TYPE !== $src->post_type || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'You can\'t copy this show.', 'lavacards-break-pages' ) );
	}

	$new_id = wp_insert_post(
		array(
			'post_type'    => LAVABP_POST_TYPE,
			'post_status'  => 'draft',
			/* translators: %s: show title. */
			'post_title'   => sprintf( __( '%s (copy)', 'lavacards-break-pages' ), $src->post_title ),
			'post_content' => $src->post_content,
			'post_excerpt' => $src->post_excerpt,
		)
	);
	if ( is_wp_error( $new_id ) || ! $new_id ) {
		wp_die( esc_html__( 'The show could not be copied.', 'lavacards-break-pages' ) );
	}

	$spots = lavabp_get_spots( $id );
	foreach ( $spots as &$spot ) {
		$spot['status'] = 'available';
		$spot['price']  = null === $spot['price'] ? '' : $spot['price'];
	}
	unset( $spot );
	update_post_meta( $new_id, '_lavabp_spots', $spots );
	update_post_meta( $new_id, '_lavabp_start', 0 );
	update_post_meta( $new_id, '_lavabp_list_id', (int) get_post_meta( $id, '_lavabp_list_id', true ) );
	if ( get_post_meta( $id, '_lavabp_look', true ) ) {
		update_post_meta( $new_id, '_lavabp_look', get_post_meta( $id, '_lavabp_look', true ) );
	}

	$thumb = get_post_thumbnail_id( $id );
	if ( $thumb ) {
		set_post_thumbnail( $new_id, $thumb );
	}

	wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new_id ) );
	exit;
}

/**
 * Human label for a status.
 *
 * @param string $status Status.
 * @return string
 */
function lavabp_status_label( $status ) {
	switch ( $status ) {
		case 'live':
			return __( 'Live now', 'lavacards-break-pages' );
		case 'ended':
			return __( 'Ended', 'lavacards-break-pages' );
		case 'upcoming':
			return __( 'Upcoming', 'lavacards-break-pages' );
		default:
			return __( 'Time to be announced', 'lavacards-break-pages' );
	}
}
