<?php

namespace Tests\Unit;

use App\Filament\Resources\Blog\PostResource;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class PostJsonImportTest extends TestCase
{
    public function test_partial_import_accepts_localized_content_and_rejects_unknown_only_payload(): void
    {
        $this->assertSame([], $this->validate(['content_ar' => '<p>محتوى عربي</p>'], 'partial'));
        $this->assertSame([], $this->validate(['content_bn' => '<p>বাংলা বিষয়বস্তু</p>'], 'partial'));
        $this->assertContains('Partial import must contain at least one supported field.', $this->validate(['unknown' => 'value'], 'partial'));
    }

    public function test_replace_import_requires_core_english_fields(): void
    {
        $errors = $this->validate(['meta_title' => 'SEO title'], 'replace');

        $this->assertContains('title is required.', $errors);
        $this->assertContains('excerpt is required.', $errors);
        $this->assertContains('content is required.', $errors);
        $this->assertSame([], $this->validate([
            'title' => 'Article',
            'excerpt' => 'Summary',
            'content' => '<p>Body</p>',
        ], 'replace'));
    }

    public function test_partial_import_preserves_omitted_fields(): void
    {
        $state = [
            'title' => 'Existing title',
            'content' => '<p>Existing body</p>',
        ];
        $set = function (string $field, mixed $value) use (&$state): void {
            $state[$field] = $value;
        };

        $method = new ReflectionMethod(PostResource::class, 'fillPostJsonFields');
        $method->invoke(null, $set, ['meta_title_ar' => 'عنوان عربي']);

        $this->assertSame('Existing title', $state['title']);
        $this->assertSame('<p>Existing body</p>', $state['content']);
        $this->assertSame('عنوان عربي', $state['meta_title_ar']);
    }

    public function test_featured_image_metadata_accepts_localized_values_and_explicit_nulls(): void
    {
        $payload = [
            'featured_image_alt' => 'English image description',
            'featured_image_alt_ar' => 'وصف الصورة بالعربية',
            'featured_image_alt_bn' => 'বাংলা ছবির বর্ণনা',
            'featured_image_caption' => null,
            'featured_image_caption_ar' => '',
            'featured_image_caption_bn' => 'বাংলা ক্যাপশন',
            'featured_image_source' => 'ai_generated',
        ];

        $this->assertSame([], $this->validate($payload, 'partial'));

        $state = ['featured_image_caption' => 'Existing caption'];
        $set = function (string $field, mixed $value) use (&$state): void {
            $state[$field] = $value;
        };
        $method = new ReflectionMethod(PostResource::class, 'fillPostJsonFields');
        $method->invoke(null, $set, ['featured_image_caption' => null]);

        $this->assertArrayHasKey('featured_image_caption', $state);
        $this->assertNull($state['featured_image_caption']);
    }

    public function test_featured_image_metadata_rejects_invalid_types_lengths_and_sources(): void
    {
        $errors = $this->validate([
            'featured_image_alt_ar' => str_repeat('ا', 126),
            'featured_image_caption_bn' => str_repeat('ক', 501),
            'featured_image_alt_bn' => ['not', 'a', 'string'],
            'featured_image_source' => 'unknown',
        ], 'partial');

        $this->assertContains('featured_image_alt_ar should be 125 characters or less.', $errors);
        $this->assertContains('featured_image_caption_bn should be 500 characters or less.', $errors);
        $this->assertContains('featured_image_alt_bn must be a string or null.', $errors);
        $this->assertContains('featured_image_source must be photograph, ai_generated, or null.', $errors);
    }

    public function test_import_payload_sanitizes_each_supported_language_body(): void
    {
        $method = new ReflectionMethod(PostResource::class, 'sanitizePostJsonPayload');
        $data = $method->invoke(null, [
            'content' => '<p onclick="alert(1)">English</p>',
            'content_ar' => '<script>alert(1)</script><p>العربية</p>',
            'content_bn' => '<a href="javascript:alert(1)">বাংলা</a>',
        ]);

        $this->assertStringNotContainsString('onclick', $data['content']);
        $this->assertStringNotContainsString('<script', $data['content_ar']);
        $this->assertStringNotContainsString('javascript:', $data['content_bn']);
        $this->assertStringContainsString('العربية', $data['content_ar']);
        $this->assertStringContainsString('বাংলা', $data['content_bn']);
    }

    public function test_partial_and_replace_imports_preserve_an_existing_slug(): void
    {
        $state = ['slug' => 'protected-blog-url'];
        $set = function (string $field, mixed $value) use (&$state): void {
            $state[$field] = $value;
        };

        $partial = new ReflectionMethod(PostResource::class, 'fillPostJsonFields');
        $partial->invoke(null, $set, ['title' => 'Updated Blog Title'], 'protected-blog-url');
        $this->assertSame('protected-blog-url', $state['slug']);

        $replace = new ReflectionMethod(PostResource::class, 'fillAiFields');
        $replace->invoke(null, $set, [
            'title' => 'Replacement Blog Title',
            'excerpt' => 'Replacement summary',
            'content' => '<p>Replacement content</p>',
            'slug' => 'protected-blog-url',
        ], 'protected-blog-url');
        $this->assertSame('protected-blog-url', $state['slug']);
    }

    public function test_import_rejects_an_attempt_to_replace_an_existing_slug(): void
    {
        foreach (['partial', 'replace'] as $mode) {
            $errors = $this->validate([
                'title' => 'Updated Blog Title',
                'excerpt' => 'Updated summary',
                'content' => '<p>Updated content</p>',
                'slug' => 'different-blog-url',
            ], $mode, 'protected-blog-url');

            $this->assertContains(
                "slug cannot replace the existing protected URL slug 'protected-blog-url'.",
                $errors,
            );
        }
    }

    private function validate(array $data, string $mode, ?string $existingSlug = null): array
    {
        $method = new ReflectionMethod(PostResource::class, 'validatePostJsonPayload');

        return $method->invoke(null, $data, $mode, $existingSlug);
    }
}
