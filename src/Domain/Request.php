<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Domain;

class Request {

	private int $id;
	private string $reference;
	private string $name;
	private string $email;
	private string $company;
	private string $serviceType;
	private string $budgetRange;
	private string $desiredStartDate;
	private string $message;
	private string $status;
	private string $submissionToken;
	private string $webhookState;
	private \DateTime $createdAt;
	private \DateTime $updatedAt;

	/**
	 * Allowed status transitions.
	 */
	private const ALLOWED_TRANSITIONS = array(
		'new'       => array( 'contacted', 'closed' ),
		'contacted' => array( 'qualified', 'closed' ),
		'qualified' => array( 'closed' ),
		'closed'    => array(), // Terminal state
	);

	public function __construct(
		int $id,
		string $reference,
		string $name,
		string $email,
		string $company,
		string $serviceType,
		string $budgetRange,
		string $desiredStartDate,
		string $message,
		string $status = 'new',
		string $submissionToken = '',
		string $webhookState = 'disabled',
		?\DateTime $createdAt = null,
		?\DateTime $updatedAt = null
	) {
		$this->id               = $id;
		$this->reference        = $reference;
		$this->name             = $name;
		$this->email            = $email;
		$this->company          = $company;
		$this->serviceType      = $serviceType;
		$this->budgetRange      = $budgetRange;
		$this->desiredStartDate = $desiredStartDate;
		$this->message          = $message;
		$this->status           = $status;
		$this->submissionToken  = $submissionToken;
		$this->webhookState     = $webhookState;
		$this->createdAt        = $createdAt ?: new \DateTime();
		$this->updatedAt        = $updatedAt ?: new \DateTime();
	}

	/**
	 * Get request ID.
	 */
	public function getId(): int {
		return $this->id;
	}

	/**
	 * Get public reference.
	 */
	public function getReference(): string {
		return $this->reference;
	}

	/**
	 * Get name.
	 */
	public function getName(): string {
		return $this->name;
	}

	/**
	 * Get email.
	 */
	public function getEmail(): string {
		return $this->email;
	}

	/**
	 * Get company.
	 */
	public function getCompany(): string {
		return $this->company;
	}

	/**
	 * Get service type.
	 */
	public function getServiceType(): string {
		return $this->serviceType;
	}

	/**
	 * Get budget range.
	 */
	public function getBudgetRange(): string {
		return $this->budgetRange;
	}

	/**
	 * Get desired start date.
	 */
	public function getDesiredStartDate(): string {
		return $this->desiredStartDate;
	}

	/**
	 * Get message.
	 */
	public function getMessage(): string {
		return $this->message;
	}

	/**
	 * Get current status.
	 */
	public function getStatus(): string {
		return $this->status;
	}

	/**
	 * Get submission token.
	 */
	public function getSubmissionToken(): string {
		return $this->submissionToken;
	}

	/**
	 * Get webhook state.
	 */
	public function getWebhookState(): string {
		return $this->webhookState;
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
	 * Check if status transition is allowed.
	 */
	public function canTransitionTo( string $newStatus ): bool {
		return isset( self::ALLOWED_TRANSITIONS[ $this->status ] ) &&
				in_array( $newStatus, self::ALLOWED_TRANSITIONS[ $this->status ] );
	}

	/**
	 * Transition to new status.
	 *
	 * @throws \InvalidArgumentException if transition is not allowed
	 */
	public function transitionTo( string $newStatus, string $reason = '' ): void {
		if ( ! $this->canTransitionTo( $newStatus ) ) {
			throw new \InvalidArgumentException(
				sprintf( 'Transition from "%s" to "%s" is not allowed', $this->status, $newStatus )
			);
		}

		$this->status    = $newStatus;
		$this->updatedAt = new \DateTime();
	}

	/**
	 * Set webhook state.
	 */
	public function setWebhookState( string $webhookState ): void {
		$allowedStates = array( 'disabled', 'pending', 'queued', 'delivered', 'failed' );

		if ( ! in_array( $webhookState, $allowedStates ) ) {
			throw new \InvalidArgumentException(
				sprintf( 'Invalid webhook state: "%s"', $webhookState )
			);
		}

		$this->webhookState = $webhookState;
		$this->updatedAt    = new \DateTime();
	}

	/**
	 * Get allowed transitions from current status.
	 */
	public function getAllowedTransitions(): array {
		return self::ALLOWED_TRANSITIONS[ $this->status ] ?? array();
	}

	/**
	 * Check if request is in terminal state.
	 */
	public function isTerminal(): bool {
		return empty( $this->getAllowedTransitions() );
	}

	/**
	 * Convert to array for storage.
	 */
	public function toArray(): array {
		return array(
			'id'                 => $this->id,
			'reference'          => $this->reference,
			'name'               => $this->name,
			'email'              => $this->email,
			'company'            => $this->company,
			'service_type'       => $this->serviceType,
			'budget_range'       => $this->budgetRange,
			'desired_start_date' => $this->desiredStartDate,
			'message'            => $this->message,
			'status'             => $this->status,
			'submission_token'   => $this->submissionToken,
			'webhook_state'      => $this->webhookState,
			'created_at'         => $this->createdAt->format( 'Y-m-d H:i:s' ),
			'updated_at'         => $this->updatedAt->format( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Create from array.
	 */
	public static function fromArray( array $data ): self {
		return new self(
			$data['id'] ?? 0,
			$data['reference'] ?? '',
			$data['name'] ?? '',
			$data['email'] ?? '',
			$data['company'] ?? '',
			$data['service_type'] ?? '',
			$data['budget_range'] ?? '',
			$data['desired_start_date'] ?? '',
			$data['message'] ?? '',
			$data['status'] ?? 'new',
			$data['submission_token'] ?? '',
			$data['webhook_state'] ?? 'disabled',
			isset( $data['created_at'] ) ? new \DateTime( $data['created_at'] ) : null,
			isset( $data['updated_at'] ) ? new \DateTime( $data['updated_at'] ) : null
		);
	}
}
