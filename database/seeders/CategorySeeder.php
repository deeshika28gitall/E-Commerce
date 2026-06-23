<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Women',
                'slug' => 'women',
                'description' => 'Elegant sarees, dresses, kurtis, co-ords, and festive layers for every season.',
                'hero_image' => 'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=1200&q=80',
            ],
            [
                'name' => 'Men',
                'slug' => 'men',
                'description' => 'Refined kurtas, shirts, overshirts, and smart casual fashion for modern wardrobes.',
                'hero_image' => 'https://images.unsplash.com/photo-1516762689617-e1cffcef479d?auto=format&fit=crop&w=1200&q=80',
            ],
            [
                'name' => 'New Arrivals',
                'slug' => 'new-arrivals',
                'description' => 'Fresh fashion drops with premium silhouettes, modern cuts, and new-season energy.',
                'hero_image' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1200&q=80',
            ],
            [
                'name' => 'Offers',
                'slug' => 'offers',
                'description' => 'Best-value styles, limited-time markdowns, and premium picks at sharper prices.',
                'hero_image' => 'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=1200&q=80',
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }
}
