<?php
/** Persian account presentation. WooCommerce and the configured providers own all writes. */
defined( 'ABSPATH' ) || exit;

add_filter( 'body_class', 'ng_account_body_classes' );
add_filter( 'template_include', 'ng_account_page_template', 30 );
add_filter( 'woocommerce_account_menu_items', 'ng_account_menu_items', 100 );
add_action( 'woocommerce_before_edit_account_form', 'ng_account_profile_summary', 20 );
add_action( 'wp', 'ng_account_setup_page' );

function ng_account_standalone_auth() {
	return is_account_page() && ! is_user_logged_in()
		&& ! is_wc_endpoint_url( 'lost-password' )
		&& ! is_wc_endpoint_url( 'order-withdrawal' )
		&& ! isset( $_GET['wc_verify_email_key'], $_GET['wc_verify_email_user'] );
}

function ng_account_body_classes( $classes ) {
	if ( is_account_page() ) {
		$classes[] = 'ng-account-page';
		if ( ng_account_standalone_auth() ) {
			$classes[] = 'ng-account-auth';
		} elseif ( is_user_logged_in() && ! is_wc_endpoint_url( 'lost-password' ) ) {
			$classes[] = 'ng-account-member';
		}
	}
	return $classes;
}

function ng_account_page_template( $template ) {
	if ( is_account_page() && in_array( basename( $template ), array( 'page.php', 'page-my-account.php' ), true ) ) {
		// Flatsome's My Account page adds a second sidebar and leaves the WC navigation template empty.
		return get_stylesheet_directory() . '/template-parts/ng-account-page.php';
	}
	return $template;
}

function ng_account_setup_page() {
	if ( is_account_page() ) {
		remove_action( 'woocommerce_account_dashboard', 'flatsome_my_account_dashboard' );
		// Keep notices in the WC content/form, not between the global header and the account layout.
		remove_action( 'flatsome_after_header', 'flatsome_woocommerce_add_notice', 100 );
	}
}

function ng_account_menu_items( $items ) {
	unset( $items['downloads'] );
	if ( ! is_account_page() ) {
		return $items;
	}
	$labels = array(
		'dashboard'       => 'پیشخوان',
		'orders'          => 'سفارش‌های من',
		'edit-address'    => 'نشانی‌ها',
		'edit-account'    => 'جزئیات حساب',
		'payment-methods' => 'روش‌های پرداخت',
	);
	foreach ( $items as $endpoint => $label ) {
		$items[ $endpoint ] = $labels[ $endpoint ] ?? $label;
	}
	return $items;
}

function ng_account_asset( $filename ) {
	return get_stylesheet_directory_uri() . '/assets/ng/' . $filename;
}

function ng_account_icon( $name ) {
	// ng_icon() is the trusted, theme-owned SVG renderer.
	return '<span class="ng-ac-icon" aria-hidden="true">' . ng_icon( $name ) . '</span>';
}

function ng_account_digits( $text ) {
	return strtr( (string) $text, array_combine( range( 0, 9 ), preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ) ) );
}

function ng_account_links() {
	$links = array();
	$icons = array( 'dashboard' => 'home', 'orders' => 'box', 'edit-address' => 'pin', 'edit-account' => 'user' );
	foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
		if ( 'customer-logout' === $endpoint ) {
			continue;
		}
		$links[ $endpoint ] = array( $label, wc_get_account_endpoint_url( $endpoint ), $icons[ $endpoint ] ?? 'grid' );
		if ( 'orders' === $endpoint && ( $wishlist = ng_wishlist_url() ) ) {
			$links['ng-wishlist'] = array( 'علاقه‌مندی‌ها', $wishlist, 'heart' );
		}
	}
	if ( ! isset( $links['ng-wishlist'] ) && ( $wishlist = ng_wishlist_url() ) ) {
		$links['ng-wishlist'] = array( 'علاقه‌مندی‌ها', $wishlist, 'heart' );
	}
	if ( $support = ng_support_url() ) {
		$links['ng-support'] = array( 'پشتیبانی', $support, 'headset' );
	}
	if ( get_option( 'woocommerce_logout_endpoint', 'customer-logout' ) ) {
		$links['customer-logout'] = array( 'خروج از حساب', wc_get_account_endpoint_url( 'customer-logout' ), 'logout' );
	}
	return $links;
}

function ng_account_identity() {
	$user_id = get_current_user_id();
	if ( ! $user_id ) {
		return array();
	}
	$identity = array();
	if ( apply_filters( 'ng_account_use_digits_forms', false ) && function_exists( 'digits_get_mobile' ) ) {
		$mobile = digits_get_mobile( $user_id );
		if ( is_string( $mobile ) && '' !== $mobile ) {
			$identity['mobile'] = ng_account_digits( $mobile );
		}
	}
	return (array) apply_filters( 'ng_account_identity_summary', $identity, $user_id );
}

function ng_account_saved_products() {
	$user_id = get_current_user_id();
	if ( ! $user_id || ! is_user_logged_in() || ! is_callable( array( 'YITH_WCWL_Wishlist_Factory', 'get_default_wishlist' ) ) ) {
		return array();
	}
	$wishlist = YITH_WCWL_Wishlist_Factory::get_default_wishlist( $user_id, 'read' );
	if ( ! $wishlist instanceof YITH_WCWL_Wishlist || (int) $wishlist->get_user_id() !== $user_id ) {
		return array();
	}
	$products = array();
	foreach ( $wishlist->get_items( 4 ) as $item ) {
		$product = $item instanceof YITH_WCWL_Wishlist_Item ? $item->get_product() : null;
		if ( $product instanceof WC_Product && 'publish' === $product->get_status() && $product->is_visible() && $product->get_permalink() ) {
			$products[] = $product;
		}
	}
	return $products;
}

function ng_account_order_owned( $order ) {
	$user_id = get_current_user_id();
	return $user_id && $order instanceof WC_Order && $user_id === (int) $order->get_customer_id();
}

function ng_account_order_state( WC_Order $order ) {
	if ( ! ng_account_order_owned( $order ) ) {
		return array();
	}
	// Only an approved provider/fulfillment adapter should set these flags. A tracking
	// number, sent SMS, payment confirmation or "completed" status is not delivery evidence.
	$shipping = (array) apply_filters( 'ng_account_shipping_evidence', array(), $order );
	$dispatched = true === ( $shipping['dispatched'] ?? false );
	$delivered  = true === ( $shipping['delivered'] ?? false );
	$tracking   = is_string( $shipping['tracking_code'] ?? null ) ? trim( $shipping['tracking_code'] ) : '';
	if ( '' === $tracking && defined( 'SMSIR_VERSION' ) && apply_filters( 'ng_account_show_smsir_tracking_code', false, $order ) ) {
		$code = $order->get_meta( '_smsir_tracking_code' );
		$tracking = is_string( $code ) ? trim( $code ) : '';
	}
	$status     = $order->get_status();
	$labels     = array(
		'pending' => 'در انتظار پرداخت', 'on-hold' => 'در انتظار بررسی', 'processing' => 'در حال آماده‌سازی',
		'completed' => 'تکمیل سفارش', 'failed' => 'پرداخت ناموفق', 'cancelled' => 'لغو شده', 'refunded' => 'بازپرداخت شده',
	);
	$stages     = array( array( 'box', 'ثبت سفارش' ) );
	if ( 'processing' === $status ) {
		$stages[] = array( 'bag', 'آماده‌سازی' );
	}
	if ( $dispatched ) {
		$stages[] = array( 'truck', 'ارسال شده' );
	}
	if ( $delivered ) {
		$stages[] = array( 'home', 'تحویل شده' );
	}
	$label = $labels[ $status ] ?? wc_get_order_status_name( $status );
	$tone  = 'completed' === $status ? 'good' : 'neutral';
	if ( in_array( $status, array( 'processing', 'on-hold', 'pending' ), true ) ) {
		$tone = 'waiting';
	}
	if ( in_array( $status, array( 'failed', 'cancelled', 'refunded' ), true ) ) {
		$tone = 'alert';
	} elseif ( $delivered || $dispatched ) {
		$label = $delivered ? 'تحویل شده' : 'ارسال شده';
		$tone  = $delivered ? 'good' : 'waiting';
	}
	return array(
		'label'    => $label,
		'tone'     => $tone,
		'stages'   => $stages,
		'tracking' => $tracking,
		'partial'  => 'refunded' !== $status && (float) $order->get_total_refunded() > 0,
	);
}

function ng_account_profile_summary() {
	if ( ! is_account_page() || ! is_user_logged_in() ) {
		return;
	}
	get_template_part( 'template-parts/ng-account-profile' );
}

function ng_account_endpoint_title( $endpoint ) {
	$titles = array(
		'orders' => 'سفارش‌های من', 'view-order' => 'جزئیات سفارش', 'edit-address' => 'نشانی‌ها',
		'edit-account' => 'جزئیات حساب', 'payment-methods' => 'روش‌های پرداخت',
	);
	return $titles[ $endpoint ] ?? ( $endpoint ? WC()->query->get_endpoint_title( $endpoint ) : '' );
}

function ng_account_empty_orders() {
	?>
	<div class="ng-ac-card ng-ac-empty">
		<?php echo ng_account_icon( 'box' ); ?>
		<h2>هنوز سفارشی ندارید</h2>
		<p>خریدهای شما در این بخش نمایش داده می‌شوند.</p>
		<a class="ng-ac-button" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">مشاهده محصولات <?php echo ng_account_icon( 'chevron' ); ?></a>
	</div>
	<?php
}
