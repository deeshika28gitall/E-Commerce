@extends('layouts.account')

@section('page_title', $returnRequest->return_number . ' | Aaranya Fashion')
@section('meta_description', 'View your Aaranya return or exchange request.')

@section('account_kicker', ucfirst($returnRequest->request_type))
@section('account_title', $returnRequest->return_number)
@section('account_description')
    Order {{ $returnRequest->order?->order_number }} · {{ ist_datetime($returnRequest->requested_at) }}
@endsection
@section('account_actions')
    <a href="{{ route('account.returns.index') }}" class="btn btn-outline-dark rounded-pill px-4">All requests</a>
    @if ($returnRequest->canCustomerCancel())
        <form method="POST" action="{{ route('account.returns.cancel', $returnRequest) }}">
            @csrf
            @method('PATCH')
            <button class="btn btn-outline-dark rounded-pill px-4" type="submit">Cancel request</button>
        </form>
    @endif
@endsection

@section('account_content')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="soft-card p-4 mb-4">
                <div class="d-flex flex-wrap justify-content-between gap-3 mb-3">
                    <div>
                        <span class="section-kicker">Status</span>
                        <h2 class="h4 mb-1">{{ $returnRequest->statusLabel() }}</h2>
                        <p class="meta-note mb-0">{{ $returnRequest->reason }}</p>
                    </div>
                    @if ($returnRequest->refund_amount)
                        <div class="text-end">
                            <span class="section-kicker">Refund</span>
                            <h3 class="h4 mb-0">₹{{ number_format((float) $returnRequest->refund_amount, 0) }}</h3>
                        </div>
                    @endif
                </div>

                <div class="d-grid gap-3">
                    @foreach ($returnRequest->items as $item)
                        <article class="border rounded-4 p-3">
                            <div class="d-flex flex-wrap justify-content-between gap-3">
                                <div>
                                    <strong>{{ $item->orderItem?->product_name_snapshot ?: $item->product?->name }}</strong>
                                    <p class="meta-note mb-1">{{ $item->variant?->color_name }} / {{ $item->variant?->size_label }} · Qty {{ $item->quantity }}</p>
                                    <p class="mb-0">{{ $item->reason }}</p>
                                    @if ($item->exchangeVariant)
                                        <p class="meta-note mb-0">Exchange to: {{ $item->exchangeVariant->color_name }} / {{ $item->exchangeVariant->size_label }}</p>
                                    @endif
                                </div>
                                @if ($item->image_path)
                                    <a class="btn btn-outline-dark btn-sm rounded-pill align-self-start" href="{{ asset('storage/' . $item->image_path) }}" target="_blank">View image</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="soft-card p-4">
                <span class="section-kicker">Timeline</span>
                <div class="d-grid gap-3 mt-3">
                    @foreach ($returnRequest->histories->sortByDesc('created_at') as $history)
                        <div class="border-start ps-3">
                            <strong>{{ \App\Models\ReturnRequest::statuses()[$history->new_status] ?? ucfirst($history->new_status) }}</strong>
                            <p class="meta-note mb-1">{{ ist_datetime($history->created_at) }} · {{ ucfirst($history->changed_by_type) }}</p>
                            @if ($history->note)
                                <p class="mb-0">{{ $history->note }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection
