<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('tracking_url')->nullable()->after('tracking_number');
            $table->string('shipment_id')->nullable()->after('tracking_url');
            $table->string('shipping_status', 40)->default('pending')->after('shipment_id');
            $table->text('shipping_notes')->nullable()->after('shipping_status');
            $table->date('estimated_delivery_date')->nullable()->after('shipping_notes');
            $table->date('actual_delivery_date')->nullable()->after('estimated_delivery_date');

            $table->index(['shipping_status', 'created_at']);
            $table->index(['shipment_id']);
        });

        Schema::create('order_shipping_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 40);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_shipping_histories');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex(['shipping_status', 'created_at']);
            $table->dropIndex(['shipment_id']);
            $table->dropColumn([
                'tracking_url',
                'shipment_id',
                'shipping_status',
                'shipping_notes',
                'estimated_delivery_date',
                'actual_delivery_date',
            ]);
        });
    }
};
