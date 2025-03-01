<?php
/**
 * Plugin Name: APS Tools
 * Description: Management interface for APS and BLOOM integration
 * Version: 1.0.0
 * Text Domain: aps-tools
 */

namespace APSTools;

class APSTools {
    private static $instance = null;
    private $admin;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

     private function __construct() {
        $this->define_constants();
        add_action('plugins_loaded', [$this, 'initialize']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('wp_ajax_aps_start_scan', [$this, 'handle_start_scan']);
        add_action('wp_ajax_aps_get_scan_status', [$this, 'handle_get_scan_status']);
        add_action('wp_ajax_aps_stop_scan', [$this, 'handle_stop_scan']);
        add_action('wp_ajax_aps_get_models_by_category', [$this, 'handle_get_models']);
        
    
    }
    
    

    private function define_constants() {
        define('APSTOOLS_VERSION', '1.0.0');
        define('APSTOOLS_FILE', __FILE__);
        define('APSTOOLS_PATH', plugin_dir_path(__FILE__));
        define('APSTOOLS_URL', plugin_dir_url(__FILE__));
    }

    public function initialize() {
        add_action('admin_menu', [$this, 'add_menu_pages']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('rest_api_init', [$this, 'register_rest_routes']);
        add_action('admin_init', [$this, 'register_settings']);
          // Initialize TableHandler
    if (class_exists('\APSTools\Handlers\TableHandler')) {
        \APSTools\Handlers\TableHandler::instance();
    }

    }

    public function add_menu_pages() {
        add_menu_page(
            'Pattern System',
            'Pattern System',
            'manage_options',
            'aps-dashboard',
            [$this, 'render_dashboard'],
            'dashicons-networking',
            30
        );

        add_submenu_page(
            'aps-dashboard',
            'System Status',
            'System Status',
            'manage_options',
            'aps-status',
            [$this, 'render_status']
        );
        
        add_submenu_page(
        'aps-dashboard',
        __('Directory Scanner', 'aps-tools'),
        __('Directory Scanner', 'aps-tools'),
       'manage_options',
       'aps-directory-scanner',
       [$this, 'render_directory_scanner']
       
       );
        
          add_submenu_page(
        'aps-dashboard',
        'Frontend Dashboard',
        'Frontend Dashboard',
        'manage_options',
        'aps-frontend',
        [$this, 'render_frontend_dashboard']
        );

        
        add_submenu_page(
       'aps-dashboard',
       'Stored BLOOM Chunks',
       'Stored Chunks',
       'manage_options',
       'aps-stored-chunks',
       [$this, 'render_stored_chunks']
        );
         
        add_submenu_page(
            'aps-stored-chunks', // Parent slug
            __('Import Media Chunks', 'aps-tools'),
            __('Import Media Chunks', 'aps-tools'),
            'manage_options',
            'chunk-csv-import',
            [$this, 'render_chunk_import_page']
        );
    
        
         add_submenu_page(
            'aps-dashboard',
            'System Settings',
            'System Settings',
            'manage_options',
           'apstools-settings',
            [$this, 'render_settings']
        );


        add_submenu_page(
            'aps-dashboard',
            'Pattern Analysis',
            'Pattern Analysis',
            'manage_options',
            'aps-analysis',
            [$this, 'render_analysis']
        );

        add_submenu_page(
            'aps-dashboard',
            'Pattern Comparison',
            'Pattern Comparison',
            'manage_options',
            'aps-comparison',
            [$this, 'render_comparison']
        );

        add_submenu_page(
            'aps-dashboard',
            'Pattern List',
            'Pattern List',
            'manage_options',
            'aps-patterns',
            [$this, 'render_patterns']
        );

        add_submenu_page(
            'aps-dashboard',
            'BLOOM Integration',
            'BLOOM Integration',
            'manage_options',
            'aps-bloom',
            [$this, 'render_bloom']
        );
    }

public function render_chunk_import_page() {
    \APSTools\Handlers\ChunkImportHandler::instance()->render_import_page();
}

public function enqueue_assets($hook) {
    if (strpos($hook, 'aps-') === false) {
        return;
    }

    // Main admin styles
    wp_enqueue_style(
        'apstools-admin',
        APSTOOLS_URL . 'assets/css/admin.css',
        [],
        APSTOOLS_VERSION
    );

    // Main admin script
    wp_enqueue_script(
        'apstools-admin',
        APSTOOLS_URL . 'assets/js/admin.js',
        ['jquery', 'wp-api', 'underscore'],
        APSTOOLS_VERSION,
        true
    );
    
    wp_enqueue_script(
    'aps-directory-scanner',
    APSTOOLS_URL . 'assets/js/directory-scanner.js',
    ['jquery'],
    APSTOOLS_VERSION,
    true
);
    
// Initialize classes
add_action('plugins_loaded', function() {
    // Initialize handlers
    if (class_exists('\APSTools\Handlers\TableHandler')) {
        \APSTools\Handlers\TableHandler::instance();
    }
    
    // Initialize services
    new \APSTools\Services\JsonScannerService();
    
    // Initialize batch processor for AJAX handling
    new \APSTools\Handlers\ChunkBatchProcessor();
    
    // Add AJAX handlers
    add_action('wp_ajax_generate_patterns_from_chunks', [
        new \APSTools\Handlers\ChunkBatchProcessor(), 
        'handle_pattern_generation'
    ]);
});
   
   
   add_action('plugins_loaded', function() {
    // Initialize handlers
    if (class_exists('\APSTools\Handlers\TableHandler')) {
        \APSTools\Handlers\TableHandler::instance();
    }
    if (class_exists('\APSTools\Handlers\PatternHandler')) {
        \APSTools\Handlers\PatternHandler::instance();
    }
});

    // Handsontable
    wp_enqueue_script(
        'handsontable',
        'https://cdn.jsdelivr.net/npm/handsontable@latest/dist/handsontable.full.min.js',
        [],
        null
    );

    wp_enqueue_style(
        'handsontable',
        'https://cdn.jsdelivr.net/npm/handsontable@latest/dist/handsontable.full.min.css',
        [],
        null
    );

    // Directory Scanner Script
    wp_enqueue_script(
        'aps-directory-scanner',
        APSTOOLS_URL . 'assets/js/directory-scanner.js',
        ['jquery', 'handsontable'],
        APSTOOLS_VERSION,
        true
    );

    wp_localize_script('aps-directory-scanner', 'apsTools', [
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('aps-tools-nonce'),
        'i18n' => [
            'selectModel' => __('Select Parent Model', 'aps-tools'),
            'scanning' => __('Scanning...', 'aps-tools'),
            'errorStarting' => __('Error starting scan', 'aps-tools'),
            'errorLoading' => __('Error loading models', 'aps-tools'),
            'fillRequired' => __('Please fill in all required fields', 'aps-tools')
        ]
    ]);



    // Page-specific scripts
    if ($hook === 'pattern-system_page_aps-patterns') {
        wp_enqueue_script(
            'apstools-pattern-list',
            APSTOOLS_URL . 'assets/js/pattern-list.js',
            ['jquery', 'underscore'],
            APSTOOLS_VERSION,
            true
        );
    }

    if ($hook === 'pattern-system_page_aps-bloom') {
        wp_enqueue_script(
            'apstools-bloom-integration',
            APSTOOLS_URL . 'assets/js/bloom-integration.js',
            ['jquery', 'underscore'],
            APSTOOLS_VERSION,
            true
        );
    }

    // Settings page script
    if ($hook === 'pattern-system_page_aps-tools-settings') {
        wp_enqueue_script(
            'apstools-settings',
            APSTOOLS_URL . 'assets/js/settings.js',
            ['jquery', 'underscore'],
            APSTOOLS_VERSION,
            true
        );
    }
    
 // Directory Scanner specific script
    if ($hook === 'pattern-system_page_aps-directory-scanner') {
        wp_enqueue_script(
            'aps-directory-scanner',
            APSTOOLS_URL . 'assets/js/directory-scanner.js',
            ['jquery', 'underscore'],
            APSTOOLS_VERSION,
            true
        );

        wp_localize_script('aps-directory-scanner', 'apsTools', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('aps-tools-nonce'),
            'i18n' => [
                'selectModel' => __('Select Parent Model', 'aps-tools'),
                'scanning' => __('Scanning...', 'aps-tools'),
                'errorStarting' => __('Error starting scan', 'aps-tools'),
                'errorLoading' => __('Error loading models', 'aps-tools'),
                'fillRequired' => __('Please fill in all required fields', 'aps-tools')
            ]
        ]);
    }
}

 public function register_settings() {
        register_setting('aps_settings', 'aps_validate_json', [
            'type' => 'boolean',
            'default' => true,
            'description' => 'Enable or disable JSON validation for BLOOM chunks'
        ]);
        
        register_setting('aps_settings', 'aps_sync_interval', [
            'type' => 'integer',
            'default' => 300,
            'description' => 'Sync interval in seconds'
        ]);
    }

    public function register_rest_routes() {
        register_rest_route('aps-tools/v1', '/status', [
            'methods' => 'GET',
            'callback' => [$this, 'get_system_status'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);

        register_rest_route('aps-tools/v1', '/metrics', [
            'methods' => 'GET',
            'callback' => [$this, 'get_system_metrics'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);

        register_rest_route('aps-tools/v1', '/analyze', [
            'methods' => 'POST',
            'callback' => [$this, 'analyze_pattern'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
        
           register_rest_route('aps-tools/v1', '/bloom/upload-chunk', [
        'methods' => 'POST',
        'callback' => [$this, 'handle_chunk_upload'],
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

    register_rest_route('aps-tools/v1', '/bloom/chunks', [
        'methods' => 'GET',
        'callback' => [$this, 'get_uploaded_chunks'],
        'permission_callback' => function() {
            return current_user_can('manage_options');
        }
    ]);

        register_rest_route('aps-tools/v1', '/compare', [
            'methods' => 'POST',
            'callback' => [$this, 'compare_patterns'],
            'permission_callback' => function() {
                return current_user_can('manage_options');
            }
        ]);
    }
public function handle_chunk_upload($request) {
    $chunk_data = $request->get_json_params();
    
    if (!isset($chunk_data['sku'])) {
        return new \WP_Error('invalid_chunk', 'Invalid chunk data');
    }

    // Store the chunk
    $result = $this->store_chunk($chunk_data);
    
    if (is_wp_error($result)) {
        return $result;
    }

    return rest_ensure_response([
        'success' => true,
        'chunk' => $result
    ]);
}

private function store_chunk($chunk_data) {
    global $wpdb;
    
    $result = $wpdb->insert(
        $wpdb->prefix . 'aps_chunks',
        [
            'sku' => $chunk_data['sku'],
            'chunk_data' => json_encode($chunk_data),
            'uploaded_at' => current_time('mysql')
        ]
    );

    if ($result === false) {
        return new \WP_Error('db_error', 'Failed to store chunk');
    }

    return [
        'sku' => $chunk_data['sku'],
        'size' => strlen(json_encode($chunk_data)),
        'uploaded_at' => current_time('mysql')
    ];
}
    public function render_dashboard() {
        include APSTOOLS_PATH . 'templates/dashboard.php';
    }

    public function render_status() {
        include APSTOOLS_PATH . 'templates/status.php';
    }
  public function render_stored_chunks() {
    if (!class_exists('APSTools\Models\BloomTensorStorage')) {
        wp_die(__('Required BloomTensorStorage class is missing.', 'aps-tools'));
    }
    include APSTOOLS_PATH . 'templates/stored-chunks.php';
}

    public function render_analysis() {
        include APSTOOLS_PATH . 'templates/analysis.php';
    }

    public function render_comparison() {
        include APSTOOLS_PATH . 'templates/comparison.php';
    }

    public function render_patterns() {
        include APSTOOLS_PATH . 'templates/patterns.php';
    }

    public function render_bloom() {
        include APSTOOLS_PATH . 'templates/bloom.php';
    }

    public function get_system_status() {
        return rest_ensure_response([
            'cpu_usage' => $this->get_cpu_usage(),
            'memory_usage' => $this->get_memory_usage(),
            'queue_size' => $this->get_queue_size(),
            'pattern_count' => $this->get_pattern_count(),
            'bloom_status' => $this->get_bloom_status()
        ]);
    }

    public function get_system_metrics() {
        return rest_ensure_response([
            'processing_rate' => $this->get_processing_rate(),
            'success_rate' => $this->get_success_rate(),
            'distribution' => $this->get_pattern_distribution(),
            'bloom_sync' => $this->get_bloom_sync_status()
        ]);
    }

    public function analyze_pattern($request) {
        try {
            $pattern_data = $request->get_json_params();
            if (empty($pattern_data)) {
                return new \WP_Error('invalid_data', 'No pattern data provided');
            }

            $result = apply_filters('aps_pattern_analysis', $pattern_data);
            if (is_wp_error($result)) {
                return $result;
            }

            return rest_ensure_response([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return new \WP_Error('analysis_failed', $e->getMessage());
        }
    }

    public function compare_patterns($request) {
        try {
            $patterns = $request->get_json_params();
            if (empty($patterns) || !is_array($patterns)) {
                return new \WP_Error('invalid_data', 'Invalid pattern data');
            }

            $result = apply_filters('aps_pattern_comparison', $patterns);
            if (is_wp_error($result)) {
                return $result;
            }

            return rest_ensure_response([
                'success' => true,
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return new \WP_Error('comparison_failed', $e->getMessage());
        }
    }

    private function get_cpu_usage() {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return $load[0];
        }
        return 0;
    }
    
    public function render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    include APSTOOLS_PATH . 'templates/admin/settings.php';
}


    private function get_memory_usage() {
        return memory_get_usage(true);
    }

    private function get_queue_size() {
        global $wpdb;
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}aps_queue WHERE status = 'pending'"
        );
    }

    private function get_pattern_count() {
        global $wpdb;
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}aps_patterns"
        );
    }

    private function get_bloom_status() {
        if (!class_exists('BLOOM_APS_Integration')) {
            return 'inactive';
        }
        return get_option('aps_bloom_status', 'active');
    }

    private function get_processing_rate() {
        global $wpdb;
        return $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}aps_queue 
             WHERE status = 'completed' 
             AND completed_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );
    }

    private function get_success_rate() {
        global $wpdb;
        $total = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}aps_queue 
             WHERE completed_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );
        
        if (!$total) return 0;

        $success = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->prefix}aps_queue 
             WHERE status = 'completed' 
             AND completed_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );

        return ($success / $total) * 100;
    }
    
  public function render_frontend_dashboard() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'aps-tools'));
    }
    include APSTOOLS_PATH . 'templates/frontend-dashboard.php';
}

public function render_directory_scanner() {
    if (!current_user_can('manage_options')) {
        wp_die(__('You do not have sufficient permissions to access this page.', 'aps-tools'));
    }
    include APSTOOLS_PATH . 'templates/directory-scanner.php';
}
    
    public function handle_start_scan() {
    check_ajax_referer('aps-tools-nonce', 'nonce');
    
    try {
        $directory = sanitize_text_field($_POST['directory']);
        $model_id = intval($_POST['model']);
        $category_id = intval($_POST['category']);
        $batch_size = intval($_POST['batch_size']);
        $recursive = (bool) $_POST['recursive'];

        $processor = new Scanner\BatchProcessor();
        $result = $processor->process_directory($directory, $model_id, $category_id, [
            'batch_size' => $batch_size,
            'recursive' => $recursive
        ]);

        wp_send_json_success($result);
    } catch (\Exception $e) {
        wp_send_json_error(['message' => $e->getMessage()]);
    }
}

public function handle_get_scan_status() {
    check_ajax_referer('aps-tools-nonce', 'nonce');
    
    $processor = new Scanner\BatchProcessor();
    $status = $processor->get_status();
    wp_send_json_success($status);
}

public function handle_stop_scan() {
    check_ajax_referer('aps-tools-nonce', 'nonce');
    
    $processor = new Scanner\BatchProcessor();
    $processor->stop();
    wp_send_json_success();
}
    

    private function get_pattern_distribution() {
        global $wpdb;
        return $wpdb->get_results(
            "SELECT pattern_type, COUNT(*) as count 
             FROM {$wpdb->prefix}aps_patterns 
             GROUP BY pattern_type"
        );
    }
    
    

    private function get_bloom_sync_status() {
        return [
            'last_sync' => get_option('aps_last_bloom_sync'),
            'sync_errors' => get_option('aps_bloom_sync_errors', 0),
            'patterns_synced' => get_option('aps_bloom_patterns_synced', 0)
        ];
    }
}

function APSTools() {
    return APSTools::instance();
}

$GLOBALS['aps_tools'] = APSTools();

require_once APSTOOLS_PATH . 'includes/models/class-bloom-model-manager.php';

// Add to plugin activation hook
$upload_dir = wp_upload_dir();
wp_mkdir_p($upload_dir['basedir'] . '/bloom-chunks');

// Add to your existing includes/requires
require_once APSTOOLS_PATH . 'includes/class-bloom-bulk-upload-manager.php';
require_once APSTOOLS_PATH . 'includes/class-aps-tools-frontend.php';
require_once APSTOOLS_PATH . 'includes/scanner/class-directory-scanner.php';
require_once APSTOOLS_PATH . 'includes/models/class-bloom-tensor-storage.php';
require_once APSTOOLS_PATH . 'includes/scanner/class-batch-processor.php';
require_once APSTOOLS_PATH . 'includes/handlers/class-table-handler.php';
require_once APSTOOLS_PATH . 'includes/handlers/class-media-chunk-handler.php';
require_once APSTOOLS_PATH . 'includes/services/class-media-monitor.php';
