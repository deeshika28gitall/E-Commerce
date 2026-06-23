<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\PageCms;

class ProductController extends Controller
{
    public function show(Product $product)
    {
        $product->load(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);

        $primaryCategory = $product->categories->first() ?? $product->category;
        $categoryIds = $product->categories->pluck('id')->all();
        $relatedProductsQuery = Product::query()
            ->with(['category', 'categories', 'variants' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->withApprovedReviewStats()
            ->active()
            ->whereKeyNot($product->id);

        if (! empty($categoryIds)) {
            $relatedProductsQuery->whereHas('categories', fn ($categoryQuery) => $categoryQuery->whereIn('categories.id', $categoryIds));
        } elseif ($product->category_id) {
            $relatedProductsQuery->where('category_id', $product->category_id);
        } else {
            $relatedProductsQuery->whereRaw('1 = 0');
        }

        $relatedProducts = $relatedProductsQuery->latest()->take(4)->get();
        $approvedReviews = $product->approvedReviews()->with('media')->latest()->get();
        $approvedReviewCount = $approvedReviews->count();
        $ratedApprovedReviews = $approvedReviews->whereNotNull('rating');
        $averageRating = $ratedApprovedReviews->isNotEmpty()
            ? round((float) $ratedApprovedReviews->avg('rating'), 1)
            : null;

        $productDetailCms = [
            'detail' => PageCms::section('product-detail', 'detail'),
            'highlights' => PageCms::section('product-detail', 'highlights'),
            'accordion_sections' => PageCms::section('product-detail', 'accordion_sections'),
            'brand' => PageCms::section('product-detail', 'brand'),
            'related_products' => PageCms::section('product-detail', 'related_products'),
            'trust_badges' => PageCms::section('product-detail', 'trust_badges'),
        ];

        return view('products.show', compact(
            'product',
            'relatedProducts',
            'productDetailCms',
            'primaryCategory',
            'approvedReviews',
            'approvedReviewCount',
            'averageRating'
        ));
    }
}
