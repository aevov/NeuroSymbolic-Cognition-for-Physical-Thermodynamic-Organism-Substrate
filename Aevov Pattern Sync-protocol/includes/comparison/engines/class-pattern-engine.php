<?php
/**
 * Pattern matching and comparison engine
 * 
 * @package APS
 * @subpackage Comparison\Engines
 */

namespace APS\Comparison\Engines;

use APS\Storage\PatternDB;
use APS\Integration\BloomIntegration;
use APS\Monitoring\AlertManager;

class PatternEngine {
    private $pattern_db;
    private $bloom_integration;
    private $alert_manager;
    private $cache;

    public function __construct() {
        $this->pattern_db = new PatternDB();
        $this->bloom_integration = new BloomIntegration();
        $this->alert_manager = new AlertManager();
        $this->cache = new \APS\Storage\Cache();
    }

    public function compare($items) {
        $patterns = $this->extract_patterns($items);
        $comparison_matrix = $this->build_comparison_matrix($patterns);
        
        return [
            'type' => 'pattern',
            'matrix' => $comparison_matrix,
            'score' => $this->calculate_overall_score($comparison_matrix),
            'matches' => $this->identify_pattern_matches($comparison_matrix)
        ];
    }

    private function extract_patterns($items) {
        $patterns = [];
        
        foreach ($items as $item) {
            $cache_key = 'pattern_' . md5(serialize($item));
            
            if ($cached = $this->cache->get($cache_key)) {
                $patterns[] = $cached;
                continue;
            }

            $extracted = $this->bloom_integration->analyze_pattern($item);
            $this->cache->set($cache_key, $extracted);
            $patterns[] = $extracted;
        }

        return $patterns;
    }

    private function build_comparison_matrix($patterns) {
        $matrix = [];
        $count = count($patterns);

        for ($i = 0; $i < $count; $i++) {
            for ($j = 0; $j < $count; $j++) {
                if ($i == $j) {
                    $matrix[$i][$j] = 1.0;
                    continue;
                }
                $matrix[$i][$j] = $this->compare_pattern_pair(
                    $patterns[$i],
                    $patterns[$j]
                );
            }
        }

        return $matrix;
    }

    private function compare_pattern_pair($pattern1, $pattern2) {
        $similarities = [];

        foreach ($pattern1['features'] as $p1) {
            $best_match = 0;
            foreach ($pattern2['features'] as $p2) {
                $similarity = $this->calculate_feature_similarity($p1, $p2);
                $best_match = max($best_match, $similarity);
            }
            $similarities[] = $best_match;
        }

        return array_sum($similarities) / count($similarities);
    }

    private function calculate_feature_similarity($f1, $f2) {
        $features_match = $this->compare_features($f1['features'], $f2['features']);
        $structure_match = $this->compare_structure($f1['structure'], $f2['structure']);
        $confidence_match = min($f1['confidence'], $f2['confidence']);

        return ($features_match * 0.4 + 
                $structure_match * 0.4 + 
                $confidence_match * 0.2);
    }

    private function identify_pattern_matches($matrix) {
        $matches = [];
        $threshold = get_option('aps_pattern_match_threshold', 0.75);

        for ($i = 0; $i < count($matrix); $i++) {
            for ($j = $i + 1; $j < count($matrix[$i]); $j++) {
                if ($matrix[$i][$j] >= $threshold) {
                    $matches[] = [
                        'pair' => [$i, $j],
                        'score' => $matrix[$i][$j]
                    ];
                }
            }
        }

        return $matches;
    }

    private function calculate_overall_score($matrix) {
        $n = count($matrix);
        $sum = 0;
        $count = 0;
        
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $sum += $matrix[$i][$j];
                $count++;
            }
        }
        
        return $count > 0 ? $sum / $count : 0;
    }
}