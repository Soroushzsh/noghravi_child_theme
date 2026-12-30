<?php
/**
 * YITH WooCommerce Wishlist share controls (Flatsome template override).
 */
defined( 'ABSPATH' ) || exit;
defined( 'YITH_WCWL' ) || exit;

// Keep YITH in charge of who gets a share link. Never construct a substitute.
if ( 'yes' !== get_option( 'yith_wcwl_enable_share' )
	|| ! is_object( $wishlist ?? null )
	|| ! is_callable( array( $wishlist, 'has_privacy' ) )
	|| false !== $wishlist->has_privacy( 'private' ) ) {
	return;
}

$ng_share_flags = array(
	$share_facebook_enabled ?? false,
	$share_twitter_enabled ?? false,
	$share_pinterest_enabled ?? false,
	$share_email_enabled ?? false,
	$share_whatsapp_enabled ?? false,
	$share_url_enabled ?? false,
);
$ng_sharing_enabled = false;
foreach ( $ng_share_flags as $ng_share_flag ) {
	if ( in_array( $ng_share_flag, array( true, 'yes', 1, '1' ), true ) ) {
		$ng_sharing_enabled = true;
		break;
	}
}
if ( ! $ng_sharing_enabled || ! ng_is_same_origin_share_url( $share_link_url ?? null ) ) {
	return;
}

do_action( 'yith_wcwl_before_wishlist_share', $wishlist );
ng_render_share_controls( $share_link_url, true );
do_action( 'yith_wcwl_after_share_buttons', $share_link_url, $share_title ?? '', $share_link_title ?? '' );
do_action( 'yith_wcwl_after_wishlist_share', $wishlist );
