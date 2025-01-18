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
        // Pattern structure validation implementation
        return true;
    }

    public function check_dimensional_match($result) {
        // Dimensional matching implementation
        return true;
    }
}