@extends('layouts.app')

@section('title', 'Edit Staff — ' . $user->name)

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Staff Account</h1>
            <p class="page-desc">Update account details, access status, or reset password for {{ $user->name }}.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('teachers.index') }}" class="btn btn-secondary">&larr; Back to Staff List</a>
        </div>
    </div>

    <div class="card" style="max-width: 640px;">
        <div class="card-header">
            <h2 class="card-title">{{ $user->name }}</h2>
            <span class="badge {{ $user->is_active ? 'badge-pass' : 'badge-fail' }}">
                {{ $user->is_active ? 'Active' : 'Inactive' }}
            </span>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('teachers.update', $user) }}" class="form-grid">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="name">Full Name <span class="required-mark">*</span></label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name', $user->name) }}"
                        class="form-control @error('name') is-invalid @enderror"
                        required
                    >
                    @error('name')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="role">Role <span class="required-mark">*</span></label>
                    <select id="role" name="role" class="form-control @error('role') is-invalid @enderror" required>
                        <option value="teacher" {{ old('role', $user->role) === 'teacher' ? 'selected' : '' }}>Teacher</option>
                        <option value="admin" {{ old('role', $user->role) === 'admin' ? 'selected' : '' }}>Administrator</option>
                    </select>
                    @error('role')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group form-group-full">
                    <label for="email">Staff Email Address <span class="required-mark">*</span></label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user->email) }}"
                        class="form-control @error('email') is-invalid @enderror"
                        required
                    >
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group form-group-full">
                    <div class="checkbox-row">
                        <input
                            id="is_active"
                            type="checkbox"
                            name="is_active"
                            value="1"
                            {{ old('is_active', $user->is_active) ? 'checked' : '' }}
                        >
                        <label for="is_active" class="checkbox-label">Account is active and allowed to sign in</label>
                    </div>
                    @error('is_active')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Reset Password <span class="field-hint">(optional)</span></label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Leave blank to keep current"
                    >
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm New Password</label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        placeholder="Re-enter new password"
                    >
                </div>

                <div class="form-group-full" style="display: flex; gap: 0.6rem; margin-top: 0.35rem;">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <a href="{{ route('teachers.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
