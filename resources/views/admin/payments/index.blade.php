@extends('layouts.admin')

@section('page_title', 'Payments')
@section('heading', 'Payments')

@section('topbar_actions')
    <a href="{{ route('admin.payments.export', request()->query()) }}" class="admin-link-button">Export CSV</a>
@endsection

@section('content')
<section class="admin-card mb-4">
    <form class="admin-filter-form" method="GET" action="{{ route('admin.payments.index') }}">
        <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search order, email, phone, transaction">
        <select name="provider">
            @foreach ($providers as $value => $label)
                <option value="{{ $value }}" @selected(($filters['provider'] ?? 'all') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="all" @selected(($filters['status'] ?? 'all') === 'all')>All statuses</option>
            @foreach ($statuses as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button type="submit">Filter</button>
        <a href="{{ route('admin.payments.index') }}" class="admin-link-button">Reset</a>
    </form>
</section>

<section class="admin-card">
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Payment</th>
                    <th>Order</th>
                    <th>Gateway</th>
                    <th>Transaction</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td>
                            <strong>#{{ $payment->id }}</strong>
                            <span class="admin-muted d-block">{{ ist_datetime($payment->created_at) }}</span>
                        </td>
                        <td>
                            @if ($payment->order)
                                <strong>{{ $payment->order->order_number }}</strong>
                                <span class="admin-muted d-block">{{ $payment->order->customer_email }}</span>
                            @else
                                -
                            @endif
                        </td>
                        <td>{{ ucfirst($payment->provider) }}</td>
                        <td>{{ $payment->provider_payment_id ?: $payment->provider_order_id ?: '-' }}</td>
                        <td>{{ strtoupper($payment->currency) }} {{ number_format((float) $payment->amount, 2) }}</td>
                        <td><span class="admin-pill">{{ $payment->statusLabel() }}</span></td>
                        <td class="text-end">
                            <a href="{{ route('admin.payments.show', $payment) }}" class="admin-link-button">View</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7">No payments found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($payments->hasPages())
        <div class="admin-pagination mt-3">
            {{ $payments->links('pagination::bootstrap-5') }}
        </div>
    @endif
</section>
@endsection
