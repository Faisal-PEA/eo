@extends('layouts.app')

@section('title', $paket->nama_paket)

@section('content')
    <section class="section" style="padding-top:48px">
        <div class="container">
            <div class="eyebrow"><a href="{{ route('paket.index') }}">Paket</a> / {{ $paket->kategori }}</div>
            <div class="detail-grid" style="margin-top:22px">
                <div>
                    @if($paket->gambar)
                        <div style="border:1px solid var(--line);background:var(--surface)">
                            <img src="{{ $paket->gambar }}" alt="{{ $paket->nama_paket }}" style="width:100%;display:block;aspect-ratio:16/10;object-fit:cover">
                        </div>
                    @endif
                    <div style="margin-top:30px">
                        <h1 style="font-size:clamp(34px,4.4vw,56px);margin:0 0 14px">{{ $paket->nama_paket }}</h1>
                        <div style="color:var(--ink-soft);font-size:15.5px;white-space:pre-line">{{ $paket->deskripsi }}</div>
                    </div>

                    @if($addons->isNotEmpty())
                        <div class="panel" style="margin-top:30px">
                            <div class="panel-head"><h2>Add-on tersedia</h2></div>
                            <table class="table">
                                <tbody>
                                @foreach($addons as $addon)
                                    <tr>
                                        <td>
                                            <strong>{{ $addon->nama_addon }}</strong>
                                            <div style="font-size:12px;color:var(--muted)">{{ $addon->kategori }}{{ $addon->deskripsi ? ' · '.$addon->deskripsi : '' }}</div>
                                        </td>
                                        <td class="num">{{ rupiah($addon->harga) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <aside class="stack">
                    <div class="panel">
                        <div class="eyebrow">Mulai dari</div>
                        <div style="font-family:var(--serif);font-size:34px;margin:6px 0 16px">{{ rupiah($paket->harga) }}</div>
                        <hr class="rule" style="margin-bottom:16px">
                        <dl class="kv" style="grid-template-columns:1fr 1fr">
                            <dt>Kategori</dt><dd>{{ $paket->kategori }}</dd>
                            <dt>DP</dt><dd>{{ (int) \App\Models\Setting::dpPercent() }}%</dd>
                            <dt>Status</dt><dd>{{ $paket->is_active ? 'Tersedia' : 'Nonaktif' }}</dd>
                        </dl>
                        <div style="margin-top:22px;display:flex;flex-direction:column;gap:8px">
                            @auth
                                <a href="{{ route('pesanan.create', ['paket_id' => $paket->id]) }}" class="btn btn-accent btn-block">Pesan paket ini</a>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-accent btn-block">Masuk untuk memesan</a>
                                <a href="{{ route('register') }}" class="btn btn-ghost btn-block">Buat akun baru</a>
                            @endauth
                        </div>
                    </div>
                    <div class="panel" style="background:var(--sand);border-color:var(--sand-deep)">
                        <div class="eyebrow">Catatan</div>
                        <p style="font-size:13px;color:var(--ink-soft);margin:8px 0 0">Harga belum termasuk add-on. DP {{ (int) \App\Models\Setting::dpPercent() }}% mengunci tanggal acara; pelunasan dapat dicicil sebelum hari-H.</p>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection
