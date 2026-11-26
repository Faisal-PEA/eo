@extends('layouts.app')

@section('title', 'Perayaan yang layak dikenang')

@section('content')
    @php($waLink = wa_url($site['phone'] ?? '', 'Halo '.($site['company_name'] ?? 'AKTIVAEO').', saya ingin konsultasi acara.'))
    @php($officeAddress = $site['address'] ?? config('eventku.address'))
    <section class="hero">
        <div class="container hero-grid">
            <div>
                <div class="eyebrow">{{ $site['company_name'] ?? 'AKTIVAEO' }} · Perencana Acara</div>
                <h1>Acara yang<br>terasa <em>milik Anda.</em></h1>
                <p class="lede">{{ $site['tagline'] ?? 'Kami merancang perayaan dengan ritme yang tenang, detail yang matang, dan cerita yang bertahan jauh setelah lampu padam.' }}</p>
                <div class="hero-actions">
                    <a href="{{ route('paket.index') }}" class="btn btn-accent">Lihat paket</a>
                    <a href="{{ route('galeri.index') }}" class="btn btn-ghost">Galeri acara</a>
                    <a href="{{ route('kontak') }}" class="btn btn-ghost">Form konsultasi</a>
                    @if($waLink)
                        <a href="{{ $waLink }}" class="btn btn-ghost" target="_blank" rel="noopener">Konsultasi WhatsApp</a>
                    @endif
                </div>
            </div>
            <aside class="hero-media">
                @if($galeris->isNotEmpty())
                    @php($featured = $galeris->first())
                    <figure class="hero-photo hero-photo-main">
                        <img src="{{ asset('uploads/galeri/'.$featured->gambar) }}" alt="{{ $featured->alt ?: $featured->judul }}">
                        <figcaption>
                            <span>Dari lapangan</span>
                            <strong>{{ $featured->judul }}</strong>
                        </figcaption>
                    </figure>
                    @if($galeris->count() > 1)
                        @php($secondary = $galeris->get(1))
                        <figure class="hero-photo hero-photo-small">
                            <img src="{{ asset('uploads/galeri/'.$secondary->gambar) }}" alt="{{ $secondary->alt ?: $secondary->judul }}">
                        </figure>
                    @endif
                    <div class="hero-float">
                        <span>Dibahas langsung</span>
                        <strong>Bukan template, bukan tebakan.</strong>
                    </div>
                @else
                    <div class="hero-side">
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
                    </div>
                @endif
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

    <section class="section steps-section" id="cara-kerja">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Caranya</div>
                    <h2>Tiga langkah,<br>tanpa ribet.</h2>
                </div>
            </div>
            <div class="steps-grid">
                <article class="step">
                    <span class="step-num">01</span>
                    <h3>Ceritakan rencana</h3>
                    <p>Kami dengarkan tanggal, tamu, dan suasana yang Anda bayangkan.</p>
                </article>
                <article class="step">
                    <span class="step-num">02</span>
                    <h3>Pilih & sesuaikan paket</h3>
                    <p>Ambil paket sebagai titik awal, lalu susun detail bersama kami.</p>
                </article>
                <article class="step">
                    <span class="step-num">03</span>
                    <h3>Nikmati hari acara</h3>
                    <p>Tim kami menemani dari persiapan hingga lampu terakhir padam.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section" id="paket">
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
        <section class="section" id="galeri">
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

    @if($stats['events'] > 0 || $testimonis->isNotEmpty())
        <section class="section proof-section" id="testimoni">
            <div class="container">
                <div class="section-head">
                    <div>
                        <div class="eyebrow">Kepercayaan yang kami jaga</div>
                        <h2>Cerita mereka,<br>hasil yang dirasakan.</h2>
                    </div>
                </div>

                @if($stats['events'] > 0)
                    <div class="proof-stat-grid">
                        <div class="proof-stat"><strong>{{ $stats['events'] }}</strong><span>Acara selesai</span></div>
                        <div class="proof-stat"><strong>{{ number_format($stats['guests']) }}</strong><span>Tamu yang dilayani</span></div>
                        <div class="proof-stat"><strong>{{ $stats['clients'] }}</strong><span>Klien yang percaya</span></div>
                    </div>
                @endif

                @if($testimonis->isNotEmpty())
                    <div class="testi-grid">
                        @foreach($testimonis as $testimoni)
                            <figure class="testi-card">
                                <div class="stars" aria-label="{{ $testimoni->rating }} dari 5 bintang">{{ str_repeat('★', $testimoni->rating) }}<span>{{ str_repeat('☆', 5 - $testimoni->rating) }}</span></div>
                                <blockquote>{{ $testimoni->isi }}</blockquote>
                                <figcaption>
                                    @if($testimoni->gambar)
                                        <img src="{{ asset('uploads/testimoni/'.$testimoni->gambar) }}" alt="{{ $testimoni->nama }}">
                                    @endif
                                    <span>
                                        <strong>{{ $testimoni->nama }}</strong>
                                        @if($testimoni->peran)<small>{{ $testimoni->peran }}</small>@endif
                                    </span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    @endif

    <section class="section map-section" id="lokasi">
        <div class="container map-grid">
            <div>
                <div class="eyebrow">Lokasi kantor</div>
                <h2>Cari kami di<br>Kadumangu.</h2>
                <p class="map-copy">Silakan mampir untuk mendiskusikan konsep acara. Untuk kunjungan, kabari kami lebih dulu agar tim siap menyambut.</p>
                <p class="map-address">{!! nl2br(e(str_replace(', ', "\n", $officeAddress))) !!}</p>
                <div class="hero-actions">
                    <a href="{{ maps_url($officeAddress) }}" class="btn btn-accent" target="_blank" rel="noopener">Petunjuk arah</a>
                    @if($waLink)
                        <a href="{{ $waLink }}" class="btn btn-ghost" target="_blank" rel="noopener">Tanya arah via WA</a>
                    @endif
                </div>
            </div>
            <div class="map-frame">
                <iframe src="{{ maps_embed_url($officeAddress) }}" title="Peta kantor {{ $site['company_name'] ?? 'AKTIVAEO' }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            </div>
        </div>
    </section>

    <section class="section" style="border-bottom:0">
        <div class="container" style="display:grid;grid-template-columns:1.2fr .8fr;gap:50px;align-items:center">
            <div>
                <div class="eyebrow">Mulai dari sini</div>
                <h2 style="font-size:clamp(30px,4vw,52px);margin:10px 0 14px">Ceritakan acara<br>yang Anda bayangkan.</h2>
                <p style="color:var(--muted);max-width:46ch">Pilih paket sebagai titik awal, lalu kami sesuaikan susunan acara, tamu, dan detailnya bersama Anda.</p>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px">
                <a href="{{ route('paket.index') }}" class="btn btn-accent btn-block">Pilih paket</a>
                <a href="{{ route('kontak') }}" class="btn btn-ghost btn-block">Isi form konsultasi</a>
                @if($waLink)
                    <a href="{{ $waLink }}" class="btn btn-ghost btn-block" target="_blank" rel="noopener">Konsultasi WhatsApp</a>
                @endif
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-block">Pesanan saya</a>
                @else
                    <a href="{{ route('register') }}" class="btn btn-ghost btn-block">Buat akun</a>
                @endauth
            </div>
        </div>
    </section>
@endsection
