<?php
defined( 'ABSPATH' ) || exit;

/**
 * Explicit opt-in only. A deployment adapter must provide both callbacks for
 * the store's confirmed private field. Never accept a key or ID from the form.
 * read(int): string; write(int,string): bool. Return WP_Error on failure.
 */
function ng_store_identity_adapter() {
	$adapter = apply_filters( 'ng_store_national_code_adapter', null );
	return is_array( $adapter ) && is_callable( $adapter['read'] ?? null ) && is_callable( $adapter['write'] ?? null )
		? $adapter : null;
}

add_action( 'wp_ajax_ng_private_code', static function () {
	nocache_headers();
	$user_id = get_current_user_id();
	if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! $user_id || ! current_user_can( 'read' )
		|| ! check_ajax_referer( 'ng_private_code_' . $user_id, 'nonce', false ) ) {
		wp_send_json_error( null, 403 );
	}
	$adapter = ng_store_identity_adapter();
	if ( ! $adapter ) {
		wp_send_json_error( null, 409 );
	}
	$mode = $_POST['mode'] ?? '';
	if ( 'reveal' === $mode ) {
		$stored = call_user_func( $adapter['read'], $user_id );
		if ( ! is_string( $stored ) || ( '' !== $stored && ! preg_match( '/^[0-9]{10}$/D', ng_store_ascii_digits( $stored ) ) ) ) {
			wp_send_json_error( null, 409 );
		}
		wp_send_json_success( ng_store_ascii_digits( $stored ) );
	}
	if ( 'save' !== $mode || ! isset( $_POST['code'] ) || ! is_string( $_POST['code'] ) ) {
		wp_send_json_error( null, 400 );
	}
	$code = ng_store_ascii_digits( trim( wp_unslash( $_POST['code'] ) ) );
	if ( ! preg_match( '/^[0-9]{10}$/D', $code ) ) {
		wp_send_json_error( null, 422 );
	}
	if ( true !== call_user_func( $adapter['write'], $user_id, $code ) ) {
		wp_send_json_error( null, 409 );
	}
	wp_send_json_success();
} );
