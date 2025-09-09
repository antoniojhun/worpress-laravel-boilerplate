<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Structured Logger with OpenTelemetry-inspired correlation
 */
class StructuredLogger
{
    private static ?string $traceId = null;

    private static ?string $correlationId = null;

    private static array $context = [];

    /**
     * Initialize correlation context for the request
     */
    public static function initializeContext(?Request $request = null): string
    {
        self::$traceId = Str::uuid()->toString();
        self::$correlationId = self::generateCorrelationId();

        self::$context = [
            'trace_id' => self::$traceId,
            'correlation_id' => self::$correlationId,
            'service' => [
                'name' => config('app.name', 'laravel-wordpress-api'),
                'version' => config('app.version', '1.0.0'),
                'environment' => config('app.env', 'local'),
            ],
            'timestamp' => Carbon::now()->toISOString(),
        ];

        if ($request) {
            $sanitizedUrl = preg_replace_callback(
                '/([?&])([^=&#]+)=([^&#]*)/i',
                function ($matches) {
                    $sensitive = ['token', 'password', 'secret', 'key', 'email', 'phone', 'credit_card', 'ssn', 'api_key'];

                    return in_array(strtolower($matches[2]), $sensitive, true)
                        ? "{$matches[1]}{$matches[2]}=***"
                        : $matches[0];
                },
                $request->fullUrl()
            );

            self::$context['request'] = [
                'method' => $request->method(),
                'url' => $sanitizedUrl,
                'path' => $request->path(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_id' => $request->header('X-Request-ID') ?: Str::uuid()->toString(),
            ];

            if ($request->user()) {
                self::$context['user'] = [
                    'id' => $request->user()->id,
                    'email_hash' => self::hashPII((string) $request->user()->email),
                ];
            }
        }

        return self::$correlationId;
    }

    /**
     * Log structured information with correlation
     */
    public static function info(string $message, array $attributes = [], array $businessContext = []): void
    {
        self::logWithLevel('info', $message, $attributes, $businessContext);
    }

    /**
     * Log structured warning with correlation
     */
    public static function warning(string $message, array $attributes = [], array $businessContext = []): void
    {
        self::logWithLevel('warning', $message, $attributes, $businessContext);
    }

    /**
     * Log structured error with correlation and stack trace
     */
    public static function error(string $message, ?\Throwable $exception = null, array $attributes = [], array $businessContext = []): void
    {
        try {
            if ($exception) {
                $attributes['error'] = [
                    'type' => get_class($exception),
                    'message' => $exception->getMessage(),
                    'file' => basename($exception->getFile()),
                    'line' => $exception->getLine(),
                    'code' => $exception->getCode(),
                ];

                // Only include stack trace in non-production environments
                if (! app()->environment('production')) {
                    $attributes['error']['stack'] = $exception->getTraceAsString();
                }
            }

            self::logWithLevel('error', $message, $attributes, $businessContext);
        } catch (\Throwable $e) {
            // Fallback logging to prevent logging failures from breaking the application
            error_log('StructuredLogger::error failed: '.$e->getMessage());
        }
    }

    /**
     * Log business events with proper categorisation
     */
    public static function logBusinessEvent(
        string $eventName,
        string $category,
        string $entityType,
        array $data = [],
        ?string $userId = null
    ): void {
        // Validate required parameters
        if (empty(trim($eventName)) || empty(trim($category)) || empty(trim($entityType))) {
            return;
        }

        $businessContext = [
            'event_type' => 'business_event',
            'event_name' => $eventName,
            'category' => $category,
            'entity_type' => $entityType,
            'timestamp' => Carbon::now()->toISOString(),
        ];

        if ($userId) {
            $businessContext['user_id'] = $userId;
        }

        self::info("Business event: {$eventName}", $data, $businessContext);
    }

    /**
     * Log HTTP operations with semantic attributes
     */
    public static function logHttpOperation(
        string $method,
        string $url,
        int $statusCode,
        float $durationMs,
        ?int $responseSize = null,
        ?int $requestSize = null,
        ?\Throwable $error = null
    ): void {
        // Input validation for critical parameters
        if (empty($method) || empty($url) || $statusCode < 100 || $statusCode > 599) {
            return;
        }

        // Validate and sanitize timing metrics
        $durationMs = is_finite($durationMs) && $durationMs >= 0 ? $durationMs : 0.0;
        $responseSize = isset($responseSize) && $responseSize >= 0 ? $responseSize : null;
        $requestSize = isset($requestSize) && $requestSize >= 0 ? $requestSize : null;

        // Mask only sensitive query param values, preserving the rest of the query string
        $sanitizedUrl = preg_replace_callback(
            '/([?&])([^=&#]+)=([^&#]*)/i',
            function ($matches) {
                $sensitive = ['token', 'password', 'secret', 'key', 'email', 'phone', 'credit_card', 'ssn', 'api_key'];

                return in_array(strtolower($matches[2]), $sensitive, true)
                    ? "{$matches[1]}{$matches[2]}=***"
                    : $matches[0];
            },
            $url
        );

        $attributes = [
            'http' => [
                'method' => strtoupper($method),
                'url' => $sanitizedUrl,
                'status_code' => $statusCode,
                'duration_ms' => round($durationMs, 2),
                'response_size' => $responseSize,
                'request_size' => $requestSize,
            ],
        ];

        $level = $error ? 'error' : ($statusCode >= 400 ? 'warning' : 'info');
        $upperMethod = strtoupper($method);
        $message = $error ? "HTTP request failed: {$upperMethod} {$sanitizedUrl}" : "HTTP request completed: {$upperMethod} {$sanitizedUrl}";

        if ($error) {
            self::error($message, $error, $attributes);
        } else {
            self::logWithLevel($level, $message, $attributes);
        }
    }

    /**
     * Log database operations with performance metrics
     */
    public static function logDatabaseOperation(
        string $operation,
        string $table,
        float $durationMs,
        int $rowsAffected = 0,
        ?string $queryHash = null,
        ?\Throwable $error = null
    ): void {
        $attributes = [
            'db' => [
                'operation' => $operation,
                'table' => $table,
                'duration_ms' => $durationMs,
                'rows_affected' => $rowsAffected,
                'query_hash' => $queryHash ?: md5($operation.$table.time()),
            ],
        ];

        // Performance warning for slow queries
        $level = 'debug';
        if ($durationMs > 1000) {
            $level = 'warning';
        } elseif ($durationMs > 100) {
            $level = 'info';
        }

        $message = $error
            ? "Database operation failed: {$operation} on {$table}"
            : "Database operation completed: {$operation} on {$table}";

        if ($error) {
            self::error($message, $error, $attributes);
        } else {
            self::logWithLevel($level, $message, $attributes);
        }
    }

    /**
     * Log cache operations with hit/miss tracking
     */
    public static function logCacheOperation(
        string $operation,
        string $key,
        ?bool $hit = null,
        ?float $durationMs = null,
        ?int $size = null
    ): void {
        // Validate operation type
        $validOperations = ['get', 'set', 'delete', 'flush', 'put', 'forget'];
        if (! in_array(strtolower($operation), $validOperations, true)) {
            return;
        }

        $sanitizedKey = self::sanitizeCacheKey($key);

        $attributes = [
            'cache' => [
                'operation' => strtolower($operation),
                'key' => $sanitizedKey,
                'hit' => $hit,
                'duration_ms' => $durationMs ? round($durationMs, 2) : null,
                'size_bytes' => $size,
            ],
        ];

        $message = "Cache operation: {$operation}";
        if ($hit !== null) {
            $message .= $hit ? ' (HIT)' : ' (MISS)';
        }

        self::logWithLevel('debug', $message, $attributes);
    }

    /**
     * Time an operation and log performance metrics
     */
    public static function timeOperation(string $operationName, callable $operation, array $context = [])
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);

        try {
            self::logWithLevel('debug', "Starting operation: {$operationName}", [], $context);

            $result = $operation();

            $duration = (microtime(true) - $startTime) * 1000; // Convert to ms
            $memoryUsed = memory_get_usage(true) - $startMemory;

            self::logWithLevel('info', "Operation completed: {$operationName}", [
                'performance' => [
                    'operation_name' => $operationName,
                    'duration_ms' => round($duration, 2),
                    'memory_used_bytes' => $memoryUsed,
                    'status' => 'success',
                ],
            ], $context);

            return $result;
        } catch (\Throwable $e) {
            $duration = (microtime(true) - $startTime) * 1000;
            $memoryUsed = memory_get_usage(true) - $startMemory;

            self::error("Operation failed: {$operationName}", $e, [
                'performance' => [
                    'operation_name' => $operationName,
                    'duration_ms' => round($duration, 2),
                    'memory_used_bytes' => $memoryUsed,
                    'status' => 'error',
                ],
            ], $context);

            throw $e;
        }
    }

    /**
     * Log security events
     */
    public static function logSecurityEvent(
        string $eventType,
        string $severity,
        array $attributes = [],
        ?string $userId = null,
        ?string $ipAddress = null
    ): void {
        // Validate required parameters
        if (empty(trim($eventType))) {
            return;
        }

        // Validate severity level
        $validSeverities = ['low', 'medium', 'high', 'critical'];
        if (! in_array(strtolower($severity), $validSeverities, true)) {
            $severity = 'medium';
        }

        $securityContext = [
            'event_type' => 'security_event',
            'security_event_type' => $eventType,
            'severity' => strtolower($severity),
            'user_id' => $userId,
            'ip_address' => $ipAddress,
            'timestamp' => Carbon::now()->toISOString(),
        ];

        $level = match ($severity) {
            'critical' => 'error',
            'high' => 'error',
            'medium' => 'warning',
            'low' => 'info',
            default => 'info',
        };

        self::logWithLevel($level, "Security event: {$eventType}", $attributes, $securityContext);
    }

    /**
     * Core logging method with correlation
     */
    public static function logWithLevel(string $level, string $message, array $attributes = [], array $businessContext = []): void
    {
        try {
            // Validate log level
            $validLevels = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];
            if (! in_array($level, $validLevels, true)) {
                $level = 'info';
            }

            // Ensure message is not empty
            if (empty(trim($message))) {
                return;
            }

            $logData = array_merge(
                self::$context ?? [],
                [
                    'level' => strtoupper($level),
                    'message' => $message,
                ],
                $attributes,
                $businessContext ? ['business_context' => $businessContext] : []
            );

            // Filter out null values and empty arrays
            $logData = array_filter($logData, function ($value) {
                return $value !== null && $value !== [] && $value !== '';
            });

            match ($level) {
                'emergency' => Log::emergency($message, $logData),
                'alert' => Log::alert($message, $logData),
                'critical' => Log::critical($message, $logData),
                'error' => Log::error($message, $logData),
                'warning' => Log::warning($message, $logData),
                'notice' => Log::notice($message, $logData),
                'info' => Log::info($message, $logData),
                'debug' => Log::debug($message, $logData),
                default => Log::info($message, $logData),
            };
        } catch (\Throwable $e) {
            // Fallback logging to prevent cascading failures
            error_log('StructuredLogger::logWithLevel failed: '.$e->getMessage());
        }
    }

    /**
     * Generate correlation ID
     */
    private static function generateCorrelationId(): string
    {
        return sprintf(
            '%d-%s',
            time(),
            Str::random(8)
        );
    }

    /**
     * Sanitize cache keys to avoid logging sensitive information
     */
    private static function sanitizeCacheKey(string $key): string
    {
        // Hash long keys to prevent logging sensitive data while maintaining uniqueness
        if (strlen($key) > 50 || preg_match('/[^a-zA-Z0-9_:-]/', $key)) {
            return 'hashed_'.md5($key);
        }

        return $key;
    }

    /**
     * Hash PII data for privacy-compliant logging
     */
    private static function hashPII(string $piiData): string
    {
        return hash('sha256', $piiData.config('app.key', 'fallback-salt'));
    }

    /**
     * Sanitize query parameters to remove sensitive data
     */
    private static function sanitizeQueryParams(array $params): array
    {
        $sensitiveKeys = ['password', 'token', 'secret', 'key', 'email', 'phone', 'credit_card', 'ssn', 'api_key'];

        foreach ($params as $key => $value) {
            if (in_array(strtolower($key), $sensitiveKeys, true)) {
                $params[$key] = '***';
            }
        }

        return $params;
    }

    /**
     * Get current trace ID
     */
    public static function getTraceId(): ?string
    {
        return self::$traceId;
    }

    /**
     * Get current correlation ID
     */
    public static function getCorrelationId(): ?string
    {
        return self::$correlationId;
    }
}
