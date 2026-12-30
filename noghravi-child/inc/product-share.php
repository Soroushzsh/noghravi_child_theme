<?php
defined( 'ABSPATH' ) || exit;

add_action( 'wp', static function () {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	remove_action( 'woocommerce_single_product_summary', 'flatsome_product_mobile_next_prev_nav', 7 );
	remove_action( 'woocommerce_share', 'flatsome_product_share', 10 );
	add_action( 'woocommerce_share', 'ng_render_product_share', 10 );
}, 20 );

add_action( 'wp_enqueue_scripts', static function () {
	$is_product = function_exists( 'is_product' ) && is_product();
	$wishlist_page_id = defined( 'YITH_WCWL' ) ? (int) get_option( 'yith_wcwl_wishlist_page_id' ) : 0;
	if ( ! $is_product && ( $wishlist_page_id <= 0 || ! is_page( $wishlist_page_id ) ) ) {
		return;
	}

	$version = wp_get_theme()->get( 'Version' );
	$base    = get_stylesheet_directory_uri() . '/assets/ng/';
	wp_enqueue_style( 'ng-product-share', $base . 'product-share.css', array( 'flatsome-main' ), $version );
	wp_enqueue_script( 'ng-product-share', $base . 'product-share.js', array(), $version, true );
}, 180 );

function ng_render_product_share() {
	$product_id = get_queried_object_id();
	if ( 'product' !== get_post_type( $product_id ) || 'publish' !== get_post_status( $product_id ) || post_password_required( $product_id ) ) {
		return;
	}

	$permalink = esc_url_raw( get_permalink( $product_id ), array( 'http', 'https' ) );
	if ( ! $permalink ) {
		return;
	}

	ng_render_share_controls( $permalink );
}

function ng_is_same_origin_share_url( $url ) {
	if ( ! is_string( $url ) || '' === $url || preg_match( '/[\x00-\x20\x7f]/', $url ) || false !== strpos( $url, '\\' ) ) {
		return false;
	}

	$link = wp_parse_url( $url );
	$home = wp_parse_url( home_url() );
	if ( ! isset( $link['scheme'], $link['host'], $home['scheme'], $home['host'] ) || isset( $link['user'] ) || isset( $link['pass'] ) ) {
		return false;
	}

	$scheme = strtolower( $link['scheme'] );
	$default_port = 'https' === $scheme ? 443 : 80;

	return in_array( $scheme, array( 'http', 'https' ), true )
		&& $scheme === strtolower( $home['scheme'] )
		&& 0 === strcasecmp( $link['host'], $home['host'] )
		&& ( $link['port'] ?? $default_port ) === ( $home['port'] ?? $default_port );
}

function ng_render_share_controls( $url, $is_wishlist = false ) {
	$subject = $is_wishlist ? 'فهرست علاقه‌مندی‌ها' : 'محصول';
	$group_label = 'اشتراک‌گذاری ' . $subject;
	$link_label = $is_wishlist ? 'پیوند فهرست علاقه‌مندی‌ها' : 'پیوند مستقیم محصول';
	$query = http_build_query( array( 'url' => $url ), '', '&', PHP_QUERY_RFC3986 );
	$items = array(
		'bale'      => array( 'اشتراک‌گذاری در بله (زبانهٔ جدید)', 'https://ble.ir/share?' . $query ),
		'telegram'  => array( 'اشتراک‌گذاری در تلگرام (زبانهٔ جدید)', 'https://t.me/share/url?' . $query ),
		'instagram' => array( 'کپی پیوند برای اینستاگرام', 'اینستاگرام' ),
		'twitter'   => array( 'اشتراک‌گذاری در توییتر (زبانهٔ جدید)', 'https://twitter.com/intent/tweet?' . $query ),
		'copy'      => array( 'کپی ' . $link_label, '' ),
	);
	?>
	<div class="ng-product-share<?php echo $is_wishlist ? ' ng-product-share--wishlist' : ''; ?>" dir="rtl" lang="fa" role="group" aria-label="<?php echo esc_attr( $group_label ); ?>" data-ng-share-subject="<?php echo esc_attr( $subject ); ?>">
		<div class="ng-product-share__actions">
			<?php foreach ( $items as $type => list( $label, $destination ) ) : ?>
				<?php if ( in_array( $type, array( 'bale', 'telegram', 'twitter' ), true ) ) : ?>
					<button class="ng-product-share__action" type="button" data-ng-share-intent="<?php echo esc_url( $destination ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>" hidden>
						<?php echo ng_product_share_icon( $type ); ?>
					</button>
				<?php else : ?>
					<button class="ng-product-share__action" type="button" data-ng-share-copy="<?php echo esc_attr( $destination ); ?>" aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>" hidden>
						<?php echo ng_product_share_icon( $type ); ?>
					</button>
				<?php endif; ?>
			<?php endforeach; ?>
		</div>
		<p class="ng-product-share__status" role="status" aria-atomic="true"></p>
		<label class="ng-product-share__manual">
			<?php echo esc_html( $link_label ); ?>
			<input class="ng-product-share__url" type="text" dir="ltr" value="<?php echo htmlspecialchars( $url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ); ?>" readonly />
		</label>
	</div>
	<?php
}

function ng_product_share_icon( $type ) {
	// All marks below are static, decorative SVG; the controls supply the names.
	$marks = array(
		'bale'      => '<path d="M12 2a9.5 9.5 0 0 0-8.2 14.3L2.5 21.5l5.2-1.3A9.5 9.5 0 1 0 12 2Z" fill="none" stroke="currentColor" stroke-width="1.7"/><text x="12" y="15" text-anchor="middle" font-size="9" font-weight="700" fill="currentColor">بله</text>',
		'telegram'  => '<path fill="currentColor" d="M21.8 3.2 2.7 10.6c-1.3.5-1.3 1.3-.2 1.6l4.9 1.5 11.4-7.2c.5-.3.9-.1.5.2l-9.2 8.3-.4 4.9c.7 0 1-.3 1.3-.6l2.4-2.3 5 3.7c.9.5 1.5.2 1.7-.8l3.2-15.2c.3-1.3-.5-2-1.5-1.5Z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="12" r="4" fill="none" stroke="currentColor" stroke-width="2"/><circle cx="17.5" cy="6.5" r="1.2" fill="currentColor"/>',
		'twitter'   => '<path fill="currentColor" d="M23.95 4.57a10 10 0 0 1-2.82.78 4.93 4.93 0 0 0 2.16-2.72 9.87 9.87 0 0 1-3.13 1.2 4.92 4.92 0 0 0-8.38 4.48A13.98 13.98 0 0 1 1.64 3.16a4.92 4.92 0 0 0 1.52 6.57 4.9 4.9 0 0 1-2.23-.62v.06a4.92 4.92 0 0 0 3.95 4.82 4.94 4.94 0 0 1-2.22.08 4.92 4.92 0 0 0 4.6 3.42A9.88 9.88 0 0 1 0 19.52a13.94 13.94 0 0 0 7.55 2.21c9.06 0 14.01-7.5 14.01-14.01l-.02-.64a10.01 10.01 0 0 0 2.41-2.51Z"/>',
		'copy'      => '<g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M10 13.5a4 4 0 0 0 6 0l3.4-3.4a4 4 0 0 0-5.7-5.7l-2 2"/><path d="M14 10.5a4 4 0 0 0-6 0l-3.4 3.4a4 4 0 0 0 5.7 5.7l2-2"/></g>',
	);

	return '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false">' . $marks[ $type ] . '</svg>';
}
