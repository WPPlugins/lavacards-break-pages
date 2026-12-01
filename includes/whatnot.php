<?php
/**
 * Whatnot connection: imports shows and marks spots sold from the seller's
 * own Whatnot Seller API key. Everything runs on this site; nothing goes
 * through lava.cards.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LAVABP_WN_API', 'https://api.whatnot.com/seller-api/rest/v2' );
define( 'LAVABP_WN_TOKENS_URL', 'https://www.whatnot.com/dashboard/developer?tab=tokens' );

/**
 * The saved Whatnot key.
 *
 * @return string
 */
function lavabp_wn_key() {
	return (string) get_option( 'lavabp_whatnot_key', '' );
}

/**
 * Whether a Whatnot key is saved.
 *
 * @return bool
 */
function lavabp_wn_connected() {
	return '' !== lavabp_wn_key();
}

/**
 * Sync state: last runs, last error, orders already read.
 *
 * @return array
 */
function lavabp_wn_state() {
	$s = get_option( 'lavabp_wn_state', array() );
	return wp_parse_args(
		is_array( $s ) ? $s : array(),
		array(
			'shows_at'  => 0,
			'orders_at' => 0,
			'error'     => '',
			'error_at'  => 0,
			'seen'      => array(), // order id => time first read.
			'queue'     => array(), // order id => array( show post id, next read time, first seen ).
		)
	);
}

/**
 * Save sync state.
 *
 * @param array $state State.
 */
function lavabp_wn_save_state( $state ) {
	update_option( 'lavabp_wn_state', $state, false );
}

/**
 * Last call time, so calls stay under Whatnot's 2 per second.
 *
 * @var float
 */
$GLOBALS['lavabp_wn_last_call'] = 0.0;

/**
 * GET from the Whatnot Seller API.
 *
 * @param string $path  Path after /v2.
 * @param array  $query Query args.
 * @param string $key   Key (default the saved one).
 * @return array|WP_Error
 */
function lavabp_wn_get( $path, $query = array(), $key = null ) {
	$key = null === $key ? lavabp_wn_key() : $key;
	if ( '' === $key ) {
		return new WP_Error( 'lavabp_no_key', __( 'No Whatnot key saved.', 'lavacards-break-pages' ) );
	}

	$gap = microtime( true ) - $GLOBALS['lavabp_wn_last_call'];
	if ( $gap < 0.55 ) {
		usleep( (int) ( ( 0.55 - $gap ) * 1000000 ) );
	}
	$GLOBALS['lavabp_wn_last_call'] = microtime( true );

	$url = LAVABP_WN_API . $path . ( $query ? '?' . http_build_query( $query ) : '' );
	$res = wp_remote_get(
		$url,
		array(
			'timeout' => 10,
			'headers' => array(
				'Authorization' => 'Bearer ' . $key,
				'Accept'        => 'application/json',
			),
		)
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	if ( 401 === $code || 403 === $code ) {
		return new WP_Error( 'lavabp_auth', __( 'Whatnot refused the key. Check it hasn\'t been deleted and has Read turned on for Shows and Orders.', 'lavacards-break-pages' ) );
	}
	if ( 429 === $code ) {
		return new WP_Error( 'lavabp_slow', __( 'Whatnot asked us to slow down. It will try again shortly.', 'lavacards-break-pages' ) );
	}
	if ( $code >= 300 ) {
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'lavabp_http', sprintf( __( 'Whatnot returned an error (%d).', 'lavacards-break-pages' ), $code ) );
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	return is_array( $body ) ? $body : array();
}

/**
 * Check a key: can it list shows and orders?
 *
 * @param string $key Key.
 * @return true|WP_Error
 */
function lavabp_wn_test_key( $key ) {
	$shows = lavabp_wn_get(
		'/shows',
		array(
			'status' => 'scheduled',
			'limit'  => 1,
		),
		$key
	);
	if ( is_wp_error( $shows ) ) {
		return 'lavabp_auth' === $shows->get_error_code()
			? new WP_Error( 'lavabp_auth', __( 'Whatnot refused that key, or it can\'t read your shows. Turn on Read for Shows and Orders.', 'lavacards-break-pages' ) )
			: $shows;
	}
	$orders = lavabp_wn_get( '/orders', array( 'limit' => 1 ), $key );
	if ( is_wp_error( $orders ) ) {
		return 'lavabp_auth' === $orders->get_error_code()
			? new WP_Error( 'lavabp_auth', __( 'That key can read shows but not orders, so sold spots can\'t be marked. Turn on Read for Orders in Whatnot.', 'lavacards-break-pages' ) )
			: $orders;
	}
	return true;
}

/**
 * Public Whatnot link for a show.
 *
 * @param string $show_id Whatnot show id.
 * @return string
 */
function lavabp_wn_show_link( $show_id ) {
	return 'https://www.whatnot.com/live/' . rawurlencode( $show_id );
}

/**
 * Find the show post for a Whatnot show id.
 *
 * @param string $show_id Whatnot show id.
 * @return int
 */
function lavabp_wn_post_for( $show_id ) {
	$ids = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_lavabp_wn_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => $show_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Whatnot show posts, keyed by Whatnot id.
 *
 * @return array Whatnot id => post id.
 */
function lavabp_wn_tracked() {
	global $wpdb;
	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft')",
			'_lavabp_wn_id',
			LAVABP_POST_TYPE
		)
	);
	$out  = array();
	foreach ( (array) $rows as $row ) {
		$out[ (string) $row->meta_value ] = (int) $row->post_id;
	}
	return $out;
}

/**
 * Bring the show image in from Whatnot.
 *
 * @param int   $post_id Show post.
 * @param array $thumb   Whatnot thumbnail { id, url, alt }.
 * @return int Attachment id (0 on failure).
 */
function lavabp_wn_import_image( $post_id, $thumb ) {
	if ( empty( $thumb['url'] ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = download_url( $thumb['url'], 20 );
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	$name = ! empty( $thumb['alt'] ) && preg_match( '/\.(jpe?g|png|webp|gif)$/i', $thumb['alt'] ) ? sanitize_file_name( $thumb['alt'] ) : 'whatnot-show-' . $post_id . '.jpg';
	$att  = media_handle_sideload(
		array(
			'name'     => $name,
			'tmp_name' => $tmp,
		),
		$post_id,
		get_the_title( $post_id )
	);
	if ( is_wp_error( $att ) ) {
		wp_delete_file( $tmp );
		return 0;
	}
	return (int) $att;
}

/**
 * Create or update the post for one Whatnot show.
 *
 * @param array $show Whatnot show.
 * @return int Post id (0 when skipped).
 */
function lavabp_wn_upsert_show( $show ) {
	if ( empty( $show['id'] ) ) {
		return 0;
	}
	$wid    = (string) $show['id'];
	$title  = isset( $show['title'] ) ? wp_strip_all_tags( (string) $show['title'] ) : '';
	$start  = ! empty( $show['scheduled_start_at'] ) ? (int) strtotime( $show['scheduled_start_at'] ) : 0;
	$status = isset( $show['status'] ) ? (string) $show['status'] : 'scheduled';
	$thumb  = isset( $show['thumbnail'] ) && is_array( $show['thumbnail'] ) ? $show['thumbnail'] : array();
	$public = ! isset( $show['visibility'] ) || 'public' === $show['visibility'];

	$post_id = lavabp_wn_post_for( $wid );

	if ( ! $post_id ) {
		// Only new shows that are coming up or live, public, and only if auto-add is on.
		if ( ! lavabp_get_setting( 'wn_auto_add' ) || ! $public || ! in_array( $status, array( 'scheduled', 'live' ), true ) ) {
			return 0;
		}
		$post_id = wp_insert_post(
			array(
				'post_type'   => LAVABP_POST_TYPE,
				'post_status' => lavabp_get_setting( 'wn_publish' ) ? 'publish' : 'draft',
				'post_title'  => $title,
			),
			true
		);
		if ( is_wp_error( $post_id ) || ! $post_id ) {
			return 0;
		}
		update_post_meta( $post_id, '_lavabp_wn_id', $wid );
		update_post_meta( $post_id, '_lavabp_wn_title', $title );
		update_post_meta( $post_id, '_lavabp_spots', array() );
	} elseif ( $title && get_post_meta( $post_id, '_lavabp_wn_title', true ) !== $title ) {
		// Follow title changes made on Whatnot, unless the title was changed here.
		if ( get_post_field( 'post_title', $post_id ) === get_post_meta( $post_id, '_lavabp_wn_title', true ) ) {
			wp_update_post(
				array(
					'ID'         => $post_id,
					'post_title' => $title,
				)
			);
		}
		update_post_meta( $post_id, '_lavabp_wn_title', $title );
	}

	if ( $start ) {
		update_post_meta( $post_id, '_lavabp_start', $start );
	}
	update_post_meta( $post_id, '_lavabp_whatnot_url', lavabp_wn_show_link( $wid ) );
	update_post_meta( $post_id, '_lavabp_wn_status', $status );
	if ( ! empty( $show['ended_at'] ) ) {
		update_post_meta( $post_id, '_lavabp_wn_ended_at', (int) strtotime( $show['ended_at'] ) );
	}

	// Cancelled on Whatnot: take it off the site (back to draft) unless something sold.
	if ( 'cancelled' === $status && 'publish' === get_post_status( $post_id ) && ! get_post_meta( $post_id, '_lavabp_sales', true ) ) {
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			)
		);
	}

	// Image: bring it in, and follow changes unless the image was changed here.
	if ( ! empty( $thumb['id'] ) && (string) get_post_meta( $post_id, '_lavabp_wn_thumb', true ) !== (string) $thumb['id'] ) {
		$ours    = (int) get_post_meta( $post_id, '_lavabp_wn_att', true );
		$current = (int) get_post_thumbnail_id( $post_id );
		if ( ! $current || $current === $ours ) {
			$att = lavabp_wn_import_image( $post_id, $thumb );
			if ( $att ) {
				set_post_thumbnail( $post_id, $att );
				update_post_meta( $post_id, '_lavabp_wn_att', $att );
			}
		}
		update_post_meta( $post_id, '_lavabp_wn_thumb', (string) $thumb['id'] );
	}

	lavabp_maybe_auto_list( (int) $post_id );

	return (int) $post_id;
}

/**
 * Import coming-up and live shows, and catch shows that have ended or been cancelled.
 *
 * @return true|WP_Error
 */
function lavabp_wn_sync_shows() {
	$seen = array();
	foreach ( array( 'live', 'scheduled' ) as $status ) {
		$res = lavabp_wn_get(
			'/shows',
			array(
				'status'  => $status,
				'limit'   => 50,
				'reverse' => 'false',
			)
		);
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		foreach ( isset( $res['data'] ) ? (array) $res['data'] : array() as $show ) {
			$seen[ (string) $show['id'] ] = 1;
			lavabp_wn_upsert_show( $show );
		}
	}

	// Shows we have as scheduled/live that weren't listed: read them to see what happened.
	$checked = 0;
	foreach ( lavabp_wn_tracked() as $wid => $post_id ) {
		if ( isset( $seen[ $wid ] ) || ! in_array( get_post_meta( $post_id, '_lavabp_wn_status', true ), array( 'scheduled', 'live', '' ), true ) ) {
			continue;
		}
		if ( ++$checked > 5 ) {
			break;
		}
		$show = lavabp_wn_get( '/shows/' . rawurlencode( $wid ) );
		if ( is_wp_error( $show ) ) {
			if ( 'lavabp_http' === $show->get_error_code() ) {
				update_post_meta( $post_id, '_lavabp_wn_status', 'ended' );
				continue;
			}
			return $show;
		}
		$show = isset( $show['data'] ) && is_array( $show['data'] ) ? $show['data'] : $show;
		lavabp_wn_upsert_show( $show );
	}
	return true;
}

/**
 * Shows whose sales are worth reading now: presales up to a week ahead,
 * live shows, shows ended in the last 12 hours, and shows with draws still to land.
 *
 * @param array $tracked Whatnot id => post id.
 * @return array Whatnot id => post id.
 */
function lavabp_wn_active_shows( $tracked ) {
	$now    = time();
	$active = array();
	foreach ( $tracked as $wid => $post_id ) {
		$status = get_post_meta( $post_id, '_lavabp_wn_status', true );
		$start  = (int) get_post_meta( $post_id, '_lavabp_start', true );
		$ended  = (int) get_post_meta( $post_id, '_lavabp_wn_ended_at', true );
		if ( 'live' === $status
			|| ( 'scheduled' === $status && $start && $start < $now + WEEK_IN_SECONDS )
			|| ( in_array( $status, array( 'ended', 'stopped' ), true ) && ( $ended ? $ended : $start ) > $now - 12 * HOUR_IN_SECONDS ) ) {
			$active[ $wid ] = $post_id;
		}
	}
	return $active;
}

/**
 * Read new orders and mark sold spots on the matching shows.
 *
 * @param int $max_items Most order item reads this run.
 * @return true|WP_Error
 */
function lavabp_wn_sync_orders( $max_items = 8 ) {
	$tracked = lavabp_wn_tracked();
	$state   = lavabp_wn_state();
	$now     = time();
	$by_post = array_flip( $tracked );

	// 1. Newest orders first, until we reach orders we've already read.
	$cursor = null;
	for ( $page = 0; $page < 4; $page++ ) {
		$query = array( 'limit' => 50 );
		if ( $cursor ) {
			$query['cursor'] = $cursor;
		}
		$res = lavabp_wn_get( '/orders', $query );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$orders = isset( $res['data'] ) ? (array) $res['data'] : array();
		$fresh  = 0;
		foreach ( $orders as $o ) {
			$oid       = (string) $o['id'];
			$sid       = isset( $o['show_id'] ) ? (string) $o['show_id'] : '';
			$cancelled = ! empty( $o['cancelled_at'] ) || ( isset( $o['status'] ) && in_array( $o['status'], array( 'cancelled', 'canceled', 'refunded' ), true ) );

			if ( isset( $state['seen'][ $oid ] ) ) {
				// Already read; still catch a cancellation.
				if ( $cancelled && $sid && isset( $tracked[ $sid ] ) ) {
					lavabp_wn_cancel_sale( $tracked[ $sid ], $oid );
				}
				continue;
			}
			++$fresh;
			$state['seen'][ $oid ] = $now;
			if ( ! $sid || ! isset( $tracked[ $sid ] ) || $cancelled ) {
				continue;
			}
			if ( isset( $o['transaction_type'] ) && 'giveaway' === $o['transaction_type'] ) {
				continue;
			}
			$state['queue'][ $oid ] = array( $tracked[ $sid ], 0, $now );
		}
		$cursor = isset( $res['next_cursor'] ) ? $res['next_cursor'] : null;
		// Stop once a page brings nothing new, or orders are older than two weeks.
		$last = end( $orders );
		if ( ! $fresh || ! $cursor || ( $last && strtotime( $last['created_at'] ) < $now - 2 * WEEK_IN_SECONDS ) ) {
			break;
		}
	}

	// 2. Read the items of queued orders (titles say which spot sold).
	$reads = 0;
	foreach ( $state['queue'] as $oid => $job ) {
		list( $post_id, $next, $first ) = $job;
		if ( ! isset( $by_post[ $post_id ] ) || $first < $now - 14 * DAY_IN_SECONDS ) {
			unset( $state['queue'][ $oid ] );
			continue;
		}
		if ( $next > $now ) {
			continue;
		}
		if ( $reads >= $max_items ) {
			break;
		}
		++$reads;
		$items = lavabp_wn_get( '/orders/' . rawurlencode( (string) $oid ) . '/items', array( 'limit' => 50 ) );
		if ( is_wp_error( $items ) ) {
			if ( 'lavabp_slow' === $items->get_error_code() ) {
				break;
			}
			$state['queue'][ $oid ][1] = $now + 300;
			continue;
		}
		$pending = false;
		foreach ( isset( $items['data'] ) ? (array) $items['data'] : array() as $item ) {
			$title = isset( $item['purchased_item']['title'] ) ? (string) $item['purchased_item']['title'] : '';
			if ( '' === $title ) {
				continue;
			}
			$price   = isset( $item['unit_price']['amount'] ) ? (float) $item['unit_price']['amount'] : null;
			$qty     = max( 1, isset( $item['quantity'] ) ? (int) $item['quantity'] : 1 );
			$is_p    = lavabp_is_pending_title( $title );
			$pending = $pending || $is_p;
			lavabp_wn_add_sale( $post_id, $oid . ':' . $item['id'], $title, $price, $qty, $is_p );
		}
		if ( $pending ) {
			// Random spot not drawn yet: read again until the draw shows up.
			$live                      = 'live' === get_post_meta( $post_id, '_lavabp_wn_status', true );
			$state['queue'][ $oid ][1] = $now + ( $live ? 60 : 600 );
		} else {
			unset( $state['queue'][ $oid ] );
		}
	}

	// Keep the read-orders list to the last 30 days.
	foreach ( $state['seen'] as $oid => $at ) {
		if ( $at < $now - 30 * DAY_IN_SECONDS ) {
			unset( $state['seen'][ $oid ] );
		}
	}
	$state['orders_at'] = $now;
	lavabp_wn_save_state( $state );
	return true;
}

/**
 * Record a sold item on a show.
 *
 * @param int        $post_id Show post.
 * @param string     $key     Order id : item id.
 * @param string     $title   Sold item title.
 * @param float|null $price   Price paid.
 * @param int        $qty     Quantity.
 * @param bool       $pending Random spot not drawn yet.
 */
function lavabp_wn_add_sale( $post_id, $key, $title, $price, $qty, $pending ) {
	$sales         = get_post_meta( $post_id, '_lavabp_sales', true );
	$sales         = is_array( $sales ) ? $sales : array();
	$sales[ $key ] = array(
		't'  => mb_substr( $title, 0, 200 ),
		'p'  => $price,
		'q'  => $qty,
		'd'  => $pending ? 1 : 0,
		'at' => isset( $sales[ $key ]['at'] ) ? $sales[ $key ]['at'] : time(),
	);
	update_post_meta( $post_id, '_lavabp_sales', $sales );
}

/**
 * Drop the sales of a cancelled order.
 *
 * @param int    $post_id Show post.
 * @param string $oid     Order id.
 */
function lavabp_wn_cancel_sale( $post_id, $oid ) {
	$sales = get_post_meta( $post_id, '_lavabp_sales', true );
	if ( ! is_array( $sales ) ) {
		return;
	}
	$changed = false;
	foreach ( array_keys( $sales ) as $key ) {
		if ( 0 === strpos( $key, $oid . ':' ) ) {
			unset( $sales[ $key ] );
			$changed = true;
		}
	}
	if ( $changed ) {
		update_post_meta( $post_id, '_lavabp_sales', $sales );
	}
}

/**
 * Run a sync. Shows are re-read every 15 minutes (5 near a show), orders every run
 * while a show is selling.
 *
 * @param bool $force     Read everything now.
 * @param int  $max_items Most order item reads.
 * @return true|WP_Error
 */
function lavabp_wn_sync( $force = false, $max_items = 8 ) {
	if ( ! lavabp_wn_connected() ) {
		return new WP_Error( 'lavabp_no_key', __( 'No Whatnot key saved.', 'lavacards-break-pages' ) );
	}
	if ( get_transient( 'lavabp_wn_lock' ) ) {
		return true;
	}
	set_transient( 'lavabp_wn_lock', 1, 45 );

	$state  = lavabp_wn_state();
	$now    = time();
	$active = lavabp_wn_active_shows( lavabp_wn_tracked() );
	$soon   = false;
	foreach ( $active as $post_id ) {
		$start = (int) get_post_meta( $post_id, '_lavabp_start', true );
		if ( abs( $start - $now ) < HOUR_IN_SECONDS || 'live' === get_post_meta( $post_id, '_lavabp_wn_status', true ) ) {
			$soon = true;
		}
	}

	$result = true;
	if ( $force || $now - $state['shows_at'] > ( $soon ? 5 : 15 ) * MINUTE_IN_SECONDS ) {
		$result = lavabp_wn_sync_shows();
		if ( ! is_wp_error( $result ) ) {
			$state             = lavabp_wn_state();
			$state['shows_at'] = $now;
			lavabp_wn_save_state( $state );
			$active = lavabp_wn_active_shows( lavabp_wn_tracked() );
		}
	}

	if ( $active ) {
		lavabp_refresh_sheets_for( array_values( $active ) );
	}

	if ( ! is_wp_error( $result ) && ( $force || $active || lavabp_wn_state()['queue'] ) ) {
		$result = lavabp_wn_sync_orders( $max_items );
	}

	$state = lavabp_wn_state();
	if ( is_wp_error( $result ) ) {
		$state['error']    = $result->get_error_message();
		$state['error_at'] = $now;
	} else {
		$state['error'] = '';
	}
	lavabp_wn_save_state( $state );
	delete_transient( 'lavabp_wn_lock' );
	return $result;
}

/* ---------- Schedule ---------- */

add_filter( 'cron_schedules', 'lavabp_cron_schedules' ); // phpcs:ignore WordPress.WP.CronInterval.ChangeDetected

/**
 * A five-minute schedule.
 *
 * @param array $schedules Schedules.
 * @return array
 */
function lavabp_cron_schedules( $schedules ) {
	$schedules['lavabp_5min'] = array(
		'interval' => 5 * MINUTE_IN_SECONDS, // phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- sold spots during a live show need a short interval.
		'display'  => __( 'Every 5 minutes (Break Pages)', 'lavacards-break-pages' ),
	);
	return $schedules;
}

add_action( 'init', 'lavabp_schedule_sync' );

/**
 * Keep the sync scheduled while a key is saved.
 */
function lavabp_schedule_sync() {
	$next = wp_next_scheduled( 'lavabp_wn_cron' );
	if ( lavabp_wn_connected() && ! $next ) {
		wp_schedule_event( time() + 60, 'lavabp_5min', 'lavabp_wn_cron' );
	} elseif ( ! lavabp_wn_connected() && $next ) {
		wp_clear_scheduled_hook( 'lavabp_wn_cron' );
	}
}

add_action( 'lavabp_wn_cron', 'lavabp_run_cron_sync' );

/**
 * Scheduled sync.
 */
function lavabp_run_cron_sync() {
	lavabp_wn_sync( false, 12 );
}

/* ---------- Data: sold spots from Whatnot ---------- */

add_filter( 'lavabp_show_data', 'lavabp_wn_show_data', 5, 2 );

/**
 * Apply Whatnot status and sales to a show's data.
 *
 * @param array   $data Show data.
 * @param WP_Post $post Show post.
 * @return array
 */
function lavabp_wn_show_data( $data, $post ) {
	$wid = (string) get_post_meta( $post->ID, '_lavabp_wn_id', true );
	if ( '' === $wid ) {
		return $data;
	}
	$data['source']   = 'whatnot';
	$data['wn_id']    = $wid;
	$data['wn_state'] = (string) get_post_meta( $post->ID, '_lavabp_wn_status', true );

	// Whatnot's own status wins over the clock.
	if ( ! get_post_meta( $post->ID, '_lavabp_ended', true ) ) {
		switch ( $data['wn_state'] ) {
			case 'live':
				$data['status'] = 'live';
				break;
			case 'ended':
			case 'stopped':
			case 'cancelled':
				$data['status'] = 'ended';
				break;
			case 'scheduled':
				if ( 'ended' === $data['status'] ) {
					$data['status'] = 'live'; // Running late: Whatnot hasn't ended it.
				}
				break;
		}
	}

	$sales = get_post_meta( $post->ID, '_lavabp_sales', true );
	$sales = is_array( $sales ) ? $sales : array();
	uasort(
		$sales,
		function ( $a, $b ) {
			return $a['at'] <=> $b['at'];
		}
	);

	$data['pending'] = 0;
	$data['extra']   = array();
	if ( ! $sales ) {
		return $data;
	}

	if ( $data['spots'] ) {
		// A spot list: cross off the spots that sold.
		$table = lavabp_spot_lookup( $data['spots'] );
		foreach ( $sales as $sale ) {
			if ( ! empty( $sale['d'] ) ) {
				$data['pending'] += (int) $sale['q'];
				continue;
			}
			$i = lavabp_match_title( $sale['t'], $table );
			if ( null !== $i ) {
				$data['spots'][ $i ]['status'] = 'sold';
			} else {
				$data['extra'][] = lavabp_spot_label( lavabp_spot_name_from_title( $sale['t'] ) );
			}
		}
		$sold = 0;
		foreach ( $data['spots'] as $spot ) {
			$sold += 'sold' === $spot['status'] ? 1 : 0;
		}
		$data['spots_left'] = max( 0, $data['spots_total'] - $sold - $data['pending'] );
	} else {
		// No list: show what has sold so far.
		$data['mode']  = 'sold_only';
		$data['spots'] = array();
		$prices        = array();
		foreach ( $sales as $sale ) {
			if ( ! empty( $sale['d'] ) ) {
				$data['pending'] += (int) $sale['q'];
				continue;
			}
			$data['spots'][] = array(
				'name'   => lavabp_spot_name_from_title( $sale['t'] ),
				'price'  => $sale['p'],
				'status' => 'sold',
			);
			if ( null !== $sale['p'] && $sale['p'] > 0 ) {
				$prices[] = (float) $sale['p'];
			}
		}
		$data['spots_total'] = count( $data['spots'] ) + $data['pending'];
		$data['spots_left']  = 0;
		$data['price_min']   = $prices ? min( $prices ) : null;
		$data['price_max']   = $prices ? max( $prices ) : null;
	}
	return $data;
}

/* ---------- Live refresh for show pages ---------- */

add_action( 'rest_api_init', 'lavabp_register_rest' );

/**
 * GET /wp-json/lavacards-break-pages/v1/show/<id>: fresh status and spots for a show page.
 */
function lavabp_register_rest() {
	register_rest_route(
		'lavacards-break-pages/v1',
		'/show/(?P<id>\d+)',
		array(
			'methods'             => 'GET',
			'callback'            => 'lavabp_rest_show',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'validate_callback' => function ( $v ) {
						return is_numeric( $v );
					},
				),
			),
		)
	);
}

/**
 * Fresh show data. While a Whatnot show is selling, reads new sales first
 * (at most once every 45 seconds for the whole site).
 *
 * @param WP_REST_Request $req Request.
 * @return WP_REST_Response|WP_Error
 */
function lavabp_rest_show( $req ) {
	$id = (int) $req['id'];
	if ( LAVABP_POST_TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return new WP_Error( 'lavabp_not_found', 'Not found', array( 'status' => 404 ) );
	}
	$data = lavabp_get_show_data( $id );
	if ( 'whatnot' === $data['source'] && in_array( $data['status'], array( 'live', 'upcoming' ), true ) && lavabp_wn_connected() ) {
		$state = lavabp_wn_state();
		if ( time() - (int) $state['orders_at'] > 45 ) {
			lavabp_wn_sync( false, 4 );
			$data = lavabp_get_show_data( $id );
		}
	}
	return rest_ensure_response(
		array(
			'status' => $data['status'],
			'left'   => $data['spots_left'],
			'total'  => $data['spots_total'],
			'parts'  => array(
				'status' => lavabp_status_html( $data ),
				'stats'  => lavabp_stats_html( $data ),
				'spots'  => lavabp_spots_html( $data ),
			),
		)
	);
}
