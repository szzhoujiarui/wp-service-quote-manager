<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\CSV;

use SZZhouJiarui\ServiceQuoteManager\Persistence\RequestRepository;

class CSVExportController {

	private const EXPORT_LIMIT = 5000;

	private const COLUMN_ORDER = array(
		'reference',
		'created_at',
		'name',
		'email',
		'company',
		'service_type',
		'budget_range',
		'desired_start_date',
		'status',
		'message',
	);

	public function __construct(
		private RequestRepository $requestRepository
	) {}

	/**
	 * Register admin hooks.
	 */
	public function register(): void {
		add_action( 'admin_post_sqm_export_csv', array( $this, 'handleExport' ) );
	}

	/**
	 * Handle CSV export.
	 */
	public function handleExport(): void {
		// Check user capability
		if ( ! current_user_can( 'manage_service_quotes' ) ) {
			wp_die( 'You do not have permission to perform this action.' );
		}

		// Verify nonce
		if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'sqm_export_csv' ) ) {
			wp_die( 'Security check failed' );
		}

		// Get filters
		$filters = array(
			'status'       => sanitize_text_field( $_GET['status'] ?? '' ),
			'service_type' => sanitize_text_field( $_GET['service_type'] ?? '' ),
			'budget_range' => sanitize_text_field( $_GET['budget_range'] ?? '' ),
			'date_from'    => sanitize_text_field( $_GET['date_from'] ?? '' ),
			'date_to'      => sanitize_text_field( $_GET['date_to'] ?? '' ),
			'keyword'      => sanitize_text_field( $_GET['keyword'] ?? '' ),
		);

		// Get total count
		$totalRequests = $this->requestRepository->getTotalRequests( $filters );

		// Check export limit
		if ( $totalRequests > self::EXPORT_LIMIT ) {
			$this->sendError(
				'sqm_export_limit',
				sprintf(
					'Export limit exceeded. Found %d requests, but maximum is %d.',
					$totalRequests,
					self::EXPORT_LIMIT
				)
			);
			return;
		}

		// Get requests
		$requests = $this->requestRepository->getRequests( 0, self::EXPORT_LIMIT, $filters );

		// Send CSV
		$this->sendCSV( $requests );
	}

	/**
	 * Send CSV response.
	 */
	private function sendCSV( array $requests ): void {
		// Set headers
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="quote-requests-' . date( 'Y-m-d' ) . '.csv"' );
		header( 'Cache-Control: no-cache, no-store, must-revalidate' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// Open output stream
		$output = fopen( 'php://output', 'w' );

		// Write BOM for UTF-8
		fprintf( $output, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );

		// Write header row
		fputcsv( $output, self::COLUMN_ORDER );

		// Write data rows
		foreach ( $requests as $request ) {
			$row = array();

			foreach ( self::COLUMN_ORDER as $column ) {
				$value = $request[ $column ] ?? '';
				$row[] = $this->sanitizeForCSV( $value );
			}

			fputcsv( $output, $row );
		}

		fclose( $output );
		exit;
	}

	/**
	 * Sanitize value for CSV.
	 */
	private function sanitizeForCSV( string $value ): string {
		// Trim whitespace
		$value = trim( $value );

		// Prevent formula injection
		if ( strlen( $value ) > 0 ) {
			$firstChar = $value[0];

			if ( in_array( $firstChar, array( '=', '+', '-', '@', "\t", "\r" ) ) ) {
				$value = "'" . $value;
			}
		}

		return $value;
	}

	/**
	 * Send error response.
	 */
	private function sendError( string $code, string $message ): void {
		wp_die( $message, 'Export Error', array( 'response' => 400 ) );
	}

	/**
	 * Render export button.
	 */
	public function renderExportButton( array $filters = array() ): void {
		$url = add_query_arg(
			array_merge(
				array( 'action' => 'sqm_export_csv' ),
				$filters
			),
			admin_url( 'admin-post.php' )
		);

		$url = wp_nonce_url( $url, 'sqm_export_csv', '_wpnonce' );

		?>
		<a href="<?php echo esc_url( $url ); ?>" class="button">
			<?php echo esc_html__( 'Export CSV', 'wp-service-quote-manager' ); ?>
		</a>
		<?php
	}
}