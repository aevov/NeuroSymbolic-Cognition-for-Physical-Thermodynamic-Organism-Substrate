<?php
/**
 * Centralized error handling and logging
 */
class BLOOM_Error_Handler {
    private $log_table = 'bloom_error_log';
    private $error_levels = [
        'info' => 0,
        'warning' => 1,
        'error' => 2,
        'critical' => 3
    ];
    
    public function __construct() {
        $this->init_error_logging();
    }

    public function log_error($error, $context = [], $level = 'error') {
        global $wpdb;
        
        $data = [
            'error_level' => $this->error_levels[$level],
            'error_message' => is_string($error) ? $error : $error->getMessage(),
            'error_trace' => is_string($error) ? '' : $error->getTraceAsString(),
            'error_context' => json_encode($context),
            'site_id' => get_current_blog_id(),
            'created_at' => current_time('mysql')
        ];

        $wpdb->insert($wpdb->prefix . $this->log_table, $data);

        if ($level === 'critical') {
            $this->handle_critical_error($data);
        }

        do_action('bloom_error_logged', $data);
    }

    public function handle_exception(Exception $e) {
        $context = [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'code' => $e->getCode()
        ];

        $this->log_error($e, $context);
        
        if (defined('WP_DEBUG') && WP_DEBUG) {
            throw $e;
        }
    }

    private function init_error_logging() {
        set_error_handler([$this, 'handle_php_error']);
        set_exception_handler([$this, 'handle_exception']);
        register_shutdown_function([$this, 'handle_fatal_error']);
    }

    public function handle_php_error($errno, $errstr, $errfile, $errline) {
        if (!(error_reporting() & $errno)) {
            return false;
        }

        $context = [
            'file' => $errfile,
            'line' => $errline,
            'code' => $errno
        ];

        $this->log_error($errstr, $context);
        return true;
    }

    public function handle_fatal_error() {
        $error = error_get_last();
        
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR])) {
            $this->log_error($error['message'], [
                'file' => $error['file'],
                'line' => $error['line'],
                'type' => $error['type']
            ], 'critical');
        }
    }

    private function handle_critical_error($error_data) {
        // Alert site administrators
        $admin_email = get_option('admin_email');
        wp_mail(
            $admin_email,
            'Critical Error in BLOOM Pattern System',
            $this->format_error_email($error_data)
        );

        // Trigger emergency recovery if needed
        if ($this->should_trigger_recovery($error_data)) {
            do_action('bloom_emergency_recovery', $error_data);
        }
    }

    private function format_error_email($error_data) {
        $message = "A critical error occurred in the BLOOM Pattern System:\n\n";
        $message .= "Error: {$error_data['error_message']}\n";
        $message .= "Site ID: {$error_data['site_id']}\n";
        $message .= "Time: {$error_data['created_at']}\n\n";
        
        if (!empty($error_data['error_trace'])) {
            $message .= "Stack Trace:\n{$error_data['error_trace']}\n\n";
        }
        
        return $message;
    }
}