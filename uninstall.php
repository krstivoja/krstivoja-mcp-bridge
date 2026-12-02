<?php
/**
 * Removes all recorded request data.
 *
 * @package krstivoja-mcp-bridge
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/App/Store.php';

KMCPB_Store::clear();
