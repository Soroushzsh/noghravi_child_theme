<?php
defined( 'ABSPATH' ) || exit;
if ( ng_auth_screen() ) {
	return;
}
$wishlist = ng_wishlist_url();
$links    = ng_store_links();
?>
<header class="ng-mast" id="header">
	<div class="ng-wide ng-top">
		<a class="ng-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo ng_logo(); ?></a>
		<form role="search" class="ng-search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<input type="hidden" name="post_type" value="product">
			<button aria-label="جستجو" type="submit"><?php echo ng_icon( 'search' ); ?></button>
			<input id="ng-query" type="search" name="s" aria-label="جستجو در محصولات نقراوی" value="<?php echo get_search_query(); ?>" placeholder="جستجو در محصولات نقراوی…" required>
			<label for="ng-query">جستجو در <?php echo ng_logo(); ?></label>
		</form>
		<a class="ng-help" aria-label="پشتیبانی در بله" href="<?php echo esc_url( ng_support_url() ); ?>"><?php echo ng_icon( 'headset' ); ?></a>
		<div class="ng-tools">
			<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php echo ng_icon( 'user' ); ?><?php echo is_user_logged_in() ? 'حساب من' : 'ورود / ثبت‌نام'; ?></a>
			<?php if ( $wishlist ) :
				$count = function_exists( 'yith_wcwl_wishlists' ) ? yith_wcwl_wishlists()->count_items_in_wishlist() : YITH_WCWL()->count_products();
				?>
				<a href="<?php echo esc_url( $wishlist ); ?>" aria-label="علاقه‌مندی‌ها"><?php echo ng_icon( 'heart' ); ?><i class="wishlist-icon ng-wish-source" hidden <?php if ( $count ) echo 'data-icon-label="' . absint( $count ) . '"'; ?>></i><b class="ng-count ng-wish-count"><?php echo $count ? esc_html( ng_digits( $count ) ) : ''; ?></b></a>
			<?php endif; ?>
			<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="سبد خرید"><?php echo ng_icon( 'bag' ) . ng_cart_count(); ?></a>
		</div>
	</div>
	<nav class="ng-wide ng-menu" aria-label="فروشگاه">
		<a href="<?php echo esc_url( $links['shop'][2] ); ?>" data-ng-open aria-haspopup="dialog"><?php echo ng_icon( 'menu' ); ?>دسته‌بندی محصولات<?php echo ng_icon( 'chevron' ); ?></a>
		<?php foreach ( $links as $key => $link ) : ?>
			<a href="<?php echo esc_url( $link[2] ); ?>"><?php echo ( 'gift' === $key ? ng_icon( 'gift' ) : '' ) . esc_html( $link[0] ); ?></a>
		<?php endforeach; ?>
		<a href="<?php echo esc_url( ng_support_url() ); ?>"><?php echo ng_icon( 'headset' ); ?>پشتیبانی در بله</a>
	</nav>
	<?php do_action( 'flatsome_header_wrapper' ); ?>
</header>
<?php get_template_part( 'template-parts/ng-browse' ); ?>
