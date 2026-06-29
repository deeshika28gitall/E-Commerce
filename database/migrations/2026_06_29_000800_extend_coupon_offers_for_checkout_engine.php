<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupon_offers', function (Blueprint $table): void {
            $table->string('discount_type', 40)->default('percentage')->after('discount_text');
            $table->decimal('discount_value', 10, 2)->default(0)->after('discount_type');
            $table->decimal('minimum_order_amount', 10, 2)->nullable()->after('discount_value');
            $table->decimal('maximum_discount_amount', 10, 2)->nullable()->after('minimum_order_amount');
            $table->unsignedInteger('total_usage_limit')->nullable()->after('display_order');
            $table->unsignedInteger('per_user_usage_limit')->nullable()->after('total_usage_limit');
            $table->boolean('first_order_only')->default(false)->after('per_user_usage_limit');
            $table->boolean('free_shipping_coupon')->default(false)->after('first_order_only');
            $table->json('product_ids')->nullable()->after('free_shipping_coupon');
            $table->json('category_ids')->nullable()->after('product_ids');
            $table->index('coupon_code');
            $table->index(['is_active', 'start_date', 'end_date']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('coupon_offer_id')->nullable()->after('coupon_code')->constrained('coupon_offers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('coupon_offer_id');
        });

        Schema::table('coupon_offers', function (Blueprint $table): void {
            $table->dropIndex(['coupon_code']);
            $table->dropIndex(['is_active', 'start_date', 'end_date']);
            $table->dropColumn([
                'discount_type',
                'discount_value',
                'minimum_order_amount',
                'maximum_discount_amount',
                'total_usage_limit',
                'per_user_usage_limit',
                'first_order_only',
                'free_shipping_coupon',
                'product_ids',
                'category_ids',
            ]);
        });
    }
};
