# Krstivoja MCP Bridge for Query Monitor

An independent, unofficial add-on for [Query Monitor](https://wordpress.org/plugins/query-monitor/) that records performance data for each request and exposes it as WordPress abilities.
Through the [MCP Adapter](https://github.com/WordPress/mcp-adapter), an AI agent can read it as compact JSON instead of scraping the Query Monitor panel in a browser.

## Why

Query Monitor collects data for one request and throws it away when the page finishes.
Reading its panel in a browser costs an agent tens of thousands of tokens per page.
This plugin stores a summary and the details of your recent requests, so an agent can ask "what was slow?" and get only the parts it needs.

## Requirements

- WordPress 6.9+ (Abilities API in core)
- PHP 7.4+
- Query Monitor (active)
- MCP Adapter, to reach the abilities over MCP (they are also available over the REST API at `/wp-json/wp-abilities/v1/`)

## How it works

- A Query Monitor dispatcher runs on `shutdown` and saves Query Monitor's raw data for the request: overview, DB queries, PHP errors, HTTP calls, object cache, transients, logger and conditionals.
- Only requests from users who can view Query Monitor are recorded.
- Recording is on only for `local`, `development` and `staging` environments (`wp_get_environment_type()`).
- Requests from the agent's own MCP and abilities calls, cron, heartbeat, `favicon.ico` and `robots.txt` are skipped.
- The last 30 requests are kept.
  The index is a non-autoloaded option (`kmcpb_requests`).
  Details are stored in one transient per request, which expires after a day.
  Uninstalling the plugin deletes all of it.

## Abilities

All abilities need the `view_query_monitor` capability.

### `krstivoja-mcp-bridge/list-requests`

Recent requests, newest first, with one summary row each: type, method, URL, status, time, memory, query count and time, duplicate queries, query errors, HTTP calls, PHP errors and cache hit rate.

| Input | Type | Default |
| --- | --- | --- |
| `limit` | integer (1–100) | `10` |
| `type` | `frontend` \| `admin` \| `ajax` \| `rest` | all |
| `url_contains` | string | — |

### `krstivoja-mcp-bridge/get-request`

Details for one request.

| Input | Type | Default |
| --- | --- | --- |
| `id` | string (from `list-requests`) | latest request |
| `sections` | array of `overview`, `db_queries`, `php_errors`, `http`, `cache`, `transients`, `logger`, `conditionals` | `overview`, `db_queries`, `php_errors`, `http` |
| `max_queries` | integer (0–1000) | `20` |
| `include_stacks` | boolean | `false` |

DB queries are sorted slowest first and capped at `max_queries`.
Without `include_stacks`, each query, HTTP call, PHP error and transient shows only its first stack frame as `caller`.

### `krstivoja-mcp-bridge/clear-requests`

Deletes all recorded data, for example before profiling a fresh set of page loads.

## Usage

1. Activate Query Monitor and this plugin.
2. Load the pages you want to inspect while logged in as an administrator.
3. Ask the agent to call `krstivoja-mcp-bridge/list-requests`, then `krstivoja-mcp-bridge/get-request` for the request you care about.

With the MCP Adapter's default server, the call looks like this:

```json
{
  "ability_name": "krstivoja-mcp-bridge/get-request",
  "parameters": { "sections": ["overview", "db_queries"], "max_queries": 10 }
}
```

## Filters

| Filter | Purpose | Default |
| --- | --- | --- |
| `kmcpb/enabled` | Turn recording on or off | `true` for local, development and staging |
| `kmcpb/record_request` | Skip or allow a single request (`$record`, `$uri`) | `true`, except for the skipped requests above |
| `kmcpb/max_requests` | Number of requests kept | `30` |

## SQLite and WordPress Studio

On SQLite sites, Query Monitor's `db.php` drop-in can't be installed, because the SQLite integration already occupies that file.
The SQLite driver still logs queries when `SAVEQUERIES` is on.
WordPress Studio, however, writes `if ( !defined( 'SAVEQUERIES' ) ) { define( 'SAVEQUERIES', false ); }` into `wp-config.php`.
To get DB query data, add this line above it:

```php
define( 'SAVEQUERIES', true );
```

Queries then show their calling function.
Attribution to a plugin or theme component needs Query Monitor's own drop-in, so it isn't available on SQLite.

The SQLite integration (3.1.x) also tries to boot Query Monitor early, using the old Query Monitor 3 layout.
On Query Monitor 4 it hooks a missing `QM_PHP::vendor_nope()` admin notice, which crashes every admin page with a fatal error.
This plugin removes that broken notice.

## License

GPL-2.0-or-later
