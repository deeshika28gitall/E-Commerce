@extends('layouts.admin')

@section('page_title', 'Edit Offer')
@section('heading', 'Edit Offer')

@section('content')
<section class="admin-card admin-form-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <a href="{{ route('admin.coupon-offers.index') }}" class="admin-link-button">Back to offers</a>
    </div>

    <form class="admin-form admin-page-form" method="POST" action="{{ route('admin.coupon-offers.update', $offer) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.coupon-offers._form', ['offer' => $offer, 'submitLabel' => 'Update coupon offer'])
    </form>
</section>
@endsection
