<?php
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', static function () {
	add_theme_page( 'دموی نقراوی', 'دموی نقراوی', 'manage_options', 'ng-demo', 'ng_demo_screen' );
} );

function ng_demo_allowed() {
	return current_user_can( 'manage_options' ) && current_user_can( 'edit_theme_options' )
		&& current_user_can( 'edit_pages' ) && current_user_can( 'upload_files' );
}

function ng_demo_page() {
	$pages = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => array( 'draft', 'pending', 'publish', 'private', 'future', 'trash' ),
		'meta_key'       => '_ng_demo_page',
		'meta_value'     => '1',
		'posts_per_page' => 1,
	) );
	return $pages ? $pages[0] : null;
}

function ng_demo_is_front( $id ) {
	return 'page' === get_option( 'show_on_front' ) && $id === (int) get_option( 'page_on_front' );
}

// Bind each operation to the page and Reading settings shown to this administrator.
function ng_demo_nonce( $step, $page ) {
	$state = array(
		$page ? $page->ID : 0, $page ? $page->post_modified_gmt : '', $page ? $page->post_status : '',
		$page ? $page->post_content : '',
		get_option( 'show_on_front' ), (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ),
	);
	return 'ng-demo-' . $step . '-' . hash( 'sha256', wp_json_encode( $state ) );
}

function ng_demo_button( $step, $page, $label, $confirm = '' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="ng_demo_setup">
		<input type="hidden" name="step" value="<?php echo esc_attr( $step ); ?>">
		<?php wp_nonce_field( ng_demo_nonce( $step, $page ), 'ng_nonce_' . $step, false ); ?>
		<?php if ( $confirm ) : ?>
			<p><label><input type="checkbox" name="confirm" value="yes" required> <?php echo esc_html( $confirm ); ?></label></p>
		<?php endif; ?>
		<?php submit_button( $label, 'menu' === $step ? 'secondary' : 'primary', 'ng_submit_' . $step ); ?>
	</form>
	<?php
}

function ng_demo_screen() {
	if ( ! ng_demo_allowed() ) {
		wp_die( 'دسترسی کافی ندارید.' );
	}
	$page = ng_demo_page();
	?>
	<div class="wrap" lang="fa" dir="rtl">
		<h1>دموی نقراوی</h1>
		<p>روی سایت آزمایشی و پس از پشتیبان‌گیری اجرا کنید. محصولات، قیمت‌ها و سفارش‌ها تغییر نمی‌کنند.</p>
		<?php if ( ! function_exists( 'wc_get_page_permalink' ) || ! taxonomy_exists( 'product_cat' ) ) : ?>
			<p role="alert">ابتدا ووکامرس را فعال و برگهٔ فروشگاه را تنظیم کنید.</p>
		<?php elseif ( ! $page ) : ?>
			<h2>ساخت صفحهٔ نخست</h2>
			<p>دو اسلایدر، دسته‌بندی‌ها، محصولات فروشگاه، کالکشن‌ها و راهنمای هدیه در یک پیش‌نویس قابل ویرایش ساخته می‌شوند. تصاویر موجود در صورت تطابق استفاده می‌شوند و بقیه از پوسته به کتابخانه اضافه می‌شوند.</p>
			<p>صفحهٔ نخست فعلی تغییر نمی‌کند. اگر دسته‌ای پیدا نشود، دکمهٔ آن به جست‌وجوی محصولات می‌رود.</p>
			<?php ng_demo_button( 'prepare', null, 'ساخت پیش‌نویس دمو' ); ?>
		<?php elseif ( 'trash' === $page->post_status ) : ?>
			<p>برگهٔ دمو در زباله‌دان است. برای ادامه آن را از بخش برگه‌ها بازیابی کنید.</p>
		<?php elseif ( current_user_can( 'edit_post', $page->ID ) ) : ?>
			<h2><?php echo esc_html( get_the_title( $page ) ); ?></h2>
			<?php if ( 'draft' === $page->post_status ) : ?>
				<p role="status">پیش‌نویس آماده است. صفحهٔ نخست هنوز تغییر نکرده است.</p>
			<?php endif; ?>
			<p><a class="button" href="<?php echo esc_url( get_preview_post_link( $page ) ); ?>">پیش‌نمایش دمو</a>
			<a class="button" href="<?php echo esc_url( get_edit_post_link( $page->ID ) ); ?>">ویرایش برگه</a></p>
			<p>پیش از انتشار، لینک‌ها و تصاویر را بررسی کنید. برای تغییر اسلایدها و ترتیب بخش‌ها از UX Builder استفاده کنید.</p>
			<?php if ( ng_demo_is_front( $page->ID ) && 'publish' === $page->post_status ) : ?>
				<p role="status">دمو به‌عنوان صفحهٔ نخست فعال است. <a href="<?php echo esc_url( home_url( '/' ) ); ?>">مشاهدهٔ سایت</a></p>
			<?php elseif ( current_user_can( 'publish_pages' ) && in_array( $page->post_status, array( 'draft', 'publish' ), true ) ) : ?>
				<p>صفحهٔ نخست فعلی: <strong><?php echo 'page' === get_option( 'show_on_front' ) ? esc_html( get_the_title( (int) get_option( 'page_on_front' ) ) ) : 'آخرین نوشته‌ها'; ?></strong></p>
				<?php ng_demo_button( 'publish', $page, 'انتشار و تنظیم صفحهٔ نخست', 'دمو را بررسی کردم و می‌خواهم جایگزین صفحهٔ نخست شود. برگهٔ قبلی حذف نمی‌شود.' ); ?>
			<?php endif; ?>
			<h2>فهرست دسته‌بندی‌ها</h2>
			<?php if ( has_nav_menu( 'ng-categories' ) ) : ?>
				<p role="status">فهرست فعال است. <a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">ویرایش فهرست‌ها</a></p>
			<?php else : ?>
				<p>اختیاری: برای دسته‌های موجود فروشگاه، فهرست گروه‌بندی‌شده بسازید. این تغییر بلافاصله در سربرگ نقراوی اعمال می‌شود.</p>
				<?php ng_demo_button( 'menu', $page, 'ساخت و فعال‌سازی مگامنو', 'فهرست جدید را به جایگاه خالی دسته‌بندی‌ها اضافه کن.' ); ?>
			<?php endif; ?>
		<?php else : ?>
			<p role="alert">برای ویرایش برگهٔ دمو دسترسی کافی ندارید.</p>
		<?php endif; ?>
	</div>
	<?php
}

function ng_demo_prepare() {
	require_once __DIR__ . '/demo-media.php';
	require_once __DIR__ . '/demo-content.php';
	if ( ! locate_template( 'page-blank.php' ) || ! isset( wp_get_theme()->get_page_templates()['page-blank.php'] ) ) {
		return new WP_Error( 'template', 'قالب تمام‌عرض فلتسام پیدا نشد.' );
	}
	$content = ng_demo_content();
	if ( is_wp_error( $content ) ) {
		return $content;
	}
	return wp_insert_post( wp_slash( array(
		'post_type'      => 'page',
		'post_status'    => 'draft',
		'post_title'     => 'خانه نقراوی',
		'post_name'      => 'noghravi-home',
		'post_content'   => $content,
		'page_template'  => 'page-blank.php',
		'comment_status' => 'closed',
		'ping_status'    => 'closed',
		'meta_input'     => array( '_ng_demo_page' => '1' ),
	) ), true );
}

function ng_demo_run( $step, $page ) {
	if ( ! function_exists( 'wc_get_page_permalink' ) || ! taxonomy_exists( 'product_cat' ) ) {
		return new WP_Error( 'woocommerce', 'ووکامرس را فعال کنید.' );
	}
	if ( 'prepare' === $step && ! $page ) {
		return ng_demo_prepare();
	}
	if ( ! $page || 'trash' === $page->post_status || ! current_user_can( 'edit_post', $page->ID )
		|| 'yes' !== ( $_POST['confirm'] ?? '' ) ) {
		return new WP_Error( 'confirm', 'تغییر تأیید نشد. صفحهٔ دمو را دوباره بررسی کنید.' );
	}
	if ( 'menu' === $step ) {
		require_once __DIR__ . '/demo-menu.php';
		return ng_demo_menu();
	}
	if ( 'publish' !== $step || ! current_user_can( 'publish_pages' ) || $page->post_password
		|| ! in_array( $page->post_status, array( 'draft', 'publish' ), true )
		|| (int) get_option( 'page_for_posts' ) === $page->ID ) {
		return new WP_Error( 'publish', 'وضعیت برگه یا مجوز انتشار را بررسی کنید.' );
	}
	if ( 'draft' === $page->post_status ) {
		$result = wp_update_post( array( 'ID' => $page->ID, 'post_status' => 'publish' ), true );
		if ( is_wp_error( $result ) || 'publish' !== get_post_status( $page->ID ) ) {
			return new WP_Error( 'status', 'انتشار انجام نشد. وضعیت برگه را بررسی کنید.' );
		}
	}
	update_option( 'page_on_front', $page->ID );
	if ( (int) get_option( 'page_on_front' ) === $page->ID ) {
		update_option( 'show_on_front', 'page' );
	}
	if ( ! ng_demo_is_front( $page->ID ) ) {
		return new WP_Error( 'reading', 'برگه منتشر شد. صفحهٔ نخست را در تنظیمات ← خواندن بررسی کنید.' );
	}
	return true;
}

add_action( 'admin_post_ng_demo_setup', static function () {
	$step = $_POST['step'] ?? '';
	if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || ! ng_demo_allowed() || ! in_array( $step, array( 'prepare', 'menu', 'publish' ), true ) ) {
		wp_die( 'درخواست نامعتبر است.', '', array( 'response' => 403 ) );
	}
	$state = ng_demo_nonce( $step, ng_demo_page() );
	check_admin_referer( $state, 'ng_nonce_' . $step );
	$lock = 'ng_demo_setup_lock';
	$time = (int) get_option( $lock, 0 );
	if ( $time && $time < time() - 900 ) {
		delete_option( $lock );
	}
	if ( ! add_option( $lock, time(), '', false ) ) {
		wp_die( 'درون‌ریزی در حال انجام است. پس از چند دقیقه دوباره بررسی کنید.' );
	}
	try {
		$page   = ng_demo_page();
		$result = $state === ng_demo_nonce( $step, $page )
			? ng_demo_run( $step, $page )
			: new WP_Error( 'changed', 'برگه تغییر کرده است. صفحهٔ دمو را دوباره باز کنید.' );
	} finally {
		delete_option( $lock );
	}
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), 'دموی نقراوی', array( 'back_link' => true ) );
	}
	wp_safe_redirect( admin_url( 'themes.php?page=ng-demo' ) );
	exit;
} );
