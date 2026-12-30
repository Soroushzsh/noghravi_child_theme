<?php
defined( 'ABSPATH' ) || exit;

/** Create a native, editable menu only on request, never modify an existing menu. */
function ng_demo_menu() {
	$name      = 'دسته‌بندی‌های نقراوی — دمو';
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['ng-categories'] ) || wp_get_nav_menu_object( $name ) ) {
		return new WP_Error( 'menu', 'فهرست یا جایگاه قبلاً ایجاد شده است. آن را در نمایش ← فهرست‌ها بررسی کنید.' );
	}

	$jewelry     = array( 'انگشتر', 'گردنبند', 'گوشواره', 'دستبند', 'نیم‌ست' );
	$collections = array( 'کارتیه', 'ون‌کلیف', 'تیفانی', 'تنیسی' );
	$groups      = array(
		'انواع زیورآلات'     => $jewelry,
		'کالکشن‌های نقراوی'   => $collections,
		'پیشنهادهای هدیه'    => array( 'نیم‌ست', 'هدیه' ),
	);
	$terms = get_terms( array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'name'       => array_merge( $jewelry, $collections, array( 'هدیه' ) ),
	) );
	if ( is_wp_error( $terms ) ) {
		return $terms;
	}
	$ids = array();
	foreach ( $terms as $term ) {
		// Avoid guessing between categories of the same name under different parents.
		$ids[ $term->name ] = isset( $ids[ $term->name ] ) ? 0 : (int) $term->term_id;
	}
	if ( ! array_filter( $ids ) ) {
		return new WP_Error( 'categories', 'دسته‌های دمو پیدا نشدند. از فهرست خودکار فروشگاه یا نمایش ← فهرست‌ها استفاده کنید.' );
	}
	$menu = wp_create_nav_menu( $name );
	if ( is_wp_error( $menu ) ) {
		return $menu;
	}
	$add = static function ( $parent, $title, $id = 0 ) use ( $menu ) {
		return wp_update_nav_menu_item( $menu, 0, array(
			'menu-item-title'     => $title,
			'menu-item-parent-id' => $parent,
			'menu-item-type'      => $id ? 'taxonomy' : 'custom',
			'menu-item-object'    => $id ? 'product_cat' : 'custom',
			'menu-item-object-id' => $id,
			'menu-item-url'       => $id ? '' : '#',
			'menu-item-status'    => 'publish',
		) );
	};
	$error = new WP_Error( 'partial', 'فهرست به جایگاه اضافه نشد. در نمایش ← فهرست‌ها، فهرست دمو را بررسی کنید.' );
	$root  = $add( 0, 'زیورآلات نقره' );
	if ( ! $root || is_wp_error( $root ) ) {
		return $error;
	}
	foreach ( $groups as $title => $labels ) {
		$group = 0;
		foreach ( $labels as $label ) {
			if ( empty( $ids[ $label ] ) ) {
				continue;
			}
			if ( ! $group ) {
				$group = $add( $root, $title );
				if ( ! $group || is_wp_error( $group ) ) {
					return $error;
				}
			}
			$item = $add( $group, $label, $ids[ $label ] );
			if ( ! $item || is_wp_error( $item ) ) {
				return $error;
			}
		}
	}
	foreach ( array_merge( $jewelry, array( 'هدیه' ) ) as $label ) {
		if ( ! empty( $ids[ $label ] ) ) {
			$item = $add( 0, $label, $ids[ $label ] );
			if ( ! $item || is_wp_error( $item ) ) {
				return $error;
			}
		}
	}
	$locations = get_nav_menu_locations();
	if ( ! empty( $locations['ng-categories'] ) ) {
		return $error;
	}
	$locations['ng-categories'] = $menu;
	set_theme_mod( 'nav_menu_locations', $locations );
	return (int) ( get_nav_menu_locations()['ng-categories'] ?? 0 ) === (int) $menu ? true : $error;
}
