<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_review_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('review_id')->constrained('customer_reviews')->cascadeOnDelete();
            $table->string('file_path', 2048);
            $table->string('file_type', 20);
            $table->string('original_name', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['review_id', 'sort_order']);
            $table->index(['review_id', 'file_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_review_media');
    }
};
