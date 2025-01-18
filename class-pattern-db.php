<?php
class APS_Pattern_DB {
    private $wpdb;
    private $table_name;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_name = $wpdb->prefix . 'aps_patterns';
    }

    public function create_tables() {
        $charset_collate = $this->wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS {$this->table_name} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            pattern_hash varchar(64) NOT NULL,
            pattern_type varchar(32) NOT NULL,
            pattern_data longtext NOT NULL,
            confidence float NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            sync_status varchar(20) DEFAULT 'pending',
            distribution_count int DEFAULT 0,
            last_accessed datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY pattern_hash (pattern_hash),
            KEY pattern_type (pattern_type),
            KEY sync_status (sync_status)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    public function insert_pattern($pattern_data) {
        return $this->wpdb->insert(
            $this->table_name,
            [
                'pattern_hash' => $pattern_data['hash'],
                'pattern_type' => $pattern_data['type'],
                'pattern_data' => json_encode($pattern_data['data']),
                'confidence' => $pattern_data['confidence']
            ],
            ['%s', '%s', '%s', '%f']
        );
    }

    public function update_pattern($pattern_hash, $pattern_data) {
        return $this->wpdb->update(
            $this->table_name,
            [
                'pattern_data' => json_encode($pattern_data['data']),
                'confidence' => $pattern_data['confidence'],
                'updated_at' => current_time('mysql')
            ],
            ['pattern_hash' => $pattern_hash],
            ['%s', '%f', '%s'],
            ['%s']
        );
    }

    public function get_pattern($pattern_hash) {
        $pattern = $this->wpdb->get_row(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} WHERE pattern_hash = %s",
                $pattern_hash
            ),
            ARRAY_A
        );

        if ($pattern) {
            $pattern['pattern_data'] = json_decode($pattern['pattern_data'], true);
            $this->update_access_time($pattern_hash);
        }

        return $pattern;
    }

    public function get_patterns_by_type($type, $limit = 100, $offset = 0) {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} 
                 WHERE pattern_type = %s 
                 ORDER BY confidence DESC 
                 LIMIT %d OFFSET %d",
                $type, $limit, $offset
            ),
            ARRAY_A
        );
    }

    public function get_pending_sync_patterns($limit = 50) {
        return $this->wpdb->get_results(
            $this->wpdb->prepare(
                "SELECT * FROM {$this->table_name} 
                 WHERE sync_status = 'pending' 
                 ORDER BY updated_at ASC 
                 LIMIT %d",
                $limit
            ),
            ARRAY_A
        );
    }

    public function update_sync_status($pattern_hash, $status) {
        return $this->wpdb->update(
            $this->table_name,
            ['sync_status' => $status],
            ['pattern_hash' => $pattern_hash],
            ['%s'],
            ['%s']
        );
    }

    public function increment_distribution($pattern_hash) {
        return $this->wpdb->query(
            $this->wpdb->prepare(
                "UPDATE {$this->table_name} 
                 SET distribution_count = distribution_count + 1 
                 WHERE pattern_hash = %s",
                $pattern_hash
            )
        );
    }

    public function delete_pattern($pattern_hash) {
        return $this->wpdb->delete(
            $this->table_name,
            ['pattern_hash' => $pattern_hash],
            ['%s']
        );
    }

    public function cleanup_old_patterns($days = 30) {
        return $this->wpdb->query(
            $this->wpdb->prepare(
                "DELETE FROM {$this->table_name} 
                 WHERE last_accessed < DATE_SUB(NOW(), INTERVAL %d DAY)",
                $days
            )
        );
    }

    private function update_access_time($pattern_hash) {
        $this->wpdb->update(
            $this->table_name,
            ['last_accessed' => current_time('mysql')],
            ['pattern_hash' => $pattern_hash],
            ['%s'],
            ['%s']
        );
    }

    public function get_pattern_stats() {
        return [
            'total' => $this->wpdb->get_var("SELECT COUNT(*) FROM {$this->table_name}"),
            'by_type' => $this->wpdb->get_results(
                "SELECT pattern_type, COUNT(*) as count 
                 FROM {$this->table_name} 
                 GROUP BY pattern_type",
                ARRAY_A
            ),
            'avg_confidence' => $this->wpdb->get_var(
                "SELECT AVG(confidence) FROM {$this->table_name}"
            )
        ];
    }
}
