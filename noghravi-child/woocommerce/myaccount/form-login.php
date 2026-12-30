<?php
/** NG02 wrapper around Flatsome's form-login.php (WooCommerce @version 9.9.0). */
defined( 'ABSPATH' ) || exit;

$parent_form = get_template_directory() . '/woocommerce/myaccount/form-login.php';
if ( ! ng_account_standalone_auth() ) {
	require $parent_form;
	return;
}

$account_url = wc_get_page_permalink( 'myaccount' );
$digits_enabled = apply_filters( 'ng_account_use_digits_forms', false ) && shortcode_exists( 'df-form-login' );
$register_enabled = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' )
	&& ( ! $digits_enabled || ( shortcode_exists( 'df-form-signup' ) && 1 === (int) get_option( 'dig_enable_registration', 1 ) ) );
// These switches select presentation only. The provider and WC still validate the request.
$is_register = $register_enabled && ( isset( $_POST['register'] ) || 'register' === ( $_GET['ng-auth'] ?? '' ) );
$password_fallback = 'password' === ( $_GET['ng-login'] ?? '' );
$shortcode = $is_register ? '[df-form-signup]' : '[df-form-login]';
$digits_form = $digits_enabled && ! $password_fallback && ( ! $is_register || shortcode_exists( 'df-form-signup' ) ) ? do_shortcode( $shortcode ) : '';
$uses_digits = '' !== trim( $digits_form );
$switch_url = $is_register ? $account_url : add_query_arg( 'ng-auth', 'register', $account_url );
$password_url = add_query_arg( 'ng-login', 'password', $account_url );
$social_enabled = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' )
	&& ( is_nextend_facebook_login() || is_nextend_google_login() );
?>
<section class="ng-ac-auth-scene <?php echo $is_register ? 'ng-ac-auth-register' : 'ng-ac-auth-login'; ?>" dir="rtl" lang="fa">
	<div class="ng-ac-auth-visual">
		<img src="<?php echo esc_url( ng_account_asset( $is_register ? '54.webp' : '18.webp' ) ); ?>" alt="">
	</div>
	<div class="ng-ac-auth-shell">
		<div class="ng-ac-auth-top">
			<a class="ng-ac-back" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo ng_account_icon( 'arrow' ); ?>بازگشت به فروشگاه</a>
			<?php if ( $support_url = ng_support_url() ) : ?>
				<a href="<?php echo esc_url( $support_url ); ?>"><?php echo ng_account_icon( 'headset' ); ?>پشتیبانی</a>
			<?php endif; ?>
		</div>
		<div class="ng-ac-auth-box">
			<a class="ng-ac-auth-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( ng_account_asset( '0.svg' ) ); ?>" alt="نقراوی"></a>
			<div class="ng-ac-auth-lead">
				<h1><?php echo $is_register ? 'ثبت‌نام در نقراوی' : 'ورود به نقراوی'; ?></h1>
				<p>
					<?php if ( $uses_digits ) : ?>
						<?php echo $is_register ? 'برای ساخت حساب، شماره موبایل خود را وارد کنید.' : 'برای ورود به حساب، شماره موبایل خود را وارد کنید.'; ?>
					<?php else : ?>
						<?php echo $is_register ? 'برای ساخت حساب، اطلاعات زیر را وارد کنید.' : 'برای ورود به حساب، اطلاعات خود را وارد کنید.'; ?>
					<?php endif; ?>
				</p>
			</div>
			<?php
			if ( $social_enabled && 'top' === get_theme_mod( 'social_login_pos', 'top' ) ) {
				wc_get_template( 'myaccount/header.php' );
			}
			if ( $uses_digits ) {
				do_action( 'woocommerce_before_customer_login_form' );
				echo $digits_form; // Trusted vendor shortcode; do not strip markup needed by its form.
				do_action( 'woocommerce_after_customer_login_form' );
			} else {
				require $parent_form;
			}
			if ( $social_enabled && 'bottom' === get_theme_mod( 'social_login_pos', 'top' ) ) {
				wc_get_template( 'myaccount/header.php' );
			}
			?>
			<?php if ( $register_enabled ) : ?>
				<p class="ng-ac-auth-switch">
					<?php echo $is_register ? 'قبلاً ثبت‌نام کرده‌اید؟' : 'حساب کاربری ندارید؟'; ?>
					<a href="<?php echo esc_url( $switch_url ); ?>"><?php echo $is_register ? 'وارد شوید' : 'ثبت‌نام کنید'; ?></a>
				</p>
			<?php endif; ?>
			<?php if ( $uses_digits && ! $is_register ) : ?>
				<p class="ng-ac-auth-switch"><a href="<?php echo esc_url( $password_url ); ?>">ورود با نام کاربری یا ایمیل</a></p>
			<?php elseif ( $digits_enabled && $password_fallback ) : ?>
				<p class="ng-ac-auth-switch"><a href="<?php echo esc_url( $account_url ); ?>">ورود با شماره موبایل</a></p>
			<?php endif; ?>
		</div>
	</div>
</section>
