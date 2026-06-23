<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

return new class extends Migration
{
    public function up(): void
    {
        $now = Carbon::now();
        $rows = [];

        $seed = function (string $table, string $type, array $fields) use (&$rows, $now): void {
            DB::table($table)
                ->orderBy('id')
                ->chunkById(200, function ($records) use (&$rows, $type, $fields, $now): void {
                    foreach ($records as $record) {
                        foreach ($fields as $field) {
                            $value = $record->{$field} ?? null;

                            if ($value === null || $value === '') {
                                continue;
                            }

                            $rows[] = [
                                'translatable_type' => $type,
                                'translatable_id' => $record->id,
                                'locale' => 'en',
                                'field' => $field,
                                'value' => is_scalar($value) ? (string) $value : json_encode($value),
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }
                    }
                });
        };

        $seed('products', \App\Models\Product::class, [
            'name',
            'short_description',
            'long_description',
            'badge_text',
        ]);

        $seed('categories', \App\Models\Category::class, [
            'name',
            'description',
        ]);

        $seed('page_contents', \App\Models\PageContent::class, [
            'title',
            'short_description',
            'long_description',
            'button_text',
            'button_link',
            'badge_text',
            'stats_number',
            'stats_label',
            'meta_title',
            'meta_description',
            'meta_keywords',
        ]);

        $seed('coupon_offers', \App\Models\CouponOffer::class, [
            'title',
            'subtitle',
            'discount_text',
            'button_text',
        ]);

        if ($rows !== []) {
            DB::table('translations')->upsert(
                $rows,
                ['translatable_type', 'translatable_id', 'locale', 'field'],
                ['value', 'updated_at']
            );
        }
    }

    public function down(): void
    {
        DB::table('translations')->where('locale', 'en')->delete();
    }
};
