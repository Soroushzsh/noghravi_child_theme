<?php
/** Shared owned-order summary, with an evidence-only milestone list. */
defined( 'ABSPATH' ) || exit;

$account_order = $args['order'] ?? null;
if ( ! ng_account_order_owned( $account_order ) ) {
	return;
}
$state = ng_account_order_state( $account_order );
$mode = $args['mode'] ?? 'latest';
$detail = 'detail' === $mode;
$latest = 'latest' === $mode;
$columns = $args['columns'] ?? array_fill_keys( array( 'order-number', 'order-date', 'order-status', 'order-total', 'order-actions' ), '' );
$column_actions = array();
if ( 'list' === $mode ) {
	foreach ( $columns as $key => $label ) {
		if ( has_action( 'woocommerce_my_account_my_orders_column_' . $key ) ) {
			$column_actions[ $key ] = $label;
			unset( $columns[ $key ] );
		}
	}
}
$date = $account_order->get_date_created();
$number = ng_account_digits( $account_order->get_order_number() );
?>
<section class="ng-ac-card ng-ac-order">
	<div class="ng-ac-order-summary">
		<div class="ng-ac-order-meta">
			<?php if ( isset( $columns['order-number'] ) ) : ?>
				<h2>
					<?php if ( $detail ) : ?>
						سفارش <bdi dir="ltr">#<?php echo esc_html( $number ); ?></bdi>
					<?php else : ?>
						<a href="<?php echo esc_url( $account_order->get_view_order_url() ); ?>">سفارش <bdi dir="ltr">#<?php echo esc_html( $number ); ?></bdi></a>
					<?php endif; ?>
				</h2>
			<?php endif; ?>
			<?php if ( $date && isset( $columns['order-date'] ) ) : ?>
				<time datetime="<?php echo esc_attr( $date->date( 'c' ) ); ?>"><?php echo esc_html( ng_account_digits( wc_format_datetime( $date ) ) ); ?></time>
			<?php endif; ?>
		</div>
		<?php if ( isset( $columns['order-status'] ) ) : ?>
			<span class="ng-ac-status ng-ac-status--<?php echo esc_attr( $state['tone'] ); ?>"><?php echo ng_account_icon( 'box' ) . esc_html( $state['label'] ); ?></span>
		<?php endif; ?>
	</div>
	<?php if ( $latest || $detail ) : ?>
		<ol class="ng-ac-tracker" aria-label="مراحل ثبت‌شده سفارش">
			<?php foreach ( $state['stages'] as $index => list( $icon, $label ) ) : ?>
				<li<?php echo $index === count( $state['stages'] ) - 1 ? ' class="ng-ac-tracker-last"' : ''; ?>>
					<?php echo ng_account_icon( $icon ) . esc_html( $label ); ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>
	<?php if ( $detail && '' !== $state['tracking'] ) : ?>
		<div class="ng-ac-tracking"><strong>کد رهگیری</strong><bdi dir="ltr"><?php echo esc_html( $state['tracking'] ); ?></bdi></div>
	<?php endif; ?>
	<?php if ( $state['partial'] ) : ?>
		<div class="ng-ac-partial"><span>بازپرداخت بخشی از سفارش:</span> <?php echo wp_kses_post( wc_price( $account_order->get_total_refunded(), array( 'currency' => $account_order->get_currency() ) ) ); ?></div>
	<?php endif; ?>
	<?php if ( $detail ) : ?>
		<?php if ( $support_url = ng_support_url() ) : ?>
			<a class="ng-ac-link" href="<?php echo esc_url( $support_url ); ?>"><?php echo ng_account_icon( 'headset' ); ?> پشتیبانی سفارش</a>
		<?php endif; ?>
	<?php else : ?>
		<div class="ng-ac-order-brief">
			<?php if ( isset( $columns['order-total'] ) ) : ?>
				<div class="ng-ac-thumbs" aria-hidden="true">
					<?php foreach ( array_slice( $account_order->get_items(), 0, 3 ) as $item ) : ?>
						<?php if ( $product = $item->get_product() ) : ?>
							<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ) ); ?>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
				<div class="ng-ac-total">
					<small><?php echo esc_html( ng_account_digits( max( 0, $account_order->get_item_count() - abs( $account_order->get_item_count_refunded() ) ) ) ); ?> کالا</small>
					<div><?php echo wp_kses_post( $account_order->get_formatted_order_total() ); ?></div>
				</div>
			<?php endif; ?>
			<?php if ( isset( $columns['order-actions'] ) ) : ?>
				<div class="ng-ac-order-actions">
					<?php if ( $latest ) : ?>
						<a class="ng-ac-button" href="<?php echo esc_url( $account_order->get_view_order_url() ); ?>">پیگیری سفارش <?php echo ng_account_icon( 'chevron' ); ?></a>
					<?php else : ?>
						<?php foreach ( wc_get_account_orders_actions( $account_order ) as $key => $action ) : ?>
							<a class="woocommerce-button button<?php echo esc_attr( $args['wp_button_class'] ?? '' ); ?> <?php echo esc_attr( sanitize_html_class( $key ) ); ?>" href="<?php echo esc_url( $action['url'] ); ?>" aria-label="<?php echo esc_attr( $action['aria-label'] ?? $action['name'] . '، سفارش ' . $number ); ?>"><?php echo esc_html( 'view' === $key ? 'جزئیات سفارش' : $action['name'] ); ?></a>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php foreach ( $column_actions as $key => $label ) : ?>
		<div class="ng-ac-order-extension woocommerce-orders-table__cell-<?php echo esc_attr( sanitize_html_class( $key ) ); ?>">
			<strong><?php echo esc_html( $label ); ?></strong>
			<?php do_action( 'woocommerce_my_account_my_orders_column_' . $key, $account_order ); ?>
		</div>
	<?php endforeach; ?>
</section>
