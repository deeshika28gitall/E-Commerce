@extends('layouts.account')

@section('page_title', 'Payment History | Aaranya Fashion')
@section('meta_description', 'View your Aaranya payment history.')

@section('account_title', 'Payment History')
@section('account_description', 'Track gateway, transaction ID, amount, date, and payment status.')
@section('account_actions')
    <a href="{{ route('account.orders') }}" class="btn btn-outline-dark rounded-pill px-4">Orders</a>
@endsection

@section('account_content')
    @if ($payments->isNotEmpty())
        <div class="soft-card overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Order</th>
                            <th>Gateway</th>
                            <th>Transaction</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            <tr>
                                <td>{{ ist_datetime($payment->created_at) }}</td>
                                <td><strong>{{ $payment->order?->order_number ?: '-' }}</strong></td>
                                <td>{{ ucfirst($payment->provider) }}</td>
                                <td>{{ $payment->provider_payment_id ?: $payment->provider_order_id ?: '-' }}</td>
                                <td>{{ strtoupper($payment->currency) }} {{ number_format((float) $payment->amount, 2) }}</td>
                                <td><span class="pill product-stock-pill {{ $payment->status === 'paid' ? 'is-in-stock' : 'is-out-stock' }}">{{ $payment->statusLabel() }}</span></td>
                                <td class="text-end">
                                    @if ($payment->order)
                                        <a href="{{ route('account.orders.show', $payment->order) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">Order</a>
                                    @endif
                                    @if (in_array($payment->status, ['pending', 'failed', 'cancelled', 'expired'], true) && in_array($payment->provider, ['stripe', 'razorpay'], true))
                                        <form class="d-inline" method="POST" action="{{ route('account.payments.retry', $payment) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-brand btn-sm rounded-pill px-3">Retry</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        @if ($payments->hasPages())
            <div class="catalog-pagination mt-4">
                {{ $payments->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @else
        <div class="account-card account-empty-state text-center">
            <span class="section-kicker d-block mb-2">No payments yet</span>
            <h2 class="section-title mb-3">Payment history will appear here</h2>
            <p class="meta-note mb-4">Once you place an order, every payment attempt will be listed here.</p>
            <a href="{{ route('home') }}" class="btn btn-brand rounded-pill px-4">Start shopping</a>
        </div>
    @endif
@endsection
