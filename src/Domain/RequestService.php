<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Domain;

use SZZhouJiarui\ServiceQuoteManager\Persistence\RequestRepository;
use SZZhouJiarui\ServiceQuoteManager\Persistence\SubmissionTokenRepository;
use SZZhouJiarui\ServiceQuoteManager\Persistence\DeliveryRepository;

class RequestService {

	public function __construct(
		private RequestRepository $requestRepository,
		private SubmissionTokenRepository $tokenRepository,
		private DeliveryRepository $deliveryRepository
	) {}

	/**
	 * Create a new quote request.
	 */
	public function createRequest( array $data ): int {
		// Validate token
		$this->validateToken( $data['token'] ?? '' );

		// Create request
		$requestId = $this->requestRepository->create( $data );

		// Consume token
		$this->tokenRepository->consume( $data['token'] ?? '' );

		// Trigger webhook if enabled
		$this->triggerWebhook( $requestId );

		return $requestId;
	}

	/**
	 * Update request status.
	 */
	public function updateStatus( int $requestId, string $status, string $reason = '' ): bool {
		// Get request
		$request = $this->getRequest( $requestId );

		// Validate transition
		if ( ! $request->canTransitionTo( $status ) ) {
			throw new \InvalidArgumentException(
				sprintf( 'Cannot transition from "%s" to "%s"', $request->getStatus(), $status )
			);
		}

		// Update status
		return $this->requestRepository->updateStatus( $requestId, $status, $reason );
	}

	/**
	 * Get request entity.
	 */
	public function getRequest( int $requestId ): Request {
		$data = $this->requestRepository->getById( $requestId );

		if ( ! $data ) {
			throw new \InvalidArgumentException( "Request not found: {$requestId}" );
		}

		return Request::fromArray( $data );
	}

	/**
	 * Add internal note.
	 */
	public function addNote( int $requestId, string $note ): bool {
		return $this->requestRepository->addNote( $requestId, $note );
	}

	/**
	 * Trigger webhook for request.
	 */
	private function triggerWebhook( int $requestId ): void {
		$settings = get_option( 'sqm_settings', array() );

		// Check if webhooks are enabled
		if ( empty( $settings['webhook_enabled'] ) || empty( $settings['webhook_url'] ) ) {
			$this->requestRepository->updateWebhookState( $requestId, 'disabled' );
			return;
		}

		// Get request data
		$request = $this->requestRepository->getById( $requestId );

		if ( ! $request ) {
			return;
		}

		// Create delivery job
		$this->deliveryRepository->create(
			$requestId,
			'quote_request.created',
			$request
		);

		// Update webhook state
		$this->requestRepository->updateWebhookState( $requestId, 'queued' );
	}

	/**
	 * Validate submission token.
	 */
	private function validateToken( string $token ): void {
		if ( empty( $token ) ) {
			throw new \InvalidArgumentException( 'Submission token is required' );
		}

		if ( ! $this->tokenRepository->isValid( $token ) ) {
			throw new \InvalidArgumentException( 'Invalid or expired submission token' );
		}
	}
}
