<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WordPressService
{
    private string $baseUrl;

    private ?string $authToken;

    private int $timeout;

    private int $cacheTimeout;

    public function __construct()
    {
        $this->baseUrl = config('services.wordpress.url', 'http://wordpress');
        $this->authToken = config('services.wordpress.token');
        $this->timeout = config('services.wordpress.timeout', 30);
        $this->cacheTimeout = config('services.wordpress.cache_timeout', 300);
    }

    public function fetchPosts(array $params = []): array
    {
        $cacheKey = 'wp_posts_'.md5(serialize($params));

        return StructuredLogger::timeOperation(
            'wordpress_fetch_posts',
            function () use ($cacheKey, $params) {
                $wasMiss = false;

                // Use tagged cache for better invalidation
                $result = Cache::tags(['wordpress', 'posts'])->remember($cacheKey, $this->cacheTimeout, function () use ($params, &$wasMiss) {
                    $wasMiss = true; // Flag that cache was missed
                    $queryParams = $this->buildPostsQuery($params);

                    try {
                        $startTime = microtime(true);
                        $response = $this->makeRequest('GET', '/wp-json/wp/v2/posts', $queryParams);
                        $duration = (microtime(true) - $startTime) * 1000;

                        if ($response->successful()) {
                            $data = $response->json();

                            StructuredLogger::logHttpOperation(
                                'GET',
                                $this->baseUrl.'/wp-json/wp/v2/posts',
                                $response->status(),
                                $duration,
                                strlen($response->body()),
                                strlen(json_encode($queryParams))
                            );

                            StructuredLogger::logBusinessEvent(
                                'posts_fetched',
                                'wordpress_posts',
                                'collection',
                                [
                                    'posts_count' => count($data),
                                    'query_params' => $queryParams,
                                    'cache_stored' => true,
                                ]
                            );

                            return $data;
                        }

                        $this->handleApiError($response, 'Failed to fetch posts');
                    } catch (\Exception $e) {
                        StructuredLogger::error('WordPress API error during posts fetch', $e, [
                            'wordpress' => [
                                'operation' => 'fetch_posts',
                                'params' => $params,
                                'url' => $this->baseUrl.'/wp-json/wp/v2/posts',
                            ],
                        ]);

                        throw new \Exception('WordPress service unavailable: '.$e->getMessage());
                    }
                });

                // Log cache operation result based on whether closure executed
                StructuredLogger::logCacheOperation('get', $cacheKey, ! $wasMiss);

                return $result;
            },
            [
                'operation_type' => 'wordpress_api',
                'entity_type' => 'posts',
                'cache_key' => $cacheKey,
            ]
        );
    }

    public function fetchPost(int $id): array
    {
        $cacheKey = "wp_post_{$id}";

        return Cache::tags(['wordpress', 'posts', "post:{$id}"])->remember($cacheKey, $this->cacheTimeout, function () use ($id) {
            try {
                $response = $this->makeRequest('GET', "/wp-json/wp/v2/posts/{$id}");

                if ($response->successful()) {
                    return $response->json();
                }

                $this->handleApiError($response, "Post with ID {$id} not found");
            } catch (\Exception $e) {
                Log::error("WordPress API error fetching post {$id}: ".$e->getMessage());

                throw new \Exception("Failed to fetch post: {$e->getMessage()}");
            }
        });
    }

    public function createPost(array $postData): array
    {
        try {
            $response = $this->makeRequest('POST', '/wp-json/wp/v2/posts', [], $postData);

            if ($response->successful()) {
                $this->clearPostsCache();

                return $response->json();
            }

            $this->handleApiError($response, 'Failed to create post');
        } catch (\Exception $e) {
            Log::error('WordPress API error creating post: '.$e->getMessage(), [
                'post_data' => $postData,
            ]);

            throw new \Exception("Failed to create post: {$e->getMessage()}");
        }
    }

    public function updatePost(int $id, array $postData): array
    {
        try {
            $response = $this->makeRequest('POST', "/wp-json/wp/v2/posts/{$id}", [], $postData);

            if ($response->successful()) {
                $this->clearPostCache($id);
                $this->clearPostsCache();

                return $response->json();
            }

            $this->handleApiError($response, "Failed to update post {$id}");
        } catch (\Exception $e) {
            Log::error("WordPress API error updating post {$id}: ".$e->getMessage(), [
                'post_data' => $postData,
            ]);

            throw new \Exception("Failed to update post: {$e->getMessage()}");
        }
    }

    public function deletePost(int $id): bool
    {
        try {
            $response = $this->makeRequest('DELETE', "/wp-json/wp/v2/posts/{$id}");

            if ($response->successful()) {
                $this->clearPostCache($id);
                $this->clearPostsCache();

                return true;
            }

            $this->handleApiError($response, "Failed to delete post {$id}");
        } catch (\Exception $e) {
            Log::error("WordPress API error deleting post {$id}: ".$e->getMessage());

            throw new \Exception("Failed to delete post: {$e->getMessage()}");
        }
    }

    public function fetchCategories(): array
    {
        $cacheKey = 'wp_categories';

        return Cache::tags(['wordpress', 'categories'])->remember($cacheKey, $this->cacheTimeout * 2, function () {
            try {
                $response = $this->makeRequest('GET', '/wp-json/wp/v2/categories', [
                    'per_page' => 100,
                    'orderby' => 'name',
                    'order' => 'asc',
                ]);

                if ($response->successful()) {
                    return $response->json();
                }

                $this->handleApiError($response, 'Failed to fetch categories');
            } catch (\Exception $e) {
                Log::error('WordPress API error fetching categories: '.$e->getMessage());

                throw new \Exception("Failed to fetch categories: {$e->getMessage()}");
            }
        });
    }

    public function fetchTags(): array
    {
        $cacheKey = 'wp_tags';

        return Cache::tags(['wordpress', 'tags'])->remember($cacheKey, $this->cacheTimeout * 2, function () {
            try {
                $response = $this->makeRequest('GET', '/wp-json/wp/v2/tags', [
                    'per_page' => 100,
                    'orderby' => 'name',
                    'order' => 'asc',
                ]);

                if ($response->successful()) {
                    return $response->json();
                }

                $this->handleApiError($response, 'Failed to fetch tags');
            } catch (\Exception $e) {
                Log::error('WordPress API error fetching tags: '.$e->getMessage());

                throw new \Exception("Failed to fetch tags: {$e->getMessage()}");
            }
        });
    }

    private function buildPostsQuery(array $params): array
    {
        $query = [];

        if (! empty($params['per_page'])) {
            $query['per_page'] = min(100, max(1, (int) $params['per_page']));
        }

        if (! empty($params['page'])) {
            $query['page'] = max(1, (int) $params['page']);
        }

        if (! empty($params['categories'])) {
            $query['categories'] = is_array($params['categories'])
                ? implode(',', $params['categories'])
                : $params['categories'];
        }

        if (! empty($params['tags'])) {
            $query['tags'] = is_array($params['tags'])
                ? implode(',', $params['tags'])
                : $params['tags'];
        }

        if (! empty($params['search'])) {
            $query['search'] = $params['search'];
        }

        if (! empty($params['status'])) {
            $query['status'] = $params['status'];
        }

        if (! empty($params['orderby'])) {
            $query['orderby'] = $params['orderby'];
        }

        if (! empty($params['order'])) {
            $query['order'] = $params['order'];
        }

        return $query;
    }

    private function makeRequest(string $method, string $endpoint, array $query = [], array $data = []): Response
    {
        $url = $this->baseUrl.$endpoint;

        $httpClient = Http::timeout($this->timeout);

        if ($this->authToken) {
            $httpClient = $httpClient->withHeaders([
                'Authorization' => 'Bearer '.$this->authToken,
            ]);
        }

        $httpClient = $httpClient->withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ]);

        switch (strtoupper($method)) {
            case 'GET':
                return $httpClient->get($url, $query);
            case 'POST':
                return $httpClient->post($url.'?'.http_build_query($query), $data);
            case 'PUT':
                return $httpClient->put($url.'?'.http_build_query($query), $data);
            case 'DELETE':
                return $httpClient->delete($url, $query);
            default:
                throw new \InvalidArgumentException("Unsupported HTTP method: {$method}");
        }
    }

    private function handleApiError(Response $response, string $defaultMessage): void
    {
        $statusCode = $response->status();
        $body = $response->json();

        // Always log the detailed error for debugging
        $detailedMessage = $body['message'] ?? $defaultMessage;
        Log::warning("WordPress API error: {$statusCode} - {$detailedMessage}", [
            'response_body' => $body,
            'status_code' => $statusCode,
        ]);

        // In production, only show generic messages to prevent information disclosure
        $message = app()->environment('production')
            ? $defaultMessage
            : $detailedMessage;

        throw new \Exception($message, $statusCode);
    }

    private function clearPostsCache(): void
    {
        Cache::tags(['wordpress', 'posts'])->flush();

        if (config('cache.default') === 'redis') {
            $keys = Cache::getRedis()->keys('*wp_posts_*');
            if (! empty($keys)) {
                Cache::getRedis()->del($keys);
            }
        }
    }

    private function clearPostCache(int $id): void
    {
        $cacheKey = "wp_post_{$id}";
        Cache::tags(['wordpress', 'posts', "post:{$id}"])->forget($cacheKey);
    }

    public function clearAllCache(): void
    {
        Cache::tags(['wordpress'])->flush();

        if (config('cache.default') === 'redis') {
            $patterns = ['wp_*', 'wordpress_*'];

            foreach ($patterns as $pattern) {
                $keys = Cache::getRedis()->keys($pattern);
                if (! empty($keys)) {
                    Cache::getRedis()->del($keys);
                }
            }
        }
    }
}
