<?php
/**
 * Handles data validation and sanitization
 */
class BLOOM_Data_Validator {
    private $validation_rules = [];
    
    public function __construct() {
        $this->init_validation_rules();
    }

    public function validate_tensor_data($data) {
        $required_fields = ['shape', 'dtype', 'data'];
        
        foreach ($required_fields as $field) {
            if (!isset($data[$field])) {
                throw new Exception("Missing required field: {$field}");
            }
        }

        $this->validate_tensor_shape($data['shape']);
        $this->validate_tensor_dtype($data['dtype']);
        $this->validate_tensor_data_format($data['data']);
        
        return true;
    }

    public function validate_pattern_data($pattern) {
        $rules = $this->validation_rules['pattern'];
        
        foreach ($rules as $field => $validators) {
            if (!$this->validate_field($pattern[$field] ?? null, $validators)) {
                throw new Exception("Invalid pattern field: {$field}");
            }
        }
        
        return true;
    }

    private function init_validation_rules() {
        $this->validation_rules = [
            'pattern' => [
                'type' => ['required', 'in:sequential,structural,statistical'],
                'features' => ['required', 'array'],
                'confidence' => ['required', 'float', 'min:0', 'max:1'],
                'metadata' => ['array']
            ],
            'tensor' => [
                'dtype' => ['required', 'in:float16,float32,float64'],
                'shape' => ['required', 'array'],
                'data' => ['required', 'base64']
            ]
        ];
    }

    private function validate_field($value, $validators) {
        foreach ($validators as $validator) {
            if (strpos($validator, ':') !== false) {
                [$rule, $param] = explode(':', $validator);
                if (!$this->{"validate_{$rule}"}($value, $param)) {
                    return false;
                }
            } else {
                if (!$this->{"validate_{$validator}"}($value)) {
                    return false;
                }
            }
        }
        return true;
    }

    private function validate_required($value) {
        return isset($value) && $value !== '' && $value !== null;
    }

    private function validate_tensor_shape($shape) {
        if (!is_array($shape)) {
            throw new Exception("Shape must be an array");
        }

        foreach ($shape as $dim) {
            if (!is_int($dim) || $dim <= 0) {
                throw new Exception("Invalid shape dimension");
            }
        }
        
        return true;
    }
}