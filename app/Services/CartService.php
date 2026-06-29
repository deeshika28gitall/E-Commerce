<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class CartService
{
    private const SESSION_KEY = 'cart.items';
    private const FALLBACK_IMAGE = 'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=1200&q=80';

    public function __construct(private InventoryService $inventory)
    {
    }

    public function items(): Collection
    {
        $storedItems = $this->normalizeStoredItems($this->storedItems());

        if ($storedItems === []) {
            return collect();
        }

        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('id', array_map('intval', array_keys($storedItems)))
            ->get()
            ->keyBy('id');

        $normalized = [];
        $items = collect();

        foreach ($storedItems as $productId => $storedItem) {
            $variant = $variants->get((int) $productId);

            if (! $variant || ! $variant->product || ! $variant->isPurchasable()) {
                continue;
            }

            $quantity = $this->clampQuantity((int) data_get($storedItem, 'quantity', 1), $this->inventory->availableStock($variant));
            $item = $this->buildItem($variant, $quantity, data_get($storedItem, 'selected_image'));

            $normalized[(string) $variant->id] = $item;
            $items->push($item);
        }

        if ($normalized !== $storedItems) {
            $this->putItems($normalized);
        }

        return $items;
    }

    public function count(): int
    {
        return $this->items()->sum('quantity');
    }

    public function subtotal(): float
    {
        return round($this->items()->sum('line_total'), 2);
    }

    public function quantityFor(int $productId): int
    {
        $storedItems = $this->normalizeStoredItems($this->storedItems());

        return (int) data_get($storedItems, $productId . '.quantity', 0);
    }

    public function add(ProductVariant $variant, int $quantity = 1, ?string $selectedImage = null): array
    {
        $quantity = max(1, $quantity);
        $storedItems = $this->normalizeStoredItems($this->storedItems());
        $currentQuantity = (int) data_get($storedItems, $variant->id . '.quantity', 0);
        $newQuantity = $this->clampQuantity($currentQuantity + $quantity, $this->inventory->availableStock($variant));
        $item = $this->buildItem($variant, $newQuantity, $selectedImage ?: data_get($storedItems, $variant->id . '.selected_image'));

        $storedItems[(string) $variant->id] = $item;
        $this->putItems($storedItems);

        return $item;
    }

    public function setQuantity(ProductVariant $variant, int $quantity): array
    {
        $storedItems = $this->normalizeStoredItems($this->storedItems());
        $newQuantity = $this->clampQuantity($quantity, $this->inventory->availableStock($variant));
        $item = $this->buildItem($variant, $newQuantity, data_get($storedItems, $variant->id . '.selected_image'));

        $storedItems[(string) $variant->id] = $item;
        $this->putItems($storedItems);

        return $item;
    }

    public function remove(int $productId): void
    {
        $storedItems = $this->normalizeStoredItems($this->storedItems());
        unset($storedItems[(string) $productId]);

        $this->putItems($storedItems);
    }

    public function clear(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    private function storedItems(): array
    {
        $items = session(self::SESSION_KEY, []);

        return is_array($items) ? $items : [];
    }

    private function putItems(array $items): void
    {
        session()->put(self::SESSION_KEY, $items);
    }

    private function normalizeStoredItems(array $storedItems): array
    {
        if ($storedItems === []) {
            return [];
        }

        $normalized = [];

        foreach ($storedItems as $key => $storedItem) {
            $variant = null;
            $variantId = (int) data_get($storedItem, 'variant_id', 0);

            if ($variantId > 0) {
                $variant = ProductVariant::query()
                    ->with('product')
                    ->whereKey($variantId)
                    ->first();
            }

            if (! $variant) {
                $productId = (int) data_get($storedItem, 'product_id', 0);

                if ($productId > 0) {
                    $variant = ProductVariant::query()
                        ->with('product')
                        ->where('product_id', $productId)
                        ->where('is_active', true)
                        ->where(function ($query): void {
                            $query->where('stock_quantity', '>', 0)
                                ->orWhere('allow_backorder', true)
                                ->orWhere('track_inventory', false);
                        })
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->first()
                        ?: ProductVariant::query()
                            ->with('product')
                            ->where('product_id', $productId)
                            ->orderBy('sort_order')
                            ->orderBy('id')
                            ->first();
                }
            }

            if (! $variant || ! $variant->product) {
                continue;
            }

            if (! $variant->isPurchasable()) {
                continue;
            }

            $quantity = $this->clampQuantity((int) data_get($storedItem, 'quantity', 1), $this->inventory->availableStock($variant));
            $normalized[(string) $variant->id] = $this->buildItem($variant, $quantity, data_get($storedItem, 'selected_image'));
        }

        return $normalized;
    }

    private function buildItem(ProductVariant $variant, int $quantity, ?string $selectedImage = null): array
    {
        $product = $variant->product;
        $basePrice = $product?->has_sale ? (float) $product->sale_price : (float) $product?->price;
        $adjustment = (float) ($variant->price_adjustment ?? 0);
        $unitPrice = round($basePrice + $adjustment, 2);
        $resolvedSelectedImage = Product::resolveImageUrl($selectedImage)
            ?: $variant->resolved_main_image_url
            ?: $product?->resolved_main_image_url
            ?: self::FALLBACK_IMAGE;

        return [
            'product_id' => $product?->id,
            'variant_id' => $variant->id,
            'name' => $product?->name,
            'slug' => $product?->slug,
            'main_image' => $resolvedSelectedImage,
            'selected_image' => $resolvedSelectedImage,
            'price' => (float) ($product?->price ?? 0),
            'sale_price' => $product?->has_sale ? (float) $product->sale_price : null,
            'color_name' => $variant->color_name,
            'color_code' => $variant->color_code,
            'size_label' => $variant->size_label,
            'sku' => $variant->sku,
            'price_adjustment' => (float) ($variant->price_adjustment ?? 0),
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'line_total' => round($unitPrice * $quantity, 2),
            'stock' => (int) $variant->stock_quantity,
        ];
    }

    private function clampQuantity(int $quantity, int $stock): int
    {
        if ($stock === PHP_INT_MAX) {
            return max(1, $quantity);
        }

        if ($stock < 1) {
            return 0;
        }

        return max(1, min($quantity, $stock));
    }
}
