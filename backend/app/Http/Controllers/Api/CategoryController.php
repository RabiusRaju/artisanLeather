<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $locale = str_starts_with($request->header('Accept-Language', 'en'), 'ar') ? 'ar' : 'en';
        $isArabic = $locale === 'ar';

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $isArabic && $c->name_ar ? $c->name_ar : $c->name,
                'name_en' => $c->name,
                'name_ar' => $c->name_ar,
                'slug' => $c->slug,
                'description' => $isArabic && $c->description_ar ? $c->description_ar : $c->description,
                'description_en' => $c->description,
                'description_ar' => $c->description_ar,
                'selection_guide' => $isArabic && $c->selection_guide_ar ? $c->selection_guide_ar : $c->selection_guide,
                'selection_guide_en' => $c->selection_guide,
                'selection_guide_ar' => $c->selection_guide_ar,
                'related_links' => collect($c->related_links ?? [])->map(fn (array $link) => [
                    'label' => $isArabic && filled($link['label_ar'] ?? null) ? $link['label_ar'] : ($link['label'] ?? ''),
                    'url' => $link['url'] ?? '',
                ])->filter(fn (array $link) => filled($link['label']) && str_starts_with($link['url'], '/blog/'))->values(),
                'meta_title' => $isArabic && $c->meta_title_ar ? $c->meta_title_ar : $c->meta_title,
                'meta_title_en' => $c->meta_title,
                'meta_title_ar' => $c->meta_title_ar,
                'meta_description' => $isArabic && $c->meta_description_ar ? $c->meta_description_ar : $c->meta_description,
                'meta_description_en' => $c->meta_description,
                'meta_description_ar' => $c->meta_description_ar,
                // M-3 FIX: Wrap local path with asset() so images actually work
                'image' => $c->image
                    ? (str_starts_with($c->image, 'http') ? $c->image : asset('storage/'.$c->image))
                    : null,
                'image_alt' => ($isArabic && $c->image_alt_ar ? $c->image_alt_ar : $c->image_alt)
                    ?: (($isArabic && $c->name_ar ? $c->name_ar : $c->name).' | Artisan Leather Oman'),
                'image_alt_en' => $c->image_alt,
                'image_alt_ar' => $c->image_alt_ar,
            ]);

        return response()->json(['data' => $categories]);
    }
}
