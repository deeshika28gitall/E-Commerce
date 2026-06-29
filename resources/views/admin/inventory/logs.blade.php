@extends('layouts.admin')

@section('page_title', 'Inventory Logs')
@section('heading', 'Inventory Logs')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.inventory.index') }}">Back to inventory</a>
@endsection

@section('content')
<section class="admin-card">
    <div class="admin-card-header">
        <h2>Stock movement history</h2>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Product</th>
                    <th>Variant</th>
                    <th>Type</th>
                    <th>Qty</th>
                    <th>Before</th>
                    <th>After</th>
                    <th>Note</th>
                    <th>Order</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td>{{ ist_datetime($log->created_at) }}</td>
                        <td>{{ $log->product?->name ?: '-' }}</td>
                        <td>{{ $log->variant ? trim(($log->variant->color_name ?: '-') . ' / ' . ($log->variant->size_label ?: '-')) : '-' }}</td>
                        <td><span class="admin-badge">{{ ucfirst(str_replace('_', ' ', $log->type)) }}</span></td>
                        <td>{{ (int) $log->quantity }}</td>
                        <td>{{ (int) $log->previous_stock }}</td>
                        <td>{{ (int) $log->new_stock }}</td>
                        <td>{{ $log->note ?: '-' }}</td>
                        <td>
                            @if ($log->order)
                                <a href="{{ route('admin.orders.show', $log->order) }}">{{ $log->order->order_number }}</a>
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">No inventory logs yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="admin-pagination mt-3">
        {{ $logs->links('pagination::bootstrap-5') }}
    </div>
</section>
@endsection
