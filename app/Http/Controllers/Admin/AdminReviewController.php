<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CustomerReview;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(Request $request): View
    {
        $quickFilter = $this->normalizeQuickFilter($request->string('filter')->toString());

        $reviewsQuery = CustomerReview::query()
            ->with(['product.categories', 'media']);

        if ($request->filled('product_id')) {
            $reviewsQuery->where('product_id', $request->integer('product_id'));
        }

        if ($request->filled('category_id')) {
            $categoryId = $request->integer('category_id');
            $reviewsQuery->whereHas('product.categories', fn ($query) => $query->whereKey($categoryId));
        }

        $this->applyQuickFilter($reviewsQuery, $quickFilter);

        if ($request->filled('date')) {
            $reviewsQuery->whereDate('created_at', $request->input('date'));
        }

        $reviews = $reviewsQuery
            ->orderByDesc('created_at')
            ->paginate(8)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'filter' => $quickFilter,
                'product_id' => $request->input('product_id'),
            ],
        ]);
    }

    public function show(CustomerReview $review): View
    {
        $review->loadMissing(['product.categories', 'media']);

        return view('admin.reviews.show', [
            'review' => $review,
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateProduct(CustomerReview $review, Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $review->forceFill([
            'product_id' => $validated['product_id'] ?? null,
        ])->save();

        return redirect()
            ->route('admin.reviews.show', $review)
            ->with('admin_success', 'Review product updated successfully.');
    }

    public function approve(CustomerReview $review): RedirectResponse
    {
        $review->forceFill([
            'is_approved' => true,
            'approved_at' => now(),
        ])->save();

        return redirect()
            ->route('admin.reviews.index')
            ->with('admin_success', 'Review approved successfully.');
    }

    public function unapprove(CustomerReview $review): RedirectResponse
    {
        $review->forceFill([
            'is_approved' => false,
            'approved_at' => null,
        ])->save();

        return redirect()
            ->route('admin.reviews.index')
            ->with('admin_success', 'Review marked as pending.');
    }

    public function destroy(CustomerReview $review): RedirectResponse
    {
        $review->delete();

        return redirect()
            ->route('admin.reviews.index')
            ->with('admin_success', 'Review deleted successfully.');
    }

    private function normalizeQuickFilter(string $filter): string
    {
        return in_array($filter, ['all', 'pending', 'approved', 'media', 'five_star', 'four_star', 'recent'], true)
            ? $filter
            : 'all';
    }

    private function applyQuickFilter(Builder $query, string $filter): void
    {
        match ($filter) {
            'pending' => $query->pending(),
            'approved' => $query->approved(),
            'media' => $query->where(function (Builder $mediaQuery): void {
                $mediaQuery
                    ->whereNotNull('image')
                    ->orWhereHas('media');
            }),
            'five_star' => $query->where('rating', 5),
            'four_star' => $query->where('rating', 4),
            'recent' => $query->where('created_at', '>=', now()->subDays(7)),
            default => null,
        };
    }
}
