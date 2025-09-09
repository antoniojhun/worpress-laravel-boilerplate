<?php

namespace App\Http\Middleware;

use App\Services\StructuredLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Structured Logging Middleware
 * Implements OpenTelemetry-inspired request correlation and performance monitoring
 */
class StructuredLoggingMiddleware
{
    /**
     * Handle an incoming request and set up structured logging context
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Initialize correlation context for the request
        $correlationId = StructuredLogger::initializeContext($request);

        // Add correlation ID to request headers for downstream services
        $request->headers->set('X-Correlation-ID', $correlationId);

        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);

        // Log request start
        StructuredLogger::info('HTTP request started', [
            'http' => [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'path' => $request->path(),
                'query_params' => $this->sanitizeQueryParams($request->query()),
                'headers' => $this->sanitizeHeaders($request->headers->all()),
                'content_length' => $request->header('Content-Length', 0),
                'user_agent' => $request->userAgent(),
                'ip' => $request->ip(),
                'scheme' => $request->getScheme(),
            ],
        ]);

        // Log authentication context if available
        if ($request->user()) {
            StructuredLogger::logSecurityEvent(
                'authenticated_request',
                'low',
                [
                    'user_id' => $request->user()->id,
                    'user_email_hash' => hash('sha256', $request->user()->email.config('app.key', 'fallback-salt')),
                ],
                $request->user()->id,
                $request->ip()
            );
        }

        try {
            $response = $next($request);

            $this->logRequestCompletion($request, $response, $startTime, $startMemory);

            return $response;

        } catch (\Throwable $exception) {
            $this->logRequestError($request, $exception, $startTime, $startMemory);
            throw $exception;
        }
    }

    /**
     * Log successful request completion with performance metrics
     */
    private function logRequestCompletion(
        Request $request,
        Response $response,
        float $startTime,
        int $startMemory
    ): void {
        $duration = (microtime(true) - $startTime) * 1000; // Convert to ms
        $memoryUsed = memory_get_usage(true) - $startMemory;
        $statusCode = $response->getStatusCode();

        // Determine log level based on response status
        $level = match (true) {
            $statusCode >= 500 => 'error',
            $statusCode >= 400 => 'warning',
            $statusCode >= 300 => 'info',
            default => 'info'
        };

        // Safely calculate response size to avoid memory spikes
        $responseSize = $response->headers->get('Content-Length');
        if ($responseSize === null) {
            // Avoid materializing streamed/binary responses
            if (method_exists($response, 'getContent') &&
                ! ($response instanceof \Symfony\Component\HttpFoundation\StreamedResponse)) {
                try {
                    $content = (string) $response->getContent();
                    $responseSize = strlen($content);
                } catch (\Throwable $e) {
                    $responseSize = 0; // Safe fallback
                }
            } else {
                $responseSize = 0;
            }
        }

        $attributes = [
            'http' => [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'status_code' => $statusCode,
                'duration_ms' => round($duration, 2),
                'response_size' => (int) $responseSize,
                'content_type' => $response->headers->get('Content-Type'),
            ],
            'performance' => [
                'duration_ms' => round($duration, 2),
                'memory_used_bytes' => $memoryUsed,
                'peak_memory_bytes' => memory_get_peak_usage(true),
            ],
        ];

        // Add performance warnings for slow requests
        if ($duration > 1000) {
            StructuredLogger::warning('Slow HTTP request detected', $attributes, [
                'performance_issue' => 'slow_request',
                'threshold_exceeded' => '1000ms',
            ]);
        } else {
            StructuredLogger::logWithLevel($level, 'HTTP request completed', $attributes);
        }

        // Log business events for significant endpoints
        $this->logBusinessEvents($request, $response, $duration);
    }

    /**
     * Log request errors with full context
     */
    private function logRequestError(
        Request $request,
        \Throwable $exception,
        float $startTime,
        int $startMemory
    ): void {
        $duration = (microtime(true) - $startTime) * 1000;
        $memoryUsed = memory_get_usage(true) - $startMemory;

        StructuredLogger::error('HTTP request failed', $exception, [
            'http' => [
                'method' => $request->method(),
                'url' => $request->fullUrl(),
                'duration_ms' => round($duration, 2),
            ],
            'performance' => [
                'duration_ms' => round($duration, 2),
                'memory_used_bytes' => $memoryUsed,
            ],
            'request_context' => [
                'path' => $request->path(),
                'query_params' => $request->query(),
                'user_id' => $request->user()?->id,
            ],
        ]);

        // Log security event for suspicious errors
        if ($this->isSuspiciousError($exception, $request)) {
            StructuredLogger::logSecurityEvent(
                'suspicious_request_error',
                'medium',
                [
                    'error_type' => get_class($exception),
                    'error_message' => $exception->getMessage(),
                    'request_path' => $request->path(),
                ],
                $request->user()?->id,
                $request->ip()
            );
        }
    }

    /**
     * Log business events for significant endpoints
     */
    private function logBusinessEvents(Request $request, Response $response, float $duration): void
    {
        $path = $request->path();
        $method = $request->method();
        $statusCode = $response->getStatusCode();

        // API endpoint business events
        if (str_starts_with($path, 'api/')) {
            StructuredLogger::logBusinessEvent(
                'api_request_completed',
                'api_endpoint',
                $path,
                [
                    'method' => $method,
                    'status_code' => $statusCode,
                    'duration_ms' => round($duration, 2),
                    'success' => $statusCode < 400,
                ],
                $request->user()?->id
            );
        }

        // WordPress integration events
        if (str_contains($path, 'wordpress') || str_contains($path, 'posts')) {
            StructuredLogger::logBusinessEvent(
                'wordpress_integration_request',
                'wordpress_api',
                $path,
                [
                    'method' => $method,
                    'status_code' => $statusCode,
                    'duration_ms' => round($duration, 2),
                ],
                $request->user()?->id
            );
        }

        // Authentication events
        if (str_contains($path, 'auth') || str_contains($path, 'login') || str_contains($path, 'register')) {
            $eventType = match (true) {
                str_contains($path, 'login') => 'login_attempt',
                str_contains($path, 'register') => 'registration_attempt',
                str_contains($path, 'logout') => 'logout_attempt',
                default => 'auth_attempt'
            };

            StructuredLogger::logSecurityEvent(
                $eventType,
                $statusCode < 400 ? 'low' : 'medium',
                [
                    'method' => $method,
                    'status_code' => $statusCode,
                    'success' => $statusCode < 400,
                ],
                $request->user()?->id,
                $request->ip()
            );
        }
    }

    /**
     * Restrict headers to minimal allowlist to prevent large payloads and sensitive data leakage
     */
    private function sanitizeHeaders(array $headers): array
    {
        $allowedHeaders = [
            'x-request-id',
            'x-correlation-id',
            'content-type',
            'accept',
            'content-length',
            'user-agent',
        ];

        $filtered = [];

        foreach ($headers as $key => $value) {
            $lowerKey = strtolower($key);

            if (in_array($lowerKey, $allowedHeaders, true)) {
                $filtered[$key] = is_array($value) && count($value) === 1 ? $value[0] : $value;
            }
        }

        return $filtered;
    }

    /**
     * Sanitize query parameters to remove sensitive data
     */
    private function sanitizeQueryParams(array $params): array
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
     * Determine if an error is suspicious and warrants security logging
     */
    private function isSuspiciousError(\Throwable $exception, Request $request): bool
    {
        // SQL injection attempts
        if (str_contains(strtolower($exception->getMessage()), 'sql') &&
            str_contains(strtolower($request->getContent()), 'union select')) {
            return true;
        }

        // Path traversal attempts
        if (str_contains($request->path(), '../') || str_contains($request->path(), '..\\')) {
            return true;
        }

        // Suspicious user agents
        $userAgent = strtolower($request->userAgent() ?? '');
        $suspiciousAgents = ['sqlmap', 'nmap', 'nikto', 'burp', 'scanner'];

        foreach ($suspiciousAgents as $agent) {
            if (str_contains($userAgent, $agent)) {
                return true;
            }
        }

        // High frequency of errors from same IP
        // This could be implemented with rate limiting logic

        return false;
    }
}
