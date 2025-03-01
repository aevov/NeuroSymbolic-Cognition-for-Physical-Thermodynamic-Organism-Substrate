<?php
/**
 * includes/comparison/class-aps-rules.php
 */
class APS_Rules {
    private $rules = [];
    
    public function __construct() {
        $this->register_default_rules();
    }

    private function register_default_rules() {
        $this->add_rule('confidence_threshold', [$this, 'check_confidence_threshold']);
        $this->add_rule('minimum_similarity', [$this, 'check_minimum_similarity']);
        $this->add_rule('pattern_validity', [$this, 'validate_pattern_structure']);
        $this->add_rule('dimensional_match', [$this, 'check_dimensional_match']);
    }

    public function add_rule($name, $callback) {
        $this->rules[$name] = $callback;
    }

    public function validate_comparison_result($result) {
        foreach ($this->rules as $name => $rule) {
            if (!call_user_func($rule, $result)) {
                throw new Exception("Comparison failed rule: {$name}");
            }
        }
        return $result;
    }

    public function check_confidence_threshold($result) {
        $threshold = get_option('aps_confidence_threshold', 0.75);
        return $result['score'] >= $threshold;
    }

    public function check_minimum_similarity($result) {
        $threshold = get_option('aps_similarity_threshold', 0.6);
        return $result['similarity'] >= $threshold;
    }

    public function validate_pattern_structure($result) {
        if ($this->is_tensor($result)) {
            if ($this->is_neural_pattern($result)) {
                return true;
            }
            if ($this->is_symbolic_pattern($result)) {
                return true;
            }
        }
        return false;
    }
    
    public function is_tensor($result) {
        // Check for tensor structure
        return isset($result['tensor_name']) && 
            isset($result['tensor_data']) && 
            isset($result['shape']) &&
            isset($result['dtype']);
    }

    public function is_symbolic_pattern($result) {
        // Check for symbolic pattern structure
        if (isset($result['type']) && $result['type'] === 'symbolic_pattern') {
            return true;
        }
        return false;
    }
    
    public function is_neural_pattern($result) {
        // Check for neural pattern structure
        if (isset($result['tensor_data']['features']) && is_array($result['tensor_data']['features'])) {
            // For neural patterns, validate that 'features' is an array of neural attributes
            $features = $result['tensor_data']['features'];
            if (count($features) > 0 && is_numeric($features[0])) {
                return true;
            }
        }
        return false;
    }

    public function check_dimensional_match($pattern1, $pattern2) {
        // Check if both patterns are tensors
        if ($this->is_tensor($pattern1) && $this->is_tensor($pattern2)) {
            // Check if the tensors have the same shape
            return $pattern1['shape'] === $pattern2['shape'];
        }
        return false;
    }
}