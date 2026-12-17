<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait HasProtectedSlug
{
    public static function bootHasProtectedSlug(): void
    {
        static::creating(function (Model $model): void {
            $source = $model->getAttribute('slug') ?: $model->getAttribute(static::slugSourceAttribute());
            $model->setAttribute('slug', static::generateUniqueSlug((string) $source));
        });

        static::updating(function (Model $model): void {
            $originalSlug = $model->getRawOriginal('slug');

            if (filled($originalSlug) && $model->isDirty('slug')) {
                throw ValidationException::withMessages([
                    'slug' => 'This existing URL slug is protected and cannot be changed. Restore the original slug before saving.',
                ]);
            }
        });
    }

    public static function generateUniqueSlug(string $value): string
    {
        $base = Str::slug($value);
        $base = $base !== '' ? $base : Str::slug(class_basename(static::class));
        $candidate = $base;
        $suffix = 2;

        while (static::query()->where('slug', $candidate)->exists()) {
            $candidate = Str::limit($base, 240, '').'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    abstract protected static function slugSourceAttribute(): string;
}
