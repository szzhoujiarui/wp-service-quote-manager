<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Domain;

class SubmissionToken {

	private string $token;
	private string $hash;
	private string $ipAddress;
	private \DateTime $expiresAt;
	private ?int $requestId;
	private ?\DateTime $consumedAt;

	public function __construct(
		string $token,
		string $ipAddress,
		int $ttlMinutes = 30,
		?int $requestId = null,
		?\DateTime $consumedAt = null
	) {
		$this->token      = $token;
		$this->hash       = self::hash( $token );
		$this->ipAddress  = $ipAddress;
		$this->expiresAt  = new \DateTime( "+{$ttlMinutes} minutes" );
		$this->requestId  = $requestId;
		$this->consumedAt = $consumedAt;
	}

	/**
	 * Generate a new token.
	 */
	public static function generate( string $ipAddress, int $ttlMinutes = 30 ): self {
		$token = bin2hex( random_bytes( 32 ) );
		return new self( $token, $ipAddress, $ttlMinutes );
	}

	/**
	 * Hash a token.
	 */
	public static function hash( string $token ): string {
		return hash( 'sha256', $token );
	}

	/**
	 * Get the raw token.
	 */
	public function getToken(): string {
		return $this->token;
	}

	/**
	 * Get the token hash.
	 */
	public function getHash(): string {
		return $this->hash;
	}

	/**
	 * Get the IP address.
	 */
	public function getIpAddress(): string {
		return $this->ipAddress;
	}

	/**
	 * Get expiration date.
	 */
	public function getExpiresAt(): \DateTime {
		return $this->expiresAt;
	}

	/**
	 * Get request ID.
	 */
	public function getRequestId(): ?int {
		return $this->requestId;
	}

	/**
	 * Get consumption date.
	 */
	public function getConsumedAt(): ?\DateTime {
		return $this->consumedAt;
	}

	/**
	 * Check if token is expired.
	 */
	public function isExpired(): bool {
		return new \DateTime() > $this->expiresAt;
	}

	/**
	 * Check if token is consumed.
	 */
	public function isConsumed(): bool {
		return $this->consumedAt !== null;
	}

	/**
	 * Check if token is valid (not expired and not consumed).
	 */
	public function isValid(): bool {
		return ! $this->isExpired() && ! $this->isConsumed();
	}

	/**
	 * Consume the token.
	 *
	 * @throws \RuntimeException if token is already consumed or expired
	 */
	public function consume( int $requestId ): void {
		if ( $this->isConsumed() ) {
			throw new \RuntimeException( 'Token is already consumed' );
		}

		if ( $this->isExpired() ) {
			throw new \RuntimeException( 'Token is expired' );
		}

		$this->requestId  = $requestId;
		$this->consumedAt = new \DateTime();
	}

	/**
	 * Release the token (undo consumption).
	 */
	public function release(): void {
		$this->requestId  = null;
		$this->consumedAt = null;
	}

	/**
	 * Convert to array for storage.
	 */
	public function toArray(): array {
		return array(
			'token'       => $this->token,
			'hash'        => $this->hash,
			'ip_address'  => $this->ipAddress,
			'expires_at'  => $this->expiresAt->format( 'Y-m-d H:i:s' ),
			'request_id'  => $this->requestId,
			'consumed_at' => $this->consumedAt?->format( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Create from array.
	 */
	public static function fromArray( array $data ): self {
		$token = new self(
			$data['token'] ?? '',
			$data['ip_address'] ?? '',
			30,
			$data['request_id'] ?? null,
			isset( $data['consumed_at'] ) ? new \DateTime( $data['consumed_at'] ) : null
		);

		// Override expiration if provided
		if ( isset( $data['expires_at'] ) ) {
			$token->expiresAt = new \DateTime( $data['expires_at'] );
		}

		return $token;
	}

	/**
	 * Create from hash (for validation).
	 */
	public static function fromHash( string $hash, string $ipAddress, \DateTime $expiresAt ): self {
		$token            = new self( '', $ipAddress, 30 );
		$token->hash      = $hash;
		$token->expiresAt = $expiresAt;
		return $token;
	}
}
