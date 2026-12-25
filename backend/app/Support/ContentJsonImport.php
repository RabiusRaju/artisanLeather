<?php

namespace App\Support;

final class ContentJsonImport
{
    public static function normalizeProduct(array $payload): array
    {
        $data = is_array($payload['product'] ?? null) ? $payload['product'] : $payload;

        if (is_array($data['seo'] ?? null)) {
            $data['meta_title'] ??= $data['seo']['meta_title'] ?? $data['seo']['title'] ?? null;
            $data['meta_description'] ??= $data['seo']['meta_description'] ?? $data['seo']['description'] ?? null;
            $data['meta_title_ar'] ??= $data['seo']['meta_title_ar'] ?? $data['seo']['title_ar'] ?? null;
            $data['meta_description_ar'] ??= $data['seo']['meta_description_ar'] ?? $data['seo']['description_ar'] ?? null;
        }

        if (! isset($data['details']) && isset($data['bullet_points'])) {
            $data['details'] = $data['bullet_points'];
        }

        if (is_array($data['jacket'] ?? null) && isset($data['jacket']['mode']) && is_string($data['jacket']['mode'])) {
            $data['cta_type'] = Jacket::MODES[$data['jacket']['mode']] ?? null;
            $data['price'] ??= null;
        }
        return $data;
    }

    public static function validateProduct(array $data, string $mode = 'replace', ?string $existingSlug = null): array
    {
        $errors = [];
        if (array_intersect(['id','product_id','variant_id'],array_keys($data))) {
            $errors[] = 'IDs cannot be imported.';
        }
        if (array_key_exists('size_guide_id',$data)) $errors[]='Use an inline guide in JSON; select a shared guide in the editor.';
        if (isset($data['jacket']) && !$existingSlug && (!is_string($data['name'] ?? null) || blank($data['name']) || !is_string($data['slug'] ?? null) || blank($data['slug']))) $errors[]='Provide a name and slug.';
        if (isset($data['jacket'],$data['sku']) && is_string($data['sku']) && \App\Models\Product::where('sku',$data['sku'])->when($existingSlug,fn($query)=>$query->where('slug','!=',$existingSlug))->exists()) $errors[]='Duplicate product SKU.';
        if (isset($data['jacket']) && !$existingSlug && is_string($data['slug'] ?? null) && is_string($data['name'] ?? null) && \App\Models\Product::where('slug',$data['slug'])->orWhere('name',$data['name'])->exists()) $errors[]='Duplicate product name or slug.';
        if (isset($data['jacket']) && $existingSlug && is_string($data['sku'] ?? null) && \App\Models\Product::where('slug',$existingSlug)->where('sku','!=',$data['sku'])->exists()) $errors[]='Parent SKU cannot change.';
        if (array_key_exists('jacket',$data)) {
            if (isset($data['sku']) && !is_string($data['sku'])) return ['Invalid product SKU.'];
            if (!is_array($data['jacket'])) return ['jacket must be an object.'];
            foreach (['variants','limits','guide.rows'] as $path) {
                $rows=data_get($data['jacket'],$path);
                if ($rows!==null && (!is_array($rows) || !array_is_list($rows))) return ["jacket.$path must be a list."];
            }
            if (!is_string($data['sku'] ?? null) || blank($data['sku'])) $errors[]='Include the parent SKU.';
            try {
                Jacket::check($data, $existingSlug ? \App\Models\Product::where('slug',$existingSlug)->first() : null);
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $errors = array_merge($errors, array_merge(...array_values($exception->errors())));
            }
        } elseif (array_key_exists('price',$data) && ($data['cta_type'] ?? '')!=='enquire_only' && (!is_numeric($data['price']) || $data['price']<=0)) {
            $errors[] = 'Purchasable price must be positive.';
        }


        if (filled($existingSlug) && array_key_exists('slug', $data) && $data['slug'] !== $existingSlug) {
            $errors[] = "slug cannot replace the existing protected URL slug '{$existingSlug}'.";
        }

        $supported = self::productFields();
        if ($mode === 'partial') {
            if (array_intersect(array_keys($data), $supported) === []) {
                $errors[] = 'Partial import must contain at least one supported field.';
            }
        } else {
            foreach (['name', 'description'] as $field) {
                if (blank($data[$field] ?? null)) {
                    $errors[] = "{$field} is required.";
                }
            }
        }

        if (isset($data['price']) && ! is_numeric($data['price'])) {
            $errors[] = 'price must be a number, e.g. 24.000.';
        }
        if (isset($data['cta_type']) && ! in_array($data['cta_type'], ['add_to_cart', 'pre_order', 'enquire_only', 'sold_out'], true)) {
            $errors[] = 'cta_type must be one of: add_to_cart, pre_order, enquire_only, sold_out.';
        }
        foreach (['tags', 'tags_ar', 'details', 'colors', 'specifications', 'faqs'] as $field) {
            if (isset($data[$field]) && ! is_array($data[$field])) {
                $errors[] = "{$field} must be an array.";
            }
        }
        foreach (($data['colors'] ?? []) as $index => $item) {
            if (! is_array($item)) {
                $errors[] = "colors[$index] must be an object.";

                continue;
            }
            if (blank($item['name'] ?? null)) {
                $errors[] = "colors[$index].name is required.";
            }
            if (blank($item['hex'] ?? null) || ! preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $item['hex'])) {
                $errors[] = "colors[$index].hex must be a valid HEX color, e.g. #8B4513.";
            }
        }
        foreach (($data['details'] ?? []) as $index => $item) {
            if (! is_array($item) || blank($item['detail'] ?? null)) {
                $errors[] = "details[$index].detail is required.";
            }
        }
        foreach (($data['specifications'] ?? []) as $index => $item) {
            if (! is_array($item) || blank($item['label'] ?? null) || blank($item['value'] ?? null)) {
                $errors[] = "specifications[$index] requires label and value.";
            }
        }
        foreach (($data['faqs'] ?? []) as $index => $item) {
            if (! is_array($item) || blank($item['question'] ?? null) || blank($item['answer'] ?? null)) {
                $errors[] = "faqs[$index] requires question and answer.";
            }
        }

        return $errors;
    }

    public static function normalizePost(array $payload): array
    {
        $data = is_array($payload['post'] ?? null) ? $payload['post'] : $payload;
        if (is_array($data['seo'] ?? null)) {
            foreach (['meta_title' => 'title', 'meta_description' => 'description', 'meta_title_ar' => 'title_ar', 'meta_description_ar' => 'description_ar', 'meta_title_bn' => 'title_bn', 'meta_description_bn' => 'description_bn'] as $field => $alias) {
                $data[$field] ??= $data['seo'][$field] ?? $data['seo'][$alias] ?? null;
            }
        }

        return $data;
    }

    public static function validatePost(array $data, string $mode = 'replace', ?string $existingSlug = null): array
    {
        $errors = [];
        if (filled($existingSlug) && array_key_exists('slug', $data) && $data['slug'] !== $existingSlug) {
            $errors[] = "slug cannot replace the existing protected URL slug '{$existingSlug}'.";
        }
        if ($mode === 'partial') {
            if (array_intersect(array_keys($data), self::postFields()) === []) {
                $errors[] = 'Partial import must contain at least one supported field.';
            }
        } else {
            foreach (['title', 'excerpt', 'content'] as $field) {
                if (blank($data[$field] ?? null)) {
                    $errors[] = "{$field} is required.";
                }
            }
        }
        if (isset($data['category']) && ! in_array($data['category'], ['care-guide', 'style-tips', 'leather-knowledge', 'news', 'general'], true)) {
            $errors[] = 'category must be one of: care-guide, style-tips, leather-knowledge, news, general.';
        }
        if (isset($data['read_time']) && (! is_numeric($data['read_time']) || (int) $data['read_time'] < 1)) {
            $errors[] = 'read_time must be a positive number.';
        }
        if (isset($data['tags']) && ! is_array($data['tags'])) {
            $errors[] = 'tags must be an array.';
        }
        foreach (['meta_title', 'meta_title_ar', 'meta_title_bn'] as $field) {
            if (isset($data[$field]) && mb_strlen((string) $data[$field]) > 70) {
                $errors[] = "{$field} should be 70 characters or less.";
            }
        }
        foreach (['meta_description', 'meta_description_ar', 'meta_description_bn'] as $field) {
            if (isset($data[$field]) && mb_strlen((string) $data[$field]) > 170) {
                $errors[] = "{$field} should be 170 characters or less.";
            }
        }
        foreach (['featured_image_alt', 'featured_image_alt_ar', 'featured_image_alt_bn'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && ! is_string($data[$field])) {
                $errors[] = "{$field} must be a string or null.";
            } elseif (isset($data[$field]) && mb_strlen($data[$field]) > 125) {
                $errors[] = "{$field} should be 125 characters or less.";
            }
        }
        foreach (['featured_image_caption', 'featured_image_caption_ar', 'featured_image_caption_bn'] as $field) {
            if (array_key_exists($field, $data) && $data[$field] !== null && ! is_string($data[$field])) {
                $errors[] = "{$field} must be a string or null.";
            } elseif (isset($data[$field]) && mb_strlen($data[$field]) > 500) {
                $errors[] = "{$field} should be 500 characters or less.";
            }
        }
        if (array_key_exists('featured_image_source', $data)
            && $data['featured_image_source'] !== null
            && ! in_array($data['featured_image_source'], ['photograph', 'ai_generated'], true)) {
            $errors[] = 'featured_image_source must be photograph, ai_generated, or null.';
        }

        return $errors;
    }

    public static function sanitizePost(array $data): array
    {
        foreach (['content', 'content_ar', 'content_bn'] as $field) {
            if (array_key_exists($field, $data) && is_string($data[$field])) {
                $data[$field] = BlogHtmlSanitizer::sanitize($data[$field]);
            }
        }

        return $data;
    }

    public static function productFields(): array
    {
        return ['jacket','size_guide_id','name', 'name_ar', 'slug', 'sku', 'tagline', 'tagline_ar', 'tags', 'tags_ar', 'description', 'description_ar', 'story_title', 'story_title_ar', 'story_body', 'story_body_ar', 'material', 'material_ar', 'leather_type', 'leather_type_ar', 'origin', 'origin_ar', 'care', 'care_ar', 'shipping', 'shipping_ar', 'price', 'cta_type', 'cta_label', 'cta_label_ar', 'cta_note', 'cta_note_ar', 'youtube_video_url', 'dimensions', 'dimensions_ar', 'meta_title', 'meta_description', 'meta_title_ar', 'meta_description_ar', 'details', 'colors', 'specifications', 'faqs'];
    }

    public static function postFields(): array
    {
        return [
            'title', 'slug', 'excerpt', 'content',
            'title_ar', 'excerpt_ar', 'content_ar',
            'title_bn', 'excerpt_bn', 'content_bn',
            'tags', 'category', 'author', 'read_time', 'is_published',
            'featured_image_alt', 'featured_image_alt_ar', 'featured_image_alt_bn',
            'featured_image_caption', 'featured_image_caption_ar', 'featured_image_caption_bn',
            'featured_image_source',
            'meta_title', 'meta_description',
            'meta_title_ar', 'meta_description_ar',
            'meta_title_bn', 'meta_description_bn',
        ];
    }
}
