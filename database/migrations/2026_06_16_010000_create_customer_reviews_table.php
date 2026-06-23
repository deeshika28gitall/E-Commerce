<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('image', 2048)->nullable();
            $table->text('review_message');
            $table->boolean('is_approved')->default(false);
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['is_approved', 'created_at']);
        });

        if (! Schema::hasTable('page_contents')) {
            return;
        }

        $legacyReviews = DB::table('page_contents')
            ->where('page_key', 'homepage')
            ->where('section_key', 'customer_reviews')
            ->value('extra_data');

        if (! is_string($legacyReviews) || trim($legacyReviews) === '') {
            return;
        }

        $decoded = json_decode($legacyReviews, true);
        $items = is_array(data_get($decoded, 'items')) ? data_get($decoded, 'items') : [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $name = trim((string) ($item['name'] ?? ''));
            $city = trim((string) ($item['role'] ?? $item['city'] ?? ''));
            $reviewMessage = trim((string) ($item['quote'] ?? $item['review_message'] ?? ''));

            if ($name === '' || $reviewMessage === '') {
                continue;
            }

            DB::table('customer_reviews')->insert([
                'name' => $name,
                'email' => null,
                'phone' => null,
                'city' => $city !== '' ? $city : null,
                'image' => isset($item['image']) && is_string($item['image']) ? $item['image'] : null,
                'review_message' => $reviewMessage,
                'is_approved' => true,
                'approved_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('page_contents')
            ->where('page_key', 'homepage')
            ->where('section_key', 'customer_reviews')
            ->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_reviews');
    }
};
