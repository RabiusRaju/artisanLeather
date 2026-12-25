<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

class MetaCatalogFeed
{
    private const PUBLIC_MEDIA_BASE_URL = 'https://api.artisanleatherom.com/storage/';

    public const HEADERS = [
        'id',
        'title',
        'description',
        'availability',
        'condition',
        'price',
        'link',
        'image_link',
        'brand',
        'product_type',
        'inventory',
        'mpn',
        'additional_image_link',
    ];

    public function row(Product $product): ?array
    {
        if ($product->jacket && ($product->displayPrice()===null || !$product->jacketOptions()['variants'])) {
            return null;
        }

        $imageUrls = $product->images
            ->pluck('url')
            ->map(fn (?string $path): ?string => $this->publicImageUrl($path))
            ->filter()
            ->values();

        if ($imageUrls->isEmpty() || blank($product->slug) || blank($product->name)) {
            return null;
        }

        $quantity = $product->jacket
            ? ($product->jacket['mode']==='ready_stock' ? $product->variants->filter(fn($row)=>$row->selectable($product))->sum('quantity') : 0)
            : max(0, (int) ($product->stock?->quantity ?? 0));

        return [
            (string) $product->getKey(),
            $this->plainText($product->name, 200),
            $this->description($product),
            $product->jacket && $product->cta_type==='pre_order' && $product->in_stock ? 'preorder' : ($quantity > 0 ? 'in stock' : 'out of stock'),
            'new',
            number_format($product->displayPrice(), 3, '.', '').' OMR',
            'https://artisanleatherom.com/product/'.rawurlencode($product->slug),
            $imageUrls->first(),
            $this->plainText($product->brand?->name ?: 'Artisan Leather', 100),
            $this->plainText($product->category?->name ?: 'Leather Goods', 750),
            (string) $quantity,
            $this->plainText($product->sku ?: 'AL-'.$product->getKey(), 100),
            $imageUrls->slice(1, 20)->implode(','),
        ];
    }

    private function description(Product $product): string
    {
        $description = $product->description ?: $product->tagline ?: $product->name;

        return $this->plainText($description, 9999);
    }

    private function plainText(?string $value, int $limit): string
    {
        $decoded = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', strip_tags($decoded)) ?: '';

        return Str::limit(trim($text), $limit, '');
    }

    private function publicImageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        $url = Str::startsWith($path, 'https://')
            ? $path
            : (Str::startsWith($path, 'http://') ? null : self::PUBLIC_MEDIA_BASE_URL.ltrim($path, '/'));

        return is_string($url) && Str::startsWith($url, 'https://') ? $url : null;
    }
}
