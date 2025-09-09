<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WordPressIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Mock WordPress API responses
        Http::fake([
            '*/wp-json/wp/v2/posts*' => Http::response([
                [
                    'id' => 1,
                    'title' => ['rendered' => 'Sample Post'],
                    'content' => ['rendered' => '<p>Sample content</p>'],
                    'excerpt' => ['rendered' => '<p>Sample excerpt</p>'],
                    'slug' => 'sample-post',
                    'status' => 'publish',
                    'date' => '2023-01-01T00:00:00',
                    'featured_media' => 0,
                    'categories' => [1],
                    'tags' => [1, 2],
                ],
            ], 200, ['Content-Type' => 'application/json']),

            '*/wp-json/wp/v2/posts' => Http::response([
                'id' => 2,
                'title' => ['rendered' => 'New Post'],
                'slug' => 'new-post',
            ], 201, ['Content-Type' => 'application/json']),

            '*/wp-json/jwt-auth/v1/token' => Http::response([
                'token' => 'mock-jwt-token',
                'user_email' => 'test@example.com',
                'user_nicename' => 'testuser',
                'user_display_name' => 'Test User',
            ], 200),
        ]);
    }

    /** @test */
    public function it_can_fetch_wordpress_posts()
    {
        $response = $this->getJson('/api/posts');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'content',
                        'excerpt',
                        'slug',
                        'status',
                        'published_at',
                    ],
                ],
                'meta' => [
                    'current_page',
                    'per_page',
                ],
            ])
            ->assertJson([
                'data' => [
                    [
                        'title' => 'Sample Post',
                        'slug' => 'sample-post',
                    ],
                ],
            ]);
    }

    /** @test */
    public function it_caches_wordpress_posts()
    {
        // First request should hit the API
        $response1 = $this->getJson('/api/posts');
        $response1->assertStatus(200);

        // Mock a different response
        Http::fake([
            '*/wp-json/wp/v2/posts*' => Http::response([
                [
                    'id' => 99,
                    'title' => ['rendered' => 'Different Post'],
                    'slug' => 'different-post',
                ],
            ], 200),
        ]);

        // Second request should return cached data
        $response2 = $this->getJson('/api/posts');
        $response2->assertStatus(200)
            ->assertJson([
                'data' => [
                    [
                        'title' => 'Sample Post', // Should still be the original
                        'slug' => 'sample-post',
                    ],
                ],
            ]);
    }

    /** @test */
    public function it_filters_posts_by_category()
    {
        Http::fake([
            '*/wp-json/wp/v2/posts*' => Http::response([
                ['id' => 1, 'title' => ['rendered' => 'Test Post'], 'categories' => [1]],
            ], 200),
        ]);

        $response = $this->getJson('/api/posts?categories=1');

        $response->assertStatus(200);

        // Verify the request was made with category filter
        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'categories=1');
        });
    }

    /** @test */
    public function it_paginates_wordpress_posts()
    {
        $response = $this->getJson('/api/posts?page=2&per_page=5');

        $response->assertStatus(200)
            ->assertJson([
                'meta' => [
                    'current_page' => 2,
                    'per_page' => 5,
                ],
            ]);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'per_page=5') &&
                   str_contains($request->url(), 'page=2');
        });
    }
}
