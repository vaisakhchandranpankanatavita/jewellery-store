<?php
defined( 'ABSPATH' ) || exit;

$store      = function_exists( 'wc_get_page_permalink' );
$cart_count = ( $store && function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
$here_cat   = ( $store && is_product_category() ) ? (int) get_queried_object_id() : 0;
$aria       = static function ( $is_here ) {
	return $is_here ? ' aria-current="page"' : '';
};
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main">Skip to content</a>
<header class="site-head">
	<div class="head-top wrap">
		<?php if ( $store ) : ?>
			<details class="head-search">
				<summary aria-label="Search">
					<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20.5 20.5-4.4-4.4"/></svg>
					<span>Search</span>
				</summary>
				<form role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<label class="screen-reader-text" for="head-s">Search jewellery</label>
					<input id="head-s" type="search" name="s" placeholder="Search jewellery" required>
					<input type="hidden" name="post_type" value="product">
					<button type="submit">Search</button>
				</form>
			</details>
		<?php endif; ?>
		<a class="wordmark" href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo $aria( is_front_page() ); ?>>
			<img class="wordmark-mark" src="<?php echo esc_url( get_theme_file_uri( 'assets/logo.png' ) ); ?>" alt="" width="38" height="52" decoding="async">
			<span class="wordmark-text">
				<span><?php bloginfo( 'name' ); ?></span>
				<small>Gold and diamonds, Thrissur</small>
			</span>
		</a>
		<?php if ( $store ) : ?>
			<div class="head-actions">
				<a class="head-account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"<?php echo $aria( is_account_page() ); ?>>Account</a>
				<a class="head-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>"<?php echo $aria( is_cart() ); ?>>
					<span>Cart</span>
					<?php if ( $cart_count ) : ?>
						<span class="cart-count"><span class="screen-reader-text">Items in cart: </span><?php echo esc_html( $cart_count ); ?></span>
					<?php endif; ?>
				</a>
			</div>
		<?php endif; ?>
	</div>
	<?php if ( $store ) : ?>
		<nav class="site-nav" aria-label="Main">
			<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"<?php echo $aria( is_shop() ); ?>>Shop all</a>
			<?php
			$nav_terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'orderby' => 'meta_value_num', 'meta_key' => 'order' ) );
			foreach ( is_wp_error( $nav_terms ) ? array() : $nav_terms as $nav_term ) {
				printf(
					'<a href="%s"%s>%s</a>',
					esc_url( get_term_link( $nav_term ) ),
					$aria( $here_cat === (int) $nav_term->term_id ), // Fixed attribute string.
					esc_html( $nav_term->name )
				);
			}
			?>
			<a class="nav-account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"<?php echo $aria( is_account_page() ); ?>>Account</a>
		</nav>
	<?php endif; ?>
</header>
<main id="main">
