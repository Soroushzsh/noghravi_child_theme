<?php
/** NG02 account shell; WooCommerce myaccount/my-account.php @version 3.5.0. */
defined( 'ABSPATH' ) || exit;

$endpoint = WC()->query->get_current_endpoint();
$back_url = $endpoint ? wc_get_account_endpoint_url( 'dashboard' ) : home_url( '/' );
if ( 'view-order' === $endpoint ) {
	$back_url = wc_get_account_endpoint_url( 'orders' );
}
?>
<div class="ng-ac" dir="rtl" lang="fa">
	<div class="ng-ac-mobile-top">
		<a class="ng-ac-back" href="<?php echo esc_url( $back_url ); ?>" aria-label="<?php echo esc_attr( $endpoint ? 'بازگشت به حساب' : 'بازگشت به فروشگاه' ); ?>"><?php echo ng_account_icon( 'arrow' ); ?></a>
		<strong>حساب کاربری من</strong>
		<a href="#ng-ac-navigation" data-ng-account-menu aria-label="منوی حساب"><?php echo ng_account_icon( 'menu' ); ?></a>
	</div>
	<div class="ng-ac-layout">
		<?php do_action( 'woocommerce_account_navigation' ); ?>
		<div class="woocommerce-MyAccount-content ng-ac-main">
			<?php if ( $endpoint ) : ?>
				<div class="ng-ac-panel-title">
					<h1><?php echo esc_html( ng_account_endpoint_title( $endpoint ) ?: 'حساب کاربری من' ); ?></h1>
					<a class="ng-ac-link" href="<?php echo esc_url( $back_url ); ?>"><?php echo 'view-order' === $endpoint ? 'سفارش‌های من' : 'پیشخوان'; ?> <?php echo ng_account_icon( 'chevron' ); ?></a>
				</div>
			<?php endif; ?>
			<?php do_action( 'woocommerce_account_content' ); ?>
		</div>
	</div>
	<dialog class="ng-ac-dialog" id="ng-ac-menu-dialog" aria-labelledby="ng-ac-menu-title">
		<div class="ng-ac-dialog-head">
			<h2 id="ng-ac-menu-title">منوی حساب</h2>
			<form method="dialog"><button class="ng-ac-link" type="submit" autofocus>بستن</button></form>
		</div>
	</dialog>
</div>
