@extends('layouts.admin')

@section('page_title', 'Categories')
@section('heading', 'Categories')

@section('content')
<section class="admin-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <div class="admin-card-actions">
            <span class="admin-muted">{{ $categories->total() }} categories</span>
            <a class="admin-action-button" href="{{ route('admin.categories.create') }}">Add Category</a>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Product Count</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->slug }}</td>
                        <td>{{ $category->products_count }}</td>
                        <td>{{ $category->created_at?->format('d M Y') }}</td>
                        <td>
                            @include('admin.partials.action-icons', [
                                'label' => 'Category actions',
                                'viewRoute' => route('admin.categories.show', $category),
                                'viewLabel' => 'View category',
                            'editRoute' => route('admin.categories.edit', $category),
                            'editLabel' => 'Edit category',
                            'deleteRoute' => route('admin.categories.destroy', $category),
                            'deleteLabel' => 'Delete category',
                            'deleteModalId' => 'delete-category-'.$category->id,
                        ])
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="admin-pagination">
        {{ $categories->links('pagination::bootstrap-5') }}
    </div>
</section>

@foreach ($categories as $category)
    @include('admin.categories.delete-modal', [
        'modalId' => 'delete-category-'.$category->id,
        'category' => $category,
        'categoryChoices' => $categoryChoices,
        'categoryCount' => $categoryChoices->count(),
    ])
@endforeach
@endsection
