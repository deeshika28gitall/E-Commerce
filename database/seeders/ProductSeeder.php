<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'slug');

        $products = [
            [
                'category_slug' => 'women',
                'name' => 'Rose Gold Banarasi Saree',
                'slug' => 'rose-gold-banarasi-saree',
                'short_description' => 'A luminous Banarasi drape with festive zari detail and premium finish.',
                'long_description' => 'Crafted for weddings, celebrations, and special evenings, this saree balances rich traditional texture with an elegant modern palette. The drape is lightweight, polished, and designed to move beautifully through long events.',
                'price' => 6499,
                'sale_price' => 4999,
                'stock' => 18,
                'main_image' => 'https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1512436991641-6745cdb1723f?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
            [
                'category_slug' => 'women',
                'name' => 'Ivory Silk Anarkali',
                'slug' => 'ivory-silk-anarkali',
                'short_description' => 'An elegant silhouette for wedding receptions and festive occasions.',
                'long_description' => 'This statement Anarkali features soft structure, a graceful flare, and a luxurious ivory finish. It is styled to feel occasion-ready without losing comfort, making it ideal for the Indian festive calendar.',
                'price' => 7990,
                'sale_price' => 5990,
                'stock' => 12,
                'main_image' => 'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1539109136881-3be0616acf4b?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
            [
                'category_slug' => 'men',
                'name' => 'Indigo Drape Kurta Set',
                'slug' => 'indigo-drape-kurta-set',
                'short_description' => 'A clean festive kurta set with tailored shape and rich indigo tone.',
                'long_description' => 'Designed for festive functions and family gatherings, this kurta set brings a contemporary drape feel to classic Indian menswear. The fabric falls neatly, and the set is finished with premium detailing.',
                'price' => 4299,
                'sale_price' => 2999,
                'stock' => 24,
                'main_image' => 'https://images.unsplash.com/photo-1506629905607-d9f4b3f5d0b7?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1506629905607-d9f4b3f5d0b7?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
            [
                'category_slug' => 'men',
                'name' => 'Classic Linen Shirt',
                'slug' => 'classic-linen-shirt',
                'short_description' => 'A breathable wardrobe staple for weekend and workwear styling.',
                'long_description' => 'This linen shirt is built for everyday elegance. It works with chinos, denim, and layered looks, making it an easy year-round option for a polished menswear edit.',
                'price' => 2199,
                'sale_price' => 1499,
                'stock' => 36,
                'main_image' => 'https://images.unsplash.com/photo-1523398002811-999ca8dec234?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1523398002811-999ca8dec234?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1473966968600-fa801b869a1a?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
            [
                'category_slug' => 'new-arrivals',
                'name' => 'Textured Overshirt',
                'slug' => 'textured-overshirt',
                'short_description' => 'A modern layering piece with clean lines and premium texture.',
                'long_description' => 'The overshirt brings a smart casual edge to the new arrivals edit. Style it open over tees or buttoned up with trousers for a clean premium look.',
                'price' => 2799,
                'sale_price' => 1899,
                'stock' => 15,
                'main_image' => 'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1483985988355-763728e1935b?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1516762689617-e1cffcef479d?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
            [
                'category_slug' => 'new-arrivals',
                'name' => 'Evening Flare Dress',
                'slug' => 'evening-flare-dress',
                'short_description' => 'A flattering evening silhouette made for dinners and celebrations.',
                'long_description' => 'This dress blends premium flow, subtle volume, and occasion-ready polish. It is designed to read luxurious in motion and pair easily with heels or statement accessories.',
                'price' => 4190,
                'sale_price' => 2950,
                'stock' => 10,
                'main_image' => 'https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1529139574466-a303027c1d8b?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
            [
                'category_slug' => 'offers',
                'name' => 'Copper Embroidered Kurta',
                'slug' => 'copper-embroidered-kurta',
                'short_description' => 'A festive bestseller with subtle shine and a value-led sale price.',
                'long_description' => 'This kurta is ideal for festive functions when you want something sharp, celebratory, and accessible. The embroidery is refined, while the sale price gives the Offers category a strong anchor item.',
                'price' => 3499,
                'sale_price' => 2199,
                'stock' => 20,
                'main_image' => 'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1515886657613-9f3515b0c78f?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1506629905607-d9f4b3f5d0b7?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
            [
                'category_slug' => 'offers',
                'name' => 'Pearl Cotton Kurti',
                'slug' => 'pearl-cotton-kurti',
                'short_description' => 'An everyday essential with clean tailoring and seasonal savings.',
                'long_description' => 'Built for comfort and repeat wear, this cotton kurti is a straightforward addition to the Offers page. It remains polished enough for workwear while staying lightweight and versatile.',
                'price' => 1990,
                'sale_price' => 1299,
                'stock' => 30,
                'main_image' => 'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=1200&q=80',
                'gallery_images' => [
                    'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=1200&q=80',
                    'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=1200&q=80',
                ],
                'status' => 'active',
            ],
        ];

        foreach ($products as $product) {
            $record = Product::updateOrCreate(
                ['slug' => $product['slug']],
                [
                    'category_id' => $categories[$product['category_slug']],
                    'name' => $product['name'],
                    'short_description' => $product['short_description'],
                    'long_description' => $product['long_description'],
                    'price' => $product['price'],
                    'sale_price' => $product['sale_price'],
                    'stock' => $product['stock'],
                    'main_image' => $product['main_image'],
                    'gallery_images' => $product['gallery_images'],
                    'status' => $product['status'],
                ]
            );

            $record->categories()->sync([$categories[$product['category_slug']]]);
        }
    }
}
