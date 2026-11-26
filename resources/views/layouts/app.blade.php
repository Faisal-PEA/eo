<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $site['company_name'] ?? 'EventKu') — {{ $site['company_name'] ?? 'EventKu' }}</title>
    <meta name="description" content="@yield('description', $site['tagline'] ?? '')">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400;1,9..144,600&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v=2" rel="stylesheet">
    @stack('head')
</head>
<body class="@yield('body_class')">
    <header class="site-head">
        <div class="container inner">
            <a href="{{ route('home') }}" class="site-logo">{{ $site['company_name'] ?? 'EventKu' }}<span>.</span></a>
            <nav class="site-nav">
                <a href="{{ route('paket.index') }}" class="{{ request()->routeIs('paket.*') ? 'active' : '' }}">Paket</a>
                <a href="{{ route('galeri.index') }}" class="{{ request()->routeIs('galeri.*') ? 'active' : '' }}">Galeri</a>
                @auth
                    @if(auth()->user()->canManageOperations() || auth()->user()->canManageFinance())
                        <a href="{{ route('admin.dashboard') }}">Panel</a>
                    @else
                        <a href="{{ route('dashboard') }}">Pesanan Saya</a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="d-inline m-0">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-sm">Daftar</a>
                @endauth
            </nav>
        </div>
    </header>

    @if(session('success') || session('error') || session('status'))
        <div class="container" style="padding-top:18px">
            @if(session('success'))<div class="flash">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="flash flash-error">{{ session('error') }}</div>@endif
            @if(session('status'))<div class="flash flash-info">{{ session('status') }}</div>@endif
        </div>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="site-foot">
        <div class="container">
            <div class="inner">
                <div>
                    <div class="site-logo" style="font-size:23px">{{ $site['company_name'] ?? 'EventKu' }}<span>.</span></div>
                    <p style="max-width:34ch;margin-top:12px">{{ $site['tagline'] ?? '' }}</p>
                </div>
                <div>
                    <h4>Kontak</h4>
                    <p>{{ $site['phone'] ?? '' }}<br>{{ $site['email'] ?? '' }}<br>{{ $site['address'] ?? '' }}</p>
                </div>
                <div>
                    <h4>Rekening</h4>
                    <p style="white-space:pre-line">{{ $site['bank_accounts'] ?? '' }}</p>
                </div>
            </div>
            <div class="legal">
                <span>&copy; {{ date('Y') }} {{ $site['company_legal'] ?? ($site['company_name'] ?? 'EventKu') }}</span>
                <span>Dirancang untuk cerita yang layak dikenang.</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
