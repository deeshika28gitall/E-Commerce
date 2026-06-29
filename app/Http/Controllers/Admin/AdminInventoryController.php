<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryLog;
use App\Models\ProductVariant;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminInventoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        $variants = ProductVariant::query()
            ->with('product')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%")
                        ->orWhereHas('product', function (Builder $productQuery) use ($search): void {
                            $productQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('slug', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%")
                                ->orWhere('barcode', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status === 'in_stock', fn (Builder $query) => $query->where('stock_quantity', '>', 0))
            ->when($status === 'low_stock', fn (Builder $query) => $query->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->where('stock_quantity', '>', 0))
            ->when($status === 'out_of_stock', fn (Builder $query) => $query->where('stock_quantity', '<=', 0))
            ->when($status === 'tracked', fn (Builder $query) => $query->where('track_inventory', true))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.inventory.index', [
            'variants' => $variants,
            'search' => $search,
            'status' => $status,
            'summary' => [
                'total' => ProductVariant::count(),
                'low' => ProductVariant::whereColumn('stock_quantity', '<=', 'low_stock_threshold')->where('stock_quantity', '>', 0)->count(),
                'out' => ProductVariant::where('stock_quantity', '<=', 0)->count(),
                'tracked' => ProductVariant::where('track_inventory', true)->count(),
            ],
        ]);
    }

    public function adjust(Request $request, InventoryService $inventory): RedirectResponse
    {
        $validated = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'action' => ['required', Rule::in(['add', 'remove', 'set'])],
            'quantity' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $variant = ProductVariant::query()->findOrFail($validated['variant_id']);
        $type = match ($validated['action']) {
            'add' => InventoryLog::TYPE_ADD,
            'remove' => InventoryLog::TYPE_REMOVE,
            default => InventoryLog::TYPE_ADJUSTMENT,
        };

        $inventory->adjustVariant(
            $variant,
            $type,
            (int) $validated['quantity'],
            $validated['note'] ?? 'Manual admin stock adjustment',
            auth()->id(),
            null,
            $validated['action'] === 'set'
        );

        return back()->with('admin_success', 'Inventory updated and logged.');
    }

    public function logs(Request $request): View
    {
        $logs = InventoryLog::query()
            ->with(['product', 'variant', 'order'])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.inventory.logs', [
            'logs' => $logs,
        ]);
    }
}
