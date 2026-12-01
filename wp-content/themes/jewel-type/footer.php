<?php
defined( 'ABSPATH' ) || exit;

$store    = function_exists( 'wc_get_page_permalink' );
$delivery = function_exists( 'jewel_delivery_settings' ) ? jewel_delivery_settings() : array();
$rate22   = function_exists( 'jewel_rate' ) ? jewel_rate( '22' ) : null;
$terms    = $store ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'meta_value_num', 'meta_key' => 'order' ) ) : array();
$terms    = is_wp_error( $terms ) ? array() : $terms;
?>
</main>
<footer class="site-foot">
	<div class="foot-main wrap">
		<div class="foot-lead">
			<img class="foot-logo" src="<?php echo esc_url( get_theme_file_uri( 'assets/logo.png' ) ); ?>" alt="" width="52" height="70" loading="lazy" decoding="async">
			<p class="big">Visit us in Thrissur</p>
			<p class="foot-note">Order online and collect in store, or choose insured delivery where available.</p>
			<?php if ( $store ) : ?>
				<a class="btn btn-line-light" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Shop the collection</a>
			<?php endif; ?>
		</div>

		<div class="foot-cols">
			<section aria-labelledby="foot-visit">
				<h2 id="foot-visit">Showroom</h2>
				<?php if ( ! empty( $delivery['address'] ) ) : ?>
					<p><?php echo nl2br( esc_html( $delivery['address'] ) ); ?></p>
				<?php else : ?>
					<p>Thrissur, Kerala</p>
				<?php endif; ?>
				<?php if ( ! empty( $delivery['hours'] ) ) : ?>
					<p><?php echo esc_html( $delivery['hours'] ); ?></p>
				<?php endif; ?>
			</section>

			<?php if ( $store ) : ?>
				<nav aria-labelledby="foot-shop">
					<h2 id="foot-shop">Shop</h2>
					<ul>
						<li><a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">All jewellery</a></li>
						<?php foreach ( $terms as $term ) : ?>
							<li><a href="<?php echo esc_url( get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>

				<nav aria-labelledby="foot-help">
					<h2 id="foot-help">Help</h2>
					<ul>
						<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">Your account</a></li>
						<li><a href="<?php echo esc_url( wc_get_cart_url() ); ?>">Your cart</a></li>
						<li><a href="<?php echo esc_url( home_url( '/#faq' ) ); ?>">Questions and answers</a></li>
					</ul>
				</nav>
			<?php endif; ?>

			<?php if ( $rate22 ) : ?>
				<section aria-labelledby="foot-rate">
					<h2 id="foot-rate">Gold today</h2>
					<p class="foot-rate"><?php echo esc_html( Jewel_Price_Engine::format_inr( (int) round( $rate22 * 100 ) ) ); ?></p>
					<p>22K, per gram, before making charges and GST.</p>
				</section>
			<?php endif; ?>
		</div>
	</div>

	<div class="foot-bar wrap">
		<p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' ) ); ?></p>
		<a class="foot-top" href="#main">Back to top <span aria-hidden="true">&uarr;</span></a>
	</div>
	<p class="foot-mark" aria-hidden="true"><span><?php bloginfo( 'name' ); ?></span></p>
	<script>
	// Sizes the large shop name so the whole name always fits, whatever its length.
	(() => {
		const mark = document.querySelector('.foot-mark');
		const text = mark.firstElementChild;
		const fit = () => {
			mark.style.fontSize = '100px';
			const room = mark.clientWidth - parseFloat(getComputedStyle(mark).paddingLeft) - parseFloat(getComputedStyle(mark).paddingRight);
			mark.style.fontSize = Math.min(208, (100 * room * 0.98) / text.getBoundingClientRect().width) + 'px';
		};
		fit();
		document.fonts.ready.then(fit);
		addEventListener('resize', fit);
	})();
	</script>
</footer>
<?php wp_footer(); ?>
</body>
</html>
