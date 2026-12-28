<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'School Exam Result Management System')</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('results.index') }}" class="brand">
                <span class="brand-icon">SR</span>
                <div>
                    <div class="brand-title">School Exam Result Portal</div>
                    <div class="brand-subtitle">
                        <span>Result Records &amp; Grading</span>
                        <span>&bull;</span>
                        <span>MySQL Database Storage</span>
                    </div>
                </div>
            </a>

            <nav class="nav-links" aria-label="Main navigation">
                @auth
                    <a href="{{ route('results.index') }}" class="nav-link {{ request()->routeIs('results.index') ? 'active' : '' }}">
                        All Results
                    </a>
                    <a href="{{ route('results.report-card') }}" class="nav-link {{ request()->routeIs('results.report-card') ? 'active' : '' }}">
                        Report Card
                    </a>
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('teachers.index') }}" class="nav-link {{ request()->routeIs('teachers.*') ? 'active' : '' }}">
                            Manage Staff
                        </a>
                    @endif
                    <a href="{{ route('results.create') }}" class="nav-cta">
                        + Record Result
                    </a>
                    <a href="{{ route('password.edit') }}" class="nav-link {{ request()->routeIs('password.*') ? 'active' : '' }}">
                        Password
                    </a>
                    <span class="nav-user">
                        {{ auth()->user()->name }}
                        <span class="nav-role">{{ auth()->user()->isAdmin() ? 'Admin' : 'Teacher' }}</span>
                    </span>
                    <form method="POST" action="{{ route('logout') }}" class="nav-logout-form">
                        @csrf
                        <button type="submit" class="nav-logout">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}">
                        Staff Sign In
                    </a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="container">
        @if (session('success'))
            <div class="alert alert-success" role="status">
                <div><strong>Success:</strong> {{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger" role="alert">
                <div><strong>Error:</strong> {{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">
        <span>School Exam Result Management System &mdash; Laravel {{ app()->version() }}</span>
        <span>Persisted safely in the <code>exam_results</code> MySQL database table</span>
    </footer>

    @stack('scripts')
</body>
</html>
