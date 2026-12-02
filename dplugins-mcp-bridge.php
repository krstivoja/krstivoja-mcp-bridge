<?php
/**
 * Plugin Name:       DPlugins MCP Bridge for Query Monitor
 * Description:       Records recent Query Monitor data per request and exposes it as abilities (MCP via the MCP Adapter) so an AI agent can inspect performance without loading the Query Monitor panel. Two abilities read the data, one clears it.
 * Version:           0.0.1
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Requires Plugins:  query-monitor
 * Author:            Marko Krstić
 * License:           GPL-2.0-or-later
 * Text Domain:       dplugins-mcp-bridge
 *
 * @package dplugins-mcp-bridge
 */

defined( 'ABSPATH' ) || exit;

define( 'DPMB_DIR', __DIR__ );

require_once DPMB_DIR . '/App/Store.php';
require_once DPMB_DIR . '/App/Abilities.php';

/*
 * The recorder extends QM_Dispatcher, which only exists once Query Monitor has loaded,
 * so it is required inside QM's own dispatcher registration filter.
 */
add_filter(
	'qm/dispatchers',
	static function ( array $dispatchers, $qm ) {
		require_once DPMB_DIR . '/App/Recorder.php';
		$dispatchers['dpmb_recorder'] = new DPMB_Recorder( $qm );
		return $dispatchers;
	},
	10,
	2
);

DPMB_Abilities::init();

/*
 * SQLite Database Integration (bundled with WordPress Studio, Playground) boots Query Monitor early and
 * expects QM 3's `vendor/autoload.php`. QM 4 has no vendor dir and no `QM_PHP::vendor_nope()`, so the
 * notice it hooks fatals every admin page. QM 4 still loads normally as a plugin; drop the broken notice.
 */
if ( ! method_exists( 'QM_PHP', 'vendor_nope' ) ) {
	remove_action( 'all_admin_notices', 'QM_PHP::vendor_nope' );
}
