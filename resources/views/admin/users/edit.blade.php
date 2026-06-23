@extends('layouts.admin')

@section('page_title', 'Edit User')
@section('heading', 'Edit User')

@section('content')
<section class="admin-card admin-form-card admin-form-card--wide">
    <div class="admin-card-header admin-card-header--actions-only">
        <a class="admin-link-button" href="{{ route('admin.users.show', $user) }}">Back</a>
    </div>

    <form class="admin-form admin-form-grid" action="{{ route('admin.users.update', $user) }}" method="POST">
        @csrf
        @method('PUT')
        <div>
            <label for="first_name">First name</label>
            <input id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name) }}" required>
            @error('first_name') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="last_name">Last name</label>
            <input id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name) }}" required>
            @error('last_name') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required>
            @error('email') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="mobile">Mobile</label>
            <input id="mobile" name="mobile" type="tel" value="{{ old('mobile', $user->mobile) }}" placeholder="9876543210" required>
            @error('mobile') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password">New password</label>
            <input id="password" name="password" type="password" placeholder="Leave blank to keep current password">
            @error('password') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Leave blank to keep current password">
        </div>
        <div>
            <label for="role">Role</label>
            @if (auth()->id() === $user->id)
                <input type="hidden" name="role" value="admin">
                <select id="role" name="role" disabled>
                    <option value="admin" selected>Admin</option>
                </select>
                <p class="admin-field-help">Your own admin role stays locked for safety.</p>
            @else
                <select id="role" name="role" required>
                    <option value="customer" @selected(old('role', $user->is_admin ? 'admin' : 'customer') === 'customer')>Customer</option>
                    <option value="admin" @selected(old('role', $user->is_admin ? 'admin' : 'customer') === 'admin')>Admin</option>
                </select>
            @endif
            @error('role') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="admin-form-actions">
            <button type="submit">Save User</button>
            <a class="admin-link-button" href="{{ route('admin.users.show', $user) }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
