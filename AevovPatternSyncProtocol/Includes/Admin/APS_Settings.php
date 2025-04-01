<?php

/**
 * includes/admin/class-aps-settings.php
 */
class APS_Settings {
    public function init() {
        register_setting('aps_options', 'aps_settings');

        add_settings_section(
            'aps_general_settings',
            __('General Settings', 'aps'),
            [$this, 'render_general_section'],
            'aps-settings'
        );

        $this->add_general_settings_fields();

        add_settings_section(
            'aps_integration_settings',
            __('BLOOM Integration', 'aps'),
            [$this, 'render_integration_section'],
            'aps-settings'
        );

        $this->add_integration_settings_fields();
    }

    private function add_general_settings_fields() {
        add_settings_field(
            'aps_cache_duration',
            __('Cache Duration (seconds)', 'aps'),
            [$this, 'render_cache_duration_field'],
            'aps-settings',
            'aps_general_settings'
        );

        add_settings_field(
            'aps_comparison_threshold',
            __('Comparison Threshold', 'aps'),
            [$this, 'render_threshold_field'],
            'aps-settings',
            'aps_general_settings'
        );

        // Add more general settings fields
    }

    private function add_integration_settings_fields() {
        add_settings_field(
            'aps_bloom_sync_interval',
            __('Sync Interval (seconds)', 'aps'),
            [$this, 'render_sync_interval_field'],
            'aps-settings',
            'aps_integration_settings'
        );

        add_settings_field(
            'aps_bloom_api_key',
            __('BLOOM API Key', 'aps'),
            [$this, 'render_api_key_field'],
            'aps-settings',
            'aps_integration_settings'
        );

        // Add more integration settings fields
    }

    public function render_general_section() {
        echo '<p>' . __('Configure general settings for the APS Pattern System.', 'aps') . '</p>';
    }

    public function render_integration_section() {
        echo '<p>' . __('Configure integration settings with BLOOM Pattern Recognition System.', 'aps') . '</p>';
    }

    public function render_cache_duration_field() {
        $options = get_option('aps_settings');
        $value = $options['cache_duration'] ?? 3600;
        ?>
        <input type="number" 
               name="aps_settings[cache_duration]" 
               value="<?php echo esc_attr($value); ?>" 
               min="0" 
               step="1" 
               class="regular-text">
        <p class="description">
            <?php _e('Duration in seconds to cache comparison results. Set to 0 to disable caching.', 'aps'); ?>
        </p>
        <?php
    }

    // Add more field rendering methods
}

