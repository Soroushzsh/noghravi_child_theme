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

function ng_storefront_enqueue_asset( $type, $file ) {
	$version = wp_get_theme()->get( 'Version' );
	$base    = get_stylesheet_directory_uri() . '/assets/ng/';
	if ( 'style' === $type ) {
		wp_enqueue_style( 'ng-' . $file, $base . $file . '.css', array( 'flatsome-main' ), $version );
	} else {
		wp_enqueue_script( 'ng-' . $file, $base . $file . '.js', array( 'jquery' ), $version, true );
	}
}

function ng_storefront_asset_queued( $type, $file ) {
	$handle = 'ng-' . $file;
	return 'style' === $type
		? wp_style_is( $handle ) || wp_style_is( $handle, 'done' )
		: wp_script_is( $handle ) || wp_script_is( $handle, 'done' );
}

function ng_storefront_home_assets() {
	if ( ng_storefront_asset_queued( 'style', 'home' ) ) {
		return;
	}
	ng_storefront_enqueue_asset( 'style', 'home' );
	$icons = array();
	foreach ( array( 'spark', 'gem', 'fire', 'truck', 'gift', 'headset' ) as $icon ) {
		$icons[ $icon ] = ng_icon( $icon );
	}
	wp_localize_script( 'ng-store', 'ngOrnaments', $icons );
}

function ng_storefront_has_class( $html, $class ) {
	if ( ! is_string( $html ) || false === strpos( $html, $class ) ) {
		return false;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	return $tags->next_tag( array( 'class_name' => $class ) );
}

function ng_storefront_has_home_source( $content ) {
	if ( false === strpos( $content, 'ng-home' ) ) {
		return false;
	}
	// The shipped Builder layout starts with a section. Find it before wp_head
	// without running any shortcode or looking up referenced UX Blocks.
	preg_match_all( '~(?<!\[)\[section\s+([^\]]*)\]~', $content, $sections );
	foreach ( $sections[1] as $section ) {
		$attrs = shortcode_parse_atts( $section );
		if ( in_array( 'ng-home', preg_split( '/\s+/', $attrs['class'] ?? '' ), true ) ) {
			return true;
		}
	}
	return ng_storefront_has_class( $content, 'ng-home' );
}

add_action( 'wp_enqueue_scripts', function () {
	ng_storefront_enqueue_asset( 'style', 'store' );
	ng_storefront_enqueue_asset( 'script', 'store' );

	$content = get_queried_object()->post_content ?? '';
	$shop    = function_exists( 'is_shop' ) && is_shop();
	$preview = is_customize_preview() || is_preview()
		|| isset( $_GET['uxb_iframe'] ) || isset( $_GET['uxb_mode'] ) || isset( $_GET['uxb_preview'] )
		|| ( function_exists( 'ux_builder_is_active' ) && ux_builder_is_active() );
	if ( $preview || ng_storefront_has_home_source( $content )
		|| ( $shop && ng_storefront_has_home_source( (string) get_theme_mod( 'html_shop_page_content', '' ) ) ) ) {
		ng_storefront_home_assets();
	}

	// Also styles ordinary WP comments, pagination, and cards outside WC routes.
	ng_storefront_enqueue_asset( 'style', 'commerce' );
	$account  = function_exists( 'is_account_page' ) && is_account_page();
	$wish_id  = defined( 'YITH_WCWL' ) || function_exists( 'YITH_WCWL' )
		? (int) get_option( 'yith_wcwl_wishlist_page_id' ) : 0;
	$wishlist = ( $wish_id > 0 && is_page( $wish_id ) )
		|| ( false !== strpos( $content, '[yith_wcwl_wishlist' ) && has_shortcode( $content, 'yith_wcwl_wishlist' ) );
	if ( $preview || $account || $wishlist ) {
		ng_storefront_enqueue_asset( 'style', 'account' );
	}
	if ( $preview || ( $account && is_user_logged_in() ) ) {
		ng_storefront_enqueue_asset( 'script', 'account' );
	}
	if ( $preview || $wishlist || $shop || ( function_exists( 'ng_commerce_is_catalog' ) && ng_commerce_is_catalog() )
		|| ( function_exists( 'is_product' ) && is_product() ) ) {
		ng_storefront_enqueue_asset( 'script', 'commerce' );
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
}, 180 );

// Nested UX Blocks, widgets and dynamic content may not be visible in the
// queried post. Observe their output without rendering it twice or changing it.
function ng_storefront_can_enqueue_rendered_assets() {
	return did_action( 'wp_enqueue_scripts' ) && ! did_action( 'wp_print_footer_scripts' ) && wp_script_is( 'ng-store' );
}

function ng_storefront_rendered_assets( $html ) {
	if ( ! is_string( $html ) || '' === $html ) {
		return $html;
	}
	$home      = false !== strpos( $html, 'ng-home' );
	$wishlist  = false !== strpos( $html, 'wishlist_table' );
	$account   = false !== strpos( $html, 'ng-ac' );
	$quickview = false !== strpos( $html, 'quick-view' );
	if ( ! ( $home || $wishlist || $account || $quickview ) || ! ng_storefront_can_enqueue_rendered_assets() ) {
		return $html;
	}
	if ( $home && ! ng_storefront_asset_queued( 'style', 'home' ) && ng_storefront_has_class( $html, 'ng-home' ) ) {
		ng_storefront_home_assets();
	}
	$account_style   = ( $wishlist || $account ) && ! ng_storefront_asset_queued( 'style', 'account' );
	$commerce_script = ( $wishlist || $quickview ) && ! ng_storefront_asset_queued( 'script', 'commerce' );
	if ( $wishlist && ( $account_style || $commerce_script ) && ng_storefront_has_class( $html, 'wishlist_table' ) ) {
		if ( $account_style ) {
			ng_storefront_enqueue_asset( 'style', 'account' );
			$account_style = false;
		}
		if ( $commerce_script ) {
			ng_storefront_enqueue_asset( 'script', 'commerce' );
			$commerce_script = false;
		}
	}
	$account_script = $account && ! ng_storefront_asset_queued( 'script', 'account' ) && ng_storefront_has_class( $html, 'ng-ac-navigation' );
	if ( $account && ( $account_style || $account_script )
		&& ( ng_storefront_has_class( $html, 'ng-ac' ) || ng_storefront_has_class( $html, 'ng-ac-auth-scene' ) ) ) {
		if ( $account_style ) {
			ng_storefront_enqueue_asset( 'style', 'account' );
		}
		if ( $account_script ) {
			ng_storefront_enqueue_asset( 'script', 'account' );
		}
	}
	if ( $quickview && $commerce_script && ng_storefront_has_class( $html, 'quick-view' ) ) {
		ng_storefront_enqueue_asset( 'script', 'commerce' );
	}
	return $html;
}
foreach ( array( 'do_shortcode_tag', 'render_block', 'the_content', 'widget_text_content', 'widget_custom_html_content' ) as $hook ) {
	add_filter( $hook, 'ng_storefront_rendered_assets', 99 );
}

// Native product loops (e.g. classic cart cross-sells) can emit Quick View
// outside the content filters, without making every cart load the script.
add_action( 'woocommerce_before_shop_loop_item', function () {
	if ( ng_storefront_can_enqueue_rendered_assets() && ! ng_storefront_asset_queued( 'script', 'commerce' ) ) {
		ng_storefront_enqueue_asset( 'script', 'commerce' );
	}
} );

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
