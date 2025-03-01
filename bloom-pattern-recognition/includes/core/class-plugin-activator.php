<?php
/**
 * Handles plugin activation and setup
 */
class BLOOM_Plugin_Activator {
    public function activate() {
        if (!$this->check_requirements()) {
            $this->deactivate_plugin();
            return;
        }

        $this->create_tables();
        $this->initialize_options();
        $this->setup_scheduled_tasks();
        
        // For network activation
        if (is_multisite()) {
            $this->network_activate();
        }

        flush_rewrite_rules();
    }

    private function check_requirements() {
        if (version_compare(PHP_VERSION, BLOOM_MIN_PHP_VERSION, '<')) {
            add_action('admin_notices', function() {
                $message = sprintf(
                    'BLOOM Pattern System requires PHP %s or higher. Your current version is %s',
                    BLOOM_MIN_PHP_VERSION,
                    PHP_VERSION
                );
                echo '<div class="error"><p>' . esc_html($message) . '</p></div>';
            });
            return false;
        }

        if (!is_multisite()) {
            add_action('admin_notices', function() {
                $message = 'BLOOM Pattern System requires WordPress Multisite to be enabled.';
                echo '<div class="error"><p>' . esc_html($message) . '</p></div>';
            });
            return false;
        }

        return true;
    }

    private function create_tables() {
        $models = [
            new BLOOM_Tensor_Model(),
            new BLOOM_Chunk_Model(),
            new BLOOM_Pattern_Model()
        ];

        foreach ($models as $model) {
            $model->create_table();
        }

        // Create utility tables
        $this->create_utility_tables();
    }

    private function create_utility_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Error Log Table
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}bloom_error_log (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            error_type varchar(50) NOT NULL,
            error_message text NOT NULL,
            error_trace text,
            error_context text,
            site_id bigint(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY error_type (error_type),
            KEY site_id (site_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    private function initialize_options() {
        $default_options = [
            'bloom_version' => BLOOM_VERSION,
            'chunk_size' => BLOOM_CHUNK_SIZE,
            'sites_per_pattern' => 3,
            'sync_interval' => 300,
            'processing_batch_size' => 100
        ];

        foreach ($default_options as $option => $value) {
            if (get_option($option) === false) {
                add_option($option, $value);
            }
        }
    }

    private function setup_scheduled_tasks() {
        if (!wp_next_scheduled('bloom_process_queue')) {
            wp_schedule_event(time(), 'minute', 'bloom_process_queue');
        }

        if (!wp_next_scheduled('bloom_sync_network')) {
            wp_schedule_event(time(), 'five_minutes', 'bloom_sync_network');
        }

        if (!wp_next_scheduled('bloom_system_check')) {
            wp_schedule_event(time(), 'minute', 'bloom_system_check');
        }
    }

    private function network_activate() {
        $sites = get_sites(['fields' => 'ids']);
        
        foreach ($sites as $site_id) {
            switch_to_blog($site_id);
            $this->create_tables();
            $this->initialize_options();
            restore_current_blog();
        }
    }

    private function deactivate_plugin() {
        deactivate_plugins(plugin_basename(BLOOM_FILE));
    }
}