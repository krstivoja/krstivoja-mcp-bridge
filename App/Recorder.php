<?php
/**
 * Query Monitor dispatcher that, instead of printing output, stores the collected data
 * of the current request for later inspection through abilities.
 *
 * @package mcp-for-query-monitor
 */

defined( 'ABSPATH' ) || exit;

class MCPQM_Recorder extends QM_Dispatcher {

	/**
	 * @var string
	 */
	public $id = 'mcpqm_recorder';

	public function __construct( QM_Plugin $qm ) {
		parent::__construct( $qm );

		// Before the HTML dispatcher (priority 9) so the data is untouched by its output.
		add_action( 'shutdown', array( $this, 'dispatch' ), 8 );
	}

	/**
	 * @return bool
	 */
	#[\Override]
	public function is_active() {
		if ( ! self::user_can_view() ) {
			return false;
		}

		$enabled = in_array( wp_get_environment_type(), array( 'local', 'development', 'staging' ), true );

		/**
		 * Filters whether requests are recorded. Off on production by default.
		 *
		 * @param bool $enabled
		 */
		if ( ! apply_filters( 'mcpqm/enabled', $enabled ) ) {
			return false;
		}

		return $this->is_recordable_request();
	}

	/**
	 * Skips noise: the agent's own MCP/abilities calls, cron, heartbeat, static files.
	 */
	private function is_recordable_request(): bool {
		$uri = self::request_uri();

		$skip = wp_doing_cron()
			|| ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 'heartbeat' === sanitize_key( wp_unslash( $_REQUEST['action'] ) ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change
			|| preg_match( '#(/wp-json/|rest_route=/?)(mcp|wp-abilities)\b#', $uri )
			|| preg_match( '#/(favicon\.ico|robots\.txt)(\?|$)#', $uri );

		/**
		 * Filters whether the current request is recorded.
		 *
		 * @param bool   $record
		 * @param string $uri
		 */
		return (bool) apply_filters( 'mcpqm/record_request', ! $skip, $uri );
	}

	/**
	 * Sanitized request path and query string.
	 */
	private static function request_uri(): string {
		return isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	}

	/**
	 * @return void
	 */
	public function dispatch() {
		if ( ! $this->should_dispatch() ) {
			return;
		}

		foreach ( (array) glob( $this->qm->plugin_path( 'output/raw/*.php' ) ) as $file ) {
			include_once $file;
		}

		$data = array();

		/** @var array<string, QM_Output_Raw> $outputters */
		$outputters = $this->get_outputters( 'raw' );

		foreach ( $outputters as $key => $output ) {
			$data[ $key ] = $output->get_output();
		}

		$data['overview']   = $this->overview();
		$data['php_errors'] = $this->php_errors();

		$summary = $this->summary( $data );

		MCPQM_Store::add( $summary, $data );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function overview(): array {
		$collector = QM_Collectors::get( 'overview' );

		if ( ! $collector ) {
			return array();
		}

		/** @var QM_Data_Overview $d */
		$d = $collector->get_data();

		return array(
			'time_s'          => round( (float) $d->time_taken, 4 ),
			'memory_mb'       => round( (float) $d->memory / 1048576, 1 ),
			'memory_limit_mb' => round( (float) $d->memory_limit / 1048576 ),
			'memory_usage'    => round( (float) $d->memory_usage, 1 ),
		);
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	private function php_errors(): array {
		$collector = QM_Collectors::get( 'php_errors' );

		if ( ! $collector ) {
			return array();
		}

		$errors = array();

		foreach ( (array) $collector->get_data()->errors as $error ) {
			$trace    = $error->trace ?? null;
			$callsite = $trace ? $trace->get_callsite() : null;

			$errors[] = array(
				'level'     => $error->level,
				'message'   => $error->message,
				'count'     => $error->count ?? 1,
				'file'      => $callsite ? QM_Util::standard_dir( $callsite->file, '' ) : '',
				'line'      => $callsite->line ?? null,
				'component' => $trace ? $trace->get_component()->name : '',
				'stack'     => $trace ? $trace->get_stack() : array(),
			);
		}

		return $errors;
	}

	/**
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>
	 */
	private function summary( array $data ): array {
		$db   = $data['db_queries'] ?? array();
		$http = $data['http'] ?? array();

		if ( wp_doing_ajax() ) {
			$type = 'ajax';
		} elseif ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			$type = 'rest';
		} elseif ( is_admin() ) {
			$type = 'admin';
		} else {
			$type = 'frontend';
		}

		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$uri  = self::request_uri();

		return array(
			'id'             => wp_generate_password( 10, false ),
			'recorded_at'    => gmdate( 'c' ),
			'type'           => $type,
			'method'         => isset( $_SERVER['REQUEST_METHOD'] ) ? sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '',
			'url'            => ( is_ssl() ? 'https://' : 'http://' ) . $host . $uri,
			'status'         => (int) http_response_code(),
			'time_s'         => $data['overview']['time_s'] ?? null,
			'memory_mb'      => $data['overview']['memory_mb'] ?? null,
			'queries'        => $db['total'] ?? 0,
			'query_time_s'   => $db['time'] ?? 0,
			'duplicate_sql'  => $db['dupes']['total'] ?? 0,
			'query_errors'   => $db['errors']['total'] ?? 0,
			'http_calls'     => $http['total'] ?? 0,
			'http_time_s'    => $http['time'] ?? 0,
			'php_errors'     => count( $data['php_errors'] ),
			'cache_hit_pct'  => $data['cache']['hit_percentage'] ?? null,
		);
	}
}
