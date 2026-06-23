<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('tax_amount', 10, 2)->default(0)->after('shipping_amount');
            $table->string('coupon_code', 80)->nullable()->after('discount_amount');
            $table->string('courier_name')->nullable()->after('order_status');
            $table->string('tracking_number')->nullable()->after('courier_name');
            $table->text('admin_notes')->nullable()->after('notes');
            $table->timestamp('shipped_at')->nullable()->after('admin_notes');
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            $table->timestamp('cancelled_at')->nullable()->after('delivered_at');

            $table->index(['tracking_number']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['tracking_number']);
            $table->dropColumn([
                'tax_amount',
                'coupon_code',
                'courier_name',
                'tracking_number',
                'admin_notes',
                'shipped_at',
                'delivered_at',
                'cancelled_at',
            ]);
        });
    }
};
