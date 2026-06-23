@extends('layouts.admin')

@section('page_title', 'Add User')
@section('heading', 'Add User')

@section('content')
<section class="admin-card admin-form-card admin-form-card--wide">
    <div class="admin-card-header admin-card-header--actions-only">
        <a class="admin-link-button" href="{{ route('admin.users.index') }}">Cancel</a>
    </div>

    <form class="admin-form admin-form-grid" action="{{ route('admin.users.store') }}" method="POST">
        @csrf
        <div>
            <label for="first_name">First name</label>
            <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required>
            @error('first_name') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="last_name">Last name</label>
            <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required>
            @error('last_name') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required>
            @error('email') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="mobile">Mobile</label>
            <input id="mobile" name="mobile" type="tel" value="{{ old('mobile') }}" placeholder="9876543210" required>
            @error('mobile') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required>
            @error('password') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required>
        </div>
        <div>
            <label for="role">Role</label>
            <select id="role" name="role" required>
                <option value="customer" @selected(old('role', 'customer') === 'customer')>Customer</option>
                <option value="admin" @selected(old('role') === 'admin')>Admin</option>
            </select>
            @error('role') <p class="admin-field-error">{{ $message }}</p> @enderror
        </div>

        <div class="admin-form-actions">
            <button type="submit">Save User</button>
            <a class="admin-link-button" href="{{ route('admin.users.index') }}">Cancel</a>
        </div>
    </form>
</section>
@endsection
