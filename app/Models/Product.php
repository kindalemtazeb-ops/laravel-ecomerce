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
            'gallery_images' => 'array',
        ];
    }

    public function imageUrl(): string
    {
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

        $imagePath = trim((string) $this->image);
        $replaceLegacyPlaceholder = in_array($photo, ['phone', 'headphones', 'book'], true);

        if (! $replaceLegacyPlaceholder && $imagePath !== '' && Storage::disk('public')->exists($imagePath)) {
            return Storage::disk('public')->url($imagePath);
        }

        return asset("images/products/{$photo}.jpg");
    }

    /**
     * @return array<int, string>
     */
    public function imageUrls(): array
    {
        $galleryImages = is_array($this->gallery_images) ? $this->gallery_images : [];
        $galleryUrls = array_map(
            static fn (string $image): ?string => Storage::disk('public')->exists($image)
                ? Storage::disk('public')->url($image)
                : null,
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
