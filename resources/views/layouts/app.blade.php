<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LabPinjam') · LabPinjam</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('home') }}">
                <span class="brand-mark">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M9 3h6m-5 0v6.2L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 9.2V3"/>
                        <path d="M7.1 15h9.8M9 12h6"/>
                    </svg>
                </span>
                LabPinjam
            </a>
            <button class="menu-toggle" type="button" aria-label="Buka navigasi" aria-expanded="false" data-menu-toggle>☰</button>
            @auth
                @php($isAdmin = auth()->user()->isAdmin())
                <nav class="nav-links" data-nav>
                    @if($isAdmin)
                        <a class="nav-link {{ request()->routeIs('admin.loans.*') && !request()->routeIs('admin.loans.overdue') ? 'active' : '' }}" @if(request()->routeIs('admin.loans.*') && !request()->routeIs('admin.loans.overdue')) aria-current="page" @endif href="{{ route('admin.loans.index') }}">Pengajuan</a>
                        <a class="nav-link {{ request()->routeIs('admin.equipments.*') ? 'active' : '' }}" @if(request()->routeIs('admin.equipments.*')) aria-current="page" @endif href="{{ route('admin.equipments.index') }}">Inventaris</a>
                        <a class="nav-link {{ request()->routeIs('admin.loans.overdue') ? 'active' : '' }}" @if(request()->routeIs('admin.loans.overdue')) aria-current="page" @endif href="{{ route('admin.loans.overdue') }}">Terlambat</a>
                    @else
                        <a class="nav-link {{ request()->routeIs('equipments.*') ? 'active' : '' }}" @if(request()->routeIs('equipments.*')) aria-current="page" @endif href="{{ route('equipments.index') }}">Katalog alat</a>
                        <a class="nav-link {{ request()->routeIs('loans.create') ? 'active' : '' }}" @if(request()->routeIs('loans.create')) aria-current="page" @endif href="{{ route('loans.create') }}">Ajukan pinjam</a>
                        <a class="nav-link {{ request()->routeIs('loans.*') && !request()->routeIs('loans.create') ? 'active' : '' }}" @if(request()->routeIs('loans.*') && !request()->routeIs('loans.create')) aria-current="page" @endif href="{{ route('loans.index') }}">Riwayat saya</a>
                    @endif
                </nav>
                <div class="user-area">
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <div class="user-meta">
                        <div class="user-name">{{ auth()->user()->name }}</div>
                        <div class="user-role">{{ $isAdmin ? 'Administrator' : 'Mahasiswa' }}</div>
                    </div>
                    <form class="logout-form" method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="logout-button" type="submit">Keluar</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>
    <main class="page-wrap">
        @if(session('success'))
            <div class="alert alert-success" role="status"><span>✓</span><div>{{ session('success') }}</div></div>
        @endif
        @if(session('error'))
            <div class="alert alert-error" role="alert"><span>!</span><div>{{ session('error') }}</div></div>
        @endif
        @if($errors->any())
            <div class="alert alert-error" role="alert">
                <span>!</span>
                <div><strong>Periksa kembali data yang dimasukkan.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
