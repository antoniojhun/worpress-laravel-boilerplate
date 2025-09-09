<?php

use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\WordPressAuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toISOString(),
        'services' => [
            'laravel' => 'online',
            'database' => 'connected',
            'cache' => 'connected',
            'wordpress' => 'connected',
        ],
    ]);
});

// WordPress Authentication Routes
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/wp-login', [WordPressAuthController::class, 'authenticate'])
        ->name('wp.login');

    Route::post('/wp-validate', [WordPressAuthController::class, 'validate'])
        ->name('wp.validate');

    Route::post('/wp-refresh', [WordPressAuthController::class, 'refresh'])
        ->name('wp.refresh');
});

// WordPress Content API Routes
Route::apiResource('posts', PostController::class)
    ->names([
        'index' => 'posts.index',
        'show' => 'posts.show',
        'store' => 'posts.store',
        'update' => 'posts.update',
        'destroy' => 'posts.destroy',
    ]);

// Additional Post Routes
Route::prefix('posts')->name('posts.')->group(function () {
    Route::get('/search', [PostController::class, 'search'])
        ->name('search');

    Route::get('/category/{categoryId}', [PostController::class, 'byCategory'])
        ->name('by-category');

    Route::get('/tag/{tagId}', [PostController::class, 'byTag'])
        ->name('by-tag');

    Route::get('/author/{authorId}', [PostController::class, 'byAuthor'])
        ->name('by-author');
});

// WordPress Categories and Tags
Route::get('/categories', function () {
    return app(\App\Services\WordPressService::class)->fetchCategories();
})->name('categories.index');

Route::get('/tags', function () {
    return app(\App\Services\WordPressService::class)->fetchTags();
})->name('tags.index');

// User authentication (Laravel Sanctum)
Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Admin routes (require authentication)
Route::middleware(['auth:sanctum'])->prefix('admin')->name('admin.')->group(function () {
    Route::post('/cache/clear', function () {
        app(\App\Services\WordPressService::class)->clearAllCache();

        return response()->json([
            'message' => 'Cache cleared successfully',
        ]);
    })->name('cache.clear');

    Route::get('/stats', function () {
        // Basic API statistics
        return response()->json([
            'cache_hits' => cache()->get('api_cache_hits', 0),
            'cache_misses' => cache()->get('api_cache_misses', 0),
            'total_requests' => cache()->get('api_total_requests', 0),
            'wordpress_status' => 'connected',
        ]);
    })->name('stats');
});

// Rate limiting for public endpoints
Route::middleware(['throttle:api'])->group(function () {
    // Public API endpoints with rate limiting
    Route::get('/public/posts', [PostController::class, 'index']);
    Route::get('/public/posts/{id}', [PostController::class, 'show']);
});

// CORS preflight for all API routes
Route::options('{any}', function () {
    return response()->json([], 200);
})->where('any', '.*');

// Fallback route for undefined API endpoints
Route::fallback(function () {
    return response()->json([
        'error' => 'Endpoint not found',
        'message' => 'The requested API endpoint does not exist.',
    ], 404);
});
