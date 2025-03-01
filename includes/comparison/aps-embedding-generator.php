<?php
namespace APS\Analysis;

class APS_Embedding_Generator {
    private $cache;
    private $pattern_analyzer;
    
    public function __construct() {
        $this->cache = new APS_Cache();
        $this->pattern_analyzer = new PatternAnalyzer();
        $this->bloom_integration = new APS_BLOOM_Integration();
    }

    /**
     * Generate embeddings from input data
     */
    public function generate_embeddings($data, $options = []) {
        $cache_key = 'embedding_' . md5(serialize($data));
        
        if ($cached = $this->cache->get($cache_key)) {
            return $cached;
        }

        $embedding_type = $options['type'] ?? 'default';
        
        switch($embedding_type) {
            case 'text':
                $embedding = $this->generate_text_embedding($data);
                break;
            case 'image':
                $embedding = $this->generate_image_embedding($data);
                break;
            case 'tensor':
                $embedding = $this->generate_tensor_embedding($data);
                break;
            default:
                $features = $this->pattern_analyzer->extract_features($data);
                $embedding = $features['vector'];
        }

        $this->cache->set($cache_key, $embedding);
        return $embedding;
    }

        /**
     * Generate text embeddings using BLOOM integration
     */
    private function generate_text_embedding($text) {
        try {
            if (!$this->bloom_integration->is_available()) {
                throw new \Exception('BLOOM integration not available');
            }
            
            $response = $this->bloom_integration->analyze_pattern([
                'type' => 'text_embedding',
                'content' => $text,
                'metadata' => [
                    'source' => 'aps',
                    'embedding_type' => 'text',
                    'dimensions' => 768
                ]
            ]);
            
            if (!empty($response['features']['vector'])) {
                return $response['features']['vector'];
            }
            
            throw new \Exception('Empty embedding returned from BLOOM');
        } catch (\Exception $e) {
            error_log('BLOOM text embedding generation failed: ' . $e->getMessage());
            $features = $this->pattern_analyzer->extract_features($text);
            return $features['vector'];
        }
    }

    /**
     * Generate image embeddings using BLOOM integration
     */
    private function generate_image_embedding($image_data) {
        try {
            if (!$this->bloom_integration->is_available()) {
                throw new \Exception('BLOOM integration not available');
            }
            
            $response = $this->bloom_integration->analyze_pattern([
                'type' => 'image_embedding',
                'content' => $image_data,
                'metadata' => [
                    'source' => 'aps',
                    'embedding_type' => 'image',
                    'dimensions' => 768
                ]
            ]);
            
            if (!empty($response['features']['vector'])) {
                return $response['features']['vector'];
            }
            
            throw new \Exception('Empty embedding returned from BLOOM');
        } catch (\Exception $e) {
            error_log('BLOOM image embedding generation failed: ' . $e->getMessage());
            $features = $this->pattern_analyzer->extract_features($image_data);
            return $features['vector'];
        }
    }

    /**
     * Generate tensor embeddings by flattening and normalizing
     */
    private function generate_tensor_embedding($tensor) {
        $flattened = $this->flatten_tensor($tensor);
        return $this->normalize_vector($flattened);
    }

    /**
     * Normalize vector to unit length
     */
    private function normalize_vector($vector) {
        $magnitude = sqrt(array_sum(array_map(function($x) {
            return $x * $x;
        }, $vector)));

        if ($magnitude == 0) {
            return array_fill(0, count($vector), 0);
        }

        return array_map(function($x) use ($magnitude) {
            return $x / $magnitude;
        }, $vector);
    }

    /**
     * Flatten a tensor into a 1D vector
     */
    private function flatten_tensor($tensor) {
        $flattened = [];
        $stack = [$tensor];
    
        while (!empty($stack)) {
            $current = array_pop($stack);
    
            if (is_array($current)) {
                foreach ($current as $value) { 
                    $stack[] = $value;
                }
            } else {
                $flattened[] = $current;
            }
        }
        return array_reverse($flattened); 
    }    
}