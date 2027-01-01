<?php
/**
 * Run from the repository root: php -n implementation/tests/auth_views.php
 * Renders the real child login wrapper and account helpers with CLI-only
 * stubs. The parent template is inert HTML served from memory; no WP bootstrap,
 * database, network, or filesystem writes.
 */
if ( 'cli' !== PHP_SAPI || defined( 'ABSPATH' ) ) {
	exit( 1 );
}

define( 'ABSPATH', __DIR__ . '/' );

final class Auth_Parent_Fixture {
	public const ROOT = 'ngauthfixture://parent';
	private const FILE = self::ROOT . '/woocommerce/myaccount/form-login.php';
	public $context;
	private $html;
	private $position;

	public function stream_open( $path, $mode, $options, &$opened_path ) {
		if ( self::FILE !== $path || ! in_array( $mode, array( 'r', 'rb' ), true ) ) {
			return false;
		}
		$this->position = 0;
		$this->html = '<div class="account-container" data-test="parent">';
		if ( $GLOBALS['auth_fixture']['notice'] ) {
			$this->html .= '<ul class="woocommerce-error" role="alert"><li>'
				. htmlspecialchars( $GLOBALS['auth_fixture']['notice'], ENT_QUOTES, 'UTF-8' ) . '</li></ul>';
		}
		$this->html .= '<div id="customer_login"><div class="col-1"><form method="post" data-test="native-login"></form></div>';
		if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) {
			$this->html .= '<div class="col-2"><form method="post" data-test="native-register"></form></div>';
		}
		$this->html .= '</div></div>';
		$opened_path = $path;
		return true;
	}

	public function stream_read( $count ) {
		$bytes = substr( $this->html, $this->position, $count );
		$this->position += strlen( $bytes );
		return $bytes;
	}

	public function stream_eof() { return $this->position >= strlen( $this->html ); }
	public function stream_stat() { return $this->stat( strlen( $this->html ) ); }
	public function stream_set_option( $option, $arg1, $arg2 ) { return false; }
	public function url_stat( $path, $flags ) { return self::FILE === $path ? $this->stat( 0 ) : false; }

	private function stat( $size ) {
		return array( 2 => 0100444, 7 => $size, 'mode' => 0100444, 'size' => $size );
	}
}

if ( ! stream_wrapper_register( 'ngauthfixture', Auth_Parent_Fixture::class ) ) {
	throw new RuntimeException( 'Cannot register the in-memory parent template.' );
}

function add_filter( $tag, $callback, $priority = 10 ) {}
function add_action( $tag, $callback, $priority = 10 ) {}
function do_action( $tag ) { $GLOBALS['auth_calls'][] = $tag; }
function is_account_page() { return true; }
function is_user_logged_in() { return false; }
function is_wc_endpoint_url( $endpoint ) { return $endpoint === $GLOBALS['auth_fixture']['endpoint']; }
function get_template_directory() { return Auth_Parent_Fixture::ROOT; }
function get_stylesheet_directory_uri() { return '/child'; }
function ng_icon( $name ) { return '<svg></svg>'; }
function ng_support_url() { return ''; }
function wc_get_page_permalink( $page ) {
	if ( 'myaccount' !== $page ) {
		throw new RuntimeException( 'Unexpected WooCommerce page: ' . $page );
	}
	return '/my-account/';
}
function home_url( $path ) { return $path; }
function esc_url( $url ) { return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' ); }
function add_query_arg( $key, $value, $url ) { return $url . '?' . http_build_query( array( $key => $value ) ); }
function get_option( $key, $default = false ) { return $GLOBALS['auth_fixture']['options'][ $key ] ?? $default; }
function apply_filters( $tag, $value ) {
	return 'ng_account_use_digits_forms' === $tag ? $GLOBALS['auth_fixture']['digits_opt_in'] : $value;
}
function shortcode_exists( $name ) { return isset( $GLOBALS['auth_fixture']['shortcodes'][ $name ] ); }
function do_shortcode( $shortcode ) {
	$GLOBALS['auth_calls'][] = $shortcode;
	return $GLOBALS['auth_fixture']['shortcodes'][ substr( $shortcode, 1, -1 ) ];
}
function is_nextend_facebook_login() { return false; }
function is_nextend_google_login() { return $GLOBALS['auth_fixture']['social']; }
function get_theme_mod( $key, $default ) { return $GLOBALS['auth_fixture']['mods'][ $key ] ?? $default; }
function wc_get_template( $path ) {
	$GLOBALS['auth_calls'][] = $path;
	echo '<div data-test="nextend"></div>';
}

require dirname( __DIR__ ) . '/noghravi-child/inc/account.php';

function auth_render( $fixture ) {
	$GLOBALS['auth_fixture'] = $fixture + array(
		'endpoint'      => '',
		'notice'        => '',
		'options'       => array(),
		'digits_opt_in' => false,
		'shortcodes'    => array(),
		'social'        => false,
		'mods'          => array(),
	);
	$_GET = $fixture['get'] ?? array();
	$_POST = $fixture['post'] ?? array();
	$GLOBALS['auth_calls'] = array();
	ob_start();
	try {
		require dirname( __DIR__ ) . '/noghravi-child/woocommerce/myaccount/form-login.php';
		return ob_get_contents();
	} finally {
		ob_end_clean();
	}
}

function auth_check( $label, $fixture, $present, $absent, $calls = array() ) {
	$html = auth_render( $fixture );
	foreach ( $present as $marker ) {
		if ( 1 !== substr_count( $html, $marker ) ) {
			throw new RuntimeException( "$label: expected exactly one $marker" );
		}
	}
	foreach ( $absent as $marker ) {
		if ( false !== strpos( $html, $marker ) ) {
			throw new RuntimeException( "$label: unexpected $marker" );
		}
	}
	if ( $calls !== $GLOBALS['auth_calls'] ) {
		throw new RuntimeException( "$label: unexpected call sequence " . var_export( $GLOBALS['auth_calls'], true ) );
	}
	echo "PASS $label\n";
	return $html;
}

$login = 'class="ng-ac-auth-scene ng-ac-auth-login"';
$register = 'class="ng-ac-auth-scene ng-ac-auth-register"';
$parent = 'data-test="parent"';
$native_login = 'data-test="native-login"';
$native_register = 'data-test="native-register"';
$signup_link = 'href="/my-account/?ng-auth=register"';
$password_link = 'href="/my-account/?ng-login=password"';
$mobile_link = 'href="/my-account/">ورود با شماره موبایل';
$nextend = 'data-test="nextend"';
$digits_login = 'data-test="digits-login"';
$digits_register = 'data-test="digits-register"';
$native = array( 'options' => array( 'woocommerce_enable_myaccount_registration' => 'yes' ) );
$digits = array(
	'digits_opt_in' => true,
	'shortcodes'    => array(
		'df-form-login'  => '<form ' . $digits_login . '></form>',
		'df-form-signup' => '<form ' . $digits_register . '></form>',
	),
) + $native;

auth_check( 'Guest login, signup enabled, Digits available but not opted in',
	array( 'shortcodes' => $digits['shortcodes'] ) + $native,
	array( $login, $parent, $native_login, $native_register, $signup_link ),
	array( $register, $digits_login, $password_link, $nextend ) );
auth_check( 'Guest switches to native signup',
	array( 'get' => array( 'ng-auth' => 'register' ) ) + $native,
	array( $register, $parent, $native_register, 'href="/my-account/">وارد شوید' ),
	array( $login, $signup_link ) );
auth_check( 'WooCommerce signup disabled even on signup GET and POST',
	array( 'get' => array( 'ng-auth' => 'register' ), 'post' => array( 'register' => '' ), 'social' => true ),
	array( $login, $parent, $native_login ),
	array( $register, $native_register, $signup_link, $nextend ) );

$notice = 'class="woocommerce-error" role="alert"';
auth_check( 'Failed native login keeps login mode and the delegated notice',
	array( 'post' => array( 'login' => '' ), 'notice' => 'Fixture login error' ) + $native,
	array( $login, $parent, $native_login, $notice, 'Fixture login error' ), array( $register ) );
auth_check( 'Failed native signup without a query string keeps signup mode and the delegated notice',
	array( 'post' => array( 'register' => '' ), 'notice' => 'Fixture signup error' ) + $native,
	array( $register, $parent, $native_register, $notice, 'Fixture signup error' ), array( $login ) );

// Exercises the wrapper if reached on this endpoint, not WooCommerce's reset router.
auth_check( 'Lost-password endpoint delegates directly to the parent if the wrapper is reached',
	array( 'endpoint' => 'lost-password', 'social' => true, 'get' => array( 'ng-auth' => 'register' ) ) + $digits,
	array( $parent, $native_login ), array( 'ng-ac-auth-scene', $digits_login, $digits_register, $nextend, $signup_link ) );
if ( array( 'ng-account-page' ) !== ng_account_body_classes( array() ) ) {
	throw new RuntimeException( 'Lost password must not receive the standalone auth body class.' );
}

$before = 'woocommerce_before_customer_login_form';
$after = 'woocommerce_after_customer_login_form';
auth_check( 'Opted-in Digits owns the guest login view',
	$digits, array( $login, $digits_login, $signup_link, $password_link ), array( $parent, $digits_register ),
	array( '[df-form-login]', $before, $after ) );
auth_check( 'Opted-in Digits owns the enabled signup view',
	array( 'get' => array( 'ng-auth' => 'register' ) ) + $digits,
	array( $register, $digits_register ), array( $parent, $digits_login, $password_link ),
	array( '[df-form-signup]', $before, $after ) );
auth_check( 'Digits signup off removes the signup route',
	array( 'get' => array( 'ng-auth' => 'register' ), 'options' => array( 'dig_enable_registration' => '0' ) + $native['options'] ) + $digits,
	array( $login, $digits_login, $password_link ), array( $register, $digits_register, $signup_link, $parent ),
	array( '[df-form-login]', $before, $after ) );
auth_check( 'Opt-in without the login shortcode uses the parent',
	array( 'shortcodes' => array() ) + $digits,
	array( $login, $parent, $signup_link ), array( $digits_login, $password_link, $mobile_link ) );
auth_check( 'Empty Digits output falls back to the parent',
	array( 'shortcodes' => array( 'df-form-login' => " \n\t" ) + $digits['shortcodes'] ) + $digits,
	array( $login, $parent, $native_login ), array( $digits_login, $password_link ), array( '[df-form-login]' ) );
auth_check( 'Password fallback keeps a delegated login error and offers a mobile return',
	array( 'get' => array( 'ng-login' => 'password' ), 'post' => array( 'login' => '' ), 'notice' => 'Fixture password error' ) + $digits,
	array( $login, $parent, $native_login, $notice, 'Fixture password error', $mobile_link ),
	array( $digits_login, $digits_register, $password_link ) );

foreach ( array( 'top', 'bottom' ) as $position ) {
	$html = auth_check( "Nextend header delegated at $position",
		array( 'social' => true, 'mods' => array( 'social_login_pos' => $position ) ) + $native,
		array( $login, $parent, $nextend ), array( $digits_login ), array( 'myaccount/header.php' ) );
	if ( ( 'top' === $position ) !== ( strpos( $html, $nextend ) < strpos( $html, $parent ) ) ) {
		throw new RuntimeException( "Nextend header is not at $position relative to the parent form." );
	}
}
