<?php
defined( 'ABSPATH' ) || exit;

add_action( 'widgets_init', static function () {
	register_sidebar( array(
		'name'          => 'نقراوی • مجوزها',
		'id'            => 'ng-licenses',
		'before_widget' => '<div id="%1$s" class="ng-license %2$s">',
		'after_widget'  => '</div>',
	) );
} );

/** Recognise the starter Archives/Categories sidebars, not arbitrary owner widgets. */
function ng_starter_footer_widgets( $widgets ) {
	foreach ( $widgets as $widget ) {
		if ( preg_match( '/^(archives|categories)-(\d+)$/', $widget, $match ) ) {
			$settings = get_option( 'widget_' . $match[1], array() );
			if ( ! empty( $settings[ $match[2] ]['title'] ) ) {
				return false;
			}
			continue;
		}
		if ( ! preg_match( '/^block-(\d+)$/', $widget, $match ) ) {
			return false;
		}
		$blocks  = get_option( 'widget_block', array() );
		$content = $blocks[ $match[1] ]['content'] ?? '';
		if ( ! preg_match( '~<!-- wp:(?:archives|categories)\b~', $content )
			|| preg_match( '~<!-- wp:(?!(?:archives|categories|group|heading)\b)~', $content )
			|| preg_match( '~<(?:a|img|script|iframe)\b~i', $content ) ) {
			return false;
		}
		$title = trim( wp_strip_all_tags( $content ) );
		if ( ! in_array( $title, array( '', 'Archives', 'Categories', 'بایگانی‌ها', 'بایگانی ها', 'دسته‌ها', 'دسته ها' ), true ) ) {
			return false;
		}
	}
	return true;
}

function ng_footer_credit( $text ) {
	$default = 'Copyright [ux_current_year] &copy; <strong>Flatsome Theme</strong>';
	return $default === $text ? 'طراحی و توسعه توسط پایتونیکا' : $text;
}

function ng_footer_navigation() {
	if ( has_nav_menu( 'footer' ) ) {
		return;
	}
	$items = array( 'فروشگاه' => wc_get_page_permalink( 'shop' ) );
	foreach ( array( 'blog' => 'بلاگ', 'faq' => 'سوالات متداول' ) as $slug => $label ) {
		$page = get_page_by_path( $slug );
		if ( 'blog' === $slug && get_option( 'page_for_posts' ) && 'page' === get_option( 'show_on_front' ) ) {
			$page = get_post( (int) get_option( 'page_for_posts' ) );
		}
		$items[ $label ] = $page && is_post_publicly_viewable( $page ) ? get_permalink( $page ) : 'https://noghravi.com/' . $slug . '/';
	}
	echo '<nav class="ng-footer-nav" aria-label="پیوندهای پابرگ">';
	foreach ( $items as $label => $url ) {
		echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
	}
	echo '</nav>';
}

function ng_hide_starter_sidebar() {
	return false;
}

// Keep the parent's template and hooks, including custom blocks, scripts and seals.
add_action( 'flatsome_footer', static function () {
	if ( ng_auth_screen() || get_theme_mod( 'ng_parent_footer' ) || get_theme_mod( 'footer_block' )
		|| ( is_page() && ! in_array( get_post_meta( get_queried_object_id(), '_footer', true ), array( '', 'normal' ), true ) ) ) {
		return;
	}
	$sidebars = wp_get_sidebars_widgets();
	$owner    = false;
	foreach ( array( 1, 2 ) as $index ) {
		$widgets = $sidebars[ 'sidebar-footer-' . $index ] ?? array();
		if ( ! $widgets || ! get_theme_mod( 'footer_' . $index, 1 ) ) {
			continue;
		}
		if ( ng_starter_footer_widgets( $widgets ) ) {
			add_filter( 'theme_mod_footer_' . $index, 'ng_hide_starter_sidebar', 99 );
		} else {
			$owner = true;
		}
	}
	if ( ! $owner ) {
		get_template_part( 'template-parts/ng-footer' );
	}
	add_filter( 'theme_mod_footer_left_text', 'ng_footer_credit' );
	add_action( 'flatsome_absolute_footer_primary', 'ng_footer_navigation' );
	$default = array( 'visa', 'paypal', 'stripe', 'mastercard', 'cashondelivery' );
	if ( get_theme_mod( 'payment_icons', $default ) === $default && ! get_theme_mod( 'payment_icons_custom' )
		&& remove_action( 'flatsome_absolute_footer_secondary', 'flatsome_footer_payment_icons' ) ) {
		add_action( 'flatsome_footer', 'ng_restore_parent_payments', 16 );
	}
}, 6 );

function ng_restore_parent_payments() {
	add_action( 'flatsome_absolute_footer_secondary', 'flatsome_footer_payment_icons' );
	remove_action( 'flatsome_footer', 'ng_restore_parent_payments', 16 );
}

add_action( 'flatsome_footer', static function () {
	if ( ! has_filter( 'theme_mod_footer_left_text', 'ng_footer_credit' ) ) {
		return;
	}
	remove_filter( 'theme_mod_footer_left_text', 'ng_footer_credit' );
	remove_action( 'flatsome_absolute_footer_primary', 'ng_footer_navigation' );
	foreach ( array( 1, 2 ) as $index ) {
		remove_filter( 'theme_mod_footer_' . $index, 'ng_hide_starter_sidebar', 99 );
	}
}, 15 );
