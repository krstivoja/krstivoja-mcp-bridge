<?php
/**
 * Removes all recorded request data.
 *
 * @package mcp-for-query-monitor
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/App/Store.php';

MCPQM_Store::clear();
