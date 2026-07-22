<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Persistence;

use SZZhouJiarui\ServiceQuoteManager\Domain\SubmissionToken;

class SubmissionTokenRepository {

	/**
	 * Generate a new submission token.
	 */
	public function generate(): SubmissionToken {
		$token = SubmissionToken::generate( $this->getClientIp() );

		$this->store( $token );

		return $token;
	}

	/**
	 * Store a submission token.
	 */
	private function store( SubmissionToken $token ): void {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_submission_tokens';

		$wpdb->insert(
			$table,
			array(
				'token_hash' => $token->getHash(),
				'ip_address' => $token->getIpAddress(),
				'expires_at' => $token->getExpiresAt()->format( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s', '%s' )
		);
	}

	/**
	 * Validate a submission token.
	 */
	public function isValid( string $token ): bool {
		global $wpdb;

		$tokenHash = SubmissionToken::hash( $token );
		$table     = $wpdb->prefix . 'sqm_submission_tokens';

		$result = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE token_hash = %s AND expires_at > NOW()",
				$tokenHash
			)
		);

		if ( ! $result ) {
			return false;
		}

		return true;
	}

	/**
	 * Get token by hash.
	 */
	public function getByHash( string $tokenHash ): ?SubmissionToken {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_submission_tokens';

		$result = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE token_hash = %s",
				$tokenHash
			)
		);

		if ( ! $result ) {
			return null;
		}

		return SubmissionToken::fromArray(
			array(
				'token'       => '', // We don't store the raw token
				'hash'        => $result->token_hash,
				'ip_address'  => $result->ip_address,
				'expires_at'  => $result->expires_at,
				'request_id'  => null,
				'consumed_at' => null,
			)
		);
	}

	/**
	 * Consume a submission token.
	 */
	public function consume( string $token ): bool {
		global $wpdb;

		$tokenHash = SubmissionToken::hash( $token );
		$table     = $wpdb->prefix . 'sqm_submission_tokens';

		$deleted = $wpdb->delete( $table, array( 'token_hash' => $tokenHash ), array( '%s' ) );

		return $deleted !== false;
	}

	/**
	 * Check rate limit by IP address.
	 */
	public function isRateLimited(): bool {
		global $wpdb;

		$ipAddress = $this->getClientIp();
		$table     = $wpdb->prefix . 'sqm_submission_tokens';

		$result = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE ip_address = %s AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)",
				$ipAddress
			)
		);

		return (int) $result >= 5;
	}

	/**
	 * Clean up expired tokens.
	 */
	public function cleanup(): int {
		global $wpdb;

		$table = $wpdb->prefix . 'sqm_submission_tokens';

		$deleted = $wpdb->query( "DELETE FROM {$table} WHERE expires_at < NOW()" );

		return (int) $deleted;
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
