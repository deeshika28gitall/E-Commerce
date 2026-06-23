<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductVariantSeeder extends Seeder
{
    private const COLORS = [
        'Navy' => '#001f54',
        'Black' => '#000000',
        'Maroon' => '#800000',
        'Emerald Green' => '#50C878',
        'Beige' => '#F5F5DC',
        'Wine Red' => '#722F37',
        'Royal Blue' => '#4169E1',
    ];

    private const SIZES = ['XS', 'S', 'M', 'L', 'XL'];

    private const PRICE_ADJUSTMENTS = [0, 100, 200, 500];

    public function run(): void
    {
        $productsProcessed = 0;
        $variantsCreated = 0;
        $stockSynced = 0;

        Product::query()
            ->with('variants')
            ->orderBy('id')
            ->chunkById(50, function ($products) use (&$productsProcessed, &$variantsCreated, &$stockSynced): void {
                foreach ($products as $product) {
                    $productsProcessed++;
                    $existingKeys = $product->variants
                        ->mapWithKeys(fn ($variant) => [
                            $this->variantKey($variant->color_name, $variant->size_label) => true,
                        ]);

                    $createdForProduct = 0;

                    foreach ($this->variantPlanForProduct((int) $product->id) as $index => $variantData) {
                        $key = $this->variantKey($variantData['color_name'], $variantData['size_label']);

                        if ($existingKeys->has($key)) {
                            continue;
                        }

                        $product->variants()->create([
                            'color_name' => $variantData['color_name'],
                            'color_code' => $variantData['color_code'],
                            'size_label' => $variantData['size_label'],
                            'stock_quantity' => $variantData['stock_quantity'],
                            'price_adjustment' => $variantData['price_adjustment'],
                            'sku' => $this->skuFor($product, $variantData),
                            'is_active' => true,
                            'sort_order' => $product->variants()->count() + $createdForProduct,
                        ]);

                        $existingKeys->put($key, true);
                        $createdForProduct++;
                        $variantsCreated++;
                    }

                    $oldStock = (int) $product->stock;
                    $product->refresh()->syncVariantStock();

                    if ((int) $product->stock !== $oldStock || $createdForProduct > 0) {
                        $stockSynced++;
                    }
                }
            });

        $this->command?->info("ProductVariantSeeder: {$productsProcessed} products processed.");
        $this->command?->info("ProductVariantSeeder: {$variantsCreated} variants created.");
        $this->command?->info('ProductVariantSeeder: duplicate color + size combinations were skipped.');
        $this->command?->info("ProductVariantSeeder: {$stockSynced} product stock totals synced.");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function variantPlanForProduct(int $productId): array
    {
        $colors = array_keys(self::COLORS);
        $colorCount = 2 + ($productId % 2);
        $startColor = $productId % count($colors);
        $selectedColors = [];

        for ($i = 0; $i < $colorCount; $i++) {
            $selectedColors[] = $colors[($startColor + $i) % count($colors)];
        }

        $plan = [];

        foreach ($selectedColors as $colorIndex => $colorName) {
            $sizeCount = $colorIndex === 0 ? 3 : 2;
            $sizeStart = ($productId + $colorIndex) % count(self::SIZES);

            for ($i = 0; $i < $sizeCount; $i++) {
                $sizeLabel = self::SIZES[($sizeStart + $i) % count(self::SIZES)];
                $seed = $productId + $colorIndex + $i;

                $plan[] = [
                    'color_name' => $colorName,
                    'color_code' => self::COLORS[$colorName],
                    'size_label' => $sizeLabel,
                    'stock_quantity' => 5 + (($productId * 7 + $colorIndex * 5 + $i * 3) % 26),
                    'price_adjustment' => self::PRICE_ADJUSTMENTS[$seed % count(self::PRICE_ADJUSTMENTS)],
                ];
            }
        }

        return $plan;
    }

    private function variantKey(string $colorName, string $sizeLabel): string
    {
        return mb_strtolower(trim($colorName)) . '|' . mb_strtolower(trim($sizeLabel));
    }

    /**
     * @param  array<string, mixed>  $variantData
     */
    private function skuFor(Product $product, array $variantData): string
    {
        $color = preg_replace('/[^A-Z0-9]+/', '', strtoupper((string) $variantData['color_name']));
        $size = preg_replace('/[^A-Z0-9]+/', '', strtoupper((string) $variantData['size_label']));

        return 'PV-' . $product->id . '-' . substr($color ?: 'COLOR', 0, 5) . '-' . ($size ?: 'SIZE');
    }
}
