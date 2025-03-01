<?php
/**
 * Data model for detected patterns
 */
class BLOOM_Pattern_Model {
    private $table = 'bloom_patterns';
    private $db;
    
    public function __construct() {
        global $wpdb;
        $this->db = $wpdb;
        $this->table = $wpdb->prefix . $this->table;
    }

    public function store_pattern($pattern_data) {
        $data = [
            'pattern_hash' => $this->generate_pattern_hash($pattern_data),
            'pattern_type' => $pattern_data['type'],
            'tensor_sku' => $pattern_data['tensor_sku'],
            'pattern_data' => json_encode($pattern_data['features']),
            'confidence' => $pattern_data['confidence'],
            'site_count' => 1,
            'process_count' => 0,
            'status' => 'active',
            'created_at' => current_time('mysql')
        ];

        return $this->db->insert($this->table, $data);
    }

    private function generate_pattern_hash($pattern_data) {
        return hash('sha256', json_encode([
            $pattern_data['type'],
            $pattern_data['features'],
            $pattern_data['tensor_sku']
        ]));
    }

    public function find_similar_patterns($features, $threshold = 0.85) {
        $patterns = $this->db->get_results(
            $this->db->prepare(
                "SELECT * FROM {$this->table} 
                 WHERE pattern_type = %s 
                 AND status = 'active'",
                $features['type']
            ),
            ARRAY_A
        );

        return array_filter($patterns, function($pattern) use ($features, $threshold) {
            return $this->calculate_similarity(
                $features,
                json_decode($pattern['pattern_data'], true)
            ) >= $threshold;
        });
    }

    public function create_table() {
        $charset_collate = $this->db->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            pattern_hash varchar(64) NOT NULL,
            pattern_type varchar(32) NOT NULL,
            tensor_sku varchar(64) NOT NULL,
            pattern_data longtext NOT NULL,
            confidence float NOT NULL,
            site_count int NOT NULL DEFAULT 1,
            process_count bigint(20) NOT NULL DEFAULT 0,
            last_match_at datetime DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY pattern_hash (pattern_hash),
            KEY tensor_sku (tensor_sku),
            KEY status (status)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}