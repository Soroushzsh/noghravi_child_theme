<?php
defined( 'ABSPATH' ) || exit;

// A sibling of the WooCommerce form, never nested in it.
add_action( 'ng_account_after_mobile_summary', function () {
	if ( ! is_user_logged_in() || ! function_exists( 'ng_store_identity_adapter' ) || ! ng_store_identity_adapter() ) {
		return;
	}
	wp_enqueue_script( 'ng-private', get_stylesheet_directory_uri() . '/assets/ng/private.js', array(), wp_get_theme()->get( 'Version' ), true );
	?>
	<form class="ng-private ng-ac-profile-row" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" autocomplete="off" hidden>
		<input type="hidden" name="action" value="ng_private_code">
		<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'ng_private_code_' . get_current_user_id() ) ); ?>">
		<span class="ng-ac-field-icon"><?php echo ng_account_icon( 'identity' ); ?></span>
		<div>
			<label for="ng-private-field">کد ملی</label>
			<output dir="ltr">••••••••••</output>
			<input id="ng-private-field" dir="ltr" type="text" inputmode="numeric" name="code" maxlength="10" pattern="[0-9۰-۹٠-٩]{10}" autocomplete="off" placeholder="۱۰ رقم" hidden disabled required>
		</div>
		<button type="button" class="ng-ac-link" data-reveal>نمایش</button>
		<button type="button" class="ng-ac-link" data-edit>ویرایش</button>
		<button type="submit" class="ng-ac-button" hidden>ذخیره</button>
		<small role="status"></small>
	</form>
	<?php
} );
