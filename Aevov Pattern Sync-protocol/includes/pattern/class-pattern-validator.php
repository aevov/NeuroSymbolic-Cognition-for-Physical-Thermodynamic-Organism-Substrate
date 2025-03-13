<?php

namespace APS\Pattern;

class PatternValidator {
    public function validate($pattern) {
        return $this->validate_structure($pattern) &&
               $this->validate_features($pattern['features']) &&
               $this->validate_metadata($pattern['metadata']);
    }

    private function validate_structure($pattern) {
        $required_fields = ['id', 'type', 'source', 'features', 'metadata'];
        foreach ($required_fields as $field) {
            if (!isset($pattern[$field])) return false;
        }
        return true;
    }

    private function validate_features($features) {
        $required_features = ['shape', 'dtype', 'statistics', 'embeddings'];
        foreach ($required_features as $feature) {
            if (!isset($features[$feature])) return false;
        }
        return true;
    }

    private function validate_metadata($metadata) {
        $required_metadata = ['chunk_id', 'tensor_name', 'generated_at'];
        foreach ($required_metadata as $field) {
            if (!isset($metadata[$field])) return false;
        }
        return true;
    }
}