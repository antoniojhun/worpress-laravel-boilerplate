<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WordPressAuthService
{
    private ?string $jwtSecret;

    private string $wpApiUrl;

    private int $timeout;

    public function __construct()
    {
        $this->jwtSecret = config('services.wordpress.jwt_secret');
        $this->wpApiUrl = config('services.wordpress.url', 'http://wordpress');
        $this->timeout = config('services.wordpress.timeout', 30);
    }

    /**
     * Authenticate with WordPress using username and password.
     */
    public function authenticateWithWordPress(string $username, string $password): ?array
    {
        return StructuredLogger::timeOperation(
            'wordpress_auth_login',
            function () use ($username, $password) {
                try {
                    $startTime = microtime(true);
                    $response = Http::timeout($this->timeout)
                        ->post("{$this->wpApiUrl}/wp-json/jwt-auth/v1/token", [
                            'username' => $username,
                            'password' => $password,
                        ]);
                    $duration = (microtime(true) - $startTime) * 1000;

                    StructuredLogger::logHttpOperation(
                        'POST',
                        $this->wpApiUrl.'/wp-json/jwt-auth/v1/token',
                        $response->status(),
                        $duration,
                        strlen($response->body()),
                        strlen(json_encode(['username' => $username]))
                    );

                    if ($response->failed()) {
                        StructuredLogger::logSecurityEvent(
                            'authentication_failed',
                            'medium',
                            [
                                'username' => $username,
                                'status_code' => $response->status(),
                                'service' => 'wordpress_jwt',
                                'reason' => 'invalid_credentials',
                            ],
                            null,
                            request()?->ip()
                        );

                        return null;
                    }

                    $tokenData = $response->json();

                    if (empty($tokenData['token'])) {
                        StructuredLogger::warning('WordPress authentication returned empty token', [
                            'wordpress' => [
                                'operation' => 'authenticate',
                                'username' => $username,
                                'response_data' => $tokenData,
                            ],
                        ]);

                        return null;
                    }

                    // Validate and decode the JWT token
                    $decoded = $this->validateToken($tokenData['token']);

                    if (! $decoded) {
                        StructuredLogger::logSecurityEvent(
                            'invalid_jwt_token_received',
                            'high',
                            [
                                'username' => $username,
                                'service' => 'wordpress_jwt',
                                'reason' => 'token_validation_failed',
                            ],
                            null,
                            request()?->ip()
                        );

                        return null;
                    }

                    StructuredLogger::logSecurityEvent(
                        'authentication_successful',
                        'low',
                        [
                            'username' => $username,
                            'user_id' => $decoded->data->user->id ?? null,
                            'service' => 'wordpress_jwt',
                            'expires_at' => date('Y-m-d H:i:s', $decoded->exp),
                        ],
                        $decoded->data->user->id ?? null,
                        request()?->ip()
                    );

                    return [
                        'token' => $tokenData['token'],
                        'user' => $decoded->data->user,
                        'expires_at' => $decoded->exp,
                    ];

                } catch (\Exception $e) {
                    StructuredLogger::error('WordPress authentication error', $e, [
                        'wordpress' => [
                            'operation' => 'authenticate',
                            'username' => $username,
                            'url' => $this->wpApiUrl.'/wp-json/jwt-auth/v1/token',
                        ],
                    ]);

                    return null;
                }
            },
            [
                'operation_type' => 'wordpress_auth',
                'entity_type' => 'user_authentication',
                'username' => $username,
            ]
        );
    }

    /**
     * Validate WordPress JWT token.
     */
    public function validateToken(string $token): ?object
    {
        if (empty($this->jwtSecret)) {
            StructuredLogger::error('JWT secret not configured for WordPress authentication', null, [
                'wordpress' => [
                    'operation' => 'validate_token',
                    'error' => 'missing_jwt_secret',
                ],
            ]);

            return null;
        }

        try {
            $decoded = JWT::decode($token, new Key($this->jwtSecret, 'HS256'));

            // Check if token is expired
            if (isset($decoded->exp) && $decoded->exp < time()) {
                StructuredLogger::logSecurityEvent(
                    'jwt_token_expired',
                    'low',
                    [
                        'expires_at' => date('Y-m-d H:i:s', $decoded->exp),
                        'current_time' => date('Y-m-d H:i:s'),
                        'user_id' => $decoded->data->user->id ?? null,
                        'service' => 'wordpress_jwt',
                    ],
                    $decoded->data->user->id ?? null,
                    request()?->ip()
                );

                return null;
            }

            StructuredLogger::logBusinessEvent(
                'jwt_token_validated',
                'authentication',
                'token_validation',
                [
                    'user_id' => $decoded->data->user->id ?? null,
                    'expires_at' => date('Y-m-d H:i:s', $decoded->exp),
                    'service' => 'wordpress_jwt',
                ],
                $decoded->data->user->id ?? null
            );

            return $decoded;
        } catch (\Exception $e) {
            StructuredLogger::logSecurityEvent(
                'jwt_token_validation_failed',
                'medium',
                [
                    'error_message' => $e->getMessage(),
                    'service' => 'wordpress_jwt',
                    'token_length' => strlen($token),
                ],
                null,
                request()?->ip()
            );

            return null;
        }
    }

    /**
     * Refresh WordPress JWT token.
     */
    public function refreshToken(string $token): ?array
    {
        // First validate the current token
        $decoded = $this->validateToken($token);

        if (! $decoded || ! isset($decoded->data->user)) {
            return null;
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$token,
                ])
                ->post("{$this->wpApiUrl}/wp-json/jwt-auth/v1/token/refresh");

            if ($response->failed()) {
                Log::warning('WordPress token refresh failed', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);

                return null;
            }

            $tokenData = $response->json();

            if (empty($tokenData['token'])) {
                return null;
            }

            // Validate the new token
            $newDecoded = $this->validateToken($tokenData['token']);

            if (! $newDecoded) {
                return null;
            }

            return [
                'token' => $tokenData['token'],
                'expires_at' => $newDecoded->exp,
            ];
        } catch (\Exception $e) {
            Log::error('WordPress token refresh error: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Validate user permissions for specific actions.
     */
    public function validateUserPermissions(string $token, array $permissions): bool
    {
        $user = $this->validateToken($token);

        if (! $user || ! isset($user->data->user)) {
            return false;
        }

        // Cache user capabilities for performance
        $cacheKey = 'wp_user_caps_'.$user->data->user->id;

        $userCapabilities = Cache::remember($cacheKey, 300, function () use ($token) {
            return $this->fetchUserCapabilities($token);
        });

        foreach ($permissions as $permission) {
            if (! in_array($permission, $userCapabilities)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Fetch user capabilities from WordPress.
     */
    private function fetchUserCapabilities(string $token): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders([
                    'Authorization' => 'Bearer '.$token,
                ])
                ->get("{$this->wpApiUrl}/wp-json/wp/v2/users/me");

            if ($response->successful()) {
                $userData = $response->json();

                return $userData['capabilities'] ?? [];
            }
        } catch (\Exception $e) {
            Log::error('Failed to fetch user capabilities: '.$e->getMessage());
        }

        return [];
    }

    /**
     * Create a Laravel session for WordPress user.
     */
    public function createLaravelSession(array $wpUser): ?array
    {
        // This can be extended to create Laravel user records
        // or sessions based on WordPress user data

        return [
            'wp_user_id' => $wpUser['id'] ?? null,
            'wp_username' => $wpUser['user_nicename'] ?? null,
            'wp_email' => $wpUser['user_email'] ?? null,
            'wp_display_name' => $wpUser['user_display_name'] ?? null,
            'wp_roles' => $wpUser['roles'] ?? [],
        ];
    }

    /**
     * Logout from WordPress (invalidate token).
     */
    public function logout(string $token): bool
    {
        return StructuredLogger::timeOperation(
            'wordpress_auth_logout',
            function () use ($token) {
                try {
                    $user = $this->validateToken($token);
                    $userId = $user->data->user->id ?? null;

                    $startTime = microtime(true);
                    $response = Http::timeout($this->timeout)
                        ->withHeaders([
                            'Authorization' => 'Bearer '.$token,
                        ])
                        ->post("{$this->wpApiUrl}/wp-json/jwt-auth/v1/token/logout");
                    $duration = (microtime(true) - $startTime) * 1000;

                    StructuredLogger::logHttpOperation(
                        'POST',
                        $this->wpApiUrl.'/wp-json/jwt-auth/v1/token/logout',
                        $response->status(),
                        $duration,
                        strlen($response->body()),
                        0
                    );

                    if ($response->successful()) {
                        // Clear user-related cache
                        if ($userId) {
                            Cache::forget('wp_user_caps_'.$userId);
                            StructuredLogger::logCacheOperation('delete', 'wp_user_caps_'.$userId, true);
                        }

                        StructuredLogger::logSecurityEvent(
                            'logout_successful',
                            'low',
                            [
                                'user_id' => $userId,
                                'service' => 'wordpress_jwt',
                            ],
                            $userId,
                            request()?->ip()
                        );

                        return true;
                    }

                    StructuredLogger::logSecurityEvent(
                        'logout_failed',
                        'medium',
                        [
                            'user_id' => $userId,
                            'status_code' => $response->status(),
                            'service' => 'wordpress_jwt',
                        ],
                        $userId,
                        request()?->ip()
                    );

                    return false;
                } catch (\Exception $e) {
                    StructuredLogger::error('WordPress logout error', $e, [
                        'wordpress' => [
                            'operation' => 'logout',
                            'url' => $this->wpApiUrl.'/wp-json/jwt-auth/v1/token/logout',
                        ],
                    ]);

                    return false;
                }
            },
            [
                'operation_type' => 'wordpress_auth',
                'entity_type' => 'user_logout',
            ]
        );
    }

    /**
     * Get user information from token without making additional API calls.
     */
    public function getUserFromToken(string $token): ?array
    {
        $decoded = $this->validateToken($token);

        if (! $decoded || ! isset($decoded->data->user)) {
            return null;
        }

        return [
            'id' => $decoded->data->user->id,
            'username' => $decoded->data->user->user_nicename,
            'email' => $decoded->data->user->user_email,
            'display_name' => $decoded->data->user->user_display_name,
            'roles' => $decoded->data->user->roles ?? [],
            'expires_at' => $decoded->exp,
        ];
    }
}
