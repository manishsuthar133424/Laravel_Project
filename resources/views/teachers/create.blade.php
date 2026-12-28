@extends('layouts.app')

@section('title', 'Add Staff Account — School Exam Result Portal')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Add Teacher / Staff Account</h1>
            <p class="page-desc">Create credentials for an authorized school teacher or administrator.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('teachers.index') }}" class="btn btn-secondary">&larr; Back to Staff List</a>
        </div>
    </div>

    <div class="card" style="max-width: 640px;">
        <div class="card-header">
            <h2 class="card-title">Staff Account Details</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('teachers.store') }}" class="form-grid">
                @csrf

                <div class="form-group">
                    <label for="name">Full Name <span class="required-mark">*</span></label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="{{ old('name') }}"
                        class="form-control @error('name') is-invalid @enderror"
                        placeholder="e.g. Rajesh Kumar"
                        required
                        autofocus
                    >
                    @error('name')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="role">Role <span class="required-mark">*</span></label>
                    <select id="role" name="role" class="form-control @error('role') is-invalid @enderror" required>
                        <option value="teacher" {{ old('role', 'teacher') === 'teacher' ? 'selected' : '' }}>Teacher</option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Administrator</option>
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
                        value="{{ old('email') }}"
                        class="form-control @error('email') is-invalid @enderror"
                        placeholder="teacher@school.test"
                        required
                    >
                    @error('email')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Initial Password <span class="required-mark">*</span></label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Minimum 6 characters"
                        required
                    >
                    @error('password')
                        <span class="field-error">{{ $message }}</span>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm Password <span class="required-mark">*</span></label>
                    <input
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        class="form-control"
                        placeholder="Re-enter password"
                        required
                    >
                </div>

                <div class="form-group-full" style="display: flex; gap: 0.6rem; margin-top: 0.35rem;">
                    <button type="submit" class="btn btn-primary">Create Account</button>
                    <a href="{{ route('teachers.index') }}" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
