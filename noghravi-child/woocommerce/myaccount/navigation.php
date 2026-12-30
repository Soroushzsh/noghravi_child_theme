<?php
/** NG02 navigation; WooCommerce myaccount/navigation.php @version 9.3.0. */
defined( 'ABSPATH' ) || exit;

$user = wp_get_current_user();
$identity = ng_account_identity();
$mobile = is_string( $identity['mobile'] ?? null ) ? $identity['mobile'] : '';
do_action( 'woocommerce_before_account_navigation' );
?>
<aside id="ng-ac-navigation" class="ng-ac-navigation ng-ac-card" tabindex="-1">
	<div class="ng-ac-identity">
		<span class="ng-ac-avatar"><?php echo ng_account_icon( 'user' ); ?></span>
		<div class="ng-ac-identity-text">
			<strong><?php echo esc_html( $user->display_name ); ?></strong>
			<?php if ( '' !== $mobile ) : ?>
				<br><bdi dir="ltr"><?php echo esc_html( $mobile ); ?></bdi>
			<?php endif; ?>
		</div>
		<a class="ng-ac-edit" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>" aria-label="ویرایش حساب"><?php echo ng_account_icon( 'edit' ); ?></a>
	</div>
	<nav class="woocommerce-MyAccount-navigation" aria-label="صفحه‌های حساب کاربری">
		<ul>
			<?php foreach ( ng_account_links() as $endpoint => list( $label, $url, $icon ) ) : ?>
				<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
					<a href="<?php echo esc_url( $url ); ?>" <?php echo wc_is_current_account_menu_item( $endpoint ) ? 'aria-current="page"' : ''; ?>>
						<?php echo ng_account_icon( $icon ) . esc_html( $label ); ?>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
	</nav>
</aside>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>
