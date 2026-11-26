@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
    <section class="section" style="padding-top:52px">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Akun · {{ auth()->user()->name }}</div>
                    <h1 style="font-size:clamp(34px,4.6vw,54px);margin:10px 0 0">Pesanan saya</h1>
                </div>
                <a href="{{ route('paket.index') }}" class="btn btn-accent btn-sm">Pesan baru</a>
            </div>

            <div class="filter-row">
                <a href="{{ route('dashboard') }}" class="{{ ! request('status') ? 'active' : '' }}">Semua</a>
                @foreach(\App\Models\Pesanan::STATUSES as $value => $label)
                    <a href="{{ route('dashboard', ['status' => $value]) }}" class="{{ request('status') === $value ? 'active' : '' }}">{{ $label }}</a>
                @endforeach
            </div>

            <div class="stack">
                @forelse($pesanans as $pesanan)
                    <div class="panel">
                        <div style="display:flex;justify-content:space-between;gap:18px;flex-wrap:wrap;align-items:flex-start">
                            <div>
                                <div class="eyebrow">{{ $pesanan->kode_pesanan }} · {{ $pesanan->created_at?->format('d M Y') }}</div>
                                <h2 style="font-size:24px;margin:6px 0 4px">{{ $pesanan->paket?->nama_paket ?? 'Paket dihapus' }}</h2>
                                <div style="font-size:13.5px;color:var(--muted)">{{ $pesanan->tanggal_event?->translatedFormat('l, d F Y') }} · {{ $pesanan->lokasi }}</div>
                            </div>
                            <span class="badge {{ $pesanan->status === 'pending' ? 'badge-pending' : ($pesanan->status === 'dp_paid' ? 'badge-dp' : ($pesanan->status === 'cancelled' ? 'badge-danger' : 'badge-ok')) }}">{{ $pesanan->status_label }}</span>
                        </div>

                        <div class="grid-3" style="margin-top:18px;gap:12px">
                            <div><div class="eyebrow">Total</div><div class="money">{{ rupiah($pesanan->total_harga) }}</div></div>
                            <div><div class="eyebrow">Terbayar</div><div class="money">{{ rupiah($pesanan->paid_total) }}</div></div>
                            <div><div class="eyebrow">Sisa</div><div class="money">{{ rupiah($pesanan->remaining) }}</div></div>
                        </div>
                        <div class="progress"><span style="width:{{ $pesanan->total_harga > 0 ? min(100, round($pesanan->paid_total / $pesanan->total_harga * 100)) : 0 }}%"></span></div>

                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px">
                            <a href="{{ route('pesanan.show', $pesanan->id) }}" class="btn btn-ghost btn-sm">Detail & bayar</a>
                            <a href="{{ route('pesanan.invoice', $pesanan->id) }}" class="btn btn-ghost btn-sm">Invoice</a>
                            @if($pesanan->status === 'pending')
                                <a href="{{ route('pesanan.edit', $pesanan->id) }}" class="btn btn-ghost btn-sm">Ubah</a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="panel empty">
                        <div class="serif">Belum ada pesanan</div>
                        <p>Mulai dari katalog paket, lalu pilih tanggal acara Anda.</p>
                        <a href="{{ route('paket.index') }}" class="btn btn-sm">Lihat paket</a>
                    </div>
                @endforelse
            </div>

            {{ $pesanans->links() }}
        </div>
    </section>
@endsection
