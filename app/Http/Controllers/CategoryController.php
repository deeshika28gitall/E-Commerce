<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CouponOffer;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    public function offers(Request $request)
    {
        $category = Category::query()->where('slug', 'offers')->first()
            ?? new Category([
                'name' => 'Offers',
                'slug' => 'offers',
                'description' => 'Shop current Aaranya offers and coupon-eligible styles.',
            ]);

        return $this->show($request, $category);
    }

    public function show(Request $request, Category $category)
    {
        if ($request->filled('category') && $request->query('category') !== $category->slug) {
            $query = $request->except('category', 'page');

            return redirect()->route('categories.show', [$request->query('category')] + $query);
        }

        $filters = $request->only(['min_price', 'max_price', 'stock', 'sale', 'sort', 'category']);

        $selectedCoupon = $this->selectedCoupon($request, $category);
        $selectedCouponCode = $selectedCoupon?->normalizedCode();
        $couponProductIds = collect($selectedCoupon?->product_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values();
        $couponCategoryIds = collect($selectedCoupon?->category_ids ?? [])->map(fn ($id) => (int) $id)->filter()->values();
        $showingCouponProducts = $selectedCoupon
            && ($couponProductIds->isNotEmpty() || $couponCategoryIds->isNotEmpty());

        $products = Product::query()
            ->with(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->withApprovedReviewStats()
            ->active()
            ->when($showingCouponProducts, function ($query) use ($couponProductIds, $couponCategoryIds): void {
                $query->where(function ($couponQuery) use ($couponProductIds, $couponCategoryIds): void {
                    if ($couponProductIds->isNotEmpty()) {
                        $couponQuery->whereIn('id', $couponProductIds);
                    }

                    if ($couponCategoryIds->isNotEmpty()) {
                        $method = $couponProductIds->isNotEmpty() ? 'orWhere' : 'where';

                        $couponQuery->{$method}(function ($categoryQuery) use ($couponCategoryIds): void {
                            $categoryQuery->whereIn('category_id', $couponCategoryIds)
                                ->orWhereHas('categories', fn ($pivotQuery) => $pivotQuery->whereIn('categories.id', $couponCategoryIds));
                        });
                    }
                });
            })
            ->unless($showingCouponProducts, function ($query) use ($category): void {
                $query->where(function ($categoryQuery) use ($category): void {
                    $categoryQuery->where('category_id', $category->id)
                        ->orWhereHas('categories', fn ($pivotQuery) => $pivotQuery->whereKey($category->id));
                });
            })
            ->when($request->filled('min_price'), function ($query) use ($request) {
                $query->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $request->query('min_price')]);
            })
            ->when($request->filled('max_price'), function ($query) use ($request) {
                $query->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $request->query('max_price')]);
            })
            ->when($request->boolean('stock'), fn ($query) => $query->where('stock', '>', 0))
            ->when($request->boolean('sale'), fn ($query) => $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price'));

        $this->applySorting($products, $request->query('sort', 'newest'));

        $products = $products->paginate(6)->withQueryString();

        $categories = Category::query()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderBy('name')
            ->get();

        $relatedCategories = Category::query()
            ->whereKeyNot($category->id)
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderBy('name')
            ->get();

        return view('categories.show', compact(
            'category',
            'categories',
            'products',
            'relatedCategories',
            'filters',
            'selectedCoupon',
            'selectedCouponCode',
            'showingCouponProducts'
        ));
    }

    private function applySorting($query, ?string $sort): void
    {
        match ($sort) {
            'price_low_high' => $query->orderByRaw('COALESCE(sale_price, price) asc')->orderBy('name'),
            'price_high_low' => $query->orderByRaw('COALESCE(sale_price, price) desc')->orderBy('name'),
            'name_az' => $query->orderBy('name'),
            'sale_first' => $query->orderByRaw('CASE WHEN sale_price IS NOT NULL AND sale_price < price THEN 0 ELSE 1 END')->latest(),
            default => $query->latest(),
        };
    }

    private function selectedCoupon(Request $request, Category $category): ?CouponOffer
    {
        if ($category->slug !== 'offers' || ! $request->filled('coupon')) {
            return null;
        }

        $code = Str::upper(trim((string) $request->query('coupon')));

        if ($code === '') {
            return null;
        }

        return CouponOffer::query()
            ->whereRaw('UPPER(coupon_code) = ?', [$code])
            ->first();
    }
}
