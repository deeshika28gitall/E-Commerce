<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaultDiscounts = [
            'SUMMER20' => 20,
            'FESTIVE15' => 15,
            'WELCOME10' => 10,
            'WEEKEND05' => 5,
        ];

        foreach ($defaultDiscounts as $code => $discountValue) {
            DB::table('coupon_offers')
                ->whereRaw('UPPER(coupon_code) = ?', [$code])
                ->where(function ($query): void {
                    $query->whereNull('discount_value')
                        ->orWhere('discount_value', '<=', 0);
                })
                ->update([
                    'discount_type' => 'percentage',
                    'discount_value' => $discountValue,
                    'free_shipping_coupon' => false,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        //
    }
};
