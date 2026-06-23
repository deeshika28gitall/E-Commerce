<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $queryText = trim((string) $request->query('q', ''));
        $filters = $request->only(['q', 'category', 'min_price', 'max_price', 'stock', 'sale', 'sort']);

        $productsQuery = Product::query()
            ->with(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->withApprovedReviewStats()
            ->active();

        if ($queryText !== '') {
            $productsQuery->where(function ($query) use ($queryText) {
                $query
                    ->where('name', 'like', "%{$queryText}%")
                    ->orWhere('short_description', 'like', "%{$queryText}%")
                    ->orWhereHas('categories', fn ($categoryQuery) => $categoryQuery->where('name', 'like', "%{$queryText}%"));
            });
        } else {
            $productsQuery->whereRaw('1 = 0');
        }

        $productsQuery
            ->when($request->filled('category'), fn ($query) => $query->whereHas('categories', fn ($categoryQuery) => $categoryQuery->where('slug', $request->query('category'))))
            ->when($request->filled('min_price'), function ($query) use ($request) {
                $query->whereRaw('COALESCE(sale_price, price) >= ?', [(float) $request->query('min_price')]);
            })
            ->when($request->filled('max_price'), function ($query) use ($request) {
                $query->whereRaw('COALESCE(sale_price, price) <= ?', [(float) $request->query('max_price')]);
            })
            ->when($request->boolean('stock'), fn ($query) => $query->where('stock', '>', 0))
            ->when($request->boolean('sale'), fn ($query) => $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price'));

        $this->applySorting($productsQuery, $request->query('sort', 'newest'));

        $products = $productsQuery->paginate(6)->withQueryString();

        $categories = Category::query()
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderBy('name')
            ->get();

        return view('search.index', compact('products', 'categories', 'filters', 'queryText'));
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
