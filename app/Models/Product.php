<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
        'image',
        'status',
    ];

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
