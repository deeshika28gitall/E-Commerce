<?php

namespace Database\Seeders;

use App\Models\CustomerReview;
use Illuminate\Database\Seeder;

class CustomerReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (CustomerReview::query()->exists()) {
            return;
        }

        $now = now();

        $reviews = [
            [
                'name' => 'Priya Sharma',
                'city' => 'Mumbai',
                'image' => 'https://randomuser.me/api/portraits/women/44.jpg',
                'review_message' => 'The curation feels premium and practical. I found festive outfits that looked polished without endless scrolling.',
            ],
            [
                'name' => 'Aarav Mehta',
                'city' => 'Bengaluru',
                'image' => 'https://randomuser.me/api/portraits/men/32.jpg',
                'review_message' => 'The menswear selection is sharp. I liked how easy it was to jump from everyday shirts to occasion wear.',
            ],
            [
                'name' => 'Nandini Iyer',
                'city' => 'Chennai',
                'image' => 'https://randomuser.me/api/portraits/women/68.jpg',
                'review_message' => 'Beautiful visuals, strong category flow, and a storefront that feels more premium than most catalog sites.',
            ],
        ];

        foreach ($reviews as $review) {
            CustomerReview::create([
                ...$review,
                'email' => null,
                'phone' => null,
                'is_approved' => true,
                'approved_at' => $now,
            ]);
        }
    }
}
