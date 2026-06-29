<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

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
            $this->applySearchTerms($productsQuery, $queryText);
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

    private function applySearchTerms(Builder $query, string $queryText): void
    {
        $termGroups = $this->searchTermGroups($queryText);

        if ($termGroups === []) {
            $query->whereRaw('1 = 0');

            return;
        }

        foreach ($termGroups as $terms) {
            $query->where(function (Builder $termQuery) use ($terms): void {
                foreach ($terms as $term) {
                    $like = '%' . $this->escapeLike($term) . '%';

                    $termQuery
                        ->orWhere('name', 'like', $like)
                        ->orWhere('slug', 'like', $like)
                        ->orWhere('short_description', 'like', $like)
                        ->orWhere('long_description', 'like', $like)
                        ->orWhere('collection_type', 'like', $like)
                        ->orWhere('collection_type_slug', 'like', $like)
                        ->orWhereHas('category', function (Builder $categoryQuery) use ($like): void {
                            $categoryQuery
                                ->where('name', 'like', $like)
                                ->orWhere('slug', 'like', $like);
                        })
                        ->orWhereHas('categories', function (Builder $categoryQuery) use ($like): void {
                            $categoryQuery
                                ->where('name', 'like', $like)
                                ->orWhere('slug', 'like', $like);
                        });
                }
            });
        }
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function searchTermGroups(string $queryText): array
    {
        $normalized = Str::of($queryText)
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->squish()
            ->toString();

        if ($normalized === '') {
            return [];
        }

        return collect(explode(' ', $normalized))
            ->filter()
            ->map(fn (string $term) => $this->expandSearchTerm($term))
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function expandSearchTerm(string $term): array
    {
        $synonyms = [
            'saree' => ['saree', 'sarees', 'sari', 'saris'],
            'sarees' => ['saree', 'sarees', 'sari', 'saris'],
            'sari' => ['saree', 'sarees', 'sari', 'saris'],
            'saris' => ['saree', 'sarees', 'sari', 'saris'],
            'kurta' => ['kurta', 'kurtas'],
            'kurtas' => ['kurta', 'kurtas'],
            'kurti' => ['kurti', 'kurtis'],
            'kurtis' => ['kurti', 'kurtis'],
            'dress' => ['dress', 'dresses'],
            'dresses' => ['dress', 'dresses'],
            'shirt' => ['shirt', 'shirts'],
            'shirts' => ['shirt', 'shirts'],
            'suit' => ['suit', 'suits'],
            'suits' => ['suit', 'suits'],
            'lehenga' => ['lehenga', 'lehengas'],
            'lehengas' => ['lehenga', 'lehengas'],
        ];

        $expanded = $synonyms[$term] ?? [$term];

        if (! isset($synonyms[$term])) {
            if (Str::endsWith($term, 'ies') && strlen($term) > 3) {
                $expanded[] = Str::substr($term, 0, -3) . 'y';
            } elseif (Str::endsWith($term, 'es') && strlen($term) > 2) {
                $expanded[] = Str::substr($term, 0, -2);
            } elseif (Str::endsWith($term, 's') && strlen($term) > 1) {
                $expanded[] = Str::substr($term, 0, -1);
            } else {
                $expanded[] = $term . 's';
            }
        }

        return collect($expanded)
            ->map(fn (string $value) => trim($value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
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
