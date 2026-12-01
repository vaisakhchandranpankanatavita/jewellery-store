<?php
/**
 * Plugin Name: Jewel Pricing
 * Description: Live gold-rate pricing, jewellery product fields, price breakup, price hold, PAN capture, catalogue filters, delivery areas and store pickup.
 * Version: 0.1.0
 * Requires Plugins: woocommerce
 */

defined( 'ABSPATH' ) || exit;

require __DIR__ . '/includes/class-price-engine.php';
require __DIR__ . '/includes/rates.php';
require __DIR__ . '/includes/product-fields.php';
require __DIR__ . '/includes/product-display.php';
require __DIR__ . '/includes/cart-checkout.php';
require __DIR__ . '/includes/catalogue.php';
require __DIR__ . '/includes/class-delivery-rules.php';
require __DIR__ . '/includes/delivery.php';

add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);
