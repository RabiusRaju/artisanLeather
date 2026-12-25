<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Post;
use App\Models\Product;
use App\Support\ContentJsonImport;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use RuntimeException;

class StagingContentImporter
{
    public function __construct(private DatabaseManager $database) {}

    public function import(string $type, array $payload, string $mode, ?int $recordId, ?string $category, bool $execute): array
    {
        if (! in_array($mode, ['replace', 'partial'], true)) {
            throw new RuntimeException('Mode must be replace or partial.');
        }
        if ($mode === 'partial' && ! $recordId) {
            throw new RuntimeException('Partial imports require --record-id.');
        }

        $this->database->beginTransaction();
        try {
            $result = $type === 'product'
                ? $this->importProduct($payload, $mode, $recordId, $category)
                : $this->importPost($payload, $mode, $recordId);

            if ($execute) {
                $this->database->commit();
            } else {
                $this->database->rollBack();
            }

            return $result + ['executed' => $execute];
        } catch (\Throwable $exception) {
            if ($this->database->transactionLevel() > 0) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    private function importPost(array $payload, string $mode, ?int $recordId): array
    {
        $post = $recordId ? Post::findOrFail($recordId) : new Post;
        $data = ContentJsonImport::normalizePost($payload);
        $errors = ContentJsonImport::validatePost($data, $mode, $post->exists ? $post->slug : null);
        $errors = array_merge($errors, $this->validateImageReferences($data), $this->validateInternalLinks($data));
        if ($errors) {
            throw new RuntimeException(implode(PHP_EOL, $errors));
        }
        $data = ContentJsonImport::sanitizePost($data);

        if (! $post->exists) {
            $slug = $data['slug'] ?? Str::slug((string) ($data['title'] ?? ''));
            if (Post::where('slug', $slug)->exists() || Post::where('title', $data['title'] ?? '')->exists()) {
                throw new RuntimeException('Duplicate post detected by slug or English title.');
            }
            $data['is_published'] = false;
            $data['published_at'] = null;
        } else {
            unset($data['is_published'], $data['published_at']);
            $data['slug'] = $post->slug;
        }

        $fields = Arr::only($data, ContentJsonImport::postFields());
        unset($fields['is_published']);
        $post->fill($fields);
        if (! $post->exists) {
            $post->is_published = false;
        }
        $post->save();

        return ['type' => 'post', 'action' => $recordId ? 'update' : 'create', 'id' => $post->id, 'slug' => $post->slug, 'warnings' => ['Featured image must be uploaded manually.']];
    }

    private function importProduct(array $payload, string $mode, ?int $recordId, ?string $categoryReference): array
    {
        $product = $recordId ? Product::findOrFail($recordId) : new Product;
        $data = ContentJsonImport::normalizeProduct($payload);
        if ($product->jacket && is_array($data['jacket']['variants'] ?? null)) {
            foreach ($product->variants as $existing) {
                $incoming=collect($data['jacket']['variants'] ?? [])->first(fn($row)=>is_array($row) && ($row['sku'] ?? null)===$existing->sku);
                if (!$incoming || (int)($incoming['quantity'] ?? -1)!==$existing->quantity) throw new RuntimeException('Use the revision-checked editor for live stock.');
            }
        }

        $errors = ContentJsonImport::validateProduct($data, $mode, $product->exists ? $product->slug : null);
        $errors = array_merge($errors, $this->validateImageReferences($data));
        if ($errors) {
            throw new RuntimeException(implode(PHP_EOL, $errors));
        }

        if (! $product->exists) {
            $category = $this->resolveCategory($categoryReference);
            $slug = $data['slug'] ?? Str::slug((string) ($data['name'] ?? ''));
            $duplicate = Product::where('slug', $slug)
                ->orWhere('name', $data['name'] ?? '')
                ->when(filled($data['sku'] ?? null), fn ($query) => $query->orWhere('sku', $data['sku']))
                ->exists();
            if ($duplicate) {
                throw new RuntimeException('Duplicate product detected by slug, SKU, or English name.');
            }
            $product->category_id = $category->id;
            $product->is_active = false;
            $product->is_featured = false;
        } else {
            $data['slug'] = $product->slug;
        }

        $repeaters = Arr::only($data, ['details', 'colors', 'specifications', 'faqs']);
        $fields = Arr::only($data, array_diff(ContentJsonImport::productFields(), array_keys($repeaters)));
        $product = \App\Support\Jacket::save($product,$fields,$product->jacket?$product->variantRevision():null);

        foreach ($repeaters as $relation => $items) {
            $product->{$relation}()->delete();
            foreach (array_values($items) as $index => $item) {
                $item['sort_order'] = is_numeric($item['sort_order'] ?? null) ? (int) $item['sort_order'] : $index;
                if ($relation === 'faqs') {
                    $item['is_active'] = array_key_exists('is_active', $item) ? (bool) $item['is_active'] : true;
                }
                $product->{$relation}()->create($item);
            }
        }

        return ['type' => 'product', 'action' => $recordId ? 'update' : 'create', 'id' => $product->id, 'slug' => $product->slug, 'warnings' => [$product->jacket?'Variants include quantities; review inventory manually.':'Images, stock, and operational status remain manual.']];
    }

    private function resolveCategory(?string $reference): Category
    {
        if (blank($reference)) {
            throw new RuntimeException('New products require --category=<id-or-slug>.');
        }
        $category = is_numeric($reference) ? Category::find((int) $reference) : Category::where('slug', $reference)->first();
        if (! $category) {
            throw new RuntimeException("Product category '{$reference}' was not found.");
        }

        return $category;
    }

    private function validateImageReferences(array $data): array
    {
        foreach (['image', 'images', 'featured_image', 'featured_image_url'] as $field) {
            if (filled($data[$field] ?? null)) {
                return ["{$field} cannot be imported. Upload authorized images manually in Filament."];
            }
        }

        return [];
    }

    private function validateInternalLinks(array $data): array
    {
        $errors = [];
        foreach (['content', 'content_ar', 'content_bn'] as $field) {
            preg_match_all('/href=["\']([^"\']+)["\']/i', (string) ($data[$field] ?? ''), $matches);
            foreach (array_unique($matches[1] ?? []) as $href) {
                $path = parse_url($href, PHP_URL_PATH);
                if (! is_string($path)) {
                    continue;
                }
                $parts = array_values(array_filter(explode('/', trim($path, '/'))));
                if (count($parts) !== 2) {
                    continue;
                }
                [$route, $slug] = $parts;
                $exists = match ($route) {
                    'product' => Product::where('slug', $slug)->exists(),
                    'blog' => Post::where('slug', $slug)->exists(),
                    'collections' => Category::where('slug', $slug)->exists(),
                    default => true,
                };
                if (! $exists) {
                    $errors[] = "{$field} contains a missing internal link: {$path}";
                }
            }
        }

        return array_values(array_unique($errors));
    }
}
