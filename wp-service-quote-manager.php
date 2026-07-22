<?php
/**
 * Plugin Name: WP Service Quote Manager
 * Plugin URI: https://gitee.com/szzhoujiarui/wp-service-quote-manager
 * Description: A portfolio plugin for managing service quote requests with secure form submission, admin workflow, and webhook delivery.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.3
 * Author: szzhoujiarui
 * Author URI: https://gitee.com/szzhoujiarui
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-service-quote-manager
 * Domain Path: /languages
 */

defined('ABSPATH') || exit;

define('SQM_VERSION', '1.0.0');
define('SQM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('SQM_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SQM_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Autoloader
if (file_exists(SQM_PLUGIN_DIR . 'vendor/autoload.php')) {
    require_once SQM_PLUGIN_DIR . 'vendor/autoload.php';
}

use SZZhouJiarui\ServiceQuoteManager\Plugin;

/**
 * Initialize the plugin.
 */
function sqm_init(): void {
    static $plugin = null;
    
    if ($plugin === null) {
        $plugin = new Plugin();
        $plugin->init();
    }
}

add_action('plugins_loaded', 'sqm_init');

/**
 * Activation hook.
 */
register_activation_hook(__FILE__, function (): void {
    $plugin = new Plugin();
    $plugin->activate();
});

/**
 * Deactivation hook.
 */
register_deactivation_hook(__FILE__, function (): void {
    $plugin = new Plugin();
    $plugin->deactivate();
});

/**
 * Uninstall hook.
 */
register_uninstall_hook(__FILE__, [Plugin::class, 'uninstall']);