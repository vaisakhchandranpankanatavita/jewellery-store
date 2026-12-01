<?php
defined( 'ABSPATH' ) || exit;
get_header();

$has_store = function_exists( 'wc_get_product' );
$rate22    = function_exists( 'jewel_rate' ) ? jewel_rate( '22' ) : null;
$updated   = (int) get_option( 'jewel_rates_updated' );
$shop      = $has_store ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
$category  = function ( $slug ) use ( $shop ) {
	$term = get_term_by( 'slug', $slug, 'product_cat' );
	$link = $term ? get_term_link( $term ) : $shop;
	return is_wp_error( $link ) ? $shop : $link;
};
?>
<section class="hero">
	<div class="hero-photo"><?php jewel_photo( 'hero-model', 'Woman in profile wearing a gold floral earring with a pearl drop' ); ?></div>
	<div class="hero-inner wrap">
		<h1><span class="hero-word" aria-hidden="true">timeless</span><span class="screen-reader-text">Timeless gold and diamond jewellery from Thrissur</span></h1>
		<p class="hero-lead">Gold and diamond jewellery from our Thrissur showroom, priced from today's gold rate with the full breakup shown.</p>
		<div class="hero-buttons">
			<a class="btn" href="<?php echo esc_url( $shop ); ?>">Shop now</a>
			<a class="btn btn-line-light" href="<?php echo esc_url( $category( 'bridal' ) ); ?>">Bridal pieces</a>
		</div>
		<h2 class="hero-sub">Collections</h2>
		<ul class="hero-thumbs">
			<li><a href="<?php echo esc_url( $category( 'gold' ) ); ?>"><?php jewel_photo( 'category-gold', '' ); ?><span>Gold</span></a></li>
			<li><a href="<?php echo esc_url( $category( 'diamond' ) ); ?>"><?php jewel_photo( 'category-diamond', '' ); ?><span>Diamond</span></a></li>
			<li><a href="<?php echo esc_url( $shop ); ?>"><?php jewel_photo( 'hero', '' ); ?><span>All pieces</span></a></li>
		</ul>
	</div>
	<a class="hero-down" href="#pieces" aria-label="Go to new arrivals">&darr;</a>
</section>

<?php if ( $rate22 ) : ?>
	<dl class="rates wrap" aria-label="Today's gold rate per gram">
		<?php foreach ( array( '22', '24', '18' ) as $p ) : ?>
			<?php if ( jewel_rate( $p ) ) : ?>
				<div><dt><?php echo esc_html( $p ); ?>K per gram</dt><dd><?php echo esc_html( Jewel_Price_Engine::format_inr( (int) round( jewel_rate( $p ) * 100 ) ) ); ?></dd></div>
			<?php endif; ?>
		<?php endforeach; ?>
		<p class="updated">Gold rate updated <?php echo esc_html( wp_date( 'j F, g:i a', $updated ) ); ?></p>
	</dl>
<?php endif; ?>

<?php if ( $has_store ) : ?>
<section class="section wrap new-arrivals" id="pieces">
	<div class="row-head">
		<div>
			<h2>New arrivals</h2>
			<p class="lead">The latest pieces in our showroom, each priced from today's gold rate.</p>
		</div>
		<a class="btn btn-line" href="<?php echo esc_url( $shop ); ?>">View all pieces</a>
	</div>
	<?php echo do_shortcode( '[products limit="4" columns="4" orderby="date" order="DESC"]' ); ?>
</section>

<section class="section wrap flush-top" id="collections">
	<div class="row-head">
		<div>
			<h2>Explore our collections</h2>
			<p class="lead">From everyday gold to diamonds and wedding jewellery.</p>
		</div>
	</div>
	<ul class="tiles">
		<?php
		$tiles = array(
			array( 'category-gold', 'Gold', $category( 'gold' ) ),
			array( 'category-diamond', 'Diamond', $category( 'diamond' ) ),
			array( 'banner', 'Bridal', $category( 'bridal' ) ),
			array( 'model', 'All jewellery', $shop ),
		);
		foreach ( $tiles as list( $slot, $name, $url ) ) :
			?>
			<li><a href="<?php echo esc_url( $url ); ?>"><?php jewel_photo( $slot, '' ); ?><span class="tile-name"><?php echo esc_html( $name ); ?></span><span class="tile-cta">Discover</span></a></li>
		<?php endforeach; ?>
	</ul>
</section>

<section class="section wrap flush-top story">
	<div>
		<h2>Gold priced in the open</h2>
		<p class="lead">Every product page shows the gold weight and rate, the making charge, any stone value and GST, so you can see how the total is reached.</p>
		<a class="btn" href="<?php echo esc_url( $shop ); ?>">See the pieces</a>
	</div>
	<div class="story-photo"><?php jewel_photo( 'detail-small', 'Diamond band worn on a hand resting on knitwear' ); ?></div>
</section>

<section class="feature wrap">
	<div class="feature-box">
		<?php jewel_photo( 'banner', 'Two hands holding diamond necklaces' ); ?>
		<div class="feature-copy">
			<p>Pick up in store</p>
			<h2>Order online, collect in Thrissur</h2>
			<a class="btn btn-line-light" href="<?php echo esc_url( $shop ); ?>">Choose a piece</a>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="section wrap faq" id="faq">
	<div>
		<h2>Frequently asked questions</h2>
		<?php
		$questions = array(
			'How is the price worked out?'           => "Net gold weight times today's rate, plus the making charge and any stone value, plus 3% GST. Each product page shows these lines.",
			'Does the price change while I shop?'    => 'The price of a piece in your cart is held for 15 minutes. After that it follows the current gold rate, and we tell you if it changed.',
			'Do you deliver to my area?'             => 'Enter your PIN code on any product page. Checkout also shows whether insured delivery is available for your order.',
			'Can I collect my order from the store?' => 'Yes. Choose pickup at checkout and pick a date.',
			'When do you need my PAN?'               => 'For orders above ₹2,00,000, checkout asks for your PAN.',
		);
		foreach ( $questions as $question => $answer ) :
			?>
			<details><summary><?php echo esc_html( $question ); ?></summary><p><?php echo esc_html( $answer ); ?></p></details>
		<?php endforeach; ?>
	</div>
	<div class="faq-photo"><?php jewel_photo( 'model', 'Portrait of a woman wearing gold sun earrings with pink petals' ); ?></div>
</section>
<?php
get_footer();
