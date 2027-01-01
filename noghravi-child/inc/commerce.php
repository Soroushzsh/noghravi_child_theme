<?php
/**
 * Noghravi commerce presentation on the native Flatsome/WooCommerce templates.
 */

defined( 'ABSPATH' ) || exit;

// Name the main landmark of the full-width Builder storefront without changing
// the saved page, duplicate headings on other templates or campaign copy.
add_filter( 'the_content', static function ( $content ) {
	if ( false === strpos( $content, 'ng-home' ) || ! is_front_page()
		|| ! is_main_query() || ! in_the_loop() || ! is_page_template( 'page-blank.php' )
		|| is_admin() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
		|| ( function_exists( 'ux_builder_is_active' ) && ux_builder_is_active() )
		|| preg_match( '/<h1(?:\s|>)/i', $content ) ) {
		return $content;
	}
	$name = trim( get_bloginfo( 'name' ) );
	if ( '' === $name || ! ng_storefront_has_class( $content, 'ng-home' ) ) {
		return $content;
	}
	return '<h1 class="screen-reader-text">' . esc_html( $name ) . '</h1>' . $content;
}, 25 );

// Each viewport has its own Builder slider. Keep the hidden row lazy: priority
// is a hint for the first image once the browser actually selects that row.
add_filter( 'do_shortcode_tag', static function ( $html, $tag, $attrs ) {
	if ( 'ux_slider' !== $tag || empty( $attrs['class'] )
		|| ! in_array( 'ng-hero-slider', preg_split( '/\s+/', $attrs['class'] ), true ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	if ( $tags->next_tag( array( 'tag_name' => 'img', 'class_name' => 'bg' ) )
		&& 'lazy' === $tags->get_attribute( 'loading' ) && ! $tags->get_attribute( 'fetchpriority' ) ) {
		$tags->set_attribute( 'fetchpriority', 'high' );
	}
	return $tags->get_updated_html();
}, 15, 3 );

add_action( 'wp_enqueue_scripts', static function () {
	if ( ng_commerce_is_catalog() ) {
		$base    = get_stylesheet_directory_uri() . '/assets/ng/filters.';
		$version = wp_get_theme()->get( 'Version' );
		wp_enqueue_style( 'ng-filters', $base . 'css', array( 'ng-commerce' ), $version );
		wp_enqueue_script( 'ng-filters', $base . 'js', array( 'ng-commerce' ), $version, true );
	}
	if ( is_checkout() && ! is_wc_endpoint_url() && ! has_block( 'woocommerce/checkout', get_queried_object_id() )
		&& 0 === strpos( get_locale(), 'fa' ) ) {
		wp_enqueue_script( 'ng-checkout', get_stylesheet_directory_uri() . '/assets/ng/checkout.js',
			array( 'wc-checkout' ), wp_get_theme()->get( 'Version' ), true );
	}
	if ( is_cart() ) {
		wp_enqueue_style( 'ng-empty-cart', get_stylesheet_directory_uri() . '/assets/ng/empty-cart.css',
			array( 'ng-commerce' ), wp_get_theme()->get( 'Version' ) );
		// Classic templates already use cart fragments. Only the interactive
		// block has separate React state and independently rendered totals.
		if ( has_block( 'woocommerce/cart', get_queried_object_id() ) ) {
			$deps = array( 'wp-data', 'jquery' );
			foreach ( array( 'wc-blocks-data-store', 'wc-blocks-checkout' ) as $handle ) {
				if ( wp_script_is( $handle, 'registered' ) ) {
					$deps[] = $handle;
				}
			}
			wp_enqueue_script( 'ng-cart-block', get_stylesheet_directory_uri() . '/assets/ng/cart-block.js',
				$deps, wp_get_theme()->get( 'Version' ), true );
			wp_localize_script( 'ng-cart-block', 'ngCartDisplay', array(
				'includingTax' => WC()->cart && WC()->cart->display_prices_including_tax() ? 'yes' : 'no',
			) );
		}
	}
}, 210 );

// Woo's default empty-cart block can contain a literal English heading
// saved at site creation. Leave custom titles and the saved page untouched.
add_filter( 'render_block_woocommerce/empty-cart-block', static function ( $html ) {
	if ( is_admin() || ! is_cart() || 0 !== strpos( get_locale(), 'fa' ) ) {
		return $html;
	}
	return preg_replace( '~(<h[1-6]\b[^>]*>)\s*Your cart is (?:currently )?empty[.!]?\s*(</h[1-6]>)~i',
		'$1سبد خرید شما خالی است$2', $html, 1 );
} );

// Keep Woo's stored currency settings, raw numbers, decimal precision and APIs.
// Only change grouping in the HTML generated for the Persian storefront.
add_action( 'template_redirect', static function () {
	if ( is_feed() || is_admin() || 0 !== strpos( get_locale(), 'fa' ) ) {
		return;
	}
	add_filter( 'wc_price_args', 'ng_display_price_groups', 99 );
	if ( is_search() && 'product' === get_query_var( 'post_type' ) ) {
		add_filter( 'gettext_flatsome', 'ng_search_result_label', 20, 2 );
	}
} );

function ng_search_result_label( $translated, $source ) {
	// Respect a translation supplied by the site or a later parent release.
	if ( $translated !== $source ) {
		return $translated;
	}
	$labels = array(
		'Pages found' => 'برگه‌های یافت‌شده',
		'Posts found' => 'نوشته‌های یافت‌شده',
	);
	return $labels[ $source ] ?? $translated;
}

// The parent hides its H1 when the merchant selects breadcrumbs only.
// Retain the chosen layout and provide the page name to screen readers.
add_action( 'flatsome_category_title', static function () {
	if ( ! ng_commerce_is_catalog() || get_theme_mod( 'category_show_title', 0 )
		|| ( is_shop() && get_theme_mod( 'html_shop_page_content', '' ) )
		|| false === has_action( 'flatsome_category_title', 'flatsome_category_title' ) ) {
		return;
	}
	$title = trim( wp_strip_all_tags( woocommerce_page_title( false ) ) );
	if ( '' !== $title ) {
		echo '<h1 class="screen-reader-text">' . esc_html( $title ) . '</h1>';
	}
}, 2 );

function ng_display_price_groups( $args ) {
	if ( empty( $args['in_span'] ) || ! isset( $args['decimal_separator'], $args['thousand_separator'] ) ) {
		return $args;
	}
	$separator = html_entity_decode( (string) $args['thousand_separator'], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( preg_match( '/^[\s\p{Z}\p{Cf}]*[,،٬][\s\p{Z}\p{Cf}]*$/uD', $separator )
		&& '٬' !== $args['decimal_separator'] && $args['decimal_separator'] !== $args['thousand_separator'] ) {
		$args['thousand_separator'] = '٬';
	}
	return $args;
}

// This filter runs during the add request, before is_product() is available.
// Mark only Woo's own success action. The form field distinguishes the
// Quick View origin from other catalog adds; it is never proof of success.
add_filter( 'wc_add_to_cart_message_html', static function ( $message ) {
	if ( ! is_string( $message ) || '' === $message ) {
		return $message;
	}
	$quick_view = isset( $_POST['ng_quick_view'] ) && '1' === $_POST['ng_quick_view'];
	$notice = new WP_HTML_Tag_Processor( $message );
	if ( $notice->next_tag( array( 'tag_name' => 'a', 'class_name' => 'wc-forward' ) ) ) {
		$notice->add_class( 'ng-cart-success-link' );
		if ( $quick_view ) {
			$notice->add_class( 'ng-quick-view-success-link' );
		}
		return $notice->get_updated_html();
	}

	// Fill in the missing action only for a plain Woo success message. Leave
	// custom markup/actions and Woo's redirect-to-cart behavior untouched.
	if ( ! $quick_view || 'yes' === get_option( 'woocommerce_cart_redirect_after_add' )
		|| trim( $message ) !== wp_strip_all_tags( $message )
		|| ! preg_match( '/[^\s\p{Z}]/u', html_entity_decode( $message, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) ) {
		return $message;
	}

	$cart_url = wc_get_cart_url();
	// Use the same strict URL policy as the store's wishlist links.
	if ( ! ng_is_same_origin_share_url( $cart_url ) ) {
		return $message;
	}
	$href = esc_url( $cart_url, array( 'http', 'https' ) );
	if ( '' === $href ) {
		return $message;
	}
	return $message . ' <a class="button wc-forward ng-cart-success-link ng-quick-view-success-link" href="' . $href . '">'
		. esc_html__( 'View cart', 'woocommerce' ) . '</a>';
}, 99 );

function ng_commerce_is_catalog() {
	return is_shop() || is_product_taxonomy()
		|| ( is_search() && 'product' === get_query_var( 'post_type' ) );
}

function ng_commerce_catalog_sidebar_template( $template ) {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'WC_DOING_AJAX' ) && WC_DOING_AJAX )
		|| ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_customize_preview()
		|| is_preview() || is_feed() || is_embed() || is_404()
		|| isset( $_GET['wc-ajax'] ) || isset( $_GET['uxb_iframe'] )
		|| isset( $_GET['uxb_mode'] ) || isset( $_GET['uxb_preview'] )
		|| ( function_exists( 'ux_builder_is_active' ) && ux_builder_is_active() )
		|| ! ( is_search() ? 'product' === get_query_var( 'post_type' ) : ( is_shop() || is_product_taxonomy() ) )
		|| ! is_string( $template )
		|| trailingslashit( wp_normalize_path( get_template_directory() ) ) . 'woocommerce/archive-product.php' !== wp_normalize_path( $template )
		|| ( is_shop() && ! is_search() && get_theme_mod( 'html_shop_page_content', '' ) ) ) {
		return $template;
	}
	add_filter( 'theme_mod_category_sidebar', 'ng_commerce_empty_catalog_sidebar', PHP_INT_MAX );
	return $template;
}
add_filter( 'template_include', 'ng_commerce_catalog_sidebar_template', PHP_INT_MAX );

function ng_commerce_empty_catalog_sidebar( $layout ) {
	global $wp_registered_sidebars;
	if ( ! in_array( $layout, array( 'left-sidebar', 'right-sidebar', 'off-canvas' ), true )
		|| wc_get_loop_prop( 'is_shortcode' )
		|| 'shop-sidebar' !== ( $wp_registered_sidebars['shop-sidebar']['id'] ?? null )
		|| false !== is_active_sidebar( 'shop-sidebar' ) ) {
		return $layout;
	}

	// Visibility filters can hide configured widgets on the current request.
	foreach ( array( get_option( 'sidebars_widgets', array() ), wp_get_sidebars_widgets() ) as $sidebars ) {
		if ( ! is_array( $sidebars )
			|| ( array_key_exists( 'shop-sidebar', $sidebars ) && array() !== $sidebars['shop-sidebar'] ) ) {
			return $layout;
		}
	}

	// Flatsome's default left layout has no named part: Woo falls back to category.php.
	$parent = trailingslashit( wp_normalize_path( get_template_directory() ) ) . 'woocommerce/';
	$path   = WC()->template_path();
	foreach ( array( $layout, 'none' ) as $name ) {
		$part = 'layouts/category-' . $name . '.php';
		$file = locate_template( array( $part, $path . $part ) );
		if ( ! $file && 'left-sidebar' === $name ) {
			$part = 'layouts/category.php';
			$file = locate_template( array( $part, $path . $part ) );
		}
		if ( $parent . $part !== wp_normalize_path( $file ) ) {
			return $layout;
		}
	}

	return 'none';
}

function ng_commerce_requested_orderby( $query ) {
	// Match WC_Query's precedence, reading the original query rather than its resolved sort.
	$orderby = wc_clean( isset( $_GET['orderby'] ) ? wp_unslash( $_GET['orderby'] ) : ( $query->query['orderby'] ?? '' ) );
	return is_array( $orderby ) ? ( $orderby[0] ?? '' ) : $orderby;
}

add_action( 'woocommerce_product_query', static function ( $query, $wc_query ) {
	if ( ! $query->is_main_query() || is_admin() || $query->is_feed()
		|| ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ng_commerce_requested_orderby( $query ) ) {
		return;
	}

	// Drop any lookup-table sort installed by the store default. An explicit
	// date sort also prevents WP from prepending search relevance.
	$wc_query->remove_ordering_args();
	$query->set( 'orderby', 'date ID' );
	$query->set( 'order', 'DESC' );
}, 10, 2 );

function ng_commerce_main_product() {
	global $product;

	return is_product() && $product instanceof WC_Product && $product->get_id() === get_queried_object_id()
		? $product : null;
}

function ng_commerce_configure() {
	if ( ng_commerce_is_catalog() ) {
		// Move Flatsome's native count and ordering into the catalog toolbar.
		remove_action( 'flatsome_category_title_alt', 'flatsome_woocommerce_result_count', 20 );
		remove_action( 'flatsome_category_title_alt', 'flatsome_woocommerce_catalog_ordering', 30 );
		add_action( 'woocommerce_before_shop_loop', 'ng_commerce_catalog_toolbar', 15 );
		add_action( 'woocommerce_no_products_found', 'ng_commerce_catalog_toolbar', 5 );
	}

	if ( is_product() ) {
		// Flatsome's sticky simple-product button renders a second native cart form.
		// Noghravi enhances the original form instead.
		add_filter( 'flatsome_sticky_add_to_cart_enabled', '__return_false', PHP_INT_MAX );

		$standard = ! flatsome_product_block( get_queried_object_id() );
		if ( $standard && 10 === has_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price' ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 10 );
			add_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_price', 26 );
		}

		if ( $standard && ! get_theme_mod( 'product_header' ) && 'gallery-wide' !== get_theme_mod( 'product_layout' ) ) {
			remove_action( 'woocommerce_single_product_summary', 'flatsome_woocommerce_product_breadcrumb', 0 );
			add_action( 'flatsome_before_product_page', 'ng_commerce_product_breadcrumb', 8 );
		}
	}
}
add_action( 'wp', 'ng_commerce_configure' );

// Scope the args filter to the native quantity call, not the entire product page.
add_action( 'woocommerce_before_add_to_cart_quantity', static function () {
	if ( ng_commerce_main_product() && ( doing_action( 'woocommerce_simple_add_to_cart' )
		|| doing_action( 'woocommerce_single_variation' ) ) ) {
		add_filter( 'woocommerce_quantity_input_args', 'ng_commerce_product_quantity_args', PHP_INT_MAX, 2 );
	}
}, PHP_INT_MAX );

add_action( 'woocommerce_after_add_to_cart_quantity', static function () {
	remove_filter( 'woocommerce_quantity_input_args', 'ng_commerce_product_quantity_args', PHP_INT_MAX );
}, PHP_INT_MIN );

function ng_commerce_product_quantity_args( $args, $product ) {
	if ( ! $product || $product !== ng_commerce_main_product() || 'quantity' !== $args['input_name']
		|| ! $product->is_type( array( 'simple', 'variable' ) ) ) {
		return $args;
	}
	remove_filter( 'woocommerce_quantity_input_args', 'ng_commerce_product_quantity_args', PHP_INT_MAX );

	// Reset even when the native template passes a previously submitted value.
	$min                 = $args['min_value'];
	$max                 = $args['max_value'];
	$args['input_value'] = $min > 0 ? $min : ( $max > 0 && $max < 1 ? $max : 1 );
	$args['classes']     = array_merge( (array) $args['classes'], array( 'ng-product-quantity' ) );
	add_filter( 'woocommerce_quantity_input_type', 'ng_commerce_product_quantity_type', PHP_INT_MAX );
	return $args;
}

function ng_commerce_product_quantity_type() {
	// WooCommerce supplies no product/args to this filter. Consume it once.
	remove_filter( 'woocommerce_quantity_input_type', 'ng_commerce_product_quantity_type', PHP_INT_MAX );
	return 'hidden';
}

function ng_commerce_body_classes( $classes ) {
	if ( ng_commerce_is_catalog() ) {
		$classes[] = 'ng-catalog';
	}
	return $classes;
}
add_filter( 'body_class', 'ng_commerce_body_classes' );

/**
 * Keep the archive path (including plain permalink routing) but restart on
 * page one. Search text, sort and existing native facets survive filter edits.
 */
function ng_commerce_catalog_toolbar() {
	if ( wc_get_loop_prop( 'is_shortcode' ) ) {
		return;
	}

	$url = get_post_type_archive_link( 'product' );
	if ( is_product_taxonomy() ) {
		$url = get_term_link( get_queried_object() );
	}
	if ( ! $url || is_wp_error( $url ) ) {
		return;
	}

	$args  = array();
	$query = wp_parse_url( $url, PHP_URL_QUERY );
	if ( is_string( $query ) ) {
		wp_parse_str( $query, $args );
	}
	// This is a read-only GET form. Do not copy action parameters or nonces.
	foreach ( $_GET as $key => $value ) {
		if ( is_string( $key ) && is_string( $value ) && (
			in_array( $key, array( 'rating_filter', 'lang' ), true )
			|| preg_match( '/^(?:filter_|query_type_)[a-z0-9_-]+$/D', $key )
		) ) {
			$args[ $key ] = sanitize_text_field( wp_unslash( $value ) );
		}
	}
	$orderby = ng_commerce_requested_orderby( $GLOBALS['wp_query'] );
	if ( is_string( $orderby ) && $orderby ) {
		$args['orderby'] = $orderby;
	}
	if ( is_search() ) {
		$args['s']         = get_search_query( false );
		$args['post_type'] = 'product';
	}

	$min    = ng_commerce_catalog_price( 'min_price' );
	$max    = ng_commerce_catalog_price( 'max_price' );
	$stock  = isset( $_GET['ng_stock'] ) && '1' === $_GET['ng_stock'];
	$active = '' !== $min || '' !== $max || $stock;
	$action = strtok( $url, '?#' );
	$clear  = add_query_arg( urlencode_deep( $args ), $action );
	$unit   = get_woocommerce_currency_symbol();
	?>
	<div class="ng-catalog-toolbar">
		<details class="ng-filters">
			<summary class="ng-filter-toggle<?php echo $active ? ' is-active' : ''; ?>">
				<span aria-hidden="true"><?php echo ng_icon( 'filter' ); // Trusted theme SVG. ?></span>
				<?php echo $active ? 'فیلترهای فعال' : 'فیلتر'; ?>
			</summary>
			<form class="ng-filter-form" method="get" action="<?php echo esc_url( $action ); ?>">
				<?php foreach ( $args as $name => $value ) : ?>
					<?php if ( is_scalar( $value ) ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
					<?php endif; ?>
				<?php endforeach; ?>
				<fieldset class="ng-price-filter" data-unit="<?php echo esc_attr( wp_strip_all_tags( $unit ) ); ?>">
					<legend>محدوده قیمت (<?php echo esc_html( $unit ); ?>)</legend>
					<label>از قیمت<input name="min_price" type="text" inputmode="decimal" maxlength="24" dir="ltr" value="<?php echo esc_attr( $min ); ?>"></label>
					<label>تا قیمت<input name="max_price" type="text" inputmode="decimal" maxlength="24" dir="ltr" value="<?php echo esc_attr( $max ); ?>"></label>
				</fieldset>
				<?php if ( function_exists( 'ng_store_ascii_digits' ) ) : ?>
					<label class="ng-stock-filter"><input type="checkbox" name="ng_stock" value="1" <?php checked( $stock ); ?>> فقط محصولات موجود</label>
				<?php endif; ?>
				<div class="ng-filter-actions">
					<button type="submit" class="button primary">نمایش محصولات</button>
					<?php if ( $active ) : ?>
						<a href="<?php echo esc_url( $clear ); ?>">حذف فیلترهای قیمت و موجودی</a>
					<?php endif; ?>
				</div>
			</form>
		</details>
		<?php
		if ( woocommerce_product_loop() ) {
			ng_commerce_catalog_ordering( $orderby );
			flatsome_woocommerce_result_count();
		} else {
			echo '<p class="woocommerce-result-count">۰ محصول</p>';
		}
		?>
	</div>
	<?php
}

function ng_commerce_catalog_ordering( $orderby ) {
	$is_search = wc_get_loop_prop( 'is_search' );
	$default   = static function () use ( $orderby ) {
		return is_string( $orderby ) && $orderby ? $orderby : 'date';
	};
	$options   = static function ( $options ) {
		// WooCommerce falls back to the first option for an empty orderby.
		$first = array_intersect_key( $options, array( 'date' => true ) );
		if ( is_search() ) {
			$first['relevance'] = __( 'Relevance', 'woocommerce' );

			// The native display check has run. Skip its hardcoded search
			// default while keeping relevance available as an explicit choice.
			wc_set_loop_prop( 'is_search', false );
		}
		return $first + $options;
	};

	// Limit the dropdown override to this native toolbar.
	add_filter( 'woocommerce_default_catalog_orderby', $default, PHP_INT_MAX );
	add_filter( 'woocommerce_catalog_orderby', $options, PHP_INT_MAX );
	try {
		flatsome_woocommerce_catalog_ordering();
	} finally {
		remove_filter( 'woocommerce_catalog_orderby', $options, PHP_INT_MAX );
		remove_filter( 'woocommerce_default_catalog_orderby', $default, PHP_INT_MAX );
		wc_set_loop_prop( 'is_search', $is_search );
	}
}

function ng_commerce_catalog_price( $key ) {
	$value = isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? trim( wp_unslash( $_GET[ $key ] ) ) : '';
	return strlen( $value ) <= 24 && preg_match( '/^(?:[0-9]+(?:\.[0-9]*)?|\.[0-9]+)$/D', $value ) ? $value : '';
}

function ng_commerce_product_breadcrumb() {
	echo '<div class="container ng-product-crumb">';
	flatsome_breadcrumb();
	echo '</div>';
}

function ng_commerce_product_heading() {
	if ( function_exists( 'ng_custom_header' ) && ! ng_custom_header() ) {
		return;
	}
	// A genuine link works from an external referral or with JavaScript disabled.
	$back  = get_post_type_archive_link( 'product' );
	$terms = get_the_terms( get_queried_object_id(), 'product_cat' );
	if ( is_array( $terms ) && $terms ) {
		$term_url = get_term_link( reset( $terms ) );
		if ( ! is_wp_error( $term_url ) ) {
			$back = $term_url;
		}
	}
	?>
	<div class="ng-product-subhead">
		<a href="<?php echo esc_url( $back ? $back : home_url( '/' ) ); ?>" class="ng-product-back" aria-label="بازگشت به فهرست محصولات">
			<span aria-hidden="true"><?php echo ng_icon( 'arrow' ); // Trusted theme SVG. ?></span>
		</a>
		<strong>مشخصات محصول</strong>
		<div class="ng-product-subhead-wishlist"></div>
		<a class="ng-product-basket" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
			<span><?php echo ng_icon( 'bag' ) . ng_cart_count(); ?></span>
			سبد خرید
		</a>
	</div>
	<?php
}
add_action( 'flatsome_before_product_page', 'ng_commerce_product_heading', 7 );

function ng_commerce_product_support() {
	if ( ! ng_commerce_main_product() || ! function_exists( 'ng_support_url' ) || ! ng_support_url() ) {
		return;
	}
	?>
	<a class="ng-product-support" href="<?php echo esc_url( ng_support_url() ); ?>">
		<?php echo ng_icon( 'headset' ); // Trusted theme SVG. ?>
		برای انتخاب به راهنمایی نیاز دارید؟
	</a>
	<?php
}
add_action( 'woocommerce_single_product_summary', 'ng_commerce_product_support', 55 );

/**
 * Standard layouts show the native attributes table in the summary, retaining
 * the native attribute hooks, formatting and custom plugin tabs.
 */
function ng_commerce_product_attributes() {
	global $ng_commerce_inline_attributes, $wp_filter;
	$product = ng_commerce_main_product();
	$hook    = $wp_filter['woocommerce_product_additional_information'] ?? null;
	// If another extension owns or augments the panel, leave it in place.
	if ( ! $product || flatsome_product_block( $product->get_id() ) || ! $hook instanceof WP_Hook
		|| 1 !== count( $hook->callbacks )
		|| array( 'wc_display_product_attributes' ) !== array_keys( $hook->callbacks[10] ?? array() ) ) {
		return;
	}

	ob_start();
	wc_display_product_attributes( $product );
	$markup = trim( ob_get_clean() );
	if ( '' !== $markup ) {
		$ng_commerce_inline_attributes = $product->get_id();
		echo '<div class="ng-product-specs">' . $markup . '</div>'; // Native WooCommerce template output.
	}
}
add_action( 'woocommerce_single_product_summary', 'ng_commerce_product_attributes', 24 );

function ng_commerce_remove_duplicate_attributes( $tabs ) {
	global $product, $ng_commerce_inline_attributes;
	if ( $product instanceof WC_Product && $product->get_id() === $ng_commerce_inline_attributes
		&& isset( $tabs['additional_information']['callback'] )
		&& 'woocommerce_product_additional_information_tab' === $tabs['additional_information']['callback'] ) {
		unset( $tabs['additional_information'] );
	}
	return $tabs;
}
add_filter( 'woocommerce_product_tabs', 'ng_commerce_remove_duplicate_attributes', 99 );

function ng_commerce_product_buy_bar() {
	$product = ng_commerce_main_product();
	if ( ! $product || ! $product->is_type( array( 'simple', 'variable' ) ) || ! $product->is_purchasable()
		|| ! $product->is_in_stock() || post_password_required() ) {
		return;
	}
	?>
	<aside class="ng-mobile-buy" aria-label="خرید محصول" data-type="<?php echo esc_attr( $product->get_type() ); ?>" hidden>
		<button type="button" class="button primary ng-mobile-buy-button">
			<span aria-hidden="true"><?php echo ng_icon( 'bag' ); // Trusted theme SVG. ?></span>
			<span class="ng-mobile-buy-label"><?php echo $product->is_type( 'variable' ) ? 'انتخاب گزینه‌ها' : 'گزینه‌های خرید'; ?></span>
		</button>
		<div class="ng-mobile-buy-price">
			<span class="ng-mobile-buy-base"><?php echo $product->get_price_html(); // WooCommerce product price output. ?></span>
			<span class="ng-mobile-buy-variation" hidden></span>
		</div>
	</aside>
	<?php
}
add_action( 'woocommerce_after_single_product', 'ng_commerce_product_buy_bar' );

/**
 * Use the same Flatsome/YITH button contract, but omit the decorative trigger
 * when YITH has not rendered a control (for example by guest policy).
 */
function ng_commerce_wishlist_button() {
	if ( ! shortcode_exists( 'yith_wcwl_add_to_wishlist' ) ) {
		return;
	}

	$wishlist = trim( do_shortcode( '[yith_wcwl_add_to_wishlist]' ) );
	if ( '' === $wishlist ) {
		return;
	}
	?>
	<div class="wishlist-icon ng-commerce-wishlist">
		<button type="button" class="wishlist-button button is-outline circle icon" aria-label="علاقه‌مندی‌ها">
			<span aria-hidden="true"><?php echo ng_icon( 'heart' ); // Trusted theme SVG. ?></span>
		</button>
		<div class="wishlist-popup dark"><?php echo $wishlist; // Native YITH markup. ?></div>
	</div>
	<?php
}

function ng_commerce_configure_wishlist() {
	foreach ( array( 'flatsome_product_image_tools_top', 'flatsome_product_box_tools_top' ) as $hook ) {
		if ( false !== has_action( $hook, 'flatsome_product_wishlist_button' ) ) {
			remove_action( $hook, 'flatsome_product_wishlist_button', 2 );
			add_action( $hook, 'ng_commerce_wishlist_button', 2 );
		}
	}
}
add_action( 'wp', 'ng_commerce_configure_wishlist' );
