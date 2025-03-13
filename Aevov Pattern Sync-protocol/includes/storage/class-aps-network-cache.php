<?php
/**
 * Network-specific caching system that works alongside existing cache solutions
 * Compatible with LiteSpeed Cache and QuicCloud CDN
 * 
 * @package APS
 * @subpackage Storage
 */

namespace APS\Storage;

class NetworkCache {
    private $cache_group = 'aps_network';
    private $default_expiration = 300; // 5 minutes
    private $memory_cache = [];
    
    /**
     * Cache prefix to avoid conflicts with other caching systems
     */
    private $prefix = 'aps_net_';

    public function __construct($default_expiration = null, $cache_group = null, $prefix = null) {
        if ($default_expiration !== null) {
            $this->default_expiration = $default_expiration;
        }
        
        if ($cache_group !== null) {
            $this->cache_group = $cache_group;
        }
        
        if ($prefix !== null) {
            $this->prefix = $prefix;
        }
        
        $this->init_hooks();
    }

    private function init_hooks() {
        // Only hook into non-frontend requests to avoid conflicts with page caching
        if (!is_admin() && !wp_doing_ajax() && !wp_doing_cron()) {
            return;
        }

        add_action('shutdown', [$this, 'save_memory_cache']);
        add_action('switch_blog', [$this, 'switch_blog_cache']);
        add_action('aps_cleanup_network_cache', [$this, 'cleanup_expired_cache']);

        // Handle multisite cache purging
        add_action('aps_purge_network_cache', [$this, 'purge_network_cache']);
    }

    /**
     * Get cached network data
     */
    public function get($key, $blog_id = null) {
        $cache_key = $this->build_cache_key($key, $blog_id);

        // Check memory cache first
        if (isset($this->memory_cache[$cache_key])) {
            $cached = $this->memory_cache[$cache_key];
            if ($this->is_valid_cache($cached)) {
                return $cached['data'];
            }
            unset($this->memory_cache[$cache_key]);
        }

        // Check persistent cache
        $cached = wp_cache_get($cache_key, $this->cache_group);
        if ($cached && $this->is_valid_cache($cached)) {
            $this->memory_cache[$cache_key] = $cached;
            return $cached['data'];
        }

        return false;
    }

    /**
     * Store network data in cache
     */
    public function set($key, $data, $expiration = null, $blog_id = null) {
        $expiration = $expiration ?? $this->default_expiration;
        $cache_key = $this->build_cache_key($key, $blog_id);

        $cache_data = [
            'data' => $data,
            'timestamp' => time(),
            'expires' => time() + $expiration
        ];

        // Store in memory cache
        $this->memory_cache[$cache_key] = $cache_data;

        // Store in persistent cache
        return wp_cache_set(
            $cache_key,
            $cache_data,
            $this->cache_group,
            $expiration
        );
    }

    /**
     * Delete cached network data
     */
    public function delete($key, $blog_id = null) {
        $cache_key = $this->build_cache_key($key, $blog_id);

        // Remove from memory cache
        unset($this->memory_cache[$cache_key]);

        // Remove from persistent cache
        return wp_cache_delete($cache_key, $this->cache_group);
    }

    /**
     * Flush all network cache
     */
    public function flush() {
        global $wp_object_cache;

        // Clear memory cache
        $this->memory_cache = [];

        // Clear persistent cache
        if (is_object($wp_object_cache) && method_exists($wp_object_cache, 'delete_group')) {
            return $wp_object_cache->delete_group($this->cache_group);
        }

        return true;
    }

    /**
     * Save memory cache to persistent storage before shutdown
     */
    public function save_memory_cache() {
        foreach ($this->memory_cache as $key => $data) {
            if ($this->is_valid_cache($data)) {
                $expiration = $data['expires'] - time();
                if ($expiration > 0) {
                    wp_cache_set($key, $data, $this->cache_group, $expiration);
                }
            }
        }
    }

    /**
     * Handle cache when switching between blogs
     */
    public function switch_blog_cache($new_blog_id) {
        // Clear memory cache specific to the previous blog
        foreach ($this->memory_cache as $key => $data) {
            if (strpos($key, 'blog_') !== false) {
                unset($this->memory_cache[$key]);
            }
        }
    }

    /**
     * Clean up expired cache entries
     */
    public function cleanup_expired_cache() {
        global $wpdb;

        // Clear expired memory cache
        foreach ($this->memory_cache as $key => $data) {
            if (!$this->is_valid_cache($data)) {
                unset($this->memory_cache[$key]);
            }
        }

        // Clear expired object cache if possible
        if (wp_using_ext_object_cache()) {
            $this->cleanup_external_cache();
        }
    }

    /**
     * Purge network cache across all sites
     */
    public function purge_network_cache() {
        if (!is_multisite()) {
            return $this->flush();
        }

        $sites = get_sites(['fields' => 'ids']);
        foreach ($sites as $site_id) {
            switch_to_blog($site_id);
            $this->flush();
            restore_current_blog();
        }

        return true;
    }

    /**
     * Get cache statistics
     */
    public function get_stats() {
        return [
            'memory_cache_size' => count($this->memory_cache),
            'memory_cache_usage' => $this->get_memory_usage(),
            'persistent_cache_size' => $this->get_persistent_cache_size(),
            'cache_hit_rate' => $this->calculate_hit_rate()
        ];
    }

    /**
     * Build cache key with prefix and blog ID
     */
    private function build_cache_key($key, $blog_id = null) {
        $blog_id = $blog_id ?? get_current_blog_id();
        return $this->prefix . 'blog_' . $blog_id . '_' . $key;
    }

    /**
     * Check if cached data is still valid
     */
    private function is_valid_cache($cached) {
        return isset($cached['expires']) && time() < $cached['expires'];
    }

    /**
     * Calculate memory usage of cache
     */
    private function get_memory_usage() {
        $usage = 0;
        foreach ($this->memory_cache as $data) {
            $usage += strlen(serialize($data));
        }
        return $usage;
    }

    /**
     * Get size of persistent cache
     */
    private function get_persistent_cache_size() {
        global $wp_object_cache;

        if (is_object($wp_object_cache) && method_exists($wp_object_cache, 'stats')) {
            $stats = $wp_object_cache->stats();
            return $stats[$this->cache_group] ?? 0;
        }

        return 0;
    }

    /**
     * Clean up external object cache
     */
    private function cleanup_external_cache() {
        global $wp_object_cache;

        if (method_exists($wp_object_cache, 'get_group_keys')) {
            $keys = $wp_object_cache->get_group_keys($this->cache_group);
            foreach ($keys as $key) {
                $cached = wp_cache_get($key, $this->cache_group);
                if ($cached && !$this->is_valid_cache($cached)) {
                    wp_cache_delete($key, $this->cache_group);
                }
            }
        }
    }

    /**
     * Calculate cache hit rate
     */
    private function calculate_hit_rate() {
        static $hits = 0;
        static $total = 0;

        $total++;
        if (isset($this->memory_cache[$this->build_cache_key('hit_rate')])) {
            $hits++;
        }

        return $total > 0 ? ($hits / $total) * 100 : 0;
    }

    /**
     * Get multiple cache keys at once
     */
    public function get_multiple($keys, $blog_id = null) {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get($key, $blog_id);
        }
        return $result;
    }

    /**
     * Set multiple cache keys at once
     */
    public function set_multiple($data, $expiration = null, $blog_id = null) {
        foreach ($data as $key => $value) {
            $this->set($key, $value, $expiration, $blog_id);
        }
    }

    /**
     * Add data only if key doesn't exist
     */
    public function add($key, $data, $expiration = null, $blog_id = null) {
        if ($this->get($key, $blog_id) === false) {
            return $this->set($key, $data, $expiration, $blog_id);
        }
        return false;
    }

    /**
     * Replace data only if key exists
     */
    public function replace($key, $data, $expiration = null, $blog_id = null) {
        if ($this->get($key, $blog_id) !== false) {
            return $this->set($key, $data, $expiration, $blog_id);
        }
        return false;
    }

    /**
     * Increment numeric cache value
     */
    public function increment($key, $offset = 1, $blog_id = null) {
        $value = $this->get($key, $blog_id);
        if (is_numeric($value)) {
            $value += $offset;
            $this->set($key, $value, null, $blog_id);
            return $value;
        }
        return false;
    }

    /**
     * Decrement numeric cache value
     */
    public function decrement($key, $offset = 1, $blog_id = null) {
        return $this->increment($key, -$offset, $blog_id);
    }
}