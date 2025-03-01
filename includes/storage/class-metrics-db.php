<?php
class APS_Metrics_DB {
    private $wpdb;
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'aps_metrics';
    }

    public function create_tables() {
        $charset_collate = $this->wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            metric_type varchar(32) NOT NULL,
            metric_name varchar(64) NOT NULL,
            metric_value float NOT NULL,
            dimensions text DEFAULT NULL,
            site_id bigint(20) NOT NULL,
            processor_id varchar(36) DEFAULT NULL,
            timestamp datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY metric_type (metric_type),
            KEY metric_name (metric_name),
            KEY site_id (site_id),
            KEY timestamp (timestamp)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function record_metric($type, $name, $value, $dimensions = null, $site_id = null) {
        if (!$site_id) {
            $site_id = get_current_blog_id();
        }

        return $this->wpdb->insert(
            $this->table_name,
            [
                'metric_type' => $type,
                'metric_name' => $name,
                'metric_value' => $value,
                'dimensions' => $dimensions ? json_encode($dimensions) : null,
                'site_id' => $site_id,
                'processor_id' => get_option('aps_processor_id')
            ],
            ['%s', '%s', '%f', '%s', '%d', '%s']
        );
    }

    public function get_metrics_by_type($type, $start_time = null, $end_time = null) {
        $query = "SELECT * FROM {$this->table_name} WHERE metric_type = %s";
        $params = [$type];

        if ($start_time) {
            $query .= " AND timestamp >= %s";
            $params[] = $start_time;
        }
        if ($end_time) {
            $query .= " AND timestamp <= %s";
            $params[] = $end_time;
        }

        $query .= " ORDER BY timestamp DESC";
        return $this->wpdb->get_results($this->wpdb->prepare($query, $params), ARRAY_A);
    }

    public function get_metric_average($type, $name, $interval_minutes = 60) {
        return $this->wpdb->get_var(
            $this->wpdb->prepare(
                "SELECT AVG(metric_value) 
                 FROM {$this->table_name} 
                 WHERE metric_type = %s 
                 AND metric_name = %s 
                 AND timestamp >= DATE_SUB(NOW(), INTERVAL %d MINUTE)",
                $type, $name, $interval_minutes
            )
        );
    }

    public function get_site_metrics($site_id, $types = [], $interval_minutes = 60) {
        $type_condition = !empty($types) ? 
            "AND metric_type IN (" . implode(',', array_fill(0, count($types), '%s')) . ")" : "";
        
        $query = $this->wpdb->prepare(
            "SELECT metric_type, metric_name, AVG(metric_value) as avg_value 
             FROM {$this->table_name} 
             WHERE site_id = %d 
             AND timestamp >= DATE_SUB(NOW(), INTERVAL %d MINUTE) 
             {$type_condition} 
             GROUP BY metric_type, metric_name",
            array_merge([$site_id, $interval_minutes], $types)
        );

        return $this->wpdb->get_results($query, ARRAY_A);
    }

    public function get_network_metrics($interval_minutes = 60) {
        $metrics = [];
        $sites = get_sites(['fields' => 'ids']);

        foreach ($sites as $site_id) {
            $metrics[$site_id] = $this->get_site_metrics($site_id, [], $interval_minutes);
        }

        return $metrics;
    }

    public function get_processor_metrics($processor_id, $interval_minutes = 60) {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT metric_type, metric_name, AVG(metric_value) as avg_value 
                 FROM {$this->table_name} 
                 WHERE processor_id = %s 
                 AND timestamp >= DATE_SUB(NOW(), INTERVAL %d MINUTE) 
                 GROUP BY metric_type, metric_name",
                $processor_id, $interval_minutes
            ),
            ARRAY_A
        );
    }

    public function aggregate_metrics($type, $name, $interval = 'HOUR') {
        $group_by = "DATE_FORMAT(timestamp, ";
        switch (strtoupper($interval)) {
            case 'MINUTE':
                $group_by .= "'%Y-%m-%d %H:%i'";
                break;
            case 'HOUR':
                $group_by .= "'%Y-%m-%d %H:00'";
                break;
            case 'DAY':
                $group_by .= "'%Y-%m-%d'";
                break;
            default:
                $group_by .= "'%Y-%m-%d %H:00'";
        }

        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT {$group_by}) as time_bucket,
                 AVG(metric_value) as avg_value,
                 MIN(metric_value) as min_value,
                 MAX(metric_value) as max_value,
                 COUNT(*) as sample_count
                 FROM {$this->table_name}
                 WHERE metric_type = %s
                 AND metric_name = %s
                 GROUP BY time_bucket
                 ORDER BY time_bucket DESC",
                $type, $name
            ),
            ARRAY_A
        );
    }

    public function cleanup_old_metrics($days = 30) {
        return $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_name} 
                 WHERE timestamp < DATE_SUB(NOW(), INTERVAL %d DAY)",
                $days
            )
        );
    }
}