<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Persistence;

use SZZhouJiarui\ServiceQuoteManager\Domain\DeliveryJob;

class DeliveryRepository {

	/**
	 * Create a delivery job.
	 */
	public function create( int $requestId, string $event, array $payload ): DeliveryJob {
		global $wpdb;

		$deliveryUuid = wp_generate_uuid4();
		$table        = $wpdb->prefix . 'sqm_webhook_jobs';

		$wpdb->insert(
			$table,
			array(
				'delivery_uuid'   => $deliveryUuid,
				'request_id'      => $requestId,
				'event'           => $event,
				'payload_json'    => wp_json_encode( $payload ),
				'state'           => DeliveryJob::STATE_PENDING,
				'next_attempt_at' => date( 'Y-m-d H:i:s' ),
				'created_at'      => date( 'Y-m-d H:i:s' ),
				'updated_at'      => date( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		$jobId = $wpdb->insert_id;

		return $this->getById( $jobId );
	}

	/**
	 * Get job by ID.
	 */
	public function getById( int $jobId ): ?DeliveryJob {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_webhook_jobs';

		$result = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d",
				$jobId
			),
			ARRAY_A
		);

		if ( ! $result ) {
			return null;
		}

		return DeliveryJob::fromArray( $result );
	}

	/**
	 * Get job by delivery UUID.
	 */
	public function getByDeliveryUuid( string $deliveryUuid ): ?DeliveryJob {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_webhook_jobs';

		$result = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE delivery_uuid = %s",
				$deliveryUuid
			),
			ARRAY_A
		);

		if ( ! $result ) {
			return null;
		}

		return DeliveryJob::fromArray( $result );
	}

	/**
	 * Claim a due job for processing.
	 */
	public function claimDueJob(): ?DeliveryJob {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_webhook_jobs';

		$result = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} 
             WHERE (state = 'pending' AND next_attempt_at <= NOW()) 
             OR (state = 'processing' AND lease_expires_at <= NOW())
             ORDER BY next_attempt_at ASC 
             LIMIT 1",
				ARRAY_A
			)
		);

		if ( ! $result ) {
			return null;
		}

		$job = DeliveryJob::fromArray( $result );
		$job->claim();

		$this->update( $job );

		return $job;
	}

	/**
	 * Update job in database.
	 */
	private function update( DeliveryJob $job ): bool {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_webhook_jobs';

		$data = $job->toArray();

		return $wpdb->update(
			$table,
			array(
				'state'            => $data['state'],
				'attempt_count'    => $data['attempt_count'],
				'next_attempt_at'  => $data['next_attempt_at'],
				'lease_expires_at' => $data['lease_expires_at'],
				'http_status'      => $data['http_status'],
				'error_code'       => $data['error_code'],
				'updated_at'       => date( 'Y-m-d H:i:s' ),
			),
			array(
				'id' => $data['id'],
			),
			array( '%s', '%d', '%s', '%s', '%d', '%s', '%s' ),
			array( '%d' )
		) !== false;
	}

	/**
	 * Mark job as delivered.
	 */
	public function markDelivered( int $jobId, int $httpStatus ): bool {
		$job = $this->getById( $jobId );

		if ( ! $job ) {
			return false;
		}

		$job->markDelivered( $httpStatus );

		return $this->update( $job );
	}

	/**
	 * Mark job as failed.
	 */
	public function markFailed( int $jobId, int $httpStatus, string $errorCode ): bool {
		$job = $this->getById( $jobId );

		if ( ! $job ) {
			return false;
		}

		$job->markFailed( $httpStatus, $errorCode );

		return $this->update( $job );
	}

	/**
	 * Schedule next retry.
	 */
	public function scheduleRetry( int $jobId ): bool {
		$job = $this->getById( $jobId );

		if ( ! $job ) {
			return false;
		}

		$job->scheduleRetry();

		return $this->update( $job );
	}

	/**
	 * Get jobs by request ID.
	 */
	public function getByRequestId( int $requestId ): array {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_webhook_jobs';

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE request_id = %d ORDER BY created_at DESC",
				$requestId
			),
			ARRAY_A
		);

		$jobs = array();

		foreach ( $results as $result ) {
			$jobs[] = DeliveryJob::fromArray( $result );
		}

		return $jobs;
	}

	/**
	 * Get pending jobs count.
	 */
	public function getPendingCount(): int {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_webhook_jobs';

		$result = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE state = 'pending'"
		);

		return (int) $result;
	}

	/**
	 * Get failed jobs count.
	 */
	public function getFailedCount(): int {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_webhook_jobs';

		$result = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE state = 'failed'"
		);

		return (int) $result;
	}
}
