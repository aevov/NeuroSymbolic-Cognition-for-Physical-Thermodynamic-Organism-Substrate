<?php


/**
 * includes/admin/class-aps-metaboxes.php
 */
class APS_Metaboxes {
    public function init() {
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta_boxes']);
    }

    public function add_meta_boxes() {
        add_meta_box(
            'aps_pattern_comparison',
            __('Pattern Comparison', 'aps'),
            [$this, 'render_pattern_comparison_box'],
            'post',
            'normal',
            'high'
        );
    }

    public function render_pattern_comparison_box($post) {
        // Implementation for pattern comparison metabox
    }

    public function save_meta_boxes($post_id) {
        // Implementation for saving metabox data
    }
}