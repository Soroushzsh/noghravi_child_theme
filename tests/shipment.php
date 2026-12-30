<?php
// Only the synthetic processing order in the disposable loopback testbed.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || home_url() !== 'http://127.0.0.1:8097' || ! get_option( 'ng_test_state' ) ) {
	throw new RuntimeException( 'Loopback fixture only.' );
}
$state = get_option( 'ng_test_state' );
$id = $state['order'];
$order = wc_get_order( $id );
if ( ! $order || (int) $order->get_customer_id() !== $state['test_customer'] || $order->meta_exists( '_ng_confirmed_shipment' ) || ng_store_staff_tracking_enabled() ) {
	throw new RuntimeException( 'Expected untouched fixture.' );
}
$assert = static function ( $ok, $test ) {
	if ( ! $ok ) throw new RuntimeException( $test );
	echo "PASS $test\n";
};
$admin = get_users( array( 'role'=>'administrator', 'number'=>1, 'fields'=>'ID' ) )[0];
$save = static function ( $user, $stage, $valid = true ) use ( $id ) {
	wp_set_current_user( $user );
	$_POST = array( 'ng_ship_nonce'=>$valid ? wp_create_nonce( 'ng_ship_' . $id ) : '', 'ng_ship_stage'=>$stage, 'ng_ship_code'=>'NG-۰۱۲' );
	ng_store_save_shipment( $id );
	$_POST = array();
	return ng_store_shipment( wc_get_order( $id ) );
};
try {
	$assert( ! $save( $admin, 'delivered' ), 'Staff shipment is opt-in' );
	add_filter( 'ng_store_staff_tracking', '__return_true' );
	$assert( ! $save( $admin, 'delivered', false ), 'Missing shipment nonce denied' );
	$assert( ! $save( $state['test_customer'], 'delivered' ), 'Customer cannot confirm own shipment' );
	foreach ( array( 'dispatched'=>'ارسال شده', 'delivered'=>'تحویل شده' ) as $stage=>$label ) {
		$record = $save( $admin, $stage );
		$assert( ( $record['stage'] ?? '' ) === $stage, "Staff recorded $stage via WC CRUD" );
		wp_set_current_user( $state['new_customer'] );
		$assert( ! ng_account_order_state( wc_get_order( $id ) ), "Other customer denied $stage" );
		wp_set_current_user( $state['test_customer'] );
		$view = ng_account_order_state( wc_get_order( $id ) );
		$assert( $label === $view['label'] && 'NG-012' === $view['tracking'], "Owner sees confirmed $stage" );
	}
	$assert( ! $save( $admin, 'none' ), 'Staff can remove confirmation' );
	$assert( $order->get_status() === wc_get_order( $id )->get_status() && $order->get_total() === wc_get_order( $id )->get_total(), 'Order status and total unchanged' );
} finally {
	$fixture = wc_get_order( $id );
	if ( $fixture->meta_exists( '_ng_confirmed_shipment' ) ) {
		$fixture->delete_meta_data( '_ng_confirmed_shipment' );
		$fixture->save_meta_data();
	}
}
