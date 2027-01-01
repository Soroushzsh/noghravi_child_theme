<?php
/** Offline rendering contracts; no WordPress server, requests or saved changes. */
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
function add_action( $tag, $callback, $priority = 10, $args = 1 ) {
	$GLOBALS['actions'][ $tag ][ $priority ][] = $callback;
}
function add_filter( ...$args ) { add_action( ...$args ); }
function has_action( $tag, $callback ) { return 1; }
function is_admin() { return false; }
function is_feed() { return false; }
function is_main_query() { return true; }
function in_the_loop() { return true; }
function is_page_template( $name ) { return 'page-blank.php' === $name; }
function get_bloginfo( $name ) { return 'نقراوی & فروشگاه'; }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function is_front_page() { return 'front' === $GLOBALS['route']; }
function is_shop() { return 'shop' === $GLOBALS['route']; }
function is_product_taxonomy() { return false; }
function is_search() { return 'search' === $GLOBALS['route']; }
function get_query_var( $key ) { return 'product'; }
function get_locale() { return $GLOBALS['locale']; }
function get_theme_mod( $key, $default ) { return $GLOBALS['mods'][ $key ] ?? $default; }
function woocommerce_page_title( $echo ) { return 'فروشگاه <b>نقراوی</b>'; }
function wp_strip_all_tags( $title ) { return strip_tags( $title ); }
function ng_storefront_has_class( $html, $name ) { return false !== strpos( $html, 'class="' . $name . '"' ); }
// Model the processor API, not the WordPress parser. Exercise the exact
// query, number of writes and preservation of the loading policy.
class WP_HTML_Tag_Processor {
	private $attributes;
	public function __construct( $html ) { $this->attributes = $html; }
	public function next_tag( $query ) {
		check_label( array( 'tag_name' => 'img', 'class_name' => 'bg' ) === $query, 'hero selector' );
		return ! empty( $this->attributes );
	}
	public function get_attribute( $key ) { return $this->attributes[ $key ] ?? null; }
	public function set_attribute( $key, $value ) { $this->attributes[ $key ] = $value; }
	public function get_updated_html() { return $this->attributes; }
}
function check_label( $ok, $label ) {
	if ( ! $ok ) {
		throw new RuntimeException( $label );
	}
}
require dirname( __DIR__ ) . '/noghravi-child/inc/commerce.php';
$GLOBALS['route'] = 'search';
$redirect = $actions['template_redirect'][10][0];
foreach ( array( 'en_US', 'fa_IR' ) as $locale ) {
	$redirect();
	check_label( isset( $actions['gettext_flatsome'] ) === ( 'fa_IR' === $locale ), 'translation scope' );
}
$labels = $actions['gettext_flatsome'][20][0];
check_label( 'برگه‌های یافت‌شده' === $labels( 'Pages found', 'Pages found' ), 'pages' );
check_label( 'نوشته‌های یافت‌شده' === $labels( 'Posts found', 'Posts found' ), 'posts' );
check_label( 'برگه‌ها' === $labels( 'برگه‌ها', 'Pages found' ), 'custom translation' );
check_label( 'Other' === $labels( 'Other', 'Other' ), 'other strings' );
$GLOBALS['route'] = 'shop';
unset( $actions['gettext_flatsome'] );
$redirect();
check_label( ! isset( $actions['gettext_flatsome'] ), 'not a search' );
$shop = $actions['flatsome_category_title'][2][0];
foreach ( array( array(), array( 'category_show_title' => true ), array( 'html_shop_page_content' => 'custom' ) ) as $mods ) {
	ob_start();
	$shop();
	check_label( ( $mods ? '' : '<h1 class="screen-reader-text">فروشگاه نقراوی</h1>' ) === ob_get_clean(), 'shop heading' );
}
$front = $actions['the_content'][25][0];
$section = '<section class="ng-home"><h2>Campaign</h2></section>';
check_label( $section === $front( $section ), 'not front page' );
$GLOBALS['route'] = 'front';
check_label( '<h1 class="screen-reader-text">نقراوی &amp; فروشگاه</h1>' . $section === $front( $section ), 'escaped heading' );
foreach ( array( '<H1>Title</H1>' . $section, '<h1 class="custom">Title</h1>' . $section, 'ng-home example' ) as $custom ) {
	check_label( $custom === $front( $custom ), 'preserve edited content' );
}
$slider = $actions['do_shortcode_tag'][15][0];
$image = array( 'loading' => 'lazy', 'src' => 'hero.webp' );
$opts = array( 'class' => 'custom ng-hero-slider' );
check_label( $image + array( 'fetchpriority' => 'high' ) === $slider( $image, 'ux_slider', $opts ), 'preserve lazy hero' );
foreach ( array( array(), array( 'loading' => 'eager' ), $image + array( 'fetchpriority' => 'low' ) ) as $other ) {
	check_label( $other === $slider( $other, 'ux_slider', $opts ), 'respect other priorities' );
}
check_label( $image === $slider( $image, 'ux_slider', array( 'class' => 'ng-hero-slider-copy' ) ), 'custom slider' );
check_label( $image === $slider( $image, 'ux_banner', $opts ), 'other shortcodes' );
echo "Storefront labels passed.\n";
