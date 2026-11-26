@extends('layouts.app')

@section('title', 'Galeri')

@section('content')
    <section class="section" style="padding-top:56px">
        <div class="container">
            <div style="max-width:700px">
                <div class="eyebrow">Arsip acara</div>
                <h1 style="font-size:clamp(38px,5vw,64px);margin:10px 0 14px">Momen yang<br>kami simpan.</h1>
                <p style="color:var(--muted);max-width:50ch">Potongan kecil dari acara yang pernah kami dampingi. Setiap foto punya cerita yang tidak selalu terlihat.</p>
            </div>

            <div class="filter-row" style="margin-top:34px">
                <a href="{{ route('galeri.index') }}" class="{{ ! request('kategori') ? 'active' : '' }}">Semua</a>
                @foreach($kategoris as $kategori)
                    <a href="{{ route('galeri.index', ['kategori' => $kategori]) }}" class="{{ request('kategori') === $kategori ? 'active' : '' }}">{{ $kategori }}</a>
                @endforeach
            </div>

            <div class="gallery-grid">
                @forelse($galeris as $galeri)
                    <figure class="gallery-item" style="margin:0">
                        <a href="{{ asset('uploads/galeri/'.$galeri->gambar) }}" target="_blank" class="media" style="display:block">
                            <img src="{{ asset('uploads/galeri/'.$galeri->gambar) }}" alt="{{ $galeri->alt ?: $galeri->judul }}" loading="lazy">
                        </a>
                        <figcaption class="cap">
                            <span>{{ $galeri->judul }}</span>
                            <span style="color:var(--muted)">{{ $galeri->kategori }}</span>
                        </figcaption>
                    </figure>
                @empty
                    <div class="empty" style="grid-column:1/-1"><div class="serif">Galeri masih kosong</div>Kembali lagi nanti.</div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
