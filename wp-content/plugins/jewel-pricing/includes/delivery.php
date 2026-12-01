<?php
/** Delivery areas, the product page PIN check, and pick up in store. */

defined( 'ABSPATH' ) || exit;

function jewel_delivery_settings() {
	return wp_parse_args(
		(array) get_option( 'jewel_delivery', array() ),
		array(
			'pins'         => '',
			'limit'        => 0,
			'address'      => '',
			'hours'        => '',
			'first_after'  => 1,
			'last_after'   => 7,
			'closed_days'  => array(),
		)
	);
}

/**
 * Whether this PIN is served. A courier integration can replace the list by
 * returning true or false from the jewel_pin_serviceable filter.
 */
function jewel_pin_serviceable( $pin ) {
	$list = Jewel_Delivery_Rules::parse_list( jewel_delivery_settings()['pins'] );
	return (bool) apply_filters( 'jewel_pin_serviceable', Jewel_Delivery_Rules::serves( $pin, $list['entries'] ), $pin );
}

function jewel_is_pickup_rate( $rate_id ) {
	return str_starts_with( (string) $rate_id, 'local_pickup' ) || str_starts_with( (string) $rate_id, 'pickup_location' );
}

/* Server-side rule: a delivery option that is not offered cannot be chosen. */
add_filter(
	'woocommerce_package_rates',
	function ( $rates, $package ) {
		$value = 0;
		foreach ( $package['contents'] as $item ) {
			$value += (float) ( $item['line_total'] ?? 0 ) + (float) ( $item['line_tax'] ?? 0 );
		}
		$pin    = trim( (string) ( $package['destination']['postcode'] ?? '' ) );
		$within = Jewel_Delivery_Rules::insurable( $value, jewel_delivery_settings()['limit'] );
		// Before an address is entered the PIN cannot be judged. Checkout requires one.
		$served = '' === $pin || jewel_pin_serviceable( $pin );
		if ( $within && $served ) {
			return $rates;
		}
		return array_filter(
			$rates,
			function ( $rate_id ) {
				return jewel_is_pickup_rate( $rate_id );
			},
			ARRAY_FILTER_USE_KEY
		);
	},
	20,
	2
);

/** Tells the shopper why delivery is missing. */
function jewel_delivery_note() {
	if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) {
		return;
	}
	$limit = (float) jewel_delivery_settings()['limit'];
	$value = (float) WC()->cart->get_cart_contents_total() + (float) WC()->cart->get_cart_contents_tax();
	$pin   = (string) WC()->customer->get_shipping_postcode();
	$text  = '';
	if ( ! Jewel_Delivery_Rules::insurable( $value, $limit ) ) {
		$text = $limit > 0
			? sprintf( 'Insured delivery covers orders up to %s. Pick up this order at the showroom.', Jewel_Price_Engine::format_inr( (int) round( $limit * 100 ) ) )
			: 'Online delivery is not set up yet. Pick up your order at the showroom.';
	} elseif ( '' !== $pin && ! jewel_pin_serviceable( $pin ) ) {
		$text = sprintf( 'We do not deliver to PIN code %s yet. Enter another PIN code or pick up at the showroom.', $pin );
	}
	if ( $text ) {
		echo '<tr class="jewel-delivery-note"><td colspan="2">' . esc_html( $text ) . '</td></tr>';
	}
}
add_action( 'woocommerce_review_order_after_shipping', 'jewel_delivery_note' );
add_action( 'woocommerce_cart_totals_after_shipping', 'jewel_delivery_note' );

/*
 * If delivery stops being available while the order is being placed, WooCommerce
 * would switch to another method without asking. Stop and let the shopper choose.
 */
add_action(
	'woocommerce_after_checkout_validation',
	function ( $data, $errors ) {
		$posted = isset( $_POST['shipping_method'] ) ? wc_clean( wp_unslash( (array) $_POST['shipping_method'] ) ) : array();
		foreach ( WC()->shipping()->get_packages() as $i => $package ) {
			if ( isset( $posted[ $i ] ) && ! isset( $package['rates'][ $posted[ $i ] ] ) ) {
				$errors->add( 'shipping', 'The delivery option you chose is not available for this order. Check the options and place the order again.' );
			}
		}
	},
	10,
	2
);

/* PIN check on the product page. Read-only, so it is open to visitors. */
add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'jewel/v1',
			'/delivery',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( WP_REST_Request $request ) {
					$pin     = Jewel_Delivery_Rules::normalise_pin( $request->get_param( 'pin' ) );
					$product = wc_get_product( absint( $request->get_param( 'product' ) ) );
					if ( null === $pin ) {
						return array( 'status' => 'invalid', 'message' => 'Enter a 6-digit PIN code.' );
					}
					if ( ! $product || 'publish' !== $product->get_status() ) {
						return new WP_Error( 'jewel_product', 'Product not found.', array( 'status' => 404 ) );
					}
					if ( ! jewel_pin_serviceable( $pin ) ) {
						return array( 'status' => 'pickup', 'message' => "We do not deliver to $pin yet. You can pick up this piece at the showroom." );
					}
					if ( ! Jewel_Delivery_Rules::insurable( wc_get_price_including_tax( $product ), jewel_delivery_settings()['limit'] ) ) {
						return array( 'status' => 'pickup', 'message' => 'This piece is above our insured delivery limit. You can pick it up at the showroom.' );
					}
					return array( 'status' => 'ok', 'message' => "Insured delivery is available to $pin." );
				},
			)
		);
	}
);

add_action(
	'woocommerce_single_product_summary',
	function () {
		global $product;
		if ( ! $product->is_purchasable() || ! $product->is_in_stock() ) {
			return;
		}
		?>
		<form class="jewel-pin" data-endpoint="<?php echo esc_url( rest_url( 'jewel/v1/delivery' ) ); ?>" data-product="<?php echo esc_attr( $product->get_id() ); ?>" novalidate>
			<label for="jewel-pin">Check delivery to your PIN code</label>
			<div>
				<input id="jewel-pin" name="pin" type="text" inputmode="numeric" autocomplete="postal-code" maxlength="7" placeholder="680001">
				<button type="submit">Check</button>
			</div>
			<p role="status"></p>
		</form>
		<script>
		(() => {
			const form = document.querySelector('.jewel-pin');
			const out = form.querySelector('[role=status]');
			let latest = 0;
			form.addEventListener('submit', async (event) => {
				event.preventDefault();
				const mine = ++latest;
				out.textContent = 'Checking…';
				const url = new URL(form.dataset.endpoint);
				url.searchParams.set('pin', form.elements.pin.value);
				url.searchParams.set('product', form.dataset.product);
				let message = 'The PIN code could not be checked. Try again.';
				let status = 'error';
				try {
					const response = await fetch(url);
					if (response.ok) ({ message, status } = await response.json());
				} catch {}
				if (mine !== latest) return;
				out.textContent = message;
				out.dataset.state = status;
			});
			form.elements.pin.addEventListener('input', () => { latest++; out.textContent = ''; });
		})();
		</script>
		<?php
	},
	32
);

/* Pick up in store: showroom details and a pickup date. */
function jewel_pickup_date_options() {
	$s = jewel_delivery_settings();
	return Jewel_Delivery_Rules::pickup_dates( wp_date( 'Y-m-d' ), $s['first_after'], $s['last_after'], array_map( 'intval', (array) $s['closed_days'] ) );
}

function jewel_format_pickup_date( $date ) {
	$d = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, wp_timezone() );
	return $d ? wp_date( 'l, j F Y', $d->getTimestamp() ) : $date;
}

function jewel_pickup_chosen() {
	$chosen = isset( $_POST['shipping_method'] )
		? wc_clean( wp_unslash( (array) $_POST['shipping_method'] ) )
		: (array) WC()->session->get( 'chosen_shipping_methods' );
	foreach ( $chosen as $rate_id ) {
		if ( jewel_is_pickup_rate( $rate_id ) ) {
			return true;
		}
	}
	return false;
}

add_action(
	'woocommerce_after_order_notes',
	function () {
		if ( ! WC()->cart->needs_shipping() ) {
			return;
		}
		$s       = jewel_delivery_settings();
		$options = array( '' => 'Choose a date' );
		foreach ( jewel_pickup_date_options() as $date ) {
			$options[ $date ] = jewel_format_pickup_date( $date );
		}
		echo '<div class="jewel-pickup"' . ( jewel_pickup_chosen() ? '' : ' hidden' ) . '><h3>Pick up at the showroom</h3>';
		if ( $s['address'] ) {
			echo '<p>' . nl2br( esc_html( $s['address'] ) ) . '</p>';
		}
		if ( $s['hours'] ) {
			echo '<p>' . esc_html( $s['hours'] ) . '</p>';
		}
		woocommerce_form_field(
			'jewel_pickup_date',
			array(
				'type'     => 'select',
				'label'    => 'Pickup date',
				'required' => true,
				'options'  => $options,
				'class'    => array( 'form-row-wide' ),
			)
		);
		echo '</div>';
	}
);

// Show the pickup block only while pickup is selected.
add_action(
	'wp_footer',
	function () {
		if ( ! is_checkout() || is_order_received_page() ) {
			return;
		}
		?>
		<script>
		jQuery(function ($) {
			const update = () => {
				const chosen = $('input[name^="shipping_method"]').filter(':checked, [type=hidden]').toArray();
				$('.jewel-pickup').prop('hidden', !chosen.some((i) => /^(local_pickup|pickup_location)/.test(i.value)));
			};
			$(document.body).on('updated_checkout', update).on('change', 'input[name^="shipping_method"]', update);
			update();
		});
		</script>
		<?php
	}
);

add_action(
	'woocommerce_checkout_process',
	function () {
		if ( ! WC()->cart->needs_shipping() || ! jewel_pickup_chosen() ) {
			return;
		}
		$date = sanitize_text_field( wp_unslash( $_POST['jewel_pickup_date'] ?? '' ) );
		if ( ! in_array( $date, jewel_pickup_date_options(), true ) ) {
			wc_add_notice( 'Choose a pickup date from the list.', 'error' );
		}
	}
);

add_action(
	'woocommerce_checkout_create_order',
	function ( $order ) {
		$date = sanitize_text_field( wp_unslash( $_POST['jewel_pickup_date'] ?? '' ) );
		if ( jewel_pickup_chosen() && in_array( $date, jewel_pickup_date_options(), true ) ) {
			$order->update_meta_data( '_jewel_pickup_date', $date );
		}
	}
);

// Confirmation page, account page and emails.
add_filter(
	'woocommerce_get_order_item_totals',
	function ( $rows, $order ) {
		$date = $order->get_meta( '_jewel_pickup_date' );
		if ( $date ) {
			$rows['jewel_pickup'] = array( 'label' => 'Pickup date:', 'value' => esc_html( jewel_format_pickup_date( $date ) ) );
		}
		return $rows;
	},
	10,
	2
);

add_action(
	'woocommerce_admin_order_data_after_shipping_address',
	function ( $order ) {
		$date = $order->get_meta( '_jewel_pickup_date' );
		if ( $date ) {
			echo '<p><strong>Pickup date:</strong> ' . esc_html( jewel_format_pickup_date( $date ) ) . '</p>';
		}
	}
);

/* Admin screen. */
add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'woocommerce', 'Delivery and pickup', 'Delivery and pickup', 'manage_woocommerce', 'jewel-delivery', 'jewel_delivery_page' );
	}
);

function jewel_delivery_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}
	$s = jewel_delivery_settings();
	echo '<div class="wrap"><h1>Delivery and pickup</h1>';

	if ( isset( $_POST['jewel_save_delivery'] ) ) {
		check_admin_referer( 'jewel_delivery' );
		$s['pins']        = sanitize_textarea_field( wp_unslash( $_POST['pins'] ?? '' ) );
		$s['limit']       = max( 0, (float) wp_unslash( $_POST['limit'] ?? 0 ) );
		$s['address']     = sanitize_textarea_field( wp_unslash( $_POST['address'] ?? '' ) );
		$s['hours']       = sanitize_text_field( wp_unslash( $_POST['hours'] ?? '' ) );
		$s['first_after'] = min( 30, absint( $_POST['first_after'] ?? 1 ) );
		$s['last_after']  = min( 60, max( $s['first_after'], absint( $_POST['last_after'] ?? 7 ) ) );
		$s['closed_days'] = array_values( array_intersect( range( 1, 7 ), array_map( 'absint', (array) ( $_POST['closed_days'] ?? array() ) ) ) );
		$list             = Jewel_Delivery_Rules::parse_list( $s['pins'] );
		if ( $list['invalid'] ) {
			echo '<div class="notice notice-error"><p>Nothing was saved. Fix these PIN entries: ' . esc_html( implode( ', ', $list['invalid'] ) ) . '</p></div>';
		} else {
			update_option( 'jewel_delivery', $s );
			WC_Cache_Helper::get_transient_version( 'shipping', true ); // Recalculate open carts.
			echo '<div class="notice notice-success"><p>Saved.</p></div>';
		}
	}

	echo '<form method="post">';
	wp_nonce_field( 'jewel_delivery' );
	echo '<table class="form-table">';
	printf( '<tr><th><label for="pins">PIN codes you deliver to</label></th><td><textarea id="pins" name="pins" rows="6" class="large-text">%s</textarea><p class="description">Full PIN codes (680001) or prefixes with a star (680*). Separate with commas or new lines. If empty, only pickup is offered.</p></td></tr>', esc_textarea( $s['pins'] ) );
	printf( '<tr><th><label for="limit">Insured delivery limit (₹)</label></th><td><input id="limit" name="limit" type="number" min="0" step="1" value="%s"><p class="description">Highest order value your courier insures. At 0, only pickup is offered.</p></td></tr>', esc_attr( $s['limit'] ) );
	printf( '<tr><th><label for="address">Showroom address</label></th><td><textarea id="address" name="address" rows="3" class="large-text">%s</textarea></td></tr>', esc_textarea( $s['address'] ) );
	printf( '<tr><th><label for="hours">Pickup hours</label></th><td><input id="hours" name="hours" class="regular-text" value="%s"></td></tr>', esc_attr( $s['hours'] ) );
	printf( '<tr><th>Pickup dates</th><td>From <input name="first_after" type="number" min="0" max="30" value="%1$d" aria-label="First pickup day, days after ordering"> to <input name="last_after" type="number" min="0" max="60" value="%2$d" aria-label="Last pickup day, days after ordering"> days after the order.</td></tr>', (int) $s['first_after'], (int) $s['last_after'] );
	echo '<tr><th>Closed on</th><td>';
	foreach ( array( 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday' ) as $i => $day ) {
		printf( '<label style="margin-right:1em"><input type="checkbox" name="closed_days[]" value="%d"%s> %s</label>', $i + 1, checked( in_array( $i + 1, array_map( 'intval', (array) $s['closed_days'] ), true ), true, false ), esc_html( $day ) );
	}
	echo '</td></tr></table>';
	submit_button( 'Save', 'primary', 'jewel_save_delivery' );
	echo '</form></div>';
}
