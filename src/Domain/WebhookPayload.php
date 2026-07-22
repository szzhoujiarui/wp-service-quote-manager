<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Domain;

class WebhookPayload {

	private string $schemaVersion;
	private string $event;
	private string $deliveryId;
	private \DateTime $occurredAt;
	private array $requestData;
	private string $rawJson;
	private string $signature;

	public function __construct(
		string $event,
		string $deliveryId,
		array $requestData,
		string $schemaVersion = '1.0'
	) {
		$this->schemaVersion = $schemaVersion;
		$this->event         = $event;
		$this->deliveryId    = $deliveryId;
		$this->occurredAt    = new \DateTime();
		$this->requestData   = $requestData;
		$this->rawJson       = $this->generateRawJson();
		$this->signature     = ''; // Will be set when signing
	}

	/**
	 * Generate raw JSON payload.
	 */
	private function generateRawJson(): string {
		$payload = array(
			'schema_version' => $this->schemaVersion,
			'event'          => $this->event,
			'delivery_id'    => $this->deliveryId,
			'occurred_at'    => $this->occurredAt->format( 'c' ),
			'request'        => $this->requestData,
		);

		return json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}

	/**
	 * Get schema version.
	 */
	public function getSchemaVersion(): string {
		return $this->schemaVersion;
	}

	/**
	 * Get event name.
	 */
	public function getEvent(): string {
		return $this->event;
	}

	/**
	 * Get delivery ID.
	 */
	public function getDeliveryId(): string {
		return $this->deliveryId;
	}

	/**
	 * Get occurrence time.
	 */
	public function getOccurredAt(): \DateTime {
		return $this->occurredAt;
	}

	/**
	 * Get request data.
	 */
	public function getRequestData(): array {
		return $this->requestData;
	}

	/**
	 * Get raw JSON payload.
	 */
	public function getRawJson(): string {
		return $this->rawJson;
	}

	/**
	 * Get signature.
	 */
	public function getSignature(): string {
		return $this->signature;
	}

	/**
	 * Sign the payload.
	 */
	public function sign( string $secret ): void {
		$timestamp   = $this->occurredAt->getTimestamp();
		$signedInput = $timestamp . '.' . $this->rawJson;

		$this->signature = 'sha256=' . hash_hmac( 'sha256', $signedInput, $secret );
	}

	/**
	 * Get headers for HTTP request.
	 */
	public function getHeaders(): array {
		$timestamp = $this->occurredAt->getTimestamp();

		return array(
			'Content-Type'    => 'application/json',
			'X-SQM-Event'     => $this->event,
			'X-SQM-Delivery'  => $this->deliveryId,
			'X-SQM-Timestamp' => (string) $timestamp,
			'X-SQM-Signature' => $this->signature,
		);
	}

	/**
	 * Verify signature.
	 */
	public function verifySignature( string $secret, string $signature, int $timestamp ): bool {
		$signedInput       = $timestamp . '.' . $this->rawJson;
		$expectedSignature = 'sha256=' . hash_hmac( 'sha256', $signedInput, $secret );

		return hash_equals( $expectedSignature, $signature );
	}

	/**
	 * Create from request data.
	 */
	public static function fromRequest( string $event, string $deliveryId, array $requestData ): self {
		// Filter sensitive data
		$filteredData = self::filterSensitiveData( $requestData );

		return new self( $event, $deliveryId, $filteredData );
	}

	/**
	 * Filter sensitive data from request.
	 */
	private static function filterSensitiveData( array $data ): array {
		$sensitiveFields = array( 'submission_token', 'webhook_state', 'ip_address', 'user_agent' );

		foreach ( $sensitiveFields as $field ) {
			unset( $data[ $field ] );
		}

		return $data;
	}

	/**
	 * Convert to array for storage.
	 */
	public function toArray(): array {
		return array(
			'schema_version' => $this->schemaVersion,
			'event'          => $this->event,
			'delivery_id'    => $this->deliveryId,
			'occurred_at'    => $this->occurredAt->format( 'c' ),
			'request_data'   => $this->requestData,
			'raw_json'       => $this->rawJson,
			'signature'      => $this->signature,
		);
	}

	/**
	 * Create from array.
	 */
	public static function fromArray( array $data ): self {
		$payload = new self(
			$data['event'] ?? '',
			$data['delivery_id'] ?? '',
			$data['request_data'] ?? array(),
			$data['schema_version'] ?? '1.0'
		);

		if ( isset( $data['occurred_at'] ) ) {
			$payload->occurredAt = new \DateTime( $data['occurred_at'] );
		}

		$payload->rawJson   = $data['raw_json'] ?? $payload->rawJson;
		$payload->signature = $data['signature'] ?? '';

		return $payload;
	}
}
