<?php
defined( 'ABSPATH' ) || exit;
global $product;
if ( ! $product || ! $product->is_visible() ) {
	return;
}
$purity = $product->get_meta( '_jewel_purity' );
$weight = $product->get_meta( '_jewel_net_weight' );
?>
<li <?php wc_product_class( 'piece', $product ); ?>>
	<a class="piece-link" href="<?php the_permalink(); ?>">
		<?php echo jewel_media( $product ); ?>
		<h3><?php echo esc_html( $product->get_name() ); ?></h3>
		<?php if ( $purity && $weight ) : ?>
			<p class="piece-meta"><?php echo esc_html( "{$purity}K gold, {$weight} g" ); ?></p>
		<?php endif; ?>
		<span class="price"><?php echo $product->get_price_html() ?: 'Ask the showroom'; ?></span>
	</a>
</li>
