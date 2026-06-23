<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', function (Blueprint $table): void {
            $table->boolean('show_trending')->default(false)->after('status');
            $table->boolean('show_new_arrival')->default(false)->after('show_trending');
            $table->boolean('show_best_seller')->default(false)->after('show_new_arrival');
            $table->boolean('show_offer')->default(false)->after('show_best_seller');
            $table->boolean('show_festive')->default(false)->after('show_offer');
            $table->unsignedInteger('homepage_sort_order')->nullable()->after('show_festive');
            $table->string('badge_text', 120)->nullable()->after('homepage_sort_order');
        });

        if (! Schema::hasTable('page_contents')) {
            return;
        }

        $sectionFlagMap = [
            'trending_now' => 'show_trending',
            'new_arrivals' => 'show_new_arrival',
            'best_sellers' => 'show_best_seller',
            'offers' => 'show_offer',
            'festive_collection' => 'show_festive',
        ];

        $sortOrders = [];

        $homepageSections = DB::table('page_contents')
            ->where('page_key', 'homepage')
            ->whereIn('section_key', array_keys($sectionFlagMap))
            ->get();

        foreach ($homepageSections as $section) {
            $sectionKey = (string) $section->section_key;
            $flagColumn = $sectionFlagMap[$sectionKey] ?? null;

            if ($flagColumn === null) {
                continue;
            }

            $extraData = $this->decodeExtraData($section->extra_data);
            $items = is_array(Arr::get($extraData, 'items')) ? Arr::get($extraData, 'items') : [];

            foreach (array_values($items) as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $slug = $this->resolveSlug($item);

                if ($slug === null) {
                    continue;
                }

                $product = DB::table('products')->where('slug', $slug)->first();

                if (! $product) {
                    continue;
                }

                $currentBadge = trim((string) ($product->badge_text ?? ''));
                $incomingBadge = trim((string) ($item['badge'] ?? $item['badge_text'] ?? ''));
                $sortOrder = $index + 1;

                if (! array_key_exists($product->id, $sortOrders) || $sortOrder < $sortOrders[$product->id]) {
                    $sortOrders[$product->id] = $sortOrder;
                }

                DB::table('products')
                    ->where('id', $product->id)
                    ->update([
                        $flagColumn => true,
                        'homepage_sort_order' => $sortOrders[$product->id],
                        'badge_text' => $currentBadge !== '' ? $currentBadge : ($incomingBadge !== '' ? $incomingBadge : null),
                    ]);
            }

            DB::table('page_contents')
                ->where('id', $section->id)
                ->update([
                    'extra_data' => null,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn([
                    'show_trending',
                    'show_new_arrival',
                    'show_best_seller',
                    'show_offer',
                    'show_festive',
                    'homepage_sort_order',
                    'badge_text',
                ]);
            });
        }
    }

    private function decodeExtraData(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function resolveSlug(array $item): ?string
    {
        $slug = trim((string) ($item['slug'] ?? ''));

        if ($slug !== '') {
            return $slug;
        }

        $url = trim((string) ($item['url'] ?? ''));

        if ($url === '') {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $path = trim($path, '/');

        if ($path === '') {
            return null;
        }

        return Str::of($path)->afterLast('/')->toString();
    }
};
