<?php
/** Demo setup. Sample rates, products and HUIDs are made up. Never run on a live store. */
require_once '/wordpress/wp-load.php';

update_option( 'blogname', 'Your Jewellers' );
$options = array(
	'woocommerce_currency'           => 'INR',
	'woocommerce_default_country'    => 'IN:KL',
	'woocommerce_coming_soon'        => 'no',
	'woocommerce_calc_taxes'         => 'yes',
	'woocommerce_prices_include_tax' => 'yes',
	'woocommerce_tax_display_shop'   => 'incl',
	'woocommerce_tax_display_cart'   => 'incl',
	'woocommerce_price_num_decimals' => '2',
	'woocommerce_manage_stock'       => 'yes',
	'timezone_string'                => 'Asia/Kolkata',
	// Product cards are 4:5 portrait.
	'woocommerce_thumbnail_cropping'               => 'custom',
	'woocommerce_thumbnail_cropping_custom_width'  => '4',
	'woocommerce_thumbnail_cropping_custom_height' => '5',
);
foreach ( $options as $k => $v ) {
	update_option( $k, $v );
}
WC_Tax::_insert_tax_rate(
	array( 'tax_rate_country' => 'IN', 'tax_rate' => '3.0000', 'tax_rate_name' => 'GST', 'tax_rate_priority' => 1, 'tax_rate_shipping' => 0 )
);

WC_Install::create_pages();
foreach ( array( 'cart' => '[woocommerce_cart]', 'checkout' => '[woocommerce_checkout]' ) as $page => $code ) {
	wp_update_post( array( 'ID' => wc_get_page_id( $page ), 'post_content' => $code ) );
}
$home = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Home', 'post_status' => 'publish' ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );

$zone = new WC_Shipping_Zone();
$zone->set_zone_name( 'India' );
$zone->add_location( 'IN', 'country' );
$zone->save();
foreach ( array( 'flat_rate' => 'Insured delivery', 'local_pickup' => 'Pick up at Thrissur showroom' ) as $method => $title ) {
	$id = $zone->add_shipping_method( $method );
	update_option( "woocommerce_{$method}_{$id}_settings", array( 'title' => $title, 'cost' => '0', 'tax_status' => 'none' ) );
}
update_option(
	'woocommerce_bacs_settings',
	array( 'enabled' => 'yes', 'title' => 'Bank transfer (test only)', 'description' => 'Placeholder until Razorpay is connected.' )
);

// Sample delivery settings. The showroom must supply the real ones.
update_option(
	'jewel_delivery',
	array(
		'pins'        => '680*, 682*, 673*',
		'limit'       => 500000,
		'address'     => 'Sample address: replace with the showroom address, Thrissur',
		'hours'       => 'Sample hours: 10:00 am to 7:00 pm',
		'first_after' => 1,
		'last_after'  => 7,
		'closed_days' => array(),
	)
);

// Sample rates, not market rates.
update_option( 'jewel_rates', array( '24' => '12800', '22' => '11730', '18' => '9600' ) );
update_option( 'jewel_rates_updated', time() );

function jewel_seed_term( $name, $tax ) {
	$t = term_exists( $name, $tax ) ?: wp_insert_term( $name, $tax );
	return (int) $t['term_id'];
}
/**
 * Adds a sample photo from the theme to the media library, without making resized copies
 * (that keeps the in-browser demo quick to build). Returns the attachment id, or 0.
 */
function jewel_seed_image( $slug, $title ) {
	$path = get_theme_file_path( "assets/products/$slug.jpg" );
	if ( ! file_exists( $path ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$upload = wp_upload_bits( "$slug.jpg", null, file_get_contents( $path ) );
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$id = wp_insert_attachment(
		array( 'post_mime_type' => 'image/jpeg', 'post_title' => $title, 'post_status' => 'inherit' ),
		$upload['file']
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}
	$size = getimagesize( $upload['file'] );
	wp_update_attachment_metadata( $id, array( 'width' => $size[0], 'height' => $size[1], 'file' => _wp_relative_upload_path( $upload['file'] ), 'sizes' => array() ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $title );
	return (int) $id;
}

foreach ( array( 'Gold', 'Diamond', 'Bridal', 'Temple', 'Daily wear', 'Men', 'Kids' ) as $i => $name ) {
	update_term_meta( jewel_seed_term( $name, 'product_cat' ), 'order', $i );
}

// name, categories, purity, gross, net, making type, making, stone value, occasion, stone, carat
$pieces = array(
	array( 'Lakshmi temple necklace', 'Gold,Temple,Bridal', '22', '34.600', '32.150', 'percent', '14', '6500', 'Wedding', 'Ruby', '' ),
	array( 'Plain wedding bangle', 'Gold,Bridal', '22', '16.000', '16.000', 'percent', '9', '0', 'Wedding', 'No stone', '' ),
	array( 'Rope chain for men', 'Gold,Men', '22', '12.480', '12.480', 'percent', '8', '0', 'Daily', 'No stone', '' ),
	array( 'Solitaire diamond ring', 'Diamond', '18', '3.100', '2.940', 'fixed', '4500', '62000', 'Engagement', 'Diamond', '0.40' ),
	array( 'Leaf stud earrings', 'Gold,Daily wear', '22', '3.240', '3.240', 'percent', '12', '0', 'Daily', 'No stone', '' ),
	array( "Child's nazaria bracelet", 'Gold,Kids', '22', '4.150', '3.900', 'fixed', '2200', '350', 'Gift', 'Beads', '' ),
	array( 'Diamond drop pendant', 'Diamond,Daily wear', '18', '2.180', '2.050', 'fixed', '3200', '28500', 'Gift', 'Diamond', '0.18' ),
	array( 'Peacock jhumka', 'Gold,Temple', '22', '11.700', '10.860', 'percent', '15', '2400', 'Festival', 'Emerald', '' ),
);
foreach ( $pieces as $i => $row ) {
	list( $name, $cats, $purity, $gross, $net, $mtype, $making, $stone_value, $occasion, $stone, $carat ) = $row;
	$p = new WC_Product_Simple();
	$p->set_name( $name );
	$p->set_status( 'publish' );
	$p->set_sku( sprintf( 'DEMO-%03d', $i + 1 ) );
	$p->set_manage_stock( true );
	$p->set_stock_quantity( 1 );
	$p->set_sold_individually( true );
	$p->set_category_ids(
		array_map(
			function ( $c ) {
				return jewel_seed_term( $c, 'product_cat' );
			},
			explode( ',', $cats )
		)
	);
	$meta = array( 'purity' => $purity, 'gross_weight' => $gross, 'net_weight' => $net, 'making_type' => $mtype, 'making_value' => $making, 'stone_value' => $stone_value, 'huid' => sprintf( 'DEMO%02d', $i + 1 ), 'hallmark' => 'Sample entry', 'diamond_carat' => $carat );
	if ( $carat ) {
		$meta += array( 'diamond_colour' => 'G', 'diamond_clarity' => 'VS1' );
	}
	foreach ( $meta as $k => $v ) {
		$p->update_meta_data( "_jewel_$k", $v );
	}
	$image = jewel_seed_image( sanitize_title( $name ), $name );
	if ( $image ) {
		$p->set_image_id( $image );
	}
	$id = $p->save();
	foreach ( array( 'jewel_metal' => 'Gold', 'jewel_occasion' => $occasion, 'jewel_stone' => $stone ) as $tax => $term ) {
		wp_set_object_terms( $id, jewel_seed_term( $term, $tax ), $tax );
	}
}
jewel_reprice_all();
