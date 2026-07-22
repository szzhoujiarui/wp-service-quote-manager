<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Form;

use SZZhouJiarui\ServiceQuoteManager\Domain\RequestService;
use SZZhouJiarui\ServiceQuoteManager\Domain\RequestValidator;
use SZZhouJiarui\ServiceQuoteManager\Persistence\SubmissionTokenRepository;

class QuoteFormController {

	public function __construct(
		private RequestService $requestService,
		private RequestValidator $requestValidator,
		private SubmissionTokenRepository $tokenRepository
	) {}

	/**
	 * Render the quote form shortcode.
	 */
	public function render(): string {
		// Start output buffering
		ob_start();

		// Check for confirmation
		if ( isset( $_GET['sqm_confirmation'] ) ) {
			$this->renderConfirmation( (int) $_GET['sqm_confirmation'] );
			return ob_get_clean();
		}

		// Check for form submission
		if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['sqm_submit'] ) ) {
			$this->handleSubmission();
		}

		// Generate token
		$token = $this->generateToken();

		// Render form
		$this->renderForm( $token );

		return ob_get_clean();
	}

	/**
	 * Handle form submission.
	 */
	private function handleSubmission(): void {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['sqm_nonce'] ?? '', 'sqm_form_submission' ) ) {
			wp_die( 'Security check failed' );
		}

		// Check rate limit
		if ( $this->isRateLimited() ) {
			$this->addError( 'You have submitted too many requests. Please try again later.' );
			return;
		}

		// Get form data
		$data = array(
			'name'               => sanitize_text_field( $_POST['sqm_name'] ?? '' ),
			'email'              => sanitize_email( $_POST['sqm_email'] ?? '' ),
			'company'            => sanitize_text_field( $_POST['sqm_company'] ?? '' ),
			'service_type'       => sanitize_text_field( $_POST['sqm_service_type'] ?? '' ),
			'budget_range'       => sanitize_text_field( $_POST['sqm_budget_range'] ?? '' ),
			'desired_start_date' => sanitize_text_field( $_POST['sqm_desired_start_date'] ?? '' ),
			'message'            => sanitize_textarea_field( $_POST['sqm_message'] ?? '' ),
			'consent'            => ! empty( $_POST['sqm_consent'] ),
			'token'              => sanitize_text_field( $_POST['sqm_token'] ?? '' ),
		);

		// Validate data
		$errors = $this->requestValidator->validate( $data );

		if ( ! empty( $errors ) ) {
			$this->setErrors( $errors );
			$this->setFormData( $data );
			return;
		}

		try {
			// Create request
			$requestId = $this->requestService->createRequest( $data );

			// Redirect to confirmation
			$confirmationUrl = add_query_arg( 'sqm_confirmation', $requestId, get_permalink() );
			wp_safe_redirect( $confirmationUrl );
			exit;

		} catch ( \Exception $e ) {
			$this->addError( 'An error occurred while submitting your request. Please try again.' );
			$this->setFormData( $data );
		}
	}

	/**
	 * Render confirmation page.
	 */
	private function renderConfirmation( int $requestId ): void {
		try {
			$request = $this->requestService->getRequest( $requestId );
			?>
			<div class="sqm-confirmation">
				<h2>Thank You!</h2>
				<p>Your quote request has been submitted successfully.</p>
				<p><strong>Reference:</strong> <?php echo esc_html( $request->getReference() ); ?></p>
				<p>We will review your request and get back to you soon.</p>
			</div>
			<?php
		} catch ( \Exception $e ) {
			?>
			<div class="sqm-error">
				<p>Unable to retrieve request details.</p>
			</div>
			<?php
		}
	}

	/**
	 * Render the form HTML.
	 */
	private function renderForm( string $token ): void {
		$formData = $this->getFormData();
		$errors   = $this->getErrors();
		?>
		<div class="sqm-form-container">
			<?php if ( ! empty( $errors ) ) : ?>
				<div class="sqm-errors">
					<ul>
						<?php foreach ( $errors as $field => $message ) : ?>
							<li><?php echo esc_html( $message ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			
			<form method="post" class="sqm-form">
				<?php wp_nonce_field( 'sqm_form_submission', 'sqm_nonce' ); ?>
				<input type="hidden" name="sqm_token" value="<?php echo esc_attr( $token ); ?>">
				
				<div class="sqm-field">
					<label for="sqm_name">Name *</label>
					<input type="text" id="sqm_name" name="sqm_name" 
							value="<?php echo esc_attr( $formData['name'] ?? '' ); ?>" required>
				</div>
				
				<div class="sqm-field">
					<label for="sqm_email">Email *</label>
					<input type="email" id="sqm_email" name="sqm_email" 
							value="<?php echo esc_attr( $formData['email'] ?? '' ); ?>" required>
				</div>
				
				<div class="sqm-field">
					<label for="sqm_company">Company</label>
					<input type="text" id="sqm_company" name="sqm_company" 
							value="<?php echo esc_attr( $formData['company'] ?? '' ); ?>">
				</div>
				
				<div class="sqm-field">
					<label for="sqm_service_type">Service Type *</label>
					<select id="sqm_service_type" name="sqm_service_type" required>
						<option value="">Select a service</option>
						<option value="consultation" <?php selected( $formData['service_type'] ?? '', 'consultation' ); ?>>Consultation</option>
						<option value="web_development" <?php selected( $formData['service_type'] ?? '', 'web_development' ); ?>>Web Development</option>
						<option value="automation_integration" <?php selected( $formData['service_type'] ?? '', 'automation_integration' ); ?>>Automation Integration</option>
					</select>
				</div>
				
				<div class="sqm-field">
					<label for="sqm_budget_range">Budget Range</label>
					<select id="sqm_budget_range" name="sqm_budget_range">
						<option value="">Select budget range</option>
						<option value="under-1000" <?php selected( $formData['budget_range'] ?? '', 'under-1000' ); ?>>Under $1,000</option>
						<option value="1000-4999" <?php selected( $formData['budget_range'] ?? '', '1000-4999' ); ?>>$1,000 - $4,999</option>
						<option value="5000-plus" <?php selected( $formData['budget_range'] ?? '', '5000-plus' ); ?>>$5,000+</option>
						<option value="unsure" <?php selected( $formData['budget_range'] ?? '', 'unsure' ); ?>>Unsure</option>
					</select>
				</div>
				
				<div class="sqm-field">
					<label for="sqm_desired_start_date">Desired Start Date</label>
					<input type="date" id="sqm_desired_start_date" name="sqm_desired_start_date" 
							value="<?php echo esc_attr( $formData['desired_start_date'] ?? '' ); ?>">
				</div>
				
				<div class="sqm-field">
					<label for="sqm_message">Message *</label>
					<textarea id="sqm_message" name="sqm_message" rows="5" required><?php echo esc_textarea( $formData['message'] ?? '' ); ?></textarea>
				</div>
				
				<div class="sqm-field">
					<input type="checkbox" id="sqm_consent" name="sqm_consent" value="1" <?php checked( $formData['consent'] ?? '', '1' ); ?> required>
					<label for="sqm_consent">I agree to the terms and conditions *</label>
				</div>
				
				<div class="sqm-field">
					<button type="submit" name="sqm_submit" class="sqm-submit">Submit Request</button>
				</div>
			</form>
		</div>
		<?php
	}

	/**
	 * Generate submission token.
	 */
	private function generateToken(): string {
		$token = $this->tokenRepository->generate();
		return $token->getToken();
	}

	/**
	 * Check rate limit.
	 */
	private function isRateLimited(): bool {
		return $this->tokenRepository->isRateLimited();
	}

	/**
	 * Get form data from session or request.
	 */
	private function getFormData(): array {
		return $_SESSION['sqm_form_data'] ?? array();
	}

	/**
	 * Set form data for repopulation.
	 */
	private function setFormData( array $data ): void {
		$_SESSION['sqm_form_data'] = $data;
	}

	/**
	 * Get validation errors.
	 */
	private function getErrors(): array {
		return $_SESSION['sqm_errors'] ?? array();
	}

	/**
	 * Set validation errors.
	 */
	private function setErrors( array $errors ): void {
		$_SESSION['sqm_errors'] = $errors;
	}

	/**
	 * Add a single error.
	 */
	private function addError( string $message ): void {
		$_SESSION['sqm_errors'][] = $message;
	}
}