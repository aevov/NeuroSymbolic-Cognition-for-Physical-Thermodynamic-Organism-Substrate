<?php
/**
 * Centralized logging system for the APS plugin
 * 
 * @package APS
 * @subpackage Core
 */

namespace APS\Core;

class Logger {
    private $log_table = 'aps_logs';

    public function __construct() {
        $this->init_log_table();
    }

    private function init_log_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}{$this->log_table} (
            id BIGINT(20) NOT NULL AUTO_INCREMENT,
            log_type VARCHAR(50) NOT NULL,
            log_level VARCHAR(10) NOT NULL,
            log_message TEXT NOT NULL,
            log_context TEXT,
            site_id BIGINT(20) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY log_type (log_type),
            KEY site_id (site_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function log($message, $type = 'general', $level = 'info', $context = []) {
        global $wpdb;

        $data = [
            'log_type' => $type,
            'log_level' => $level,
            'log_message' => $message,
            'log_context' => json_encode($context),
            'site_id' => get_current_blog_id()
        ];

        $wpdb->insert($wpdb->prefix . $this->log_table, $data);
    }

    public function get_logs($type = null, $level = null, $site_id = null, $limit = 50, $offset = 0) {
        global $wpdb;

        $where_clauses = [];
        $query_params = [];

        if ($type) {
            $where_clauses[] = 'log_type = %s';
            $query_params[] = $type;
        }

        if ($level) {
            $where_clauses[] = 'log_level = %s';
            $query_params[] = $level;
        }

        if ($site_id) {
            $where_clauses[] = 'site_id = %d';
            $query_params[] = $site_id;
        }

        $query = "SELECT * FROM {$wpdb->prefix}{$this->log_table}";
        if (!empty($where_clauses)) {
            $query .= ' WHERE ' . implode(' AND ', $where_clauses);
        }
        $query .= " ORDER BY created_at DESC LIMIT %d OFFSET %d";
        $query_params = array_merge($query_params, [$limit, $offset]);

        return $wpdb->get_results($wpdb->prepare($query, $query_params), ARRAY_A);
    }

    public function cleanup_logs($days = 30) {
        global $wpdb;
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}{$this->log_table} 
             WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
    }
}