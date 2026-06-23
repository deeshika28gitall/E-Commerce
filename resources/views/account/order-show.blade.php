@extends('layouts.app')

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', 'Order ' . $order->order_number . ' | Aaranya Fashion')
@section('meta_description', 'View your Aaranya order details.')

@section('content')
<section class="container py-5">
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <span class="section-kicker">Order details</span>
            <h1 class="section-title mb-0">{{ $order->order_number }}</h1>
        </div>
        <a href="{{ route('account.orders') }}" class="btn btn-outline-dark rounded-pill px-4">Back to orders</a>
    </div>

    @include('orders.partials.order-detail', ['order' => $order])
</section>
@endsection
