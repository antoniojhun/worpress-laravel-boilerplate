<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WordPressPostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        // Handle both array and object data formats
        $data = is_array($this->resource) ? $this->resource : (array) $this->resource;

        return [
            'id' => $data['id'] ?? null,
            'title' => $this->extractRendered($data['title'] ?? ''),
            'content' => $this->extractRendered($data['content'] ?? ''),
            'excerpt' => $this->extractRendered($data['excerpt'] ?? ''),
            'slug' => $data['slug'] ?? null,
            'status' => $data['status'] ?? 'publish',
            'published_at' => $this->formatDate($data['date'] ?? null),
            'modified_at' => $this->formatDate($data['modified'] ?? null),
            'author' => [
                'id' => $data['author'] ?? null,
                'name' => $data['author_name'] ?? null,
            ],
            'featured_image' => $this->formatFeaturedImage($data),
            'categories' => $this->formatCategories($data['categories'] ?? []),
            'tags' => $this->formatTags($data['tags'] ?? []),
            'meta' => [
                'comment_status' => $data['comment_status'] ?? 'closed',
                'ping_status' => $data['ping_status'] ?? 'closed',
                'word_count' => $this->calculateWordCount($this->extractRendered($data['content'] ?? '')),
                'reading_time' => $this->calculateReadingTime($this->extractRendered($data['content'] ?? '')),
            ],
            'seo' => [
                'meta_description' => $data['yoast_meta_description'] ?? $this->generateMetaDescription($data),
                'focus_keywords' => $data['yoast_focus_keywords'] ?? [],
                'canonical_url' => $data['link'] ?? null,
            ],
            '_links' => [
                'self' => $data['link'] ?? null,
                'edit' => $data['_links']['edit'][0]['href'] ?? null,
            ],
        ];
    }

    /**
     * Extract rendered content from WordPress format.
     */
    private function extractRendered($content): string
    {
        if (is_array($content) && isset($content['rendered'])) {
            return $content['rendered'];
        }

        return (string) $content;
    }

    /**
     * Format date to ISO 8601 format.
     */
    private function formatDate(?string $date): ?string
    {
        if (! $date) {
            return null;
        }

        try {
            return \Carbon\Carbon::parse($date)->toISOString();
        } catch (\Exception $e) {
            return $date;
        }
    }

    /**
     * Format featured image information.
     */
    private function formatFeaturedImage(array $data): ?array
    {
        $featuredMedia = $data['featured_media'] ?? 0;

        if (! $featuredMedia) {
            return null;
        }

        return [
            'id' => $featuredMedia,
            'url' => $data['featured_image_url'] ?? null,
            'alt' => $data['featured_image_alt'] ?? null,
            'caption' => $data['featured_image_caption'] ?? null,
        ];
    }

    /**
     * Format categories information.
     */
    private function formatCategories(array $categories): array
    {
        if (empty($categories)) {
            return [];
        }

        return collect($categories)->map(function ($category) {
            if (is_array($category)) {
                return [
                    'id' => $category['id'] ?? null,
                    'name' => $category['name'] ?? null,
                    'slug' => $category['slug'] ?? null,
                ];
            }

            return [
                'id' => $category,
                'name' => null,
                'slug' => null,
            ];
        })->toArray();
    }

    /**
     * Format tags information.
     */
    private function formatTags(array $tags): array
    {
        if (empty($tags)) {
            return [];
        }

        return collect($tags)->map(function ($tag) {
            if (is_array($tag)) {
                return [
                    'id' => $tag['id'] ?? null,
                    'name' => $tag['name'] ?? null,
                    'slug' => $tag['slug'] ?? null,
                ];
            }

            return [
                'id' => $tag,
                'name' => null,
                'slug' => null,
            ];
        })->toArray();
    }

    /**
     * Calculate word count from content.
     */
    private function calculateWordCount(string $content): int
    {
        $plainText = strip_tags($content);
        $words = str_word_count($plainText);

        return $words;
    }

    /**
     * Calculate reading time in minutes.
     */
    private function calculateReadingTime(string $content): int
    {
        $wordCount = $this->calculateWordCount($content);
        $readingTime = ceil($wordCount / 200); // Average reading speed: 200 words per minute

        return max(1, $readingTime);
    }

    /**
     * Generate meta description from content if not provided.
     */
    private function generateMetaDescription(array $data): string
    {
        $content = $this->extractRendered($data['content'] ?? '');
        $excerpt = $this->extractRendered($data['excerpt'] ?? '');

        $text = $excerpt ?: $content;
        $plainText = strip_tags($text);

        return substr($plainText, 0, 160);
    }
}
