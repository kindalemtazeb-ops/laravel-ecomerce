<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'shop_name',
        'transaction_id',
        'status',
    ];

    // ከ User ጋር ያለው ግንኙነት (አንድ ነጋዴ አንድ ዩዘር አለው)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ከ Product ጋር ያለው ግንኙነት (አንድ ነጋዴ ብዙ እቃዎች ሊኖሩት ይችላል)
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}