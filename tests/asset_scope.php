<?php
/** Isolated contracts: php implementation/tests/asset_scope.php */
if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );

function add_filter( $tag, $callback, $priority = 10, $accepted = 1 ) {
	$GLOBALS['hooks'][ $tag ][ $priority ][] = array( $callback, $accepted );
}
function add_action( ...$args ) { add_filter( ...$args ); }
function asset_hooks( $tag ) {
	$groups = $GLOBALS['hooks'][ $tag ] ?? array();
	ksort( $groups );
	return array_merge( array(), ...array_values( $groups ) );
}
function do_action( $tag, ...$args ) {
	$GLOBALS['actions'][ $tag ] = did_action( $tag ) + 1;
	foreach ( asset_hooks( $tag ) as list( $callback, $accepted ) ) {
		$callback( ...array_slice( $args, 0, $accepted ) );
	}
}
function apply_filters( $tag, $value, ...$args ) {
	foreach ( asset_hooks( $tag ) as list( $callback, $accepted ) ) {
		$value = $callback( ...array_slice( array_merge( array( $value ), $args ), 0, $accepted ) );
	}
	return $value;
}
function did_action( $tag ) { return $GLOBALS['actions'][ $tag ] ?? 0; }
function has_action( $tag, $callback = false ) {
	if ( false === $callback && 'wp_ajax_flatsome_update_wishlist_count' === $tag && ! empty( $GLOBALS['ajax_wishlist'] ) ) {
		return true;
	}
	foreach ( $GLOBALS['hooks'][ $tag ] ?? array() as $priority => $callbacks ) {
		foreach ( $callbacks as list( $registered ) ) {
			if ( false === $callback || $registered === $callback ) {
				return false === $callback ? true : $priority;
			}
		}
	}
	return false;
}
function register_nav_menus( $menus ) {}
function wp_enqueue_style( $handle, ...$args ) {
	$GLOBALS['styles'][ $handle ] = $args;
	$GLOBALS['enqueue_calls'][] = array( 'style', $handle );
}
function wp_enqueue_script( $handle, ...$args ) {
	$GLOBALS['scripts'][ $handle ] = $args;
	$GLOBALS['enqueue_calls'][] = array( 'script', $handle );
}
function wp_style_is( $handle, $status = 'enqueued' ) {
	++$GLOBALS['registry_reads'];
	return 'enqueued' === $status && isset( $GLOBALS['styles'][ $handle ] );
}
function wp_script_is( $handle, $status = 'enqueued' ) {
	++$GLOBALS['registry_reads'];
	return 'registered' === $status
		? 'wc-blocks-data-store' === $handle
		: 'enqueued' === $status && isset( $GLOBALS['scripts'][ $handle ] );
}
function wp_localize_script( $handle, $name, $value ) {
	asset_check( wp_script_is( $handle ), "$name needs an enqueued script" );
	$GLOBALS['localized'][ $name ][] = array( $handle, $value );
}
function wp_add_inline_style( $handle, $css ) { $GLOBALS['inline'][ $handle ] = $css; }
function get_stylesheet_directory_uri() { return '/child'; }
function wp_get_theme() {
	return new class {
		public function get( $key ) { return 'candidate'; }
	};
}
class Flatsome_Child_Options {
	public $fonts = array( 'dana-fa' => true );
	public static function get_option( ...$args ) { return $GLOBALS['request']['font'] ?? ''; }
	public static function instance() { return new self(); }
}
function get_theme_mod( $name, $default = false ) { return $GLOBALS['mods'][ $name ] ?? $default; }
function get_option( $name ) { return 'yith_wcwl_wishlist_page_id' === $name ? 71 : false; }
function get_locale() { return 'fa_IR'; }
function get_queried_object() { return $GLOBALS['request']['post']; }
function get_queried_object_id() { return $GLOBALS['request']['id'] ?? 0; }
function get_query_var( $key ) { return 'post_type' === $key && is_search() ? 'product' : ''; }
function is_front_page() { return 'front' === $GLOBALS['route']; }
function is_page( $id = 0 ) { return ! $id || get_queried_object_id() === $id; }
function is_search() { return 'search' === $GLOBALS['route']; }
function is_preview() { return ! empty( $GLOBALS['request']['preview'] ); }
function is_customize_preview() { return ! empty( $GLOBALS['request']['customizer'] ); }
function is_user_logged_in() { return ! empty( $GLOBALS['request']['member'] ); }
function ux_builder_is_active() { return ! empty( $GLOBALS['request']['builder'] ); }
function has_shortcode( $content, $tag ) { return false !== strpos( $content, '[' . $tag . ']' ); }
function has_block( $tag, $content ) { return $tag === ( $GLOBALS['request']['block'] ?? '' ); }
function shortcode_parse_atts( $text ) {
	return preg_match( '~\bclass="([^"]*)"~', $text, $match ) ? array( 'class' => $match[1] ) : array();
}
class WP_HTML_Tag_Processor {
	private $html;
	public function __construct( $html ) { $this->html = $html; }
	public function next_tag( $query ) {
		$GLOBALS['tag_scans'][] = $query['class_name'];
		preg_match_all( '~<[a-z][^>]*\sclass="([^"]*)"[^>]*>~i', $this->html, $matches );
		foreach ( $matches[1] as $classes ) {
			if ( in_array( $query['class_name'], preg_split( '/\s+/', $classes ), true ) ) {
				return true;
			}
		}
		return false;
	}
}
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES ); }
function admin_url( $path, $scheme ) { return '/wp-admin/' . $path; }

function asset_check( $ok, $message ) {
	if ( ! $ok ) {
		fwrite( STDERR, $GLOBALS['route'] . ': ' . $message . PHP_EOL );
		exit( 1 );
	}
}
function asset_prepare_request( $route, $content, $request, $mods ) {
	$GLOBALS['route'] = $route;
	$GLOBALS['request'] = array( 'post' => null === $content ? null : (object) array( 'post_content' => $content ) ) + $request;
	$GLOBALS['mods'] = $mods;
	$GLOBALS['ajax_wishlist'] = $request['wishlist_ajax'] ?? false;
	$GLOBALS['actions'] = $GLOBALS['localized'] = $GLOBALS['inline'] = array();
	$GLOBALS['tag_scans'] = $GLOBALS['enqueue_calls'] = array();
	$GLOBALS['registry_reads'] = 0;
	$GLOBALS['styles'] = array( 'flatsome-main' => array() );
	$GLOBALS['scripts'] = array( 'jquery' => array(), 'wc-add-to-cart' => array(), 'wc-checkout' => array() );
}
function asset_request( $route, $content = null, $request = array(), $mods = array() ) {
	asset_prepare_request( $route, $content, $request, $mods );
	do_action( 'wp_enqueue_scripts' );
}
function asset_expect( $styles, $scripts, $ornaments = false ) {
	foreach ( array( 'styles' => array_merge( array( 'ng-store', 'ng-commerce' ), $styles ), 'scripts' => array_merge( array( 'ng-store' ), $scripts ) ) as $type => $expected ) {
		$actual = array_values( preg_grep( '/^ng-/', array_keys( $GLOBALS[ $type ] ) ) );
		sort( $actual );
		sort( $expected );
		asset_check( $actual === $expected, "$type expected " . implode( ', ', $expected ) . '; got ' . implode( ', ', $actual ) );
	}
	asset_check( array( 'flatsome-main' ) === $GLOBALS['styles']['ng-store'][1], 'base stylesheet dependency' );
	asset_check( array( 'jquery' ) === $GLOBALS['scripts']['ng-store'][1] && true === $GLOBALS['scripts']['ng-store'][3], 'base script dependency and footer position' );
	asset_check( isset( $GLOBALS['styles']['flatsome-main'], $GLOBALS['scripts']['wc-add-to-cart'], $GLOBALS['scripts']['wc-checkout'] ), 'vendor assets untouched' );
	$icons = $GLOBALS['localized']['ngOrnaments'] ?? array();
	asset_check( count( $icons ) === ( $ornaments ? 1 : 0 ), 'ornaments only once for home sections' );
	if ( $ornaments ) {
		asset_check( 'ng-store' === $icons[0][0] && array( 'spark', 'gem', 'fire', 'truck', 'gift', 'headset' ) === array_keys( $icons[0][1] ), 'ornament payload' );
	}
}

require __DIR__ . '/../noghravi-child/inc/storefront.php';
do_action( 'after_setup_theme' );
$home = '<section class="layout ng-home"><h2>Home</h2></section>';
asset_prepare_request( 'before enqueue', null, array(), array() );
asset_check( $home === apply_filters( 'render_block', $home ), 'early render output unchanged' );
do_action( 'woocommerce_before_shop_loop_item' );
asset_check( 0 === $GLOBALS['registry_reads'] && ! $GLOBALS['tag_scans'] && ! $GLOBALS['enqueue_calls'], 'early hooks must not touch the asset registries or parse HTML' );
asset_request( 'plain', '<p>ng-home is a class name</p><div class="ng-home-demo"></div>', array( 'font' => 'dana-fa' ) );
asset_expect( array(), array() );
asset_check( '.ng-site{--ng-text-face:dana;}' === $GLOBALS['inline']['ng-store'], 'stored text face alias retained' );
asset_check( array( 'ng-site', 'ng-local-font' ) === apply_filters( 'body_class', array() ), 'missing Woo body fallback' );
asset_check( ! isset( $GLOBALS['localized']['ngPriceFormat'] ) && ! isset( $GLOBALS['scripts']['wc-cart-fragments'] ), 'missing Woo needs no Woo runtime' );
asset_request( 'front', '[section class="layout ng-home"][/section]' );
asset_expect( array( 'ng-home' ), array(), true );
asset_check( ! $GLOBALS['tag_scans'], 'direct Builder section does not require an HTML scan' );
asset_request( 'plain', $home );
asset_expect( array( 'ng-home' ), array(), true );
asset_check( array( 'ng-home' ) === $GLOBALS['tag_scans'], 'direct HTML section is detected before render' );
asset_request( 'front', '<p>A homepage without Builder sections.</p>' );
asset_expect( array(), array() );
asset_check( ! $GLOBALS['tag_scans'], 'unmarked queried content needs no HTML scan' );
$reads = $GLOBALS['registry_reads'];
apply_filters( 'the_content', '<div class="ordinary">Content</div>' );
asset_check( $reads === $GLOBALS['registry_reads'] && ! $GLOBALS['tag_scans'], 'unmarked rendered content needs no registry lookups or HTML scans' );
asset_request( 'plain', '[block id="nested-home"]' );
asset_expect( array(), array() );
asset_check( $home === apply_filters( 'do_shortcode_tag', $home, 'block', array() ), 'nested shortcode output unchanged' );
$calls = $GLOBALS['enqueue_calls'];
apply_filters( 'the_content', $home );
asset_expect( array( 'ng-home' ), array(), true );
asset_check( array( 'ng-home' ) === $GLOBALS['tag_scans'] && $calls === $GLOBALS['enqueue_calls'], 'nested home is scanned and enqueued only once' );

// Enable Woo after the missing-plugin contracts: its API really was absent.
if ( ! class_exists( 'WooCommerce' ) ) {
	class WooCommerce {}
	function is_shop() { return 'shop' === $GLOBALS['route']; }
	function is_product_taxonomy() { return 'taxonomy' === $GLOBALS['route']; }
	function is_product() { return 'product' === $GLOBALS['route']; }
	function is_cart() { return 'cart' === $GLOBALS['route']; }
	function is_checkout() { return 'checkout' === $GLOBALS['route']; }
	function is_account_page() { return 'account' === $GLOBALS['route']; }
	function is_wc_endpoint_url( $key = '' ) { return isset( $GLOBALS['request']['endpoint'] ) && ( ! $key || $key === $GLOBALS['request']['endpoint'] ); }
	function wc_get_price_thousand_separator() { return ','; }
	function wc_get_price_decimal_separator() { return '.'; }
	function wc_get_price_decimals() { return 0; }
	function WC() {
		return (object) array( 'cart' => new class {
			public function display_prices_including_tax() { return true; }
		} );
	}
}
do_action( 'after_setup_theme' );
foreach ( array( 'shop', 'taxonomy', 'search' ) as $route ) {
	asset_request( $route );
	asset_expect( array( 'ng-filters' ), array( 'ng-commerce', 'ng-filters' ) );
	asset_check( array( 'ng-commerce' ) === $GLOBALS['styles']['ng-filters'][1] && array( 'ng-commerce' ) === $GLOBALS['scripts']['ng-filters'][1], 'catalog dependencies' );
	asset_check( isset( $GLOBALS['scripts']['wc-cart-fragments'] ), 'custom chrome keeps native fragments enqueue' );
	asset_check( array( 'group' => ',', 'decimal' => '.', 'places' => '0' ) === $GLOBALS['localized']['ngPriceFormat'][0][1], 'Persian price data retained' );
}
asset_request( 'product' );
asset_expect( array( 'ng-product-share' ), array( 'ng-commerce', 'ng-product-share' ) );
asset_request( 'cart', '[woocommerce_cart]' );
asset_expect( array( 'ng-empty-cart' ), array() );
asset_check( array( 'ng-commerce' ) === $GLOBALS['styles']['ng-empty-cart'][1], 'cart fallback CSS dependency' );
do_action( 'woocommerce_before_shop_loop_item' );
asset_expect( array( 'ng-empty-cart' ), array( 'ng-commerce' ) );
$calls = $GLOBALS['enqueue_calls'];
do_action( 'woocommerce_before_shop_loop_item' );
apply_filters( 'the_content', '<a class="quick-view">Open</a>' );
asset_check( $calls === $GLOBALS['enqueue_calls'] && ! $GLOBALS['tag_scans'], 'repeated native and rendered loops do not rescan or re-enqueue commerce' );
asset_request( 'cart', '<!-- wp:woocommerce/cart /-->', array( 'block' => 'woocommerce/cart' ) );
asset_expect( array( 'ng-empty-cart' ), array( 'ng-cart-block' ) );
asset_check( array( 'wp-data', 'jquery', 'wc-blocks-data-store' ) === $GLOBALS['scripts']['ng-cart-block'][1], 'cart block keeps registered vendor dependencies' );
asset_request( 'checkout', '[woocommerce_checkout]' );
asset_expect( array(), array( 'ng-checkout' ) );
asset_check( array( 'wc-checkout' ) === $GLOBALS['scripts']['ng-checkout'][1], 'native checkout dependency' );
asset_request( 'checkout', '<!-- wp:woocommerce/checkout /-->', array( 'block' => 'woocommerce/checkout' ) );
asset_expect( array(), array() );
asset_request( 'account', '[woocommerce_my_account]' );
asset_expect( array( 'ng-account' ), array() );
asset_check( in_array( 'ng-guest-account', apply_filters( 'body_class', array() ), true ) && ! isset( $GLOBALS['scripts']['wc-cart-fragments'] ), 'standalone auth body and fragment behavior' );
asset_request( 'account', '[woocommerce_my_account]', array( 'member' => true ) );
asset_expect( array( 'ng-account' ), array( 'ng-account' ) );
asset_request( 'account', '[woocommerce_my_account]', array( 'endpoint' => 'lost-password' ) );
asset_expect( array( 'ng-account' ), array() );
asset_check( isset( $GLOBALS['scripts']['wc-cart-fragments'] ), 'native account endpoint still uses chrome' );

if ( ! function_exists( 'YITH_WCWL' ) ) {
	function YITH_WCWL() {
		return new class {
			public function get_wishlist_url() { return '/wishlist/'; }
		};
	}
}
define( 'YITH_WCWL', true );
asset_request( 'plain', '', array( 'id' => 71, 'wishlist_ajax' => true ) );
asset_expect( array( 'ng-account', 'ng-product-share' ), array( 'ng-commerce', 'ng-product-share' ) );
asset_check( isset( $GLOBALS['localized']['ngWishlist'] ), 'YITH header count data retained' );
asset_request( 'plain', '[yith_wcwl_wishlist]', array(), array( 'ng_parent_header' => true ) );
asset_expect( array( 'ng-account' ), array( 'ng-commerce' ) );
asset_check( ! isset( $GLOBALS['scripts']['wc-cart-fragments'] ) && ! isset( $GLOBALS['localized']['ngWishlist'] ), 'parent header does not acquire custom badge integration' );
asset_request( 'plain', '[block id="wishlist"]' );
$wishlist = '<table class="cart wishlist_table"></table>';
asset_check( $wishlist === apply_filters( 'render_block', $wishlist ), 'wishlist block output unchanged' );
asset_expect( array( 'ng-account' ), array( 'ng-commerce' ) );
asset_check( isset( $GLOBALS['scripts']['wc-cart-fragments'] ) && ! isset( $GLOBALS['localized']['ngWishlist'] ), 'without the AJAX action, custom chrome keeps fragments but omits wishlist data' );
$calls = $GLOBALS['enqueue_calls'];
apply_filters( 'the_content', $wishlist );
asset_check( array( 'wishlist_table' ) === $GLOBALS['tag_scans'] && $calls === $GLOBALS['enqueue_calls'], 'wishlist is scanned only while a required handle is missing' );
asset_request( 'product' );
$calls = count( $GLOBALS['enqueue_calls'] );
apply_filters( 'render_block', $wishlist );
asset_expect( array( 'ng-account', 'ng-product-share' ), array( 'ng-commerce', 'ng-product-share' ) );
asset_check( array( array( 'style', 'ng-account' ) ) === array_slice( $GLOBALS['enqueue_calls'], $calls ), 'wishlist fallback only enqueues the missing half' );
asset_request( 'shop', null, array(), array( 'html_shop_page_content' => '[section class="ng-home"][/section]' ) );
asset_expect( array( 'ng-home', 'ng-filters' ), array( 'ng-commerce', 'ng-filters' ), true );
asset_request( 'checkout', '[block id="custom-layout"]' );
apply_filters( 'render_block', $home );
apply_filters( 'widget_custom_html_content', '<a class="quick-view">Open</a>' );
asset_expect( array( 'ng-home' ), array( 'ng-commerce', 'ng-checkout' ), true );
asset_request( 'plain', '[block id="custom-account"]' );
$account = '<div class="ng-ac"><nav class="ng-ac-navigation"></nav></div>';
apply_filters( 'the_content', $account );
asset_expect( array( 'ng-account' ), array( 'ng-account' ) );
$scans = $GLOBALS['tag_scans'];
$calls = $GLOBALS['enqueue_calls'];
apply_filters( 'render_block', $account );
asset_check( $scans === $GLOBALS['tag_scans'] && $calls === $GLOBALS['enqueue_calls'], 'queued account assets bypass HTML scans and repeat enqueues' );
asset_request( 'plain', '[block id="late"]' );
do_action( 'wp_print_footer_scripts' );
$reads = $GLOBALS['registry_reads'];
apply_filters( 'render_block', $home . $wishlist . $account );
do_action( 'woocommerce_before_shop_loop_item' );
asset_check( $reads === $GLOBALS['registry_reads'] && ! $GLOBALS['tag_scans'], 'after footer printing, render and loop hooks do no asset lookup or parsing' );
asset_expect( array(), array() );
asset_request( 'plain', '', array( 'builder' => true ) );
asset_expect( array( 'ng-home', 'ng-account' ), array( 'ng-commerce', 'ng-account' ), true );

echo "Asset scope contracts passed.\n";
