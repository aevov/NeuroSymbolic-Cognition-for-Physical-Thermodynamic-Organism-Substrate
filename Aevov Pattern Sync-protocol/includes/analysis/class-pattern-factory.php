<?php
// In includes/factory/class-pattern-factory.php
namespace APS\Factory;

use APS\Analysis\PatternAnalyzer;
use APS\Analysis\SymbolicPatternAnalyzer;

class PatternFactory {
    private $pattern_analyzer;
    private $symbolic_analyzer;
    
    public function __construct() {
        $this->pattern_analyzer = new PatternAnalyzer();
        $this->symbolic_analyzer = new SymbolicPatternAnalyzer();
    }
    
    public function create_pattern($data, $type = null) {
        // If type is explicitly specified, use that
        if ($type === 'symbolic') {
            return $this->symbolic_analyzer->analyze_pattern($data);
        }
        
        // Otherwise, try to determine the best pattern type based on data
        if ($this->is_symbolic_data($data)) {
            return $this->symbolic_analyzer->analyze_pattern($data);
        }
        
        // Default to standard pattern analysis
        return $this->pattern_analyzer->analyze_pattern($data);
    }
    
    private function is_symbolic_data($data) {
        // Determine if data is better represented as a symbolic pattern
        // This could check for structured data with meaningful keys, etc.
        if (is_array($data) && !$this->is_numeric_array($data)) {
            return true;
        }
        
        return false;
    }
    
    private function is_numeric_array($array) {
        if (!is_array($array)) {
            return false;
        }
        
        // Check if array keys are sequential integers
        return array_keys($array) === range(0, count($array) - 1);
    }
}