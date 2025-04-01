<?php
/**
 * includes/admin/class-aps-admin.php
 */
class APS_Admin {
    private $settings;
    private $metaboxes;
    private $bloom_integration;
    
    public function __construct() {
        $this->settings = new APS_Settings();
        $this->metaboxes = new APS_Metaboxes();
        $this->bloom_integration = new APS_BLOOM_Integration();
        
        $this->init_hooks();
    }

    private function init_hooks() {
        // Admin menu and pages
        add_action('admin_menu', [$this, 'add_menu_pages']);
        add_action('admin_init', [$this, 'init_settings']);
        
        // Admin scripts and styles
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        
        // AJAX handlers
        add_action('wp_ajax_aps_run_comparison', [$this, 'handle_comparison_ajax']);
        add_action('wp_ajax_aps_get_pattern_details', [$this, 'handle_pattern_details_ajax']);
        
        // Integration hooks
        add_action('bloom_admin_pattern_updated', [$this, 'sync_bloom_pattern']);
    }

    public function add_menu_pages() {
        add_menu_page(
            __('APS Pattern System', 'aps'),
            __('APS Patterns', 'aps'),
            'manage_options',
            'aps-dashboard',
            [$this, 'render_dashboard'],
            'dashicons-networking',
            30
        );

        add_submenu_page(
            'aps-dashboard',
            __('Comparisons', 'aps'),
            __('Comparisons', 'aps'),
            'manage_options',
            'aps-comparisons',
            [$this, 'render_comparisons']
        );

        add_submenu_page(
            'aps-dashboard',
            __('Settings', 'aps'),
            __('Settings', 'aps'),
            'manage_options',
            'aps-settings',
            [$this, 'render_settings']
        );

        add_submenu_page(
            'aps-dashboard',
            __('Tools', 'aps'),
            __('Tools', 'aps'),
            'manage_options',
            'aps-tools',
            [$this, 'render_tools']
        );
    }

    public function enqueue_assets($hook) {
        // Only load on APS admin pages
        if (strpos($hook, 'aps-') === false) {
            return;
        }

        wp_enqueue_style(
            'aps-admin',
            APS_URL . 'assets/css/aps-admin.css',
            [],
            APS_VERSION
        );

        wp_enqueue_script(
            'aps-admin',
            APS_URL . 'assets/js/aps-admin.js',
            ['jquery', 'wp-api'],
            APS_VERSION,
            true
        );

        wp_localize_script('aps-admin', 'apsAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'restUrl' => rest_url('aps/v1'),
            'nonce' => wp_create_nonce('aps-admin'),
            'i18n' => [
                'comparing' => __('Running comparison...', 'aps'),
                'success' => __('Comparison complete', 'aps'),
                'error' => __('Error during comparison', 'aps'),
                'confirm' => __('Are you sure?', 'aps')
            ]
        ]);
    }

    public function render_dashboard() {
        // Get overview metrics
        $system_monitor = new \APS\Monitoring\SystemMonitor();
        $metrics = $system_monitor->collect_and_store_metrics();

        include APS_PATH . 'includes/admin/views/dashboard.php';
    }

    public function render_status() {
        $system_monitor = new \APS\Monitoring\SystemMonitor();
        $status = $system_monitor->get_system_status();

        include APS_PATH . 'includes/admin/views/system-status.php';
    }

    public function render_comparisons() {
        // Handle comparison actions
        $action = $_GET['action'] ?? '';
        $comparison_id = $_GET['id'] ?? 0;

        switch ($action) {
            case 'view':
                $this->render_comparison_details($comparison_id);
                break;
            case 'new':
                $this->render_comparison_form();
                break;
            default:
                $this->render_comparisons_list();
                break;
        }
    }

    private function render_comparison_details($comparison_id) {
        try {
            $comparison = $this->get_comparison_data($comparison_id);
            include APS_PATH . 'includes/admin/views/comparison-details.php';
        } catch (Exception $e) {
            $this->show_error_notice($e->getMessage());
            $this->render_comparisons_list();
        }
    }

    private function render_comparison_form() {
        $available_patterns = $this->get_available_patterns();
        include APS_PATH . 'includes/admin/views/comparison-form.php';
    }

    private function render_comparisons_list() {
        // Create comparisons list table
        require_once APS_PATH . 'includes/admin/class-aps-comparisons-list-table.php';
        $list_table = new APS_Comparisons_List_Table();
        $list_table->prepare_items();

        include APS_PATH . 'includes/admin/views/comparisons-list.php';
    }

    public function handle_comparison_ajax() {
        check_ajax_referer('aps-admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Insufficient permissions']);
        }

        $items = $_POST['items'] ?? [];
        $options = $_POST['options'] ?? [];

        try {
            $comparison = $this->run_comparison($items, $options);
            wp_send_json_success($comparison);
        } catch (Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    private function run_comparison($items, $options) {
        $comparator = new APS_Comparator();
        return $comparator->compare_patterns($items, $options);
    }

    private function get_comparison_data($comparison_id) {
        global $wpdb;

        $comparison = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}aps_comparisons 
             WHERE id = %d",
            $comparison_id
        ));

        if (!$comparison) {
            throw new Exception(__('Comparison not found', 'aps'));
        }

        $comparison->results = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}aps_results 
             WHERE comparison_id = %d 
             ORDER BY match_score DESC",
            $comparison_id
        ));

        return $comparison;
    }

    private function get_available_patterns() {
        global $wpdb;

        return $wpdb->get_results(
            "SELECT DISTINCT pattern_hash, pattern_data 
             FROM {$wpdb->prefix}aps_patterns_cache 
             WHERE cache_expires > NOW()"
        );
    }

    private function show_error_notice($message) {
        add_settings_error(
            'aps_admin_notices',
            'aps_error',
            $message,
            'error'
        );
    }
}