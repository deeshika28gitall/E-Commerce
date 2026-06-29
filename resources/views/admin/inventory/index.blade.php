@extends('layouts.admin')

@section('page_title', 'Inventory')
@section('heading', 'Inventory')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.inventory.logs') }}">View logs</a>
@endsection

@section('content')
<div class="admin-inventory-summary">
    <article class="admin-inventory-summary-card"><span>Total variants</span><strong>{{ number_format($summary['total']) }}</strong></article>
    <article class="admin-inventory-summary-card"><span>Low stock</span><strong>{{ number_format($summary['low']) }}</strong></article>
    <article class="admin-inventory-summary-card"><span>Out of stock</span><strong>{{ number_format($summary['out']) }}</strong></article>
    <article class="admin-inventory-summary-card"><span>Tracked</span><strong>{{ number_format($summary['tracked']) }}</strong></article>
</div>

<section class="admin-card admin-inventory-filter-card">
    <div class="admin-card-header admin-inventory-card-header">
        <h2>Stock overview</h2>
    </div>
    <form class="admin-form admin-inventory-filter-form" method="GET" action="{{ route('admin.inventory.index') }}">
        <div class="admin-inventory-filter-grid">
            <div class="admin-inventory-filter-field">
                <label for="search">Search product, SKU, barcode</label>
                <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Rose Gold, SKU, barcode">
            </div>
            <div class="admin-inventory-filter-field">
                <label for="status">Stock status</label>
                <select id="status" name="status">
                    <option value="all" @selected($status === 'all')>All stock</option>
                    <option value="in_stock" @selected($status === 'in_stock')>In stock</option>
                    <option value="low_stock" @selected($status === 'low_stock')>Low stock</option>
                    <option value="out_of_stock" @selected($status === 'out_of_stock')>Out of stock</option>
                    <option value="tracked" @selected($status === 'tracked')>Tracked inventory</option>
                </select>
            </div>
            <div class="admin-inventory-filter-actions">
                <button type="submit" class="admin-inventory-filter-button">Filter</button>
                <a class="admin-link-button admin-inventory-filter-button admin-inventory-filter-reset" href="{{ route('admin.inventory.index') }}">Reset</a>
            </div>
        </div>
    </form>
</section>

<section class="admin-card admin-inventory-products-card">
    <div class="admin-card-header admin-inventory-card-header">
        <h2>Products and variants</h2>
        <span class="admin-inventory-count">{{ number_format($variants->total()) }} found</span>
    </div>
    @if ($variants->count() > 0)
        <div class="admin-table-wrap admin-inventory-table-wrap">
            <table class="admin-table admin-inventory-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Variant</th>
                        <th>SKU / Barcode</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Adjust stock</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($variants as $variant)
                        @php
                            $stockStatusLabel = $variant->stockStatusLabel();
                            $stockTone = match ($stockStatusLabel) {
                                'Out of Stock' => 'is-danger',
                                'Low Stock' => 'is-pending',
                                default => 'is-positive',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong class="admin-inventory-product-name">{{ $variant->product?->name ?: 'Deleted product' }}</strong>
                                @if ($variant->product)
                                    <a class="admin-inventory-edit-link" href="{{ route('admin.products.edit', $variant->product) }}">Edit product</a>
                                @else
                                    <span class="admin-muted">Unavailable</span>
                                @endif
                            </td>
                            <td><span class="admin-inventory-variant">{{ trim(($variant->color_name ?: '-') . ' / ' . ($variant->size_label ?: '-')) }}</span></td>
                            <td>
                                <span class="admin-inventory-code">{{ $variant->sku ?: '-' }}</span>
                                <small class="admin-inventory-code-muted">{{ $variant->barcode ?: '-' }}</small>
                            </td>
                            <td>
                                <span class="admin-inventory-stock-value">{{ (int) $variant->stock_quantity }}</span>
                                <small class="admin-inventory-threshold">Threshold {{ (int) $variant->low_stock_threshold }}</small>
                            </td>
                            <td>
                                <span class="admin-inventory-status-badge {{ $stockTone }}">{{ $stockStatusLabel }}</span>
                                <small class="admin-inventory-tracking">{{ $variant->track_inventory ? 'Tracked' : 'Not tracked' }}{{ $variant->allow_backorder ? ' / Backorder' : '' }}</small>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.inventory.adjust') }}" class="admin-inventory-adjust-form">
                                    @csrf
                                    <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                    <select name="action" aria-label="Adjustment action">
                                        <option value="add">Add</option>
                                        <option value="remove">Remove</option>
                                        <option value="set">Set exact</option>
                                    </select>
                                    <input class="admin-inventory-quantity" name="quantity" type="number" min="0" step="1" value="1" aria-label="Quantity">
                                    <input class="admin-inventory-note" name="note" type="text" placeholder="Note" aria-label="Note">
                                    <button type="submit">Save</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="admin-inventory-empty">
            <strong>No inventory records found</strong>
            <span>Try adjusting the search or stock status filter.</span>
        </div>
    @endif

    @if ($variants->hasPages())
        <div class="admin-pagination">
            {{ $variants->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection
