<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $taxonomy = [
            [
                'name' => 'Vehicles',
                'slug' => 'vehicles',
                'children' => [
                    ['name' => 'Cars', 'slug' => 'cars'],
                    ['name' => 'Motorcycles & Scooters', 'slug' => 'motorcycles-scooters'],
                    ['name' => 'Trucks & Buses', 'slug' => 'trucks-buses'],
                    ['name' => 'Vehicle Parts & Accessories', 'slug' => 'vehicle-parts-accessories'],
                ],
            ],
            [
                'name' => 'Property',
                'slug' => 'property',
                'children' => [
                    ['name' => 'Houses & Apartments for Sale', 'slug' => 'houses-apartments-for-sale'],
                    ['name' => 'Houses & Apartments for Rent', 'slug' => 'houses-apartments-for-rent'],
                    ['name' => 'Commercial Property', 'slug' => 'commercial-property'],
                    ['name' => 'Land & Plots', 'slug' => 'land-plots'],
                ],
            ],
            [
                'name' => 'Phones & Tablets',
                'slug' => 'phones-tablets',
                'children' => [
                    ['name' => 'Mobile Phones', 'slug' => 'mobile-phones'],
                    ['name' => 'Tablets', 'slug' => 'tablets'],
                    ['name' => 'Smart Watches', 'slug' => 'smart-watches'],
                    ['name' => 'Phone & Tablet Accessories', 'slug' => 'phone-tablet-accessories'],
                ],
            ],
            [
                'name' => 'Electronics',
                'slug' => 'electronics',
                'children' => [
                    ['name' => 'Laptops & Computers', 'slug' => 'laptops-computers'],
                    ['name' => 'TVs & Audio', 'slug' => 'tvs-audio'],
                    ['name' => 'Cameras & Photography', 'slug' => 'cameras-photography'],
                    ['name' => 'Gaming & Consoles', 'slug' => 'gaming-consoles'],
                    ['name' => 'Networking & Wi-Fi', 'slug' => 'networking-wifi'],
                    ['name' => 'Printers & Scanners', 'slug' => 'printers-scanners'],
                    ['name' => 'Software', 'slug' => 'software'],
                    ['name' => 'Power & Surge Protection', 'slug' => 'power-surge-protection'],
                ],
            ],
            [
                'name' => 'Home & Kitchen',
                'slug' => 'home-kitchen',
                'children' => [
                    ['name' => 'Cookware & Bakeware', 'slug' => 'cookware-bakeware'],
                    ['name' => 'Kitchen Appliances', 'slug' => 'kitchen-appliances'],
                    ['name' => 'Dining & Serveware', 'slug' => 'dining-serveware'],
                    ['name' => 'Bedding & Bath', 'slug' => 'bedding-bath'],
                    ['name' => 'Storage & Organization', 'slug' => 'storage-organization'],
                    ['name' => 'Cleaning Supplies', 'slug' => 'cleaning-supplies'],
                    ['name' => 'Lighting', 'slug' => 'lighting'],
                    ['name' => 'Tools & Home Improvement', 'slug' => 'tools-home-improvement'],
                ],
            ],
            [
                'name' => 'Home, Furniture & Appliances',
                'slug' => 'home-furniture-appliances',
                'children' => [
                    ['name' => 'Furniture', 'slug' => 'furniture'],
                    ['name' => 'Home Decor & Bedding', 'slug' => 'home-decor-bedding'],
                    ['name' => 'Household Supplies', 'slug' => 'household-supplies'],
                    ['name' => 'Refrigerators & Washers', 'slug' => 'refrigerators-washers'],
                    ['name' => 'Office Furniture', 'slug' => 'office-furniture'],
                    ['name' => 'Outdoor & Garden', 'slug' => 'outdoor-garden'],
                ],
            ],
            [
                'name' => 'Fashion',
                'slug' => 'fashion',
                'children' => [
                    ['name' => "Men's Fashion", 'slug' => 'mens-fashion'],
                    ['name' => "Women's Fashion", 'slug' => 'womens-fashion'],
                    ['name' => 'Shoes & Footwear', 'slug' => 'shoes-footwear'],
                    ['name' => 'Bags & Accessories', 'slug' => 'bags-accessories'],
                    ['name' => 'Habesha Traditional Attire', 'slug' => 'habesha-traditional-attire'],
                    ['name' => 'Watches & Jewelry', 'slug' => 'watches-jewelry'],
                ],
            ],
            [
                'name' => 'Beauty & Personal Care',
                'slug' => 'beauty-personal-care',
                'children' => [
                    ['name' => 'Skincare', 'slug' => 'skincare'],
                    ['name' => 'Hair Care', 'slug' => 'hair-care'],
                    ['name' => 'Makeup & Fragrances', 'slug' => 'makeup-fragrances'],
                    ['name' => 'Grooming & Wellness', 'slug' => 'grooming-wellness'],
                ],
            ],
            [
                'name' => 'Services',
                'slug' => 'services',
                'children' => [
                    ['name' => 'Repair & Maintenance Services', 'slug' => 'repair-maintenance-services'],
                    ['name' => 'Logistics & Moving', 'slug' => 'logistics-moving'],
                    ['name' => 'Cleaning & Home Services', 'slug' => 'cleaning-home-services'],
                    ['name' => 'IT & Digital Services', 'slug' => 'it-digital-services'],
                ],
            ],
            [
                'name' => 'Repair & Construction',
                'slug' => 'repair-construction',
                'children' => [
                    ['name' => 'Building Materials', 'slug' => 'building-materials'],
                    ['name' => 'Plumbing & Electrical', 'slug' => 'plumbing-electrical'],
                    ['name' => 'Hand & Power Tools', 'slug' => 'hand-power-tools'],
                    ['name' => 'Doors, Windows & Paint', 'slug' => 'doors-windows-paint'],
                ],
            ],
            [
                'name' => 'Commercial Equipment & Tools',
                'slug' => 'commercial-equipment-tools',
                'children' => [
                    ['name' => 'Restaurant & Catering Equipment', 'slug' => 'restaurant-catering-equipment'],
                    ['name' => 'Medical & Lab Equipment', 'slug' => 'medical-lab-equipment'],
                    ['name' => 'Industrial & Safety Gear', 'slug' => 'industrial-safety-gear'],
                    ['name' => 'Printing & POS Machines', 'slug' => 'printing-pos-machines'],
                ],
            ],
            [
                'name' => 'Leisure & Activities',
                'slug' => 'leisure-activities',
                'children' => [
                    ['name' => 'Sports & Fitness', 'slug' => 'sports-fitness'],
                    ['name' => 'Musical Instruments', 'slug' => 'musical-instruments'],
                    ['name' => 'Books & Stationery', 'slug' => 'books-stationery'],
                    ['name' => 'Art & Collectibles', 'slug' => 'art-collectibles'],
                ],
            ],
            [
                'name' => 'Babies & Kids',
                'slug' => 'babies-kids',
                'children' => [
                    ['name' => 'Baby Gear & Strollers', 'slug' => 'baby-gear-strollers'],
                    ['name' => "Kids' Clothing & Shoes", 'slug' => 'kids-clothing-shoes'],
                    ['name' => 'Toys & Games', 'slug' => 'toys-games'],
                    ['name' => 'Feeding & Nursery', 'slug' => 'feeding-nursery'],
                ],
            ],
            [
                'name' => 'Grocery & Ethiopian Spices',
                'slug' => 'grocery-ethiopian-spices',
                'children' => [
                    ['name' => 'Berbere & Mitmita', 'slug' => 'berbere-mitmita'],
                    ['name' => 'Teff, Grains & Flour', 'slug' => 'teff-grains-flour'],
                    ['name' => 'Ethiopian Coffee & Tea', 'slug' => 'ethiopian-coffee-tea'],
                    ['name' => 'Honey, Oils & Pantry', 'slug' => 'honey-oils-pantry'],
                ],
            ],
            [
                'name' => 'Food, Agriculture & Farming',
                'slug' => 'food-agriculture-farming',
                'children' => [
                    ['name' => 'Groceries & Ethiopian Spices', 'slug' => 'groceries-ethiopian-spices'],
                    ['name' => 'Coffee, Honey & Beverages', 'slug' => 'coffee-honey-beverages'],
                    ['name' => 'Farm Produce & Seeds', 'slug' => 'farm-produce-seeds'],
                    ['name' => 'Agricultural Equipment', 'slug' => 'agricultural-equipment'],
                ],
            ],
            [
                'name' => 'Animals & Pets',
                'slug' => 'animals-pets',
                'children' => [
                    ['name' => 'Dogs & Cats', 'slug' => 'dogs-cats'],
                    ['name' => 'Birds & Poultry', 'slug' => 'birds-poultry'],
                    ['name' => 'Livestock', 'slug' => 'livestock'],
                    ['name' => 'Pet Food & Accessories', 'slug' => 'pet-food-accessories'],
                ],
            ],
        ];

        foreach ($taxonomy as $parentIndex => $group) {
            $parent = Category::query()->updateOrCreate(
                ['slug' => $group['slug']],
                [
                    'name' => $group['name'],
                    'parent_id' => null,
                    'sort_order' => ($parentIndex + 1) * 10,
                ],
            );

            foreach ($group['children'] as $childIndex => $child) {
                Category::query()->updateOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'name' => $child['name'],
                        'parent_id' => $parent->id,
                        'sort_order' => ($childIndex + 1) * 10,
                    ],
                );
            }
        }
    }
}
