<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Leave Application')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <header class="topbar">
            <a class="brand-mark text-decoration-none text-dark" href="{{ route('leave-applications.index') }}">
                <span class="brand-mark__icon"><i class="bi bi-calendar2-check"></i></span>
                <span>Leave Application</span>
            </a>
            <nav class="d-flex gap-2">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('leave-applications.index') }}">
                    <i class="bi bi-table"></i>
                    <span>Senarai</span>
                </a>
                <a class="btn btn-danger btn-sm" href="{{ route('leave-applications.create') }}">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tambah</span>
                </a>
            </nav>
        </header>

        @if (session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
                <i class="bi bi-check-circle-fill"></i>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <div class="fw-semibold mb-1">Sila semak maklumat yang dimasukkan.</div>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </div>

    @stack('modals')
</body>
</html>
