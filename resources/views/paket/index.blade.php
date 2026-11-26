@extends('layouts.app')

@section('title', 'Paket Acara')

@section('content')
    <section class="section" style="padding-top:56px">
        <div class="container">
            <div style="max-width:720px">
                <div class="eyebrow">Katalog</div>
                <h1 style="font-size:clamp(38px,5vw,64px);margin:10px 0 14px">Paket yang bisa<br>dibentuk ulang.</h1>
                <p style="color:var(--muted);max-width:52ch">Harga adalah titik awal. Susunan acara, jumlah tamu, dan add-on dapat disesuaikan saat konsultasi.</p>
            </div>

            <div class="filter-row" style="margin-top:34px">
                <a href="{{ route('paket.index') }}" class="{{ ! request('kategori') ? 'active' : '' }}">Semua</a>
                @foreach($kategoris as $kategori)
                    <a href="{{ route('paket.index', ['kategori' => $kategori]) }}" class="{{ request('kategori') === $kategori ? 'active' : '' }}">{{ $kategori }}</a>
                @endforeach
            </div>

            <div class="paket-grid">
                @forelse($pakets as $paket)
                    <article class="paket-card">
                        <div class="media">
                            @if($paket->gambar)<img src="{{ $paket->gambar }}" alt="{{ $paket->nama_paket }}">@endif
                        </div>
                        <div class="body">
                            <div style="display:flex;justify-content:space-between;gap:10px">
                                <div class="eyebrow">{{ $paket->kategori }}</div>
                                <div class="price">{{ rupiah($paket->harga) }}</div>
                            </div>
                            <h3>{{ $paket->nama_paket }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($paket->deskripsi, 150) }}</p>
                            <div class="foot">
                                <a href="{{ route('paket.show', $paket->id) }}" class="btn btn-sm">Lihat paket</a>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="empty" style="grid-column:1/-1"><div class="serif">Belum ada paket</div>Coba kategori lain atau hubungi kami.</div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
