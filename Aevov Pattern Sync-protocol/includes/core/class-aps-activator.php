<?php

/**
 * includes/core/class-aps-activator.php
 */
class APS_Activator {
    public static function activate() {
        self::check_requirements();
        self::create_database_tables();
        self::set_default_options();
        self::create_required_directories();
    }

    private static function check_requirements() {
        if (!class_exists('BLOOM_Core')) {
            wp_die(
                __('BLOOM Pattern Recognition System is required for this plugin.', 'aps'),
                'Plugin Dependency Missing',
                array('back_link' => true)
            );
        }
    }

    private static function create_database_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Comparisons table
        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aps_comparisons (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            comparison_uuid varchar(36) NOT NULL,
            comparison_type varchar(32) NOT NULL,
            items_data longtext NOT NULL,
            settings longtext,
            status varchar(20) NOT NULL DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY comparison_uuid (comparison_uuid),
            KEY status (status)
        ) $charset_collate;";

        // Results table
        $sql .= "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aps_results (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            comparison_id bigint(20) NOT NULL,
            result_data longtext NOT NULL,
            match_score float NOT NULL,
            pattern_data longtext,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY comparison_id (comparison_id)
        ) $charset_collate;";

        // Patterns cache table
        $sql .= "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aps_patterns_cache (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            pattern_hash varchar(64) NOT NULL,
            pattern_data longtext NOT NULL,
            cache_expires datetime NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY pattern_hash (pattern_hash)
        ) $charset_collate;";

        // Sync log table
        $sql .= "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aps_sync_log (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            sync_type varchar(32) NOT NULL,
            sync_data longtext NOT NULL,
            status varchar(20) NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY sync_type (sync_type),
            KEY status (status)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    private static function set_default_options() {
        $default_options = array(
            'aps_version' => APS_VERSION,
            'comparison_cache_time' => 3600,
            'min_pattern_confidence' => 0.75,
            'sync_interval' => 300,
            'max_comparison_items' => 10,
            'enable_tensor_cache' => true
        );

        foreach ($default_options as $option => $value) {
            if (get_option($option) === false) {
                add_option($option, $value);
            }
        }
    }

    private static function create_required_directories() {
        $upload_dir = wp_upload_dir();
        $aps_dir = $upload_dir['basedir'] . '/aps-cache';

        if (!file_exists($aps_dir)) {
            wp_mkdir_p($aps_dir);
        }

        // Create .htaccess to protect cache directory
        $htaccess = $aps_dir . '/.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, 'Deny from all');
        }
    }
}