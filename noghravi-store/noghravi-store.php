<?php
/**
 * Plugin Name: Noghravi Store
 * Description: Persian WooCommerce product search, stock filtering and optional private account field.
 * Version: 1.0.0-rc.1
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: noghravi-store
 */
defined( 'ABSPATH' ) || exit;

add_action( 'before_woocommerce_init', static function () {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

function ng_store_ascii_digits( $text ) {
	return strtr( $text, array(
		'۰'=>'0', '۱'=>'1', '۲'=>'2', '۳'=>'3', '۴'=>'4', '۵'=>'5', '۶'=>'6', '۷'=>'7', '۸'=>'8', '۹'=>'9',
		'٠'=>'0', '١'=>'1', '٢'=>'2', '٣'=>'3', '٤'=>'4', '٥'=>'5', '٦'=>'6', '٧'=>'7', '٨'=>'8', '٩'=>'9',
	) );
}

// Keep native WC price semantics. No unit conversions and no cart or order writes.
add_action( 'woocommerce_product_query', static function ( $query ) {
	if ( ! $query->is_main_query() || is_admin() ) {
		return;
	}
	if ( isset( $_GET['ng_stock'] ) && '1' === $_GET['ng_stock'] ) {
		$stock = array( 'key' => '_stock_status', 'value' => 'instock' );
		$meta  = $query->get( 'meta_query' );
		$query->set( 'meta_query', $meta ? array( 'relation' => 'AND', $meta, $stock ) : array( $stock ) );
	}
	foreach ( array( 'min_price', 'max_price' ) as $param ) {
		if ( isset( $_GET[ $param ] ) && is_string( $_GET[ $param ] ) ) {
			$value = strtr( ng_store_ascii_digits( $_GET[ $param ] ), array( '٫' => '.', '٬' => '' ) );
			if ( preg_match( '/^\d{1,18}(?:\.\d{1,6})?$/D', $value ) ) {
				$_GET[ $param ] = $value;
			}
		}
	}
}, 1 );

// Expand only core's positive product title predicates. Keep search exclusions,
// content/excerpt matches, catalog visibility and password checks untouched.
add_filter( 'posts_search', static function ( $sql, $query ) {
	global $wpdb;
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_search()
		|| 'product' !== $query->get( 'post_type' ) || $query->get( 'exact' ) ) {
		return $sql;
	}
	$column = "{$wpdb->posts}.post_title";
	$folded = "REPLACE(REPLACE(REPLACE(REPLACE($column,'ي','ی'),'ك','ک'),'‌',''),' ','')";
	foreach ( (array) $query->get( 'search_terms' ) as $term ) {
		if ( ! is_string( $term ) || ! preg_match( '/\p{Arabic}/u', $term ) ) {
			continue;
		}
		$normalized = strtr( $term, array( 'ي' => 'ی', 'ك' => 'ک', '‌' => '', ' ' => '' ) );
		$original   = $wpdb->prepare( "$column LIKE %s", '%' . $wpdb->esc_like( $term ) . '%' );
		$alias      = $wpdb->prepare( "$folded LIKE %s", '%' . $wpdb->esc_like( $normalized ) . '%' );
		$sql        = str_replace( $original, "($original OR $alias)", $sql );
	}
	return $sql;
}, 9, 2 );

require_once __DIR__ . '/private-field.php';
require_once __DIR__ . '/shipment.php';
