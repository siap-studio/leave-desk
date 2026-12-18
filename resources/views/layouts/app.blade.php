<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · LeaveDesk</title>
    <link rel="preload" href="{{ asset('vendor/fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/leavedesk.css') }}?v=2" rel="stylesheet">
</head>
<body>
@php($me = auth()->user())
<div class="shell">
    <aside class="sidebar">
        <a href="{{ route('dashboard') }}" class="brand"><span class="brand-mark"></span>LeaveDesk</a>
        @include('partials.nav')
        <div class="side-user">
            <span class="avatar" style="--hue: {{ $me->avatarHue() }}">{{ $me->initials() }}</span>
            <div class="meta">
                <div class="name">{{ $me->name }}</div>
                <div class="role">{{ $me->role->label() }} · {{ $me->department }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="ms-auto">@csrf
                <button class="icon-btn" title="Sign out" aria-label="Sign out"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </aside>

    <div class="min-w-0">
        <header class="mobilebar">
            <a href="{{ route('dashboard') }}" class="brand"><span class="brand-mark"></span>LeaveDesk</a>
            <div class="dropdown">
                <button class="btn btn-quiet btn-sm" data-bs-toggle="dropdown" aria-label="Menu"><i class="bi bi-list"></i> Menu</button>
                <div class="dropdown-menu dropdown-menu-end" style="width: 240px">
                    @include('partials.nav')
                    <hr class="my-2">
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button></form>
                </div>
            </div>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="flash flash-success" role="status"><i class="bi bi-check-circle-fill"></i><span>{{ session('success') }}</span><button class="close" onclick="this.parentElement.remove()" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button></div>
            @endif
            @if ($errors->any())
                <div class="flash flash-error" role="alert"><i class="bi bi-exclamation-circle-fill"></i><span>{{ $errors->first() }}</span><button class="close" onclick="this.parentElement.remove()" aria-label="Dismiss"><i class="bi bi-x-lg"></i></button></div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
@stack('scripts')
</body>
</html>
