<?php
/**
 * Abilities (exposed over MCP by the MCP Adapter) for reading recorded Query Monitor data.
 *
 * Responses are kept compact on purpose: summaries first, details per section, stack traces only on request.
 *
 * @package mcp-for-query-monitor
 */

defined( 'ABSPATH' ) || exit;

class MCPQM_Abilities {

	const CATEGORY = 'mcp-for-query-monitor';

	const SECTIONS = array( 'overview', 'db_queries', 'php_errors', 'http', 'cache', 'transients', 'logger', 'conditionals' );

	public static function init(): void {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	public static function register_category(): void {
		wp_register_ability_category(
			self::CATEGORY,
			array(
				'label'       => __( 'Query Monitor', 'mcp-for-query-monitor' ),
				'description' => __( 'Performance and debugging data recorded by Query Monitor.', 'mcp-for-query-monitor' ),
			)
		);
	}

	public static function can_view(): bool {
		return current_user_can( 'view_query_monitor' );
	}

	public static function register_abilities(): void {
		$read_only = array(
			'annotations'  => array(
				'readonly'    => true,
				'destructive' => false,
				'idempotent'  => true,
			),
			'show_in_rest' => true,
			'mcp'          => array( 'public' => true ),
		);

		wp_register_ability(
			'mcp-for-query-monitor/list-requests',
			array(
				'label'               => __( 'List recorded requests', 'mcp-for-query-monitor' ),
				'description'         => __( 'Lists recently recorded page/admin/AJAX/REST requests, newest first, with one compact summary row each: time, memory, query count and time, duplicate queries, HTTP calls, PHP errors, cache hit rate. Requests are recorded while a user who can view Query Monitor browses the site (local/dev/staging only). Use get-request for details.', 'mcp-for-query-monitor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'limit'        => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
							'default' => 10,
						),
						'type'         => array(
							'type' => 'string',
							'enum' => array( 'frontend', 'admin', 'ajax', 'rest' ),
						),
						'url_contains' => array( 'type' => 'string' ),
					),
					'additionalProperties' => false,
				),
				'execute_callback'    => array( __CLASS__, 'list_requests' ),
				'permission_callback' => array( __CLASS__, 'can_view' ),
				'meta'                => $read_only,
			)
		);

		wp_register_ability(
			'mcp-for-query-monitor/get-request',
			array(
				'label'               => __( 'Get recorded request details', 'mcp-for-query-monitor' ),
				'description'         => __( 'Returns Query Monitor details for one recorded request (default: the latest). Pick only the sections you need. DB queries are sorted slowest first and capped by max_queries; each query and HTTP call shows its first caller frame, full stacks only with include_stacks.', 'mcp-for-query-monitor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => array(
						'id'             => array(
							'type'        => 'string',
							'description' => 'Request id from list-requests. Omit for the latest request.',
						),
						'sections'       => array(
							'type'    => 'array',
							'items'   => array(
								'type' => 'string',
								'enum' => self::SECTIONS,
							),
							'default' => array( 'overview', 'db_queries', 'php_errors', 'http' ),
						),
						'max_queries'    => array(
							'type'    => 'integer',
							'minimum' => 0,
							'maximum' => 1000,
							'default' => 20,
						),
						'include_stacks' => array(
							'type'    => 'boolean',
							'default' => false,
						),
					),
					'additionalProperties' => false,
				),
				'execute_callback'    => array( __CLASS__, 'get_request' ),
				'permission_callback' => array( __CLASS__, 'can_view' ),
				'meta'                => $read_only,
			)
		);

		wp_register_ability(
			'mcp-for-query-monitor/clear-requests',
			array(
				'label'               => __( 'Clear recorded requests', 'mcp-for-query-monitor' ),
				'description'         => __( 'Deletes all recorded request data, e.g. before profiling a fresh set of page loads.', 'mcp-for-query-monitor' ),
				'category'            => self::CATEGORY,
				'input_schema'        => array(
					'type'                 => 'object',
					'properties'           => new stdClass(),
					'additionalProperties' => false,
				),
				'execute_callback'    => array( __CLASS__, 'clear_requests' ),
				'permission_callback' => array( __CLASS__, 'can_view' ),
				'meta'                => array(
					'annotations'  => array(
						'readonly'    => false,
						'destructive' => true,
						'idempotent'  => true,
					),
					'show_in_rest' => true,
					'mcp'          => array( 'public' => true ),
				),
			)
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>
	 */
	public static function list_requests( $input = null ): array {
		$input = (array) $input;
		$rows  = MCPQM_Store::index();

		if ( ! empty( $input['type'] ) ) {
			$rows = array_filter( $rows, static fn( $row ) => $row['type'] === $input['type'] );
		}

		if ( ! empty( $input['url_contains'] ) ) {
			$rows = array_filter( $rows, static fn( $row ) => false !== stripos( $row['url'], (string) $input['url_contains'] ) );
		}

		return array(
			'requests' => array_slice( array_values( $rows ), 0, (int) ( $input['limit'] ?? 10 ) ),
		);
	}

	/**
	 * @param array<string, mixed>|null $input
	 * @return array<string, mixed>|WP_Error
	 */
	public static function get_request( $input = null ) {
		$input = (array) $input;
		$id    = (string) ( $input['id'] ?? '' );

		if ( '' === $id ) {
			$latest = MCPQM_Store::index()[0] ?? null;

			if ( ! $latest ) {
				return new WP_Error( 'mcpqm_empty', __( 'No requests recorded yet. Load a page while logged in as a user who can view Query Monitor.', 'mcp-for-query-monitor' ) );
			}

			$id = $latest['id'];
		}

		$record = MCPQM_Store::get( $id );

		if ( ! $record ) {
			return new WP_Error( 'mcpqm_not_found', __( 'Request not found or expired.', 'mcp-for-query-monitor' ) );
		}

		$sections = ! empty( $input['sections'] ) ? array_intersect( (array) $input['sections'], self::SECTIONS ) : array( 'overview', 'db_queries', 'php_errors', 'http' );
		$stacks   = ! empty( $input['include_stacks'] );
		$data     = $record['data'];
		$out      = array( 'request' => $record['summary'] );

		foreach ( $sections as $section ) {
			$value = $data[ $section ] ?? array();

			if ( 'db_queries' === $section ) {
				$value = self::shape_db_queries( $value, (int) ( $input['max_queries'] ?? 20 ), $stacks );
			} elseif ( 'http' === $section && ! empty( $value['requests'] ) ) {
				$value['requests'] = array_map( static fn( $row ) => self::shape_stack( $row, $stacks ), $value['requests'] );
			} elseif ( in_array( $section, array( 'php_errors', 'transients' ), true ) ) {
				$value = array_map( static fn( $row ) => is_array( $row ) ? self::shape_stack( $row, $stacks ) : $row, (array) $value );
			}

			$out[ $section ] = $value;
		}

		return $out;
	}

	/**
	 * @return array<string, int>
	 */
	public static function clear_requests(): array {
		return array( 'deleted' => MCPQM_Store::clear() );
	}

	/**
	 * @param array<string, mixed> $db
	 * @return array<string, mixed>
	 */
	private static function shape_db_queries( array $db, int $max, bool $stacks ): array {
		if ( empty( $db['queries'] ) ) {
			return $db;
		}

		$queries = $db['queries'];
		usort( $queries, static fn( $a, $b ) => $b['time'] <=> $a['time'] );

		$db['shown']   = min( $max, count( $queries ) );
		$db['queries'] = array_map(
			static fn( $row ) => self::shape_stack( $row, $stacks ),
			array_slice( $queries, 0, $max )
		);

		return $db;
	}

	/**
	 * Replaces a full `stack` with its first frame (`caller`) unless stacks were requested.
	 *
	 * @param array<string, mixed> $row
	 * @return array<string, mixed>
	 */
	private static function shape_stack( array $row, bool $stacks ): array {
		if ( $stacks || ! array_key_exists( 'stack', $row ) ) {
			return $row;
		}

		$row['caller'] = is_array( $row['stack'] ) ? (string) ( $row['stack'][0] ?? '' ) : '';
		unset( $row['stack'] );

		return $row;
	}
}
