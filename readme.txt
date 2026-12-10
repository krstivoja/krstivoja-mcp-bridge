=== Krstivoja MCP Bridge for Query Monitor ===
Contributors: krstivoja, dplugins
Tags: query monitor, mcp, abilities, performance, debug
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Records Query Monitor data for each request and exposes it as abilities, so an AI agent can read it over MCP.

== Description ==

Query Monitor collects data for one request and throws it away when the page finishes.
This add-on for Query Monitor stores a compact summary and the details of your recent requests.
It exposes them as WordPress abilities, which the MCP Adapter makes available to AI agents.

Abilities (all need the `view_query_monitor` capability). Two only read data; `clear-requests` deletes it:

* `krstivoja-mcp-bridge/list-requests` — recent requests with time, memory, query count, duplicate queries, HTTP calls, PHP errors and cache hit rate.
* `krstivoja-mcp-bridge/get-request` — details for one request; pick the sections, slowest queries first, stack traces only on request.
* `krstivoja-mcp-bridge/clear-requests` — deletes all recorded request data (not marked read-only). It touches only this plugin's own stored data, never Query Monitor's or the site's.

Recording only runs for users who can view Query Monitor, and only on local, development and staging environments.
The last 30 requests are kept.

On SQLite sites such as WordPress Studio, define `SAVEQUERIES` as `true` in `wp-config.php` to get DB query data.
See README.md for details.

This is an independent plugin by Marko Krstić (krstivoja). It is not affiliated with or endorsed by Query Monitor, its author, or the Model Context Protocol (MCP) project.

== Changelog ==

= 1.0.0 =
* First stable release.

= 0.0.1 =
* Initial release.
