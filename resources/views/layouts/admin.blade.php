<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel') — {{ $site['company_name'] ?? 'AKTIVAEO' }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" type="image/x-icon">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,400;1,9..144,600&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v=10" rel="stylesheet">
    @stack('head')
</head>
<body>
<div class="admin-shell">
    <aside class="admin-side">
        <a href="{{ route('admin.dashboard') }}" class="brand">
            <span class="name">{{ $site['company_name'] ?? 'AKTIVAEO' }}.</span>
            <span class="sub">Panel Operasional</span>
        </a>

        @php($user = auth()->user())
        <nav class="admin-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Ringkasan</a>
            <a href="{{ route('admin.pesanan.index') }}" class="{{ request()->routeIs('admin.pesanan.*') ? 'active' : '' }}">Pesanan</a>
            <a href="{{ route('admin.kalender') }}" class="{{ request()->routeIs('admin.kalender') ? 'active' : '' }}">Kalender</a>

            @if($user->canManageFinance())
                <div class="group">Keuangan</div>
                <a href="{{ route('admin.pembayaran.index') }}" class="{{ request()->routeIs('admin.pembayaran.*') ? 'active' : '' }}">Pembayaran</a>
                <a href="{{ route('admin.laporan') }}" class="{{ request()->routeIs('admin.laporan*') ? 'active' : '' }}">Laporan</a>
            @endif

            @if($user->canManageOperations())
                <div class="group">CRM</div>
                <a href="{{ route('admin.leads.index') }}" class="{{ request()->routeIs('admin.leads.*') ? 'active' : '' }}">Lead</a>

                <div class="group">Katalog</div>
                <a href="{{ route('admin.paket.index') }}" class="{{ request()->routeIs('admin.paket.*') ? 'active' : '' }}">Paket</a>
                <a href="{{ route('admin.galeri.index') }}" class="{{ request()->routeIs('admin.galeri.*') ? 'active' : '' }}">Galeri</a>
                <a href="{{ route('admin.testimoni.index') }}" class="{{ request()->routeIs('admin.testimoni.*') ? 'active' : '' }}">Testimoni</a>
                <a href="{{ route('admin.addon.index') }}" class="{{ request()->routeIs('admin.addon.*') ? 'active' : '' }}">Add-on</a>
            @endif

            @if($user->isAdmin())
                <div class="group">Administrasi</div>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">Pengguna</a>
                <a href="{{ route('admin.kategori.index') }}" class="{{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}">Kategori</a>
                <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">Pengaturan</a>
                <a href="{{ route('admin.activity') }}" class="{{ request()->routeIs('admin.activity') ? 'active' : '' }}">Aktivitas</a>
                <a href="{{ route('admin.trash') }}" class="{{ request()->routeIs('admin.trash*') ? 'active' : '' }}">Sampah</a>
                <a href="{{ route('admin.media') }}" class="{{ request()->routeIs('admin.media*') ? 'active' : '' }}">Media</a>
                <a href="{{ route('admin.import') }}" class="{{ request()->routeIs('admin.import*') ? 'active' : '' }}">Impor CSV</a>
                <a href="{{ route('admin.backup') }}">Unduh Backup</a>
            @endif
        </nav>

        <div class="who">
            <strong>{{ $user->name }}</strong>
            <span>{{ $user->role }}</span>
            <form method="POST" action="{{ route('logout') }}" style="margin-top:10px">
                @csrf
                <button class="btn btn-ghost btn-sm" type="submit">Keluar</button>
            </form>
        </div>
    </aside>

    <main class="admin-main">
        <div class="admin-top">
            <div>
                <div class="eyebrow">@yield('eyebrow', 'Panel')</div>
                <h1>@yield('title', 'Ringkasan')</h1>
                @hasSection('subtitle')<div class="sub">@yield('subtitle')</div>@endif
            </div>
            <div class="actions">
                @yield('actions')
            </div>
        </div>

        @if(session('success'))<div class="flash">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="flash flash-error">{{ session('error') }}</div>@endif
        @if(session('status'))<div class="flash flash-info">{{ session('status') }}</div>@endif
        @if($errors->any())
            <div class="flash flash-error">
                <strong>Periksa kembali:</strong>
                <ul style="margin:6px 0 0;padding-left:18px">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<div class="modal fade" id="buktiModal" tabindex="-1" aria-labelledby="buktiModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="buktiModalLabel">Bukti transfer</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center">
                <img id="buktiModalImage" src="" alt="Bukti transfer" class="img-fluid" style="max-height:75vh;object-fit:contain">
                <div><a id="buktiModalOpen" href="#" target="_blank" rel="noopener" class="btn btn-ghost btn-sm mt-3">Buka di tab baru</a></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('click', function (event) {
        const trigger = event.target.closest('[data-bukti-src]');
        if (! trigger) return;
        const src = trigger.dataset.buktiSrc;
        document.getElementById('buktiModalImage').src = src;
        document.getElementById('buktiModalOpen').href = src;
    });
</script>
@stack('scripts')
</body>
</html>
