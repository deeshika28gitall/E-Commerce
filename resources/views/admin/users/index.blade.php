@extends('layouts.admin')

@section('page_title', 'Users')
@section('heading', 'Users')

@section('content')
<section class="admin-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <div class="admin-card-actions">
            <span class="admin-muted">{{ $users->total() }} users</span>
            <a class="admin-action-button" href="{{ route('admin.users.create') }}">Add User</a>
        </div>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Role</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->display_name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->mobile ?? 'Not added' }}</td>
                        <td><span class="admin-badge {{ $user->is_admin ? 'admin-badge-dark' : '' }}">{{ $user->is_admin ? 'Admin' : 'Customer' }}</span></td>
                        <td>{{ $user->created_at?->format('d M Y') }}</td>
                        <td>
                            @include('admin.partials.action-icons', [
                                'label' => 'User actions',
                                'viewRoute' => route('admin.users.show', $user),
                                'viewLabel' => 'View user',
                                'editRoute' => route('admin.users.edit', $user),
                                'editLabel' => 'Edit user',
                                'deleteRoute' => route('admin.users.destroy', $user),
                                'deleteLabel' => 'Delete user',
                                'deleteModalId' => 'delete-user-'.$user->id,
                                'deleteDisabled' => auth()->id() === $user->id,
                                'deleteDisabledLabel' => 'You cannot delete the currently logged-in admin',
                            ])
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="admin-pagination">
        {{ $users->links('pagination::bootstrap-5') }}
    </div>
</section>

@foreach ($users as $user)
    @include('admin.partials.delete-modal', [
        'modalId' => 'delete-user-'.$user->id,
        'title' => 'Delete user',
        'message' => 'Delete '.$user->display_name.'? This action cannot be undone.',
        'action' => route('admin.users.destroy', $user),
    ])
@endforeach
@endsection
