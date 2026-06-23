<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('translations', function (Blueprint $table): void {
            $table->id();
            $table->string('translatable_type', 191);
            $table->unsignedBigInteger('translatable_id');
            $table->string('locale', 12);
            $table->string('field', 191);
            $table->longText('value')->nullable();
            $table->timestamps();

            $table->index(['translatable_type', 'translatable_id', 'locale']);
            $table->unique(['translatable_type', 'translatable_id', 'locale', 'field'], 'translations_unique_translation');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};
