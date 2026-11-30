<?php
/**
 * Plugin Name:       Query Monitor MCP
 * Description:       Records recent Query Monitor data per request and exposes it as read-only abilities (MCP via the MCP Adapter) so an AI agent can inspect performance without loading the QM panel.
 * Version:           0.1.0
 * Requires at least: 6.9
 * Requires PHP:      7.4
 * Requires Plugins:  query-monitor
 * Author:            Marko Krstić
 * License:           GPL-2.0-or-later
 * Text Domain:       query-monitor-mcp
 *
 * @package query-monitor-mcp
 */

defined( 'ABSPATH' ) || exit;

define( 'QM_MCP_DIR', __DIR__ );

require_once QM_MCP_DIR . '/App/Store.php';
require_once QM_MCP_DIR . '/App/Abilities.php';

/*
 * The recorder extends QM_Dispatcher, which only exists once Query Monitor has loaded,
 * so it is required inside QM's own dispatcher registration filter.
 */
add_filter(
	'qm/dispatchers',
	static function ( array $dispatchers, $qm ) {
		require_once QM_MCP_DIR . '/App/Recorder.php';
		$dispatchers['mcp_recorder'] = new QM_MCP_Recorder( $qm );
		return $dispatchers;
	},
	10,
	2
);

QM_MCP_Abilities::init();
