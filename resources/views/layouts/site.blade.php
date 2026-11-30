@php
    $currentUser = auth()->user();
    $dashboardRoute = $currentUser ? \App\Support\RoleHome::routeName($currentUser->role) : null;
    $dashboardLabel = $currentUser ? \App\Support\RoleHome::label($currentUser->role) : null;
    $profileRoute = $currentUser
        ? ($currentUser->role === 'mitra' ? 'mitra.profile' : ($currentUser->role === 'admin' ? 'admin.dashboard' : 'akun.profile'))
        : null;
    $initials = collect(explode(' ', (string) $currentUser?->name))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AlamKu') &middot; AlamKu</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/alamku.css') }}">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/navbar-float.css').'?v='.filemtime(public_path('css/pages/navbar-float.css')) }}">
    @stack('head')
</head>
<body class="@yield('body-class')">
    <header class="site-header site-header-float">
        <div class="header-inner">
            <a class="logo" href="{{ route('home') }}" aria-label="AlamKu: beranda">
                <span class="logo-mark" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                        <path d="M12 21c0-6 1.5-11 8-15-1 8-4 12-8 15Z" fill="currentColor" opacity=".9"/>
                        <path d="M12 21C12 15 10.5 10 4 6c1 8 4 12 8 15Z" fill="currentColor" opacity=".55"/>
                    </svg>
                </span>
                <span class="logo-text">AlamKu<small>Conservation</small></span>
            </a>

            <nav class="nav-links" aria-label="Navigasi utama">
                <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
                <a href="{{ route('program.index') }}" class="{{ request()->routeIs('program.*') ? 'active' : '' }}">Program</a>
                <a href="{{ route('impact') }}" class="{{ request()->routeIs('impact') ? 'active' : '' }}">Dampak</a>
                <a href="{{ route('home') }}#tentang">Tentang</a>
            </nav>

            <div class="header-actions">
                @auth
                    <details class="user-menu">
                        <summary class="user-chip" aria-label="Menu akun {{ $currentUser->name }}">
                            <span class="avatar">{{ $initials }}</span>
                        </summary>
                        <div class="user-panel">
                            <div class="user-panel-head">
                                <strong>{{ $currentUser->name }}</strong>
                                <span>{{ $currentUser->email }}</span>
                            </div>
                            <a href="{{ route($dashboardRoute) }}">{{ $dashboardLabel }}</a>
                            @if ($profileRoute)
                                <a href="{{ route($profileRoute) }}">Profil</a>
                            @endif
                            <a href="{{ route('home') }}">Beranda situs</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit">Keluar</button>
                            </form>
                        </div>
                    </details>
                @else
                    <a class="btn btn-ghost" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-dark" href="{{ route('register') }}">Jadi Donatur</a>
                @endauth
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div>
            <strong>AlamKu</strong> &middot; Konservasi yang bisa dilacak.
        </div>
        <div class="footer-links">
            <a href="{{ route('program.index') }}">Program</a>
            <a href="{{ route('impact') }}">Dampak</a>
            <a href="{{ route('program.index') }}">Adopsi</a>
            <a href="{{ route('home') }}#tentang">Tentang</a>
            <a href="{{ route('login') }}">Masuk</a>
        </div>
        <div>&copy; {{ date('Y') }} AlamKu. Tumbuh bersama.</div>
    </footer>

    @stack('scripts')
    <script src="{{ asset('js/user-menu.js').'?v='.filemtime(public_path('js/user-menu.js')) }}" defer></script>
    <script src="{{ asset('js/navbar.js').'?v='.filemtime(public_path('js/navbar.js')) }}" defer></script>
</body>
</html>
