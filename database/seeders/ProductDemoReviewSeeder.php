<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\CustomerReview;
use Illuminate\Database\Seeder;

class ProductDemoReviewSeeder extends Seeder
{
    /**
     * Seed approved demo reviews for every product.
     */
    public function run(): void
    {
        $products = Product::query()
            ->orderBy('id')
            ->get();

        if ($products->isEmpty()) {
            return;
        }

        $now = now();

        $reviewTemplates = [
            [
                'name' => 'Priya Sharma',
                'city' => 'Mumbai',
                'phone' => '9876501201',
                'rating' => 5,
                'message' => 'Beautiful finish, reliable sizing, and premium packaging. The product feels exactly as polished as it looks online.',
            ],
            [
                'name' => 'Aarav Mehta',
                'city' => 'Bengaluru',
                'phone' => '9876501202',
                'rating' => 4,
                'message' => 'The fabric quality and stitching are impressive. It arrived on time and matched the product photos well.',
            ],
            [
                'name' => 'Nandini Iyer',
                'city' => 'Chennai',
                'phone' => null,
                'rating' => 5,
                'message' => 'A thoughtful purchase with a premium feel. The color, fit, and overall presentation are all spot on.',
            ],
            [
                'name' => 'Rahul Kapoor',
                'city' => 'Delhi',
                'phone' => '9876501204',
                'rating' => 4,
                'message' => 'Great value for the quality. The product looks clean, feels comfortable, and works well for everyday wear.',
            ],
        ];

        foreach ($products as $productIndex => $product) {
            // Seed three demo reviews per product, but never duplicate existing rows.
            for ($offset = 0; $offset < 3; $offset++) {
                $template = $reviewTemplates[($productIndex + $offset) % count($reviewTemplates)];
                $email = sprintf('demo.%s.%d@aaranya.test', $product->slug, $offset + 1);

                CustomerReview::firstOrCreate(
                    [
                        'product_id' => $product->id,
                        'email' => $email,
                    ],
                    [
                        'rating' => $template['rating'],
                        'name' => $template['name'],
                        'phone' => $template['phone'],
                        'city' => $template['city'],
                        'image' => null,
                        'review_message' => sprintf('%s %s', $product->name, $template['message']),
                        'is_approved' => true,
                        'approved_at' => $now,
                    ]
                );
            }
        }
    }
}
