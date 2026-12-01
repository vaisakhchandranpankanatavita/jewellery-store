<?php
/** Filter taxonomies and shop filtering. Price uses WooCommerce's min_price and max_price. */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		$taxonomies = array(
			'jewel_metal'    => array( 'Metals', 'j_metal' ),
			'jewel_occasion' => array( 'Occasions', 'j_occasion' ),
			'jewel_stone'    => array( 'Stones', 'j_stone' ),
		);
		foreach ( $taxonomies as $name => list( $label, $var ) ) {
			register_taxonomy(
				$name,
				'product',
				array(
					'label'             => $label,
					'hierarchical'      => true,
					'query_var'         => $var,
					'show_admin_column' => true,
				)
			);
		}
	}
);

function jewel_weight_bands() {
	return array(
		'0-5'   => 'Under 5 g',
		'5-10'  => '5 to 10 g',
		'10-20' => '10 to 20 g',
		'20-0'  => 'Over 20 g',
	);
}

add_action(
	'woocommerce_product_query',
	function ( $query ) {
		$meta   = (array) $query->get( 'meta_query' );
		$purity = sanitize_text_field( wp_unslash( $_GET['j_purity'] ?? '' ) );
		if ( in_array( $purity, JEWEL_PURITIES, true ) ) {
			$meta[] = array( 'key' => '_jewel_purity', 'value' => $purity );
		}
		$band = sanitize_text_field( wp_unslash( $_GET['j_weight'] ?? '' ) );
		if ( isset( jewel_weight_bands()[ $band ] ) ) {
			list( $min, $max ) = array_map( 'floatval', explode( '-', $band ) );
			// Bands do not overlap: lower bound included, upper bound excluded.
			$meta[] = array( 'key' => '_jewel_net_weight', 'value' => $min, 'compare' => '>=', 'type' => 'DECIMAL(10,3)' );
			if ( $max ) {
				$meta[] = array( 'key' => '_jewel_net_weight', 'value' => $max, 'compare' => '<', 'type' => 'DECIMAL(10,3)' );
			}
		}
		$query->set( 'meta_query', $meta );
	}
);

// Indian digit grouping (1,53,362.85) wherever WooCommerce prints a rupee price.
add_filter(
	'formatted_woocommerce_price',
	function ( $formatted, $price, $decimals, $decimal_separator ) {
		if ( 'INR' !== get_woocommerce_currency() ) {
			return $formatted;
		}
		$parts    = explode( '.', number_format( abs( (float) $price ), $decimals, '.', '' ) );
		$parts[0] = preg_replace( '/\B(?=(\d{2})*\d{3}$)/', ',', $parts[0] );
		return ( $price < 0 ? '-' : '' ) . implode( $decimal_separator, $parts );
	},
	10,
	4
);
