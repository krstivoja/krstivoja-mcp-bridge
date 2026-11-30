<?php
/**
 * Storage for recorded requests: a small non-autoloaded index option plus one transient per request.
 *
 * @package mcp-for-query-monitor
 */

defined( 'ABSPATH' ) || exit;

class MCPQM_Store {

	const INDEX_OPTION = 'mcpqm_requests';
	const TRANSIENT    = 'mcpqm_req_';

	/**
	 * Maximum number of requests kept.
	 */
	public static function max_requests(): int {
		/**
		 * Filters how many recent requests are kept.
		 *
		 * @param int $max Default 30.
		 */
		return max( 1, (int) apply_filters( 'mcpqm/max_requests', 30 ) );
	}

	/**
	 * @param array<string, mixed> $summary Summary row (must contain `id`).
	 * @param array<string, mixed> $data    Full recorded data.
	 */
	public static function add( array $summary, array $data ): void {
		set_transient( self::TRANSIENT . $summary['id'], $data, DAY_IN_SECONDS );

		$index = self::index();
		array_unshift( $index, $summary );

		foreach ( array_slice( $index, self::max_requests() ) as $dropped ) {
			delete_transient( self::TRANSIENT . $dropped['id'] );
		}

		update_option( self::INDEX_OPTION, array_slice( $index, 0, self::max_requests() ), false );
	}

	/**
	 * Summaries, newest first. Entries whose data has expired are skipped.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function index(): array {
		$index = get_option( self::INDEX_OPTION, array() );
		return is_array( $index ) ? array_values( $index ) : array();
	}

	/**
	 * @return array{summary: array<string, mixed>, data: array<string, mixed>}|null
	 */
	public static function get( string $id ): ?array {
		foreach ( self::index() as $summary ) {
			if ( $summary['id'] !== $id ) {
				continue;
			}

			$data = get_transient( self::TRANSIENT . $id );

			return is_array( $data ) ? array( 'summary' => $summary, 'data' => $data ) : null;
		}

		return null;
	}

	public static function clear(): int {
		$index = self::index();

		foreach ( $index as $summary ) {
			delete_transient( self::TRANSIENT . $summary['id'] );
		}

		delete_option( self::INDEX_OPTION );

		return count( $index );
	}
}
