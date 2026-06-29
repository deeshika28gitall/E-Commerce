<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('translations', function (Blueprint $table): void {
            $table->string('source_text_hash', 64)->nullable()->after('field');
            $table->string('source_locale', 12)->nullable()->after('source_text_hash');
            $table->string('target_locale', 12)->nullable()->after('source_locale');
            $table->longText('translated_text')->nullable()->after('value');
            $table->string('provider', 40)->nullable()->after('translated_text');
            $table->timestamp('last_translated_at')->nullable()->after('provider');
            $table->index(['source_text_hash', 'source_locale', 'target_locale'], 'translations_text_cache_lookup');
        });
    }

    public function down(): void
    {
        Schema::table('translations', function (Blueprint $table): void {
            $table->dropIndex('translations_text_cache_lookup');
            $table->dropColumn([
                'source_text_hash',
                'source_locale',
                'target_locale',
                'translated_text',
                'provider',
                'last_translated_at',
            ]);
        });
    }
};
