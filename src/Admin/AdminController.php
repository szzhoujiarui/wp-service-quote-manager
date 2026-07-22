<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager\Admin;

use SZZhouJiarui\ServiceQuoteManager\Domain\RequestService;
use SZZhouJiarui\ServiceQuoteManager\Persistence\RequestRepository;
use SZZhouJiarui\ServiceQuoteManager\CSV\CSVExportController;

class AdminController {

	public function __construct(
		private RequestService $requestService,
		private RequestRepository $requestRepository,
		private CSVExportController $csvExportController
	) {}

	/**
	 * Register admin menus.
	 */
	public function registerMenus(): void {
		add_menu_page(
			__( 'Quote Manager', 'wp-service-quote-manager' ),
			__( 'Quote Manager', 'wp-service-quote-manager' ),
			'manage_service_quotes',
			'sqm-requests',
			array( $this, 'renderRequestList' ),
			'dashicons-email-alt',
			25
		);

		add_submenu_page(
			'sqm-requests',
			__( 'All Requests', 'wp-service-quote-manager' ),
			__( 'All Requests', 'wp-service-quote-manager' ),
			'manage_service_quotes',
			'sqm-requests',
			array( $this, 'renderRequestList' )
		);

		add_submenu_page(
			'sqm-requests',
			__( 'Request Details', 'wp-service-quote-manager' ),
			__( 'Request Details', 'wp-service-quote-manager' ),
			'manage_service_quotes',
			'sqm-request',
			array( $this, 'renderRequestDetail' )
		);

		add_submenu_page(
			'sqm-requests',
			__( 'Settings', 'wp-service-quote-manager' ),
			__( 'Settings', 'wp-service-quote-manager' ),
			'manage_options',
			'sqm-settings',
			array( $this, 'renderSettings' )
		);
	}

	/**
	 * Render request list page.
	 */
	public function renderRequestList(): void {
		// Check user capability
		if ( ! current_user_can( 'manage_service_quotes' ) ) {
			wp_die( __( 'You do not have permission to access this page.', 'wp-service-quote-manager' ) );
		}

		// Handle bulk actions
		$this->handleBulkActions();

		// Get filters
		$filters = array(
			'status'       => sanitize_text_field( $_GET['status'] ?? '' ),
			'service_type' => sanitize_text_field( $_GET['service_type'] ?? '' ),
			'budget_range' => sanitize_text_field( $_GET['budget_range'] ?? '' ),
			'date_from'    => sanitize_text_field( $_GET['date_from'] ?? '' ),
			'date_to'      => sanitize_text_field( $_GET['date_to'] ?? '' ),
			'keyword'      => sanitize_text_field( $_GET['keyword'] ?? '' ),
		);

		// Get requests with pagination
		$currentPage = max( 1, intval( $_GET['paged'] ?? 1 ) );
		$perPage     = 20;
		$offset      = ( $currentPage - 1 ) * $perPage;

		$requests      = $this->requestRepository->getRequests( $offset, $perPage, $filters );
		$totalRequests = $this->requestRepository->getTotalRequests( $filters );
		$totalPages    = ceil( $totalRequests / $perPage );

		// Render admin page
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Quote Requests', 'wp-service-quote-manager' ); ?></h1>
			
			<ul class="subsubsub">
				<li class="all"><a href="<?php echo admin_url( 'admin.php?page=sqm-requests' ); ?>" class="current">All <span class="count">(<?php echo $totalRequests; ?>)</span></a></li>
			</ul>
			
			<div class="alignleft actions">
				<?php $this->csvExportController->renderExportButton( $filters ); ?>
			</div>
			
			<form method="get">
				<input type="hidden" name="page" value="sqm-requests">
				
				<div class="tablenav top">
					<div class="alignleft actions bulkactions">
						<select name="action">
							<option value="">Bulk Actions</option>
							<option value="delete">Delete</option>
						</select>
						<input type="submit" class="button action" value="Apply">
					</div>
					
					<div class="alignright">
						<select name="status">
							<option value="">All Statuses</option>
							<option value="new" <?php selected( $filters['status'], 'new' ); ?>>New</option>
							<option value="contacted" <?php selected( $filters['status'], 'contacted' ); ?>>Contacted</option>
							<option value="qualified" <?php selected( $filters['status'], 'qualified' ); ?>>Qualified</option>
							<option value="closed" <?php selected( $filters['status'], 'closed' ); ?>>Closed</option>
						</select>
						
						<select name="service_type">
							<option value="">All Services</option>
							<option value="consultation" <?php selected( $filters['service_type'], 'consultation' ); ?>>Consultation</option>
							<option value="web_development" <?php selected( $filters['service_type'], 'web_development' ); ?>>Web Development</option>
							<option value="automation_integration" <?php selected( $filters['service_type'], 'automation_integration' ); ?>>Automation Integration</option>
						</select>
						
						<select name="budget_range">
							<option value="">All Budgets</option>
							<option value="under-1000" <?php selected( $filters['budget_range'], 'under-1000' ); ?>>Under $1,000</option>
							<option value="1000-4999" <?php selected( $filters['budget_range'], '1000-4999' ); ?>>$1,000 - $4,999</option>
							<option value="5000-plus" <?php selected( $filters['budget_range'], '5000-plus' ); ?>>$5,000+</option>
							<option value="unsure" <?php selected( $filters['budget_range'], 'unsure' ); ?>>Unsure</option>
						</select>
						
						<input type="date" name="date_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>" placeholder="From">
						<input type="date" name="date_to" value="<?php echo esc_attr( $filters['date_to'] ); ?>" placeholder="To">
						
						<input type="text" name="keyword" value="<?php echo esc_attr( $filters['keyword'] ); ?>" placeholder="Search...">
						
						<input type="submit" class="button" value="Filter">
					</div>
				</div>
				
				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column">
								<input type="checkbox">
							</td>
							<th>Reference</th>
							<th>Name</th>
							<th>Email</th>
							<th>Service</th>
							<th>Budget</th>
							<th>Status</th>
							<th>Date</th>
							<th>Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $requests as $request ) : ?>
							<tr>
								<td class="check-column">
									<input type="checkbox" name="ids[]" value="<?php echo $request['id']; ?>">
								</td>
								<td>
									<a href="<?php echo admin_url( 'admin.php?page=sqm-request&id=' . $request['id'] ); ?>">
										<?php echo esc_html( $request['reference'] ); ?>
									</a>
								</td>
								<td><?php echo esc_html( $request['name'] ); ?></td>
								<td><?php echo esc_html( $request['email'] ); ?></td>
								<td><?php echo esc_html( $request['service_type'] ); ?></td>
								<td><?php echo esc_html( $request['budget_range'] ); ?></td>
								<td><?php echo esc_html( $request['status'] ); ?></td>
								<td><?php echo esc_html( $request['created_at'] ); ?></td>
								<td>
									<a href="<?php echo admin_url( 'admin.php?page=sqm-request&id=' . $request['id'] ); ?>">
										View
									</a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				
				<?php if ( $totalPages > 1 ) : ?>
					<div class="tablenav bottom">
						<div class="tablenav-pages">
							<span class="displaying-num"><?php echo $totalRequests; ?> items</span>
							<span class="pagination-links">
								<?php
								echo paginate_links(
									array(
										'base'      => add_query_arg( 'paged', '%#%' ),
										'format'    => '',
										'current'   => $currentPage,
										'total'     => $totalPages,
										'prev_text' => '&laquo;',
										'next_text' => '&raquo;',
									)
								);
								?>
							</span>
						</div>
					</div>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Render request detail page.
	 */
	public function renderRequestDetail(): void {
		// Check user capability
		if ( ! current_user_can( 'manage_service_quotes' ) ) {
			wp_die( __( 'You do not have permission to access this page.', 'wp-service-quote-manager' ) );
		}

		// Get request ID
		$requestId = intval( $_GET['id'] ?? 0 );

		if ( ! $requestId ) {
			wp_die( __( 'Invalid request ID.', 'wp-service-quote-manager' ) );
		}

		// Get request
		$request = $this->requestRepository->getById( $requestId );

		if ( ! $request ) {
			wp_die( __( 'Request not found.', 'wp-service-quote-manager' ) );
		}

		// Handle form submission
		if ( $_SERVER['REQUEST_METHOD'] === 'POST' ) {
			$this->handleRequestAction( $requestId, $request );
		}

		// Get request entity
		$requestEntity = $this->requestService->getRequest( $requestId );

		// Render detail page
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Request Details', 'wp-service-quote-manager' ); ?></h1>
			
			<div class="sqm-request-detail">
				<div class="sqm-request-header">
					<h2>Request #<?php echo esc_html( $request['reference'] ); ?></h2>
					<p><strong>Status:</strong> <?php echo esc_html( $request['status'] ); ?></p>
					<p><strong>Created:</strong> <?php echo esc_html( $request['created_at'] ); ?></p>
				</div>
				
				<div class="sqm-request-fields">
					<h3>Contact Information</h3>
					<table class="form-table">
						<tr>
							<th>Name</th>
							<td><?php echo esc_html( $request['name'] ); ?></td>
						</tr>
						<tr>
							<th>Email</th>
							<td><?php echo esc_html( $request['email'] ); ?></td>
						</tr>
						<tr>
							<th>Company</th>
							<td><?php echo esc_html( $request['company'] ); ?></td>
						</tr>
					</table>
					
					<h3>Service Details</h3>
					<table class="form-table">
						<tr>
							<th>Service Type</th>
							<td><?php echo esc_html( $request['service_type'] ); ?></td>
						</tr>
						<tr>
							<th>Budget Range</th>
							<td><?php echo esc_html( $request['budget_range'] ); ?></td>
						</tr>
						<tr>
							<th>Desired Start Date</th>
							<td><?php echo esc_html( $request['desired_start_date'] ); ?></td>
						</tr>
					</table>
					
					<h3>Message</h3>
					<div class="sqm-message">
						<?php echo nl2br( esc_html( $request['message'] ) ); ?>
					</div>
				</div>
				
				<div class="sqm-request-actions">
					<h3>Actions</h3>
					
					<form method="post">
						<?php wp_nonce_field( 'sqm_request_action', 'sqm_action_nonce' ); ?>
						
						<div class="sqm-action-group">
							<h4>Change Status</h4>
							<select name="new_status">
								<option value="">Select Status</option>
								<?php foreach ( $requestEntity->getAllowedTransitions() as $status ) : ?>
									<option value="<?php echo esc_attr( $status ); ?>">
										<?php echo esc_html( ucfirst( $status ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<input type="text" name="status_reason" placeholder="Reason (optional)">
							<button type="submit" name="sqm_change_status" class="button">Update Status</button>
						</div>
					</form>
					
					<form method="post">
						<?php wp_nonce_field( 'sqm_request_action', 'sqm_action_nonce' ); ?>
						
						<div class="sqm-action-group">
							<h4>Add Note</h4>
							<textarea name="note" rows="3" placeholder="Add internal note..."></textarea>
							<button type="submit" name="sqm_add_note" class="button">Add Note</button>
						</div>
					</form>
				</div>
				
				<div class="sqm-request-history">
					<h3>Status History</h3>
					<?php $this->renderStatusHistory( $requestId ); ?>
					
					<h3>Internal Notes</h3>
					<?php $this->renderInternalNotes( $requestId ); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Handle request action.
	 */
	private function handleRequestAction( int $requestId, array $request ): void {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['sqm_action_nonce'] ?? '', 'sqm_request_action' ) ) {
			wp_die( 'Security check failed' );
		}

		// Handle status change
		if ( isset( $_POST['sqm_change_status'] ) ) {
			$newStatus = sanitize_text_field( $_POST['new_status'] ?? '' );
			$reason    = sanitize_textarea_field( $_POST['status_reason'] ?? '' );

			if ( ! empty( $newStatus ) ) {
				try {
					$this->requestService->updateStatus( $requestId, $newStatus, $reason );

					// Redirect to refresh page
					wp_safe_redirect( admin_url( 'admin.php?page=sqm-request&id=' . $requestId ) );
					exit;
				} catch ( \Exception $e ) {
					add_settings_error(
						'sqm_request',
						'status_change_error',
						$e->getMessage(),
						'error'
					);
				}
			}
		}

		// Handle note addition
		if ( isset( $_POST['sqm_add_note'] ) ) {
			$note = sanitize_textarea_field( $_POST['note'] ?? '' );

			if ( ! empty( $note ) ) {
				$this->requestService->addNote( $requestId, $note );

				// Redirect to refresh page
				wp_safe_redirect( admin_url( 'admin.php?page=sqm-request&id=' . $requestId ) );
				exit;
			}
		}
	}

	/**
	 * Render status history.
	 */
	private function renderStatusHistory( int $requestId ): void {
		$comments = get_comments(
			array(
				'post_id' => $requestId,
				'type'    => 'sqm_status_history',
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
			)
		);

		if ( empty( $comments ) ) {
			echo '<p>No status history found.</p>';
			return;
		}

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr><th>Date</th><th>User</th><th>Change</th></tr></thead>';
		echo '<tbody>';

		foreach ( $comments as $comment ) {
			$user     = get_user_by( 'id', $comment->user_id );
			$userName = $user ? $user->display_name : 'System';

			echo '<tr>';
			echo '<td>' . esc_html( $comment->comment_date_gmt ) . '</td>';
			echo '<td>' . esc_html( $userName ) . '</td>';
			echo '<td>' . esc_html( $comment->comment_content ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Render internal notes.
	 */
	private function renderInternalNotes( int $requestId ): void {
		$comments = get_comments(
			array(
				'post_id' => $requestId,
				'type'    => 'sqm_internal_note',
				'orderby' => 'comment_date_gmt',
				'order'   => 'DESC',
			)
		);

		if ( empty( $comments ) ) {
			echo '<p>No internal notes found.</p>';
			return;
		}

		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr><th>Date</th><th>User</th><th>Note</th></tr></thead>';
		echo '<tbody>';

		foreach ( $comments as $comment ) {
			$user     = get_user_by( 'id', $comment->user_id );
			$userName = $user ? $user->display_name : 'System';

			echo '<tr>';
			echo '<td>' . esc_html( $comment->comment_date_gmt ) . '</td>';
			echo '<td>' . esc_html( $userName ) . '</td>';
			echo '<td>' . esc_html( $comment->comment_content ) . '</td>';
			echo '</tr>';
		}

		echo '</tbody></table>';
	}

	/**
	 * Render settings page.
	 */
	public function renderSettings(): void {
		// Check user capability
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( __( 'You do not have permission to access this page.', 'wp-service-quote-manager' ) );
		}

		// Handle form submission
		if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['sqm_settings_save'] ) ) {
			$this->saveSettings();
		}

		// Get current settings
		$settings = get_option( 'sqm_settings', array() );

		// Default services
		$defaultServices = array(
			array(
				'slug'  => 'consultation',
				'label' => 'Consultation',
			),
			array(
				'slug'  => 'web_development',
				'label' => 'Web Development',
			),
			array(
				'slug'  => 'automation_integration',
				'label' => 'Automation Integration',
			),
		);

		$services = $settings['services'] ?? $defaultServices;

		// Render settings page
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Quote Manager Settings', 'wp-service-quote-manager' ); ?></h1>
			
			<?php settings_errors( 'sqm_settings' ); ?>
			
			<form method="post">
				<?php wp_nonce_field( 'sqm_settings_save', 'sqm_settings_nonce' ); ?>
				
				<h2><?php echo esc_html__( 'Services', 'wp-service-quote-manager' ); ?></h2>
				<p><?php echo esc_html__( 'Configure the services available for quote requests.', 'wp-service-quote-manager' ); ?></p>
				
				<div id="sqm-services-container">
					<?php foreach ( $services as $index => $service ) : ?>
						<div class="sqm-service-row">
							<input type="text" name="sqm_settings[services][<?php echo $index; ?>][slug]" 
									value="<?php echo esc_attr( $service['slug'] ?? '' ); ?>" placeholder="Slug">
							<input type="text" name="sqm_settings[services][<?php echo $index; ?>][label]" 
									value="<?php echo esc_attr( $service['label'] ?? '' ); ?>" placeholder="Label">
							<button type="button" class="button sqm-remove-service">Remove</button>
						</div>
					<?php endforeach; ?>
				</div>
				
				<button type="button" class="button" id="sqm-add-service">Add Service</button>
				
				<h2><?php echo esc_html__( 'Webhook Settings', 'wp-service-quote-manager' ); ?></h2>
				
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="webhook_url">Webhook URL</label>
						</th>
						<td>
							<input type="url" id="webhook_url" name="sqm_settings[webhook_url]" 
									value="<?php echo esc_attr( $settings['webhook_url'] ?? '' ); ?>" class="regular-text">
							<p class="description">HTTPS URL to receive webhook notifications for new requests.</p>
						</td>
					</tr>
					
					<tr>
						<th scope="row">
							<label for="webhook_enabled">Enable Webhooks</label>
						</th>
						<td>
							<input type="checkbox" id="webhook_enabled" name="sqm_settings[webhook_enabled]" 
									value="1" <?php checked( $settings['webhook_enabled'] ?? false ); ?>>
							<label for="webhook_enabled">Enable webhook delivery for new requests.</label>
						</td>
					</tr>
					
					<tr>
						<th scope="row">
							<label for="webhook_secret">Webhook Secret</label>
						</th>
						<td>
							<input type="text" id="webhook_secret" name="sqm_settings[webhook_secret]" 
									value="<?php echo esc_attr( $settings['webhook_secret'] ?? '' ); ?>" class="regular-text">
							<p class="description">Secret key for signing webhook payloads. Leave empty to auto-generate.</p>
							<?php if ( ! empty( $settings['webhook_secret'] ) ) : ?>
								<p><strong><?php echo esc_html__( 'Current secret (masked):', 'wp-service-quote-manager' ); ?></strong> 
									<?php echo esc_html( substr( $settings['webhook_secret'], 0, 8 ) . '...' ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
					
					<tr>
						<th scope="row">
							<label for="delete_data_on_uninstall">Delete Data on Uninstall</label>
						</th>
						<td>
							<input type="checkbox" id="delete_data_on_uninstall" name="sqm_settings[delete_data_on_uninstall]" 
									value="1" <?php checked( $settings['delete_data_on_uninstall'] ?? false ); ?>>
							<label for="delete_data_on_uninstall">Delete all plugin data when uninstalling.</label>
						</td>
					</tr>
				</table>
				
				<?php submit_button( 'Save Settings', 'primary', 'sqm_settings_save' ); ?>
			</form>
		</div>
		
		<script>
		jQuery(document).ready(function($) {
			var serviceIndex = <?php echo count( $services ); ?>;
			
			$('#sqm-add-service').click(function() {
				var row = '<div class="sqm-service-row">' +
					'<input type="text" name="sqm_settings[services][' + serviceIndex + '][slug]" placeholder="Slug">' +
					'<input type="text" name="sqm_settings[services][' + serviceIndex + '][label]" placeholder="Label">' +
					'<button type="button" class="button sqm-remove-service">Remove</button>' +
					'</div>';
				$('#sqm-services-container').append(row);
				serviceIndex++;
			});
			
			$(document).on('click', '.sqm-remove-service', function() {
				$(this).closest('.sqm-service-row').remove();
			});
		});
		</script>
		<?php
	}

	/**
	 * Save settings.
	 */
	private function saveSettings(): void {
		// Verify nonce
		if ( ! wp_verify_nonce( $_POST['sqm_settings_nonce'] ?? '', 'sqm_settings_save' ) ) {
			wp_die( 'Security check failed' );
		}

		// Check capability
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to perform this action.' );
		}

		// Get settings
		$settings = $_POST['sqm_settings'] ?? array();

		// Sanitize services
		$services = array();
		if ( ! empty( $settings['services'] ) && is_array( $settings['services'] ) ) {
			foreach ( $settings['services'] as $service ) {
				$slug  = sanitize_text_field( $service['slug'] ?? '' );
				$label = sanitize_text_field( $service['label'] ?? '' );

				if ( ! empty( $slug ) && ! empty( $label ) ) {
					$services[] = array(
						'slug'  => $slug,
						'label' => $label,
					);
				}
			}
		}

		// Validate webhook URL
		$webhookUrl     = esc_url_raw( $settings['webhook_url'] ?? '' );
		$webhookEnabled = ! empty( $settings['webhook_enabled'] );

		if ( $webhookEnabled && ! empty( $webhookUrl ) ) {
			$validationError = $this->validateWebhookUrl( $webhookUrl );
			if ( $validationError ) {
				add_settings_error(
					'sqm_settings',
					'invalid_webhook_url',
					$validationError,
					'error'
				);
				return;
			}
		}

		// Sanitize settings
		$sanitized = array(
			'services'                 => $services,
			'webhook_url'              => $webhookUrl,
			'webhook_enabled'          => $webhookEnabled,
			'webhook_secret'           => sanitize_text_field( $settings['webhook_secret'] ?? '' ),
			'delete_data_on_uninstall' => ! empty( $settings['delete_data_on_uninstall'] ),
		);

		// Generate secret if empty
		if ( empty( $sanitized['webhook_secret'] ) && $sanitized['webhook_enabled'] ) {
			$sanitized['webhook_secret'] = bin2hex( random_bytes( 32 ) );
		}

		// Save settings
		update_option( 'sqm_settings', $sanitized );

		// Show success message
		add_settings_error(
			'sqm_settings',
			'settings_saved',
			__( 'Settings saved.', 'wp-service-quote-manager' ),
			'success'
		);
	}

	/**
	 * Validate webhook URL.
	 */
	private function validateWebhookUrl( string $url ): ?string {
		// Check if URL is valid
		$parsed = parse_url( $url );

		if ( ! $parsed || empty( $parsed['scheme'] ) || empty( $parsed['host'] ) ) {
			return 'Invalid webhook URL format.';
		}

		// Must be HTTPS
		if ( $parsed['scheme'] !== 'https' ) {
			return 'Webhook URL must use HTTPS.';
		}

		// Check for unsafe addresses
		$host = $parsed['host'];

		// Check for localhost
		if ( $host === 'localhost' || $host === '127.0.0.1' || $host === '::1' ) {
			return 'Webhook URL cannot point to localhost.';
		}

		// Check for private IP ranges
		$ip = gethostbyname( $host );
		if ( $ip !== $host ) {
			if ( $this->isPrivateIp( $ip ) ) {
				return 'Webhook URL cannot point to a private network address.';
			}
		}

		return null;
	}

	/**
	 * Check if IP is private.
	 */
	private function isPrivateIp( string $ip ): bool {
		return ! filter_var(
			$ip,
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		);
	}

	/**
	 * Handle bulk actions.
	 */
	private function handleBulkActions(): void {
		if ( ! isset( $_GET['action'] ) || $_GET['action'] !== 'delete' ) {
			return;
		}

		if ( ! isset( $_GET['ids'] ) || ! is_array( $_GET['ids'] ) ) {
			return;
		}

		// Verify nonce
		if ( ! wp_verify_nonce( $_GET['_wpnonce'] ?? '', 'bulk-requests' ) ) {
			wp_die( 'Security check failed' );
		}

		// Check capability
		if ( ! current_user_can( 'delete_service_quotes' ) ) {
			wp_die( 'You do not have permission to perform this action.' );
		}

		// Delete requests
		foreach ( $_GET['ids'] as $id ) {
			wp_delete_post( (int) $id, true );
		}

		// Redirect
		wp_safe_redirect( admin_url( 'admin.php?page=sqm-requests' ) );
		exit;
	}
}