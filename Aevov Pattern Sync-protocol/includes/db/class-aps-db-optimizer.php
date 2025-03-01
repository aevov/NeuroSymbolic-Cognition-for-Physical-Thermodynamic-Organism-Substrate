<?php
/**
 * Database optimization and maintenance
 * 
 * @package APS
 * @subpackage DB
 */

namespace APS\DB;

class DBOptimizer {
    public function optimize_tables() {
        global $wpdb;
        
        $tables = [
            $wpdb->prefix . 'aps_patterns',
            $wpdb->prefix . 'aps_queue',
            $wpdb->prefix . 'aps_metrics',
            $wpdb->prefix . 'aps_alerts',
            $wpdb->prefix . 'aps_sync_log',
            $wpdb->prefix . 'aps_network_state'
        ];
        
        foreach ($tables as $table) {
            $wpdb->query("OPTIMIZE TABLE $table");
        }
    }

    public function cleanup_data($days = 30) {
        global $wpdb;
        
        // Clean up old patterns
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}aps_patterns
             WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        
        // Clean up processed queue jobs
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}aps_queue
             WHERE status = 'completed'
             AND completed_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        
        // Clean up old metrics
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}aps_metrics
             WHERE timestamp < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        
        // Clean up old alerts
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}aps_alerts
             WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
        
        // Clean up old sync logs
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}aps_sync_log
             WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
    }
}