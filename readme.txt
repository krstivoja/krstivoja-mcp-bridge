=== MCP for Query Monitor ===
Contributors: krstivoja
Tags: query monitor, mcp, abilities, performance, debug
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Records Query Monitor data for each request and exposes it as abilities, so an AI agent can read it over MCP.

== Description ==

Query Monitor collects data for one request and throws it away when the page finishes.
This add-on for Query Monitor stores a compact summary and the details of your recent requests.
It exposes them as WordPress abilities, which the MCP Adapter makes available to AI agents.

Abilities (all need the `view_query_monitor` capability):

* `mcp-for-query-monitor/list-requests` — recent requests with time, memory, query count, duplicate queries, HTTP calls, PHP errors and cache hit rate.
* `mcp-for-query-monitor/get-request` — details for one request; pick the sections, slowest queries first, stack traces only on request.
* `mcp-for-query-monitor/clear-requests` — deletes the recorded data.

Recording only runs for users who can view Query Monitor, and only on local, development and staging environments.
The last 30 requests are kept.

On SQLite sites such as WordPress Studio, define `SAVEQUERIES` as `true` in `wp-config.php` to get DB query data.
See README.md for details.

== Changelog ==

= 0.1.0 =
* Initial release.
