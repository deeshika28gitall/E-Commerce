@extends('layouts.admin')

@section('page_title', 'Create Offer')
@section('heading', 'Create Offer')

@section('content')
<section class="admin-card admin-form-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <a href="{{ route('admin.coupon-offers.index') }}" class="admin-link-button">Back to offers</a>
    </div>

    <form class="admin-form admin-page-form" method="POST" action="{{ route('admin.coupon-offers.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.coupon-offers._form', ['offer' => $offer, 'submitLabel' => 'Create coupon offer'])
    </form>
</section>
@endsection
