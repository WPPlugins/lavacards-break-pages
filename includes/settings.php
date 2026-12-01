<?php
/**
 * Settings: Settings → Break Pages.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default settings.
 *
 * @return array
 */
function lavabp_default_settings() {
	return array(
		'theme'          => 'theme',   // theme or a board look (lavabp_looks()).
		'accent'         => '#ff5a1f',
		'slug'           => 'shows',
		'currency'       => '$',
		'currency_code'  => '',
		'duration_hours' => 4,
		'show_countdown' => 1,
		'local_time'     => 1,
		'powered_by'     => 0,
		'full_width'     => 0,
		'bar'            => 1,
		'image_page'     => 1,
		'image_list'     => 1,
		'wn_auto_add'    => 1,
		'wn_publish'     => 1,
	) + lavabp_custom_defaults() + lavabp_woo_defaults() + lavabp_notify_defaults();
}

/**
 * Get all settings merged with defaults, or one setting.
 *
 * @param string|null $key Optional setting key.
 * @return mixed
 */
function lavabp_get_setting( $key = null ) {
	$saved    = get_option( 'lavabp_settings', array() );
	$settings = wp_parse_args( is_array( $saved ) ? $saved : array(), lavabp_default_settings() );
	// Looks from before 0.4.0.
	$old_looks = array(
		'dark'       => 'lava',
		'light'      => 'theme',
		'auto'       => 'theme',
		'scoreboard' => 'stadium',
		'slab'       => 'lava',
		'ticket'     => 'lava',
	);
	if ( isset( $old_looks[ $settings['theme'] ] ) ) {
		$settings['theme'] = $old_looks[ $settings['theme'] ];
	}
	if ( null === $key ) {
		return $settings;
	}
	return isset( $settings[ $key ] ) ? $settings[ $key ] : null;
}

add_action( 'admin_init', 'lavabp_register_settings' );

/**
 * Register the settings option.
 */
function lavabp_register_settings() {
	register_setting(
		'lavabp_settings_group',
		'lavabp_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'lavabp_sanitize_settings',
			'default'           => lavabp_default_settings(),
		)
	);
}

/**
 * Sanitize settings input.
 *
 * @param mixed $input Raw input.
 * @return array
 */
function lavabp_sanitize_settings( $input ) {
	$defaults = lavabp_default_settings();
	$input    = is_array( $input ) ? $input : array();
	$current  = lavabp_get_setting();

	// The Customise page saves only its own fields; everything else stays as it was.
	if ( isset( $input['_page'] ) && 'customise' === $input['_page'] ) {
		return array_merge( $current, lavabp_sanitize_custom( $input ) );
	}
	$out = array_intersect_key( $current, lavabp_custom_defaults() + lavabp_woo_defaults() );
	if ( lavabp_woo_active() ) {
		$out = array_merge( $out, lavabp_sanitize_woo( $input ) );
	}
	$out = array_merge( $out, lavabp_sanitize_notify( $input, $current ) );

	$out['theme']  = isset( $input['theme'] ) && array_key_exists( (string) $input['theme'], lavabp_looks() ) ? $input['theme'] : $defaults['theme'];
	$accent        = isset( $input['accent'] ) ? sanitize_hex_color( $input['accent'] ) : '';
	$out['accent'] = $accent ? $accent : $defaults['accent'];

	$slug        = isset( $input['slug'] ) ? sanitize_title( $input['slug'] ) : '';
	$out['slug'] = $slug ? $slug : $defaults['slug'];

	$currency        = isset( $input['currency'] ) ? sanitize_text_field( $input['currency'] ) : '';
	$out['currency'] = '' !== $currency ? mb_substr( $currency, 0, 5 ) : $defaults['currency'];

	$code                 = isset( $input['currency_code'] ) ? strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) $input['currency_code'] ) ) : '';
	$out['currency_code'] = 3 === strlen( $code ) ? $code : '';

	$hours                 = isset( $input['duration_hours'] ) ? (float) $input['duration_hours'] : $defaults['duration_hours'];
	$out['duration_hours'] = max( 0.5, min( 24, $hours ) );

	$out['show_countdown'] = empty( $input['show_countdown'] ) ? 0 : 1;
	$out['local_time']     = empty( $input['local_time'] ) ? 0 : 1;
	$out['powered_by']     = empty( $input['powered_by'] ) ? 0 : 1;
	$out['full_width']     = empty( $input['full_width'] ) ? 0 : 1;
	$out['bar']            = empty( $input['bar'] ) ? 0 : 1;
	$out['image_page']     = empty( $input['image_page'] ) ? 0 : 1;
	$out['image_list']     = empty( $input['image_list'] ) ? 0 : 1;
	$out['wn_auto_add']    = empty( $input['wn_auto_add'] ) ? 0 : 1;
	$out['wn_publish']     = empty( $input['wn_publish'] ) ? 0 : 1;

	$old = lavabp_get_setting( 'slug' );
	if ( $old !== $out['slug'] ) {
		update_option( 'lavabp_flush_rewrite', 1 );
	}

	return $out;
}

add_action( 'init', 'lavabp_maybe_flush_rewrite', 20 );

/**
 * Flush rewrite rules once after the shows slug changes.
 */
function lavabp_maybe_flush_rewrite() {
	if ( get_option( 'lavabp_flush_rewrite' ) ) {
		delete_option( 'lavabp_flush_rewrite' );
		flush_rewrite_rules();
	}
}

add_action( 'admin_menu', 'lavabp_settings_menu' );

/**
 * Add the settings page under the Shows menu.
 */
function lavabp_settings_menu() {
	add_submenu_page(
		'edit.php?post_type=' . LAVABP_POST_TYPE,
		__( 'Break Pages settings', 'lavacards-break-pages' ),
		__( 'Settings', 'lavacards-break-pages' ),
		'manage_options',
		'lavabp-settings',
		'lavabp_settings_page'
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( LAVABP_FILE ), 'lavabp_plugin_action_links' );

/**
 * Settings link on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function lavabp_plugin_action_links( $links ) {
	$url = admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-settings' );
	array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'lavacards-break-pages' ) . '</a>' );
	return $links;
}

/**
 * Render the settings page.
 */
function lavabp_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s    = lavabp_get_setting();
	$name = 'lavabp_settings';
	?>
	<div class="wrap lavabp-settings">
		<h1><?php esc_html_e( 'Break Pages settings', 'lavacards-break-pages' ); ?></h1>
		<?php lavabp_settings_notices(); ?>
		<div class="lavabp-settings__cols">
			<div class="lavabp-settings__main">
			<?php lavabp_connection_box(); ?>
			<form method="post" action="options.php">
				<?php settings_fields( 'lavabp_settings_group' ); ?>
				<h2><?php esc_html_e( 'Shows from Whatnot', 'lavacards-break-pages' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'New shows', 'lavacards-break-pages' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[wn_auto_add]" value="1" <?php checked( $s['wn_auto_add'], 1 ); ?>> <?php esc_html_e( 'Add new shows from Whatnot automatically', 'lavacards-break-pages' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[wn_publish]" value="1" <?php checked( $s['wn_publish'], 1 ); ?>> <?php esc_html_e( 'Put them on the site straight away (untick to save them as drafts to check first)', 'lavacards-break-pages' ); ?></label>
						</td>
					</tr>
				</table>
				<h2><?php esc_html_e( 'Look and times', 'lavacards-break-pages' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="lavabp-theme"><?php esc_html_e( 'Default look', 'lavacards-break-pages' ); ?></label></th>
						<td>
							<select id="lavabp-theme" name="<?php echo esc_attr( $name ); ?>[theme]">
								<?php foreach ( lavabp_looks() as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $s['theme'], $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<p><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[full_width]" value="1" <?php checked( $s['full_width'], 1 ); ?>> <?php esc_html_e( 'Stretch board looks edge to edge on show pages', 'lavacards-break-pages' ); ?></label><br><span class="description"><?php esc_html_e( 'Off: shows fit your theme\'s content width, like the rest of your pages.', 'lavacards-break-pages' ); ?></span></p>
							<p class="description"><?php esc_html_e( 'The board looks are the same designs as the lava.cards stream boards, so your site can match your stream. This is the look for the shows listing and any show without its own; each show and spot list can choose a different one.', 'lavacards-break-pages' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lavabp-currency"><?php esc_html_e( 'Currency symbol', 'lavacards-break-pages' ); ?></label></th>
						<td>
							<input type="text" id="lavabp-currency" class="small-text" name="<?php echo esc_attr( $name ); ?>[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>">
							<label for="lavabp-currency-code" style="margin-left:1em"><?php esc_html_e( 'Currency code', 'lavacards-break-pages' ); ?></label>
							<input type="text" id="lavabp-currency-code" class="small-text" maxlength="3" placeholder="AUD" name="<?php echo esc_attr( $name ); ?>[currency_code]" value="<?php echo esc_attr( $s['currency_code'] ); ?>">
							<p class="description"><?php esc_html_e( 'The code (AUD, USD, GBP…) lets Google show your spot prices in search results.', 'lavacards-break-pages' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lavabp-duration"><?php esc_html_e( 'Show length', 'lavacards-break-pages' ); ?></label></th>
						<td>
							<input type="number" id="lavabp-duration" class="small-text" min="0.5" max="24" step="0.5" name="<?php echo esc_attr( $name ); ?>[duration_hours]" value="<?php echo esc_attr( $s['duration_hours'] ); ?>"> <?php esc_html_e( 'hours', 'lavacards-break-pages' ); ?>
							<p class="description"><?php esc_html_e( 'A show counts as "Live now" from its start time for this long, unless you tick "Show has finished" on it.', 'lavacards-break-pages' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Times and countdown', 'lavacards-break-pages' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[show_countdown]" value="1" <?php checked( $s['show_countdown'], 1 ); ?>> <?php esc_html_e( 'Show a countdown to each show', 'lavacards-break-pages' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[local_time]" value="1" <?php checked( $s['local_time'], 1 ); ?>> <?php esc_html_e( 'Show start times in each visitor\'s own time zone', 'lavacards-break-pages' ); ?></label>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="lavabp-slug"><?php esc_html_e( 'Show page address', 'lavacards-break-pages' ); ?></label></th>
						<td>
							<code><?php echo esc_html( trailingslashit( home_url() ) ); ?></code><input type="text" id="lavabp-slug" class="regular-text" style="width:12em" name="<?php echo esc_attr( $name ); ?>[slug]" value="<?php echo esc_attr( $s['slug'] ); ?>"><code>/</code>
							<p class="description"><?php esc_html_e( 'Each show gets its own page at this address plus the show name. The Shows page made when you turned the plugin on lists them all; you can also add the Shows block to any page.', 'lavacards-break-pages' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Show images', 'lavacards-break-pages' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[image_page]" value="1" <?php checked( $s['image_page'], 1 ); ?>> <?php esc_html_e( 'Show the image on show pages', 'lavacards-break-pages' ); ?></label><br>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[image_list]" value="1" <?php checked( $s['image_list'], 1 ); ?>> <?php esc_html_e( 'Show images in the shows list', 'lavacards-break-pages' ); ?></label>
							<p class="description"><?php esc_html_e( 'The image is still used for share previews. Each show can also hide its own image (Show details).', 'lavacards-break-pages' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Next show bar', 'lavacards-break-pages' ); ?></th>
						<td>
							<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[bar]" value="1" <?php checked( $s['bar'], 1 ); ?>> <?php esc_html_e( 'Show a bar at the top of every page with your next show, a countdown and the Join button', 'lavacards-break-pages' ); ?></label>
							<p class="description"><?php esc_html_e( 'It says "Live now" while a show is live, and only appears when a show starts within the next 7 days. Visitors can close it.', 'lavacards-break-pages' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Credit link', 'lavacards-break-pages' ); ?></th>
						<td><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[powered_by]" value="1" <?php checked( $s['powered_by'], 1 ); ?>> <?php esc_html_e( 'Show a small "Powered by lava.cards" link under show pages', 'lavacards-break-pages' ); ?></label></td>
					</tr>
				</table>
				<?php lavabp_notify_settings_rows( $s, $name ); ?>
				<?php lavabp_woo_settings_rows( $s, $name ); ?>
				<?php submit_button(); ?>
			</form>
			</div>

			<aside class="lavabp-settings__side">
				<h2><?php esc_html_e( 'How to use', 'lavacards-break-pages' ); ?></h2>
				<ol>
					<li><?php esc_html_e( 'Connect Whatnot. Your shows come in on their own, with title, time and image, and spots are marked sold as they sell.', 'lavacards-break-pages' ); ?></li>
					<li><?php esc_html_e( 'Optional: open a show and load its spot list (paste or a ready-made list) so the page shows which spots are still open. Without a list it shows the spots sold so far.', 'lavacards-break-pages' ); ?></li>
					<li><?php esc_html_e( 'Not on Whatnot? Add a show by hand under Shows → Add New.', 'lavacards-break-pages' ); ?></li>
					<li>
						<?php esc_html_e( 'To put shows on any page, use the Break Pages blocks or these shortcodes:', 'lavacards-break-pages' ); ?>
						<br><code>[lava_shows]</code> <code>[lava_shows limit="3" when="upcoming"]</code> <code>[lava_show id="123"]</code>
					</li>
				</ol>
				<div class="lavabp-pro-box">
					<h2><?php esc_html_e( 'More Whatnot tools from lava.cards', 'lavacards-break-pages' ); ?></h2>
					<p><?php esc_html_e( 'The looks on your show pages come from the lava.cards stream overlays. Put the same board on your stream, crossing spots off as they sell, and add tools for the rest of your week:', 'lavacards-break-pages' ); ?></p>
					<ul class="lavabp-tools">
						<li><?php esc_html_e( 'Stream overlays: full board and chase board for OBS', 'lavacards-break-pages' ); ?></li>
						<li><?php esc_html_e( 'Pack & Ship: packing slips and shipping labels', 'lavacards-break-pages' ); ?></li>
						<li><?php esc_html_e( 'Finance Manager: profit per show and per break', 'lavacards-break-pages' ); ?></li>
						<li><?php esc_html_e( 'Sold alerts on your phone, show promo kit and more', 'lavacards-break-pages' ); ?></li>
					</ul>
					<p><?php esc_html_e( '14-day free trial, no card needed.', 'lavacards-break-pages' ); ?></p>
					<p><a class="button" href="<?php echo esc_url( 'https://lava.cards/whatnot-tools/?utm_source=break-pages&utm_medium=plugin' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'See the tools', 'lavacards-break-pages' ); ?></a></p>
				</div>
			</aside>
		</div>
	</div>
	<?php
}

/**
 * Whatnot connection box.
 */
function lavabp_connection_box( $back = '' ) {
	$state = lavabp_wn_state();
	$url   = admin_url( 'admin-post.php' );
	?>
	<div class="lavabp-connect">
		<h2><?php esc_html_e( 'Whatnot connection', 'lavacards-break-pages' ); ?></h2>
		<?php if ( lavabp_wn_connected() ) : ?>
			<p class="lavabp-connect__ok">
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Connected. Shows and sold spots update on their own.', 'lavacards-break-pages' ); ?>
			</p>
			<p class="description">
				<?php
				if ( $state['shows_at'] ) {
					/* translators: %s: time ago. */
					printf( esc_html__( 'Shows last checked %s ago.', 'lavacards-break-pages' ), esc_html( human_time_diff( $state['shows_at'] ) ) );
					echo ' ';
				}
				if ( $state['orders_at'] ) {
					/* translators: %s: time ago. */
					printf( esc_html__( 'Sales last checked %s ago.', 'lavacards-break-pages' ), esc_html( human_time_diff( $state['orders_at'] ) ) );
				}
				?>
			</p>
			<?php if ( $state['error'] ) : ?>
				<p class="lavabp-connect__err"><?php echo esc_html( $state['error'] ); ?></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( $url ); ?>" class="lavabp-inline">
				<?php wp_nonce_field( 'lavabp_wn' ); ?>
				<input type="hidden" name="action" value="lavabp_wn_sync">
				<?php submit_button( __( 'Check Whatnot now', 'lavacards-break-pages' ), 'secondary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( $url ); ?>" class="lavabp-inline">
				<?php wp_nonce_field( 'lavabp_wn' ); ?>
				<input type="hidden" name="action" value="lavabp_wn_disconnect">
				<?php submit_button( __( 'Disconnect', 'lavacards-break-pages' ), 'link-delete', 'submit', false ); ?>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'Connect your Whatnot shop and your shows appear here on their own, with spots marked sold as they sell. It uses your own Whatnot key and talks to Whatnot straight from this site.', 'lavacards-break-pages' ); ?></p>
			<ol>
				<li>
					<?php
					printf(
						/* translators: %s: link to the Whatnot developer dashboard. */
						esc_html__( 'On a computer, open %s and press Generate new token. Pick No expiration.', 'lavacards-break-pages' ),
						'<a href="' . esc_url( LAVABP_WN_TOKENS_URL ) . '" target="_blank" rel="noopener">whatnot.com/dashboard/developer</a>'
					);
					?>
				</li>
				<li><?php esc_html_e( 'Turn on Read for Shows and Orders (nothing else is needed), and create it.', 'lavacards-break-pages' ); ?></li>
				<li><?php esc_html_e( 'Copy the key and paste it here. Only the shop owner\'s account can make keys.', 'lavacards-break-pages' ); ?></li>
			</ol>
			<form method="post" action="<?php echo esc_url( $url ); ?>">
				<?php wp_nonce_field( 'lavabp_wn' ); ?>
				<input type="hidden" name="action" value="lavabp_wn_connect">
				<?php if ( $back ) : ?>
					<input type="hidden" name="lavabp_back" value="<?php echo esc_attr( $back ); ?>">
				<?php endif; ?>
				<label for="lavabp-key" class="screen-reader-text"><?php esc_html_e( 'Whatnot key', 'lavacards-break-pages' ); ?></label>
				<input type="password" id="lavabp-key" name="lavabp_key" class="regular-text" autocomplete="off" spellcheck="false" placeholder="<?php esc_attr_e( 'Paste your Whatnot key', 'lavacards-break-pages' ); ?>">
				<?php submit_button( __( 'Connect', 'lavacards-break-pages' ), 'primary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Messages after connect, sync or disconnect.
 */
function lavabp_settings_notices() {
	$msg = isset( $_GET['lavabp_msg'] ) ? sanitize_key( wp_unslash( $_GET['lavabp_msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $msg ) {
		return;
	}
	$err  = get_transient( 'lavabp_notice_' . get_current_user_id() );
	$list = array(
		'connected'    => array( 'success', __( 'Connected to Whatnot. Your shows have been brought in.', 'lavacards-break-pages' ) ),
		'synced'       => array( 'success', __( 'Checked Whatnot for new shows and sales.', 'lavacards-break-pages' ) ),
		'disconnected' => array( 'success', __( 'Disconnected from Whatnot. Your shows stay on the site.', 'lavacards-break-pages' ) ),
		'error'        => array( 'error', $err ? $err : __( 'Something went wrong talking to Whatnot.', 'lavacards-break-pages' ) ),
	);
	if ( isset( $list[ $msg ] ) ) {
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $list[ $msg ][0] ), esc_html( $list[ $msg ][1] ) );
	}
}

add_action( 'admin_post_lavabp_wn_connect', 'lavabp_handle_connect' );
add_action( 'admin_post_lavabp_wn_sync', 'lavabp_handle_sync' );
add_action( 'admin_post_lavabp_wn_disconnect', 'lavabp_handle_disconnect' );

/**
 * Back to the settings page with a message.
 *
 * @param string $msg   Message key.
 * @param string $error Error text.
 */
function lavabp_settings_redirect( $msg, $error = '' ) {
	if ( $error ) {
		set_transient( 'lavabp_notice_' . get_current_user_id(), $error, 60 );
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the handlers check the nonce first.
	$page = isset( $_POST['lavabp_back'] ) && 'setup' === $_POST['lavabp_back'] ? 'lavabp-setup' : 'lavabp-settings';
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=' . $page . '&lavabp_msg=' . $msg ) );
	exit;
}

/**
 * Save a Whatnot key after checking it works.
 */
function lavabp_handle_connect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you can\'t do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_wn' );
	$key = isset( $_POST['lavabp_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['lavabp_key'] ) ) ) : '';
	if ( '' === $key ) {
		lavabp_settings_redirect( 'error', __( 'Paste your Whatnot key first.', 'lavacards-break-pages' ) );
	}
	$ok = lavabp_wn_test_key( $key );
	if ( is_wp_error( $ok ) ) {
		lavabp_settings_redirect( 'error', $ok->get_error_message() );
	}
	update_option( 'lavabp_whatnot_key', $key, false );
	lavabp_schedule_sync();
	$res = lavabp_wn_sync( true );
	if ( is_wp_error( $res ) ) {
		lavabp_settings_redirect( 'error', $res->get_error_message() );
	}
	lavabp_settings_redirect( 'connected' );
}

/**
 * Check Whatnot now.
 */
function lavabp_handle_sync() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you can\'t do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_wn' );
	delete_transient( 'lavabp_wn_lock' );
	$res = lavabp_wn_sync( true, 20 );
	if ( is_wp_error( $res ) ) {
		lavabp_settings_redirect( 'error', $res->get_error_message() );
	}
	lavabp_settings_redirect( 'synced' );
}

/**
 * Forget the Whatnot key.
 */
function lavabp_handle_disconnect() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you can\'t do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_wn' );
	delete_option( 'lavabp_whatnot_key' );
	wp_clear_scheduled_hook( 'lavabp_wn_cron' );
	lavabp_settings_redirect( 'disconnected' );
}
