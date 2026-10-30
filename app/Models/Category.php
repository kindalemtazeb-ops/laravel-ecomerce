<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'slug'];

    // አንዲት ካቴጎሪ ብዙ ምርቶች (Products) ሊኖሯት ይችላል
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
