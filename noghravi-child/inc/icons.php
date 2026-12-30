<?php
defined( 'ABSPATH' ) || exit;

/** Fixed, decorative line icons. Controls supply the accessible name. */
function ng_icon( $name ) {
	static $paths = array(
		'ascending' => '<path d="M5 19V5m-3 3 3-3 3 3m4-2h3m-3 6h6m-6 6h9"/>',
		'descending'=> '<path d="M5 5v14m-3-3 3 3 3-3m4-10h9m-9 6h6m-6 6h3"/>',
		'phone'    => '<rect x="5" y="2" width="14" height="20" rx="3"/><path d="M10 5h4M11 19h2"/>',
		'mail'     => '<rect x="2" y="4" width="20" height="16" rx="4"/><path d="m3 6 9 7 9-7"/>',
		'identity' => '<rect x="2" y="4" width="20" height="16" rx="3"/><circle cx="8" cy="10" r="2"/><path d="M5 16q3-5 6 0M14 9h5m-5 4h3"/>',
		'search'   => '<circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/>',
		'bag'      => '<path d="M5 8h14l1.5 11Q21 22 17 22H7q-4 0-3.5-3ZM9 11V6a3 3 0 0 1 6 0v5"/>',
		'heart'    => '<path d="M12 21S2 14 2 8a5.4 5.4 0 0 1 10-2A5.4 5.4 0 0 1 22 8c0 6-10 13-10 13Z"/>',
		'home'     => '<path d="M3 10q0-1 2-3l5-4q2-1.6 4 0l5 4q2 2 2 3v7q0 4-4 4H7q-4 0-4-4ZM9 15q3 2 6 0"/>',
		'grid'     => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
		'user'     => '<circle cx="12" cy="7" r="4.5"/><path d="M3.7 19c.9-7.3 15.7-7.3 16.6 0q.2 2-2 2H5.7q-2.2 0-2-2Z"/>',
		'headset'  => '<path d="M3 14v-2a9 9 0 0 1 18 0v5q0 5-7 5"/><rect x="3" y="11" width="5" height="7" rx="2"/><rect x="16" y="11" width="5" height="7" rx="2"/>',
		'menu'     => '<path d="M3 5h18M3 12h18M3 19h18"/>',
		'gift'     => '<path d="M4 12v9h16v-9M12 8v13M12 8C1 8 5-4 12 8c7-12 11 0 0 0Z"/><rect x="2" y="8" width="20" height="4" rx="1"/>',
		'gem'      => '<path d="m2 9 5-6h10l5 6-10 12ZM2 9h20M12 3 8 9l4 12 4-12Z"/>',
		'fire'     => '<path d="M10 2q2 5-4 10Q4 14 4 16a8 7 0 0 0 16-1q0-5-4-8 .5 4-2 4 1-5-4-9ZM9 19q0-2 3-5 5 4 2 7"/>',
		'shop'     => '<path d="M4 12v9h16v-9M9 21v-6h6v6M4 3h16l2 6q-1 5-5 2-2 3-5 0-3 3-5 0-4 3-5-2Z"/>',
		'chevron'  => '<path d="m15 6-6 6 6 6"/>',
		'arrow'    => '<path d="M21 12H3m8-8-8 8 8 8"/>',
		'pin'      => '<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
		'box'      => '<path d="m12 2 9 5v10l-9 5-9-5V7ZM3 7l9 5 9-5M12 12v10M8 5l9 5v4"/>',
		'truck'    => '<path d="M3 17V5h11v12H9m5-9h4l4 5v4h-1m-5 0h-2"/><circle cx="6" cy="17" r="2.5"/><circle cx="18.5" cy="17" r="2.5"/>',
		'logout'   => '<path d="M13 3h7v18h-7m3-9H2m5-5-5 5 5 5"/>',
		'edit'     => '<path d="m3 21 1-5L17 3q1-1 3 1t1 3L8 20Zm12-16 4 4M4 16l4 4"/>',
		'spark'    => '<path d="m10 5 2.4 6.6L19 14l-6.6 2.4L10 23l-2.4-6.6L1 14l6.6-2.4ZM18 1v7m-3.5-3.5h7M20 18v4m-2-2h4"/>',
		'filter'   => '<path d="M2 7h3m6 0h11M2 17h11m6 0h3"/><circle cx="8" cy="7" r="3"/><circle cx="16" cy="17" r="3"/>',
		'close'    => '<path d="m5 5 14 14M5 19 19 5"/>',
	);
	return isset( $paths[ $name ] ) ? '<svg class="ng-icon ng-i-' . esc_attr( $name ) . '" aria-hidden="true" focusable="false" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $paths[ $name ] . '</svg>' : '';
}
