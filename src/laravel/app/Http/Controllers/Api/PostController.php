<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreatePostRequest;
use App\Http\Resources\WordPressPostResource;
use App\Services\StructuredLogger;
use App\Services\WordPressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function __construct(
        private WordPressService $wordpressService
    ) {
        $this->middleware('auth:sanctum')->only(['store', 'update', 'destroy']);
    }

    public function index(Request $request): JsonResponse
    {
        return StructuredLogger::timeOperation(
            'posts_index_request',
            function () use ($request) {
                // SECURITY: Enforce strict pagination limits to prevent N+1 issues
                $perPage = min(50, max(1, (int) $request->get('per_page', 10))); // Max 50 per page
                $page = min(100, max(1, (int) $request->get('page', 1))); // Max page 100

                $params = [
                    'per_page' => $perPage,
                    'page' => $page,
                    'categories' => $request->get('categories'),
                    'tags' => $request->get('tags'),
                    'search' => $request->get('search'),
                ];

                StructuredLogger::logBusinessEvent(
                    'posts_index_requested',
                    'api_request',
                    'posts_collection',
                    [
                        'pagination' => [
                            'page' => $params['page'],
                            'per_page' => $params['per_page'],
                        ],
                        'filters' => [
                            'categories' => $params['categories'],
                            'tags' => $params['tags'],
                            'search' => $params['search'],
                        ],
                    ],
                    $request->user()?->id
                );

                try {
                    $posts = $this->wordpressService->fetchPosts($params);

                    $transformedPosts = collect($posts)->map(function ($post) {
                        return new WordPressPostResource($post);
                    })->toArray();

                    $response = [
                        'data' => $transformedPosts,
                        'meta' => [
                            'current_page' => (int) $request->get('page', 1),
                            'per_page' => (int) $request->get('per_page', 10),
                            'total_posts' => count($transformedPosts),
                        ],
                    ];

                    StructuredLogger::logBusinessEvent(
                        'posts_index_successful',
                        'api_response',
                        'posts_collection',
                        [
                            'posts_returned' => count($transformedPosts),
                            'response_size_bytes' => strlen(json_encode($response)),
                        ],
                        $request->user()?->id
                    );

                    return response()->json($response);

                } catch (\Exception $e) {
                    StructuredLogger::error('Posts index request failed', $e, [
                        'api' => [
                            'endpoint' => '/api/posts',
                            'method' => 'GET',
                            'params' => $params,
                        ],
                        'user_context' => [
                            'user_id' => $request->user()?->id,
                            'ip' => $request->ip(),
                        ],
                    ]);

                    return response()->json([
                        'error' => 'WordPress service unavailable',
                        'message' => app()->environment('production') ? 'Service temporarily unavailable' : $e->getMessage(),
                    ], 503);
                }
            },
            [
                'operation_type' => 'api_request',
                'endpoint' => 'posts.index',
                'user_id' => $request->user()?->id,
            ]
        );
    }

    public function show(int $id): JsonResponse
    {
        try {
            $post = $this->wordpressService->fetchPost($id);

            return response()->json([
                'data' => new WordPressPostResource($post),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Post not found',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function store(CreatePostRequest $request): JsonResponse
    {
        try {
            $post = $this->wordpressService->createPost($request->validated());

            return response()->json([
                'data' => new WordPressPostResource($post),
                'message' => 'Post created successfully',
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to create post',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function update(CreatePostRequest $request, int $id): JsonResponse
    {
        try {
            $post = $this->wordpressService->updatePost($id, $request->validated());

            return response()->json([
                'data' => new WordPressPostResource($post),
                'message' => 'Post updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to update post',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $this->wordpressService->deletePost($id);

            return response()->json([
                'message' => 'Post deleted successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Failed to delete post',
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
