<?php

declare(strict_types=1);

namespace SZZhouJiarui\ServiceQuoteManager;

class Plugin {

	private Container $container;

	/**
	 * Initialize the plugin.
	 */
	public function init(): void {
		// Initialize container
		$this->container = new Container();

		// Load text domain
		add_action( 'init', array( $this, 'loadTextDomain' ) );

		// Register hooks
		$this->registerHooks();

		// Initialize components
		$this->initComponents();
	}

	/**
	 * Load plugin text domain.
	 */
	public function loadTextDomain(): void {
		load_plugin_textdomain(
			'wp-service-quote-manager',
			false,
			dirname( SQM_PLUGIN_BASENAME ) . '/languages'
		);
	}

	/**
	 * Register WordPress hooks.
	 */
	private function registerHooks(): void {
		// Register custom post type
		add_action( 'init', array( $this, 'registerPostType' ) );

		// Register custom post status
		add_action( 'init', array( $this, 'registerPostStatus' ) );

		// Add custom capabilities
		add_action( 'init', array( $this, 'addCapabilities' ) );

		// Add custom cron schedule
		add_filter( 'cron_schedules', array( $this, 'addCronSchedule' ) );
	}

	/**
	 * Register services in container.
	 */
	private function registerServices(): void {
		// Register repositories
		$this->container->set(
			'request_repository',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Persistence\RequestRepository();
			}
		);

		$this->container->set(
			'submission_token_repository',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Persistence\SubmissionTokenRepository();
			}
		);

		$this->container->set(
			'delivery_repository',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Persistence\DeliveryRepository();
			}
		);

		// Register domain services
		$this->container->set(
			'request_service',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Domain\RequestService(
					$container->get( 'request_repository' ),
					$container->get( 'submission_token_repository' ),
					$container->get( 'delivery_repository' )
				);
			}
		);

		$this->container->set(
			'request_validator',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Domain\RequestValidator();
			}
		);

		// Register webhook services
		$this->container->set(
			'webhook_signer',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Webhook\WebhookSigner();
			}
		);

		$this->container->set(
			'delivery_worker',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Webhook\DeliveryWorker(
					$container->get( 'delivery_repository' ),
					$container->get( 'request_repository' ),
					$container->get( 'webhook_signer' )
				);
			}
		);

		// Register controllers
		$this->container->set(
			'csv_export_controller',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\CSV\CSVExportController(
					$container->get( 'request_repository' )
				);
			}
		);

		$this->container->set(
			'form_controller',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Form\QuoteFormController(
					$container->get( 'request_service' ),
					$container->get( 'request_validator' ),
					$container->get( 'submission_token_repository' )
				);
			}
		);

		$this->container->set(
			'admin_controller',
			function ( Container $container ) {
				return new \SZZhouJiarui\ServiceQuoteManager\Admin\AdminController(
					$container->get( 'request_service' ),
					$container->get( 'request_repository' ),
					$container->get( 'csv_export_controller' )
				);
			}
		);
	}

	/**
	 * Initialize plugin components.
	 */
	private function initComponents(): void {
		$this->registerServices();

		// Initialize controllers
		$formController      = $this->container->get( 'form_controller' );
		$adminController     = $this->container->get( 'admin_controller' );
		$csvExportController = $this->container->get( 'csv_export_controller' );
		$deliveryWorker      = $this->container->get( 'delivery_worker' );

		// Register shortcode
		add_shortcode( 'service_quote_form', array( $formController, 'render' ) );

		// Register admin hooks
		add_action( 'admin_menu', array( $adminController, 'registerMenus' ) );

		// Register CSV export
		$csvExportController->register();

		// Register delivery worker
		$deliveryWorker->register();
	}

	/**
	 * Register custom post type for requests.
	 */
	public function registerPostType(): void {
		$labels = array(
			'name'               => __( 'Quote Requests', 'wp-service-quote-manager' ),
			'singular_name'      => __( 'Quote Request', 'wp-service-quote-manager' ),
			'menu_name'          => __( 'Quote Manager', 'wp-service-quote-manager' ),
			'add_new'            => __( 'Add New', 'wp-service-quote-manager' ),
			'add_new_item'       => __( 'Add New Quote Request', 'wp-service-quote-manager' ),
			'edit_item'          => __( 'Edit Quote Request', 'wp-service-quote-manager' ),
			'new_item'           => __( 'New Quote Request', 'wp-service-quote-manager' ),
			'view_item'          => __( 'View Quote Request', 'wp-service-quote-manager' ),
			'search_items'       => __( 'Search Quote Requests', 'wp-service-quote-manager' ),
			'not_found'          => __( 'No quote requests found', 'wp-service-quote-manager' ),
			'not_found_in_trash' => __( 'No quote requests found in Trash', 'wp-service-quote-manager' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'query_var'          => false,
			'rewrite'            => false,
			'capability_type'    => 'post',
			'has_archive'        => false,
			'hierarchical'       => false,
			'menu_position'      => 25,
			'menu_icon'          => 'dashicons-email-alt',
			'supports'           => array( 'title', 'editor', 'custom-fields' ),
		);

		register_post_type( 'sqm_request', $args );
	}

	/**
	 * Register custom post statuses.
	 */
	public function registerPostStatus(): void {
		$statuses = array(
			'new'       => array(
				'label'                     => __( 'New', 'wp-service-quote-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop(
					'New <span class="count">(%s)</span>',
					'New <span class="count">(%s)</span>',
					'wp-service-quote-manager'
				),
			),
			'reviewing' => array(
				'label'                     => __( 'Reviewing', 'wp-service-quote-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop(
					'Reviewing <span class="count">(%s)</span>',
					'Reviewing <span class="count">(%s)</span>',
					'wp-service-quote-manager'
				),
			),
			'quoted'    => array(
				'label'                     => __( 'Quoted', 'wp-service-quote-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop(
					'Quoted <span class="count">(%s)</span>',
					'Quoted <span class="count">(%s)</span>',
					'wp-service-quote-manager'
				),
			),
			'won'       => array(
				'label'                     => __( 'Won', 'wp-service-quote-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop(
					'Won <span class="count">(%s)</span>',
					'Won <span class="count">(%s)</span>',
					'wp-service-quote-manager'
				),
			),
			'lost'      => array(
				'label'                     => __( 'Lost', 'wp-service-quote-manager' ),
				'public'                    => false,
				'exclude_from_search'       => true,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				'label_count'               => _n_noop(
					'Lost <span class="count">(%s)</span>',
					'Lost <span class="count">(%s)</span>',
					'wp-service-quote-manager'
				),
			),
		);

		foreach ( $statuses as $status => $args ) {
			register_post_status( $status, $args );
		}
	}

	/**
	 * Add custom capabilities.
	 */
	public function addCapabilities(): void {
		$role = get_role( 'administrator' );

		if ( $role ) {
			$role->add_cap( 'manage_service_quotes' );
			$role->add_cap( 'edit_service_quotes' );
			$role->add_cap( 'delete_service_quotes' );
		}
	}

	/**
	 * Plugin activation.
	 */
	public function activate(): void {
		// Register post type and status first
		$this->registerPostType();
		$this->registerPostStatus();

		// Flush rewrite rules
		flush_rewrite_rules();

		// Add capabilities
		$this->addCapabilities();

		// Create database tables
		$this->createTables();

		// Schedule cron events
		$this->scheduleCronEvents();
	}

	/**
	 * Plugin deactivation.
	 */
	public function deactivate(): void {
		// Unschedule cron events
		$this->unscheduleCronEvents();

		// Flush rewrite rules
		flush_rewrite_rules();
	}

	/**
	 * Plugin uninstall.
	 */
	public static function uninstall(): void {
		// Remove capabilities
		$role = get_role( 'administrator' );
		if ( $role ) {
			$role->remove_cap( 'manage_service_quotes' );
			$role->remove_cap( 'edit_service_quotes' );
			$role->remove_cap( 'delete_service_quotes' );
		}

		// Remove database tables
		self::dropTables();

		// Remove options
		self::deleteOptions();
	}

	/**
	 * Create database tables.
	 */
	private function createTables(): void {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();

		// Submission tokens table
		$table_name = $wpdb->prefix . 'sqm_submission_tokens';
		$sql        = "CREATE TABLE IF NOT EXISTS {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            token_hash varchar(64) NOT NULL,
            ip_address varchar(45) NOT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at datetime NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY token_hash (token_hash),
            KEY ip_address (ip_address),
            KEY expires_at (expires_at)
        ) {$charset_collate};";

		// Webhook jobs table
		$table_name = $wpdb->prefix . 'sqm_webhook_jobs';
		$sql       .= "CREATE TABLE IF NOT EXISTS {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            delivery_uuid varchar(36) NOT NULL,
            request_id bigint(20) unsigned NOT NULL,
            event varchar(50) NOT NULL,
            payload_json longtext NOT NULL,
            attempt_count tinyint(3) unsigned NOT NULL DEFAULT 0,
            state varchar(20) NOT NULL DEFAULT 'pending',
            next_attempt_at datetime DEFAULT NULL,
            lease_expires_at datetime DEFAULT NULL,
            http_status smallint(5) unsigned DEFAULT NULL,
            error_code varchar(50) DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY delivery_uuid (delivery_uuid),
            UNIQUE KEY request_event (request_id, event),
            KEY state_next_attempt (state, next_attempt_at)
        ) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Drop database tables.
	 */
	private static function dropTables(): void {
		global $wpdb;

		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sqm_submission_tokens" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sqm_webhook_jobs" );
	}

	/**
	 * Delete plugin options.
	 */
	private static function deleteOptions(): void {
		delete_option( 'sqm_settings' );
		delete_option( 'sqm_version' );
	}

	/**
	 * Schedule cron events.
	 */
	private function scheduleCronEvents(): void {
		if ( ! wp_next_scheduled( 'sqm_delivery_worker' ) ) {
			wp_schedule_event( time(), 'every_minute', 'sqm_delivery_worker' );
		}
	}

	/**
	 * Unschedule cron events.
	 */
	private function unscheduleCronEvents(): void {
		$timestamp = wp_next_scheduled( 'sqm_delivery_worker' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'sqm_delivery_worker' );
		}
	}

	/**
	 * Add custom cron schedule.
	 */
	public function addCronSchedule( array $schedules ): array {
		$schedules['every_minute'] = array(
			'interval' => 60,
			'display'  => __( 'Every Minute', 'wp-service-quote-manager' ),
		);

		return $schedules;
	}
}
