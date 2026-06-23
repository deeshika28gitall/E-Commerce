<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(CartService $cart)
    {
        $items = $cart->items();

        return view('cart.index', [
            'items' => $items,
            'subtotal' => $cart->subtotal(),
            'cartCount' => $cart->count(),
        ]);
    }

    public function store(Request $request, CartService $cart)
    {
        $payload = $this->validateCartPayload($request);
        $variant = $this->loadVariant((int) $payload['product_id'], (int) $payload['variant_id']);
        $quantity = max(1, (int) ($payload['quantity'] ?? 1));
        $selectedImage = trim((string) ($payload['selected_image'] ?? ''));

        $currentQuantity = $cart->quantityFor($variant->id);
        $desiredQuantity = $currentQuantity + $quantity;
        $item = $cart->add($variant, $quantity, $selectedImage);
        $flashKey = $item['quantity'] < $desiredQuantity ? 'cart_warning' : 'cart_success';
        $message = $item['quantity'] < $desiredQuantity
            ? 'Only ' . $item['quantity'] . ' item(s) were available, so your cart was updated to the maximum stock.'
            : 'Added to cart.';

        return back()->with($flashKey, $message);
    }

    public function buyNow(Request $request, CartService $cart)
    {
        $payload = $this->validateCartPayload($request);
        $variant = $this->loadVariant((int) $payload['product_id'], (int) $payload['variant_id']);
        $quantity = max(1, (int) ($payload['quantity'] ?? 1));
        $selectedImage = trim((string) ($payload['selected_image'] ?? ''));

        $currentQuantity = $cart->quantityFor($variant->id);
        $desiredQuantity = $currentQuantity + $quantity;
        $item = $cart->add($variant, $quantity, $selectedImage);
        $flashKey = $item['quantity'] < $desiredQuantity ? 'cart_warning' : 'cart_success';
        $message = $item['quantity'] < $desiredQuantity
            ? 'Only ' . $item['quantity'] . ' item(s) were available, so your cart was updated to the maximum stock.'
            : 'Ready in your cart.';

        return redirect()
            ->route('cart.index')
            ->with($flashKey, $message);
    }

    public function update(Request $request, ProductVariant $variant, CartService $cart)
    {
        $variant->loadMissing('product');

        if (! $variant->is_active || ! $variant->product || $variant->product->status !== 'active' || (int) $variant->stock_quantity < 1) {
            $cart->remove($variant->id);

            throw ValidationException::withMessages([
                'direction' => 'This item is no longer available.',
            ]);
        }

        $validated = $request->validate([
            'direction' => ['required', Rule::in(['increase', 'decrease'])],
        ]);

        $currentQuantity = $cart->quantityFor($variant->id);

        if ($currentQuantity < 1) {
            throw ValidationException::withMessages([
                'direction' => 'This item is no longer in your cart.',
            ]);
        }

        $newQuantity = $validated['direction'] === 'increase'
            ? min($currentQuantity + 1, (int) $variant->stock_quantity)
            : max(1, $currentQuantity - 1);

        $cart->setQuantity($variant, $newQuantity);

        return back()->with('cart_success', 'Cart updated.');
    }

    public function destroy(ProductVariant $variant, CartService $cart)
    {
        $cart->remove($variant->id);

        return back()->with('cart_success', 'Item removed from your cart.');
    }

    private function validateCartPayload(Request $request): array
    {
        return $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'variant_id' => [
                'required',
                'integer',
                Rule::exists('product_variants', 'id'),
            ],
            'selected_image' => ['nullable', 'string', 'max:2048'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:999'],
        ]);
    }

    private function loadVariant(int $productId, int $variantId): ProductVariant
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->whereKey($variantId)
            ->firstOrFail();

        if (! $variant->product || (int) $variant->product->id !== $productId || $variant->product->status !== 'active') {
            throw ValidationException::withMessages([
                'variant_id' => 'Please select a valid color and size combination.',
            ]);
        }

        if (! $variant->is_active || (int) $variant->stock_quantity < 1) {
            throw ValidationException::withMessages([
                'variant_id' => 'This color and size are out of stock.',
            ]);
        }

        return $variant;
    }
}
