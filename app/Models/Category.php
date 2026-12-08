<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    private const STOREFRONT_CACHE_KEY = 'storefront.categories.v2';

    protected $fillable = ['name', 'slug', 'parent_id'];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            Cache::forget(self::STOREFRONT_CACHE_KEY);
        });

        static::deleted(static function (): void {
            Cache::forget(self::STOREFRONT_CACHE_KEY);
        });
    }

    public static function storefrontTree(): EloquentCollection
    {
        $categoryAttributes = Cache::remember(
            self::STOREFRONT_CACHE_KEY,
            600,
            static fn (): array => self::query()
                ->with('children:id,parent_id,name,slug')
                ->orderBy('name')
                ->get(['id', 'parent_id', 'name', 'slug'])
                ->toArray(),
        );

        return new EloquentCollection(array_map(static function (array $attributes): self {
            $children = $attributes['children'] ?? [];
            unset($attributes['children']);

            $category = (new self())->newFromBuilder($attributes);
            $category->setRelation('children', self::hydrate($children));

            return $category;
        }, $categoryAttributes));
    }

    // አንዲት ካቴጎሪ ብዙ ምርቶች (Products) ሊኖሯት ይችላል
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }
}
