<?php

namespace Tests\Unit;

use App\Filament\Resources\Products\ProductResource;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class ProductJsonImportTest extends TestCase
{
    public function test_partial_import_accepts_supported_single_field_and_rejects_unknown_only_payload(): void
    {
        $this->assertSame([], $this->validate(['meta_title_ar' => 'عنوان عربي'], 'partial'));
        $this->assertContains('Partial import must contain at least one supported field.', $this->validate(['unknown' => 'value'], 'partial'));
    }

    public function test_replace_import_requires_core_english_fields(): void
    {
        $errors = $this->validate(['meta_title' => 'SEO title'], 'replace');

        $this->assertContains('name is required.', $errors);
        $this->assertContains('description is required.', $errors);
        $this->assertSame([], $this->validate(['name' => 'Wallet', 'description' => 'Description'], 'replace'));
    }

    public function test_partial_import_preserves_omitted_fields_and_explicit_empty_repeater_clears_it(): void
    {
        $state = [
            'name' => 'Existing product',
            'description' => 'Existing description',
            'sku' => 'AL-WAL-HRB-0001',
            'details' => [['detail' => 'Existing detail']],
        ];
        $set = function (string $field, mixed $value) use (&$state): void {
            $state[$field] = $value;
        };
        $get = fn (string $field): mixed => $state[$field] ?? null;

        $method = new ReflectionMethod(ProductResource::class, 'fillProductJsonFields');
        $method->invoke(null, $set, $get, ['meta_title_ar' => 'عنوان عربي']);

        $this->assertSame('Existing product', $state['name']);
        $this->assertSame('Existing description', $state['description']);
        $this->assertCount(1, $state['details']);

        $method->invoke(null, $set, $get, ['details' => []]);
        $this->assertSame([], $state['details']);
    }

    public function test_replace_import_honors_explicit_empty_repeater_arrays(): void
    {
        $state = [
            'sku' => 'AL-WAL-HRB-0001',
            'price' => '20.000',
            'cta_type' => 'add_to_cart',
            'details' => [['detail' => 'Existing detail']],
            'colors' => [['name' => 'Brown', 'hex' => '#8B4513']],
            'specifications' => [['label' => 'Material', 'value' => 'Leather']],
            'faqs' => [['question' => 'Question', 'answer' => 'Answer']],
        ];
        $set = function (string $field, mixed $value) use (&$state): void {
            $state[$field] = $value;
        };
        $get = fn (string $field): mixed => $state[$field] ?? null;

        $method = new ReflectionMethod(ProductResource::class, 'fillAiFields');
        $method->invoke(null, $set, $get, [
            'name' => 'Wallet',
            'description' => 'Description',
            'details' => [],
            'colors' => [],
            'specifications' => [],
            'faqs' => [],
        ], []);

        $this->assertSame([], $state['details']);
        $this->assertSame([], $state['colors']);
        $this->assertSame([], $state['specifications']);
        $this->assertSame([], $state['faqs']);
    }

    public function test_partial_and_replace_imports_preserve_an_existing_slug(): void
    {
        $state = [
            'slug' => 'protected-product-url',
            'sku' => 'AL-WAL-HRB-0001',
            'price' => '20.000',
            'cta_type' => 'add_to_cart',
        ];
        $set = function (string $field, mixed $value) use (&$state): void {
            $state[$field] = $value;
        };
        $get = fn (string $field): mixed => $state[$field] ?? null;

        $partial = new ReflectionMethod(ProductResource::class, 'fillProductJsonFields');
        $partial->invoke(null, $set, $get, ['name' => 'Updated Product Name'], 'protected-product-url');
        $this->assertSame('protected-product-url', $state['slug']);

        $replace = new ReflectionMethod(ProductResource::class, 'fillAiFields');
        $replace->invoke(null, $set, $get, [
            'name' => 'Replacement Product Name',
            'description' => 'Replacement description',
            'slug' => 'protected-product-url',
        ], [], 'protected-product-url');
        $this->assertSame('protected-product-url', $state['slug']);
    }

    public function test_import_rejects_an_attempt_to_replace_an_existing_slug(): void
    {
        foreach (['partial', 'replace'] as $mode) {
            $errors = $this->validate([
                'name' => 'Updated Product',
                'description' => 'Updated description',
                'slug' => 'different-product-url',
            ], $mode, 'protected-product-url');

            $this->assertContains(
                "slug cannot replace the existing protected URL slug 'protected-product-url'.",
                $errors,
            );
        }
    }

    private function validate(array $data, string $mode, ?string $existingSlug = null): array
    {
        $method = new ReflectionMethod(ProductResource::class, 'validateProductJsonPayload');

        return $method->invoke(null, $data, $mode, $existingSlug);
    }
}
