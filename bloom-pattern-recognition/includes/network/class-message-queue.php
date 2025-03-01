<?php
/**
 * Handles inter-site communication and message queuing
 */
class BLOOM_Message_Queue {
    private $table = 'bloom_message_queue';
    private $db;
    private $batch_size = 100;
    
    public function __construct() {
        global $wpdb;
        $this->db = $wpdb;
        $this->table = $wpdb->prefix . $this->table;
        
        add_action('bloom_process_queue', [$this, 'process_pending_messages']);
    }

    public function enqueue_message($message, $target_sites = []) {
        if (empty($target_sites)) {
            $target_sites = $this->get_all_sites();
        }

        foreach ($target_sites as $site_id) {
            $this->db->insert(
                $this->table,
                [
                    'message_id' => wp_generate_uuid4(),
                    'source_site' => get_current_blog_id(),
                    'target_site' => $site_id,
                    'message_type' => $message['type'],
                    'message_data' => json_encode($message['data']),
                    'priority' => $message['priority'] ?? 1,
                    'status' => 'pending',
                    'created_at' => current_time('mysql')
                ]
            );
        }
    }

    public function process_pending_messages() {
        $messages = $this->get_pending_messages();
        
        foreach ($messages as $message) {
            try {
                $this->process_message($message);
                $this->mark_message_processed($message->message_id);
            } catch (Exception $e) {
                $this->handle_message_error($message, $e);
            }
        }
    }

    private function get_pending_messages() {
        return $this->db->get_results(
            $this->db->prepare(
                "SELECT * FROM {$this->table} 
                 WHERE status = 'pending' 
                 AND target_site = %d
                 ORDER BY priority DESC, created_at ASC 
                 LIMIT %d",
                get_current_blog_id(),
                $this->batch_size
            )
        );
    }

    private function process_message($message) {
        $handler = $this->get_message_handler($message->message_type);
        if ($handler) {
            call_user_func($handler, json_decode($message->message_data, true));
        }
    }

    private function get_message_handler($type) {
        $handlers = [
            'pattern_sync' => [$this, 'handle_pattern_sync'],
            'network_update' => [$this, 'handle_network_update'],
            'status_update' => [$this, 'handle_status_update']
        ];
        
        return $handlers[$type] ?? null;
    }

    public function create_table() {
        $charset_collate = $this->db->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS {$this->table} (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            message_id varchar(36) NOT NULL,
            source_site bigint(20) NOT NULL,
            target_site bigint(20) NOT NULL,
            message_type varchar(50) NOT NULL,
            message_data longtext NOT NULL,
            priority int NOT NULL DEFAULT 1,
            status varchar(20) NOT NULL DEFAULT 'pending',
            attempts int NOT NULL DEFAULT 0,
            error_log text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            processed_at datetime DEFAULT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY message_id (message_id),
            KEY status_priority (status, priority),
            KEY target_site (target_site)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
}