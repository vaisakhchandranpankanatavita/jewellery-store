<?php
/** Price breakup and piece details on the product page. */

defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_single_product_summary', 'jewel_show_breakup', 25 );
add_action( 'woocommerce_single_product_summary', 'jewel_show_details', 35 );

function jewel_show_breakup() {
	global $product;
	if ( ! $product->get_meta( '_jewel_purity' ) ) {
		return;
	}
	$b = jewel_breakup( $product );
	if ( ! $b ) {
		echo '<p class="jewel-unpriced">Price unavailable online. Contact the showroom for today\'s price.</p>';
		return;
	}
	$purity = $product->get_meta( '_jewel_purity' );
	$making = 'percent' === $product->get_meta( '_jewel_making_type' )
		? sprintf( 'Making charge, %s%%', wc_format_localized_decimal( $product->get_meta( '_jewel_making_value' ) ) )
		: 'Making charge';
	$rows   = array(
		sprintf(
			'Gold, %s g × %s',
			$product->get_meta( '_jewel_net_weight' ),
			Jewel_Price_Engine::format_inr( (int) round( jewel_rate( $purity ) * 100 ) )
		)       => $b['metal'],
		$making => $b['making'],
	);
	if ( $b['stone'] ) {
		$rows['Stones'] = $b['stone'];
	}
	$rows[ sprintf( 'GST, %d%%', Jewel_Price_Engine::GST_PERCENT ) ] = $b['gst'];

	echo '<table class="jewel-breakup"><caption>Price breakup</caption><tbody>';
	foreach ( $rows as $label => $paise ) {
		printf( '<tr><th scope="row">%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( Jewel_Price_Engine::format_inr( $paise ) ) );
	}
	printf( '</tbody><tfoot><tr><th scope="row">Total</th><td>%s</td></tr></tfoot></table>', esc_html( Jewel_Price_Engine::format_inr( $b['total'] ) ) );
}

function jewel_show_details() {
	global $product;
	$labels = array(
		'_jewel_purity'          => 'Purity',
		'_jewel_gross_weight'    => 'Gross weight',
		'_jewel_net_weight'      => 'Net gold weight',
		'_jewel_hallmark'        => 'BIS hallmark',
		'_jewel_huid'            => 'HUID',
		'_jewel_diamond_carat'   => 'Diamond carat',
		'_jewel_diamond_colour'  => 'Diamond colour',
		'_jewel_diamond_clarity' => 'Diamond clarity',
		'_jewel_cert_lab'        => 'Certificate',
	);
	$out    = '';
	foreach ( $labels as $key => $label ) {
		$v = $product->get_meta( $key );
		if ( '' === $v ) {
			continue;
		}
		if ( '_jewel_purity' === $key ) {
			$v .= 'K';
		} elseif ( str_ends_with( $key, '_weight' ) ) {
			$v .= ' g';
		}
		$out .= sprintf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $label ), esc_html( $v ) );
	}
	if ( $out ) {
		echo '<dl class="jewel-details">' . $out . '</dl>';
	}
	$cert = $product->get_meta( '_jewel_cert_url' );
	if ( $cert ) {
		printf( '<p><a class="jewel-cert" href="%s" download>Download certificate (PDF)</a></p>', esc_url( $cert ) );
	}
}
