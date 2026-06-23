<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\CollectionMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    public function show(Request $request, string $gender, string $collection)
    {
        $gender = CollectionMenu::normalizeGender($gender);

        abort_if($gender === '', 404);

        $collectionSlug = CollectionMenu::normalizeSlug($collection);
        $collectionLabel = CollectionMenu::findLabel($gender, $collectionSlug)
            ?? Str::headline(str_replace('-', ' ', $collectionSlug));

        $genderCategory = Category::query()->where('slug', $gender)->firstOrFail();

        $filters = $request->only(['min_price', 'max_price', 'stock', 'sale', 'sort']);

        $products = Product::query()
            ->with(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->withApprovedReviewStats()
            ->active()
            ->where('collection_type_slug', $collectionSlug)
            ->where(function ($query) use ($genderCategory): void {
                $query->where('category_id', $genderCategory->id)
                    ->orWhereHas('categories', fn ($categoryQuery) => $categoryQuery->whereKey($genderCategory->id));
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

        $relatedCollections = collect(CollectionMenu::menu($gender))
            ->flatMap(function (array $group) {
                return collect($group['items'] ?? [])
                    ->map(function (array $item) {
                        $label = trim((string) ($item['label'] ?? ''));
                        $slug = trim((string) ($item['slug'] ?? Str::slug($label)));

                        if ($label === '' || $slug === '') {
                            return null;
                        }

                        return [
                            'label' => $label,
                            'slug' => $slug,
                        ];
                    })
                    ->filter();
            })
            ->filter(fn (array $item) => ($item['slug'] ?? '') !== $collectionSlug)
            ->unique('slug')
            ->take(8)
            ->values();

        return view('collections.show', compact(
            'gender',
            'collectionSlug',
            'collectionLabel',
            'genderCategory',
            'categories',
            'products',
            'filters',
            'relatedCollections'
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
}
