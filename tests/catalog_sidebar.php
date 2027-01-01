<?php
/**
 * Isolated CLI regression checks: php implementation/tests/catalog_sidebar.php
 * No WordPress bootstrap, database or files loaded by the template mocks.
 */
if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['hooks'][ $tag ][ $priority ][ is_string( $callback ) ? $callback : spl_object_id( $callback ) ] = array( $callback, $accepted_args );
}
function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	add_filter( $tag, $callback, $priority, $accepted_args );
}
function remove_action( $tag, $callback, $priority = 10 ) {
	unset( $GLOBALS['hooks'][ $tag ][ $priority ][ $callback ] );
}
function has_action( $tag, $callback ) {
	foreach ( $GLOBALS['hooks'][ $tag ] ?? array() as $priority => $callbacks ) {
		if ( isset( $callbacks[ $callback ] ) ) {
			return $priority;
		}
	}
	return false;
}
function apply_filters( $tag, $value ) {
	$priorities = $GLOBALS['hooks'][ $tag ] ?? array();
	ksort( $priorities );
	foreach ( $priorities as $callbacks ) {
		foreach ( $callbacks as list( $callback, $accepted_args ) ) {
			$value = $accepted_args ? $callback( $value ) : $callback();
		}
	}
	return $value;
}
function do_action( $tag, ...$args ) {
	$priorities = $GLOBALS['hooks'][ $tag ] ?? array();
	ksort( $priorities );
	foreach ( $priorities as $callbacks ) {
		foreach ( $callbacks as list( $callback, $accepted_args ) ) {
			$callback( ...array_slice( $args, 0, $accepted_args ) );
		}
	}
}

function get_template_directory() { return __DIR__; }
function wp_normalize_path( $path ) { return str_replace( '\\', '/', $path ); }
function trailingslashit( $path ) { return rtrim( $path, '/\\' ) . '/'; }
function is_admin() { return $GLOBALS['request']['admin']; }
function wp_doing_ajax() { return $GLOBALS['request']['ajax']; }
function is_customize_preview() { return $GLOBALS['request']['customizer']; }
function is_preview() { return $GLOBALS['request']['preview']; }
function is_feed() { return $GLOBALS['request']['feed']; }
function is_embed() { return $GLOBALS['request']['embed']; }
function is_404() { return $GLOBALS['request']['404']; }
function is_shop() { return $GLOBALS['request']['shop']; }
function is_checkout() { return false; }
function is_cart() { return false; }
function get_stylesheet_directory_uri() { return '/child'; }
function wp_get_theme() {
	return new class {
		public function get( $key ) { return 'Version' === $key ? 'candidate' : ''; }
	};
}
function wp_enqueue_script( ...$args ) { $GLOBALS['assets'][] = $args; }
function wp_enqueue_style( ...$args ) { $GLOBALS['assets'][] = $args; }
function is_product_taxonomy() { return $GLOBALS['request']['taxonomy']; }
function is_search() { return $GLOBALS['request']['search']; }
function is_product() { return $GLOBALS['request']['product']; }
function ux_builder_is_active() { return $GLOBALS['request']['builder']; }
function get_query_var( $key ) { return $GLOBALS['request'][ $key ] ?? ''; }
function get_theme_mod( $key, $default ) {
	return apply_filters( 'theme_mod_' . $key, $GLOBALS['mods'][ $key ] ?? $default );
}
function get_option( $key, $default ) { return 'sidebars_widgets' === $key ? $GLOBALS['stored_widgets'] : $default; }
function wp_get_sidebars_widgets() { return $GLOBALS['effective_widgets']; }
function is_active_sidebar( $id ) {
	return $GLOBALS['active_sidebar'] || ! empty( wp_get_sidebars_widgets()[ $id ] );
}
function wc_get_loop_prop( $key ) { return 'is_shortcode' === $key && $GLOBALS['request']['shortcode']; }
function WC() {
	return new class {
		public function template_path() { return 'woocommerce/'; }
	};
}
function locate_template( $paths ) {
	foreach ( $paths as $path ) {
		if ( isset( $GLOBALS['parts'][ $path ] ) ) {
			return $GLOBALS['parts'][ $path ];
		}
	}
	return '';
}

require dirname( __DIR__ ) . '/noghravi-child/inc/commerce.php';
$initial_hooks = $GLOBALS['hooks'];

function same( $expected, $actual, $label ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, $label . ': expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

function catalog_fixture( $request = array() ) {
	$GLOBALS['hooks'] = $GLOBALS['initial_hooks'];
	$GLOBALS['request'] = $request + array_fill_keys( array(
		'admin', 'ajax', 'customizer', 'preview', 'feed', 'embed', '404',
		'taxonomy', 'search', 'product', 'builder', 'shortcode',
	), false ) + array( 'shop' => true );
	$GLOBALS['wp_registered_sidebars'] = array( 'shop-sidebar' => array( 'id' => 'shop-sidebar' ) );
	$GLOBALS['mods'] = array();
	$GLOBALS['stored_widgets'] = array();
	$GLOBALS['effective_widgets'] = array();
	$GLOBALS['active_sidebar'] = false;
	$GLOBALS['parts'] = array();
	$_GET = array();

	foreach ( array( 'category.php', 'category-right-sidebar.php', 'category-off-canvas.php', 'category-none.php' ) as $name ) {
		$part = 'woocommerce/layouts/' . $name;
		$GLOBALS['parts'][ $part ] = __DIR__ . '/' . $part;
	}
}

function catalog_layout( $template = null ) {
	$template = $template ?? __DIR__ . '/woocommerce/archive-product.php';
	same( $template, apply_filters( 'template_include', $template ), 'template path unchanged' );
	return get_theme_mod( 'category_sidebar', 'left-sidebar' );
}

catalog_fixture();
same( 'left-sidebar', get_theme_mod( 'category_sidebar', 'left-sidebar' ), 'no override before template selection' );
do_action( 'wp' );
same( 'none', catalog_layout(), 'empty shop uses native none when the left part resolves to category.php' );
same( 15, has_action( 'woocommerce_before_shop_loop', 'ng_commerce_catalog_toolbar' ), 'populated loop toolbar' );
same( 5, has_action( 'woocommerce_no_products_found', 'ng_commerce_catalog_toolbar' ), 'empty loop toolbar' );
same( array(), $GLOBALS['mods'], 'no saved theme modification' );

foreach ( array(
	array( 'shop' => false, 'taxonomy' => true ),
	array( 'shop' => false, 'search' => true, 'post_type' => 'product' ),
	array( 'shop' => false, 'search' => true, 'post_type' => 'product', 'found_posts' => 0 ),
	array( 'paged' => 2 ),
) as $request ) {
	catalog_fixture( $request );
	$GLOBALS['mods']['category_sidebar'] = 'right-sidebar';
	$GLOBALS['effective_widgets']['shop-sidebar'] = array();
	same( 'none', catalog_layout(), 'native catalog request: ' . json_encode( $request ) );
	same( 'right-sidebar', $GLOBALS['mods']['category_sidebar'], 'saved right sidebar unchanged' );
}

catalog_fixture();
$GLOBALS['mods']['category_sidebar'] = 'off-canvas';
same( 'none', catalog_layout(), 'empty native off-canvas sidebar' );

foreach ( array( 'none', 'custom-layout', null ) as $layout ) {
	catalog_fixture();
	add_filter( 'theme_mod_category_sidebar', static function () use ( $layout ) { return $layout; } );
	same( $layout, catalog_layout(), 'nonstandard effective layout is untouched' );
}

foreach ( array( 'stored_widgets', 'effective_widgets' ) as $source ) {
	foreach ( array( array( 'woocommerce_price_filter-2' ), null, 'invalid' ) as $widgets ) {
		catalog_fixture();
		$GLOBALS[ $source ]['shop-sidebar'] = $widgets;
		same( 'left-sidebar', catalog_layout(), $source . ' populated or unverified' );
	}
}
catalog_fixture();
$GLOBALS['active_sidebar'] = true;
same( 'left-sidebar', catalog_layout(), 'active sidebar with no observed assignments' );

catalog_fixture();
unset( $GLOBALS['wp_registered_sidebars']['shop-sidebar'] );
same( 'left-sidebar', catalog_layout(), 'missing registration fails closed' );
catalog_fixture();
$GLOBALS['wp_registered_sidebars']['shop-sidebar']['id'] = 'custom-sidebar';
same( 'left-sidebar', catalog_layout(), 'mismatched registration fails closed' );

foreach ( array( 'admin', 'ajax', 'customizer', 'preview', 'feed', 'embed', '404', 'builder', 'shortcode' ) as $flag ) {
	catalog_fixture( array( $flag => true ) );
	same( 'left-sidebar', catalog_layout(), $flag . ' request' );
}
foreach ( array( 'wc-ajax', 'uxb_iframe', 'uxb_mode', 'uxb_preview' ) as $query_flag ) {
	catalog_fixture();
	$_GET[ $query_flag ] = '1';
	same( 'left-sidebar', catalog_layout(), $query_flag . ' request' );
}
foreach ( array(
	array( 'shop' => false, 'product' => true ),
	array( 'shop' => false ),
	array( 'search' => true, 'post_type' => 'post' ),
	array( 'search' => true, 'post_type' => array( 'post', 'product' ) ),
) as $request ) {
	catalog_fixture( $request );
	same( 'left-sidebar', catalog_layout(), 'outside ordinary product archive' );
}

catalog_fixture();
same( 'left-sidebar', catalog_layout( '/child/woocommerce/archive-product.php' ), 'custom archive template' );
catalog_fixture();
$GLOBALS['mods']['html_shop_page_content'] = '[block id="custom-shop"]';
same( 'left-sidebar', catalog_layout(), 'custom shop content' );
foreach ( array( 'category-left-sidebar.php', 'category.php', 'category-none.php' ) as $part ) {
	catalog_fixture();
	$GLOBALS['parts'][ 'woocommerce/layouts/' . $part ] = '/child/woocommerce/layouts/' . $part;
	same( 'left-sidebar', catalog_layout(), 'custom layout part: ' . $part );
}
catalog_fixture();
add_filter( 'wc_get_template_part', static function ( $template ) { return $template; } );
same( 'none', catalog_layout(), 'an unrelated template filter does not veto the fallback' );
catalog_fixture();
unset( $GLOBALS['parts']['woocommerce/layouts/category.php'] );
same( 'left-sidebar', catalog_layout(), 'default left fallback part not verified' );
catalog_fixture();
unset( $GLOBALS['parts']['woocommerce/layouts/category-none.php'] );
same( 'left-sidebar', catalog_layout(), 'native none part not verified' );

foreach ( array(
	array( array(), true ),
	array( array( 'shop' => false, 'taxonomy' => true ), true ),
	array( array( 'shop' => false, 'search' => true, 'post_type' => 'product' ), true ),
	array( array( 'shop' => false, 'search' => true, 'post_type' => 'post' ), false ),
	array( array( 'shop' => false, 'product' => true ), false ),
	array( array( 'shop' => false ), false ),
) as list( $request, $catalog ) ) {
	catalog_fixture( $request );
	$GLOBALS['assets'] = array();
	do_action( 'wp_enqueue_scripts' );
	$expected = array(
		array( 'ng-filters', '/child/assets/ng/filters.css', array( 'ng-commerce' ), 'candidate' ),
		array( 'ng-filters', '/child/assets/ng/filters.js', array( 'ng-commerce' ), 'candidate', true ),
	);
	same( $catalog ? $expected : array(), $GLOBALS['assets'], 'catalog-only filter bundle' );
}

define( 'REST_REQUEST', true );
catalog_fixture();
same( 'left-sidebar', catalog_layout(), 'REST request' );

echo "Catalog sidebar checks passed.\n";
