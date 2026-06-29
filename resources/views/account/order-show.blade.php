@extends('layouts.account')

@section('cms_page_key', 'account')
@section('cms_page_updated_at', \App\Support\PageCms::liveUpdatedAt('account'))
@section('page_title', 'Order ' . $order->order_number . ' | Aaranya Fashion')
@section('meta_description', 'View your Aaranya order details.')

@section('account_kicker', 'Order Details')
@section('account_title', $order->order_number)
@section('account_actions')
    @if ($canRequestReturn)
        <a href="{{ route('account.returns.create', $order) }}" class="btn btn-brand rounded-pill px-4">Return / Exchange</a>
    @else
        <span class="account-status-badge status-cancelled">{{ $returnUnavailableMessage }}</span>
    @endif
    <a href="{{ route('account.orders') }}" class="btn btn-outline-dark rounded-pill px-4">Back to orders</a>
@endsection

@section('account_content')
    @include('orders.partials.order-detail', ['order' => $order])
@endsection
