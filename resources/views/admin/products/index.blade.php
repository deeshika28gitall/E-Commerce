@extends('layouts.admin')

@section('page_title', 'Products')
@section('heading', 'Products')

@section('content')
<section class="admin-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <div class="admin-card-actions">
            <span class="admin-muted">{{ $products->total() }} products</span>
            <a class="admin-action-button" href="{{ route('admin.products.create') }}">Add Product</a>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Categories</th>
                    <th>Homepage Sections</th>
                    <th>Price</th>
                    <th>Sale Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>
                            <span class="admin-product-thumb-wrap">
                                @if ($product->resolved_main_image_url)
                                    <img class="admin-product-thumb" src="{{ $product->resolved_main_image_url }}" alt="" loading="lazy" onerror="this.hidden=true; this.nextElementSibling.hidden=false;">
                                    <span class="admin-product-placeholder" hidden>{{ strtoupper(substr($product->name, 0, 1)) }}</span>
                                @else
                                    <span class="admin-product-placeholder">{{ strtoupper(substr($product->name, 0, 1)) }}</span>
                                @endif
                            </span>
                        </td>
                        <td>{{ $product->name }}</td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                @forelse ($product->categories as $category)
                                    <span class="admin-badge admin-badge-dark">{{ $category->name }}</span>
                                @empty
                                    <span class="admin-muted">No categories</span>
                                @endforelse
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach ([
                                    'Trending' => $product->show_trending,
                                    'New Arrivals' => $product->show_new_arrival,
                                    'Best Sellers' => $product->show_best_seller,
                                    'Offers' => $product->show_offer,
                                    'Festive' => $product->show_festive,
                                ] as $label => $enabled)
                                    @if ($enabled)
                                        <span class="admin-badge admin-badge-dark">{{ $label }}</span>
                                    @endif
                                @endforeach
                                @if (! $product->show_trending && ! $product->show_new_arrival && ! $product->show_best_seller && ! $product->show_offer && ! $product->show_festive)
                                    <span class="admin-muted">No homepage sections</span>
                                @endif
                            </div>
                            <div class="admin-muted mt-1">
                                {{ $product->badge_text ?: 'No badge' }}
                                @if (! is_null($product->homepage_sort_order))
                                    <span class="ms-2">Order: {{ $product->homepage_sort_order }}</span>
                                @endif
                            </div>
                        </td>
                        <td>₹{{ number_format((float) $product->price, 2) }}</td>
                        <td>{{ $product->sale_price ? '₹'.number_format((float) $product->sale_price, 2) : '-' }}</td>
                        <td>{{ $product->stock }}</td>
                        <td><span class="admin-badge">{{ ucfirst($product->status) }}</span></td>
                        <td>{{ $product->created_at?->format('d M Y') }}</td>
                        <td>
                            @include('admin.partials.action-icons', [
                                'label' => 'Product actions',
                                'viewRoute' => route('admin.products.show', $product),
                                'viewLabel' => 'View product',
                                'editRoute' => route('admin.products.edit', $product),
                                'editLabel' => 'Edit product',
                                'deleteRoute' => route('admin.products.destroy', $product),
                                'deleteLabel' => 'Delete product',
                                'deleteModalId' => 'delete-product-'.$product->id,
                            ])
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="admin-pagination">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
</section>

@foreach ($products as $product)
    @include('admin.partials.delete-modal', [
        'modalId' => 'delete-product-'.$product->id,
        'title' => 'Delete product',
        'message' => 'Delete '.$product->name.'? This action cannot be undone.',
        'action' => route('admin.products.destroy', $product),
    ])
@endforeach
@endsection
