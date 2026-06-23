@extends('layouts.admin')

@section('page_title', 'View Category')
@section('heading', 'View Category')

@section('content')
<section class="admin-card">
    <div class="admin-card-header">
        <div>
            <p class="admin-kicker mb-1">Category</p>
            <h2>{{ $category->name }}</h2>
        </div>
        <div class="admin-card-actions">
            <a class="admin-link-button" href="{{ route('admin.categories.index') }}">Back</a>
            @include('admin.partials.action-icons', [
                'label' => 'Category actions',
                'editRoute' => route('admin.categories.edit', $category),
                'editLabel' => 'Edit category',
                'deleteRoute' => route('admin.categories.destroy', $category),
                'deleteLabel' => 'Delete category',
                'deleteModalId' => 'delete-category-'.$category->id,
            ])
        </div>
    </div>

    <div class="admin-details-grid">
        <article class="admin-detail-card">
            <span class="admin-detail-label">Name</span>
            <strong class="admin-detail-value">{{ $category->name }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Slug</span>
            <strong class="admin-detail-value">{{ $category->slug }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Products</span>
            <strong class="admin-detail-value">{{ $category->products_count }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Created</span>
            <strong class="admin-detail-value">{{ $category->created_at?->format('d M Y, h:i A') }}</strong>
        </article>
        <article class="admin-detail-card admin-detail-span-2">
            <span class="admin-detail-label">Description</span>
            <strong class="admin-detail-value">{{ $category->description ?: 'No description added.' }}</strong>
        </article>
        <article class="admin-detail-card admin-detail-span-2">
            <span class="admin-detail-label">Hero image</span>
            @if ($category->hero_image)
                @php($resolvedHeroImage = \App\Support\PageCms::imageUrl($category->hero_image))
                <a class="admin-detail-link" href="{{ $resolvedHeroImage }}" target="_blank" rel="noreferrer">{{ $resolvedHeroImage }}</a>
            @else
                <strong class="admin-detail-value">Not added</strong>
            @endif
        </article>
    </div>
</section>

@include('admin.categories.delete-modal', [
    'modalId' => 'delete-category-'.$category->id,
    'category' => $category,
    'categoryChoices' => $categoryChoices,
    'categoryCount' => $categoryChoices->count(),
])
@endsection
