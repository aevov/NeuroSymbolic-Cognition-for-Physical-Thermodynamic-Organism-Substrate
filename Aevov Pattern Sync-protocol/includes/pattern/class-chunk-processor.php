<?php

namespace APS\Pattern;

class ChunkProcessor {
    private $aps_tools;
    private $batch_size;

    public function __construct() {
        $this->aps_tools = APSTools::instance();
        $this->batch_size = $batch_size;
    }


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

    private function split_tensor($tensor, $num_splits = null) {
        // Handle different input types
        $tensor_array = is_array($tensor) ? $tensor : (array)$tensor;
        
        // Get the actual data to split
        $data_to_split = $this->extract_tensor_data($tensor_array);
        if (empty($data_to_split)) {
            return [];
        }

        $size = count($data_to_split);
        if (!$num_splits) {
            $num_splits = max(1, intdiv($size, $this->batch_size));
        }

        if ($num_splits > $size) {
            throw new \InvalidArgumentException("Number of splits cannot exceed size of tensor");
        }

        $split_size = floor($size / $num_splits);
        $remainder = $size % $num_splits;
        
        $chunks = [];
        $start = 0;

        for ($i = 0; $i < $num_splits; $i++) {
            // Add one extra element to early chunks if there's a remainder
            $extra = ($i < $remainder) ? 1 : 0;
            $end = $start + $split_size + $extra;
            
            // Create chunk data
            $chunk_data = [
                'chunk_index' => $i,
                'total_chunks' => $num_splits,
                'values' => array_slice($data_to_split, $start, $end - $start),
                'metadata' => $this->extract_tensor_metadata($tensor_array)
            ];
            
            // Store the chunk and collect the ID
            $chunk_id = $this->aps_tools->store_chunk($chunk_data);
            if ($chunk_id) {
                $chunks[] = $chunk_id;
            }
            
            $start = $end;
        }

        return $chunks;
    }

    private function extract_tensor_data($tensor) {
        if (isset($tensor['values'])) {
            return $tensor['values'];
        }
        if (isset($tensor['data'])) {
            return $tensor['data'];
        }
        if (isset($tensor['tensor'])) {
            return $tensor['tensor'];
        }
        // If the tensor is a flat array
        if (is_array($tensor) && !isset($tensor['shape']) && !isset($tensor['dtype'])) {
            return $tensor;
        }
        
        return [];
    }

    private function extract_tensor_metadata($tensor) {
        $metadata = [];

        if (isset($tensor['shape'])) {
            $metadata['shape'] = $tensor['shape'];
        }
        if (isset($tensor['dtype'])) {
            $metadata['dtype'] = $tensor['dtype'];
        }
        if (isset($tensor['dimensions'])) {
            $metadata['dimensions'] = $tensor['dimensions'];
        }
        
        return $metadata;
    }
}