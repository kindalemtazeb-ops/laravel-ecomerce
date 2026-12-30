<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategorySeeder::class);

        // 1. ካቴጎሪዎችን መፍጠር
        $electronics = Category::firstOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics'],
        );

        $fashion = Category::firstOrCreate(
            ['slug' => 'fashion'],
            ['name' => 'Fashion'],
        );

        // 2. ምርቶችን መፍጠር
        Product::create([
            'category_id' => $electronics->id,
            'name' => 'HP EliteBook Laptop',
            'slug' => 'hp-elitebook-laptop',
            'description' => 'Core i5 8th Gen, 8GB RAM, 512GB SSD High Performance Laptop.',
            'price' => 45000.00,
            'stock' => 10,
            'image' => null,
            'status' => 'approved',
        ]);

        Product::create([
            'category_id' => $electronics->id,
            'name' => 'Wireless Bluetooth Headphones',
            'slug' => 'wireless-bluetooth-headphones',
            'description' => 'Noise-cancelling over-ear headphones with long battery life.',
            'price' => 3500.00,
            'stock' => 25,
            'image' => null,
            'status' => 'approved',
        ]);

        Product::create([
            'category_id' => $fashion->id,
            'name' => 'Classic Leather Jacket',
            'slug' => 'classic-leather-jacket',
            'description' => 'Premium quality black leather jacket.',
            'price' => 5500.00,
            'stock' => 15,
            'image' => null,
            'status' => 'approved',
        ]);
    }
}
