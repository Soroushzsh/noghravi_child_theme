<?php
// Local acceptance harness only. Never install this script into wp-content.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( '127.0.0.1', 'localhost' ), true )
	|| 'disposable' !== ( $args[0] ?? '' ) || ! defined( 'DISABLE_WP_CRON' ) || ! DISABLE_WP_CRON ) {
	throw new RuntimeException( 'Requires a disposable, loopback-only WP-CLI installation with cron disabled.' );
}
add_filter( 'pre_wp_mail', '__return_false', PHP_INT_MAX );
add_filter( 'pre_http_request', static function () { return new WP_Error( 'offline' ); }, PHP_INT_MAX );
$base = $args[1] ?? '';
$home_file = $base . '/implementation/builder/homepage.txt';
$assets = $base . '/design-handoff/prototype/assets/';
if ( ! is_file( $home_file ) || ! is_file( $assets . '4.webp' ) ) {
	throw new RuntimeException( 'Set NG_PROJECT to the checkout root.' );
}
$state = get_option( 'ng_test_state', array() );
if ( ! $state && ( wp_count_posts( 'product' )->publish || get_option( 'page_on_front' ) ) ) {
	throw new RuntimeException( 'Not an empty test store.' );
}
if ( ! $state ) {
	WC_Install::create_pages();
	update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
	update_option( 'woocommerce_currency', 'IRR' );
	update_option( 'woocommerce_price_num_decimals', 0 );
	update_option( 'woocommerce_default_country', 'IR' );
	update_option( 'woocommerce_coming_soon', 'no' );
	set_theme_mod( 'footer_left_text', '' );
	set_theme_mod( 'footer_1', false );
	set_theme_mod( 'footer_2', false );
	set_theme_mod( 'back_to_top', false );
	set_theme_mod( 'category_grid_style', 'grid' );
	$state['page'] = wp_insert_post( array( 'post_title' => 'نقراوی', 'post_status' => 'publish', 'post_type' => 'page', 'page_template' => 'page-blank.php' ) );
	update_option( 'page_on_front', $state['page'] );
	update_option( 'show_on_front', 'page' );
	foreach ( array( 'test_customer', 'new_customer' ) as $login ) {
		$id = wp_insert_user( array( 'user_login' => $login, 'user_pass' => wp_generate_password( 40 ), 'role' => 'customer',
			'display_name' => 'آزمایشی', 'user_email' => $login . '@example.invalid' ) );
		if ( is_wp_error( $id ) ) throw new RuntimeException( 'User creation failed' );
		$state[ $login ] = $id;
	}
	foreach ( array_merge( glob( $assets . '[0-9]*.webp' ), glob( $assets . 'full*.webp' ) ) as $path ) {
		$upload = wp_upload_bits( basename( $path ), null, file_get_contents( $path ) );
		if ( $upload['error'] ) throw new RuntimeException( $upload['error'] );
		$id = wp_insert_attachment( array( 'post_mime_type' => 'image/webp', 'post_title' => basename( $path, '.webp' ), 'post_status' => 'inherit' ), $upload['file'] );
		list( $w, $h ) = getimagesize( $upload['file'] );
		wp_update_attachment_metadata( $id, array( 'width' => $w, 'height' => $h, 'file' => _wp_relative_upload_path( $upload['file'] ), 'sizes' => array() ) );
		$state['images'][ basename( $path, '.webp' ) ] = $id;
	}
	$labels = array( 'RINGS'=>'انگشتر', 'NECKLACES'=>'گردنبند', 'BRACELETS'=>'دستبند', 'EARRINGS'=>'گوشواره', 'SETS'=>'نیم‌ست', 'GIFTS'=>'هدیه', 'VAN_CLEEF'=>'ون‌کلیف', 'CARTIER'=>'کارتیه', 'TENNIS'=>'تنیسی', 'TIFFANY'=>'تیفانی' );
	foreach ( $labels as $key => $label ) {
		$term = wp_insert_term( $label, 'product_cat', array( 'slug'=>strtolower( $key ) ) );
		$state['terms'][ $key ] = $term['term_id'];
	}
	$pics = array( 26,27,28,29,31,32,33,34,39 );
	$names = array_values( $labels );
	for ( $i = 0; $i < 16; ++$i ) {
		$p = 0 === $i ? new WC_Product_Variable() : new WC_Product_Simple();
		$p->set_name( $names[ $i % 10 ] . ' نقره کیانا ' . ( $i + 1 ) );
		$p->set_slug( 'fixture-' . $i );
		$p->set_image_id( $state['images'][ 'full' . $pics[ $i % count( $pics ) ] ] );
		$p->set_category_ids( array( array_values( $state['terms'] )[ $i % 10 ] ) );
		$p->set_total_sales( 50 - $i );
		$p->set_sold_individually( 1 === $i );
		$p->set_status( 'publish' );
		$p->set_stock_status( 2 === $i ? 'outofstock' : 'instock' );
		$attr = new WC_Product_Attribute();
		$attr->set_name( 'اندازه' );
		$attr->set_options( array( 'کوچک', 'بزرگ' ) );
		$attr->set_visible( true );
		$attr->set_variation( 0 === $i );
		$p->set_attributes( array( $attr ) );
		if ( $i ) $p->set_regular_price( (string) ( 10000000 + 1000000 * $i ) );
		$state['products'][] = $p->save();
		if ( ! $i ) {
			foreach ( $attr->get_options() as $j => $size ) {
				$v = new WC_Product_Variation();
				$v->set_parent_id( $p->get_id() );
				$v->set_attributes( array( sanitize_title( 'اندازه' ) => $size ) );
				$v->set_regular_price( $j ? '17000000' : '16000000' );
				$v->set_stock_status( $j ? 'outofstock' : 'instock' );
				$v->save();
			}
			WC_Product_Variable::sync( $p );
		}
	}
	$order = wc_create_order( array( 'customer_id' => $state['test_customer'] ) );
	$order->add_product( wc_get_product( $state['products'][3] ), 1 );
	$order->calculate_totals();
	$order->set_status( 'processing' );
	$state['order'] = $order->save();
	update_option( 'ng_test_state', $state, false );
}
set_theme_mod( 'payment_icons_placement', array() );
set_theme_mod( 'product_layout', 'no-sidebar' );
set_theme_mod( 'color_primary', '#802640' );
set_theme_mod( 'color_secondary', '#802640' );
set_theme_mod( 'product_info_share', false );
set_theme_mod( 'product_info_meta', false );
set_theme_mod( 'category_sidebar', 'none' );
set_theme_mod( 'category_row_count', '4' );
set_theme_mod( 'category_row_count_tablet', '3' );
set_theme_mod( 'category_row_count_mobile', '2' );
set_theme_mod( 'product_next_prev_nav', false );
set_theme_mod( 'product_box_category', false );
update_option( 'yith_wcwl_button_position', 'shortcode' );
if ( class_exists( 'YITH_WCWL_Wishlist_Factory' ) ) {
	wp_set_current_user( $state['test_customer'] );
	$list = YITH_WCWL_Wishlist_Factory::get_default_wishlist( get_current_user_id(), 'edit' );
	if ( $list && get_current_user_id() === (int) $list->get_user_id() ) {
		foreach ( array_slice( $state['products'], 3, 4 ) as $id ) {
			if ( ! $list->has_product( $id ) ) $list->add_product( $id );
		}
		$list->save();
	}
	wp_set_current_user( 0 );
}
$detail = wc_get_product( $state['products'][3] );
$detail->set_image_id( $state['images']['full26'] );
$detail->set_sold_individually( true );
$details = array();
foreach ( array( 'وزن'=>'۱٫۳۶ گرم', 'متریال'=>'نقره ۹۲۵', 'نوع آبکاری'=>'رودیوم', 'کیفیت آبکاری'=>'استاندارد' ) as $name=>$value ) {
	$attr = new WC_Product_Attribute();
	$attr->set_name( $name );
	$attr->set_options( array( $value ) );
	$attr->set_visible( true );
	$details[] = $attr;
}
$detail->set_attributes( $details );
$detail->save();
foreach ( array_slice( $state['products'], 9, 2 ) as $id ) {
	$search_product = wc_get_product( $id );
	$search_product->set_short_description( 'Sterling Silver' );
	$search_product->save();
}
$images = $state['images'];
$map = array( 'HERO_DESKTOP_1'=>4, 'HERO_DESKTOP_2'=>35, 'HERO_DESKTOP_3'=>18,
	'HERO_MOBILE_1'=>5, 'HERO_MOBILE_2'=>35, 'HERO_MOBILE_3'=>18, 'CAT_EARRINGS'=>7, 'CAT_NECKLACES'=>9,
	'CAT_BRACELETS'=>10, 'CAT_RINGS'=>11, 'CAT_SETS'=>8, 'CAT_GIFTS'=>6, 'COLLECTION_VAN_CLEEF'=>18,
	'COLLECTION_CARTIER'=>20, 'COLLECTION_TENNIS'=>19, 'COLLECTION_TIFFANY'=>21, 'GIFT_GUIDE'=>35 );
$shop = wc_get_page_permalink( 'shop' );
$tokens = array( 'LINK_SHOP'=>$shop, 'LINK_NEW'=>add_query_arg( 'orderby','date',$shop ), 'LINK_BEST'=>add_query_arg( 'orderby','popularity',$shop ),
	'GIFT_LABEL_1'=>'بودجه کم', 'GIFT_LABEL_2'=>'بودجه متوسط', 'GIFT_LABEL_3'=>'بودجه بیشتر', 'GIFT_MOBILE_CTA'=>'انتخاب هدیه',
	'LINK_COLLECTIONS'=>home_url( '/#ng-collections' ), 'LINK_GIFTS'=>get_term_link( $state['terms']['GIFTS'], 'product_cat' ) );
foreach ( $map as $key => $pic ) $tokens['ATTACHMENT_' . $key] = $images[ $pic ];
foreach ( $state['terms'] as $name => $id ) {
	$tokens[ 'TERM_' . $name ] = get_term_link( $id, 'product_cat' );
	update_term_meta( $id, 'thumbnail_id', $tokens['ATTACHMENT_CAT_' . $name] ?? $tokens['ATTACHMENT_COLLECTION_' . $name] );
}
$content = preg_replace_callback( '/\{\{([A-Z0-9_]+)\}\}/', static function ( $m ) use ( $tokens, $shop ) {
	if ( isset( $tokens[ $m[1] ] ) ) return $tokens[ $m[1] ];
	if ( 0 === strpos( $m[1], 'LINK_GIFT_' ) ) return $shop;
	throw new RuntimeException( 'Missing ' . $m[1] );
}, file_get_contents( $home_file ) );
wp_update_post( array( 'ID'=>$state['page'], 'post_content'=>$content ) );
echo wp_json_encode( array( 'home'=>home_url( '/' ), 'shop'=>$shop, 'product'=>get_permalink( $state['products'][3] ),
	'variable'=>get_permalink( $state['products'][0] ), 'sold'=>get_permalink( $state['products'][1] ), 'out'=>get_permalink( $state['products'][2] ),
	'account'=>wc_get_page_permalink( 'myaccount' ), 'profile'=>wc_get_account_endpoint_url( 'edit-account' ), 'orders'=>wc_get_account_endpoint_url( 'orders' ),
	'order'=>wc_get_endpoint_url( 'view-order', $state['order'], wc_get_page_permalink( 'myaccount' ) ), 'cart'=>wc_get_cart_url(), 'checkout'=>wc_get_checkout_url(),
	'addresses'=>wc_get_account_endpoint_url( 'edit-address' ), 'billing'=>wc_get_endpoint_url( 'edit-address', 'billing', wc_get_page_permalink( 'myaccount' ) ),
	'wishlist'=>ng_wishlist_url() ) ) . PHP_EOL;
