<?php
/** NG02 order cards; WooCommerce myaccount/orders.php @version 9.5.0. */
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders );
$columns = wc_get_account_orders_columns();
$has_owned_orders = false;
if ( $has_orders ) :
	?>
	<div class="ng-ac-orders">
		<?php foreach ( $customer_orders->orders as $customer_order ) : ?>
			<?php
			$order = wc_get_order( $customer_order );
			if ( ! ng_account_order_owned( $order ) ) {
				continue;
			}
			$has_owned_orders = true;
			get_template_part( 'template-parts/ng-account-order', null, array(
				'order' => $order,
				'mode' => 'list',
				'columns' => $columns,
				'wp_button_class' => $wp_button_class,
			) );
			?>
		<?php endforeach; ?>
	</div>
	<?php do_action( 'woocommerce_before_account_orders_pagination' ); ?>
	<?php if ( $current_page > 1 || $current_page < (int) $customer_orders->max_num_pages ) : ?>
		<nav class="woocommerce-pagination woocommerce-pagination--without-numbers woocommerce-Pagination ng-ac-pagination" aria-label="صفحه‌های سفارش‌ها">
			<?php if ( $current_page > 1 ) : ?>
				<a class="woocommerce-button woocommerce-button--previous woocommerce-Button woocommerce-Button--previous button<?php echo esc_attr( $wp_button_class ); ?>" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page - 1 ) ); ?>">صفحه قبل</a>
			<?php endif; ?>
			<?php if ( $current_page < (int) $customer_orders->max_num_pages ) : ?>
				<a class="woocommerce-button woocommerce-button--next woocommerce-Button woocommerce-Button--next button<?php echo esc_attr( $wp_button_class ); ?>" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', $current_page + 1 ) ); ?>">صفحه بعد</a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
<?php endif; ?>
<?php
if ( ! $has_owned_orders ) {
	if ( $current_page > 1 && $has_orders ) {
		wc_print_notice( 'سفارشی در این صفحه نیست.', 'notice' );
	} else {
		ng_account_empty_orders();
	}
}
do_action( 'woocommerce_after_account_orders', $has_orders );
