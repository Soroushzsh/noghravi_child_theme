<?php
/** NG02 dashboard; WooCommerce myaccount/dashboard.php @version 4.4.0. */
defined( 'ABSPATH' ) || exit;

$links = ng_account_links();
$orders = isset( $links['orders'] ) ? wc_get_orders( array(
	'customer_id' => get_current_user_id(),
	'status'      => array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-checkout-draft', 'wc-draft', 'wc-auto-draft', 'wc-trash' ) ),
	'limit'       => 1,
	'orderby'     => 'date',
	'order'       => 'DESC',
) ) : array();
$latest = $orders[0] ?? null;
?>
<section class="ng-ac-hello">
	<img src="<?php echo esc_url( ng_account_asset( '35.webp' ) ); ?>" alt="">
	<div>
		<h1>سلام <?php echo esc_html( $current_user->display_name ); ?> عزیز <?php echo ng_account_icon( 'spark' ); ?></h1>
		<p>به خانواده نقراوی خوش آمدید.</p>
	</div>
</section>
<div class="ng-ac-quick">
	<?php foreach ( array( 'orders', 'ng-wishlist', 'edit-account' ) as $endpoint ) : ?>
		<?php if ( isset( $links[ $endpoint ] ) ) : ?>
			<a href="<?php echo esc_url( $links[ $endpoint ][1] ); ?>"><?php echo ng_account_icon( $links[ $endpoint ][2] ) . esc_html( $links[ $endpoint ][0] ); ?></a>
		<?php endif; ?>
	<?php endforeach; ?>
	<a href="#ng-ac-navigation" data-ng-account-menu><?php echo ng_account_icon( 'menu' ); ?>بیشتر</a>
</div>
<?php if ( isset( $links['orders'] ) ) : ?>
	<div class="ng-ac-section-title">
		<h2>آخرین سفارش</h2>
		<a class="ng-ac-link" href="<?php echo esc_url( $links['orders'][1] ); ?>">همه سفارش‌ها <?php echo ng_account_icon( 'chevron' ); ?></a>
	</div>
	<?php if ( ng_account_order_owned( $latest ) ) : ?>
		<?php get_template_part( 'template-parts/ng-account-order', null, array( 'order' => $latest, 'mode' => 'latest' ) ); ?>
	<?php else : ?>
		<?php ng_account_empty_orders(); ?>
	<?php endif; ?>
<?php endif; ?>
<?php if ( isset( $links['ng-wishlist'] ) ) : ?>
	<div class="ng-ac-section-title">
		<h2>علاقه‌مندی‌های من</h2>
		<a class="ng-ac-link" href="<?php echo esc_url( $links['ng-wishlist'][1] ); ?>">مشاهده همه <?php echo ng_account_icon( 'chevron' ); ?></a>
	</div>
	<?php $saved_products = ng_account_saved_products(); ?>
	<?php if ( $saved_products ) : ?>
		<ul class="ng-ac-saved">
			<?php foreach ( $saved_products as $saved_product ) : ?>
				<li class="ng-ac-card">
					<a href="<?php echo esc_url( $saved_product->get_permalink() ); ?>">
						<div class="ng-ac-saved-image">
							<?php echo wp_kses_post( $saved_product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ) ); ?>
							<span class="ng-ac-saved-heart" role="img" aria-label="ذخیره شده"><?php echo ng_account_icon( 'heart' ); ?></span>
						</div>
						<div class="ng-ac-saved-info">
							<h3><?php echo esc_html( $saved_product->get_name() ); ?></h3>
							<div><?php echo wp_kses_post( $saved_product->get_price_html() ); ?></div>
						</div>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php else : ?>
		<div class="ng-ac-card ng-ac-empty">
			<?php echo ng_account_icon( 'heart' ); ?>
			<h3>محصولی برای نمایش نیست</h3>
			<p>برای دیدن فهرست کامل یا افزودن زیورآلات، به علاقه‌مندی‌ها بروید.</p>
		</div>
	<?php endif; ?>
<?php endif; ?>
<ul class="ng-ac-extra">
	<?php foreach ( array( 'edit-address', 'ng-support', 'customer-logout' ) as $endpoint ) : ?>
		<?php if ( isset( $links[ $endpoint ] ) ) : ?>
			<li><a href="<?php echo esc_url( $links[ $endpoint ][1] ); ?>"><?php echo ng_account_icon( $links[ $endpoint ][2] ) . esc_html( $links[ $endpoint ][0] ) . ng_account_icon( 'chevron' ); ?></a></li>
		<?php endif; ?>
	<?php endforeach; ?>
</ul>
<?php
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' );
do_action( 'woocommerce_after_my_account' );
