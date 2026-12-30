<?php
defined( 'ABSPATH' ) || exit;

/** Reuse the owner's exact originals, never replace same-named uploads. */
function ng_demo_image_id( $number ) {
	static $seen = array();
	$number = (int) $number;
	if ( isset( $seen[ $number ] ) ) {
		return $seen[ $number ];
	}
	$source = __DIR__ . '/../assets/ng/' . $number . '.webp';
	if ( ! in_array( $number, array( 4, 5, 6, 7, 8, 9, 10, 11, 18, 19, 20, 21, 35 ), true ) || ! is_readable( $source ) ) {
		return new WP_Error( 'image', 'تصویر همراه پوسته پیدا نشد. بستهٔ پوسته را بررسی کنید.' );
	}
	$stem = sprintf( 'ng-home-%02d', $number );
	$hash = hash_file( 'sha256', $source );
	$ids  = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'post_mime_type' => 'image/webp',
		'fields'         => 'ids',
		'posts_per_page' => 30,
		'meta_query'     => array(
			array( 'key' => '_wp_attached_file', 'value' => $stem, 'compare' => 'LIKE' ),
		),
	) );
	$uploads = wp_get_upload_dir();
	$base    = empty( $uploads['basedir'] ) ? false : realpath( $uploads['basedir'] );
	foreach ( $ids as $id ) {
		$file = wp_get_original_image_path( $id, true ) ?: get_attached_file( $id, true );
		$file = $file ? realpath( $file ) : false;
		if ( $hash && $base && $file && 0 === strpos( $file, $base . DIRECTORY_SEPARATOR )
			&& is_readable( $file ) && is_file( $file ) && filesize( $file ) === filesize( $source )
			&& hash_file( 'sha256', $file ) === $hash && wp_get_attachment_url( $id ) ) {
			$seen[ $number ] = (int) $id;
			return $seen[ $number ];
		}
	}

	// Only copy the local, fixed asset. No remote sideload or submitted filename.
	$bytes = file_get_contents( $source );
	$type  = wp_check_filetype( $stem . '.webp', get_allowed_mime_types() );
	if ( ! $bytes || 'image/webp' !== $type['type'] ) {
		return new WP_Error( 'webp', 'خواندن یا بارگذاری تصویر WebP مجاز نیست.' );
	}
	$upload = wp_upload_bits( $stem . '.webp', null, $bytes );
	if ( $upload['error'] ) {
		return new WP_Error( 'upload', 'بارگذاری تصویر ناموفق بود: ' . $upload['error'] );
	}
	$id = wp_insert_attachment( array(
		'post_title'     => $stem,
		'post_mime_type' => 'image/webp',
		'post_status'    => 'inherit',
		'meta_input'     => array( '_ng_demo_media' => 1 ),
	), $upload['file'], 0, true );
	if ( ! $id || is_wp_error( $id ) ) {
		return new WP_Error( 'media', 'ثبت تصویر در کتابخانه ناموفق بود: ' . $stem );
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$meta = wp_generate_attachment_metadata( $id, $upload['file'] );
	if ( ! empty( $meta ) ) {
		wp_update_attachment_metadata( $id, $meta );
	}
	if ( ! wp_get_attachment_url( $id ) ) {
		return new WP_Error( 'media_url', 'نشانی تصویر پیدا نشد: ' . $stem );
	}
	$seen[ $number ] = (int) $id;
	return $seen[ $number ];
}
