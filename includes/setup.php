<?php
/**
 * First-run setup: connect Whatnot, pick a look, make a sample show.
 * Shows → Get started (first in the menu, and a notice until it's done).
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'LAVABP_FEEDBACK_URL', 'mailto:hello@lava.cards?subject=Lava%20Break%20Pages%20feedback' );

add_action( 'admin_menu', 'lavabp_setup_menu', 9 );

/**
 * Shows → Get started.
 */
function lavabp_setup_menu() {
	add_submenu_page(
		'edit.php?post_type=' . LAVABP_POST_TYPE,
		__( 'Get started with Break Pages', 'lavacards-break-pages' ),
		__( 'Get started', 'lavacards-break-pages' ),
		'manage_options',
		'lavabp-setup',
		'lavabp_setup_page',
		0
	);
}

/**
 * The setup steps and whether each is done.
 *
 * @return array
 */
function lavabp_setup_steps() {
	$sample = lavabp_sample_show_id();
	$shows  = (int) wp_count_posts( LAVABP_POST_TYPE )->publish;
	return array(
		'whatnot' => lavabp_wn_connected(),
		'look'    => (bool) get_option( 'lavabp_setup_look' ),
		'show'    => $shows > 0,
		'sample'  => (bool) $sample,
	);
}

/**
 * The sample show, if there is one.
 *
 * @return int
 */
function lavabp_sample_show_id() {
	$ids = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_lavabp_sample', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'     => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
		)
	);
	return $ids ? (int) $ids[0] : 0;
}

/**
 * Render the Get started page.
 */
function lavabp_setup_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$steps  = lavabp_setup_steps();
	$sample = lavabp_sample_show_id();
	$look   = lavabp_get_setting( 'theme' );
	$list   = (int) get_option( 'lavabp_page_id' );
	$post   = admin_url( 'admin-post.php' );
	?>
	<div class="wrap lavabp-setup">
		<h1><?php esc_html_e( 'Get started with Break Pages', 'lavacards-break-pages' ); ?></h1>
		<p class="lavabp-setup__lead"><?php esc_html_e( 'Three steps and your shows are on your site, with spots crossing off as they sell on Whatnot.', 'lavacards-break-pages' ); ?></p>
		<?php lavabp_settings_notices(); ?>

		<section class="lavabp-step<?php echo $steps['whatnot'] ? ' is-done' : ''; ?>">
			<h2><span class="lavabp-step__n">1</span> <?php esc_html_e( 'Connect Whatnot', 'lavacards-break-pages' ); ?></h2>
			<?php lavabp_connection_box( 'setup' ); ?>
			<p class="description"><?php esc_html_e( 'Not on Whatnot, or want to try it first? Skip this: you can add shows by hand, and the sample show in step 3 works without it.', 'lavacards-break-pages' ); ?></p>
		</section>

		<section class="lavabp-step<?php echo $steps['look'] ? ' is-done' : ''; ?>">
			<h2><span class="lavabp-step__n">2</span> <?php esc_html_e( 'Pick a look', 'lavacards-break-pages' ); ?></h2>
			<p><?php esc_html_e( 'Use your theme\'s own style, or one of the lava.cards stream board designs. Each show can still pick its own later.', 'lavacards-break-pages' ); ?></p>
			<form method="post" action="<?php echo esc_url( $post ); ?>">
				<?php wp_nonce_field( 'lavabp_setup' ); ?>
				<input type="hidden" name="action" value="lavabp_setup_look">
				<div class="lavabp-looks">
					<?php foreach ( lavabp_looks() as $key => $label ) : ?>
						<?php
						$parts = explode( ':', $label, 2 );
						$name  = lavabp_look_names()[ $key ];
						?>
						<label class="lavabp-look lavabp-look--<?php echo esc_attr( $key ); ?>">
							<input type="radio" name="lavabp_look" value="<?php echo esc_attr( $key ); ?>" <?php checked( $look, $key ); ?>>
							<span class="lavabp-look__swatch" aria-hidden="true"></span>
							<strong><?php echo esc_html( $name ); ?></strong>
							<span><?php echo esc_html( isset( $parts[1] ) ? trim( $parts[1] ) : __( 'Matches the rest of your site', 'lavacards-break-pages' ) ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<?php submit_button( __( 'Use this look', 'lavacards-break-pages' ), 'primary', 'submit', false ); ?>
			</form>
		</section>

		<section class="lavabp-step<?php echo $steps['show'] ? ' is-done' : ''; ?>">
			<h2><span class="lavabp-step__n">3</span> <?php esc_html_e( 'See it with a show', 'lavacards-break-pages' ); ?></h2>
			<?php if ( $sample ) : ?>
				<p>
					<?php esc_html_e( 'Your sample show is ready.', 'lavacards-break-pages' ); ?>
					<a class="button button-primary" href="<?php echo esc_url( get_permalink( $sample ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View the sample show', 'lavacards-break-pages' ); ?></a>
					<a class="button" href="<?php echo esc_url( get_edit_post_link( $sample ) ); ?>"><?php esc_html_e( 'Edit it', 'lavacards-break-pages' ); ?></a>
				</p>
				<form method="post" action="<?php echo esc_url( $post ); ?>">
					<?php wp_nonce_field( 'lavabp_setup' ); ?>
					<input type="hidden" name="action" value="lavabp_setup_sample_delete">
					<?php submit_button( __( 'Delete the sample show', 'lavacards-break-pages' ), 'link-delete', 'submit', false ); ?>
				</form>
			<?php else : ?>
				<p><?php esc_html_e( 'Make a sample break with 30 NBA team spots (a few already sold) starting in two days, to see the countdown, the spot grid and your look. Delete it whenever you like.', 'lavacards-break-pages' ); ?></p>
				<form method="post" action="<?php echo esc_url( $post ); ?>">
					<?php wp_nonce_field( 'lavabp_setup' ); ?>
					<input type="hidden" name="action" value="lavabp_setup_sample">
					<?php submit_button( __( 'Make a sample show', 'lavacards-break-pages' ), $steps['show'] ? 'secondary' : 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
			<?php if ( $list && get_post( $list ) ) : ?>
				<p><?php esc_html_e( 'All your shows are listed on your Shows page:', 'lavacards-break-pages' ); ?> <a href="<?php echo esc_url( get_permalink( $list ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_permalink( $list ) ); ?></a></p>
			<?php endif; ?>
		</section>

		<section class="lavabp-step lavabp-step--next">
			<h2><?php esc_html_e( 'Next', 'lavacards-break-pages' ); ?></h2>
			<ul>
				<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . LAVABP_LIST_TYPE ) ); ?>"><?php esc_html_e( 'Make a spot list', 'lavacards-break-pages' ); ?></a> — <?php esc_html_e( 'typed, a ready-made team list, or a Google Sheet, so buyers see which spots are open.', 'lavacards-break-pages' ); ?></li>
				<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-customise' ) ); ?>"><?php esc_html_e( 'Customise', 'lavacards-break-pages' ); ?></a> — <?php esc_html_e( 'colours, wording, tile size and what shows.', 'lavacards-break-pages' ); ?></li>
				<li><a href="<?php echo esc_url( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-settings#lavabp-announce' ) ); ?>"><?php esc_html_e( 'Post to Discord or Telegram', 'lavacards-break-pages' ); ?></a> — <?php esc_html_e( 'when a show is booked, goes live or is nearly sold out.', 'lavacards-break-pages' ); ?></li>
				<li><?php esc_html_e( 'Add a "Find your spot" search to any page with the Find a Spot block or [lava_find_spot].', 'lavacards-break-pages' ); ?></li>
			</ul>
			<p class="lavabp-feedback"><?php esc_html_e( 'Break Pages is new. Something not working, or an idea?', 'lavacards-break-pages' ); ?> <a href="<?php echo esc_url( LAVABP_FEEDBACK_URL ); ?>"><?php esc_html_e( 'Send feedback', 'lavacards-break-pages' ); ?></a></p>
		</section>
	</div>
	<?php
}

add_action( 'admin_post_lavabp_setup_look', 'lavabp_setup_save_look' );

/**
 * Save the look picked in step 2.
 */
function lavabp_setup_save_look() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_setup' );
	$look = isset( $_POST['lavabp_look'] ) ? sanitize_key( wp_unslash( $_POST['lavabp_look'] ) ) : '';
	if ( isset( lavabp_looks()[ $look ] ) ) {
		$s          = get_option( 'lavabp_settings', array() );
		$s          = is_array( $s ) ? $s : array();
		$s['theme'] = $look;
		update_option( 'lavabp_settings', array_merge( lavabp_get_setting(), $s ) );
		update_option( 'lavabp_setup_look', 1, false );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-setup' ) );
	exit;
}

add_action( 'admin_post_lavabp_setup_sample', 'lavabp_setup_make_sample' );

/**
 * Make the sample show.
 */
function lavabp_setup_make_sample() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_setup' );
	if ( ! lavabp_sample_show_id() ) {
		$presets = lavabp_spot_presets();
		$names   = isset( $presets['nba'] ) ? $presets['nba']['spots'] : array();
		$spots   = array();
		foreach ( array_values( $names ) as $i => $name ) {
			$spots[] = array(
				'name'   => $name,
				'price'  => in_array( $name, array( 'Los Angeles Lakers', 'Golden State Warriors', 'San Antonio Spurs', 'Boston Celtics' ), true ) ? 95 : ( 0 === $i % 3 ? 45 : 30 ),
				'status' => in_array( $i, array( 1, 4, 9, 13, 22, 27 ), true ) ? 'sold' : 'available',
			);
		}
		$id = wp_insert_post(
			array(
				'post_type'    => LAVABP_POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => __( 'Sample break: NBA Hobby Box, Random Teams', 'lavacards-break-pages' ),
				'post_content' => __( 'This is a sample show made by Break Pages so you can see how show pages look. Delete it from Shows → Get started when you\'re ready.', 'lavacards-break-pages' ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			update_post_meta( $id, '_lavabp_start', ( new DateTimeImmutable( 'now', wp_timezone() ) )->modify( '+2 days' )->setTime( 19, 30 )->getTimestamp() );
			update_post_meta( $id, '_lavabp_spots', $spots );
			update_post_meta( $id, '_lavabp_list_id', 0 );
			update_post_meta( $id, '_lavabp_list_auto_off', 1 );
			update_post_meta( $id, '_lavabp_sample', '1' );
			update_post_meta( $id, '_lavabp_notified', array( 'booked' => time() ) ); // Never announced.
		}
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-setup' ) );
	exit;
}

add_action( 'admin_post_lavabp_setup_sample_delete', 'lavabp_setup_delete_sample' );

/**
 * Delete the sample show (and its shop product).
 */
function lavabp_setup_delete_sample() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_setup' );
	$id = lavabp_sample_show_id();
	if ( $id ) {
		$product = (int) get_post_meta( $id, '_lavabp_product_id', true );
		if ( $product && get_post_meta( $product, '_lavabp_show_id', true ) ) {
			wp_delete_post( $product, true );
		}
		wp_delete_post( $id, true );
	}
	wp_safe_redirect( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-setup' ) );
	exit;
}

add_action( 'admin_notices', 'lavabp_setup_notice' );

/**
 * Reminder to finish setting up (Plugins screen and the plugin's own screens only, dismissible).
 */
function lavabp_setup_notice() {
	if ( ! current_user_can( 'manage_options' ) || get_option( 'lavabp_setup_dismissed' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || ( 'plugins' !== $screen->id && LAVABP_POST_TYPE !== $screen->post_type ) || false !== strpos( $screen->id, 'lavabp-setup' ) ) {
		return;
	}
	$steps = lavabp_setup_steps();
	if ( $steps['show'] && ( $steps['whatnot'] || $steps['look'] ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>' . esc_html__( 'Break Pages: connect Whatnot and pick a look to get your shows on your site.', 'lavacards-break-pages' )
		. ' <a class="button button-primary" href="' . esc_url( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-setup' ) ) . '">' . esc_html__( 'Get started', 'lavacards-break-pages' ) . '</a>'
		. ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lavabp_setup_dismiss' ), 'lavabp_setup_dismiss' ) ) . '">' . esc_html__( 'Hide this', 'lavacards-break-pages' ) . '</a></p></div>';
}

add_action( 'admin_post_lavabp_setup_dismiss', 'lavabp_setup_dismiss' );

/**
 * Hide the setup reminder.
 */
function lavabp_setup_dismiss() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'lavacards-break-pages' ) );
	}
	check_admin_referer( 'lavabp_setup_dismiss' );
	update_option( 'lavabp_setup_dismissed', 1, false );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}

add_action( 'edit_form_top', 'lavabp_sample_editor_note' );

/**
 * Note on the sample show's edit screen.
 *
 * @param WP_Post $post Post.
 */
function lavabp_sample_editor_note( $post ) {
	if ( LAVABP_POST_TYPE === $post->post_type && get_post_meta( $post->ID, '_lavabp_sample', true ) ) {
		echo '<div class="notice notice-info inline"><p>' . esc_html__( 'This is the sample show. Change anything to see how it looks, and delete it when you\'re ready.', 'lavacards-break-pages' ) . '</p></div>';
	}
}

add_filter( 'plugin_action_links_' . plugin_basename( LAVABP_FILE ), 'lavabp_setup_action_link', 20 );

/**
 * "Get started" next to Deactivate on the Plugins screen.
 *
 * @param array $links Links.
 * @return array
 */
function lavabp_setup_action_link( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . LAVABP_POST_TYPE . '&page=lavabp-setup' ) ) . '">' . esc_html__( 'Get started', 'lavacards-break-pages' ) . '</a>' );
	return $links;
}

add_filter( 'plugin_row_meta', 'lavabp_plugin_row_meta', 10, 2 );

/**
 * "Get started" and "Send feedback" under the plugin on the Plugins screen.
 *
 * @param array  $links Links.
 * @param string $file  Plugin file.
 * @return array
 */
function lavabp_plugin_row_meta( $links, $file ) {
	if ( plugin_basename( LAVABP_FILE ) === $file ) {
		$links[] = '<a href="' . esc_url( LAVABP_FEEDBACK_URL ) . '">' . esc_html__( 'Send feedback', 'lavacards-break-pages' ) . '</a>';
	}
	return $links;
}
