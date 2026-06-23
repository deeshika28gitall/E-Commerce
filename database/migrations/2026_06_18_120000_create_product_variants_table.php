<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('color_name');
            $table->string('color_code', 20)->nullable();
            $table->string('size_label', 40);
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->decimal('price_adjustment', 10, 2)->nullable();
            $table->string('sku')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['product_id', 'is_active', 'sort_order']);
            $table->unique(['product_id', 'color_name', 'size_label'], 'product_variants_color_size_unique');
        });

        if (! Schema::hasTable('products')) {
            return;
        }

        $now = now();
        $products = DB::table('products')->select('id', 'stock')->orderBy('id')->get();

        foreach ($products as $product) {
            DB::table('product_variants')->insert([
                'product_id' => $product->id,
                'color_name' => 'Default',
                'color_code' => null,
                'size_label' => 'One Size',
                'stock_quantity' => (int) $product->stock,
                'price_adjustment' => null,
                'sku' => null,
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
