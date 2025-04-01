<?php
/**
 * Plugin Name: Aevov Pattern Sync-protocol
 * Description: Advanced pattern comparison and synchronization system for BLOOM Pattern Recognition
 * Version: 1.0.0
 * Text Domain: aps
 * Domain Path: /languages
 */

namespace APS;

if (!defined('ABSPATH')) exit;

final class APS_Plugin {
    private static $instance = null;
    public $admin;
    public $loader;
    private $initialized = false;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct($loader = null, $admin = null) {
        $this->loader = $loader;
        $this->admin = $admin;
        $this->define_constants();
        add_action('plugins_loaded', [$this, 'initialize'], 0);
    }

    private function define_constants() {
        define('APS_VERSION', '1.0.0');
        define('APS_FILE', __FILE__);
        define('APS_PATH', plugin_dir_path(__FILE__));
        define('APS_URL', plugin_dir_url(__FILE__));
        define('APS_ASSETS', APS_URL . 'assets/');
    }

    public function initialize() {
        if ($this->initialized) return;

        if (!class_exists('BLOOM_APS_Integration')) {
            add_action('admin_notices', function() {
                echo '<div class="notice notice-error"><p>APS requires BLOOM Pattern Recognition System.</p></div>';
            });
            return;
        }

        $this->initialized = true;
        $this->load_dependencies();
        $this->init_components();
        $this->init_hooks();

        do_action('aps_initialized');
    }

    private function load_dependencies() {
        require_once APS_PATH . 'includes/core/class-aps-loader.php';
        require_once APS_PATH . 'includes/core/class-aps-i18n.php';
        require_once APS_PATH . 'includes/admin/class-aps-admin.php';
        require_once APS_PATH . 'includes/frontend/class-aps-react-components.php';
        require_once AEVOV_PATTERN_SYNC_PATH . 'includes/pattern/class-pattern-generator.php';
        require_once AEVOV_PATTERN_SYNC_PATH . 'includes/pattern/class-chunk-processor.php';
        require_once AEVOV_PATTERN_SYNC_PATH . 'includes/pattern/class-pattern-storage.php';
        require_once AEVOV_PATTERN_SYNC_PATH . 'includes/pattern/class-pattern-validator.php';
    }

    private function init_components() {
        if ($this->loader === null) {
            $this->loader = new Core\Loader();
        }
        
        if ($this->admin === null) {
            $this->admin = new Admin\Admin();
        }
    }

    private function init_hooks() {
        register_activation_hook(APS_FILE, [$this, 'activate']);
        register_deactivation_hook(APS_FILE, [$this, 'deactivate']);

        $this->loader->add_action('init', $this, 'load_text_domain');
        
        if (is_admin()) {
            $this->loader->add_action('admin_menu', $this->admin, 'add_menu_pages');
            $this->loader->add_action('admin_enqueue_scripts', $this->admin, 'enqueue_assets');
        }

        $this->loader->run();
    }
    
    

    public function load_text_domain() {
        load_plugin_textdomain('aps', false, dirname(plugin_basename(APS_FILE)) . '/languages');
    }

    public function activate() {
        if (!current_user_can('activate_plugins')) return;
        require_once APS_PATH . 'includes/core/class-aps-activator.php';
        Core\Activator::activate();
    }

    public function deactivate() {
        if (!current_user_can('activate_plugins')) return;
        require_once APS_PATH . 'includes/core/class-aps-deactivator.php';
        Core\Deactivator::deactivate();
    }

    public function __clone() {}

    public function __wakeup() {
        throw new \Exception("Cannot unserialize singleton");
    }
}




function APS() {
    return APS_Plugin::instance();
}

$GLOBALS['aps'] = APS();
