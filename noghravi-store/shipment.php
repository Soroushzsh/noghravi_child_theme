<?php
defined( 'ABSPATH' ) || exit;

// Only enable if staff, rather than a carrier extension, owns fulfillment.
// These fields are new. No inference from legacy meta keys or "completed".
function ng_store_staff_tracking_enabled() {
	return true === apply_filters( 'ng_store_staff_tracking', false );
}

function ng_store_shipment( WC_Order $order ) {
	$record = $order->get_meta( '_ng_confirmed_shipment', true );
	if ( ! is_array( $record ) || ! in_array( $record['stage'] ?? '', array( 'dispatched', 'delivered' ), true ) ) {
		return array();
	}
	return $record;
}

add_action( 'woocommerce_admin_order_data_after_shipping_address', static function ( $order ) {
	if ( ! ng_store_staff_tracking_enabled() || ! $order instanceof WC_Order || ! $order->get_id()
		|| ! current_user_can( 'edit_shop_order', $order->get_id() ) ) {
		return;
	}
	$shipment = ng_store_shipment( $order );
	wp_nonce_field( 'ng_ship_' . $order->get_id(), 'ng_ship_nonce', false );
	?>
	<div class="ng-staff-tracking">
		<h3>ارسال نقراوی</h3>
		<p>فقط رویداد تأییدشده را برای مشتری ثبت کنید. این بخش وضعیت پرداخت را تغییر نمی‌دهد.</p>
		<label for="ng-ship-stage">وضعیت ارسال</label>
		<select name="ng_ship_stage" id="ng-ship-stage">
			<option value="none">بدون تأیید</option>
			<option value="dispatched" <?php selected( $shipment['stage'] ?? '', 'dispatched' ); ?>>ارسال را تأیید می‌کنم</option>
			<option value="delivered" <?php selected( $shipment['stage'] ?? '', 'delivered' ); ?>>تحویل به گیرنده را تأیید می‌کنم</option>
		</select>
		<p><label for="ng-ship-code">کد رهگیری (اختیاری)</label>
			<input dir="ltr" type="text" maxlength="64" id="ng-ship-code" name="ng_ship_code" pattern="[a-zA-Z0-9۰-۹٠-٩\-]{0,64}" value="<?php echo esc_attr( $shipment['code'] ?? '' ); ?>"></p>
	</div>
	<?php
} );

function ng_store_save_shipment( $order_id ) {
	if ( ! ng_store_staff_tracking_enabled() || ! current_user_can( 'edit_shop_order', $order_id )
		|| ! is_string( $_POST['ng_ship_nonce'] ?? null ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ng_ship_nonce'] ) ), 'ng_ship_' . $order_id ) ) {
		return;
	}
	$order = wc_get_order( $order_id );
	$stage = $_POST['ng_ship_stage'] ?? '';
	if ( ! $order instanceof WC_Order || ! in_array( $stage, array( 'none', 'dispatched', 'delivered' ), true )
		|| ! is_string( $_POST['ng_ship_code'] ?? null ) ) {
		return;
	}
	$code = ng_store_ascii_digits( trim( wp_unslash( $_POST['ng_ship_code'] ) ) );
	if ( ! preg_match( '/^[a-zA-Z0-9-]{0,64}$/D', $code ) ) {
		WC_Admin_Meta_Boxes::add_error( 'کد رهگیری معتبر نیست. اطلاعات ارسال تغییر نکرد.' );
		return;
	}
	$previous = ng_store_shipment( $order );
	if ( $stage === ( $previous['stage'] ?? 'none' ) && $code === ( $previous['code'] ?? '' ) ) {
		return;
	}
	if ( 'none' === $stage ) {
		$order->delete_meta_data( '_ng_confirmed_shipment' );
	} else {
		$order->update_meta_data( '_ng_confirmed_shipment', array(
			'stage' => $stage, 'code' => $code, 'user' => get_current_user_id(), 'time' => time(),
		) );
	}
	$order->save_meta_data();
}
add_action( 'woocommerce_process_shop_order_meta', 'ng_store_save_shipment', 60 );

add_filter( 'ng_account_shipping_evidence', static function ( $evidence, $order ) {
	if ( $evidence || ! ng_store_staff_tracking_enabled() || ! $order instanceof WC_Order
		|| ! get_current_user_id() || get_current_user_id() !== (int) $order->get_customer_id() ) {
		return $evidence;
	}
	$record = ng_store_shipment( $order );
	if ( ! $record ) {
		return $evidence;
	}
	return array( 'dispatched' => true, 'delivered' => 'delivered' === $record['stage'], 'tracking_code' => $record['code'] ?? '' );
}, 20, 2 );
