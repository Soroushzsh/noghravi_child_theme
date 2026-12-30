<?php
defined( 'ABSPATH' ) || exit;
$wishlist = ng_wishlist_url();
?>
<nav class="ng-dock" aria-label="پیمایش اصلی">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>" <?php if ( is_front_page() ) echo 'aria-current="page"'; ?>><?php echo ng_icon( 'home' ); ?>خانه</a>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" data-ng-open aria-haspopup="dialog"><?php echo ng_icon( 'grid' ); ?>دسته‌بندی</a>
	<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" <?php if ( is_cart() ) echo 'aria-current="page"'; ?>><?php echo ng_icon( 'bag' ) . ng_cart_count(); ?>سبد خرید</a>
	<?php if ( $wishlist ) : ?>
		<a href="<?php echo esc_url( $wishlist ); ?>" <?php if ( is_page( (int) get_option( 'yith_wcwl_wishlist_page_id' ) ) ) echo 'aria-current="page"'; ?>><?php echo ng_icon( 'heart' ); ?>علاقه‌مندی‌ها</a>
	<?php endif; ?>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" <?php if ( is_account_page() ) echo 'aria-current="page"'; ?>><?php echo ng_icon( 'user' ); ?>حساب من</a>
</nav>
