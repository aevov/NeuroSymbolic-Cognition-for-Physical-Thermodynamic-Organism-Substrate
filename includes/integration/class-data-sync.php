<?php

class APS_Hybrid_Engine {
    private $pattern_engine;
    private $tensor_engine;
    private $symbolic_engine;
    private $cache;
    
    public function __construct() {
        $this->pattern_engine = new APS_Pattern_Engine();
        $this->tensor_engine = new APS_Tensor_Engine();
        $this->symbolic_engine = new APS_Symbolic_Pattern_Engine();
        $this->cache = new APS_Cache();
    }

    // Remove the first compare method and keep only this one
    public function compare($items, $options = []) {
        list($pattern_items, $tensor_items, $symbolic_items) = $this->separate_items($items);
        
        $pattern_results = !empty($pattern_items) ? 
            $this->pattern_engine->compare($pattern_items, $options) : null;
        
        $tensor_results = !empty($tensor_items) ? 
            $this->tensor_engine->compare($tensor_items, $options) : null;
        
        $symbolic_results = !empty($symbolic_items) ?
            $this->symbolic_engine->compare($symbolic_items, $options) : null;
        
        return $this->combine_results(
            $pattern_results,
            $tensor_results,
            $symbolic_results,
            $items,
            $options
        );
    }

    private function separate_items($items) {
        $patterns = [];
        $tensors = [];
        $symbolic_patterns = [];

        foreach ($items as $item) {
            if (isset($item['type']) && $item['type'] === 'symbolic_pattern') {
                $symbolic_patterns[] = $item;
            } else if ($this->is_tensor($item)) {
                $tensors[] = $item;
            } else {
                $patterns[] = $item;
            }
        }

        return [$patterns, $tensors, $symbolic_patterns];
    }

    private function combine_results($pattern_results, $tensor_results, $symbolic_results, $original_items, $options) { 
        $combined_matrix = $this->build_combined_matrix(
            $pattern_results,
            $tensor_results,
            count($original_items)
        );
    
        $structural_analysis = $this->combine_structural_analysis(
            $pattern_results,
            $tensor_results
        );
    
        $embeddings = $this->compute_hybrid_embeddings(
            $pattern_results,
            $tensor_results
        );
    
        $confidence_scores = $this->compute_confidence_scores(
            $combined_matrix,
            $structural_analysis
        );
    
        $combined_results = [
            'type' => 'hybrid',
            'similarity_matrix' => $combined_matrix,
            'structural_analysis' => $structural_analysis,
            'embeddings' => $embeddings,
            'confidence_scores' => $confidence_scores,
            'overall_score' => $this->calculate_overall_score($combined_matrix),
            'pattern_contribution' => $pattern_results ? $this->calculate_contribution($pattern_results) : 0,
            'tensor_contribution' => $tensor_results ? $this->calculate_contribution($tensor_results) : 0
        ];
        
        if ($symbolic_results) {
            $combined_results['symbolic_analysis'] = $symbolic_results;
            
            // Integrate symbolic analysis with other results
            if ($tensor_results || $pattern_results) {
                $combined_results['neuro_symbolic_integration'] = $this->integrate_symbolic_with_neural(
                    $symbolic_results,
                    $tensor_results,
                    $pattern_results
                );
            }
        }
    
        return $combined_results;
    }

    private function build_combined_matrix($pattern_results, $tensor_results, $total_items) {
        $matrix = array_fill(0, $total_items, array_fill(0, $total_items, 0));
        $pattern_indices = [];
        $tensor_indices = [];
        $current_index = 0;

        if ($pattern_results) {
            foreach ($pattern_results['similarity_matrix'] as $i => $row) {
                $pattern_indices[] = $current_index;
                $current_index++;
            }
        }

        if ($tensor_results) {
            foreach ($tensor_results['similarity_matrix'] as $i => $row) {
                $tensor_indices[] = $current_index;
                $current_index++;
            }
        }

        for ($i = 0; $i < $total_items; $i++) {
            for ($j = 0; $j < $total_items; $j++) {
                if ($i === $j) {
                    $matrix[$i][$j] = 1.0;
                    continue;
                }

                $matrix[$i][$j] = $this->determine_similarity(
                    $i, $j,
                    $pattern_results,
                    $tensor_results,
                    $pattern_indices,
                    $tensor_indices
                );
            }
        }

        return $matrix;
    }

    private function determine_similarity($i, $j, $pattern_results, $tensor_results, $pattern_indices, $tensor_indices) {
        $both_patterns = in_array($i, $pattern_indices) && in_array($j, $pattern_indices);
        $both_tensors = in_array($i, $tensor_indices) && in_array($j, $tensor_indices);

        if ($both_patterns) {
            $pi = array_search($i, $pattern_indices);
            $pj = array_search($j, $pattern_indices);
            return $pattern_results['similarity_matrix'][$pi][$pj];
        }

        if ($both_tensors) {
            $ti = array_search($i, $tensor_indices);
            $tj = array_search($j, $tensor_indices);
            return $tensor_results['similarity_matrix'][$ti][$tj];
        }

        return $this->compute_cross_type_similarity(
            $i,
            $j,
            $pattern_results,
            $tensor_results,
            $pattern_indices,
            $tensor_indices
        );
    }

    private function compute_cross_type_similarity($i, $j, $pattern_results, $tensor_results, $pattern_indices, $tensor_indices) {
        $features_i = $this->extract_features($i, $pattern_results, $tensor_results, $pattern_indices, $tensor_indices);
        $features_j = $this->extract_features($j, $pattern_results, $tensor_results, $pattern_indices, $tensor_indices);
        
        $similarity = $this->compute_feature_similarity($features_i, $features_j);
        $structural_similarity = $this->compute_structural_similarity($features_i, $features_j);
        
        return ($similarity * 0.7 + $structural_similarity * 0.3);
    }

    private function extract_features($index, $pattern_results, $tensor_results, $pattern_indices, $tensor_indices) {
        if (in_array($index, $pattern_indices)) {
            $pi = array_search($index, $pattern_indices);
            return [
                'type' => 'pattern',
                'features' => $pattern_results['embeddings'][$pi],
                'structure' => $pattern_results['structural_analysis'][$pi]
            ];
        }

        if (in_array($index, $tensor_indices)) {
            $ti = array_search($index, $tensor_indices);
            return [
                'type' => 'tensor',
                'features' => $tensor_results['embeddings'][$ti],
                'structure' => $tensor_results['structural_analysis'][$ti]
            ];
        }

        return null;
    }

    private function compute_feature_similarity($features_a, $features_b) {
        if (!$features_a || !$features_b) return 0;

        $vec_a = $features_a['features'];
        $vec_b = $features_b['features'];
        
        $dot_product = 0;
        $norm_a = 0;
        $norm_b = 0;

        for ($i = 0; $i < count($vec_a); $i++) {
            $dot_product += $vec_a[$i] * $vec_b[$i];
            $norm_a += $vec_a[$i] * $vec_a[$i];
            $norm_b += $vec_b[$i] * $vec_b[$i];
        }

        $norm_a = sqrt($norm_a);
        $norm_b = sqrt($norm_b);

        if ($norm_a == 0 || $norm_b == 0) return 0;

        return $dot_product / ($norm_a * $norm_b);
    }

    private function compute_structural_similarity($features_a, $features_b) {
        if (!$features_a || !$features_b) return 0;

        $structure_a = $features_a['structure'];
        $structure_b = $features_b['structure'];

        $similarities = [
            $this->compare_statistics($structure_a['statistics'], $structure_b['statistics']),
            $this->compare_eigenvalues($structure_a['eigenvalues'], $structure_b['eigenvalues']),
            $this->compare_svd($structure_a['svd'], $structure_b['svd'])
        ];

        return array_sum($similarities) / count($similarities);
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

    private function is_tensor($item) {
        return isset($item['data']) && isset($item['shape']) && isset($item['dtype']);
    }

    private function calculate_contribution($results) {
        return isset($results['overall_score']) ? $results['overall_score'] : 0;
    }
}