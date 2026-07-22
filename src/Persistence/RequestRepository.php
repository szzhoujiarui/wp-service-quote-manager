<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Persistence;

class RequestRepository {

	/**
	 * Create a new request.
	 */
	public function create( array $data ): int {
		// Generate reference
		$reference = $this->generateReference();

		$postId = wp_insert_post(
			array(
				'post_type'    => 'sqm_request',
				'post_status'  => 'publish',
				'post_title'   => sanitize_text_field( $data['name'] ?? '' ),
				'post_content' => sanitize_textarea_field( $data['message'] ?? '' ),
				'meta_input'   => array(
					'_sqm_reference'          => $reference,
					'_sqm_email'              => sanitize_email( $data['email'] ?? '' ),
					'_sqm_company'            => sanitize_text_field( $data['company'] ?? '' ),
					'_sqm_service_type'       => sanitize_text_field( $data['service_type'] ?? '' ),
					'_sqm_budget_range'       => sanitize_text_field( $data['budget_range'] ?? '' ),
					'_sqm_desired_start_date' => sanitize_text_field( $data['desired_start_date'] ?? '' ),
					'_sqm_status'             => 'new',
					'_sqm_submission_token'   => sanitize_text_field( $data['token'] ?? '' ),
					'_sqm_webhook_state'      => 'disabled',
					'_sqm_ip_address'         => $this->getClientIp(),
					'_sqm_user_agent'         => sanitize_text_field( $_SERVER['HTTP_USER_AGENT'] ?? '' ),
				),
			)
		);

		if ( is_wp_error( $postId ) ) {
			throw new \RuntimeException( 'Failed to create request: ' . $postId->get_error_message() );
		}

		// Add status history
		$this->addStatusHistory( $postId, '', 'new', 'Request created' );

		return $postId;
	}

	/**
	 * Generate unique reference.
	 */
	private function generateReference(): string {
		return 'SQM-' . strtoupper( substr( uniqid(), -8 ) );
	}

	/**
	 * Update request status.
	 */
	public function updateStatus( int $requestId, string $status, string $reason = '' ): bool {
		$oldStatus = get_post_meta( $requestId, '_sqm_status', true );

		$updated = update_post_meta( $requestId, '_sqm_status', $status );

		if ( $updated ) {
			$this->addStatusHistory( $requestId, $oldStatus, $status, $reason );
		}

		return (bool) $updated;
	}

	/**
	 * Get request by ID.
	 */
	public function getById( int $requestId ): ?array {
		$post = get_post( $requestId );

		if ( ! $post || $post->post_type !== 'sqm_request' ) {
			return null;
		}

		return array(
			'id'                 => $post->ID,
			'reference'          => get_post_meta( $post->ID, '_sqm_reference', true ),
			'name'               => $post->post_title,
			'email'              => get_post_meta( $post->ID, '_sqm_email', true ),
			'company'            => get_post_meta( $post->ID, '_sqm_company', true ),
			'service_type'       => get_post_meta( $post->ID, '_sqm_service_type', true ),
			'budget_range'       => get_post_meta( $post->ID, '_sqm_budget_range', true ),
			'desired_start_date' => get_post_meta( $post->ID, '_sqm_desired_start_date', true ),
			'message'            => $post->post_content,
			'status'             => get_post_meta( $post->ID, '_sqm_status', true ),
			'submission_token'   => get_post_meta( $post->ID, '_sqm_submission_token', true ),
			'webhook_state'      => get_post_meta( $post->ID, '_sqm_webhook_state', true ),
			'created_at'         => $post->post_date_gmt,
			'updated_at'         => $post->post_modified_gmt,
		);
	}

	/**
	 * Get requests with pagination and filters.
	 */
	public function getRequests( int $offset, int $perPage, array $filters = array() ): array {
		$args = array(
			'post_type'      => 'sqm_request',
			'post_status'    => 'publish',
			'posts_per_page' => $perPage,
			'offset'         => $offset,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		// Add status filter
		if ( ! empty( $filters['status'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_sqm_status',
				'value' => sanitize_text_field( $filters['status'] ),
			);
		}

		// Add service type filter
		if ( ! empty( $filters['service_type'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_sqm_service_type',
				'value' => sanitize_text_field( $filters['service_type'] ),
			);
		}

		// Add budget range filter
		if ( ! empty( $filters['budget_range'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_sqm_budget_range',
				'value' => sanitize_text_field( $filters['budget_range'] ),
			);
		}

		// Add date range filter
		if ( ! empty( $filters['date_from'] ) ) {
			$args['date_query'][] = array(
				'after'     => sanitize_text_field( $filters['date_from'] ),
				'inclusive' => true,
			);
		}

		if ( ! empty( $filters['date_to'] ) ) {
			$args['date_query'][] = array(
				'before'    => sanitize_text_field( $filters['date_to'] ),
				'inclusive' => true,
			);
		}

		// Add keyword search
		if ( ! empty( $filters['keyword'] ) ) {
			$args['s'] = sanitize_text_field( $filters['keyword'] );
		}

		$posts    = get_posts( $args );
		$requests = array();

		foreach ( $posts as $post ) {
			$requests[] = $this->getById( $post->ID );
		}

		return $requests;
	}

	/**
	 * Get total requests count with filters.
	 */
	public function getTotalRequests( array $filters = array() ): int {
		$args = array(
			'post_type'      => 'sqm_request',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		);

		// Add status filter
		if ( ! empty( $filters['status'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_sqm_status',
				'value' => sanitize_text_field( $filters['status'] ),
			);
		}

		// Add service type filter
		if ( ! empty( $filters['service_type'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_sqm_service_type',
				'value' => sanitize_text_field( $filters['service_type'] ),
			);
		}

		// Add budget range filter
		if ( ! empty( $filters['budget_range'] ) ) {
			$args['meta_query'][] = array(
				'key'   => '_sqm_budget_range',
				'value' => sanitize_text_field( $filters['budget_range'] ),
			);
		}

		// Add keyword search
		if ( ! empty( $filters['keyword'] ) ) {
			$args['s'] = sanitize_text_field( $filters['keyword'] );
		}

		return count( get_posts( $args ) );
	}

	/**
	 * Update request webhook state.
	 */
	public function updateWebhookState( int $requestId, string $webhookState ): bool {
		return (bool) update_post_meta( $requestId, '_sqm_webhook_state', $webhookState );
	}

	/**
	 * Add internal note.
	 */
	public function addNote( int $requestId, string $note ): bool {
		$commentId = wp_insert_comment(
			array(
				'comment_post_ID'  => $requestId,
				'comment_content'  => sanitize_textarea_field( $note ),
				'comment_type'     => 'sqm_internal_note',
				'user_id'          => get_current_user_id(),
				'comment_approved' => '1',
			)
		);

		return $commentId !== false;
	}

	/**
	 * Add status history entry.
	 */
	private function addStatusHistory( int $requestId, string $oldStatus, string $newStatus, string $reason ): void {
		$history = sprintf(
			'Status changed from "%s" to "%s". Reason: %s',
			$oldStatus ?: 'none',
			$newStatus,
			$reason ?: 'No reason provided'
		);

		wp_insert_comment(
			array(
				'comment_post_ID'  => $requestId,
				'comment_content'  => $history,
				'comment_type'     => 'sqm_status_history',
				'user_id'          => get_current_user_id(),
				'comment_approved' => '1',
			)
		);
	}

	/**
	 * Get client IP address.
	 */
	private function getClientIp(): string {
		$ip = '';

		if ( ! empty( $_SERVER['HTTP_CLIENT_IP'] ) ) {
			$ip = $_SERVER['HTTP_CLIENT_IP'];
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = $_SERVER['REMOTE_ADDR'];
		}

		return sanitize_text_field( $ip );
	}
}
