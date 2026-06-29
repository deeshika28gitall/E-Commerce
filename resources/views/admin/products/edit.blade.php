@extends('layouts.admin')

@section('page_title', 'Edit Product')
@section('heading', 'Edit Product')

@section('content')
<section class="admin-card admin-form-card admin-form-card--wide">
    <div class="admin-card-header admin-card-header--actions-only">
        <a class="admin-link-button" href="{{ route('admin.products.show', $product) }}">Back</a>
    </div>

    @include('admin.products._form', ['product' => $product])
</section>
@endsection

@section('scripts')
    @include('admin.partials.slug-script')
@endsection
