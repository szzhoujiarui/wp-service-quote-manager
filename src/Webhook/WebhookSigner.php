<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Webhook;

class WebhookSigner {

	/**
	 * Generate HMAC-SHA256 signature.
	 */
	public function sign( string $payload, string $secret, int $timestamp ): string {
		$signedInput = $timestamp . '.' . $payload;
		return 'sha256=' . hash_hmac( 'sha256', $signedInput, $secret );
	}

	/**
	 * Verify HMAC-SHA256 signature.
	 */
	public function verify( string $payload, string $secret, int $timestamp, string $signature ): bool {
		$expectedSignature = $this->sign( $payload, $secret, $timestamp );
		return hash_equals( $expectedSignature, $signature );
	}

	/**
	 * Get signature headers.
	 */
	public function getHeaders( string $payload, string $secret, int $timestamp ): array {
		return array(
			'X-SQM-Timestamp' => (string) $timestamp,
			'X-SQM-Signature' => $this->sign( $payload, $secret, $timestamp ),
		);
	}

	/**
	 * Generate canonical JSON for signing.
	 */
	public function canonicalize( array $data ): string {
		return wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	}
}
