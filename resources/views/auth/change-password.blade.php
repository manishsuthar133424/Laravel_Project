@extends('layouts.app')

@section('title', 'Change Password — School Exam Result Portal')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Change Password</h1>
            <p class="page-desc">Update the password for your staff account ({{ auth()->user()->email }}).</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('results.index') }}" class="btn btn-secondary">&larr; Back to Results</a>
        </div>
    </div>

    <div class="card" style="max-width: 520px;">
        <div class="card-header">
            <h2 class="card-title">Security Credentials</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('password.update') }}" class="auth-form">
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="current_password">Current Password <span class="required-mark">*</span></label>
                    <input
                        id="current_password"
                        type="password"
                        name="current_password"
                        class="form-control @error('current_password') is-invalid @enderror"
                        autocomplete="current-password"
                        required
                        autofocus
                    >
                    @error('current_password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">New Password <span class="required-mark">*</span></label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Minimum 6 characters"
                        autocomplete="new-password"
                        required
                    >
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm New Password <span class="required-mark">*</span></label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        placeholder="Re-enter new password"
                        autocomplete="new-password"
                        required
                    >
                </div>

                <div style="display: flex; gap: 0.6rem; margin-top: 0.25rem;">
                    <button type="submit" class="btn btn-primary">Update Password</button>
                    <a href="{{ route('results.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
