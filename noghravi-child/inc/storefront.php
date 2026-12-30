<?php
defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/categories.php';

// Embedded WooCommerce lists have their own defaults, separate from the
// archive toolbar. Keep curated rows and explicitly ordered lists intact.
function ng_product_list_defaults( $attrs ) {
	if ( empty( $attrs['orderby'] ) || 'menu_order title' === $attrs['orderby'] ) {
		$attrs['orderby'] = 'date';
		$attrs['order']   = 'DESC';
	}
	return $attrs;
}
add_filter( 'shortcode_atts_products', 'ng_product_list_defaults' );
add_filter( 'shortcode_atts_product_category', 'ng_product_list_defaults' );

// Keep WooCommerce's recommendation pool, but show its newest items first.
function ng_recommendation_order( $orderby ) {
	return 'rand' === $orderby ? 'date' : $orderby;
}
add_filter( 'woocommerce_upsells_orderby', 'ng_recommendation_order' );
add_filter( 'woocommerce_cross_sells_orderby', 'ng_recommendation_order' );
add_filter( 'woocommerce_output_related_products_args', static function ( $args ) {
	$args['orderby'] = ng_recommendation_order( $args['orderby'] ?? 'rand' );
	return $args;
} );

// Keep native Flickity's first tile at the RTL start, including fractional widths.
add_filter( 'do_shortcode_tag', function ( $output, $tag, $attrs ) {
	if ( ! in_array( $tag, array( 'ux_products', 'ux_banner' ), true ) || empty( $attrs['class'] ) ) {
		return $output;
	}
	$classes = explode( ' ', $attrs['class'] );
	if ( 'ux_products' === $tag && is_rtl() && in_array( 'ng-product-list', $classes, true ) ) {
		$html = new WP_HTML_Tag_Processor( $output );
		if ( $html->next_tag( array( 'class_name' => 'ng-product-list' ) ) ) {
			$options = json_decode( (string) $html->get_attribute( 'data-flickity-options' ), true );
			if ( ! empty( $options['rightToLeft'] ) ) {
				$options['cellAlign'] = 'right';
				$html->set_attribute( 'data-flickity-options', wp_json_encode( $options ) );
			}
		}
		return $html->get_updated_html();
	}
	if ( 'ux_banner' === $tag && in_array( 'ng-hero-slide', $classes, true ) ) {
		$html = new WP_HTML_Tag_Processor( $output );
		if ( $html->next_tag( array( 'tag_name' => 'img', 'class_name' => 'bg' ) ) ) {
			$html->remove_attribute( 'fetchpriority' );
			$html->set_attribute( 'loading', 'lazy' );
		}
		return $html->get_updated_html();
	}
	return $output;
}, 10, 3 );

add_action( 'after_setup_theme', function () {
	register_nav_menus( array(
		'ng-categories' => 'نقراوی • دسته‌بندی محصولات',
		'ng-shop'       => 'نقراوی • فروشگاه در پابرگ',
		'ng-groups'     => 'نقراوی • کالکشن‌ها در پابرگ',
		'ng-guide'      => 'نقراوی • راهنمای خرید در پابرگ',
	) );
	if ( class_exists( 'WooCommerce' ) ) {
		require_once __DIR__ . '/commerce.php';
		require_once __DIR__ . '/product-share.php';
		require_once __DIR__ . '/footer.php';
		require_once __DIR__ . '/account.php';
		require_once __DIR__ . '/identity.php';
	}
}, 30 );

add_action( 'customize_register', function ( $customizer ) {
	$customizer->add_section( 'ng_store', array( 'title' => 'فروشگاه نقراوی', 'priority' => 28 ) );
	foreach ( array(
		'support'     => 'نشانی پشتیبانی در بله (https://ble.ir/…)',
		'collections' => 'نشانی کالکشن‌ها',
		'gifts'       => 'نشانی راهنمای هدیه',
		'logo'        => 'نشانی تصویر نشان تجاری',
	) as $key => $label ) {
		$customizer->add_setting( 'ng_' . $key, array( 'sanitize_callback' => 'esc_url_raw' ) );
		$customizer->add_control( 'ng_' . $key, array( 'section' => 'ng_store', 'label' => $label, 'type' => 'url' ) );
	}
	foreach ( array( 'parent_header' => 'استفاده از سربرگ اصلی فلتسام', 'parent_footer' => 'فقط پابرگ اصلی فلتسام' ) as $key => $label ) {
		$customizer->add_setting( 'ng_' . $key, array( 'default' => false, 'sanitize_callback' => 'wp_validate_boolean' ) );
		$customizer->add_control( 'ng_' . $key, array( 'section' => 'ng_store', 'label' => $label, 'type' => 'checkbox' ) );
	}
} );

function ng_custom_header() {
	return class_exists( 'WooCommerce' ) && ! get_theme_mod( 'ng_parent_header' );
}

function ng_auth_screen() {
	return function_exists( 'ng_account_standalone_auth' ) && ng_account_standalone_auth();
}

function ng_is_bale_support_url( $url ) {
	return is_string( $url ) && preg_match( '~^https://ble\.ir/[a-z0-9_]+/?$~iD', $url );
}

add_filter( 'customize_validate_ng_support', static function ( $validity, $url ) {
	if ( '' !== $url && ! ng_is_bale_support_url( $url ) ) {
		$validity->add( 'ng_bale_url', 'نشانی بله را مانند https://ble.ir/noghravi_support وارد کنید یا برای استفاده از نشانی پیش‌فرض، کادر را خالی بگذارید.' );
	}
	return $validity;
}, 10, 2 );

function ng_support_url() {
	// Ignore pre-migration Telegram settings without changing saved options.
	$url = get_theme_mod( 'ng_support' );
	return ng_is_bale_support_url( $url ) ? $url : 'https://ble.ir/noghravi_support';
}

function ng_wishlist_url() {
	if ( function_exists( 'YITH_WCWL' ) && is_callable( array( YITH_WCWL(), 'get_wishlist_url' ) ) ) {
		return (string) YITH_WCWL()->get_wishlist_url();
	}
	return '';
}

function ng_logo() {
	$url = get_theme_mod( 'ng_logo' ) ?: get_stylesheet_directory_uri() . '/assets/ng/wordmark.svg';
	return '<img class="ng-logo" src="' . esc_url( $url ) . '" width="122" height="60" alt="نقراوی">';
}

function ng_store_links() {
	$shop = wc_get_page_permalink( 'shop' );
	return array(
		'shop' => array( 'همه محصولات', 'فروشگاه', $shop, 'shop' ),
		'new'  => array( 'جدیدترین‌ها', 'جدیدترین‌ها', add_query_arg( 'orderby', 'date', $shop ), 'spark' ),
		'best' => array( 'پرفروش‌ها', 'پرفروش‌ها', add_query_arg( 'orderby', 'popularity', $shop ), 'fire' ),
		'sets' => array( 'کالکشن‌ها', 'کالکشن‌ها', get_theme_mod( 'ng_collections' ) ?: home_url( '/#ng-collections' ), 'gem' ),
		'gift' => array( 'راهنمای هدیه', 'هدیه', get_theme_mod( 'ng_gifts' ) ?: home_url( '/#ng-gifts' ), 'gift' ),
	);
}

function ng_digits( $text ) {
	return strtr( (string) $text, array( '۰','۱','۲','۳','۴','۵','۶','۷','۸','۹' ) );
}

function ng_cart_count() {
	$count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
	return '<b class="ng-count ng-cart-count" aria-live="polite">' . ( $count ? esc_html( ng_digits( $count ) ) : '' ) . '</b>';
}

add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
	if ( ng_custom_header() ) {
		$fragments['b.ng-cart-count'] = ng_cart_count();
	}
	return $fragments;
} );

// Use the original font selection for text. Only the numeral glyphs need
// the Persian variant. Never interpolate an arbitrary saved option into CSS.
function ng_text_face() {
	$key = Flatsome_Child_Options::get_option( 'font', 'typography' );
	if ( ! is_string( $key ) || ! isset( Flatsome_Child_Options::instance()->fonts[ $key ] ) ) {
		return '';
	}
	$aliases = array(
		'iransans-dn'             => 'iransansdn',
		'iransans-farsi-numbers'  => 'iransans',
		'iranyekan-farsi-numbers' => 'iranyekan',
		'dana-fa'                 => 'dana',
	);
	return $aliases[ $key ] ?? $key;
}

add_filter( 'body_class', function ( $classes ) {
	$classes[] = 'ng-site';
	$classes[] = ng_text_face() ? 'ng-local-font' : 'ng-vazir';
	if ( ng_custom_header() && ! ng_auth_screen() ) {
		$classes[] = 'ng-chrome';
	}
	if ( ng_auth_screen() ) {
		$classes[] = 'ng-guest-account';
	}
	return $classes;
} );

add_action( 'wp_enqueue_scripts', function () {
	$version = wp_get_theme()->get( 'Version' );
	$base    = get_stylesheet_directory_uri() . '/assets/ng/';
	foreach ( array( 'store', 'home', 'commerce', 'account' ) as $file ) {
		wp_enqueue_style( 'ng-' . $file, $base . $file . '.css', array( 'flatsome-main' ), $version );
		if ( file_exists( __DIR__ . '/../assets/ng/' . $file . '.js' ) ) {
			wp_enqueue_script( 'ng-' . $file, $base . $file . '.js', array( 'jquery' ), $version, true );
		}
	}
	$face = ng_text_face();
	if ( function_exists( 'wc_get_price_thousand_separator' ) && 0 === strpos( get_locale(), 'fa' ) ) {
		wp_localize_script( 'ng-store', 'ngPriceFormat', array(
			'group'   => wc_get_price_thousand_separator(),
			'decimal' => wc_get_price_decimal_separator(),
			'places'  => (string) wc_get_price_decimals(),
		) );
	}
	if ( $face ) {
		wp_add_inline_style( 'ng-store', '.ng-site{--ng-text-face:' . $face . ';}' );
	}
	if ( ng_custom_header() && ! ng_auth_screen() ) {
		wp_enqueue_script( 'wc-cart-fragments' );
		if ( ng_wishlist_url() && has_action( 'wp_ajax_flatsome_update_wishlist_count' ) ) {
			wp_localize_script( 'ng-store', 'ngWishlist', array(
				'url' => admin_url( 'admin-ajax.php?action=flatsome_update_wishlist_count', 'relative' ),
			) );
		}
	}
	if ( is_front_page() || is_page() ) {
		$icons = array();
		foreach ( array( 'spark', 'gem', 'fire', 'truck', 'gift', 'headset' ) as $icon ) {
			$icons[ $icon ] = ng_icon( $icon );
		}
		wp_localize_script( 'ng-store', 'ngOrnaments', $icons );
	}
}, 180 );

add_action( 'flatsome_after_header', function () {
	if ( ! ng_custom_header() || ng_auth_screen() ) {
		return;
	}
	if ( is_front_page() ) {
		$links = ng_store_links();
		echo '<nav class="ng-shortcuts" aria-label="دسترسی سریع">';
		foreach ( array( 'shop', 'sets', 'best', 'gift' ) as $key ) {
			$link = $links[ $key ];
			echo '<a href="' . esc_url( $link[2] ) . '">' . ng_icon( $link[3] ) . esc_html( $link[1] ) . '</a>';
		}
		echo '</nav>';
	}
} );

add_action( 'flatsome_footer', function () {
	if ( ! class_exists( 'WooCommerce' ) || ng_auth_screen() ) {
		return;
	}
	if ( ng_custom_header() && ! is_product() && ! is_checkout() ) {
		get_template_part( 'template-parts/ng-dock' );
	}
}, 5 );
