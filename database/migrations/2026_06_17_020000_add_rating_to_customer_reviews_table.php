<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_reviews', function (Blueprint $table) {
            $table->unsignedTinyInteger('rating')
                ->nullable()
                ->after('product_id');

            $table->index(['product_id', 'is_approved', 'rating', 'created_at'], 'customer_reviews_product_status_rating_date_index');
        });
    }

    public function down(): void
    {
        Schema::table('customer_reviews', function (Blueprint $table) {
            $table->dropIndex('customer_reviews_product_status_rating_date_index');
            $table->dropColumn('rating');
        });
    }
};
