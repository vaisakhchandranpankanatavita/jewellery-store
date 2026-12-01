<?php
defined( 'ABSPATH' ) || exit;
get_header( 'shop' );

$action = is_product_taxonomy() ? get_term_link( get_queried_object() ) : wc_get_page_permalink( 'shop' );
?>
<div class="shop-hero wrap">
	<h1><?php woocommerce_page_title(); ?></h1>
</div>
<div class="wrap section flush-top">

	<?php
	$active = 0;
	foreach ( array( 'j_metal', 'j_purity', 'j_weight', 'j_occasion', 'j_stone', 'min_price', 'max_price' ) as $key ) {
		$active += empty( $_GET[ $key ] ) ? 0 : 1;
	}
	?>
	<details class="filter-panel"<?php echo $active ? ' open' : ''; ?>>
	<summary>Filter<?php echo $active ? esc_html( " ($active)" ) : ''; ?></summary>
	<form class="filters" method="get" action="<?php echo esc_url( $action ); ?>">
		<?php
		jewel_filter_select( 'j_metal', 'Metal', jewel_term_options( 'jewel_metal' ) );
		jewel_filter_select( 'j_purity', 'Purity', array( '24' => '24K', '22' => '22K', '18' => '18K' ) );
		jewel_filter_select( 'j_weight', 'Gold weight', jewel_weight_bands() );
		jewel_filter_select( 'j_occasion', 'Occasion', jewel_term_options( 'jewel_occasion' ) );
		jewel_filter_select( 'j_stone', 'Stone', jewel_term_options( 'jewel_stone' ) );
		foreach ( array( 'min_price' => 'Lowest price (₹)', 'max_price' => 'Highest price (₹)' ) as $name => $label ) {
			printf(
				'<div><label for="%1$s">%2$s</label><input type="number" min="0" step="1" id="%1$s" name="%1$s" value="%3$s"></div>',
				esc_attr( $name ),
				esc_html( $label ),
				esc_attr( sanitize_text_field( wp_unslash( $_GET[ $name ] ?? '' ) ) )
			);
		}
		?>
		<div class="filters-actions">
			<button type="submit">Apply</button>
			<a href="<?php echo esc_url( $action ); ?>">Clear</a>
		</div>
	</form>
	</details>

	<?php
	if ( woocommerce_product_loop() ) {
		do_action( 'woocommerce_before_shop_loop' );
		woocommerce_product_loop_start();
		while ( have_posts() ) {
			the_post();
			wc_get_template_part( 'content', 'product' );
		}
		woocommerce_product_loop_end();
		do_action( 'woocommerce_after_shop_loop' );
	} else {
		echo '<p>No pieces match these filters. Clear one or more filters to see more.</p>';
	}
	?>
</div>
<?php
get_footer( 'shop' );
