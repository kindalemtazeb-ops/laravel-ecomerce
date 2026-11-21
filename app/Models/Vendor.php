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

    // áŠ¨ User áŒ‹áˆ­ á‹«áˆˆá‹ áŒáŠ•áŠ™áŠá‰µ (áŠ áŠ•á‹µ áŠáŒ‹á‹´ áŠ áŠ•á‹µ á‹©á‹˜áˆ­ áŠ áˆˆá‹)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // áŠ¨ Product áŒ‹áˆ­ á‹«áˆˆá‹ áŒáŠ•áŠ™áŠá‰µ (áŠ áŠ•á‹µ áŠáŒ‹á‹´ á‰¥á‹™ áŠ¥á‰ƒá‹Žá‰½ áˆŠáŠ–áˆ©á‰µ á‹­á‰½áˆ‹áˆ)
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}