<?php
/**
 * Collects and stores system metrics
 */
namespace BLOOM\Monitoring;

class BLOOM_Metrics_Collector {
    private $metrics_cache = [];
    private $cache_lifetime = 60;
    
    public function collect_system_metrics() {
        return [
            'cpu_usage' => $this->get_cpu_usage(),
            'memory_usage' => $this->get_memory_usage(),
            'disk_usage' => $this->get_disk_usage(),
            'network_latency' => $this->get_network_latency(),
            'timestamp' => time()
        ];
    }

    public function collect_network_metrics() {
        return [
            'active_sites' => $this->get_active_sites_count(),
            'sync_status' => $this->get_sync_status(),
            'connection_health' => $this->check_network_connections(),
            'timestamp' => time()
        ];
    }

    public function collect_processing_metrics() {
        global $wpdb;
        
        return [
            'queue_size' => $this->get_queue_size(),
            'processing_rate' => $this->calculate_processing_rate(),
            'error_rate' => $this->calculate_error_rate(),
            'timestamp' => time()
        ];
    }

    private function get_memory_usage() {
        $limit = $this->parse_memory_limit(ini_get('memory_limit'));
        $used = memory_get_usage(true);
        
        return [
            'used' => $used,
            'limit' => $limit,
            'percentage' => ($used / $limit) * 100
        ];
    }

    private function parse_memory_limit($limit) {
        $unit = strtolower(substr($limit, -1));
        $value = (int) $limit;
        
        switch ($unit) {
            case 'g': $value *= 1024;
            case 'm': $value *= 1024;
            case 'k': $value *= 1024;
        }
        
        return $value;
    }
}