<?php
/**
 * Operator-side inventory only: wp eval-file /private/tests/release_preflight.php
 * Run outside web roots against the intended protected staging site.
 * No provider calls, order/customer reads, configuration writes or option dumps.
 */
if ( PHP_SAPI !== 'cli' || ! defined( 'WP_CLI' ) || ! WP_CLI || ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

$theme = wp_get_theme();
$wc    = defined( 'WC_VERSION' );
$info  = array(
	'wordpress'          => get_bloginfo( 'version' ),
	'php'                => PHP_VERSION,
	'child'              => $theme->get_stylesheet(),
	'child_version'      => $theme->get( 'Version' ),
	'parent'             => $theme->get_template(),
	'parent_version'     => $theme->parent() ? $theme->parent()->get( 'Version' ) : null,
	'woocommerce'        => $wc ? WC_VERSION : null,
	'locale'             => get_locale(),
	'rtl'                => is_rtl(),
	'blog_public'        => (bool) get_option( 'blog_public' ),
	'site_icon'          => has_site_icon(),
	'shop_widgets'       => is_active_sidebar( 'shop-sidebar' ),
	'store_companion'    => function_exists( 'ng_store_ascii_digits' ),
	'wishlist'           => defined( 'YITH_WCWL' ),
	'seo_yoast'          => defined( 'WPSEO_VERSION' ),
	'seo_rank_math'      => defined( 'RANK_MATH_VERSION' ),
	'object_cache'       => wp_using_ext_object_cache(),
	'digits_form'        => shortcode_exists( 'df-form-login' ),
	'digits_form_opt_in' => (bool) apply_filters( 'ng_account_use_digits_forms', false ),
);
if ( $wc ) {
	foreach ( array(
		'enable_myaccount_registration', 'enable_signup_and_login_from_checkout',
		'enable_guest_checkout', 'registration_generate_password', 'enable_reviews',
		'review_rating_verification_required', 'enable_coupons',
	) as $key ) {
		$value = get_option( 'woocommerce_' . $key );
		$info['woocommerce_options'][ $key ] = in_array( $value, array( 'yes', 'no' ), true ) ? $value : 'unset';
	}
	foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
		$id = wc_get_page_id( $page );
		$info['published_pages'][ $page ] = $id > 0 && 'publish' === get_post_status( $id );
		if ( $id > 0 && in_array( $page, array( 'cart', 'checkout' ), true ) ) {
			$info['uses_block'][ $page ] = has_block( 'woocommerce/' . $page, $id );
		}
	}
}
WP_CLI::line( wp_json_encode( $info, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) );
