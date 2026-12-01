<?php
/** 15-minute price hold, order records and PAN capture. */

defined( 'ABSPATH' ) || exit;

const JEWEL_HOLD_SECONDS = 15 * MINUTE_IN_SECONDS;

function jewel_new_lock( $product ) {
	$b = jewel_breakup( $product );
	return $b ? array( 'breakup' => $b, 'at' => time() ) : null;
}

// Added after the cart key is made, so one-off pieces cannot be added twice.
add_filter(
	'woocommerce_add_cart_item',
	function ( $item ) {
		$lock = jewel_new_lock( $item['data'] );
		if ( $lock ) {
			$item['jewel_lock'] = $lock;
		}
		return $item;
	}
);

// The lock lives in the server-side session. The browser cannot change it.
add_action(
	'woocommerce_before_calculate_totals',
	function ( $cart ) {
		foreach ( $cart->cart_contents as $key => $item ) {
			if ( ! $item['data']->get_meta( '_jewel_purity' ) ) {
				continue;
			}
			$lock = $item['jewel_lock'] ?? null;
			if ( ! $lock || time() - $lock['at'] > JEWEL_HOLD_SECONDS ) {
				$new = jewel_new_lock( $item['data'] );
				if ( ! $new ) {
					$cart->remove_cart_item( $key );
					wc_add_notice( sprintf( '%s was removed because it has no online price right now.', $item['data']->get_name() ), 'error' );
					continue;
				}
				if ( $lock && $lock['breakup']['total'] !== $new['breakup']['total'] ) {
					wc_add_notice( sprintf( 'The price of %s changed with the gold rate. Check the new total.', $item['data']->get_name() ), 'notice' );
				}
				$lock                                     = $new;
				$cart->cart_contents[ $key ]['jewel_lock'] = $new;
			}
			$item['data']->set_price( $lock['breakup']['total'] / 100 );
		}
	}
);

add_filter(
	'woocommerce_get_item_data',
	function ( $data, $item ) {
		if ( ! empty( $item['jewel_lock'] ) ) {
			$data[] = array(
				'key'   => 'Price held until',
				'value' => wp_date( 'g:i a', $item['jewel_lock']['at'] + JEWEL_HOLD_SECONDS ),
			);
		}
		return $data;
	},
	10,
	2
);

// Keep what was charged, for the invoice and the billing system.
add_action(
	'woocommerce_checkout_create_order_line_item',
	function ( $line, $key, $values ) {
		if ( empty( $values['jewel_lock'] ) ) {
			return;
		}
		$line->add_meta_data( '_jewel_breakup', $values['jewel_lock']['breakup'], true );
		$huid = $values['data']->get_meta( '_jewel_huid' );
		if ( $huid ) {
			$line->add_meta_data( 'HUID', $huid, true );
		}
	},
	10,
	3
);

/* PAN */

function jewel_posted_pan() {
	// WooCommerce verifies the checkout nonce before these hooks run.
	return strtoupper( trim( sanitize_text_field( wp_unslash( $_POST['jewel_pan'] ?? '' ) ) ) );
}

add_action(
	'woocommerce_after_order_notes',
	function () {
		if ( ! Jewel_Price_Engine::needs_pan( WC()->cart->get_total( 'edit' ) ) ) {
			return;
		}
		woocommerce_form_field(
			'jewel_pan',
			array(
				'type'              => 'text',
				'label'             => 'PAN',
				'description'       => 'Needed for orders above ₹2,00,000.',
				'required'          => true,
				'maxlength'         => 10,
				'class'             => array( 'form-row-wide' ),
				'custom_attributes' => array( 'autocapitalize' => 'characters' ),
			)
		);
	}
);

add_action(
	'woocommerce_checkout_process',
	function () {
		if ( Jewel_Price_Engine::needs_pan( WC()->cart->get_total( 'edit' ) ) && ! Jewel_Price_Engine::valid_pan( jewel_posted_pan() ) ) {
			wc_add_notice( 'Enter a valid PAN, such as ABCDE1234F. It is needed for orders above ₹2,00,000.', 'error' );
		}
	}
);

add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$pan = jewel_posted_pan();
		if ( Jewel_Price_Engine::valid_pan( $pan ) ) {
			$order->update_meta_data( '_jewel_pan', $pan );
		}
	}
);

// The block checkout API would skip the PAN field, so refuse high-value orders there.
add_action(
	'woocommerce_store_api_checkout_order_processed',
	function ( $order ) {
		if ( Jewel_Price_Engine::needs_pan( $order->get_total() ) && ! $order->get_meta( '_jewel_pan' ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'jewel_pan_required', 'Orders above ₹2,00,000 need a PAN. Use the store checkout page.', 400 );
		}
	}
);

add_action(
	'woocommerce_admin_order_data_after_billing_address',
	function ( $order ) {
		$pan = $order->get_meta( '_jewel_pan' );
		if ( $pan ) {
			echo '<p><strong>PAN:</strong> ' . esc_html( $pan ) . '</p>';
		}
	}
);
