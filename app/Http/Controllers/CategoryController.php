<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category)
    {
        if ($request->filled('category') && $request->query('category') !== $category->slug) {
            $query = $request->except('category', 'page');

            return redirect()->route('categories.show', [$request->query('category')] + $query);
        }

        $filters = $request->only(['min_price', 'max_price', 'stock', 'sale', 'sort', 'category']);

        $products = Product::query()
            ->with(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->withApprovedReviewStats()
            ->active()
            ->where(function ($query) use ($category): void {
                $query->where('category_id', $category->id)
                    ->orWhereHas('categories', fn ($categoryQuery) => $categoryQuery->whereKey($category->id));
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

        return view('categories.show', compact('category', 'categories', 'products', 'relatedCategories', 'filters'));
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
}
