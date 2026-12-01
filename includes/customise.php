<?php
/**
 * Customise: colours, what shows, spot grid style and wording.
 * Shows → Customise. Saved in the same option as the other settings.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Customise defaults ('' = keep what the look does).
 *
 * @return array
 */
function lavabp_custom_defaults() {
	return array(
		'c_btn_bg'   => '',
		'c_btn_fg'   => '',
		'c_accent'   => '',
		'hide'       => array(),
		'tiles'      => 'm',
		'sold_style' => 'cross',
		'labels'     => array(),
		'layout'     => 'side',
		'c_header'   => '',
		'low_left'   => 5,
		'progress'   => 1,
	);
}

/**
 * Parts of a show that can be hidden.
 *
 * @return array Key => label.
 */
function lavabp_hideable_parts() {
	return array(
		'time'       => __( 'Start date and time', 'lavacards-break-pages' ),
		'left'       => __( 'Spots left (or spots sold)', 'lavacards-break-pages' ),
		'price'      => __( 'Price range under the title', 'lavacards-break-pages' ),
		'tile_price' => __( 'Prices on the spot tiles', 'lavacards-break-pages' ),
		'cal'        => __( 'Add to calendar', 'lavacards-break-pages' ),
		'share'      => __( 'Share button', 'lavacards-break-pages' ),
		'extra'      => __( '"Also sold" list (sales that didn\'t match a spot)', 'lavacards-break-pages' ),
		'spots'      => __( 'The whole spot grid', 'lavacards-break-pages' ),
	);
}

/**
 * Whether a part is hidden.
 *
 * @param string $part Part key.
 * @return bool
 */
function lavabp_hidden( $part ) {
	$hide = lavabp_get_setting( 'hide' );
	return is_array( $hide ) && in_array( $part, $hide, true );
}

/**
 * Wording that can be changed, with the plugin's own text.
 *
 * @return array Key => array( default text, where it shows ).
 */
function lavabp_label_defaults() {
	return array(
		'join'      => array( __( 'Join on Whatnot', 'lavacards-break-pages' ), __( 'Button before the show', 'lavacards-break-pages' ) ),
		'watch'     => array( __( 'Watch live on Whatnot', 'lavacards-break-pages' ), __( 'Button while live', 'lavacards-break-pages' ) ),
		'live'      => array( __( 'Live now', 'lavacards-break-pages' ), __( 'Live badge', 'lavacards-break-pages' ) ),
		'upcoming'  => array( __( 'Upcoming', 'lavacards-break-pages' ), __( 'Badge before the show', 'lavacards-break-pages' ) ),
		'starts'    => array( __( 'Starts in', 'lavacards-break-pages' ), __( 'Before the countdown', 'lavacards-break-pages' ) ),
		'spots'     => array( __( 'Spots', 'lavacards-break-pages' ), __( 'Spot grid heading', 'lavacards-break-pages' ) ),
		'available' => array( __( 'Available', 'lavacards-break-pages' ), __( 'Open spot with no price', 'lavacards-break-pages' ) ),
		'sold'      => array( __( 'Sold', 'lavacards-break-pages' ), __( 'Sold spot', 'lavacards-break-pages' ) ),
		'see_spots' => array( __( 'See spots', 'lavacards-break-pages' ), __( 'Link on the shows list', 'lavacards-break-pages' ) ),
		'next_show' => array( __( 'Next show', 'lavacards-break-pages' ), __( 'Next show bar', 'lavacards-break-pages' ) ),
		'bar_join'  => array( __( 'Join on Whatnot', 'lavacards-break-pages' ), __( 'Next show bar button', 'lavacards-break-pages' ) ),
		'bar_watch' => array( __( 'Watch live', 'lavacards-break-pages' ), __( 'Next show bar button while live', 'lavacards-break-pages' ) ),
	);
}

/**
 * The wording for a label: the site's own, else the plugin's.
 *
 * @param string $key Label key.
 * @return string
 */
function lavabp_label( $key ) {
	$view = lavabp_view_get( 'labels' );
	if ( is_array( $view ) && isset( $view[ $key ] ) && '' !== trim( (string) $view[ $key ] ) ) {
		return (string) $view[ $key ];
	}
	$labels = lavabp_get_setting( 'labels' );
	if ( is_array( $labels ) && isset( $labels[ $key ] ) && '' !== trim( (string) $labels[ $key ] ) ) {
		return (string) $labels[ $key ];
	}
	$defaults = lavabp_label_defaults();
	return isset( $defaults[ $key ] ) ? $defaults[ $key ][0] : '';
}

/**
 * Wrapper classes and inline style from Customise.
 *
 * @return array { class: string, style: string }
 */
function lavabp_custom_wrapper() {
	$class = array( 'lavabp--tiles-' . lavabp_get_setting( 'tiles' ), 'lavabp--sold-' . lavabp_get_setting( 'sold_style' ) );
	$style = array();
	if ( lavabp_view_get( 'no_custom' ) ) {
		return array(
			'class' => implode( ' ', $class ),
			'style' => '',
		);
	}
	$bg = (string) lavabp_get_setting( 'c_btn_bg' );
	if ( $bg ) {
		$fg      = (string) lavabp_get_setting( 'c_btn_fg' );
		$class[] = 'lavabp--cx-btn';
		$style[] = '--lavabp-btn-bg:' . $bg;
		$style[] = '--lavabp-btn-fg:' . ( $fg ? $fg : lavabp_text_on( $bg ) );
	}
	$header = (string) lavabp_get_setting( 'c_header' );
	if ( $header ) {
		$class[] = 'lavabp--cx-header';
		$style[] = '--lavabp-header-bg:' . $header;
	}
	$accent = (string) lavabp_get_setting( 'c_accent' );
	if ( $accent ) {
		$class[] = 'lavabp--cx-accent';
		$style[] = '--lavabp-hi:' . $accent;
	}
	return array(
		'class' => implode( ' ', $class ),
		'style' => implode( ';', $style ),
	);
}

/**
 * Sanitize the Customise page's fields.
 *
 * @param array $input Raw input.
 * @return array
 */
function lavabp_sanitize_custom( $input ) {
	$out           = array();
	$out['layout'] = isset( $input['layout'] ) && array_key_exists( $input['layout'], lavabp_layouts() ) ? $input['layout'] : 'side';
	foreach ( array( 'c_btn_bg', 'c_btn_fg', 'c_accent', 'c_header' ) as $key ) {
		$out[ $key ] = isset( $input[ $key ] ) ? (string) sanitize_hex_color( $input[ $key ] ) : '';
	}
	$out['hide'] = array();
	if ( isset( $input['hide'] ) && is_array( $input['hide'] ) ) {
		$out['hide'] = array_values( array_intersect( array_keys( lavabp_hideable_parts() ), array_map( 'sanitize_key', $input['hide'] ) ) );
	}
	$out['tiles']      = isset( $input['tiles'] ) && in_array( $input['tiles'], array( 's', 'm', 'l' ), true ) ? $input['tiles'] : 'm';
	$out['sold_style'] = isset( $input['sold_style'] ) && in_array( $input['sold_style'], array( 'cross', 'fade', 'stamp', 'hide' ), true ) ? $input['sold_style'] : 'cross';
	$out['low_left']   = isset( $input['low_left'] ) ? max( 0, min( 99, (int) $input['low_left'] ) ) : 0;
	$out['progress']   = empty( $input['progress'] ) ? 0 : 1;
	$out['labels']     = array();
	foreach ( array_keys( lavabp_label_defaults() ) as $key ) {
		$val = isset( $input['labels'][ $key ] ) ? sanitize_text_field( wp_unslash( $input['labels'][ $key ] ) ) : '';
		if ( '' !== $val ) {
			$out['labels'][ $key ] = mb_substr( $val, 0, 60 );
		}
	}
	return $out;
}

add_action( 'admin_menu', 'lavabp_customise_menu', 11 );

/**
 * Shows → Customise.
 */
function lavabp_customise_menu() {
	add_submenu_page(
		'edit.php?post_type=' . LAVABP_POST_TYPE,
		__( 'Customise your show pages', 'lavacards-break-pages' ),
		__( 'Customise', 'lavacards-break-pages' ),
		'manage_options',
		'lavabp-customise',
		'lavabp_customise_page'
	);
}

/**
 * A link to a show to check the changes on.
 *
 * @return string URL or ''.
 */
function lavabp_preview_url() {
	$id = function_exists( 'lavabp_next_show_id' ) ? lavabp_next_show_id() : 0;
	if ( ! $id ) {
		$ids = get_posts(
			array(
				'post_type'      => LAVABP_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		$id  = $ids ? (int) $ids[0] : 0;
	}
	return $id ? (string) get_permalink( $id ) : '';
}

/**
 * Render the Customise page.
 */
function lavabp_customise_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s       = lavabp_get_setting();
	$name    = 'lavabp_settings';
	$preview = lavabp_preview_url();
	$colours = array(
		'c_btn_bg' => array( __( 'Button colour', 'lavacards-break-pages' ), __( 'The Join on Whatnot button, on show pages, the shows list and the next show bar.', 'lavacards-break-pages' ) ),
		'c_btn_fg' => array( __( 'Button text colour', 'lavacards-break-pages' ), __( 'Leave empty to pick black or white automatically.', 'lavacards-break-pages' ) ),
		'c_accent' => array( __( 'Highlight colour', 'lavacards-break-pages' ), __( 'The countdown, spots left and spot prices.', 'lavacards-break-pages' ) ),
		'c_header' => array( __( 'Header background', 'lavacards-break-pages' ), __( 'Behind the image and details at the top of a show.', 'lavacards-break-pages' ) ),
	);
	?>
	<div class="wrap lavabp-settings">
		<h1><?php esc_html_e( 'Customise your show pages', 'lavacards-break-pages' ); ?></h1>
		<p>
			<?php esc_html_e( 'These changes apply to every show, on top of the look each show uses. Leave anything empty to keep what the look does.', 'lavacards-break-pages' ); ?>
			<?php if ( $preview ) : ?>
				<a href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open a show to check', 'lavacards-break-pages' ); ?></a>
			<?php endif; ?>
		</p>
		<?php settings_errors( 'lavabp_settings' ); ?>
		<form method="post" action="options.php">
			<?php settings_fields( 'lavabp_settings_group' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[_page]" value="customise">

			<h2><?php esc_html_e( 'Header layout', 'lavacards-break-pages' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Show pages', 'lavacards-break-pages' ); ?></th>
					<td>
						<?php foreach ( lavabp_layouts() as $key => $label ) : ?>
							<label class="lavabp-layout-pick"><input type="radio" name="<?php echo esc_attr( $name ); ?>[layout]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['layout'], $key ); ?>> <span class="lavabp-layout-pick__img lavabp-layout-pick__img--<?php echo esc_attr( $key ); ?>" aria-hidden="true"><i></i><b></b></span> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
						<p class="description"><?php esc_html_e( 'Elementor widgets and [lava_show layout="…"] can each pick their own.', 'lavacards-break-pages' ); ?></p>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Colours', 'lavacards-break-pages' ); ?></h2>
			<table class="form-table" role="presentation">
				<?php foreach ( $colours as $key => $info ) : ?>
					<tr>
						<th scope="row"><label for="lavabp-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $info[0] ); ?></label></th>
						<td>
							<input type="text" class="lavabp-colour" id="lavabp-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $s[ $key ] ); ?>" data-default-color="">
							<p class="description"><?php echo esc_html( $info[1] ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>

			<h2><?php esc_html_e( 'What shows', 'lavacards-break-pages' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Hide', 'lavacards-break-pages' ); ?></th>
					<td>
						<fieldset>
							<?php foreach ( lavabp_hideable_parts() as $key => $label ) : ?>
								<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[hide][]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, (array) $s['hide'], true ) ); ?>> <?php echo esc_html( $label ); ?></label><br>
							<?php endforeach; ?>
						</fieldset>
						<p class="description"><?php esc_html_e( 'The countdown, images and the next show bar are on the Settings page.', 'lavacards-break-pages' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="lavabp-low-left"><?php esc_html_e( 'Hurry badge', 'lavacards-break-pages' ); ?></label></th>
					<td>
						<?php
						printf(
							/* translators: %s: number box. */
							esc_html__( 'Show "Only 3 spots left!" when %s or fewer spots are left (0 = never).', 'lavacards-break-pages' ),
							'<input type="number" id="lavabp-low-left" class="small-text" min="0" max="99" name="' . esc_attr( $name ) . '[low_left]" value="' . esc_attr( $s['low_left'] ) . '">'
						);
						?>
						<br><label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[progress]" value="1" <?php checked( $s['progress'], 1 ); ?>> <?php esc_html_e( 'Show a bar of how many spots have sold', 'lavacards-break-pages' ); ?></label>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Spot grid', 'lavacards-break-pages' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Tile size', 'lavacards-break-pages' ); ?></th>
					<td>
						<?php
						foreach ( array(
							's' => __( 'Small (more per row)', 'lavacards-break-pages' ),
							'm' => __( 'Medium', 'lavacards-break-pages' ),
							'l' => __( 'Large (long spot names)', 'lavacards-break-pages' ),
						) as $key => $label ) :
							?>
							<label style="margin-right:1.2em"><input type="radio" name="<?php echo esc_attr( $name ); ?>[tiles]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['tiles'], $key ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Sold spots', 'lavacards-break-pages' ); ?></th>
					<td>
						<?php
						foreach ( array(
							'cross' => __( 'Crossed off (the look\'s own style)', 'lavacards-break-pages' ),
							'stamp' => __( 'SOLD stamp', 'lavacards-break-pages' ),
							'fade'  => __( 'Faded', 'lavacards-break-pages' ),
							'hide'  => __( 'Hidden (only open spots show)', 'lavacards-break-pages' ),
						) as $key => $label ) :
							?>
							<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[sold_style]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['sold_style'], $key ); ?>> <?php echo esc_html( $label ); ?></label><br>
						<?php endforeach; ?>
					</td>
				</tr>
			</table>

			<h2><?php esc_html_e( 'Wording', 'lavacards-break-pages' ); ?></h2>
			<p><?php esc_html_e( 'Change any text visitors see, for example "Grab a spot" instead of "Join on Whatnot". Empty boxes keep the text shown in grey.', 'lavacards-break-pages' ); ?></p>
			<table class="form-table" role="presentation">
				<?php foreach ( lavabp_label_defaults() as $key => $info ) : ?>
					<tr>
						<th scope="row"><label for="lavabp-label-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $info[1] ); ?></label></th>
						<td><input type="text" class="regular-text" maxlength="60" id="lavabp-label-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( $name ); ?>[labels][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( isset( $s['labels'][ $key ] ) ? $s['labels'][ $key ] : '' ); ?>" placeholder="<?php echo esc_attr( $info[0] ); ?>"></td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
