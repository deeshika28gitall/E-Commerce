<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('language_settings', function (Blueprint $table): void {
            $table->string('translation_provider', 40)->default('disabled')->after('available_languages');
            $table->text('translation_api_key')->nullable()->after('translation_provider');
            $table->text('translation_api_secret')->nullable()->after('translation_api_key');
            $table->string('translation_api_endpoint', 2048)->nullable()->after('translation_api_secret');
            $table->string('translation_source_language', 12)->default('en')->after('translation_api_endpoint');
            $table->string('translation_target_language', 12)->default('hi')->after('translation_source_language');
            $table->boolean('auto_translate_enabled')->default(false)->after('translation_target_language');
            $table->boolean('cache_translations')->default(true)->after('auto_translate_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('language_settings', function (Blueprint $table): void {
            $table->dropColumn([
                'translation_provider',
                'translation_api_key',
                'translation_api_secret',
                'translation_api_endpoint',
                'translation_source_language',
                'translation_target_language',
                'auto_translate_enabled',
                'cache_translations',
            ]);
        });
    }
};
