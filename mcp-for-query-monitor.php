<?php
/**
 * Plugin Name:       MCP for Query Monitor
 * Description:       Records recent Query Monitor data per request and exposes it as read-only abilities (MCP via the MCP Adapter) so an AI agent can inspect performance without loading the QM panel.
 * Version:           0.1.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Requires Plugins:  query-monitor
 * Author:            Marko Krstić
 * License:           GPL-2.0-or-later
 * Text Domain:       mcp-for-query-monitor
 *
 * @package mcp-for-query-monitor
 */

defined( 'ABSPATH' ) || exit;

define( 'MCPQM_DIR', __DIR__ );

require_once MCPQM_DIR . '/App/Store.php';
require_once MCPQM_DIR . '/App/Abilities.php';

/*
 * The recorder extends QM_Dispatcher, which only exists once Query Monitor has loaded,
 * so it is required inside QM's own dispatcher registration filter.
 */
add_filter(
	'qm/dispatchers',
	static function ( array $dispatchers, $qm ) {
		require_once MCPQM_DIR . '/App/Recorder.php';
		$dispatchers['mcpqm_recorder'] = new MCPQM_Recorder( $qm );
		return $dispatchers;
	},
	10,
	2
);

MCPQM_Abilities::init();

/*
 * SQLite Database Integration (bundled with WordPress Studio, Playground) boots Query Monitor early and
 * expects QM 3's `vendor/autoload.php`. QM 4 has no vendor dir and no `QM_PHP::vendor_nope()`, so the
 * notice it hooks fatals every admin page. QM 4 still loads normally as a plugin; drop the broken notice.
 */
if ( ! method_exists( 'QM_PHP', 'vendor_nope' ) ) {
	remove_action( 'all_admin_notices', 'QM_PHP::vendor_nope' );
}
