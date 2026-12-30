<?php
// Render a hierarchical menu using process-local filters only. No menu writes.
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || home_url() !== 'http://127.0.0.1:8097' || ! get_option( 'ng_test_state' ) ) {
	throw new RuntimeException( 'Loopback fixture only.' );
}
$state = get_option( 'ng_test_state' );
$menu = (object) array( 'term_id' => 99999, 'term_taxonomy_id' => 99999, 'taxonomy' => 'nav_menu', 'count' => 0 );
add_filter( 'theme_mod_nav_menu_locations', static function () use ( $menu ) {
	return array( 'ng-categories' => $menu->term_id );
} );
add_filter( 'wp_get_nav_menu_object', static function () use ( $menu ) {
	return $menu;
} );
$items = array();
$add = static function ( $parent, $title, $key = '' ) use ( &$items, $state ) {
	$id = count( $items ) + 1;
	$term = $state['terms'][ $key ] ?? 0;
	$items[] = (object) array(
		'ID'          => $id,
		'menu_item_parent' => $parent,
		'title'       => $title,
		'post_status' => 'publish',
		'type'        => $term ? 'taxonomy' : 'custom',
		'object'      => $term ? 'product_cat' : 'custom',
		'object_id'   => $term,
		'url'         => $term ? get_term_link( $term, 'product_cat' ) : '#',
		'target'      => '',
		'xfn'         => '',
	);
	return $id;
};
$root = $add( 0, 'زیورآلات نقره' );
$jewelry = $add( $root, 'انواع زیورآلات' );
$add( $jewelry, 'انگشتر', 'RINGS' );
$add( $jewelry, 'گردنبند', 'NECKLACES' );
$add( $jewelry, 'گوشواره', 'EARRINGS' );
$add( $jewelry, 'دستبند', 'BRACELETS' );
$collections = $add( $root, 'کالکشن‌های نقراوی' );
$add( $collections, 'کارتـیه', 'CARTIER' );
$add( $collections, 'ون‌کلیف', 'VAN_CLEEF' );
$add( $collections, 'تیفانی', 'TIFFANY' );
$add( $collections, 'تنیسی', 'TENNIS' );
$gift = $add( $root, 'پیشنهادهای هدیه', 'GIFTS' );
$add( $gift, 'نیم‌ست', 'SETS' );
$add( $gift, 'همه هدیه‌ها', 'GIFTS' );
$add( 0, 'انگشتر', 'RINGS' );
$add( 0, 'گردنبند', 'NECKLACES' );
$add( 0, 'گوشواره', 'EARRINGS' );
$add( 0, 'دستبند', 'BRACELETS' );
$add( 0, 'نیم‌ست', 'SETS' );
$add( 0, 'هدیه', 'GIFTS' );
$add( 0, 'Draft' );
$items[ count( $items ) - 1 ]->post_status = 'draft';
add_filter( 'wp_get_nav_menu_items', static function () use ( $items ) {
	return $items;
} );
$tree = ng_category_tree();
if ( count( $tree ) !== 7 || count( $tree[0]['children'] ) !== 3 || $tree[0]['url'] || $tree[0]['is_category']
	|| ! $tree[1]['is_category'] || $tree[0]['children'][0]['children'][1]['url'] !== $tree[2]['url'] ) {
	throw new RuntimeException( 'Menu hierarchy, URL, ordering or visibility changed.' );
}
get_template_part( 'template-parts/ng-browse' );
