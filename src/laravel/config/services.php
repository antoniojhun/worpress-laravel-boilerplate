<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | WordPress Integration Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for WordPress API integration including authentication,
    | caching, and performance settings.
    |
    */

    'wordpress' => [
        'url' => env('WORDPRESS_API_URL', 'http://wordpress'),
        'timeout' => env('WORDPRESS_API_TIMEOUT', 30),
        'cache_timeout' => env('WORDPRESS_CACHE_TIMEOUT', 300), // 5 minutes
        'jwt_secret' => env('JWT_SECRET'),
        'token' => env('WORDPRESS_API_TOKEN'),

        // API version and endpoints
        'api_version' => env('WORDPRESS_API_VERSION', 'v2'),
        'api_namespace' => env('WORDPRESS_API_NAMESPACE', 'wp/v2'),

        // Authentication settings
        'auth_endpoint' => env('WORDPRESS_AUTH_ENDPOINT', '/wp-json/jwt-auth/v1/token'),
        'refresh_endpoint' => env('WORDPRESS_REFRESH_ENDPOINT', '/wp-json/jwt-auth/v1/token/refresh'),

        // Rate limiting
        'rate_limit' => [
            'max_attempts' => env('WORDPRESS_RATE_LIMIT_ATTEMPTS', 60),
            'decay_minutes' => env('WORDPRESS_RATE_LIMIT_DECAY', 1),
        ],

        // Retry logic
        'retry' => [
            'times' => env('WORDPRESS_RETRY_TIMES', 3),
            'sleep' => env('WORDPRESS_RETRY_SLEEP', 1000), // milliseconds
        ],

        // Content settings
        'default_post_status' => env('WORDPRESS_DEFAULT_POST_STATUS', 'draft'),
        'max_posts_per_request' => env('WORDPRESS_MAX_POSTS_PER_REQUEST', 100),

        // Security settings
        'allowed_html_tags' => [
            'p', 'br', 'strong', 'em', 'ul', 'ol', 'li', 'a', 'img',
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'code',
        ],

        // Performance monitoring
        'performance' => [
            'slow_query_threshold' => env('WORDPRESS_SLOW_QUERY_THRESHOLD', 2000), // milliseconds
            'enable_query_logging' => env('WORDPRESS_ENABLE_QUERY_LOGGING', false),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Lighthouse CI Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for Lighthouse CI performance testing and monitoring.
    |
    */

    'lighthouse' => [
        'server_url' => env('LIGHTHOUSE_SERVER_URL', 'http://lighthouse:9001'),
        'token' => env('LIGHTHOUSE_TOKEN'),

        // Performance budgets
        'budgets' => [
            'performance' => env('LIGHTHOUSE_PERFORMANCE_BUDGET', 90),
            'accessibility' => env('LIGHTHOUSE_ACCESSIBILITY_BUDGET', 95),
            'best_practises' => env('LIGHTHOUSE_BEST_PRACTICES_BUDGET', 90),
            'seo' => env('LIGHTHOUSE_SEO_BUDGET', 90),
            'pwa' => env('LIGHTHOUSE_PWA_BUDGET', 50),
        ],

        // Test URLs
        'test_urls' => [
            'homepage' => env('APP_URL', 'http://localhost'),
            'api_health' => env('APP_URL', 'http://localhost').'/api/health',
        ],

        // Scheduling
        'auto_run' => env('LIGHTHOUSE_AUTO_RUN', false),
        'schedule' => env('LIGHTHOUSE_SCHEDULE', '0 2 * * *'), // Daily at 2 AM
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Extended cache configuration for WordPress integration and performance
    | optimisation.
    |
    */

    'cache' => [
        'wordpress_prefix' => env('CACHE_WORDPRESS_PREFIX', 'wp:'),
        'tags' => [
            'wordpress' => ['posts', 'categories', 'tags', 'users'],
            'performance' => ['lighthouse', 'metrics'],
        ],

        // Cache warming
        'warming' => [
            'enabled' => env('CACHE_WARMING_ENABLED', false),
            'popular_posts_limit' => env('CACHE_WARMING_POSTS_LIMIT', 50),
            'schedule' => env('CACHE_WARMING_SCHEDULE', '*/15 * * * *'), // Every 15 minutes
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Testing Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for testing environments and test data.
    |
    */

    'testing' => [
        'wordpress_mock_url' => env('WORDPRESS_MOCK_URL', 'http://wordpress-test'),
        'fake_responses' => env('TESTING_FAKE_RESPONSES', true),
        'database_transactions' => env('TESTING_DATABASE_TRANSACTIONS', true),

        // Browser testing
        'browser_tests' => [
            'base_url' => env('DUSK_BASE_URL', 'http://localhost:8000'),
            'headless' => env('DUSK_HEADLESS', true),
            'resolution' => env('DUSK_RESOLUTION', '1920,1080'),
        ],

        // Performance testing
        'performance_tests' => [
            'max_response_time' => env('TEST_MAX_RESPONSE_TIME', 2000), // milliseconds
            'max_memory_usage' => env('TEST_MAX_MEMORY_USAGE', 128), // MB
        ],
    ],

];
