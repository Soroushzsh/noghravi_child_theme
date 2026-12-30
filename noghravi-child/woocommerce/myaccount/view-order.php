<?php
/** NG02 view order; WooCommerce myaccount/view-order.php @version 10.6.0. */
defined( 'ABSPATH' ) || exit;

if ( ! ng_account_order_owned( $order ) ) {
	wc_print_notice( 'این سفارش در دسترس نیست.', 'error' );
	return;
}
get_template_part( 'template-parts/ng-account-order', null, array( 'order' => $order, 'mode' => 'detail' ) );

// Keep extension-supplied status text; the redesigned card replaces only the default prose.
if ( has_filter( 'woocommerce_order_details_status' ) ) {
	$date = $order->get_date_created();
	$text = sprintf(
		'سفارش %1$s در %2$s ثبت شده است. وضعیت: %3$s.',
		'<mark class="order-number">' . esc_html( ng_account_digits( $order->get_order_number() ) ) . '</mark>',
		'<mark class="order-date">' . esc_html( $date ? ng_account_digits( wc_format_datetime( $date ) ) : '—' ) . '</mark>',
		'<mark class="order-status">' . esc_html( wc_get_order_status_name( $order->get_status() ) ) . '</mark>'
	);
	echo '<p>' . wp_kses_post( apply_filters( 'woocommerce_order_details_status', $text, $order ) ) . '</p>';
}

$notes = $order->get_customer_order_notes();
if ( $notes ) :
	?>
	<section class="ng-ac-card ng-ac-notes">
		<h2>به‌روزرسانی‌های سفارش</h2>
		<ol class="woocommerce-OrderUpdates commentlist notes">
			<?php foreach ( $notes as $note ) : ?>
				<li class="woocommerce-OrderUpdate comment note">
					<div class="woocommerce-OrderUpdate-inner comment_container">
						<div class="woocommerce-OrderUpdate-text comment-text">
							<p class="woocommerce-OrderUpdate-meta meta"><?php echo esc_html( ng_account_digits( date_i18n( 'j F Y، H:i', strtotime( $note->comment_date ) ) ) ); ?></p>
							<div class="woocommerce-OrderUpdate-description description"><?php echo wp_kses_post( wpautop( wptexturize( $note->comment_content ) ) ); ?></div>
						</div>
					</div>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>
<?php endif; ?>
<div class="ng-ac-card ng-ac-receipt">
	<?php do_action( 'woocommerce_view_order', $order_id ); ?>
</div>
