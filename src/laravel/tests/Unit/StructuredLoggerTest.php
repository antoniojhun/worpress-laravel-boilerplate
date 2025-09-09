<?php

use App\Services\StructuredLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    // Freeze time for deterministic timestamps
    Carbon::setTestNow(Carbon::parse('2020-01-01T00:00:00Z'));

    // Ensure a known app key for hashing PII
    config(['app.key' => 'test-salt']);

    // Reset logging to a predictable state for testing
    config(['logging.default' => 'null']);
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * 1) Should initialize context with masked sensitive URL params and hashed user email
 */
test('initializes context with masked URL params and hashed user email', function () {
    Log::spy();

    $url = 'https://example.com/path?token=abc123&email=user@example.com&foo=bar';

    $request = Request::create($url, 'GET', [], [], [], [
        'REMOTE_ADDR' => '203.0.113.42',
        'HTTP_USER_AGENT' => 'PestTestAgent/1.0',
        'HTTP_X_REQUEST_ID' => 'req-123',
    ]);

    // Attach a fake authenticated user
    $request->setUserResolver(function () {
        return (object) [
            'id' => 123,
            'email' => 'user@example.com',
        ];
    });

    $correlationId = StructuredLogger::initializeContext($request);

    // trigger a log to capture merged context
    StructuredLogger::info('Hello world');

    $expectedEmailHash = hash('sha256', 'user@example.com'.config('app.key'));

    Log::shouldHaveReceived('info')->once()->withArgs(function ($message, $context) use ($correlationId, $expectedEmailHash) {
        expect($message)->toBe('Hello world');
        // core correlation fields
        expect($context)->toHaveKey('trace_id')
            ->and($context)->toHaveKey('correlation_id')
            ->and($context['correlation_id'])->toBe($correlationId);

        // request context with masked params
        expect($context)->toHaveKey('request')
            ->and($context['request']['method'])->toBe('GET')
            ->and($context['request']['path'])->toBe('path')
            ->and($context['request']['ip'])->toBe('203.0.113.42')
            ->and($context['request']['user_agent'])->toBe('PestTestAgent/1.0')
            ->and($context['request']['request_id'])->toBe('req-123');

        // ensure token and email are masked while other params preserved
        expect($context['request']['url'])
            ->toContain('token=***')
            ->and($context['request']['url'])->toContain('email=***')
            ->and($context['request']['url'])->toContain('foo=bar');

        // user context with hashed email
        expect($context)->toHaveKey('user')
            ->and($context['user']['id'])->toBe(123)
            ->and($context['user']['email_hash'])->toBe($expectedEmailHash);

        return true;
    });
});

/**
 * 2) Should include exception details and omit stack traces in production
 */
test('error logs include exception details without stack in production', function () {
    Log::spy();

    // Force production environment for this test
    $originalEnv = app()->environment();
    app()['env'] = 'production';

    try {
        $e = new RuntimeException('boom', 123);
        StructuredLogger::error('Failure occurred', $e);

        Log::shouldHaveReceived('error')->once()->withArgs(function ($message, $context) {
            expect($message)->toBe('Failure occurred');
            expect($context)->toHaveKey('error');
            expect($context['error']['type'])->toBe(RuntimeException::class);
            expect($context['error']['message'])->toBe('boom');
            expect($context['error']['code'])->toBe(123);
            // file and line are present
            expect($context['error']['file'])->toBeString();
            expect($context['error']['line'])->toBeInt();
            // stack should NOT be present in production
            expect($context['error'])->not->toHaveKey('stack');

            return true;
        });
    } finally {
        // restore env
        app()['env'] = $originalEnv;
    }
});

/**
 * 3) Should log HTTP operation with proper level and masked query parameters
 */
test('logHttpOperation logs warning for client error and masks sensitive params', function () {
    Log::spy();

    $url = 'https://api.example.com/items?api_key=secret&email=user@example.com&ok=1';

    StructuredLogger::logHttpOperation('get', $url, 404, 25.5);

    Log::shouldHaveReceived('warning')->once()->withArgs(function ($message, $context) {
        expect($message)->toStartWith('HTTP request completed: GET https://api.example.com/items');

        // Validate attributes structure
        expect($context)->toHaveKey('http');
        expect($context['http']['method'])->toBe('GET');
        expect($context['http']['status_code'])->toBe(404);
        expect($context['http']['duration_ms'])->toBe(25.5);

        // Sensitive params masked, other params preserved
        expect($context['http']['url'])->toContain('api_key=***')
            ->and($context['http']['url'])->toContain('email=***')
            ->and($context['http']['url'])->toContain('ok=1');

        return true;
    });
});

/**
 * 4) Should not log for invalid cache operation and should sanitize keys when logging
 */
test('logCacheOperation skips invalid operations and sanitizes keys', function () {
    Log::spy();

    // Invalid operation should not log anything
    StructuredLogger::logCacheOperation('INVALID_OP', 'some key with spaces', null, null, null);
    Log::shouldNotHaveReceived('debug');

    // Valid operation with unsafe/long key should be hashed
    StructuredLogger::logCacheOperation('get', str_repeat('x', 60).' unsafe!* key', true, 12.345, 512);

    Log::shouldHaveReceived('debug')->once()->withArgs(function ($message, $context) {
        expect($message)->toBe('Cache operation: get (HIT)');
        expect($context)->toHaveKey('cache');
        expect($context['cache']['operation'])->toBe('get');
        expect($context['cache']['hit'])->toBeTrue();
        expect($context['cache']['duration_ms'])->toBe(12.35); // rounded
        expect($context['cache']['size_bytes'])->toBe(512);
        expect($context['cache']['key'])->toStartWith('hashed_');

        return true;
    });
});

/**
 * 5) Should time an operation, log start and completion with performance metrics, and return result
 */
test('timeOperation logs start and completion and returns result', function () {
    Log::spy();

    $result = StructuredLogger::timeOperation('compute:answer', function () {
        // Simulate work
        usleep(1000); // 1ms

        return 42;
    });

    expect($result)->toBe(42);

    // Should log a starting debug and a completion info
    Log::shouldHaveReceived('debug')->once()->withArgs(function ($message, $context) {
        expect($message)->toBe('Starting operation: compute:answer');
        expect($context)->toHaveKey('level');
        expect($context['level'])->toBe('DEBUG');

        return true;
    });

    Log::shouldHaveReceived('info')->once()->withArgs(function ($message, $context) {
        expect($message)->toBe('Operation completed: compute:answer');
        expect($context)->toHaveKey('performance');
        expect($context['performance']['operation_name'])->toBe('compute:answer');
        expect($context['performance']['status'])->toBe('success');
        // duration is rounded, ensure it is a float and >= 1ms
        expect($context['performance']['duration_ms'])->toBeFloat()
            ->and($context['performance']['duration_ms'])->toBeGreaterThanOrEqual(1.0);
        expect($context['performance']['memory_used_bytes'])->toBeInt();

        return true;
    });
});
