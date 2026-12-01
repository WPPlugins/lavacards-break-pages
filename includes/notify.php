<?php
/**
 * Announcements: post to a Discord channel (webhook) and/or a Telegram chat
 * (bot) when a show is booked, goes live, or is nearly sold out.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Announcement defaults.
 *
 * @return array
 */
function lavabp_notify_defaults() {
	return array(
		'notify_booked'  => 1,
		'notify_live'    => 1,
		'notify_low'     => 3,
		'notify_mention' => '',
		'notify_since'   => 0,
	);
}

/**
 * Saved webhook / bot details (kept out of the main settings and not autoloaded).
 *
 * @return array { discord: string, tg_token: string, tg_chat: string }
 */
function lavabp_notify_keys() {
	$keys = get_option( 'lavabp_notify_keys', array() );
	return wp_parse_args(
		is_array( $keys ) ? $keys : array(),
		array(
			'discord'  => '',
			'tg_token' => '',
			'tg_chat'  => '',
		)
	);
}

/**
 * Whether any channel is set up.
 *
 * @return bool
 */
function lavabp_notify_on() {
	$k = lavabp_notify_keys();
	return '' !== $k['discord'] || ( '' !== $k['tg_token'] && '' !== $k['tg_chat'] );
}

/**
 * Sanitize the announcement fields (and save the keys in their own option).
 *
 * @param array $input   Raw input.
 * @param array $current Current settings.
 * @return array Settings part.
 */
function lavabp_sanitize_notify( $input, $current ) {
	$keys = lavabp_notify_keys();
	$was  = lavabp_notify_on();

	if ( ! empty( $input['discord_remove'] ) ) {
		$keys['discord'] = '';
	} elseif ( ! empty( $input['discord_url'] ) ) {
		$url = esc_url_raw( trim( wp_unslash( $input['discord_url'] ) ) );
		if ( preg_match( '#^https://(?:ptb\.|canary\.)?(?:discord|discordapp)\.com/api/webhooks/\d+/[\w-]+#', $url ) ) {
			$keys['discord'] = $url;
		} else {
			add_settings_error( 'lavabp_settings', 'discord', __( 'That doesn\'t look like a Discord webhook link. In Discord: channel settings → Integrations → Webhooks → Copy Webhook URL.', 'lavacards-break-pages' ) );
		}
	}
	if ( ! empty( $input['tg_remove'] ) ) {
		$keys['tg_token'] = '';
		$keys['tg_chat']  = '';
	} else {
		if ( ! empty( $input['tg_token'] ) ) {
			$token = trim( sanitize_text_field( wp_unslash( $input['tg_token'] ) ) );
			if ( preg_match( '/^\d+:[\w-]{20,}$/', $token ) ) {
				$keys['tg_token'] = $token;
			} else {
				add_settings_error( 'lavabp_settings', 'tg', __( 'That doesn\'t look like a Telegram bot token (it looks like 123456:ABC-DEF…).', 'lavacards-break-pages' ) );
			}
		}
		if ( isset( $input['tg_chat'] ) && '' !== trim( (string) $input['tg_chat'] ) ) {
			$keys['tg_chat'] = preg_replace( '/[^\w@\-]/', '', trim( wp_unslash( $input['tg_chat'] ) ) );
		}
	}
	update_option( 'lavabp_notify_keys', $keys, false );

	$out = array(
		'notify_booked'  => empty( $input['notify_booked'] ) ? 0 : 1,
		'notify_live'    => empty( $input['notify_live'] ) ? 0 : 1,
		'notify_low'     => isset( $input['notify_low'] ) ? max( 0, min( 99, (int) $input['notify_low'] ) ) : 0,
		'notify_mention' => isset( $input['notify_mention'] ) && in_array( $input['notify_mention'], array( 'here', 'everyone' ), true ) ? $input['notify_mention'] : '',
		'notify_since'   => isset( $current['notify_since'] ) ? (int) $current['notify_since'] : 0,
	);
	// Only shows added from now on are announced as "booked", so turning this on doesn't post your whole history.
	if ( ! $was && lavabp_notify_on() ) {
		$out['notify_since'] = time();
	}
	return $out;
}

/**
 * Settings rows.
 *
 * @param array  $s    Settings.
 * @param string $name Option name.
 */
function lavabp_notify_settings_rows( $s, $name ) {
	$k = lavabp_notify_keys();
	?>
	<h2 id="lavabp-announce"><?php esc_html_e( 'Announcements (Discord and Telegram)', 'lavacards-break-pages' ); ?></h2>
	<p><?php esc_html_e( 'Post to your community automatically, with the show image, time and a link to the show page.', 'lavacards-break-pages' ); ?></p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><label for="lavabp-discord"><?php esc_html_e( 'Discord webhook', 'lavacards-break-pages' ); ?></label></th>
			<td>
				<input type="url" id="lavabp-discord" class="large-text" name="<?php echo esc_attr( $name ); ?>[discord_url]" value="" placeholder="<?php echo esc_attr( $k['discord'] ? __( 'Saved. Paste a new link to replace it.', 'lavacards-break-pages' ) : 'https://discord.com/api/webhooks/…' ); ?>" autocomplete="off">
				<?php if ( $k['discord'] ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[discord_remove]" value="1"> <?php esc_html_e( 'Remove', 'lavacards-break-pages' ); ?></label>
				<?php endif; ?>
				<p class="description"><?php esc_html_e( 'In Discord: Edit Channel → Integrations → Webhooks → New Webhook → Copy Webhook URL.', 'lavacards-break-pages' ); ?></p>
				<p>
					<label for="lavabp-mention"><?php esc_html_e( 'Ping', 'lavacards-break-pages' ); ?></label>
					<select id="lavabp-mention" name="<?php echo esc_attr( $name ); ?>[notify_mention]">
						<option value="" <?php selected( $s['notify_mention'], '' ); ?>><?php esc_html_e( 'Nobody', 'lavacards-break-pages' ); ?></option>
						<option value="here" <?php selected( $s['notify_mention'], 'here' ); ?>>@here</option>
						<option value="everyone" <?php selected( $s['notify_mention'], 'everyone' ); ?>>@everyone</option>
					</select>
				</p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="lavabp-tg-token"><?php esc_html_e( 'Telegram', 'lavacards-break-pages' ); ?></label></th>
			<td>
				<input type="text" id="lavabp-tg-token" class="regular-text" name="<?php echo esc_attr( $name ); ?>[tg_token]" value="" placeholder="<?php echo esc_attr( $k['tg_token'] ? __( 'Bot token saved', 'lavacards-break-pages' ) : __( 'Bot token', 'lavacards-break-pages' ) ); ?>" autocomplete="off">
				<input type="text" class="regular-text" style="width:14em" name="<?php echo esc_attr( $name ); ?>[tg_chat]" value="<?php echo esc_attr( $k['tg_chat'] ); ?>" placeholder="<?php esc_attr_e( '@channel or chat ID', 'lavacards-break-pages' ); ?>" aria-label="<?php esc_attr_e( 'Telegram channel or chat ID', 'lavacards-break-pages' ); ?>">
				<?php if ( $k['tg_token'] ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[tg_remove]" value="1"> <?php esc_html_e( 'Remove', 'lavacards-break-pages' ); ?></label>
				<?php endif; ?>
				<p class="description"><?php esc_html_e( 'Make a bot with @BotFather, add it to your channel as an admin, then paste its token and the channel\'s @name.', 'lavacards-break-pages' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Post when', 'lavacards-break-pages' ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[notify_booked]" value="1" <?php checked( $s['notify_booked'], 1 ); ?>> <?php esc_html_e( 'A new show is booked', 'lavacards-break-pages' ); ?></label><br>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[notify_live]" value="1" <?php checked( $s['notify_live'], 1 ); ?>> <?php esc_html_e( 'A show goes live', 'lavacards-break-pages' ); ?></label><br>
				<?php
				printf(
					/* translators: %s: number box. */
					esc_html__( 'Only %s spots are left (0 = off)', 'lavacards-break-pages' ),
					'<input type="number" class="small-text" min="0" max="99" name="' . esc_attr( $name ) . '[notify_low]" value="' . esc_attr( $s['notify_low'] ) . '" aria-label="' . esc_attr__( 'Spots left', 'lavacards-break-pages' ) . '">'
				);
				?>
				<?php if ( lavabp_notify_on() ) : ?>
					<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lavabp_notify_test' ), 'lavabp_notify_test' ) ); ?>"><?php esc_html_e( 'Send a test post', 'lavacards-break-pages' ); ?></a></p>
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * The text and parts of a post.
 *
 * @param string $event booked | live | low | test.
 * @param array  $data  Show data.
 * @return array { title, text, url, image }
 */
function lavabp_notify_message( $event, $data ) {
	$title = html_entity_decode( $data['title'], ENT_QUOTES, 'UTF-8' );
	switch ( $event ) {
		case 'live':
			/* translators: %s: show title. */
			$head = sprintf( __( '🔴 Live now: %s', 'lavacards-break-pages' ), $title );
			break;
		case 'low':
			$head = sprintf(
				/* translators: 1: spots left, 2: show title. */
				_n( '🔥 Only %1$s spot left: %2$s', '🔥 Only %1$s spots left: %2$s', $data['spots_left'], 'lavacards-break-pages' ),
				number_format_i18n( $data['spots_left'] ),
				$title
			);
			break;
		case 'test':
			/* translators: %s: show title. */
			$head = sprintf( __( '✅ Test from lava.cards Break Pages: %s', 'lavacards-break-pages' ), $title );
			break;
		default:
			/* translators: %s: show title. */
			$head = sprintf( __( '📅 New break booked: %s', 'lavacards-break-pages' ), $title );
	}
	$lines = array( lavabp_share_text( $data ) );
	if ( $data['whatnot_url'] && 'ended' !== $data['status'] ) {
		/* translators: %s: link. */
		$lines[] = sprintf( __( 'Join on Whatnot: %s', 'lavacards-break-pages' ), $data['whatnot_url'] );
	}
	/* translators: %s: link. */
	$lines[] = sprintf( __( 'Spots: %s', 'lavacards-break-pages' ), $data['url'] );
	return array(
		'title' => $head,
		'text'  => implode( "\n", $lines ),
		'url'   => $data['url'],
		'image' => $data['image_id'] ? (string) wp_get_attachment_image_url( $data['image_id'], 'large' ) : (string) $data['image_url'],
	);
}

/**
 * Send a post to every channel that is set up.
 *
 * @param string $event Event.
 * @param array  $data  Show data.
 * @return array Errors (empty when all went through).
 */
function lavabp_notify_send( $event, $data ) {
	$k    = lavabp_notify_keys();
	$msg  = lavabp_notify_message( $event, $data );
	$errs = array();

	if ( $k['discord'] ) {
		$mention = (string) lavabp_get_setting( 'notify_mention' );
		$embed   = array(
			'title'       => mb_substr( $msg['title'], 0, 250 ),
			'url'         => $msg['url'],
			'description' => mb_substr( $msg['text'], 0, 2000 ),
			'color'       => 'live' === $event ? 0xe4202f : 0xff5a1f,
		);
		if ( $msg['image'] ) {
			$embed['image'] = array( 'url' => $msg['image'] );
		}
		$body = array(
			'content'          => $mention ? '@' . $mention : '',
			'embeds'           => array( $embed ),
			'allowed_mentions' => array( 'parse' => $mention ? array( 'everyone' ) : array() ),
		);
		$res  = wp_remote_post(
			$k['discord'],
			array(
				'timeout' => 10,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		if ( $code < 200 || $code >= 300 ) {
			/* translators: %s: error. */
			$errs[] = sprintf( __( 'Discord: %s', 'lavacards-break-pages' ), is_wp_error( $res ) ? $res->get_error_message() : 'HTTP ' . $code );
		}
	}

	if ( $k['tg_token'] && $k['tg_chat'] ) {
		$text = $msg['title'] . "\n\n" . $msg['text'];
		$api  = 'https://api.telegram.org/bot' . rawurlencode( $k['tg_token'] ) . '/';
		$args = array(
			'chat_id' => $k['tg_chat'],
		);
		if ( $msg['image'] && ! preg_match( '#^https?://(localhost|127\.)#', $msg['image'] ) ) {
			$method          = 'sendPhoto';
			$args['photo']   = $msg['image'];
			$args['caption'] = mb_substr( $text, 0, 1000 );
		} else {
			$method       = 'sendMessage';
			$args['text'] = mb_substr( $text, 0, 4000 );
		}
		$res  = wp_remote_post(
			$api . $method,
			array(
				'timeout' => 10,
				'body'    => $args,
			)
		);
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		if ( 200 !== $code ) {
			$detail = is_wp_error( $res ) ? $res->get_error_message() : 'HTTP ' . $code;
			$json   = is_wp_error( $res ) ? null : json_decode( wp_remote_retrieve_body( $res ), true );
			if ( is_array( $json ) && ! empty( $json['description'] ) ) {
				$detail = $json['description'];
			}
			/* translators: %s: error. */
			$errs[] = sprintf( __( 'Telegram: %s', 'lavacards-break-pages' ), $detail );
		}
	}
	return $errs;
}

add_action( 'lavabp_tick', 'lavabp_notify_check' );

/**
 * Every few minutes: post anything new (each show and event is posted once).
 */
function lavabp_notify_check() {
	if ( ! lavabp_notify_on() ) {
		return;
	}
	$since = (int) lavabp_get_setting( 'notify_since' );
	$ids   = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'fields'         => 'ids',
			'meta_key'       => '_lavabp_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value_num',
			'order'          => 'ASC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_lavabp_start',
					'value'   => time() - 6 * HOUR_IN_SECONDS,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		$data = lavabp_get_show_data( $id );
		if ( ! $data ) {
			continue;
		}
		$done  = get_post_meta( $id, '_lavabp_notified', true );
		$done  = is_array( $done ) ? $done : array();
		$event = '';
		if ( 'live' === $data['status'] && lavabp_get_setting( 'notify_live' ) && empty( $done['live'] ) && $data['start'] > time() - HOUR_IN_SECONDS ) {
			$event = 'live';
		} elseif ( 'upcoming' === $data['status'] && lavabp_get_setting( 'notify_booked' ) && empty( $done['booked'] ) && get_post_time( 'U', true, $id ) >= $since ) {
			$event = 'booked';
		} elseif ( in_array( $data['status'], array( 'upcoming', 'live' ), true ) && empty( $done['low'] ) && 'sold_only' !== $data['mode'] ) {
			$low = (int) lavabp_get_setting( 'notify_low' );
			if ( $low > 0 && $data['spots_total'] > $low && $data['spots_left'] > 0 && $data['spots_left'] <= $low ) {
				$event = 'low';
			}
		}
		if ( '' === $event ) {
			continue;
		}
		// Mark first so a slow or failed post is never repeated.
		$done[ $event ] = time();
		if ( 'live' === $event ) {
			$done['booked'] = isset( $done['booked'] ) ? $done['booked'] : time();
		}
		update_post_meta( $id, '_lavabp_notified', $done );
		lavabp_notify_send( $event, $data );
	}
}

add_action( 'admin_post_lavabp_notify_test', 'lavabp_notify_test' );

/**
 * "Send a test post" button.
 */
function lavabp_notify_test() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_notify_test' );
	$id   = function_exists( 'lavabp_next_show_id' ) ? lavabp_next_show_id() : 0;
	$data = $id ? lavabp_get_show_data( $id ) : null;
	if ( ! $data ) {
		$data = array(
			'title'       => get_bloginfo( 'name' ),
			'url'         => home_url( '/' ),
			'whatnot_url' => '',
			'status'      => 'upcoming',
			'start'       => 0,
			'image_id'    => 0,
			'image_url'   => '',
			'spots_total' => 0,
			'spots_left'  => 0,
			'mode'        => 'list',
		);
	}
	$errs = lavabp_notify_send( 'test', $data );
	set_transient( 'lavabp_notify_result_' . get_current_user_id(), $errs ? implode( ' ', $errs ) : 'ok', 60 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-settings#lavabp-announce' ) );
	exit;
}

add_action( 'admin_notices', 'lavabp_notify_test_notice' );

/**
 * Result of the test post.
 */
function lavabp_notify_test_notice() {
	$key = 'lavabp_notify_result_' . get_current_user_id();
	$res = get_transient( $key );
	if ( false === $res ) {
		return;
	}
	delete_transient( $key );
	if ( 'ok' === $res ) {
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Test post sent. Check your Discord channel or Telegram chat.', 'lavacards-break-pages' ) . '</p></div>';
	} else {
		/* translators: %s: error. */
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( sprintf( __( 'The test post didn\'t go through. %s', 'lavacards-break-pages' ), $res ) ) . '</p></div>';
	}
}
