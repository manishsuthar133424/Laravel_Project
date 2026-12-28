@extends('layouts.app')

@section('title', 'Manage Staff — School Exam Result Portal')

@section('content')
    <div class="page-header">
        <div>
            <h1 class="page-title">Manage Staff Accounts</h1>
            <p class="page-desc">Create teacher or administrator accounts, reset passwords, and control portal access.</p>
        </div>
        <div class="header-actions">
            <a href="{{ route('results.index') }}" class="btn btn-secondary">&larr; All Results</a>
            <a href="{{ route('teachers.create') }}" class="btn btn-primary">+ Add Teacher / Staff</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Registered Staff ({{ $users->count() }})</h2>
            <span class="field-hint">Public registration is disabled. Only accounts listed here can sign in.</span>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email Address</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $staff)
                        <tr>
                            <td>
                                <strong>{{ $staff->name }}</strong>
                                @if ($staff->id === auth()->id())
                                    <span class="badge badge-neutral" style="margin-left: 0.35rem;">You</span>
                                @endif
                            </td>
                            <td>{{ $staff->email }}</td>
                            <td>
                                <span class="badge {{ $staff->isAdmin() ? 'badge-grade' : 'badge-neutral' }}">
                                    {{ $staff->isAdmin() ? 'Admin' : 'Teacher' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $staff->is_active ? 'badge-pass' : 'badge-fail' }}">
                                    {{ $staff->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td style="color: var(--text-subtle);">
                                {{ $staff->created_at?->format('Y-m-d') ?? '-' }}
                            </td>
                            <td>
                                <div class="actions-cell">
                                    <a href="{{ route('teachers.edit', $staff) }}" class="btn btn-sm btn-secondary">
                                        Edit / Reset Password
                                    </a>
                                    @if ($staff->id !== auth()->id())
                                        <form method="POST" action="{{ route('teachers.toggle-status', $staff) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="btn btn-sm {{ $staff->is_active ? 'btn-danger' : 'btn-success' }}"
                                            >
                                                {{ $staff->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
