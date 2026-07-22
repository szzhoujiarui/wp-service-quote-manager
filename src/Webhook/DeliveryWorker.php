<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Webhook;

use SZZhouJiarui\ServiceQuoteManager\Domain\DeliveryJob;
use SZZhouJiarui\ServiceQuoteManager\Domain\WebhookPayload;
use SZZhouJiarui\ServiceQuoteManager\Persistence\DeliveryRepository;
use SZZhouJiarui\ServiceQuoteManager\Persistence\RequestRepository;

class DeliveryWorker {

	public function __construct(
		private DeliveryRepository $deliveryRepository,
		private RequestRepository $requestRepository,
		private WebhookSigner $webhookSigner
	) {}

	/**
	 * Register cron hook.
	 */
	public function register(): void {
		add_action( 'sqm_delivery_worker', array( $this, 'processJobs' ) );
	}

	/**
	 * Process due delivery jobs.
	 */
	public function processJobs(): void {
		$processed = 0;
		$maxJobs   = 10; // Limit per run

		while ( $processed < $maxJobs ) {
			$job = $this->deliveryRepository->claimDueJob();

			if ( ! $job ) {
				break;
			}

			$this->processJob( $job );
			++$processed;
		}
	}

	/**
	 * Process a single delivery job.
	 */
	private function processJob( DeliveryJob $job ): void {
		// Get request data
		$request = $this->requestRepository->getById( $job->getRequestId() );

		if ( ! $request ) {
			$this->deliveryRepository->markFailed( $job->getId(), 0, 'request_not_found' );
			return;
		}

		// Get webhook settings
		$settings = get_option( 'sqm_settings', array() );

		if ( empty( $settings['webhook_enabled'] ) || empty( $settings['webhook_url'] ) ) {
			$this->deliveryRepository->markFailed( $job->getId(), 0, 'webhook_disabled' );
			return;
		}

		// Create payload
		$payload = WebhookPayload::fromRequest(
			$job->getEvent(),
			$job->getDeliveryUuid(),
			$request
		);

		// Sign payload
		$payload->sign( $settings['webhook_secret'] );

		// Send request
		$response = $this->sendWebhook( $settings['webhook_url'], $payload );

		if ( is_wp_error( $response ) ) {
			$this->handleError( $job, $response );
			return;
		}

		$httpStatus = wp_remote_retrieve_response_code( $response );

		if ( $httpStatus >= 200 && $httpStatus < 300 ) {
			// Success
			$this->deliveryRepository->markDelivered( $job->getId(), $httpStatus );
			$this->requestRepository->updateWebhookState( $job->getRequestId(), 'delivered' );
		} elseif ( $this->isRetryable( $httpStatus ) ) {
			// Retryable error
			if ( $job->canRetry() ) {
				$this->deliveryRepository->scheduleRetry( $job->getId() );
			} else {
				$this->deliveryRepository->markFailed( $job->getId(), $httpStatus, 'max_attempts' );
				$this->requestRepository->updateWebhookState( $job->getRequestId(), 'failed' );
			}
		} else {
			// Non-retryable error
			$this->deliveryRepository->markFailed( $job->getId(), $httpStatus, 'terminal_error' );
			$this->requestRepository->updateWebhookState( $job->getRequestId(), 'failed' );
		}
	}

	/**
	 * Send webhook request.
	 */
	private function sendWebhook( string $url, WebhookPayload $payload ) {
		$args = array(
			'method'      => 'POST',
			'timeout'     => 10,
			'redirection' => 0,
			'headers'     => $payload->getHeaders(),
			'body'        => $payload->getRawJson(),
			'sslverify'   => true,
		);

		return wp_safe_remote_post( $url, $args );
	}

	/**
	 * Handle error response.
	 */
	private function handleError( DeliveryJob $job, \WP_Error $error ): void {
		$errorCode = $error->get_error_code();

		if ( $job->canRetry() ) {
			$this->deliveryRepository->scheduleRetry( $job->getId() );
		} else {
			$this->deliveryRepository->markFailed( $job->getId(), 0, $errorCode );
			$this->requestRepository->updateWebhookState( $job->getRequestId(), 'failed' );
		}
	}

	/**
	 * Check if HTTP status is retryable.
	 */
	private function isRetryable( int $httpStatus ): bool {
		$retryableStatuses = array( 408, 429, 500, 502, 503, 504 );
		return in_array( $httpStatus, $retryableStatuses );
	}
}
