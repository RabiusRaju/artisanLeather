<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\SizeGuide;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Jacket
{
    public const MODES = ['ready_stock' => 'add_to_cart', 'pre_order' => 'pre_order', 'made_to_order' => 'pre_order', 'enquiry_only' => 'enquire_only'];

    public const SIZES = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL', 'Custom Size'];

    public const FIELDS = ['chest', 'shoulder', 'sleeve', 'length', 'waist', 'hip', 'biceps', 'elbow', 'cuff', 'armhole'];

    public const ATTRIBUTES = ['style', 'grade', 'lining', 'closure', 'collar', 'fit', 'lead_time', 'policy'];

    public const PRICE = 'regex:/^(?:0|[1-9][0-9]{0,6})(?:\.[0-9]{1,3})?$/D';

    public const SIZE = 'regex:/^(?:Custom Size|[A-Z0-9][A-Z0-9.\-]{0,31})$/D';

    public static function chartRules(string $path): array
    {
        return [
            $path => ['sometimes', 'nullable', 'array:audience,kind,instructions,instructions_ar,rows'],
            "$path.audience" => "required_with:$path|in:men,women,unisex",
            "$path.kind" => "required_with:$path|in:body,garment",
            "$path.instructions" => "required_with:$path|string|max:1500",
            "$path.instructions_ar" => "required_with:$path|string|max:1500",
            "$path.rows" => "required_with:$path|array|max:60",
            "$path.rows.*" => 'required|array:size,'.implode(',', self::FIELDS),
            "$path.rows.*.size" => ['required', 'string', 'distinct:ignore_case', self::SIZE],
            ...collect(self::FIELDS)->mapWithKeys(fn ($field) => ["$path.rows.*.$field" => 'nullable|numeric|between:0.1,500'])->all(),
        ];
    }

    public static function check(array $data, ?Product $record = null): void
    {
        $config = $data['jacket'] ?? null;
        $enquiry = is_array($config) && ($config['mode'] ?? '') === 'enquiry_only';
        if (! is_array($config) || ! is_string($config['mode'] ?? null)) {
            self::fail('A selling mode is required.');
        }
        if ($enquiry && in_array($data['price'] ?? null, [null, 0, 0.0, '0', '0.000'], true)) {
            $data['price'] = null;
        }
        if (isset($config['limits']) && ! is_array($config['limits'])) {
            self::fail('Invalid limits.');
        }
        if (is_array($config['guide'] ?? null) && array_key_exists('rows', $config['guide']) && ! is_array($config['guide']['rows'])) {
            self::fail('Invalid chart rows.');
        }
        if (! $record?->exists && isset($data['slug']) && (! is_string($data['slug']) || ! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $data['slug']))) {
            self::fail('Use a lowercase hyphenated slug.');
        }
        $rules = [
            'price' => [$enquiry ? 'nullable' : 'required', 'numeric', 'min:0.001', self::PRICE],
            'jacket' => 'required|array:mode,gender,guide,limits,variants,'.implode(',', array_merge(self::ATTRIBUTES, array_map(fn ($key) => $key.'_ar', self::ATTRIBUTES))),
            'jacket.mode' => ['required', Rule::in(array_keys(self::MODES))],
            'jacket.gender' => 'required|in:men,women,unisex',
            'size_guide_id' => 'nullable|integer|exists:size_guides,id',
            ...self::chartRules('jacket.guide'),
            'jacket.limits' => 'nullable|array|max:10',
            'jacket.limits.*' => 'required|array:field,min,max,required',
            'jacket.limits.*.field' => ['required', 'string', 'distinct', Rule::in(self::FIELDS)],
            'jacket.limits.*.min' => 'required|numeric|between:0.1,500',
            'jacket.limits.*.max' => 'required|numeric|between:0.1,500|gt:jacket.limits.*.min',
            'jacket.limits.*.required' => 'required|boolean',
            'jacket.variants' => 'required|array|min:1|max:200',
            'jacket.variants.*' => 'required|array:sku,size,color,color_ar,price,quantity,active,available,image',
            'jacket.variants.*.sku' => ['bail', 'required', 'string', 'distinct:ignore_case', 'regex:/^[A-Z0-9][A-Z0-9._-]{0,63}$/D'],
            'jacket.variants.*.size' => ['required', 'string', self::SIZE],
            'jacket.variants.*.color' => 'required|string|max:80',
            'jacket.variants.*.color_ar' => 'required|string|max:80',
            'jacket.variants.*.price' => ['nullable', 'numeric', 'min:0.001', self::PRICE],
            'jacket.variants.*.quantity' => 'required|integer|between:0,1000000',
            'jacket.variants.*.active' => 'required|boolean',
            'jacket.variants.*.available' => 'required|boolean',
            'jacket.variants.*.image' => ['nullable', 'string', 'max:255', 'regex:~^products/[a-zA-Z0-9_/-]+\.(?:webp|jpe?g|png)$~iD'],
        ];
        foreach (self::ATTRIBUTES as $key) {
            foreach (['', '_ar'] as $suffix) {
                $rules['jacket.'.$key.$suffix] = ['nullable', 'string', 'max:1000', 'required_with:jacket.'.$key.($suffix ? '' : '_ar')];
            }
        }
        Validator::make($data, $rules)->validate();
        if (! empty($config['limits']) && ! collect($config['variants'])->contains('size', 'Custom Size')) {
            self::fail('Only set body limits for Custom Size.');
        }
        if (isset($config['guide']) && empty($config['guide']['rows'])) {
            self::fail('A guide needs at least one row.');
        }
        $shared = SizeGuide::find($data['size_guide_id'] ?? null)?->chart;
        $chart = $config['guide'] ?? $shared;

        if ($shared && ! in_array($shared['audience'], ['unisex', $config['gender']], true)) {
            self::fail('Incompatible shared guide.');
        }
        if ($config['mode'] === 'enquiry_only' && isset($data['price']) && (float) $data['price'] > 0) {
            self::fail('Omit the price for enquiries.');
        }
        self::checkRows($chart);
        if ($chart && ! in_array($chart['audience'], ['unisex', $config['gender']], true)) {
            self::fail('Check size guide audience.');
        }
        if ($config['mode'] === 'made_to_order' && ! empty($config['limits']) && ! $chart) {
            self::fail('Check the measurement guide.');
        }
        $colors = [];
        $pairs = [];
        foreach ($config['variants'] as $variant) {
            $color = mb_strtolower(trim($variant['color']));
            $pair = $variant['size'].'/'.$color;
            if (! $color || trim($variant['color_ar']) === '' || isset($pairs[$pair]) || ($colors[$color] ?? $variant['color_ar']) !== $variant['color_ar']) {
                self::fail("Duplicate or inconsistent size/colour: $pair");
            }
            $pairs[$pair] = true;
            $colors[$color] = $variant['color_ar'];
            if (trim($variant['color']) !== $variant['color'] || trim($variant['color_ar']) !== $variant['color_ar']) {
                self::fail('Trim colour labels.');
            }
            if ($variant['size'] === 'Custom Size' && ($config['mode'] !== 'made_to_order' || empty($config['limits']) || ! $chart || $chart['kind'] !== 'body' || ! collect($config['limits'])->contains('required', true))) {
                self::fail('Custom Size requires made_to_order, instructions with a guide, and measurement limits.');
            }
            if (! empty($variant['image']) && ! Storage::disk('public')->exists($variant['image'])) {
                self::fail('Upload the approved image before referencing it.');
            }
        }
        if ($enquiry && collect($config['variants'])->contains(fn ($row) => isset($row['price']))) {
            self::fail('Remove enquiry-only price overrides.');
        }
        if (! $enquiry && in_array($config['mode'], ['pre_order', 'made_to_order'], true) && ! empty($data['is_active']) && (blank($config['lead_time'] ?? null) || blank($config['policy'] ?? null))) {
            self::fail('Confirm bilingual lead time and policy before activation.');
        }
        if ($record?->exists && ! $record->jacket) {
            self::fail('Existing legacy products cannot be converted by import.');
        }
        if ($record?->exists) {
            $saved = $record->variants()->get()->keyBy('sku');
            if ($saved->keys()->diff(array_column($config['variants'], 'sku'))->isNotEmpty()) {
                self::fail('Keep all existing SKUs.');
            }
            foreach ($config['variants'] as $row) {
                $prior = $saved->get($row['sku']);
                if ($prior && ($prior->size !== $row['size'] || $prior->color !== $row['color'])) {
                    self::fail('SKU does not match size and colour.');
                }
            }
        }
        $skus = array_column($config['variants'], 'sku');
        if (isset($data['sku']) && ! is_string($data['sku'])) {
            self::fail('Invalid parent SKU.');
        }
        if (in_array(strtoupper((string) ($data['sku'] ?? '')), $skus, true) ||
            Product::whereIn('sku', $skus)->exists() ||
            ProductVariant::whereIn('sku', $skus)->when($record?->exists, fn ($query) => $query->where('product_id', '!=', $record->id))->exists()) {
            self::fail('SKU already in use.');
        }
    }

    public static function checkRows(?array $chart): void
    {
        if ($chart !== null && empty($chart['rows'])) {
            self::fail('Add at least one chart row.');
        }
        foreach ($chart['rows'] ?? [] as $row) {
            if (! array_filter(array_diff_key($row, ['size' => true]))) {
                self::fail('Each guide row needs a measurement in cm.');
            }
        }
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['jacket.variants' => $message]);
    }

    public static function save(Product $product, array $data, ?string $revision = null): Product
    {
        return DB::transaction(function () use ($product, $data, $revision) {
            if ($product->exists) {
                $current = Product::lockForUpdate()->findOrFail($product->id);
                if ($current->slug !== ($data['slug'] ?? $current->slug) && ($current->jacket || filled($current->slug))) {
                    self::fail('Slug is immutable.');
                }
                if ($current->jacket && isset($data['jacket']) && (! $revision || $revision !== $current->variantRevision())) {
                    self::fail('Stock or variant data changed. Reload before editing.');
                }
                $product = $current;
            }
            if (array_key_exists('jacket', $data) && empty($data['jacket'])) {
                self::fail('Jacket configuration cannot be empty.');
            }
            if (! empty($data['jacket']) && $product->exists && ! $product->jacket) {
                self::fail('Create a new jacket instead of converting a legacy product.');
            }
            if (is_array($data['sku'] ?? null)) {
                self::fail('Invalid SKU.');
            }
            if ($product->jacket && array_key_exists('sku', $data) && $data['sku'] !== $product->sku) {
                self::fail('Parent SKU is immutable.');
            }
            if (! empty($data['sku']) && (! $product->exists || $product->sku !== $data['sku']) && ((! $product->exists && Product::where('sku', $data['sku'])->exists()) || ProductVariant::where('sku', $data['sku'])->exists())) {
                self::fail('Product SKU matches a variant.');
            }
            if (! empty($data['jacket'])) {
                $data += ['is_active' => $product->is_active ?? false, 'price' => $product->price, 'sku' => $product->sku, 'size_guide_id' => $product->size_guide_id];
                self::check($data, $product);
                $rows = array_values($data['jacket']['variants']);
                unset($data['jacket']['variants']);
                if ($data['jacket']['mode'] === 'enquiry_only') {
                    $data['price'] = 0;
                }
                $data['cta_type'] = self::MODES[$data['jacket']['mode']];
                $existing = $product->exists ? $product->variants()->lockForUpdate()->get()->keyBy('sku') : collect();
                $missing = $existing->keys()->diff(array_column($rows, 'sku'));
                if ($missing->isNotEmpty()) {
                    self::fail('Keep existing SKUs; deactivate instead of removing.');
                }
                foreach ($rows as $row) {
                    $previous = $existing->get($row['sku']);
                    if ($previous && ($previous->size !== $row['size'] || $previous->color !== $row['color'])) {
                        self::fail('Size and colour are immutable for an existing SKU.');
                    }
                }
            } elseif ($product->jacket) {
                if (array_key_exists('jacket', $data) || isset($data['cta_type']) && $data['cta_type'] !== $product->cta_type ||
                    ($product->cta_type === 'enquire_only' && ! empty($data['price'])) ||
                    array_key_exists('price', $data) && $product->cta_type !== 'enquire_only' && (! is_numeric($data['price']) || $data['price'] <= 0)) {
                    self::fail('Use the complete jacket block to change selling mode. Do not remove variants.');
                }
            } elseif (array_key_exists('price', $data) && ($data['cta_type'] ?? $product->cta_type) !== 'enquire_only' && (! is_numeric($data['price']) || ($data['price'] <= 0 && (! $product->exists || (float) $product->price !== (float) $data['price'])))) {
                self::fail('A positive price is required.');
            }
            if (! $product->exists && ! isset($data['is_active'])) {
                $product->is_active = false;
            }
            if (($data['cta_type'] ?? '') === 'enquire_only' && (! $product->exists || array_key_exists('price', $data))) {
                $data['price'] ??= 0;
            }
            if (! $product->exists && ($data['cta_type'] ?? '') !== 'enquire_only' && ! isset($data['price'])) {
                self::fail('A price is required for new purchasable products.');
            }
            if (isset($rows) && ! $product->exists) {
                $data['is_active'] = false;
            }
            if (! empty($data['jacket']['guide'])) {
                $data['jacket']['guide']['rows'] = array_values($data['jacket']['guide']['rows']);
            }
            if (isset($data['jacket']['limits'])) {
                $data['jacket']['limits'] = array_values($data['jacket']['limits']);
            }

            if (isset($rows) && ! empty($data['sku']) && Product::where('sku', $data['sku'])->when($product->exists, fn ($query) => $query->whereKeyNot($product->id))->exists()) {
                self::fail('Duplicate parent SKU.');
            }
            if (isset($rows)) {
                unset($data['bulk_pricing']);
            }
            if ($product->exists && ! isset($rows) && $product->jacket && ! empty($data['is_active']) && ! $product->variants()->where('active', true)->exists()) {
                self::fail('Activate at least one variant before publishing.');
            }
            if ($product->exists && ! isset($rows) && $product->jacket && ! empty($data['is_active']) && in_array($product->jacket['mode'], ['made_to_order', 'pre_order'], true) && (blank($product->jacket['lead_time'] ?? null) || blank($product->jacket['policy'] ?? null))) {
                self::fail('Confirm bilingual lead time and policy.');
            }
            if (isset($rows)) {
                unset($data['cta_label'],$data['cta_label_ar']);
            }
            if (isset($rows) && ! empty($data['is_active']) && ! collect($rows)->contains('active', true)) {
                self::fail('Activate at least one variant first.');
            }
            if (! empty($data['size_guide_id']) && ! isset($rows)) {
                self::fail('Select a size guide only in the complete jacket editor.');
            }
            if (isset($rows) && ! $product->exists && (blank($data['sku'] ?? null) || blank($data['name'] ?? null) || blank($data['slug'] ?? null))) {
                self::fail('Enter the jacket name, slug and parent SKU.');
            }
            if (isset($rows) && $product->exists && $product->jacket && $product->sku !== $data['sku']) {
                self::fail('Jacket SKU is immutable.');
            }
            if (isset($rows) && ! $product->exists && Product::where('slug', $data['slug'])->orWhere('name', $data['name'])->exists()) {
                self::fail('Duplicate jacket.');
            }
            if ($product->jacket && ! isset($rows) && array_key_exists('size_guide_id', $data)) {
                self::fail('Guide changes require the full jacket configuration.');
            }

            $product->fill($data);
            if ($product->save() === false) {
                self::fail('Product not saved.');
            }
            foreach ($rows ?? [] as $sequence => $row) {
                $row['sort_order'] = $sequence;
                if (empty($row['image'])) {
                    $row['image'] = null;
                }
                if (($row['price'] ?? null) === '') {
                    $row['price'] = null;
                }
                $product->variants()->updateOrCreate(['sku' => $row['sku']],$row + ['price' => null, 'image' => null]);
            }

            return $product;
        });
    }
}
