<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('language_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->string('country_label', 12)->default('IN');
            $table->string('default_language', 12)->default('EN');
            $table->json('available_languages')->nullable();
            $table->timestamps();
        });

        DB::table('language_settings')->insert([
            'is_enabled' => true,
            'country_label' => 'IN',
            'default_language' => 'EN',
            'available_languages' => json_encode(['EN', 'HI', 'TA', 'TE', 'KN', 'ML', 'BN', 'MR'], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('language_settings');
    }
};
