<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'sizes',
        'is_ad',
        'image',
        'gallery_images',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'is_ad' => 'boolean',
            'price' => 'decimal:2',
            'stock' => 'integer',
            'sizes' => 'array',
            'gallery_images' => 'array',
        ];
    }

    /**
     * @return list<string>
     */
    public static function normalizeSizes(mixed $input): array
    {
        $raw = is_array($input)
            ? $input
            : (is_string($input) ? explode(',', $input) : []);

        $normalized = [];
        foreach ($raw as $entry) {
            if (! is_scalar($entry)) {
                continue;
            }

            $value = trim((string) $entry);
            if ($value === '' || mb_strlen($value) > 40) {
                continue;
            }

            if (! in_array($value, $normalized, true)) {
                $normalized[] = $value;
            }
        }

        return array_slice($normalized, 0, 30);
    }

    /**
     * @return list<string>
     */
    public function normalizedSizes(): array
    {
        return self::normalizeSizes($this->sizes ?? []);
    }

    public function imageUrl(): string
    {
        $imagePath = trim((string) $this->image);

        if ($imagePath !== '') {
            if (Str::startsWith($imagePath, ['http://', 'https://', '/'])) {
                return $imagePath;
            }

            if (! str_contains($imagePath, 'placeholder') && Storage::disk('public')->exists($imagePath)) {
                return '/storage/'.ltrim($imagePath, '/');
            }
        }

        $name = Str::lower((string) $this->name);
        $photo = match (true) {
            Str::contains($name, ['laptop', 'desktop', 'computer', 'elitebook', 'elightbook']) => 'laptop',
            Str::contains($name, ['earphone', 'headphone']) => 'headphones',
            Str::contains($name, ['mobile', 'smartphone', 'phone']) => 'phone',
            Str::contains($name, ['jacket']) => 'jacket',
            Str::contains($name, ['shoe', 'sneaker']) => 'shoes',
            Str::contains($name, ['shirt', 'tishert']) => 'tshirt',
            Str::contains($name, ['book']) => 'book',
            Str::contains($name, ['bicycle', 'bike', 'ciycle']) => 'bicycle',
            default => 'electronics',
        };

        return asset("images/products/{$photo}.jpg");
    }

    /**
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        $galleryImages = is_array($this->gallery_images) ? $this->gallery_images : [];
        $galleryUrls = array_map(
            static function (string $image): ?string {
                $trimmed = trim($image);
                if ($trimmed === '') {
                    return null;
                }
                if (Str::startsWith($trimmed, ['http://', 'https://', '/'])) {
                    return $trimmed;
                }

                return Storage::disk('public')->exists($trimmed)
                    ? '/storage/'.ltrim($trimmed, '/')
                    : null;
            },
            array_filter($galleryImages, 'is_string'),
        );

        return array_values(array_unique(array_filter([
            $this->imageUrl(),
            ...$galleryUrls,
        ])));
    }

    // ከ Vendor ጋር ያለው ግንኙነት (አንድ ምርት የአንድ ቪንዶር/ነጋዴ ነው)
    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    // ከ Category ጋር ያለው ግንኙነት (አንድ ምርት የአንድ ካቴጎሪ አባል ነው)
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
