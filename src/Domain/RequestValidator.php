<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Domain;

class RequestValidator {

	/**
	 * Validate request data.
	 */
	public function validate( array $data ): array {
		$errors = array();

		// Validate name (2-100 trimmed characters)
		$name = trim( $data['name'] ?? '' );
		if ( empty( $name ) ) {
			$errors['name'] = 'Name is required';
		} elseif ( strlen( $name ) < 2 ) {
			$errors['name'] = 'Name must be at least 2 characters';
		} elseif ( strlen( $name ) > 100 ) {
			$errors['name'] = 'Name must be 100 characters or less';
		}

		// Validate email (valid email, maximum 254 characters)
		$email = filter_var( $data['email'] ?? '', FILTER_VALIDATE_EMAIL );
		if ( empty( $email ) ) {
			$errors['email'] = 'Email is required';
		} elseif ( $email === false ) {
			$errors['email'] = 'Please enter a valid email address';
		} elseif ( strlen( $email ) > 254 ) {
			$errors['email'] = 'Email must be 254 characters or less';
		}

		// Validate company (optional, maximum 120 trimmed characters)
		$company = trim( $data['company'] ?? '' );
		if ( ! empty( $company ) && strlen( $company ) > 120 ) {
			$errors['company'] = 'Company must be 120 characters or less';
		}

		// Validate service type (must be configured service identifier)
		$serviceType = $this->sanitizeTextInput( $data['service_type'] ?? '' );
		if ( empty( $serviceType ) ) {
			$errors['service_type'] = 'Service type is required';
		} elseif ( ! in_array( $serviceType, $this->getAllowedServiceTypes() ) ) {
			$errors['service_type'] = 'Please select a valid service type';
		}

		// Validate budget range
		$budgetRange = $this->sanitizeTextInput( $data['budget_range'] ?? '' );
		if ( ! empty( $budgetRange ) && ! in_array( $budgetRange, $this->getAllowedBudgetRanges() ) ) {
			$errors['budget_range'] = 'Please select a valid budget range';
		}

		// Validate desired start date (ISO date, today or later)
		$desiredStartDate = $this->sanitizeTextInput( $data['desired_start_date'] ?? '' );
		if ( ! empty( $desiredStartDate ) ) {
			$date = \DateTime::createFromFormat( 'Y-m-d', $desiredStartDate );
			if ( ! $date || $date->format( 'Y-m-d' ) !== $desiredStartDate ) {
				$errors['desired_start_date'] = 'Please enter a valid date in YYYY-MM-DD format';
			} elseif ( $date < new \DateTime( 'today' ) ) {
				$errors['desired_start_date'] = 'Start date must be today or later';
			}
		}

		// Validate message (20-2000 trimmed characters)
		$message = trim( $data['message'] ?? '' );
		if ( empty( $message ) ) {
			$errors['message'] = 'Message is required';
		} elseif ( strlen( $message ) < 20 ) {
			$errors['message'] = 'Message must be at least 20 characters';
		} elseif ( strlen( $message ) > 2000 ) {
			$errors['message'] = 'Message must be 2000 characters or less';
		}

		// Validate consent (must be true)
		if ( empty( $data['consent'] ) ) {
			$errors['consent'] = 'You must agree to the terms';
		}

		return $errors;
	}

	/**
	 * Get allowed service types.
	 */
	private function getAllowedServiceTypes(): array {
		return array(
			'consultation',
			'web_development',
			'automation_integration',
		);
	}

	/**
	 * Get allowed budget ranges.
	 */
	private function getAllowedBudgetRanges(): array {
		return array(
			'under-1000',
			'1000-4999',
			'5000-plus',
			'unsure',
		);
	}

	/**
	 * Sanitize text input.
	 */
	private function sanitizeTextInput( string $input ): string {
		// Remove tags
		$input = strip_tags( $input );

		// Trim whitespace
		$input = trim( $input );

		// Remove extra whitespace
		$input = preg_replace( '/\s+/', ' ', $input );

		return $input;
	}
}
