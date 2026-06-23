@extends('layouts.admin')

@section('page_title', 'Edit Category')
@section('heading', 'Edit Category')

@section('content')
<section class="admin-card admin-form-card admin-form-card--wide">
    <div class="admin-card-header admin-card-header--actions-only">
        <a class="admin-link-button" href="{{ route('admin.categories.show', $category) }}">Back</a>
    </div>

    @php
        $currentHeroImage = old('hero_image_current', $category->hero_image ?? '');
        $heroImageUrl = old('hero_image', \Illuminate\Support\Str::startsWith((string) $currentHeroImage, ['http://', 'https://']) ? $currentHeroImage : '');
    @endphp

    <form class="admin-form" action="{{ route('admin.categories.update', $category) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="admin-form-grid">
            <div>
                <label for="name">Name</label>
                <input id="name" data-slug-source="#slug" name="name" type="text" value="{{ old('name', $category->name) }}" required>
                @error('name') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="slug">Slug</label>
                <input id="slug" name="slug" type="text" value="{{ old('slug', $category->slug) }}" required>
                @error('slug') <p class="admin-field-error">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3">{{ old('description', $category->description) }}</textarea>
            @error('description') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        @include('admin.pages.image-field', [
            'sectionKey' => 'category-hero',
            'label' => 'Hero image',
            'fieldName' => 'hero_image',
            'fileName' => 'hero_image_file',
            'currentName' => 'hero_image_current',
            'removeName' => 'hero_image_remove',
            'currentValue' => $currentHeroImage,
            'urlValue' => $heroImageUrl,
            'help' => 'Upload an image or paste a direct image URL.',
        ])

        <div class="admin-form-actions">
            <button type="submit">Save Category</button>
            <a class="admin-link-button" href="{{ route('admin.categories.show', $category) }}">Cancel</a>
        </div>
    </form>
</section>
@endsection

@section('scripts')
    @include('admin.partials.slug-script')
@endsection
