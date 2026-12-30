<?php
// wp eval-file against tests/seed.php. Uses in-memory orders only.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! get_option( 'ng_test_state' ) || ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( '127.0.0.1', 'localhost' ), true ) ) {
	throw new RuntimeException( 'Loopback fixture only.' );
}
$state = get_option( 'ng_test_state' );
$assert = static function ( $ok, $test ) {
	if ( ! $ok ) throw new RuntimeException( $test );
	echo "PASS $test\n";
};
$assert( '0123456789' === ng_store_ascii_digits( '۰۱۲۳۴۵۶۷۸۹' ), 'Persian digits' );
$assert( '0123456789' === ng_store_ascii_digits( '٠١٢٣٤٥٦٧٨٩' ), 'Arabic digits' );
$assert( '۰۰۶' === ng_digits( '006' ), 'Persian leading zeroes' );
foreach ( array( ''=>'noghravi_support', 'https://t.me/legacy'=>'noghravi_support', 'https://ble.ir/store_team'=>'store_team' ) as $saved=>$handle ) {
	$choice = static function () use ( $saved ) { return $saved; };
	add_filter( 'theme_mod_ng_support', $choice );
	$assert( 'https://ble.ir/' . $handle === ng_support_url(), 'Bale URL: ' . ( $saved ?: 'default' ) );
	remove_filter( 'theme_mod_ng_support', $choice );
}
$assert( apply_filters( 'customize_validate_ng_support', new WP_Error(), 'https://example.invalid/support' )->has_errors(), 'Reject non-Bale URL' );
$args = ( new WC_Shortcode_Products( array() ) )->get_query_args();
$assert( 'date ID' === $args['orderby'] && 'DESC' === $args['order'], 'Default embedded Woo products newest' );
$args = ( new WC_Shortcode_Products( array( 'orderby'=>'title', 'order'=>'ASC' ) ) )->get_query_args();
$assert( 'title' === $args['orderby'] && 'ASC' === $args['order'], 'Explicit embedded ordering retained' );
$assert( 'date' === apply_filters( 'woocommerce_output_related_products_args', array( 'orderby'=>'rand' ) )['orderby'], 'Related product selection sorted newest' );
// Test typography choices for this WP-CLI process only.
foreach ( array( 'vazir'=>'vazir', 'dana-fa'=>'dana', 'iransans-dn'=>'iransansdn', 'iranyekan-farsi-numbers'=>'iranyekan', 'invalid;'=>'', ''=>'' ) as $key=>$expected ) {
	$choice = static function () use ( $key ) {
		return array( 'typography'=>array( 'font'=>$key ) );
	};
	add_filter( 'pre_option_flatsome-child-options', $choice );
	$assert( $expected === ng_text_face(), 'Font mapping: ' . ( $key ?: 'default' ) );
	remove_filter( 'pre_option_flatsome-child-options', $choice );
}
$assert( ! has_action( 'wp_ajax_nopriv_ng_private_code' ), 'No guest code route' );
$assert( 'flatsome' === get_template() && 'noghravi-child' === get_stylesheet(), 'Child active' );
$link = home_url( '/?page_id=5&wishlist_token=demo' );
$assert( ng_is_same_origin_share_url( $link ), 'Accept local wishlist query' );
foreach ( array( '//example.invalid/list', 'https://example.invalid/list', 'javascript:void(0)', '/list', "https://example.invalid\\@localhost" ) as $external ) {
	$assert( ! ng_is_same_origin_share_url( $external ), 'Reject non-store or malformed share URL' );
}
if ( defined( 'YITH_WCWL' ) ) {
	$assert( get_stylesheet_directory() . '/woocommerce/share.php' === yith_wcwl_locate_template( 'share.php' ), 'Child YITH share template' );
	$render_list = static function ( $private, $url, $enabled ) {
		$wishlist = new class( $private ) {
			private $private;
			public function __construct( $private ) { $this->private = $private; }
			public function has_privacy( $name ) { return 'private' === $name && $this->private; }
		};
		$share_link_url = $url;
		$share_url_enabled = $enabled;
		ob_start();
		include get_stylesheet_directory() . '/woocommerce/share.php';
		return ob_get_clean();
	};
	$allow = static function () { return 'yes'; };
	add_filter( 'pre_option_yith_wcwl_enable_share', $allow );
	$assert( '' === trim( $render_list( true, $link, true ) ), 'Private list not shared' );
	$assert( '' === trim( $render_list( false, $link, false ) ), 'No channels enabled' );
	$assert( '' === trim( $render_list( false, 'https://example.invalid/list', true ) ), 'No external share target' );
	$html = $render_list( false, $link, true );
	$assert( 5 === substr_count( $html, '<button ' ) && false !== strpos( $html, rawurlencode( $link ) ), 'Five list actions preserve query' );
	remove_filter( 'pre_option_yith_wcwl_enable_share', $allow );
}
$args = array( 'in_span' => true, 'thousand_separator' => ',&nbsp;', 'decimal_separator' => '.', 'decimals' => 2 );
$display = ng_display_price_groups( $args );
$assert( array( 'thousand_separator' => '٬' ) === array_diff_assoc( $display, $args ), 'HTML grouping only' );
$args['in_span'] = false;
$assert( ng_display_price_groups( $args ) === $args, 'Plain price unchanged' );
$args['in_span'] = true;
$args['decimal_separator'] = ',';
$args['thousand_separator'] = '.';
$assert( ng_display_price_groups( $args ) === $args, 'Decimal comma preserved' );
$message = '<a href="' . esc_url( wc_get_cart_url() ) . '" class="button wc-forward">مشاهده سبد خرید</a> محصول اضافه شد.';
$marked = apply_filters( 'wc_add_to_cart_message_html', $message, array(), true );
$assert( false !== strpos( $marked, 'ng-cart-success-link' ) && false !== strpos( $marked, esc_url( wc_get_cart_url() ) ), 'Mark native cart link without changing destination' );
$assert( false === strpos( apply_filters( 'wc_add_to_cart_message_html', 'پیام', array(), true ), 'ng-cart-success-link' ), 'No marker on plain messages' );
$assert( ! isset( wc_get_account_menu_items()['downloads'] ), 'No Downloads' );
$order = new WC_Order();
$order->set_customer_id( $state['test_customer'] );
wp_set_current_user( $state['new_customer'] );
$assert( array() === ng_account_order_state( $order ), 'Non-owner denied' );
wp_set_current_user( $state['test_customer'] );
$seen = array();
foreach ( array( 'pending', 'processing', 'completed', 'failed', 'cancelled', 'on-hold', 'refunded' ) as $status ) {
	$order->set_status( $status );
	$result = ng_account_order_state( $order );
	$assert( ! isset( $seen[ $result['label'] ] ) && '' === $result['tracking']
		&& ! in_array( 'تحویل شده', array_column( $result['stages'], 1 ), true ), "$status distinct, no false delivery" );
	$seen[ $result['label'] ] = true;
}
$order->set_status( 'completed' );
add_filter( 'ng_account_shipping_evidence', static function () {
	return array( 'dispatched'=>true, 'delivered'=>true );
} );
$assert( 'تحویل شده' === ng_account_order_state( $order )['label'], 'Explicit delivery evidence' );
wp_set_current_user( 0 );
$assert( ! ng_account_order_owned( $order ), 'Guest denied' );
