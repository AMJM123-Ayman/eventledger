<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') &middot; EventLedger</title>
    <script>document.documentElement.dataset.theme = localStorage.getItem('theme') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');</script>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @stack('head')
</head>
<body>
@php
    $user = auth()->user();
    $nav = fn (string $pattern) => request()->routeIs($pattern) ? 'page' : 'false';
    $initials = collect(explode(' ', $user->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
@endphp
<div class="shell">
    <aside class="sidebar" id="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="brand-mark">EL</span>
            <span>EventLedger<small>{{ config('ledger.company.name') }}</small></span>
        </a>

        <nav class="nav" aria-label="Main">
            @can('manage-finance')
                <div class="nav-group">
                    <div class="nav-label">Overview</div>
                    <a href="{{ route('dashboard') }}" aria-current="{{ $nav('dashboard') }}"><x-icon name="chart"/> Dashboard</a>
                </div>
            @endcan
            <div class="nav-group">
                <div class="nav-label">Operations</div>
                <a href="{{ route('orders.index') }}" aria-current="{{ $nav('orders.*') }}"><x-icon name="calendar"/> {{ $user->plansEvents() ? 'Orders' : 'My events' }}</a>
                <a href="{{ route('tasks.index') }}" aria-current="{{ $nav('tasks.*') }}"><x-icon name="check"/> {{ $user->plansEvents() ? 'Tasks' : 'My tasks' }}</a>
            </div>
            @can('manage-finance')
                <div class="nav-group">
                    <div class="nav-label">Finance</div>
                    <a href="{{ route('invoices.index') }}" aria-current="{{ $nav('invoices.*') }}"><x-icon name="invoice"/> Invoices</a>
                    <a href="{{ route('expenses.index') }}" aria-current="{{ $nav('expenses.*') }}"><x-icon name="wallet"/> Expenses</a>
                </div>
            @endcan
            @can('manage-catalog')
                <div class="nav-group">
                    <div class="nav-label">Setup</div>
                    <a href="{{ route('services.index') }}" aria-current="{{ $nav('services.*') }}"><x-icon name="tag"/> Services &amp; prices</a>
                </div>
            @endcan
        </nav>

        <div class="sidebar-foot">
            <div class="who">
                <span class="avatar">{{ $initials }}</span>
                <div>
                    <strong>{{ $user->name }}</strong>
                    <span>{{ $user->role->label() }}{{ $user->team ? ' · '.$user->team->label() : '' }}</span>
                </div>
            </div>
            <div class="foot-actions">
                <button type="button" class="btn btn-sm" data-theme-toggle><x-icon name="moon"/> Theme</button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-sm"><x-icon name="logout"/> Sign out</button>
                </form>
            </div>
        </div>
    </aside>

    <div>
        <header class="topbar">
            <button type="button" class="btn btn-icon" data-nav-toggle aria-controls="sidebar" aria-label="Open menu"><x-icon name="menu"/></button>
            <span class="brand"><span class="brand-mark">EL</span> EventLedger</span>
        </header>
        <main class="main">
            <x-flash/>
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
