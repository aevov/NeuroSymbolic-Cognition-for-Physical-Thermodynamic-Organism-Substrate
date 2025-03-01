<?php

// File: 4. includes/processing/class-tensor-processor.php - Tensor Processing

class BLOOM_Tensor_Processor {
    private $chunk_processor;
    private $tensor_model;
    private $batch_size = 100;
    
    public function __construct() {
        $this->chunk_processor = new ChunkProcessor(); 
        $this->tensor_model = new BLOOM_Tensor_Model(); 
    }
    
    public function process_tensor($tensor_data) {
        try {
            // Validate tensor data
            $this->validate_tensor($tensor_data);
            
            // Pre-process tensor data
            $preprocessed_data = $this->tensor_model->preprocess($tensor_data); 

            // Split into chunks
            $chunks = $this->chunk_processor->split_tensor($preprocessed_data); 
            
            // Process chunks in batches to improve performance
            $processed_chunks = [];
            foreach (array_chunk($chunks, $this->batch_size) as $batch) {
                $batch_results = $this->process_chunk_batch($batch);
                if (!empty($batch_results)) {
                    $processed_chunks = array_merge($processed_chunks, $batch_results);
                }
            }

            // Post-process results
            $final_results = $this->tensor_model->postprocess($processed_chunks); 
            
            // Store results
            return $this->store_processed_tensor($final_results);
            
        } catch (Exception $e) {
            $this->handle_processing_error($e);
            throw $e;
        }
    }
}
