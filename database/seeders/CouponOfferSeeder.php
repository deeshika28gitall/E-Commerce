<?php

namespace Database\Seeders;

use App\Models\CouponOffer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CouponOfferSeeder extends Seeder
{
    /**
     * Seed realistic homepage coupon offers.
     */
    public function run(): void
    {
        $imagePool = $this->buildImagePool();

        $offers = [
            [
                'title' => 'Summer Sale',
                'subtitle' => 'Flat savings on selected collections',
                'coupon_code' => 'SUMMER20',
                'discount_text' => 'Flat 20% OFF',
                'discount_type' => CouponOffer::DISCOUNT_PERCENTAGE,
                'discount_value' => 20,
                'button_text' => 'Shop Now',
                'button_link' => route('search.index'),
                'is_active' => true,
                'show_on_homepage' => true,
                'display_order' => 1,
            ],
            [
                'title' => 'Festive Collection Offer',
                'subtitle' => 'Premium festive wear at special prices',
                'coupon_code' => 'FESTIVE15',
                'discount_text' => 'Up To 15% OFF',
                'discount_type' => CouponOffer::DISCOUNT_PERCENTAGE,
                'discount_value' => 15,
                'button_text' => 'Explore Collection',
                'button_link' => route('offers.index'),
                'is_active' => true,
                'show_on_homepage' => true,
                'display_order' => 2,
            ],
            [
                'title' => 'First Order Discount',
                'subtitle' => 'Extra savings for new customers',
                'coupon_code' => 'WELCOME10',
                'discount_text' => '10% OFF First Order',
                'discount_type' => CouponOffer::DISCOUNT_PERCENTAGE,
                'discount_value' => 10,
                'button_text' => 'Start Shopping',
                'button_link' => route('home') . '#trending',
                'is_active' => true,
                'show_on_homepage' => true,
                'display_order' => 3,
            ],
            [
                'title' => 'Weekend Savings',
                'subtitle' => 'Extra value on trending essentials',
                'coupon_code' => 'WEEKEND05',
                'discount_text' => 'Extra 5% OFF',
                'discount_type' => CouponOffer::DISCOUNT_PERCENTAGE,
                'discount_value' => 5,
                'button_text' => 'Browse Deals',
                'button_link' => route('search.index'),
                'is_active' => true,
                'show_on_homepage' => true,
                'display_order' => 4,
            ],
        ];

        foreach ($offers as $index => $offerData) {
            CouponOffer::updateOrCreate(
                ['coupon_code' => $offerData['coupon_code']],
                Arr::add($offerData, 'image_path', $imagePool[$index % max(count($imagePool), 1)] ?? null) + [
                    'start_date' => null,
                    'end_date' => null,
                ]
            );
        }
    }

    /**
     * @return array<int, string>
     */
    private function buildImagePool(): array
    {
        $files = collect()
            ->merge(Storage::disk('public')->allFiles('cms/homepage'))
            ->merge(Storage::disk('public')->allFiles('customer-reviews/images'))
            ->filter(static fn (string $path) => Str::endsWith(Str::lower($path), ['.jpg', '.jpeg', '.png', '.webp', '.gif']))
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($files !== []) {
            return $files;
        }

        return [];
    }
}
