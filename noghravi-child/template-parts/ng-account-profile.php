<?php
/** Provider-supplied identity summary, not an identity form or persistence layer. */
defined( 'ABSPATH' ) || exit;

$user = wp_get_current_user();
$identity = ng_account_identity();
$name = trim( $user->first_name . ' ' . $user->last_name ) ?: $user->display_name;
$fields = array(
	array( 'phone', 'شماره موبایل ورود', $identity['mobile'] ?? '', $identity['edit_mobile_url'] ?? '', true ),
	array( 'user', 'نام و نام خانوادگی', $name, '#ng-ac-details-form', false ),
	array( 'mail', 'ایمیل', $user->user_email, '#account_email', true ),
);
?>
<section class="ng-ac-profile ng-ac-card" aria-labelledby="ng-ac-profile-title">
	<h2 id="ng-ac-profile-title">اطلاعات شخصی</h2>
	<?php foreach ( $fields as list( $icon, $label, $value, $url, $ltr ) ) : ?>
		<div class="ng-ac-profile-row">
			<span class="ng-ac-field-icon"><?php echo ng_account_icon( $icon ); ?></span>
			<div>
				<h3><?php echo esc_html( $label ); ?></h3>
				<?php if ( '' !== $value && is_string( $value ) ) : ?>
					<bdi<?php echo $ltr ? ' dir="ltr"' : ''; ?>><?php echo esc_html( $value ); ?></bdi>
				<?php else : ?>
					<span class="ng-ac-muted">در این بخش در دسترس نیست</span>
				<?php endif; ?>
			</div>
			<?php if ( is_string( $url ) && esc_url( $url ) ) : ?>
				<a class="ng-ac-link" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( 'ویرایش ' . $label ); ?>"><?php echo ng_account_icon( 'edit' ); ?><span>ویرایش</span></a>
			<?php endif; ?>
		</div>
		<?php if ( 'phone' === $icon ) do_action( 'ng_account_after_mobile_summary' ); ?>
	<?php endforeach; ?>
	<div class="ng-ac-protect"><?php echo ng_account_icon( 'headset' ); ?><p>تغییر شماره ورود باید از مسیر تأیید هویت انجام شود. برای بازیابی دسترسی با پشتیبانی فروشگاه تماس بگیرید.</p></div>
</section>
<h2 class="ng-ac-form-title" id="ng-ac-details-form">ویرایش اطلاعات حساب</h2>
