namespace APS\Pattern;

class ChunkProcessor {
    public function process_chunks($chunk_ids) {
        $chunks_data = [];
        foreach ($chunk_ids as $chunk_id) {
            $chunk = get_post($chunk_id);
            if ($chunk && $chunk->post_type === 'bloom_chunk') {
                $tensor_data = $this->get_tensor_data($chunk_id);
                if ($tensor_data) {
                    $chunks_data[] = [
                        'id' => $chunk_id,
                        'tensor_name' => get_post_meta($chunk_id, '_tensor_name', true),
                        'tensor_data' => $tensor_data,
                        'shape' => $this->parse_shape(get_post_meta($chunk_id, '_tensor_shape', true)),
                        'dtype' => get_post_meta($chunk_id, '_tensor_dtype', true)
                    ];
                }
            }
        }
        return $chunks_data;
    }

    private function get_tensor_data($chunk_id) {
        $file_url = get_post_meta($chunk_id, '_chunk_file', true);
        if (!$file_url) return null;

        $json_data = file_get_contents($file_url);
        return json_decode($json_data, true);
    }

    private function parse_shape($shape_string) {
        if (empty($shape_string)) return [];
        return array_map('intval', explode(',', $shape_string));
    }
}