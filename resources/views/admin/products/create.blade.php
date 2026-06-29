@extends('layouts.admin')

@section('page_title', 'Add Product')
@section('heading', 'Add Product')

@section('content')
<section class="admin-card admin-form-card admin-form-card--wide">
    <div class="admin-card-header admin-card-header--actions-only">
        <a class="admin-link-button" href="{{ route('admin.products.index') }}">Cancel</a>
    </div>

    @include('admin.products._form')
</section>
@endsection

@section('scripts')
    @include('admin.partials.slug-script')
@endsection
