<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('sku')->nullable()->after('collection_type_slug');
            $table->string('barcode')->nullable()->after('sku');
            $table->unsignedInteger('stock_quantity')->default(0)->after('stock');
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('stock_quantity');
            $table->boolean('track_inventory')->default(true)->after('low_stock_threshold');
            $table->boolean('allow_backorder')->default(false)->after('track_inventory');
            $table->boolean('is_out_of_stock')->default(false)->after('allow_backorder');

            $table->index(['sku']);
            $table->index(['barcode']);
            $table->index(['is_out_of_stock', 'track_inventory']);
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->string('barcode')->nullable()->after('sku');
            $table->unsignedInteger('low_stock_threshold')->default(5)->after('stock_quantity');
            $table->boolean('track_inventory')->default(true)->after('low_stock_threshold');
            $table->boolean('allow_backorder')->default(false)->after('track_inventory');
            $table->boolean('is_out_of_stock')->default(false)->after('allow_backorder');

            $table->index(['sku']);
            $table->index(['barcode']);
            $table->index(['is_out_of_stock', 'track_inventory']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->boolean('stock_deducted')->default(false)->after('payment_status');
            $table->boolean('stock_restored')->default(false)->after('stock_deducted');
            $table->timestamp('stock_deducted_at')->nullable()->after('stock_restored');
            $table->timestamp('stock_restored_at')->nullable()->after('stock_deducted_at');
        });

        Schema::create('inventory_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);
            $table->integer('quantity');
            $table->integer('previous_stock');
            $table->integer('new_stock');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
            $table->index(['product_variant_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_id')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('cart_item_id')->nullable();
            $table->unsignedInteger('quantity');
            $table->timestamp('expires_at');
            $table->string('status', 40)->default('active');
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'status']);
            $table->index(['session_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('inventory_logs');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['stock_deducted', 'stock_restored', 'stock_deducted_at', 'stock_restored_at']);
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropIndex(['sku']);
            $table->dropIndex(['barcode']);
            $table->dropIndex(['is_out_of_stock', 'track_inventory']);
            $table->dropColumn(['barcode', 'low_stock_threshold', 'track_inventory', 'allow_backorder', 'is_out_of_stock']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex(['sku']);
            $table->dropIndex(['barcode']);
            $table->dropIndex(['is_out_of_stock', 'track_inventory']);
            $table->dropColumn(['sku', 'barcode', 'stock_quantity', 'low_stock_threshold', 'track_inventory', 'allow_backorder', 'is_out_of_stock']);
        });
    }
};
