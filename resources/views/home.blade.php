@extends('layouts.app')

@section('title', 'Perayaan yang layak dikenang')

@section('content')
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <div class="eyebrow">{{ $site['company_name'] ?? 'EventKu' }} · Perencana Acara</div>
                <h1>Acara yang<br>terasa <em>milik Anda.</em></h1>
                <p class="lede">{{ $site['tagline'] ?? 'Kami merancang perayaan dengan ritme yang tenang, detail yang matang, dan cerita yang bertahan jauh setelah lampu padam.' }}</p>
                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <a href="{{ route('paket.index') }}" class="btn btn-accent">Lihat paket</a>
                    <a href="{{ route('galeri.index') }}" class="btn btn-ghost">Galeri acara</a>
                </div>
            </div>
            <aside class="hero-side">
                <div class="eyebrow">Pendekatan kami</div>
                <p class="hero-note-lead">Dengar dulu. Rancang kemudian.</p>
                <p>Setiap acara dimulai dari percakapan, bukan dari daftar harga.</p>
                <hr class="rule">
                <div class="eyebrow">Yang kami jaga</div>
                <div class="hero-tags">
                    <span>Waktu Anda</span>
                    <span>Anggaran Anda</span>
                    <span>Ketenangan hari besar</span>
                </div>
            </aside>
        </div>
    </section>

    <div class="promise-strip">
        <div class="container inner">
            <span>Konsultasi awal tanpa biaya</span>
            <span>Paket yang bisa disesuaikan</span>
            <span>Pendampingan sampai hari acara</span>
        </div>
    </div>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Paket pilihan</div>
                    <h2>Rangkaian yang bisa<br>disesuaikan.</h2>
                </div>
                <a href="{{ route('paket.index') }}" class="btn btn-ghost btn-sm">Semua paket</a>
            </div>

            <div class="paket-grid">
                @forelse($pakets as $paket)
                    <article class="paket-card">
                        <div class="media">
                            @if($paket->gambar)
                                <img src="{{ $paket->gambar }}" alt="{{ $paket->nama_paket }}">
                            @endif
                        </div>
                        <div class="body">
                            <div class="eyebrow">{{ $paket->kategori }}</div>
                            <h3>{{ $paket->nama_paket }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($paket->deskripsi, 130) }}</p>
                            <div class="price">{{ rupiah($paket->harga) }}</div>
                            <div class="foot">
                                <a href="{{ route('paket.show', $paket->id) }}" class="btn btn-ghost btn-sm">Lihat detail</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="empty" style="grid-column:1/-1"><div class="serif">Paket sedang disiapkan</div>Hubungi kami untuk penawaran khusus.</div>
                @endforelse
            </div>
        </div>
    </section>

    @if($galeris->isNotEmpty())
        <section class="section">
            <div class="container">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Dari lapangan</div>
                        <h2>Detail yang tinggal<br>di ingatan.</h2>
                    </div>
                    <a href="{{ route('galeri.index') }}" class="btn btn-ghost btn-sm">Buka galeri</a>
                </div>
                <div class="gallery-grid">
                    @foreach($galeris as $galeri)
                        <figure class="gallery-item" style="margin:0">
                            <div class="media"><img src="{{ asset('uploads/galeri/'.$galeri->gambar) }}" alt="{{ $galeri->alt ?: $galeri->judul }}"></div>
                            <figcaption class="cap"><span>{{ $galeri->judul }}</span><span style="color:var(--muted)">{{ $galeri->kategori }}</span></figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section" style="border-bottom:0">
        <div class="container" style="display:grid;grid-template-columns:1.2fr .8fr;gap:50px;align-items:center">
            <div>
                <div class="eyebrow">Mulai dari sini</div>
                <h2 style="font-size:clamp(30px,4vw,52px);margin:10px 0 14px">Ceritakan acara<br>yang Anda bayangkan.</h2>
                <p style="color:var(--muted);max-width:46ch">Pilih paket sebagai titik awal, lalu kami sesuaikan susunan acara, tamu, dan detailnya bersama Anda.</p>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px">
                <a href="{{ route('paket.index') }}" class="btn btn-accent btn-block">Pilih paket</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-block">Pesanan saya</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-ghost btn-block">Buat akun</a>
                @endauth
            </div>
        </div>
    </section>
@endsection
