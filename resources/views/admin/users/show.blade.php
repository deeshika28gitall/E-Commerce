@extends('layouts.admin')

@section('page_title', 'View User')
@section('heading', 'View User')

@section('content')
<section class="admin-card">
    <div class="admin-card-header">
        <div>
            <p class="admin-kicker mb-1">Profile</p>
            <h2>{{ $user->display_name }}</h2>
        </div>
        <div class="admin-card-actions">
            <a class="admin-link-button" href="{{ route('admin.users.index') }}">Back</a>
            @include('admin.partials.action-icons', [
                'label' => 'User actions',
                'editRoute' => route('admin.users.edit', $user),
                'editLabel' => 'Edit user',
                'deleteRoute' => route('admin.users.destroy', $user),
                'deleteLabel' => 'Delete user',
                'deleteModalId' => 'delete-user-'.$user->id,
                'deleteDisabled' => auth()->id() === $user->id,
                'deleteDisabledLabel' => 'You cannot delete the currently logged-in admin',
            ])
        </div>
    </div>

    <div class="admin-details-grid">
        <article class="admin-detail-card">
            <span class="admin-detail-label">Name</span>
            <strong class="admin-detail-value">{{ $user->display_name }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Email</span>
            <strong class="admin-detail-value">{{ $user->email }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Mobile</span>
            <strong class="admin-detail-value">{{ $user->mobile ?? 'Not added' }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Role</span>
            <strong class="admin-detail-value">
                <span class="admin-badge {{ $user->is_admin ? 'admin-badge-dark' : '' }}">{{ $user->is_admin ? 'Admin' : 'Customer' }}</span>
            </strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Created</span>
            <strong class="admin-detail-value">{{ $user->created_at?->format('d M Y, h:i A') }}</strong>
        </article>
        <article class="admin-detail-card">
            <span class="admin-detail-label">Updated</span>
            <strong class="admin-detail-value">{{ $user->updated_at?->format('d M Y, h:i A') }}</strong>
        </article>
    </div>
</section>

@include('admin.partials.delete-modal', [
    'modalId' => 'delete-user-'.$user->id,
    'title' => 'Delete user',
    'message' => 'Delete '.$user->display_name.'? This action cannot be undone.',
    'action' => route('admin.users.destroy', $user),
])
@endsection
