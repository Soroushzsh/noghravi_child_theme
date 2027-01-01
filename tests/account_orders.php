<?php
/** Synthetic read-only account order presentation contracts. */
if ( PHP_SAPI !== 'cli' || defined( 'ABSPATH' ) ) {
	exit( 1 );
}
define( 'ABSPATH', __DIR__ . '/' );
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function get_current_user_id() { return $GLOBALS['viewer']; }
function apply_filters( $name, $value, $order ) {
	if ( 'ng_account_shipping_evidence' !== $name || $order->get_customer_id() !== get_current_user_id() || ! get_current_user_id() ) {
		throw new RuntimeException( 'Unexpected order lookup' );
	}
	return $GLOBALS['evidence'];
}
class WC_Order {
	public $status = 'completed';
	public $refund = 0;
	public function get_customer_id() { return 7; }
	public function get_status() { return $this->status; }
	public function get_total_refunded() { return $this->refund; }
}
require dirname( __DIR__ ) . '/noghravi-child/inc/account.php';
function verify_order( $pass, $test ) {
	if ( ! $pass ) {
		throw new RuntimeException( $test );
	}
}
$order = new WC_Order();
$evidence = array( 'tracking_code' => '000123' );
foreach ( array( 0, 8 ) as $viewer ) {
	verify_order( array() === ng_account_order_state( $order ), 'Non-owner must not see order or trigger adapter' );
}
$viewer = 7;
foreach ( array( 'pending', 'processing', 'on-hold', 'completed', 'failed', 'cancelled', 'refunded' ) as $status ) {
	$order->status = $status;
	$state = ng_account_order_state( $order );
	verify_order( '000123' === $state['tracking'] && count( $state['stages'] ) === ( 'processing' === $status ? 2 : 1 ),
		'Neither a tracking code nor a completed order is delivery evidence' );
}
$order->status = 'completed';
$order->refund = 100;
$evidence = array( 'dispatched' => true, 'delivered' => 'yes' );
$state = ng_account_order_state( $order );
verify_order( 'ارسال شده' === $state['label'] && $state['partial'], 'Dispatch and partial refund' );
$evidence['delivered'] = true;
verify_order( 'تحویل شده' === ng_account_order_state( $order )['label'], 'Explicit delivery' );
foreach ( array( 'failed', 'cancelled', 'refunded' ) as $status ) {
	$order->status = $status;
	$state = ng_account_order_state( $order );
	verify_order( 'alert' === $state['tone'] && 'تحویل شده' !== $state['label'], 'Terminal state must not be hidden' );
}
verify_order( ! $state['partial'], 'Full refund is not partial' );
echo "Order presentation contracts passed.\n";
