<?php
/** Daily rate: storage, admin screen and catalogue repricing. */

defined( 'ABSPATH' ) || exit;

const JEWEL_PURITIES = array( '24', '22', '18' );

function jewel_rates() {
	return (array) get_option( 'jewel_rates', array() );
}

function jewel_rate( $purity ) {
	$rates = jewel_rates();
	return $rates[ $purity ] ?? null;
}

/** Current breakup for a product, or null when it cannot be priced. */
function jewel_breakup( $product ) {
	$purity = $product->get_meta( '_jewel_purity' );
	if ( ! $purity ) {
		return null;
	}
	return Jewel_Price_Engine::breakup(
		array(
			'net_weight'   => $product->get_meta( '_jewel_net_weight' ),
			'making_type'  => $product->get_meta( '_jewel_making_type' ),
			'making_value' => $product->get_meta( '_jewel_making_value' ),
			'stone_value'  => $product->get_meta( '_jewel_stone_value' ) ?: 0,
		),
		jewel_rate( $purity )
	);
}

/**
 * Writes the calculated price onto the product so sorting and price filters work.
 * An unpriceable jewellery product gets no price, which stops it being sold.
 */
function jewel_reprice_product( $product ) {
	if ( ! $product || ! $product->get_meta( '_jewel_purity' ) ) {
		return null;
	}
	$b     = jewel_breakup( $product );
	$price = $b ? number_format( $b['total'] / 100, 2, '.', '' ) : '';
	$product->set_regular_price( $price );
	$product->set_sale_price( '' );
	$product->set_price( $price );
	$product->save();
	return (bool) $b;
}

/** @return array{priced:int,unpriced:int} */
function jewel_reprice_all() {
	$ids    = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_jewel_purity',
		)
	);
	$result = array( 'priced' => 0, 'unpriced' => 0 );
	foreach ( $ids as $id ) {
		$ok = jewel_reprice_product( wc_get_product( $id ) );
		if ( null !== $ok ) {
			$result[ $ok ? 'priced' : 'unpriced' ]++;
		}
	}
	return $result;
}

/** CSV import: price each product as it arrives. */
add_action( 'woocommerce_product_import_inserted_product_object', 'jewel_reprice_product' );

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'woocommerce', 'Gold rate', 'Gold rate', 'manage_woocommerce', 'jewel-rates', 'jewel_rates_page' );
	}
);

function jewel_rates_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$message = '';
	$error   = '';
	$old     = jewel_rates();
	$values  = $old;

	if ( isset( $_POST['jewel_save_rates'] ) ) {
		check_admin_referer( 'jewel_rates' );
		$jump = false;
		foreach ( JEWEL_PURITIES as $p ) {
			$v            = sanitize_text_field( wp_unslash( $_POST[ "rate_$p" ] ?? '' ) );
			$values[ $p ] = $v;
			if ( ! is_numeric( $v ) || $v <= 0 ) {
				$error = "Enter a {$p}K rate above zero. No prices were changed.";
			} elseif ( ! empty( $old[ $p ] ) && abs( $v - $old[ $p ] ) / $old[ $p ] > 0.10 ) {
				$jump = true;
			}
		}
		// Typing guard: one extra or missing digit would misprice the whole catalogue.
		if ( ! $error && $jump && empty( $_POST['confirm_jump'] ) ) {
			$error = 'A rate moved by more than 10%. Check it, tick the confirmation box and save again. No prices were changed.';
		}
		if ( ! $error ) {
			update_option( 'jewel_rates', $values );
			update_option( 'jewel_rates_updated', time() );
			$r       = jewel_reprice_all();
			$message = sprintf( 'Rates saved. %d products repriced. %d products have missing details and cannot be sold.', $r['priced'], $r['unpriced'] );
		}
	}

	echo '<div class="wrap"><h1>Gold rate</h1>';
	if ( $message ) {
		echo '<div class="notice notice-success"><p>' . esc_html( $message ) . '</p></div>';
	}
	if ( $error ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
	}
	echo '<p>Rupees per gram, before GST. Saving reprices every jewellery product.</p><form method="post">';
	wp_nonce_field( 'jewel_rates' );
	echo '<table class="form-table">';
	foreach ( JEWEL_PURITIES as $p ) {
		printf(
			'<tr><th><label for="rate_%1$s">%1$sK gold</label></th><td><input id="rate_%1$s" name="rate_%1$s" type="number" min="0.01" step="0.01" required value="%2$s"></td></tr>',
			esc_attr( $p ),
			esc_attr( $values[ $p ] ?? '' )
		);
	}
	echo '</table><p><label><input type="checkbox" name="confirm_jump" value="1"> I checked a change of more than 10%</label></p>';
	submit_button( 'Save rates', 'primary', 'jewel_save_rates' );
	echo '</form></div>';
}
