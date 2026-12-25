<?php

namespace App\Models;

use App\Models\Concerns\HasProtectedSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Activitylog\Models\Concerns\LogsActivity;

/**
 * @property int         $id
 * @property int         $category_id
 * @property string      $name
 * @property string|null $name_ar
 * @property string      $slug
 * @property string|null $tagline
 * @property string|null $tagline_ar
 * @property array|null  $tags
 * @property array|null  $tags_ar
 * @property string|null $description
 * @property string|null $description_ar
 * @property string|null $story_title
 * @property string|null $story_title_ar
 * @property string|null $story_body
 * @property string|null $story_body_ar
 * @property string|null $material
 * @property string|null $material_ar
 * @property string|null $leather_type
 * @property string|null $leather_type_ar
 * @property string|null $origin
 * @property string|null $origin_ar
 * @property string|null $care
 * @property string|null $care_ar
 * @property string|null $shipping
 * @property string|null $shipping_ar
 * @property float        $price
 * @property string       $cta_type
 * @property string|null  $cta_label
 * @property string|null  $cta_label_ar
 * @property string|null  $cta_note
 * @property string|null  $cta_note_ar
 * @property string|null  $youtube_video_url
 * @property string|null $badge
 * @property bool         $is_active
 * @property bool         $is_featured
 * @property int          $sort_order
 */
class Product extends Model
{
    use HasProtectedSlug, LogsActivity;

    protected $fillable = [
        'jacket','size_guide_id',
        'category_id', 'brand_id', 'name', 'name_ar', 'slug', 'tagline', 'tagline_ar', 'tags', 'tags_ar',
        'description', 'description_ar', 'story_title', 'story_title_ar', 'story_body', 'story_body_ar',
        'material', 'material_ar', 'leather_type', 'leather_type_ar',
        'origin', 'origin_ar', 'care', 'care_ar', 'shipping', 'shipping_ar',
        'price', 'cta_type', 'cta_label', 'cta_label_ar', 'cta_note', 'cta_note_ar',
        'youtube_video_url', 'badge', 'is_active', 'is_featured', 'sort_order',
        'meta_title', 'meta_description', 'meta_title_ar', 'meta_description_ar', 'shared_platforms',
        'sku', 'dimensions', 'dimensions_ar', 'bulk_pricing',
    ];

    protected $casts = [
        'jacket'=>'array',
        'price'            => 'decimal:3',
        'is_active'        => 'boolean',
        'is_featured'      => 'boolean',
        'shared_platforms' => 'array',
        'bulk_pricing'     => 'array',
        'tags'             => 'array',
        'tags_ar'          => 'array',
    ];

    protected static function slugSourceAttribute(): string
    {
        return 'name';
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected $hidden = ['variants','sizeGuide','jacket','size_guide_id'];

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('id');
    }

    public function sizeGuide(): BelongsTo
    {
        return $this->belongsTo(SizeGuide::class);
    }

    public function jacketOptions(): ?array
    {
        if (!$this->jacket) return null;
        $options = $this->jacket;
        unset($options['revision']);
        $options['guide'] ??= $this->sizeGuide?->chart;
        $options['limits']=array_values($options['limits'] ?? []);
        $options['variants'] = $this->variants->where('active',true)->map(fn($row)=>[
            'id'=>$row->id,'sku'=>$row->sku,'color'=>$row->color,'color_ar'=>$row->color_ar,'size'=>$row->size,
            'available'=>$row->selectable($this),
            'max_quantity'=>$this->jacket['mode']==='ready_stock'?min(999,$row->quantity):null,
            'price'=>$this->cta_type==='enquire_only'?null:(float)($row->price ?? $this->price),
            'image'=>$row->image ? asset('storage/'.$row->image) : null,
        ])->values()->all();
        if ($options['guide']) $options['guide']['rows']=array_values($options['guide']['rows']);
        if ($this->cta_type==='enquire_only') $options['limits']=[];
        return $options;
    }

    public function displayPrice(): ?float
    {
        if (!$this->jacket) return (float)$this->price;
        $rows = collect($this->jacketOptions()['variants']);
        return $rows->where('available',true)->min('price') ?? $rows->min('price');
    }

    public function stock(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Models\ProductStock::class);
    }

    public function getInStockAttribute(): bool
    {
        if ($this->jacket) return $this->cta_type !== 'enquire_only' && collect($this->jacketOptions()['variants'])->contains('available',true);
        return ($this->stock?->quantity ?? 0) > 0;
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function colors(): HasMany
    {
        return $this->hasMany(ProductColor::class)->orderBy('sort_order');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProductDetail::class)->orderBy('sort_order');
    }

    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(ProductFaq::class)->orderBy('sort_order');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true);
    }

    public function getAverageRatingAttribute(): float
    {
        return round((float) $this->approvedReviews()->avg('rating'), 1);
    }

    public function getReviewCountAttribute(): int
    {
        return $this->approvedReviews()->count();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontLogEmptyChanges()
            ->setDescriptionForEvent(fn (string $eventName) => match ($eventName) {
                'created' => "Product \"{$this->name}\" was created",
                'updated' => "Product \"{$this->name}\" was updated",
                'deleted' => "Product \"{$this->name}\" was deleted",
                default => "Product \"{$this->name}\" {$eventName}",
            });
    }
    public function resolveVariant(array $item): ?ProductVariant
    {
        $id = $item['variant_id'] ?? null;
        if (!$this->jacket) {
            abort_if($id !== null || isset($item['measurements']),422,'Unexpected size selection.');
            return null;
        }
        abort_if(($item['is_preorder'] ?? ($this->cta_type==='pre_order')) != ($this->cta_type==='pre_order'),422,'Selling mode changed. Review the product again.');
        abort_if(!is_int($id) && (!is_string($id) || !preg_match('/^[1-9][0-9]*$/D',$id)),422,'Invalid variant identifier.');
        abort_if(!$id || $this->cta_type==='enquire_only' || $this->cta_type !== (\App\Support\Jacket::MODES[$this->jacket['mode']] ?? null),422,'Choose an orderable variant.');
        $variant = $this->variants()->whereKey($id)->lockForUpdate()->first();
        abort_unless($variant && $variant->selectable($this),422,'Unavailable variant.');
        $price = $variant->price ?? $this->price;
        abort_if($price <= 0 || (float)($item['quoted_price'] ?? -1)!==(float)$price,422,'Price changed. Review the product again.');
        if ($variant->size==='Custom Size') {
            $limits = $this->jacket['limits'] ?? [];
            abort_unless($this->jacket['mode']==='made_to_order' && $limits && collect($limits)->contains('required',true),422,'Unavailable custom size.');
            abort_unless(is_array($item['measurements'] ?? null) && in_array($item['measurements']['unit'] ?? null,['cm','in'],true),422,'Select a unit and provide measurements.');
            $rules = [
                'measurements'=>'required|array:unit,fit,notes,'.implode(',',array_column($limits,'field')),
                'measurements.unit'=>'required|in:cm,in',
                'measurements.fit'=>'nullable|in:regular,slim,relaxed',
                'measurements.notes'=>'nullable|string|max:600',
            ];
            foreach ($limits as $limit) {
                $rules['measurements.'.$limit['field']] = ['bail',$limit['required']?'required':'nullable','numeric','between:0.01,500',function($key,$value,$fail) use ($limit,$item) {
                    if (!is_numeric($value)) return;
                    $cm = round($value*(($item['measurements']['unit'] ?? '')==='in'?2.54:1),3);
                    if ($cm<$limit['min'] || $cm>$limit['max']) $fail('Measurement outside approved range.');
                }];
            }
            validator($item,$rules)->validate();
        } else {
            abort_if(isset($item['measurements']),422,'Unexpected measurements.');
        }
        return $variant;
    }

    public function variantRevision(): string
    {
        return hash('sha256', json_encode([$this->jacket,$this->price,$this->variants()->get()],JSON_THROW_ON_ERROR));
    }

}
