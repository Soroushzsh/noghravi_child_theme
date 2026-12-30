<?php
// Optional test-only MU adapter on a DISPOSABLE loopback fixture site. Never deploy.
defined( 'ABSPATH' ) || exit;
add_filter( 'ng_store_national_code_adapter', static function () {
	if ( home_url() !== 'http://127.0.0.1:8097' || ! get_option( 'ng_test_state' ) ) return null;
	return array(
		'read' => static function ( $id ) { return get_user_meta( $id, '_ng_synthetic_test', true ); },
		'write' => static function ( $id, $value ) {
			return get_user_meta( $id, '_ng_synthetic_test', true ) === $value || (bool) update_user_meta( $id, '_ng_synthetic_test', $value );
		},
	);
} );
