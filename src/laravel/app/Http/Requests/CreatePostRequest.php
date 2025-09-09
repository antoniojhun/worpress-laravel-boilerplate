<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CreatePostRequest extends FormRequest
{
    /**
     * Determine if the user is authorised to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255|regex:/^[a-zA-Z0-9\s\-_.,!?\'"()]+$/',
            'content' => 'required|string|max:50000',
            'status' => 'required|in:publish,draft,private,pending',
            'categories' => 'sometimes|array|max:10',
            'categories.*' => 'integer|min:1',
            'tags' => 'sometimes|array|max:20',
            'tags.*' => 'string|max:50|regex:/^[a-zA-Z0-9\s\-_]+$/',
            'excerpt' => 'sometimes|string|max:1000',
            'featured_media' => 'sometimes|integer|min:0',
            'meta_description' => 'sometimes|string|max:160',
            'slug' => 'sometimes|string|max:200|regex:/^[a-z0-9\-]+$/',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Post title is required.',
            'title.regex' => 'Post title contains invalid characters.',
            'content.required' => 'Post content is required.',
            'content.max' => 'Post content is too long (maximum 50,000 characters).',
            'status.in' => 'Post status must be one of: publish, draft, private, pending.',
            'categories.max' => 'You can select a maximum of 10 categories.',
            'tags.max' => 'You can add a maximum of 20 tags.',
            'tags.*.regex' => 'Tag names can only contain letters, numbers, spaces, hyphens, and underscores.',
            'excerpt.max' => 'Excerpt is too long (maximum 1,000 characters).',
            'meta_description.max' => 'Meta description is too long (maximum 160 characters).',
            'slug.regex' => 'Slug can only contain lowercase letters, numbers, and hyphens.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        if ($this->has('title')) {
            $data['title'] = strip_tags($this->title);
        }

        if ($this->has('content')) {
            $data['content'] = $this->sanitizeContent($this->content);
        }

        if ($this->has('excerpt')) {
            $data['excerpt'] = strip_tags($this->excerpt);
        }

        if ($this->has('meta_description')) {
            $data['meta_description'] = strip_tags($this->meta_description);
        }

        if ($this->has('slug') || $this->has('title')) {
            $data['slug'] = $this->generateSlug($this->slug ?? $this->title ?? '');
        }

        $this->merge($data);
    }

    /**
     * Sanitize content while preserving allowed HTML tags.
     */
    private function sanitizeContent(string $content): string
    {
        $allowedTags = '<p><br><strong><em><ul><ol><li><a><img><h1><h2><h3><h4><h5><h6><blockquote><pre><code>';

        return strip_tags($content, $allowedTags);
    }

    /**
     * Generate a URL-friendly slug from title if not provided.
     */
    private function generateSlug(string $text): string
    {
        if (empty($text)) {
            return '';
        }

        // Convert to lowercase and replace spaces/special chars with hyphens
        $slug = strtolower($text);
        $slug = preg_replace('/[^\w\s\-]/', '', $slug);
        $slug = preg_replace('/[\s_\-]+/', '-', $slug);
        $slug = trim($slug, '-');

        return substr($slug, 0, 200);
    }

    /**
     * Get validated data with additional processing.
     */
    public function validated($key = null, $default = null): array
    {
        $data = parent::validated($key, $default);

        // Ensure categories and tags are arrays
        $data['categories'] = $data['categories'] ?? [];
        $data['tags'] = $data['tags'] ?? [];

        // Set default excerpt if not provided
        if (empty($data['excerpt']) && ! empty($data['content'])) {
            $data['excerpt'] = $this->generateExcerpt($data['content']);
        }

        return $data;
    }

    /**
     * Generate excerpt from content if not provided.
     */
    private function generateExcerpt(string $content): string
    {
        $plainText = strip_tags($content);
        $excerpt = substr($plainText, 0, 150);

        // Cut at word boundary
        $lastSpace = strrpos($excerpt, ' ');
        if ($lastSpace !== false && $lastSpace > 100) {
            $excerpt = substr($excerpt, 0, $lastSpace);
        }

        return $excerpt.'...';
    }
}
