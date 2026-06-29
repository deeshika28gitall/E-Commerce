<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\WishlistItem;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WishlistController extends Controller
{
    public function index(): View
    {
        $items = auth()->user()
            ->wishlistItems()
            ->with([
                'product.variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
                'variant',
            ])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('account.wishlist', [
            'items' => $items,
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where(fn ($query) => $query->where('status', 'active')),
            ],
            'variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')],
            'return_url' => ['nullable', 'string', 'max:2048'],
        ]);

        $product = Product::query()
            ->active()
            ->whereKey($validated['product_id'])
            ->firstOrFail();

        $variantId = isset($validated['variant_id']) ? (int) $validated['variant_id'] : null;

        if ($variantId) {
            $this->validatedVariant($product, $variantId, requireStock: false);
        }

        $user = auth()->user();
        $query = $user->wishlistItems()
            ->where('product_id', $product->id);

        if ($query->exists()) {
            $query->delete();
            $message = 'Removed from wishlist.';
        } else {
            $user->wishlistItems()->firstOrCreate([
                'product_id' => $product->id,
                'variant_id' => $variantId,
            ]);
            $message = 'Added to wishlist.';
        }

        return redirect($validated['return_url'] ?? url()->previous())
            ->with('cart_success', $message);
    }

    public function destroy(WishlistItem $wishlistItem): RedirectResponse
    {
        $this->authorizeWishlistItem($wishlistItem);
        $wishlistItem->delete();

        return back()->with('cart_success', 'Item removed from wishlist.');
    }

    public function moveToCart(Request $request, WishlistItem $wishlistItem, CartService $cart): RedirectResponse
    {
        $this->authorizeWishlistItem($wishlistItem);
        $wishlistItem->loadMissing(['product', 'variant']);

        if (! $wishlistItem->product || $wishlistItem->product->status !== 'active') {
            throw ValidationException::withMessages([
                'product_id' => 'This product is no longer available.',
            ]);
        }

        $activeVariants = $wishlistItem->product->variants()
            ->active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($activeVariants->isEmpty()) {
            throw ValidationException::withMessages([
                'variant_id' => 'This product is currently out of stock.',
            ]);
        }

        $validated = $request->validate([
            'variant_id' => ['nullable', 'integer', Rule::exists('product_variants', 'id')],
        ]);

        $variant = null;

        if (isset($validated['variant_id'])) {
            $variant = $this->validatedVariant($wishlistItem->product, (int) $validated['variant_id']);
        } elseif ($wishlistItem->variant_id) {
            $variant = $activeVariants->firstWhere('id', $wishlistItem->variant_id);
        } elseif ($activeVariants->count() === 1) {
            $variant = $activeVariants->first();
        }

        if (! $variant) {
            throw ValidationException::withMessages([
                'variant_id' => 'Please select a color and size before moving this item to cart.',
            ]);
        }

        $cart->add($variant, 1);
        $wishlistItem->delete();

        return redirect()
            ->route('cart.index')
            ->with('cart_success', 'Moved wishlist item to cart.');
    }

    private function authorizeWishlistItem(WishlistItem $wishlistItem): void
    {
        abort_unless((int) $wishlistItem->user_id === auth()->id(), 403);
    }

    private function validatedVariant(Product $product, int $variantId, bool $requireStock = true): ProductVariant
    {
        $variant = ProductVariant::query()
            ->whereKey($variantId)
            ->where('product_id', $product->id)
            ->firstOrFail();

        if (! $variant->is_active || ($requireStock && ! $variant->loadMissing('product')->isPurchasable())) {
            throw ValidationException::withMessages([
                'variant_id' => 'Please select an available color and size.',
            ]);
        }

        return $variant;
    }
}
