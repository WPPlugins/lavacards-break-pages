<?php
/**
 * WooCommerce: each show listed as an External/Affiliate product, so shows sit
 * in the shop and its categories. The product button goes to Whatnot (or the
 * show's page) with your own wording. Kept up to date as the show changes.
 *
 * @package LavaBreakPages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether WooCommerce is running.
 *
 * @return bool
 */
function lavabp_woo_active() {
	return class_exists( 'WooCommerce' ) && class_exists( 'WC_Product_External' );
}

/**
 * Whether shows should be listed as products.
 *
 * @return bool
 */
function lavabp_woo_on() {
	return lavabp_woo_active() && lavabp_get_setting( 'woo_on' );
}

/**
 * WooCommerce settings defaults.
 *
 * @return array
 */
function lavabp_woo_defaults() {
	return array(
		'woo_on'     => 0,
		'woo_cat'    => 0,
		'woo_target' => 'whatnot', // whatnot | page.
		'woo_button' => '',
		'woo_ended'  => 'hide',    // hide | draft | keep.
		'woo_spots'  => 1,
	);
}

/**
 * Sanitize the WooCommerce fields from the Settings page.
 *
 * @param array $input Raw input.
 * @return array
 */
function lavabp_sanitize_woo( $input ) {
	return array(
		'woo_on'     => empty( $input['woo_on'] ) ? 0 : 1,
		'woo_cat'    => isset( $input['woo_cat'] ) ? absint( $input['woo_cat'] ) : 0,
		'woo_target' => isset( $input['woo_target'] ) && 'page' === $input['woo_target'] ? 'page' : 'whatnot',
		'woo_button' => isset( $input['woo_button'] ) ? mb_substr( sanitize_text_field( wp_unslash( $input['woo_button'] ) ), 0, 60 ) : '',
		'woo_spots'  => empty( $input['woo_spots'] ) ? 0 : 1,
		'woo_ended'  => isset( $input['woo_ended'] ) && in_array( $input['woo_ended'], array( 'hide', 'draft', 'keep' ), true ) ? $input['woo_ended'] : 'hide',
	);
}

/**
 * Settings rows (inside the Settings form), only when WooCommerce is active.
 *
 * @param array  $s    Settings.
 * @param string $name Option name.
 */
function lavabp_woo_settings_rows( $s, $name ) {
	if ( ! lavabp_woo_active() ) {
		return;
	}
	$cats = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	?>
	<h2><?php esc_html_e( 'WooCommerce shop', 'lavacards-break-pages' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Shows as products', 'lavacards-break-pages' ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[woo_on]" value="1" <?php checked( $s['woo_on'], 1 ); ?>> <?php esc_html_e( 'List each show in your shop as a product', 'lavacards-break-pages' ); ?></label>
				<p class="description"><?php esc_html_e( 'Each show becomes an External/Affiliate product with its image, lowest spot price and description. It stays up to date as the show changes, and you can add it to more categories or edit its description in WooCommerce. Nothing is sold through your shop: the button sends buyers to Whatnot.', 'lavacards-break-pages' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><label for="lavabp-woo-cat"><?php esc_html_e( 'Category', 'lavacards-break-pages' ); ?></label></th>
			<td>
				<select id="lavabp-woo-cat" name="<?php echo esc_attr( $name ); ?>[woo_cat]">
					<option value="0"><?php esc_html_e( '— None —', 'lavacards-break-pages' ); ?></option>
					<?php if ( is_array( $cats ) ) : ?>
						<?php foreach ( $cats as $cat ) : ?>
							<option value="<?php echo esc_attr( $cat->term_id ); ?>" <?php selected( (int) $s['woo_cat'], (int) $cat->term_id ); ?>><?php echo esc_html( $cat->name ); ?></option>
						<?php endforeach; ?>
					<?php endif; ?>
				</select>
				<p class="description"><?php esc_html_e( 'New show products go in this category, for example "Live breaks".', 'lavacards-break-pages' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Product button', 'lavacards-break-pages' ); ?></th>
			<td>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[woo_target]" value="whatnot" <?php checked( $s['woo_target'], 'whatnot' ); ?>> <?php esc_html_e( 'Goes to the show on Whatnot', 'lavacards-break-pages' ); ?></label><br>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[woo_target]" value="page" <?php checked( $s['woo_target'], 'page' ); ?>> <?php esc_html_e( 'Goes to the show\'s page on this site (with the spot list)', 'lavacards-break-pages' ); ?></label>
				<p><label for="lavabp-woo-button"><?php esc_html_e( 'Button text', 'lavacards-break-pages' ); ?></label>
				<input type="text" id="lavabp-woo-button" class="regular-text" maxlength="60" name="<?php echo esc_attr( $name ); ?>[woo_button]" value="<?php echo esc_attr( $s['woo_button'] ); ?>" placeholder="<?php echo esc_attr( lavabp_label( 'join' ) ); ?>"></p>
				<p class="description"><?php esc_html_e( 'For example "Buy a spot on Whatnot". Empty uses your Join button wording (and the live wording while the show is live).', 'lavacards-break-pages' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'Spots on the product', 'lavacards-break-pages' ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[woo_spots]" value="1" <?php checked( $s['woo_spots'], 1 ); ?>> <?php esc_html_e( 'Show the spot grid on the product page (crossed off live as spots sell)', 'lavacards-break-pages' ); ?></label>
				<p class="description"><?php esc_html_e( 'It goes under the button. Off: a "See spots" link to the show page instead. With a page builder, you can also place [lava_spots] (or the Break Spots widget) anywhere on a product template.', 'lavacards-break-pages' ); ?></p>
			</td>
		</tr>
		<tr>
			<th scope="row"><?php esc_html_e( 'After the show', 'lavacards-break-pages' ); ?></th>
			<td>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[woo_ended]" value="hide" <?php checked( $s['woo_ended'], 'hide' ); ?>> <?php esc_html_e( 'Hide the product from the shop (its page still works)', 'lavacards-break-pages' ); ?></label><br>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[woo_ended]" value="draft" <?php checked( $s['woo_ended'], 'draft' ); ?>> <?php esc_html_e( 'Unpublish the product', 'lavacards-break-pages' ); ?></label><br>
				<label><input type="radio" name="<?php echo esc_attr( $name ); ?>[woo_ended]" value="keep" <?php checked( $s['woo_ended'], 'keep' ); ?>> <?php esc_html_e( 'Keep it in the shop', 'lavacards-break-pages' ); ?></label>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Create or update the product for a show.
 *
 * @param int  $show_id Show.
 * @param bool $force   Write even if nothing changed.
 * @return int Product ID (0 if none).
 */
function lavabp_woo_sync_show( $show_id, $force = false ) {
	if ( ! lavabp_woo_on() ) {
		return 0;
	}
	$post = get_post( $show_id );
	if ( ! $post || LAVABP_POST_TYPE !== $post->post_type ) {
		return 0;
	}
	$product_id = (int) get_post_meta( $show_id, '_lavabp_product_id', true );
	$product    = $product_id ? wc_get_product( $product_id ) : null;
	if ( $product && 'external' !== $product->get_type() ) {
		$product = null; // Someone changed its type: leave it alone and make a new one.
	}

	// Shows that aren't published don't get a product; unpublish an existing one.
	if ( 'publish' !== $post->post_status ) {
		if ( $product && 'publish' === $product->get_status() ) {
			$product->set_status( 'draft' );
			$product->save();
		}
		return $product ? $product->get_id() : 0;
	}

	$data = lavabp_get_show_data( $post );
	if ( ! $data ) {
		return 0;
	}
	$live   = 'live' === $data['status'];
	$ended  = 'ended' === $data['status'];
	$button = (string) lavabp_get_setting( 'woo_button' );
	if ( '' === $button ) {
		$button = lavabp_label( $live ? 'watch' : 'join' );
	}
	$url = 'page' === lavabp_get_setting( 'woo_target' ) || ! $data['whatnot_url'] ? $data['url'] : $data['whatnot_url'];

	if ( lavabp_get_setting( 'woo_spots' ) ) {
		// The live spot grid is added under the button on the product page (lavabp_woo_spots_on_product).
		$short = '<p>' . esc_html( lavabp_share_text( $data ) ) . '</p>';
	} else {
		$short = '<p>' . esc_html( lavabp_share_text( $data ) ) . '<br><a href="' . esc_url( $data['url'] ) . '">' . esc_html( lavabp_label( 'see_spots' ) ) . '</a></p>';
	}

	$want = array(
		'name'   => html_entity_decode( $data['title'], ENT_QUOTES, 'UTF-8' ),
		'url'    => $url,
		'button' => $button,
		'price'  => null !== $data['price_min'] ? (string) $data['price_min'] : '',
		'image'  => (int) $data['image_id'],
		'short'  => $short,
		'ended'  => $ended ? lavabp_get_setting( 'woo_ended' ) : '',
	);
	$hash = md5( wp_json_encode( $want ) );
	if ( $product && ! $force && get_post_meta( $show_id, '_lavabp_product_hash', true ) === $hash ) {
		return $product->get_id();
	}

	$new = ! $product;
	if ( $new ) {
		$product = new WC_Product_External();
		$product->set_status( 'publish' );
		$product->set_description( (string) $post->post_content );
		$cat = (int) lavabp_get_setting( 'woo_cat' );
		if ( $cat ) {
			$product->set_category_ids( array( $cat ) );
		}
	}
	$product->set_name( $want['name'] );
	$product->set_product_url( $want['url'] );
	$product->set_button_text( $want['button'] );
	$product->set_regular_price( $want['price'] );
	$product->set_short_description( $want['short'] );
	if ( $want['image'] ) {
		$product->set_image_id( $want['image'] );
	}

	if ( $ended ) {
		if ( 'hide' === $want['ended'] ) {
			$product->set_catalog_visibility( 'hidden' );
		} elseif ( 'draft' === $want['ended'] ) {
			$product->set_status( 'draft' );
		}
	} elseif ( ! $new ) {
		// Back on (a finished tick removed, or settings changed).
		if ( 'hidden' === $product->get_catalog_visibility() && get_post_meta( $product->get_id(), '_lavabp_hidden_by_us', true ) ) {
			$product->set_catalog_visibility( 'visible' );
		}
		if ( 'draft' === $product->get_status() && get_post_meta( $product->get_id(), '_lavabp_draft_by_us', true ) ) {
			$product->set_status( 'publish' );
		}
	}
	$product->update_meta_data( '_lavabp_show_id', $show_id );
	$product->update_meta_data( '_lavabp_hidden_by_us', $ended && 'hide' === $want['ended'] ? 1 : 0 );
	$product->update_meta_data( '_lavabp_draft_by_us', $ended && 'draft' === $want['ended'] ? 1 : 0 );
	$product_id = $product->save();

	update_post_meta( $show_id, '_lavabp_product_id', $product_id );
	update_post_meta( $show_id, '_lavabp_product_hash', $hash );
	return (int) $product_id;
}

add_action( 'save_post_' . LAVABP_POST_TYPE, 'lavabp_woo_on_save', 30 );

/**
 * Update the product when a show is saved (by hand or by the Whatnot sync).
 *
 * @param int $post_id Show.
 */
function lavabp_woo_on_save( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	lavabp_woo_sync_show( $post_id );
}

add_action( 'lavabp_tick', 'lavabp_woo_sync_recent' );

/**
 * Every few minutes: keep products of current shows up to date (spots left,
 * live wording, finished shows hidden).
 */
function lavabp_woo_sync_recent() {
	if ( ! lavabp_woo_on() ) {
		return;
	}
	$ids = get_posts(
		array(
			'post_type'      => LAVABP_POST_TYPE,
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 60,
			'fields'         => 'ids',
			'meta_key'       => '_lavabp_start', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'        => 'meta_value_num',
			'order'          => 'DESC',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_lavabp_start',
					'value'   => time() - 3 * DAY_IN_SECONDS,
					'compare' => '>',
					'type'    => 'NUMERIC',
				),
			),
		)
	);
	foreach ( $ids as $id ) {
		lavabp_woo_sync_show( (int) $id );
	}
}

add_action( 'update_option_lavabp_settings', 'lavabp_woo_settings_changed', 10, 2 );

/**
 * Turning products on (or changing their wording/target) updates every current show.
 *
 * @param mixed $old Old settings.
 * @param mixed $updated New settings.
 */
function lavabp_woo_settings_changed( $old, $updated ) {
	$old     = is_array( $old ) ? $old : array();
	$updated = is_array( $updated ) ? $updated : array();
	$keys    = array( 'woo_on', 'woo_target', 'woo_button', 'woo_ended', 'woo_spots', 'labels' );
	foreach ( $keys as $key ) {
		if ( ( isset( $old[ $key ] ) ? $old[ $key ] : null ) !== ( isset( $updated[ $key ] ) ? $updated[ $key ] : null ) ) {
			delete_metadata( 'post', 0, '_lavabp_product_hash', '', true );
			lavabp_woo_sync_recent();
			return;
		}
	}
}

add_action( 'wp_trash_post', 'lavabp_woo_on_trash' );

/**
 * Trashing a show trashes its product.
 *
 * @param int $post_id Post.
 */
function lavabp_woo_on_trash( $post_id ) {
	if ( LAVABP_POST_TYPE !== get_post_type( $post_id ) || ! lavabp_woo_active() ) {
		return;
	}
	$product_id = (int) get_post_meta( $post_id, '_lavabp_product_id', true );
	if ( $product_id && get_post_meta( $product_id, '_lavabp_show_id', true ) ) {
		wp_trash_post( $product_id );
	}
}

add_action( 'add_meta_boxes_' . LAVABP_POST_TYPE, 'lavabp_woo_meta_box' );

/**
 * Small box on a show linking to its product.
 */
function lavabp_woo_meta_box() {
	if ( ! lavabp_woo_on() ) {
		return;
	}
	add_meta_box( 'lavabp-woo', __( 'Shop product', 'lavacards-break-pages' ), 'lavabp_woo_meta_box_html', LAVABP_POST_TYPE, 'side', 'low' );
}

/**
 * Shop product box.
 *
 * @param WP_Post $post Show.
 */
function lavabp_woo_meta_box_html( $post ) {
	$product_id = (int) get_post_meta( $post->ID, '_lavabp_product_id', true );
	if ( $product_id && get_post( $product_id ) ) {
		echo '<p><a href="' . esc_url( get_edit_post_link( $product_id ) ) . '">' . esc_html__( 'Edit the product', 'lavacards-break-pages' ) . '</a> · <a href="' . esc_url( get_permalink( $product_id ) ) . '" target="_blank" rel="noopener">' . esc_html__( 'View', 'lavacards-break-pages' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'Its name, price, image and button follow this show. Categories, tags and the long description are yours to change.', 'lavacards-break-pages' ) . '</p>';
	} else {
		echo '<p class="description">' . esc_html__( 'The shop product is made when the show is published.', 'lavacards-break-pages' ) . '</p>';
	}
}

add_action( 'wp_enqueue_scripts', 'lavabp_woo_product_assets', 20 );

/**
 * Load the show's look on its product page up front (no flash of unstyled spots).
 */
function lavabp_woo_product_assets() {
	if ( ! lavabp_woo_active() || ! is_singular( 'product' ) ) {
		return;
	}
	$show = (int) get_post_meta( get_queried_object_id(), '_lavabp_show_id', true );
	if ( $show && LAVABP_POST_TYPE === get_post_type( $show ) ) {
		lavabp_enqueue_front( lavabp_show_look( $show ) );
	}
}

/**
 * The show behind the product being viewed, if spots should show on it.
 *
 * @return int Show ID or 0.
 */
function lavabp_woo_product_show() {
	if ( ! lavabp_woo_on() || ! lavabp_get_setting( 'woo_spots' ) || ! is_singular( 'product' ) ) {
		return 0;
	}
	$show = (int) get_post_meta( get_queried_object_id(), '_lavabp_show_id', true );
	return $show && LAVABP_POST_TYPE === get_post_type( $show ) && 'publish' === get_post_status( $show ) ? $show : 0;
}

/**
 * Print the spot grid once per page.
 *
 * @return string
 */
function lavabp_woo_spots_html() {
	static $done = false;
	$show        = lavabp_woo_product_show();
	if ( $done || ! $show ) {
		return '';
	}
	$done = true;
	return lavabp_render_spots( $show );
}

add_action( 'woocommerce_single_product_summary', 'lavabp_woo_spots_on_product', 35 );

/**
 * Classic product pages: spots under the button.
 */
function lavabp_woo_spots_on_product() {
	if ( wp_is_block_theme() ) {
		return; // Block themes: added after the Add to cart block instead (WooCommerce replays this hook in odd places there).
	}
	echo lavabp_woo_spots_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped while built.
}

add_filter( 'render_block', 'lavabp_woo_spots_in_block_template', 10, 2 );

/**
 * Block theme product pages: spots under the Add to cart block.
 *
 * @param string $html  Block HTML.
 * @param array  $block Block.
 * @return string
 */
function lavabp_woo_spots_in_block_template( $html, $block ) {
	if ( ! wp_is_block_theme() || empty( $block['blockName'] ) || ! in_array( $block['blockName'], array( 'woocommerce/add-to-cart-form', 'woocommerce/add-to-cart-with-options', 'woocommerce/product-button' ), true ) ) {
		return $html;
	}
	return $html . lavabp_woo_spots_html();
}
