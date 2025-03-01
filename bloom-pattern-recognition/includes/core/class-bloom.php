<?php
namespace BLOOM;

class Core {
    private static $instance = null;
    private $network_manager;
    private $tensor_processor;
    private $monitor;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_components();
        $this->setup_hooks();
    }

    private function init_components() {
        // Initialize core components safely with try-catch
        try {
            if (class_exists('BLOOM\Network\NetworkManager')) {
                $this->network_manager = new Network\NetworkManager();
            }
            if (class_exists('BLOOM\Processing\TensorProcessor')) {
                $this->tensor_processor = new Processing\TensorProcessor();
            }
            if (class_exists('BLOOM\Monitoring\SystemMonitor')) {
                $this->monitor = new Monitoring\SystemMonitor();
            }
        } catch (\Exception $e) {
            error_log('BLOOM Core initialization error: ' . $e->getMessage());
        }
    }

    private function setup_hooks() {
        add_action('init', [$this, 'init_plugin']);
        add_action('admin_init', [$this, 'init_admin']);
    }

    public function init_plugin() {
        load_plugin_textdomain('bloom-pattern-system', false, dirname(plugin_basename(BLOOM_FILE)) . '/languages');
    }

    public function init_admin() {
        if (is_network_admin()) {
            // Initialize network admin components
            if (class_exists('BLOOM\Admin\NetworkAdmin')) {
                new Admin\NetworkAdmin();
            }
        }
    }

    private function __clone() {}

    public function __wakeup() {
        throw new \Exception("Cannot unserialize singleton");
    }
}