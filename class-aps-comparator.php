<?php
/**
 * includes/comparison/class-aps-comparator.php
 */
class APS_Comparator {
    private $pattern_engine;
    private $tensor_engine;
    private $hybrid_engine;
    private $rules;
    private $filters;
    private $bloom_integration;
    
    public function __construct() {
        $this->pattern_engine = new APS_Pattern_Engine();
        $this->tensor_engine = new APS_Tensor_Engine();
        $this->hybrid_engine = new APS_Hybrid_Engine();
        $this->rules = new APS_Rules();
        $this->filters = new APS_Filters();
        $this->bloom_integration = new APS_BLOOM_Integration();
    }

    public function compare_patterns($items, $options = []) {
        try {
            // Validate and prepare items for comparison
            $prepared_items = $this->prepare_comparison_items($items);
            
            // Select appropriate comparison engine
            $engine = $this->select_comparison_engine($prepared_items, $options);
            
            // Apply pre-comparison filters
            $filtered_items = $this->filters->apply_pre_comparison_filters($prepared_items);
            
            // Execute comparison
            $comparison_result = $engine->compare($filtered_items, $options);
            
            // Apply post-comparison rules
            $validated_result = $this->rules->validate_comparison_result($comparison_result);
            
            // Store results
            $stored_result = $this->store_comparison_result($validated_result);
            
            return $stored_result;

        } catch (Exception $e) {
            $this->log_comparison_error($e, $items);
            throw $e;
        }
    }

    private function prepare_comparison_items($items) {
        $prepared = [];
        
        foreach ($items as $item) {
            if (is_array($item)) {
                $prepared[] = $this->validate_and_prepare_item($item);
            } elseif (is_string($item)) {
                $prepared[] = $this->load_item_by_identifier($item);
            }
        }

        return $prepared;
    }

    private function select_comparison_engine($items, $options) {
        $engine_type = $options['engine'] ?? 'auto';
        
        if ($engine_type === 'auto') {
            return $this->auto_select_engine($items);
        }

        switch ($engine_type) {
            case 'pattern':
                return $this->pattern_engine;
            case 'tensor':
                return $this->tensor_engine;
            case 'hybrid':
                return $this->hybrid_engine;
            default:
                throw new Exception("Unknown engine type: {$engine_type}");
        }
    }

    private function auto_select_engine($items) {
        $has_tensors = false;
        $has_patterns = false;

        foreach ($items as $item) {
            if ($this->is_tensor_data($item)) {
                $has_tensors = true;
            }
            if ($this->is_pattern_data($item)) {
                $has_patterns = true;
            }
        }

        if ($has_tensors && $has_patterns) {
            return $this->hybrid_engine;
        } elseif ($has_tensors) {
            return $this->tensor_engine;
        }
        return $this->pattern_engine;
    }

    public function store_comparison_result($result) {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'aps_comparisons',
            [
                'comparison_uuid' => wp_generate_uuid4(),
                'comparison_type' => $result['type'],
                'items_data' => json_encode($result['items']),
                'settings' => json_encode($result['settings']),
                'status' => 'completed'
            ]
        );

        $comparison_id = $wpdb->insert_id;

        $wpdb->insert(
            $wpdb->prefix . 'aps_results',
            [
                'comparison_id' => $comparison_id,
                'result_data' => json_encode($result['results']),
                'match_score' => $result['score'],
                'pattern_data' => json_encode($result['patterns'])
            ]
        );

        return [
            'id' => $comparison_id,
            'uuid' => $result['uuid'],
            'score' => $result['score'],
            'timestamp' => current_time('mysql')
        ];
    }

    private function log_comparison_error(Exception $e, $context) {
        global $wpdb;
        
        $wpdb->insert(
            $wpdb->prefix . 'aps_sync_log',
            [
                'sync_type' => 'comparison_error',
                'sync_data' => json_encode([
                    'error' => $e->getMessage(),
                    'context' => $context
                ]),
                'status' => 'error'
            ]
        );
    }
}
