<?php
/**
 * Spot lists: saved lists of spots (typed in, or read from a Google Sheet tab)
 * that shows use. Every spot shows as available until it sells on Whatnot.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LAVABP_LIST_TYPE', 'lavabp_list' );

add_action( 'init', 'lavabp_register_list_type' );

/**
 * Register the Spot lists post type (admin only).
 */
function lavabp_register_list_type() {
	register_post_type(
		LAVABP_LIST_TYPE,
		array(
			'labels'       => array(
				'name'               => __( 'Spot lists', 'lavacards-break-pages' ),
				'singular_name'      => __( 'Spot list', 'lavacards-break-pages' ),
				'menu_name'          => __( 'Spot lists', 'lavacards-break-pages' ),
				'add_new'            => __( 'Add New List', 'lavacards-break-pages' ),
				'add_new_item'       => __( 'Add New Spot List', 'lavacards-break-pages' ),
				'edit_item'          => __( 'Edit Spot List', 'lavacards-break-pages' ),
				'new_item'           => __( 'New Spot List', 'lavacards-break-pages' ),
				'search_items'       => __( 'Search Spot Lists', 'lavacards-break-pages' ),
				'not_found'          => __( 'No spot lists yet.', 'lavacards-break-pages' ),
				'not_found_in_trash' => __( 'No spot lists in Trash.', 'lavacards-break-pages' ),
				'all_items'          => __( 'Spot lists', 'lavacards-break-pages' ),
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => 'edit.php?post_type=' . LAVABP_POST_TYPE,
			'show_in_rest' => false,
			'supports'     => array( 'title' ),
			'map_meta_cap' => true,
		)
	);
}

/* ---------- Google Sheet ---------- */

/**
 * The spreadsheet id from a Google Sheets link.
 *
 * @param string $url Link.
 * @return string
 */
function lavabp_sheet_id( $url ) {
	return preg_match( '#/spreadsheets/d/([a-zA-Z0-9_-]{20,})#', (string) $url, $m ) ? $m[1] : '';
}

/**
 * The tab (gid) in a Google Sheets link, if any.
 *
 * @param string $url Link.
 * @return string
 */
function lavabp_sheet_gid_from_url( $url ) {
	return preg_match( '#[\#&?]gid=(\d+)#', (string) $url, $m ) ? $m[1] : '';
}

/**
 * GET a Google Sheets page.
 *
 * @param string $url URL.
 * @return string|WP_Error
 */
function lavabp_sheet_http( $url ) {
	$res = wp_remote_get(
		$url,
		array(
			'timeout'     => 12,
			'redirection' => 5,
		)
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( $code >= 300 ) {
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'lavabp_sheet', sprintf( __( 'Google returned an error (%d). Is the sheet shared as "Anyone with the link can view"?', 'lavacards-break-pages' ), $code ) );
	}
	return (string) wp_remote_retrieve_body( $res );
}

/**
 * The tabs of a sheet.
 *
 * @param string $url Sheet link.
 * @return array|WP_Error List of { gid, name }.
 */
function lavabp_sheet_tabs( $url ) {
	$id = lavabp_sheet_id( $url );
	if ( '' === $id ) {
		return new WP_Error( 'lavabp_sheet', __( 'That doesn\'t look like a Google Sheets link.', 'lavacards-break-pages' ) );
	}
	$html = lavabp_sheet_http( 'https://docs.google.com/spreadsheets/d/' . $id . '/htmlview' );
	if ( is_wp_error( $html ) ) {
		return $html;
	}
	$tabs = array();
	if ( preg_match_all( '#id="sheet-button-(\d+)"[^>]*>\s*<a[^>]*>(.*?)</a>#s', $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $t ) {
			$tabs[] = array(
				'gid'  => $t[1],
				'name' => trim( html_entity_decode( wp_strip_all_tags( $t[2] ), ENT_QUOTES, 'UTF-8' ) ),
			);
		}
	}
	if ( ! $tabs && preg_match_all( '#name:\s*"((?:[^"\\\\]|\\\\.)*)"[^}]*?gid:\s*"(\d+)"#', $html, $m, PREG_SET_ORDER ) ) {
		foreach ( $m as $t ) {
			$name   = json_decode( '"' . preg_replace( '/\\\\x([0-9a-fA-F]{2})/', '\\\\u00$1', $t[1] ) . '"' );
			$tabs[] = array(
				'gid'  => $t[2],
				'name' => is_string( $name ) ? $name : stripslashes( $t[1] ),
			);
		}
	}
	if ( ! $tabs ) {
		$tabs[] = array(
			'gid'  => '0',
			'name' => __( 'First tab', 'lavacards-break-pages' ),
		);
	}
	return $tabs;
}

/**
 * Spots from one sheet tab: names in column A, optional price in column B.
 *
 * @param string $url Sheet link.
 * @param string $gid Tab id.
 * @return array|WP_Error Spots.
 */
function lavabp_sheet_spots( $url, $gid ) {
	$id = lavabp_sheet_id( $url );
	if ( '' === $id ) {
		return new WP_Error( 'lavabp_sheet', __( 'That doesn\'t look like a Google Sheets link.', 'lavacards-break-pages' ) );
	}
	$csv = lavabp_sheet_http( 'https://docs.google.com/spreadsheets/d/' . $id . '/export?format=csv&gid=' . rawurlencode( (string) $gid ) );
	if ( is_wp_error( $csv ) ) {
		return $csv;
	}
	if ( 0 === stripos( ltrim( $csv ), '<' ) ) {
		return new WP_Error( 'lavabp_sheet', __( 'Google sent a web page instead of the sheet. Share it as "Anyone with the link can view".', 'lavacards-break-pages' ) );
	}
	$fh = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- in-memory CSV parsing.
	fwrite( $fh, $csv ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
	rewind( $fh );
	$out = array();
	$row = 0;
	while ( ( $cols = fgetcsv( $fh, 0, ',', '"', '\\' ) ) !== false ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
		++$row;
		$name = trim( sanitize_text_field( (string) ( isset( $cols[0] ) ? $cols[0] : '' ) ) );
		if ( '' === $name ) {
			continue;
		}
		if ( 1 === $row && preg_match( '/^(spots?|spot names?|names?|teams?|players?|characters?)$/i', $name ) ) {
			continue;
		}
		$price = isset( $cols[1] ) ? str_replace( array( '$', ',', ' ' ), '', trim( (string) $cols[1] ) ) : '';
		$out[] = array(
			'name'   => mb_substr( $name, 0, 500 ),
			'price'  => is_numeric( $price ) ? round( max( 0, (float) $price ), 2 ) : null,
			'status' => 'available',
		);
		if ( count( $out ) >= 500 ) {
			break;
		}
	}
	fclose( $fh ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
	return $out ? $out : new WP_Error( 'lavabp_sheet', __( 'That tab has no spot names in column A.', 'lavacards-break-pages' ) );
}

/**
 * Re-read a sheet list from Google and keep a copy.
 *
 * @param int $list_id List.
 * @return true|WP_Error
 */
function lavabp_refresh_sheet_list( $list_id ) {
	$url   = (string) get_post_meta( $list_id, '_lavabp_sheet_url', true );
	$gid   = (string) get_post_meta( $list_id, '_lavabp_sheet_gid', true );
	$spots = lavabp_sheet_spots( $url, '' === $gid ? '0' : $gid );
	update_post_meta( $list_id, '_lavabp_sheet_at', time() );
	if ( is_wp_error( $spots ) ) {
		update_post_meta( $list_id, '_lavabp_sheet_error', $spots->get_error_message() );
		return $spots;
	}
	update_post_meta( $list_id, '_lavabp_sheet_cache', $spots );
	delete_post_meta( $list_id, '_lavabp_sheet_error' );
	return true;
}

/**
 * The spots of a list, all available.
 *
 * @param int $list_id List.
 * @return array
 */
function lavabp_list_spots( $list_id ) {
	if ( LAVABP_LIST_TYPE !== get_post_type( $list_id ) ) {
		return array();
	}
	if ( 'sheet' === get_post_meta( $list_id, '_lavabp_list_source', true ) ) {
		$cache = get_post_meta( $list_id, '_lavabp_sheet_cache', true );
		if ( ! is_array( $cache ) && ! get_post_meta( $list_id, '_lavabp_sheet_at', true ) ) {
			lavabp_refresh_sheet_list( $list_id );
			$cache = get_post_meta( $list_id, '_lavabp_sheet_cache', true );
		}
		$spots = is_array( $cache ) ? $cache : array();
	} else {
		$spots = lavabp_get_spots( $list_id );
	}
	foreach ( $spots as &$spot ) {
		$spot['status'] = 'available';
	}
	unset( $spot );
	return $spots;
}

/**
 * Refresh sheet lists used by shows that are selling, at most every 5 minutes each.
 *
 * @param int[] $show_ids Show posts.
 */
function lavabp_refresh_sheets_for( $show_ids ) {
	$done = array();
	foreach ( $show_ids as $show_id ) {
		$list_id = (int) get_post_meta( $show_id, '_lavabp_list_id', true );
		if ( ! $list_id || isset( $done[ $list_id ] ) || 'sheet' !== get_post_meta( $list_id, '_lavabp_list_source', true ) ) {
			continue;
		}
		$done[ $list_id ] = 1;
		if ( time() - (int) get_post_meta( $list_id, '_lavabp_sheet_at', true ) > 5 * MINUTE_IN_SECONDS ) {
			lavabp_refresh_sheet_list( $list_id );
		}
	}
}

/**
 * All spot lists, for pickers.
 *
 * @return WP_Post[]
 */
function lavabp_all_lists() {
	return get_posts(
		array(
			'post_type'      => LAVABP_LIST_TYPE,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
}

/* ---------- Picking a list for new Whatnot shows ---------- */

/**
 * A show title without hype words, for comparing shows.
 *
 * @param string $title Title.
 * @return string
 */
function lavabp_core_title( $title ) {
	$t = strtolower( remove_accents( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) ) );
	$t = preg_replace( '/\b(spots?\s+live|spots?\s+open|new\s+release|live\s+now|going\s+live|huge\s+chase\s+list|bookmarks)\b/', ' ', $t );
	$t = preg_replace( '/[^a-z0-9]+/', ' ', $t );
	return trim( preg_replace( '/\s+/', ' ', $t ) );
}

/**
 * The spot list a show should use, from its title.
 * 1. A list whose "title words" are all in the show title (most words wins).
 * 2. Otherwise the list of the latest earlier show with the same title.
 *
 * @param int    $show_id Show.
 * @param string $title   Show title.
 * @return int List id (0 = none found).
 */
function lavabp_pick_list_for( $show_id, $title ) {
	$core = lavabp_core_title( $title );
	if ( '' === $core ) {
		return 0;
	}
	$haystack = ' ' . $core . ' ';
	$best     = 0;
	$best_n   = 0;
	foreach ( lavabp_all_lists() as $list ) {
		$phrases = array_filter( array_map( 'trim', explode( ',', (string) get_post_meta( $list->ID, '_lavabp_list_words', true ) ) ) );
		foreach ( $phrases as $phrase ) {
			$p = lavabp_core_title( $phrase );
			if ( '' === $p ) {
				continue;
			}
			$all = true;
			foreach ( explode( ' ', $p ) as $word ) {
				if ( false === strpos( $haystack, ' ' . $word . ' ' ) ) {
					$all = false;
					break;
				}
			}
			$n = substr_count( $p, ' ' ) + 1;
			if ( $all && $n > $best_n ) {
				$best   = $list->ID;
				$best_n = $n;
			}
		}
	}
	if ( $best ) {
		return (int) $best;
	}

	$earlier = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => 30,
			'post__not_in'   => array( $show_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
			'meta_key'       => '_lavabp_list_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_compare'   => '>',
			'meta_value'     => 0, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'meta_type'      => 'NUMERIC',
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	foreach ( $earlier as $show ) {
		if ( lavabp_core_title( $show->post_title ) === $core ) {
			$list_id = (int) get_post_meta( $show->ID, '_lavabp_list_id', true );
			if ( LAVABP_LIST_TYPE === get_post_type( $list_id ) ) {
				return $list_id;
			}
		}
	}
	return 0;
}

/**
 * Give a show a list if it has none and no spots of its own.
 *
 * @param int $show_id Show.
 * @return int List id given (0 = none).
 */
function lavabp_maybe_auto_list( $show_id ) {
	if ( get_post_meta( $show_id, '_lavabp_list_id', true ) || get_post_meta( $show_id, '_lavabp_list_auto_off', true ) || lavabp_get_spots( $show_id ) ) {
		return 0;
	}
	$list_id = lavabp_pick_list_for( $show_id, get_post_field( 'post_title', $show_id ) );
	if ( $list_id ) {
		update_post_meta( $show_id, '_lavabp_list_id', $list_id );
	}
	return $list_id;
}

/* ---------- List editor ---------- */

add_filter( 'use_block_editor_for_post_type', 'lavabp_list_classic_editor', 10, 2 );

/**
 * Lists use the classic screen.
 *
 * @param bool   $use_block_editor Use block editor.
 * @param string $post_type        Post type.
 * @return bool
 */
function lavabp_list_classic_editor( $use_block_editor, $post_type ) {
	return LAVABP_LIST_TYPE === $post_type ? false : $use_block_editor;
}

add_action( 'add_meta_boxes_' . LAVABP_LIST_TYPE, 'lavabp_list_meta_boxes' );

/**
 * List editor boxes.
 */
function lavabp_list_meta_boxes() {
	add_meta_box( 'lavabp-list-source', __( 'Where the spots come from', 'lavacards-break-pages' ), 'lavabp_list_source_box', LAVABP_LIST_TYPE, 'normal', 'high' );
	add_meta_box( 'lavabp-spots', __( 'Spots', 'lavacards-break-pages' ), 'lavabp_spots_box', LAVABP_LIST_TYPE, 'normal', 'high' );
	add_meta_box( 'lavabp-list-words', __( 'Use for Whatnot shows automatically', 'lavacards-break-pages' ), 'lavabp_list_words_box', LAVABP_LIST_TYPE, 'side', 'default' );
	add_meta_box( 'lavabp-list-look-box', __( 'Look', 'lavacards-break-pages' ), 'lavabp_list_look_box', LAVABP_LIST_TYPE, 'side', 'default' );
}

/**
 * Source box: typed spots or a Google Sheet tab.
 *
 * @param WP_Post $post List.
 */
function lavabp_list_source_box( $post ) {
	wp_nonce_field( 'lavabp_save_list', 'lavabp_list_nonce' );
	$source = get_post_meta( $post->ID, '_lavabp_list_source', true );
	$source = 'sheet' === $source ? 'sheet' : 'own';
	$url    = (string) get_post_meta( $post->ID, '_lavabp_sheet_url', true );
	$gid    = (string) get_post_meta( $post->ID, '_lavabp_sheet_gid', true );
	$tabs   = get_post_meta( $post->ID, '_lavabp_sheet_tabs', true );
	$err    = (string) get_post_meta( $post->ID, '_lavabp_sheet_error', true );
	$cache  = get_post_meta( $post->ID, '_lavabp_sheet_cache', true );
	$at     = (int) get_post_meta( $post->ID, '_lavabp_sheet_at', true );
	?>
	<div class="lavabp-source" data-source="<?php echo esc_attr( $source ); ?>">
		<p>
			<label><input type="radio" name="lavabp_list_source" value="own" <?php checked( $source, 'own' ); ?>> <?php esc_html_e( 'Type, paste or pick a ready-made list', 'lavacards-break-pages' ); ?></label><br>
			<label><input type="radio" name="lavabp_list_source" value="sheet" <?php checked( $source, 'sheet' ); ?>> <?php esc_html_e( 'Read it from a Google Sheet', 'lavacards-break-pages' ); ?></label>
		</p>
		<div class="lavabp-sheet-fields">
			<p>
				<label for="lavabp-sheet-url"><strong><?php esc_html_e( 'Google Sheet link', 'lavacards-break-pages' ); ?></strong></label><br>
				<input type="url" id="lavabp-sheet-url" class="large-text" name="lavabp_sheet_url" value="<?php echo esc_attr( $url ); ?>" placeholder="https://docs.google.com/spreadsheets/d/…">
			</p>
			<p class="description"><?php esc_html_e( 'Spot names in column A, prices in column B if you like (a heading row is fine). In Google Sheets press Share and set General access to "Anyone with the link" (Viewer). One sheet can hold many breaks: one tab each.', 'lavacards-break-pages' ); ?></p>
			<?php if ( is_array( $tabs ) && count( $tabs ) > 1 ) : ?>
				<p>
					<label for="lavabp-sheet-gid"><strong><?php esc_html_e( 'Tab', 'lavacards-break-pages' ); ?></strong></label><br>
					<select id="lavabp-sheet-gid" name="lavabp_sheet_gid">
						<?php foreach ( $tabs as $tab ) : ?>
							<option value="<?php echo esc_attr( $tab['gid'] ); ?>" <?php selected( $gid, (string) $tab['gid'] ); ?>><?php echo esc_html( $tab['name'] ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
			<?php elseif ( $url ) : ?>
				<input type="hidden" name="lavabp_sheet_gid" value="<?php echo esc_attr( $gid ); ?>">
			<?php endif; ?>
			<?php if ( $err ) : ?>
				<p class="lavabp-connect__err"><?php echo esc_html( $err ); ?></p>
			<?php elseif ( is_array( $cache ) && $cache ) : ?>
				<p class="lavabp-connect__ok">
					<?php
					/* translators: 1: number of spots, 2: time ago. */
					echo esc_html( sprintf( _n( '%1$s spot read from the sheet %2$s ago.', '%1$s spots read from the sheet %2$s ago.', count( $cache ), 'lavacards-break-pages' ), number_format_i18n( count( $cache ) ), human_time_diff( $at ) ) );
					?>
				</p>
				<p class="lavabp-sheet-preview"><?php echo esc_html( implode( ', ', wp_list_pluck( array_slice( $cache, 0, 40 ), 'name' ) ) . ( count( $cache ) > 40 ? ' …' : '' ) ); ?></p>
				<p class="description"><?php esc_html_e( 'Changes in the sheet come through within 5 minutes while a show is selling, or straight away when you press Update here.', 'lavacards-break-pages' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Title words box.
 *
 * @param WP_Post $post List.
 */
function lavabp_list_words_box( $post ) {
	$words = (string) get_post_meta( $post->ID, '_lavabp_list_words', true );
	?>
	<p><label for="lavabp-list-words"><?php esc_html_e( 'When a new Whatnot show has these words in its title, it uses this list:', 'lavacards-break-pages' ); ?></label></p>
	<input type="text" id="lavabp-list-words" class="widefat" name="lavabp_list_words" value="<?php echo esc_attr( $words ); ?>" placeholder="<?php esc_attr_e( 'e.g. Star Wars, Prizm Basketball', 'lavacards-break-pages' ); ?>">
	<p class="description"><?php esc_html_e( 'Separate phrases with commas. Every word of a phrase must be in the title. Shows without a match use the list of your last show with the same title.', 'lavacards-break-pages' ); ?></p>
	<?php
}

/**
 * Look box: the look for shows using this list.
 *
 * @param WP_Post $post List.
 */
function lavabp_list_look_box( $post ) {
	$look  = (string) get_post_meta( $post->ID, '_lavabp_list_look', true );
	$names = lavabp_look_names();
	?>
	<p><label for="lavabp-list-look"><?php esc_html_e( 'Shows using this list look like:', 'lavacards-break-pages' ); ?></label></p>
	<select id="lavabp-list-look" name="lavabp_list_look" class="widefat">
		<option value="" <?php selected( $look, '' ); ?>>
			<?php
			/* translators: %s: look name. */
			echo esc_html( sprintf( __( 'Site default (%s)', 'lavacards-break-pages' ), $names[ lavabp_get_setting( 'theme' ) ] ) );
			?>
		</option>
		<?php foreach ( $names as $key => $name ) : ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $look, $key ); ?>><?php echo esc_html( $name ); ?></option>
		<?php endforeach; ?>
	</select>
	<p class="description"><?php esc_html_e( 'A show can still pick its own look.', 'lavacards-break-pages' ); ?></p>
	<?php
}

add_action( 'save_post_' . LAVABP_LIST_TYPE, 'lavabp_save_list' );

/**
 * Save a list.
 *
 * @param int $post_id List.
 */
function lavabp_save_list( $post_id ) {
	if ( ! isset( $_POST['lavabp_list_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['lavabp_list_nonce'] ) ), 'lavabp_save_list' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$source = isset( $_POST['lavabp_list_source'] ) && 'sheet' === $_POST['lavabp_list_source'] ? 'sheet' : 'own';
	update_post_meta( $post_id, '_lavabp_list_source', $source );

	$look = isset( $_POST['lavabp_list_look'] ) ? sanitize_key( wp_unslash( $_POST['lavabp_list_look'] ) ) : '';
	if ( '' !== $look && isset( lavabp_looks()[ $look ] ) ) {
		update_post_meta( $post_id, '_lavabp_list_look', $look );
	} else {
		delete_post_meta( $post_id, '_lavabp_list_look' );
	}

	$words = isset( $_POST['lavabp_list_words'] ) ? sanitize_text_field( wp_unslash( $_POST['lavabp_list_words'] ) ) : '';
	update_post_meta( $post_id, '_lavabp_list_words', mb_substr( $words, 0, 300 ) );

	$rows = isset( $_POST['lavabp_spots'] ) && is_array( $_POST['lavabp_spots'] ) ? array_values( wp_unslash( $_POST['lavabp_spots'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field in lavabp_sanitize_spots().
	update_post_meta( $post_id, '_lavabp_spots', lavabp_sanitize_spots( $rows ) );

	$url = isset( $_POST['lavabp_sheet_url'] ) ? esc_url_raw( trim( wp_unslash( $_POST['lavabp_sheet_url'] ) ), array( 'https' ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- esc_url_raw sanitizes.
	$old = (string) get_post_meta( $post_id, '_lavabp_sheet_url', true );
	if ( '' === $url ) {
		delete_post_meta( $post_id, '_lavabp_sheet_url' );
		delete_post_meta( $post_id, '_lavabp_sheet_tabs' );
		delete_post_meta( $post_id, '_lavabp_sheet_cache' );
		delete_post_meta( $post_id, '_lavabp_sheet_at' );
		delete_post_meta( $post_id, '_lavabp_sheet_error' );
		return;
	}
	update_post_meta( $post_id, '_lavabp_sheet_url', $url );

	// Tab: from the picker, else from the link (#gid=…), else the first tab.
	$gid = isset( $_POST['lavabp_sheet_gid'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['lavabp_sheet_gid'] ) ) ) : '';
	if ( lavabp_sheet_id( $old ) !== lavabp_sheet_id( $url ) || '' === $gid ) {
		$from_url = lavabp_sheet_gid_from_url( $url );
		$gid      = '' !== $from_url ? $from_url : '';
	}

	if ( 'sheet' === $source ) {
		$tabs = lavabp_sheet_tabs( $url );
		if ( is_wp_error( $tabs ) ) {
			update_post_meta( $post_id, '_lavabp_sheet_error', $tabs->get_error_message() );
			return;
		}
		update_post_meta( $post_id, '_lavabp_sheet_tabs', $tabs );
		if ( '' === $gid ) {
			$gid = (string) $tabs[0]['gid'];
		}
		update_post_meta( $post_id, '_lavabp_sheet_gid', $gid );
		lavabp_refresh_sheet_list( $post_id );
	} else {
		update_post_meta( $post_id, '_lavabp_sheet_gid', $gid );
	}
}

/* ---------- List table ---------- */

add_filter( 'manage_' . LAVABP_LIST_TYPE . '_posts_columns', 'lavabp_list_columns' );

/**
 * List columns.
 *
 * @param array $cols Columns.
 * @return array
 */
function lavabp_list_columns( $cols ) {
	return array(
		'cb'           => $cols['cb'],
		'title'        => $cols['title'],
		'lavabp_src'   => __( 'Spots from', 'lavacards-break-pages' ),
		'lavabp_count' => __( 'Spots', 'lavacards-break-pages' ),
		'lavabp_words' => __( 'Used for shows with', 'lavacards-break-pages' ),
	);
}

add_action( 'manage_' . LAVABP_LIST_TYPE . '_posts_custom_column', 'lavabp_list_column', 10, 2 );

/**
 * List column content.
 *
 * @param string $col     Column.
 * @param int    $post_id List.
 */
function lavabp_list_column( $col, $post_id ) {
	if ( 'lavabp_src' === $col ) {
		echo 'sheet' === get_post_meta( $post_id, '_lavabp_list_source', true ) ? esc_html__( 'Google Sheet', 'lavacards-break-pages' ) : esc_html__( 'Typed in', 'lavacards-break-pages' );
	} elseif ( 'lavabp_count' === $col ) {
		echo esc_html( number_format_i18n( count( lavabp_list_spots( $post_id ) ) ) );
	} elseif ( 'lavabp_words' === $col ) {
		echo esc_html( (string) get_post_meta( $post_id, '_lavabp_list_words', true ) );
	}
}
