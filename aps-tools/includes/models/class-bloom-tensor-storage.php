<?php
namespace APSTools\Models;

class BloomTensorStorage {
    private static $instance = null;
    private $storage_type = 'cdn';
    private $db_table_name = 'aps_bloom_tensors';
    private $tensor_data_table = 'aps_tensor_data';
    private $cdn_base_url = 'https://quic.cloud';
    private $uploads_dir;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->uploads_dir = wp_upload_dir()['basedir'] . '/bloom-chunks';
        if ($this->storage_type === 'database') {
            $this->setup_database_storage();
        } elseif ($this->storage_type === 'cdn') {
            $this->setup_cdn_storage();
        }
        add_action('admin_notices', [$this, 'render_batch_process_button']);
        add_action('wp_ajax_batch_process_tensor_data', [$this, 'handle_batch_process']);
        add_action('manage_bloom_chunk_posts_columns', [$this, 'add_chunk_columns']);
        add_action('manage_bloom_chunk_posts_custom_column', [$this, 'render_chunk_columns'], 10, 2);
    }

    private function setup_database_storage() {
        global $wpdb;
        $this->db_table_name = $wpdb->prefix . $this->db_table_name;
        $this->tensor_data_table = $wpdb->prefix . $this->tensor_data_table;
        $this->create_database_tables();
    }

    private function setup_cdn_storage() {}

    private function create_database_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $sql1 = "CREATE TABLE IF NOT EXISTS {$this->db_table_name} (id bigint(20) unsigned NOT NULL AUTO_INCREMENT, chunk_id bigint(20) unsigned NOT NULL, tensor_data_url VARCHAR(255) NOT NULL, PRIMARY KEY (id), UNIQUE KEY chunk_id (chunk_id)) $charset_collate;";
        $sql2 = "CREATE TABLE IF NOT EXISTS {$this->tensor_data_table} (id bigint(20) unsigned NOT NULL AUTO_INCREMENT, chunk_id bigint(20) unsigned NOT NULL, tensor_data longtext NOT NULL, tensor_shape varchar(255), tensor_type varchar(50), processed_at datetime DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id), UNIQUE KEY chunk_id (chunk_id)) $charset_collate;";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql1);
        dbDelta($sql2);
    }

    public function render_batch_process_button() {
        $screen = get_current_screen();
        if ($screen->post_type !== 'bloom_chunk') return;
        $unprocessed = $this->count_unprocessed_chunks();
        if ($unprocessed === 0) return;
        echo '<div class="notice notice-info"><p>' . sprintf(__('Found %d unprocessed tensor chunks.', 'aps-tools'), $unprocessed) . '<button id="process-tensors" class="button button-primary">' . __('Process All Chunks', 'aps-tools') . '</button></p></div><script>jQuery(document).ready(function($) {$("#process-tensors").on("click", function() {var $btn = $(this);$btn.prop("disabled", true).text("Processing...");$.ajax({url: ajaxurl,type: "POST",data: {action: "batch_process_tensor_data",nonce: "' . wp_create_nonce("process_tensors") . '"},success: function(response) {if (response.success) {location.reload();} else {alert("Error processing chunks: " + response.data.message);$btn.prop("disabled", false).text("Process All Chunks");}}});});});</script>';
    }

    public function handle_batch_process() {
        check_ajax_referer('process_tensors', 'nonce');
        $processed = 0;
        $errors = [];
        $chunks = get_posts(['post_type' => 'bloom_chunk', 'posts_per_page' => -1, 'fields' => 'ids']);
        foreach ($chunks as $chunk_id) {
            $file_path = get_post_meta($chunk_id, '_chunk_file', true);
            if (!$file_path || !file_exists($file_path)) continue;
            try {
                if ($this->store_tensor_data($chunk_id, $file_path)) {
                    $processed++;
                }
            } catch (\Exception $e) {
                $errors[] = "Chunk {$chunk_id}: " . $e->getMessage();
            }
        }
        wp_send_json_success(['processed' => $processed, 'errors' => $errors]);
    }

    private function count_unprocessed_chunks() {
        global $wpdb;
        return $wpdb->get_var("SELECT COUNT(p.ID) FROM {$wpdb->posts} p LEFT JOIN {$this->tensor_data_table} t ON p.ID = t.chunk_id WHERE p.post_type = 'bloom_chunk' AND t.id IS NULL");
    }

    public function store_tensor_data($chunk_id, $file_path) {
        $content = file_get_contents($file_path);
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON data');
        }
        global $wpdb;
        $wpdb->replace($this->tensor_data_table, ['chunk_id' => $chunk_id, 'tensor_data' => $content, 'tensor_shape' => isset($data['shape']) ? json_encode($data['shape']) : null, 'tensor_type' => isset($data['dtype']) ? $data['dtype'] : null], ['%d', '%s', '%s', '%s']);
        if ($this->storage_type === 'cdn') {
            return $this->store_tensor_data_on_cdn($chunk_id, $data);
        }
        return true;
    }

    private function store_tensor_data_on_cdn($chunk_id, $tensor_data) {
        $this->save_tensor_data_to_cdn($chunk_id, $tensor_data);
        return $this->update_cdn_url($chunk_id, $this->cdn_base_url . $chunk_id . '.json');
    }

    private function save_tensor_data_to_cdn($chunk_id, $tensor_data) {
        $file_path = $this->cdn_base_url . $chunk_id . '.json';
        file_put_contents($file_path, wp_json_encode($tensor_data));
        if (class_exists('LiteSpeed\Purge')) {
            \LiteSpeed\Purge::purge_url($file_path);
        }
    }

    private function update_cdn_url($chunk_id, $url) {
        global $wpdb;
        return $wpdb->replace($this->db_table_name, ['chunk_id' => $chunk_id, 'tensor_data_url' => $url], ['%d', '%s']);
    }

    public function get_tensor_data($chunk_id) {
        global $wpdb;
        if ($this->storage_type === 'database') {
            return $wpdb->get_var($wpdb->prepare("SELECT tensor_data FROM {$this->tensor_data_table} WHERE chunk_id = %d", $chunk_id));
        } elseif ($this->storage_type === 'cdn') {
            $result = $wpdb->get_row($wpdb->prepare("SELECT tensor_data_url FROM {$this->db_table_name} WHERE chunk_id = %d", $chunk_id), ARRAY_A);
            return $result ? file_get_contents($result['tensor_data_url']) : false;
        }
        return false;
    }

    public function get_all_stored_chunks() {
        global $wpdb;
        return $wpdb->get_results("SELECT c.chunk_id, c.tensor_data_url, t.tensor_shape, t.tensor_type FROM {$this->db_table_name} c LEFT JOIN {$this->tensor_data_table} t ON c.chunk_id = t.chunk_id", ARRAY_A);
    }

    public function add_chunk_columns($columns) {
        $columns['chunk_data'] = __('Pattern Data', 'aps-tools');
        return $columns;
    }

    public function render_chunk_columns($column, $post_id) {
        if ($column === 'chunk_data') {
            $data = $this->get_tensor_data($post_id);
            if ($data) {
                $json = json_decode($data, true);
                echo '<pre style="max-height:100px;overflow:auto;">' . esc_html(json_encode($json, JSON_PRETTY_PRINT)) . '</pre>';
            }
        }
    }
}

add_action('plugins_loaded', function() {
    BloomTensorStorage::instance();
});