<?php
/**
 * Additional WordPress configuration for Laravel integration
 */

// Redis cache configuration
define('WP_REDIS_HOST', getenv('WP_REDIS_HOST') ?: 'redis');
define('WP_REDIS_PORT', getenv('WP_REDIS_PORT') ?: 6379);
define('WP_REDIS_DATABASE', 1); // Use database 1 for WordPress, 0 for Laravel
define('WP_REDIS_PREFIX', 'wp:');

// JWT Authentication settings
define('JWT_AUTH_SECRET_KEY', getenv('JWT_AUTH_SECRET_KEY'));
define('JWT_AUTH_CORS_ENABLE', true);

// API settings
define('WP_REST_API_DEBUG', false);

// Security enhancements
define('DISALLOW_FILE_EDIT', true);
define('DISALLOW_FILE_MODS', true);
define('WP_POST_REVISIONS', 3);
define('AUTOSAVE_INTERVAL', 300);
define('WP_AUTO_UPDATE_CORE', false);

// Performance optimisations
define('WP_MEMORY_LIMIT', '256M');
define('WP_MAX_MEMORY_LIMIT', '512M');
define('COMPRESS_CSS', true);
define('COMPRESS_SCRIPTS', true);
define('CONCATENATE_SCRIPTS', false);
define('ENFORCE_GZIP', true);

// Debug settings (should be false in production)
$debug_mode = getenv('APP_ENV') !== 'production';
define('WP_DEBUG', $debug_mode);
define('WP_DEBUG_LOG', $debug_mode);
define('WP_DEBUG_DISPLAY', false);
define('SCRIPT_DEBUG', $debug_mode);

// Cookie settings
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.use_only_cookies', 1);

// CORS settings for API integration
if (!function_exists('add_cors_http_header')) {
    function add_cors_http_header() {
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorisation, X-WP-Nonce');
        header('Access-Control-Allow-Credentials: true');

        if ('OPTIONS' == $_SERVER['REQUEST_METHOD']) {
            status_header(200);
            exit();
        }
    }
    add_action('init', 'add_cors_http_header');
}

// Custom table prefix for better security
if (!isset($table_prefix)) {
    $table_prefix = 'wp_' . substr(md5(getenv('JWT_AUTH_SECRET_KEY')), 0, 8) . '_';
}
