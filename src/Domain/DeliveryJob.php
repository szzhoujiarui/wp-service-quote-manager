<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Domain;

class DeliveryJob {

	private int $id;
	private string $deliveryUuid;
	private int $requestId;
	private string $event;
	private array $payload;
	private int $attemptCount;
	private string $state;
	private ?\DateTime $nextAttemptAt;
	private ?\DateTime $leaseExpiresAt;
	private ?int $httpStatus;
	private ?string $errorCode;
	private \DateTime $createdAt;
	private \DateTime $updatedAt;

	/**
	 * Delivery job states.
	 */
	public const STATE_PENDING    = 'pending';
	public const STATE_PROCESSING = 'processing';
	public const STATE_DELIVERED  = 'delivered';
	public const STATE_FAILED     = 'failed';

	/**
	 * Allowed state transitions.
	 */
	private const ALLOWED_TRANSITIONS = array(
		self::STATE_PENDING    => array( self::STATE_PROCESSING ),
		self::STATE_PROCESSING => array( self::STATE_PENDING, self::STATE_DELIVERED, self::STATE_FAILED ),
		self::STATE_DELIVERED  => array(), // Terminal state
		self::STATE_FAILED     => array(), // Terminal state
	);

	/**
	 * Retry delays in minutes.
	 */
	private const RETRY_DELAYS = array( 1, 5, 30 );

	/**
	 * Maximum attempts before failure.
	 */
	private const MAX_ATTEMPTS = 4;

	public function __construct(
		int $id,
		string $deliveryUuid,
		int $requestId,
		string $event,
		array $payload,
		int $attemptCount = 0,
		string $state = self::STATE_PENDING,
		?\DateTime $nextAttemptAt = null,
		?\DateTime $leaseExpiresAt = null,
		?int $httpStatus = null,
		?string $errorCode = null,
		?\DateTime $createdAt = null,
		?\DateTime $updatedAt = null
	) {
		$this->id             = $id;
		$this->deliveryUuid   = $deliveryUuid;
		$this->requestId      = $requestId;
		$this->event          = $event;
		$this->payload        = $payload;
		$this->attemptCount   = $attemptCount;
		$this->state          = $state;
		$this->nextAttemptAt  = $nextAttemptAt;
		$this->leaseExpiresAt = $leaseExpiresAt;
		$this->httpStatus     = $httpStatus;
		$this->errorCode      = $errorCode;
		$this->createdAt      = $createdAt ?: new \DateTime();
		$this->updatedAt      = $updatedAt ?: new \DateTime();
	}

	/**
	 * Get job ID.
	 */
	public function getId(): int {
		return $this->id;
	}

	/**
	 * Get delivery UUID.
	 */
	public function getDeliveryUuid(): string {
		return $this->deliveryUuid;
	}

	/**
	 * Get request ID.
	 */
	public function getRequestId(): int {
		return $this->requestId;
	}

	/**
	 * Get event name.
	 */
	public function getEvent(): string {
		return $this->event;
	}

	/**
	 * Get payload.
	 */
	public function getPayload(): array {
		return $this->payload;
	}

	/**
	 * Get attempt count.
	 */
	public function getAttemptCount(): int {
		return $this->attemptCount;
	}

	/**
	 * Get current state.
	 */
	public function getState(): string {
		return $this->state;
	}

	/**
	 * Get next attempt date.
	 */
	public function getNextAttemptAt(): ?\DateTime {
		return $this->nextAttemptAt;
	}

	/**
	 * Get lease expiration date.
	 */
	public function getLeaseExpiresAt(): ?\DateTime {
		return $this->leaseExpiresAt;
	}

	/**
	 * Get HTTP status.
	 */
	public function getHttpStatus(): ?int {
		return $this->httpStatus;
	}

	/**
	 * Get error code.
	 */
	public function getErrorCode(): ?string {
		return $this->errorCode;
	}

	/**
	 * Get creation date.
	 */
	public function getCreatedAt(): \DateTime {
		return $this->createdAt;
	}

	/**
	 * Get last update date.
	 */
	public function getUpdatedAt(): \DateTime {
		return $this->updatedAt;
	}

	/**
	 * Check if job is due for processing.
	 */
	public function isDue(): bool {
		if ( $this->state !== self::STATE_PENDING ) {
			return false;
		}

		return $this->nextAttemptAt === null || new \DateTime() >= $this->nextAttemptAt;
	}

	/**
	 * Check if lease has expired.
	 */
	public function isLeaseExpired(): bool {
		if ( $this->state !== self::STATE_PROCESSING ) {
			return false;
		}

		return $this->leaseExpiresAt !== null && new \DateTime() >= $this->leaseExpiresAt;
	}

	/**
	 * Check if job can be claimed.
	 */
	public function canBeClaimed(): bool {
		return $this->isDue() || $this->isLeaseExpired();
	}

	/**
	 * Claim the job for processing.
	 *
	 * @throws \RuntimeException if job cannot be claimed
	 */
	public function claim( int $leaseMinutes = 5 ): void {
		if ( ! $this->canBeClaimed() ) {
			throw new \RuntimeException( 'Job cannot be claimed' );
		}

		$this->state          = self::STATE_PROCESSING;
		$this->leaseExpiresAt = new \DateTime( "+{$leaseMinutes} minutes" );
		$this->updatedAt      = new \DateTime();
	}

	/**
	 * Mark job as delivered.
	 *
	 * @throws \RuntimeException if job is not in processing state
	 */
	public function markDelivered( int $httpStatus ): void {
		if ( $this->state !== self::STATE_PROCESSING ) {
			throw new \RuntimeException( 'Job must be in processing state to mark as delivered' );
		}

		$this->state          = self::STATE_DELIVERED;
		$this->httpStatus     = $httpStatus;
		$this->leaseExpiresAt = null;
		$this->updatedAt      = new \DateTime();
	}

	/**
	 * Mark job as failed.
	 *
	 * @throws \RuntimeException if job is not in processing state
	 */
	public function markFailed( int $httpStatus, string $errorCode ): void {
		if ( $this->state !== self::STATE_PROCESSING ) {
			throw new \RuntimeException( 'Job must be in processing state to mark as failed' );
		}

		$this->state          = self::STATE_FAILED;
		$this->httpStatus     = $httpStatus;
		$this->errorCode      = $errorCode;
		$this->leaseExpiresAt = null;
		$this->updatedAt      = new \DateTime();
	}

	/**
	 * Schedule next retry.
	 *
	 * @throws \RuntimeException if job is not in processing state or max attempts reached
	 */
	public function scheduleRetry(): void {
		if ( $this->state !== self::STATE_PROCESSING ) {
			throw new \RuntimeException( 'Job must be in processing state to schedule retry' );
		}

		if ( $this->attemptCount >= self::MAX_ATTEMPTS ) {
			throw new \RuntimeException( 'Maximum attempts reached' );
		}

		$delayMinutes = self::RETRY_DELAYS[ $this->attemptCount ] ?? end( self::RETRY_DELAYS );

		$this->state          = self::STATE_PENDING;
		$this->nextAttemptAt  = new \DateTime( "+{$delayMinutes} minutes" );
		$this->leaseExpiresAt = null;
		++$this->attemptCount;
		$this->updatedAt = new \DateTime();
	}

	/**
	 * Increment attempt count.
	 */
	public function incrementAttempt(): void {
		++$this->attemptCount;
		$this->updatedAt = new \DateTime();
	}

	/**
	 * Check if job is in terminal state.
	 */
	public function isTerminal(): bool {
		return $this->state === self::STATE_DELIVERED || $this->state === self::STATE_FAILED;
	}

	/**
	 * Check if job can be retried.
	 */
	public function canRetry(): bool {
		return $this->state === self::STATE_PROCESSING && $this->attemptCount < self::MAX_ATTEMPTS;
	}

	/**
	 * Convert to array for storage.
	 */
	public function toArray(): array {
		return array(
			'id'               => $this->id,
			'delivery_uuid'    => $this->deliveryUuid,
			'request_id'       => $this->requestId,
			'event'            => $this->event,
			'payload'          => $this->payload,
			'attempt_count'    => $this->attemptCount,
			'state'            => $this->state,
			'next_attempt_at'  => $this->nextAttemptAt?->format( 'Y-m-d H:i:s' ),
			'lease_expires_at' => $this->leaseExpiresAt?->format( 'Y-m-d H:i:s' ),
			'http_status'      => $this->httpStatus,
			'error_code'       => $this->errorCode,
			'created_at'       => $this->createdAt->format( 'Y-m-d H:i:s' ),
			'updated_at'       => $this->updatedAt->format( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Create from array.
	 */
	public static function fromArray( array $data ): self {
		return new self(
			$data['id'] ?? 0,
			$data['delivery_uuid'] ?? '',
			$data['request_id'] ?? 0,
			$data['event'] ?? '',
			$data['payload'] ?? array(),
			$data['attempt_count'] ?? 0,
			$data['state'] ?? self::STATE_PENDING,
			isset( $data['next_attempt_at'] ) ? new \DateTime( $data['next_attempt_at'] ) : null,
			isset( $data['lease_expires_at'] ) ? new \DateTime( $data['lease_expires_at'] ) : null,
			$data['http_status'] ?? null,
			$data['error_code'] ?? null,
			isset( $data['created_at'] ) ? new \DateTime( $data['created_at'] ) : null,
			isset( $data['updated_at'] ) ? new \DateTime( $data['updated_at'] ) : null
		);
	}
}
