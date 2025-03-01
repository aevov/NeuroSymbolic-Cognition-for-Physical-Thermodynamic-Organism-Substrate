<?php
/**
 * Plugin Name: BLOOM Pattern Recognition System
 * Description: Distributed pattern recognition system for BLOOM tensor chunks using WordPress Multisite
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: bloom-pattern-system
 * Network: true
 * Requires PHP: 7.4
 */

if (!defined('ABSPATH')) {
    exit;
}

// Core plugin class
final class BLOOM_Pattern_System {
    private static $instance = null;
    private $plugin_slug = 'bloom-pattern-system';
    
    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->define_constants();
        $this->check_requirements();
        $this->init_hooks();
    }

    private function define_constants() {
        define('BLOOM_VERSION', '1.0.0');
        define('BLOOM_FILE', __FILE__);
        define('BLOOM_PATH', plugin_dir_path(__FILE__));
        define('BLOOM_URL', plugin_dir_url(__FILE__));
        define('BLOOM_CHUNK_SIZE', 7 * 1024 * 1024);
    }

    private function init_hooks() {
        add_action('network_admin_menu', [$this, 'add_network_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }

    public function add_network_menu() {
        // Add main menu
        add_menu_page(
            'BLOOM Pattern System',
            'BLOOM Patterns',
            'manage_network_options',
            $this->plugin_slug,
            [$this, 'render_main_page'],
            'dashicons-visibility',
            30
        );

        // Add submenus
        add_submenu_page(
            $this->plugin_slug,
            'Dashboard',
            'Dashboard',
            'manage_network_options',
            $this->plugin_slug,
            [$this, 'render_main_page']
        );

        add_submenu_page(
            $this->plugin_slug,
            'Pattern Management',
            'Patterns',
            'manage_network_options',
            $this->plugin_slug . '-patterns',
            [$this, 'render_patterns_page']
        );

        add_submenu_page(
            $this->plugin_slug,
            'Tensor Upload',
            'Upload Tensors',
            'manage_network_options',
            $this->plugin_slug . '-upload',
            [$this, 'render_upload_page']
        );

        add_submenu_page(
            $this->plugin_slug,
            'Settings',
            'Settings',
            'manage_network_options',
            $this->plugin_slug . '-settings',
            [$this, 'render_settings_page']
        );
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, $this->plugin_slug) === false) {
            return;
        }

        // Enqueue admin styles
        wp_enqueue_style(
            'bloom-admin',
            BLOOM_URL . 'assets/css/admin.css',
            [],
            BLOOM_VERSION
        );

        // Enqueue admin scripts
        wp_enqueue_script(
            'bloom-admin',
            BLOOM_URL . 'assets/js/admin.js',
            ['jquery'],
            BLOOM_VERSION,
            true
        );

        wp_localize_script('bloom-admin', 'bloomAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('bloom-admin'),
            'i18n' => [
                'confirm' => __('Are you sure?', 'bloom-pattern-system'),
                'success' => __('Operation successful', 'bloom-pattern-system'),
                'error' => __('An error occurred', 'bloom-pattern-system')
            ]
        ]);
    }

    public function render_main_page() {
        include BLOOM_PATH . 'admin/views/dashboard.php';
    }

    public function render_patterns_page() {
        include BLOOM_PATH . 'admin/views/patterns.php';
    }

    public function render_upload_page() {
        include BLOOM_PATH . 'admin/views/upload.php';
    }

    public function render_settings_page() {
        include BLOOM_PATH . 'admin/views/settings.php';
    }

    private function check_requirements() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        
        if (!is_multisite()) {
            add_action('admin_notices', function() {
                echo '<div class="error"><p>BLOOM Pattern System requires WordPress Multisite to be enabled.</p></div>';
            });
            return;
        }
    }

    public function activate() {
        if (!is_multisite()) {
            wp_die('BLOOM Pattern System requires WordPress Multisite to be enabled.');
        }

        global $wpdb;

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

        // Patterns table
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}bloom_patterns (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            pattern_hash varchar(64) NOT NULL,
            pattern_type varchar(32) NOT NULL,
            tensor_sku varchar(64) NOT NULL,
            pattern_data longtext NOT NULL,
            confidence float NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY pattern_hash (pattern_hash)
        ) {$wpdb->get_charset_collate()};";
        
        dbDelta($sql);

        // Error log table
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}bloom_error_log (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            error_type varchar(50) NOT NULL,
            error_message text NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) {$wpdb->get_charset_collate()};";
        
        dbDelta($sql);

        flush_rewrite_rules();
    }
}

// Initialize plugin
function BLOOM() {
    return BLOOM_Pattern_System::instance();
}

// Start the plugin
add_action('plugins_loaded', 'BLOOM');