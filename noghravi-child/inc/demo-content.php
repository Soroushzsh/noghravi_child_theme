<?php
defined( 'ABSPATH' ) || exit;

/**
 * Resolve the packaged UX Builder page for the current store.
 *
 * @return string|WP_Error Raw post content, not rendered HTML or slashed data.
 */
function ng_demo_content() {
	if ( ! function_exists( 'wc_get_page_permalink' ) || ! taxonomy_exists( 'product_cat' ) ) {
		return new WP_Error( 'ng_demo_woocommerce', 'ووکامرس را فعال کنید و سپس دوباره واردسازی کنید.' );
	}

	$template_error = new WP_Error( 'ng_demo_template', 'الگوی صفحهٔ نخست ناقص یا نامعتبر است؛ فایل inc/demo-homepage.txt را از بستهٔ اصلی پوسته جایگزین کنید.' );
	$path           = get_stylesheet_directory() . '/inc/demo-homepage.txt';
	$template       = is_file( $path ) && is_readable( $path ) ? @file_get_contents( $path, false, null, 0, 65537 ) : false;
	if ( ! is_string( $template ) || strlen( $template ) > 65536 || ! preg_match( '//u', $template ) ) {
		return $template_error;
	}

	$images = array(
		'ATTACHMENT_HERO_DESKTOP_1'       => 4,
		'ATTACHMENT_HERO_DESKTOP_2'       => 35,
		'ATTACHMENT_HERO_DESKTOP_3'       => 18,
		'ATTACHMENT_HERO_MOBILE_1'        => 5,
		'ATTACHMENT_HERO_MOBILE_2'        => 35,
		'ATTACHMENT_HERO_MOBILE_3'        => 18,
		'ATTACHMENT_CAT_RINGS'            => 11,
		'ATTACHMENT_CAT_NECKLACES'        => 9,
		'ATTACHMENT_CAT_BRACELETS'        => 10,
		'ATTACHMENT_CAT_EARRINGS'         => 7,
		'ATTACHMENT_CAT_SETS'             => 8,
		'ATTACHMENT_CAT_GIFTS'            => 6,
		'ATTACHMENT_COLLECTION_VAN_CLEEF' => 18,
		'ATTACHMENT_COLLECTION_CARTIER'   => 20,
		'ATTACHMENT_COLLECTION_TENNIS'    => 19,
		'ATTACHMENT_COLLECTION_TIFFANY'   => 21,
		'ATTACHMENT_GIFT_GUIDE'           => 35,
	);
	$catalog = array(
		'TERM_RINGS'        => array( 'انگشتر', 'rings' ),
		'TERM_NECKLACES'    => array( 'گردنبند', 'necklaces' ),
		'TERM_BRACELETS'    => array( 'دستبند', 'bracelets' ),
		'TERM_EARRINGS'     => array( 'گوشواره', 'earrings' ),
		'TERM_SETS'         => array( 'نیم‌ست', 'sets' ),
		'TERM_GIFTS'        => array( 'هدیه', 'gifts' ),
		'TERM_VAN_CLEEF'    => array( 'ون‌کلیف', 'van-cleef', 'van_cleef' ),
		'TERM_CARTIER'      => array( 'کارتیه', 'cartier' ),
		'TERM_TENNIS'       => array( 'تنیسی', 'tennis' ),
		'TERM_TIFFANY'      => array( 'تیفانی', 'tiffany' ),
		'LINK_COLLECTIONS' => array( 'کالکشن‌ها', 'collections' ),
	);
	$gift_types = array( 1 => 'TERM_RINGS', 2 => 'TERM_NECKLACES', 3 => 'TERM_BRACELETS' );
	$labels     = array();
	$link_keys  = array_merge( array_keys( $catalog ), array( 'LINK_NEW', 'LINK_BEST', 'LINK_GIFTS' ) );
	foreach ( $gift_types as $index => $key ) {
		$labels[ 'GIFT_LABEL_' . $index ] = $catalog[ $key ][0] . ' برای هدیه';
		$link_keys[]                    = 'LINK_GIFT_' . $index;
	}

	$template = str_replace(
		'<h2>برای یک هدیه چقدر در نظر دارید؟</h2><p>زیورآلات نقره را بر اساس بودجه‌تان ببینید.</p>',
		'<h2>چه زیورآلاتی برای هدیه می‌خواهید؟</h2><p>از میان انگشتر، گردنبند و دستبند انتخاب کنید.</p>',
		$template,
		$gift_copy_count
	);
	$expected = array_fill_keys( $link_keys, true ) + $labels + $images;
	if ( 1 !== $gift_copy_count || ! ng_demo_content_template_valid( $template, $expected ) ) {
		return $template_error;
	}

	$home    = home_url( '/' );
	$origin  = wp_parse_url( $home );
	$shop_id = wc_get_page_id( 'shop' );
	$shop    = wc_get_page_permalink( 'shop' );
	if ( $shop_id <= 0 || 'publish' !== get_post_status( $shop_id ) || ! ng_demo_content_local_url( $shop, $origin ) ) {
		return new WP_Error( 'ng_demo_shop', 'در تنظیمات ووکامرس یک برگهٔ فروشگاه منتشرشده انتخاب کنید و نشانی آن را بررسی کنید.' );
	}

	$links = array(
		'LINK_NEW'  => add_query_arg( 'orderby', 'date', $shop ),
		'LINK_BEST' => add_query_arg( 'orderby', 'popularity', $shop ),
	);
	$terms = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'term_id' ) );
	if ( is_wp_error( $terms ) ) {
		return new WP_Error( 'ng_demo_categories', 'خواندن دسته‌بندی محصولات ممکن نیست؛ بخش محصولات ← دسته‌ها و فعال بودن ووکامرس را بررسی کنید.' );
	}
	$normalize = static function ( $name ) {
		$name = strtr( $name, array( 'ي' => 'ی', 'ى' => 'ی', 'ك' => 'ک' ) );
		return preg_replace( '/[\s\p{Z}\x{200C}\x{200D}\x{FEFF}-]+/u', '', $name );
	};
	$by_name = $by_normalized = $by_slug = array();
	foreach ( $terms as $term ) {
		$name                   = $normalize( $term->name );
		$by_name[ $term->name ]  = isset( $by_name[ $term->name ] ) ? false : $term;
		$by_normalized[ $name ]  = isset( $by_normalized[ $name ] ) ? false : $term;
		$by_slug[ $term->slug ] = $term;
	}
	foreach ( $catalog as $key => $definition ) {
		$label = array_shift( $definition );
		// False means ambiguous, not absent: don't pick a slug to break a name tie.
		$term  = $by_name[ $label ] ?? $by_normalized[ $normalize( $label ) ] ?? null;
		if ( null === $term ) {
			foreach ( $definition as $slug ) {
				if ( isset( $by_slug[ $slug ] ) ) {
					$term = $by_slug[ $slug ];
					break;
				}
			}
		}
		if ( $term ) {
			$links[ $key ] = get_term_link( $term, 'product_cat' );
		} elseif ( 'LINK_COLLECTIONS' === $key ) {
			$links[ $key ] = $shop;
		} else {
			$links[ $key ] = add_query_arg( array( 's' => rawurlencode( $label ), 'post_type' => 'product' ), $home );
		}
	}
	$links['LINK_GIFTS'] = $links['TERM_GIFTS'];
	foreach ( $gift_types as $index => $key ) {
		$links[ 'LINK_GIFT_' . $index ] = $links[ $key ];
	}
	foreach ( $links as $key => $url ) {
		if ( ! ng_demo_content_local_url( $url, $origin ) ) {
			return new WP_Error( 'ng_demo_link', sprintf( 'نشانی مقصد %s معتبر یا متعلق به همین سایت نیست؛ پیوندهای یکتای فروشگاه و دسته‌ها را بررسی کنید.', $key ) );
		}
	}

	if ( ! function_exists( 'ng_demo_image_id' ) ) {
		return new WP_Error( 'ng_demo_media', 'ماژول تصاویر نمونه بارگذاری نشده است؛ بستهٔ کامل پوسته را بررسی کنید.' );
	}
	$values = $links + array_map( 'esc_attr', $labels );
	$ids    = array();
	foreach ( $images as $key => $number ) {
		// These are packaged image numbers, never Media Library IDs.
		$id = $ids[ $number ] ?? ng_demo_image_id( $number );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( ! is_int( $id ) || $id <= 0 ) {
			return new WP_Error( 'ng_demo_image', sprintf( 'شناسهٔ تصویر %d معتبر نیست؛ تصویر همراه پوسته و کتابخانهٔ رسانه را بررسی کنید.', $number ) );
		}
		$ids[ $number ] = $id;
		$values[ $key ] = (string) $id;
	}

	$replacements = array();
	foreach ( $values as $key => $value ) {
		$replacements[ '{{' . $key . '}}' ] = $value;
	}
	$content = strtr( $template, $replacements );
	return false === strpbrk( $content, '{}' ) ? $content : $template_error;
}

/** Validate a raw, double-quoted shortcode URL without entity-encoding query separators. */
function ng_demo_content_local_url( $url, $origin ) {
	if ( ! is_string( $url ) || strpbrk( $url, "\"'<>[]{}\\" ) !== false
		|| preg_match( '/[\x00-\x20\x7f]|%(?![0-9a-f]{2})|&(?:#[^;]+|[a-z][a-z0-9]*);/i', $url ) ) {
		return false;
	}
	$parts  = wp_parse_url( $url );
	$scheme = strtolower( $parts['scheme'] ?? '' );
	$port   = 'https' === $scheme ? 443 : 80;
	return in_array( $scheme, array( 'http', 'https' ), true ) && ! empty( $parts['host'] ) && ! empty( $origin['host'] )
		&& ! isset( $parts['user'] ) && ! isset( $parts['pass'] )
		&& $scheme === strtolower( $origin['scheme'] ?? '' )
		&& 0 === strcasecmp( $parts['host'], $origin['host'] )
		&& ( $parts['port'] ?? $port ) === ( $origin['port'] ?? $port );
}

/** Check the trusted package's outer section and complete placeholder set. */
function ng_demo_content_template_valid( $template, $expected ) {
	if ( ! preg_match( '/^\[section(?: [^\[\]\r\n]*)?\](.*)\[\/section\]$/sD', trim( $template ), $section )
		|| preg_match( '/\[\/?section\b/', $section[1] ) ) {
		return false;
	}
	preg_match_all( '/"\{\{([A-Z0-9_]+)\}\}"/', $section[1], $matches );
	$seen = array_fill_keys( $matches[1], true );
	return ! array_diff_key( $expected, $seen ) && ! array_diff_key( $seen, $expected )
		&& false === strpbrk( str_replace( $matches[0], '', $template ), '{}' );
}
