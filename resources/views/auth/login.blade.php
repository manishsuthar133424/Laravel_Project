@extends('layouts.app')

@section('title', 'Staff Sign In — School Exam Result Portal')

@section('content')
    <div class="auth-shell">
        <div class="card auth-card">
            <div class="auth-header">
                <span class="brand-icon auth-brand-icon">SR</span>
                <h1 class="auth-title">Staff Sign In</h1>
                <p class="auth-subtitle">School Exam Result Management System</p>
            </div>

            <div class="card-body">
                <form method="POST" action="{{ route('login.attempt') }}" class="auth-form">
                    @csrf

                    <div class="form-group">
                        <label for="email">Staff Email Address <span class="required-mark">*</span></label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="name@school.test"
                            autocomplete="email"
                            required
                            autofocus
                        >
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="password">Password <span class="required-mark">*</span></label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="checkbox-row">
                        <input
                            id="remember"
                            type="checkbox"
                            name="remember"
                            value="1"
                            {{ old('remember') ? 'checked' : '' }}
                        >
                        <label for="remember" class="checkbox-label">Keep me signed in</label>
                    </div>

                    <button type="submit" class="btn btn-primary auth-submit">Sign In</button>
                </form>

                <div class="auth-footer auth-note">
                    Authorized school staff only. Contact the administrator for an account or password reset.
                </div>
            </div>
        </div>
    </div>
@endsection
