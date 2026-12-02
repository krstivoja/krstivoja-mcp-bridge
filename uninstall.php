<?php
/**
 * Removes all recorded request data.
 *
 * @package dplugins-mcp-bridge
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

require_once __DIR__ . '/App/Store.php';

DPMB_Store::clear();
