<?php
/** Jewellery fields on the WooCommerce product edit screen (simple products). */

defined( 'ABSPATH' ) || exit;

/** key => [label, type, options|null] */
function jewel_fields() {
	return array(
		'_jewel_purity'          => array( 'Gold purity', 'select', array( '' => 'Not rate-priced', '24' => '24K', '22' => '22K', '18' => '18K' ) ),
		'_jewel_gross_weight'    => array( 'Gross weight (g)', 'number', null ),
		'_jewel_net_weight'      => array( 'Net gold weight (g)', 'number', null ),
		'_jewel_making_type'     => array( 'Making charge type', 'select', array( 'percent' => 'Percent of gold value', 'fixed' => 'Fixed amount (₹)' ) ),
		'_jewel_making_value'    => array( 'Making charge', 'number', null ),
		'_jewel_stone_value'     => array( 'Stone value (₹)', 'number', null ),
		'_jewel_huid'            => array( 'HUID', 'text', null ),
		'_jewel_hallmark'        => array( 'BIS hallmark', 'text', null ),
		'_jewel_diamond_carat'   => array( 'Diamond carat', 'number', null ),
		'_jewel_diamond_colour'  => array( 'Diamond colour', 'text', null ),
		'_jewel_diamond_clarity' => array( 'Diamond clarity', 'text', null ),
		'_jewel_cert_lab'        => array( 'Certificate lab', 'select', array( '' => 'None', 'IGI' => 'IGI', 'GIA' => 'GIA' ) ),
		'_jewel_cert_url'        => array( 'Certificate PDF URL', 'url', null ),
		'_jewel_video_url'       => array( 'Video URL (MP4)', 'url', null ),
	);
}

add_action(
	'woocommerce_product_options_general_product_data',
	function () {
		echo '<div class="options_group show_if_simple"><p class="form-field"><strong>Jewellery details.</strong> With a purity selected, the price is calculated from the gold rate and replaces any price typed above.</p>';
		foreach ( jewel_fields() as $key => list( $label, $type, $options ) ) {
			$args = array( 'id' => $key, 'label' => $label );
			if ( 'select' === $type ) {
				woocommerce_wp_select( $args + array( 'options' => $options ) );
				continue;
			}
			$args['type'] = $type;
			if ( 'number' === $type ) {
				$args['custom_attributes'] = array( 'min' => '0', 'step' => '0.001' );
			}
			woocommerce_wp_text_input( $args );
		}
		echo '</div>';
	}
);

// WooCommerce has already verified its nonce and the user's capability here.
add_action(
	'woocommerce_admin_process_product_object',
	function ( $product ) {
		foreach ( jewel_fields() as $key => $field ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$raw = wp_unslash( $_POST[ $key ] );
			$product->update_meta_data( $key, 'url' === $field[1] ? esc_url_raw( $raw ) : sanitize_text_field( $raw ) );
		}
	}
);

// Reprice after WooCommerce saves, so the calculated price wins over typed prices.
add_action(
	'woocommerce_process_product_meta',
	function ( $post_id ) {
		jewel_reprice_product( wc_get_product( $post_id ) );
	},
	99
);
