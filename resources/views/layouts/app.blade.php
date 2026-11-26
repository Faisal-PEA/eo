<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $site['company_name'] ?? 'AKTIVAEO') — {{ $site['company_name'] ?? 'AKTIVAEO' }}</title>
    <meta name="description" content="@yield('description', $site['tagline'] ?? '')">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400;1,9..144,600&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v=10" rel="stylesheet">
    @stack('head')
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="@yield('body_class')">
    @php($chatWa = wa_url($site['phone'] ?? '', 'Halo '.($site['company_name'] ?? 'AKTIVAEO').', saya ingin konsultasi acara.'))
    @php($chatData = json_encode(chat_context(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
    <header class="site-head">
        <div class="container inner">
            <a href="{{ route('home') }}" class="site-logo">{{ $site['company_name'] ?? 'AKTIVAEO' }}<span>.</span></a>
            <nav class="site-nav">
                <a href="{{ route('home').'#paket' }}">Paket</a>
                <a href="{{ route('home').'#cara-kerja' }}">Cara kerja</a>
                <a href="{{ route('home').'#galeri' }}" class="{{ request()->routeIs('galeri.*') ? 'active' : '' }}">Galeri</a>
                <a href="{{ route('home').'#testimoni' }}">Testimoni</a>
                <a href="{{ route('home').'#lokasi' }}">Lokasi</a>
                <a href="{{ route('kalender.index') }}" class="{{ request()->routeIs('kalender.*') ? 'active' : '' }}">Kalender</a>
                <a href="{{ route('kontak') }}" class="{{ request()->routeIs('kontak*') ? 'active' : '' }}">Kontak</a>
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
                    <div class="site-logo" style="font-size:23px">{{ $site['company_name'] ?? 'AKTIVAEO' }}<span>.</span></div>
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
                <span>&copy; {{ date('Y') }} {{ $site['company_legal'] ?? ($site['company_name'] ?? 'AKTIVAEO') }}</span>
                <span>Dirancang untuk cerita yang layak dikenang.</span>
            </div>
        </div>
    </footer>

    @if($chatWa)
        <div class="chat-widget" id="chatWidget" data-wa-url="{{ $chatWa }}" data-chat-context="{{ $chatData }}">
            <button type="button" class="chat-launcher" data-chat-toggle aria-expanded="false" aria-controls="chatPanel" aria-label="Buka konsultasi">
                <span class="chat-badge">WA</span>
                <span class="chat-launcher-label">Tanya kami</span>
                <span class="chat-online-dot"></span>
            </button>
            <section class="chat-panel" id="chatPanel" aria-hidden="true" aria-label="Konsultasi online" inert>
                <header class="chat-head">
                    <span class="chat-avatar">{{ strtoupper(substr($site['company_name'] ?? 'AKTIVAEO', 0, 1)) }}</span>
                    <span class="chat-head-text">
                        <strong>{{ $site['company_name'] ?? 'AKTIVAEO' }}</strong>
                        <small><i class="chat-online-dot"></i> Siap membalas · konsultasi gratis</small>
                    </span>
                    <button type="button" class="chat-close" data-chat-toggle aria-label="Tutup konsultasi">&times;</button>
                </header>
                <div class="chat-body" id="chatBody" aria-live="polite">
                    <div class="chat-bubble bot">Halo! Saya menjawab dari data website: paket, harga, add-on, lokasi, galeri, testimoni, dan kalender tanggal. Ada yang ingin ditanyakan?</div>
                    <div class="chat-quick">
                        <button type="button" data-chat-reply="Saya ingin melihat paket dan harga">Paket &amp; harga</button>
                        <button type="button" data-chat-reply="Jadwal makan dan catering seperti apa?">Jadwal makan</button>
                        <button type="button" data-chat-reply="Add-on apa saja yang tersedia?">Add-on</button>
                        <button type="button" data-chat-reply="Saya ingin mengecek tanggal kosong">Cek tanggal</button>
                        <button type="button" data-chat-reply="Testimoni seperti apa?">Testimoni</button>
                        <button type="button" data-chat-reply="Di mana lokasi kantor?">Lokasi</button>
                    </div>
                </div>
                <form class="chat-form" id="chatForm">
                    <input id="chatInput" type="text" placeholder="Tulis pertanyaan Anda…" autocomplete="off" required>
                    <button type="submit" aria-label="Kirim pesan">&rarr;</button>
                </form>
                <a class="chat-wa-link" id="chatWaLink" href="{{ $chatWa }}" target="_blank" rel="noopener">Lanjut ke WhatsApp</a>
            </section>
        </div>
    @endif

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/interactions.js') }}?v=5"></script>
    @stack('scripts')
</body>
</html>
