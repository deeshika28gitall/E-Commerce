<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('page_contents', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 80);
            $table->string('section_key', 120);
            $table->string('title')->nullable();
            $table->string('short_description', 500)->nullable();
            $table->longText('long_description')->nullable();
            $table->string('button_text', 120)->nullable();
            $table->string('button_link', 2048)->nullable();
            $table->string('image_url', 2048)->nullable();
            $table->string('background_image_url', 2048)->nullable();
            $table->string('badge_text', 120)->nullable();
            $table->string('stats_number', 60)->nullable();
            $table->string('stats_label', 120)->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('meta_keywords', 500)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('extra_data')->nullable();
            $table->timestamps();

            $table->unique(['page_key', 'section_key']);
            $table->index(['page_key', 'display_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('page_contents');
    }
};
