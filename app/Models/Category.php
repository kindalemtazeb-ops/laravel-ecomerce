<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    private const STOREFRONT_CACHE_KEY = 'storefront.categories.v3';

    protected $fillable = ['name', 'slug', 'parent_id', 'sort_order'];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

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
                ->with(['children' => static fn (HasMany $query) => $query
                    ->select(['id', 'parent_id', 'name', 'slug', 'sort_order'])
                    ->orderBy('sort_order')
                    ->orderBy('name')])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'parent_id', 'name', 'slug', 'sort_order'])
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

    /**
     * @return list<array{id: int, name: string, children: list<array{id: int, name: string}>}>
     */
    public static function groupedSelectOptions(): array
    {
        return self::storefrontTree()
            ->whereNull('parent_id')
            ->values()
            ->map(static fn (self $category): array => [
                'id' => (int) $category->id,
                'name' => __($category->name),
                'children' => $category->children->map(static fn (self $child): array => [
                    'id' => (int) $child->id,
                    'name' => __($child->name),
                ])->values()->all(),
            ])
            ->all();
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
        return $this->hasMany(self::class, 'parent_id')
            ->orderBy('sort_order')
            ->orderBy('name');
    }
}
