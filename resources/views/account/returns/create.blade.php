@extends('layouts.account')

@section('page_title', 'Create Return | Aaranya Fashion')
@section('meta_description', 'Create a return or exchange request for your Aaranya order.')

@section('account_kicker', 'Return / Exchange')
@section('account_title', $order->order_number)
@section('account_description', 'Select eligible items within the 7 day return window.')
@section('account_actions')
    <a href="{{ route('account.orders.show', $order) }}" class="btn btn-outline-dark rounded-pill px-4">Back to order</a>
@endsection

@section('account_content')
    <form method="POST" action="{{ route('account.returns.store', $order) }}" enctype="multipart/form-data" class="soft-card p-4 p-lg-5">
        @csrf
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <label class="form-label">Request type</label>
                <select class="form-select rounded-pill" name="request_type" required>
                    <option value="return" @selected(old('request_type') === 'return')>Return</option>
                    <option value="exchange" @selected(old('request_type') === 'exchange')>Exchange</option>
                </select>
                @error('request_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label">Main reason</label>
                <select class="form-select rounded-pill" name="reason" required>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason }}" @selected(old('reason') === $reason)>{{ $reason }}</option>
                    @endforeach
                </select>
                @error('reason') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label">Note</label>
                <textarea class="form-control rounded-4" name="customer_note" rows="3" placeholder="Share fit, quality, or pickup details.">{{ old('customer_note') }}</textarea>
            </div>
        </div>

        <div class="d-grid gap-3">
            @forelse ($eligibleItems as $row)
                @php
                    $item = $row['item'];
                    $variants = $item->product?->variants?->where('is_active', true) ?? collect();
                @endphp
                <article class="border rounded-4 p-3 p-lg-4">
                    <div class="row g-3 align-items-start">
                        <div class="col-lg-3">
                            <label class="d-flex gap-2 align-items-center fw-semibold">
                                <input class="form-check-input" type="checkbox" name="items[{{ $item->id }}][selected]" value="1" @checked(old("items.{$item->id}.selected"))>
                                {{ $item->product_name_snapshot }}
                            </label>
                            <p class="meta-note mb-0">{{ $item->color_snapshot }} / {{ $item->size_snapshot }} · Qty eligible: {{ $row['available_quantity'] }}</p>
                        </div>
                        <div class="col-md-3 col-lg-2">
                            <label class="form-label">Qty</label>
                            <input class="form-control rounded-pill" type="number" min="1" max="{{ $row['available_quantity'] }}" name="items[{{ $item->id }}][quantity]" value="{{ old("items.{$item->id}.quantity", 1) }}">
                        </div>
                        <div class="col-md-4 col-lg-3">
                            <label class="form-label">Item reason</label>
                            <input class="form-control rounded-pill" name="items[{{ $item->id }}][reason]" value="{{ old("items.{$item->id}.reason") }}" placeholder="Optional item reason">
                        </div>
                        <div class="col-md-5 col-lg-4">
                            <label class="form-label">Exchange variant</label>
                            <select class="form-select rounded-pill" name="items[{{ $item->id }}][exchange_variant_id]">
                                <option value="">Only needed for exchange</option>
                                @foreach ($variants as $variant)
                                    <option value="{{ $variant->id }}" @selected((string) old("items.{$item->id}.exchange_variant_id") === (string) $variant->id)>
                                        {{ $variant->color_name }} / {{ $variant->size_label }} · Stock {{ (int) $variant->stock_quantity }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label">Condition note</label>
                            <input class="form-control rounded-pill" name="items[{{ $item->id }}][condition_note]" value="{{ old("items.{$item->id}.condition_note") }}" placeholder="Unused, tags attached, damaged area, etc.">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label">Image proof</label>
                            <input class="form-control rounded-pill" type="file" name="items[{{ $item->id }}][image]" accept="image/*">
                        </div>
                    </div>
                </article>
            @empty
                <div class="text-center py-4">
                    <span class="section-kicker">No eligible items</span>
                    <p class="meta-note mb-0">All items are already requested or outside the return window.</p>
                </div>
            @endforelse
        </div>

        @error('items') <div class="text-danger small mt-3">{{ $message }}</div> @enderror

        <div class="d-flex justify-content-end mt-4">
            <button class="btn btn-brand rounded-pill px-4" type="submit" @disabled($eligibleItems->isEmpty())>Submit Request</button>
        </div>
    </form>
@endsection
