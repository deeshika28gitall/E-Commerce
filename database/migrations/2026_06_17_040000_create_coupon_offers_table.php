<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coupon_offers', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 191);
            $table->string('subtitle', 500)->nullable();
            $table->string('coupon_code', 100);
            $table->string('discount_text', 191);
            $table->string('button_text', 120);
            $table->string('button_link', 2048);
            $table->string('image_path', 2048)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('show_on_homepage')->default(false);
            $table->integer('display_order')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_offers');
    }
};
