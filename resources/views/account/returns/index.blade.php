@extends('layouts.account')

@section('page_title', 'My Returns | Aaranya Fashion')
@section('meta_description', 'Track your Aaranya returns and exchanges.')

@section('account_title', 'Returns / Exchanges')
@section('account_description', 'Track your return pickups, refunds, and exchange replacements in one place.')
@section('account_actions')
    <a href="{{ route('account.orders') }}" class="btn btn-outline-dark rounded-pill px-4">My Orders</a>
@endsection

@section('account_content')
    <div class="soft-card overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Order</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($returns as $returnRequest)
                        <tr>
                            <td><strong>{{ $returnRequest->return_number }}</strong></td>
                            <td>{{ $returnRequest->order?->order_number }}</td>
                            <td>{{ ucfirst($returnRequest->request_type) }}</td>
                            <td><span class="pill product-stock-pill is-in-stock">{{ $returnRequest->statusLabel() }}</span></td>
                            <td>{{ ist_datetime($returnRequest->requested_at) }}</td>
                            <td class="text-end">
                                <a href="{{ route('account.returns.show', $returnRequest) }}" class="btn btn-outline-dark btn-sm rounded-pill px-3">View</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <span class="section-kicker d-block mb-2">No requests yet</span>
                                <h2 class="h4 mb-2">No return or exchange requests yet.</h2>
                                <p class="meta-note mb-0">Eligible delivered orders can be returned or exchanged from order details.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($returns->hasPages())
        <div class="catalog-pagination mt-4">{{ $returns->links('pagination::bootstrap-5') }}</div>
    @endif
@endsection
