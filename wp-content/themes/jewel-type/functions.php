<?php
defined( 'ABSPATH' ) || exit;

// Product cards are 4:5 portrait, so make the card image that shape instead of a square.
add_filter(
	'woocommerce_get_image_size_thumbnail',
	function () {
		return array( 'width' => 640, 'height' => 800, 'crop' => 1 );
	}
);

// Browser tab icon: the logo mark, centred on a square.
add_action(
	'wp_head',
	function () {
		$icon = esc_url( get_theme_file_uri( 'assets/icon.png' ) );
		echo '<link rel="icon" type="image/png" sizes="256x256" href="' . $icon . '">' . "\n";
		echo '<link rel="apple-touch-icon" href="' . $icon . '">' . "\n";
	},
	2
);

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		// Larger product images, so cards stay sharp on big and high-density screens.
		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width'         => 640,
				'single_image_width'            => 1000,
				'gallery_thumbnail_image_width' => 240,
			)
		);
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'jewel-type', get_stylesheet_uri(), array(), filemtime( get_stylesheet_directory() . '/style.css' ) );
	}
);

// The theme styles the whole store itself.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
add_action( 'woocommerce_before_main_content', function () { echo '<div class="wrap">'; }, 10 );
add_action( 'woocommerce_after_main_content', function () { echo '</div>'; }, 10 );
add_filter(
	'woocommerce_output_related_products_args',
	function ( $args ) {
		return array_merge( $args, array( 'posts_per_page' => 4, 'columns' => 4 ) );
	}
);

/**
 * A designed photo area. Add assets/photos/{slot}.webp, .jpg or .png to fill it.
 */
function jewel_photo( $slot, $alt, $initial = false ) {
	foreach ( array( 'webp', 'jpg', 'png' ) as $ext ) {
		$file = "/assets/photos/$slot.$ext";
		if ( file_exists( get_stylesheet_directory() . $file ) ) {
			// Dimensions reserve the space before the file arrives, so the page does not jump.
			$path = get_stylesheet_directory() . $file;
			$size = wp_getimagesize( $path );
			printf(
				'<figure class="photo"><img src="%s" alt="%s" width="%d" height="%d" decoding="async" %s></figure>',
				esc_url( add_query_arg( 'v', filemtime( $path ), get_stylesheet_directory_uri() . $file ) ),
				esc_attr( $alt ),
				(int) ( $size[0] ?? 0 ),
				(int) ( $size[1] ?? 0 ),
				'hero-model' === $slot ? 'fetchpriority="high"' : 'loading="lazy"' // Fixed strings only.
			);
			return;
		}
	}
	if ( $initial ) {
		printf( '<figure class="photo monogram" aria-hidden="true"><span>%s</span></figure>', esc_html( mb_substr( $alt, 0, 1 ) ) );
		return;
	}
	printf( '<figure class="photo is-empty"><span>Photo: %s</span></figure>', esc_html( $alt ) );
}

// No product reviews on one-off pieces.
add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		unset( $tabs['reviews'] );
		return $tabs;
	},
	99
);

// Cart thumbnails match the shop cards when a piece has no photo.
add_filter(
	'woocommerce_cart_item_thumbnail',
	function ( $html, $item ) {
		return jewel_media( $item['data'] );
	},
	10,
	2
);

function jewel_mark() {
	return '<svg viewBox="0 0 30 24" fill="none" stroke="currentColor" stroke-width=".7" stroke-linejoin="round" aria-hidden="true"><path d="M7 2h16l6 7-14 13L1 9zM1 9h28M7 2l4 7 4 13 4-13 4-7M11 9l4-7 4 7"/></svg>';
}

/** Photo, or a quiet placeholder that says the photograph is still to come. */
function jewel_media( $product, $size = 'woocommerce_thumbnail' ) {
	if ( $product->get_image_id() ) {
		return '<div class="piece-media">' . $product->get_image( $size ) . '</div>';
	}
	return '<div class="piece-media" aria-hidden="true"><div class="piece-blank">' . jewel_mark() . '<span>Photograph to follow</span></div></div>';
}

// Own gallery: up to six images and one video.
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_images', 20 );
add_action(
	'woocommerce_before_single_product_summary',
	function () {
		global $product;
		echo '<div class="gallery">' . jewel_media( $product, 'large' );
		foreach ( array_slice( $product->get_gallery_image_ids(), 0, 5 ) as $id ) {
			echo '<div class="piece-media">' . wp_get_attachment_image( $id, 'large' ) . '</div>';
		}
		$video = $product->get_meta( '_jewel_video_url' );
		if ( $video ) {
			printf( '<video controls preload="metadata" playsinline src="%s"></video>', esc_url( $video ) );
		}
		echo '</div>';
	},
	20
);

/** A select box for the shop filter form. */
function jewel_filter_select( $name, $label, $options ) {
	$current = sanitize_text_field( wp_unslash( $_GET[ $name ] ?? '' ) );
	printf( '<div><label for="%1$s">%2$s</label><select id="%1$s" name="%1$s"><option value="">Any</option>', esc_attr( $name ), esc_html( $label ) );
	foreach ( $options as $value => $text ) {
		printf( '<option value="%s"%s>%s</option>', esc_attr( $value ), selected( $current, (string) $value, false ), esc_html( $text ) );
	}
	echo '</select></div>';
}

function jewel_term_options( $taxonomy ) {
	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true ) );
	return is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name', 'slug' );
}

// Leave empty filter fields out of the address bar.
add_action(
	'wp_footer',
	function () {
		?>
		<script>
		document.querySelector('form.filters')?.addEventListener('formdata', (e) => {
			const empty = [...e.formData].filter(([, value]) => value === '').map(([key]) => key);
			empty.forEach((key) => e.formData.delete(key));
		});
		</script>
		<?php
	}
);

// Load the two Latin font files early, so headings do not change shape after the page appears.
add_action(
	'wp_head',
	function () {
		foreach ( array( 'gilda-latin', 'dmsans-latin' ) as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( get_stylesheet_directory_uri() . "/assets/fonts/$font.woff2" ) );
		}
	},
	1
);

// Product page: drop stock-keeping clutter and speak about one-off pieces plainly.
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
add_filter(
	'woocommerce_get_availability_text',
	function ( $text, $product ) {
		if ( ! $product->is_in_stock() ) {
			return 'Sold';
		}
		return 1 === (int) $product->get_stock_quantity() ? 'One piece available' : $text;
	},
	10,
	2
);
add_filter( 'woocommerce_product_related_products_heading', function () { return 'You may also like'; } );

// Shop: result count and sorting share one row.
add_action( 'woocommerce_before_shop_loop', function () { echo '<div class="shop-tools">'; }, 15 );
add_action( 'woocommerce_before_shop_loop', function () { echo '</div>'; }, 35 );
