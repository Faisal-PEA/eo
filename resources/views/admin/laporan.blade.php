@extends('layouts.admin')

@section('title', 'Laporan')
@section('eyebrow', 'Keuangan')

@section('actions')
    <a href="{{ route('admin.laporan.export', request()->query()) }}" class="btn btn-ghost btn-sm">Ekspor CSV</a>
    <a href="{{ route('admin.laporan.pembayaran.export', request()->query()) }}" class="btn btn-ghost btn-sm">Ekspor Pembayaran</a>
@endsection

@section('content')
    <form method="GET" class="toolbar">
        <span class="eyebrow">Periode</span>
        <input class="input" type="date" name="from" value="{{ $from->format('Y-m-d') }}">
        <input class="input" type="date" name="to" value="{{ $to->format('Y-m-d') }}">
        <button class="btn btn-sm" type="submit">Terapkan</button>
    </form>

    <div class="stat-grid">
        <div class="stat"><div class="k">Pembayaran masuk</div><div class="v" style="font-size:24px">{{ rupiah($totalMasuk) }}</div><div class="n">Terverifikasi pada periode</div></div>
        <div class="stat"><div class="k">Nilai pesanan</div><div class="v" style="font-size:24px">{{ rupiah($totalNilai) }}</div><div class="n">{{ $totalPesanan }} pesanan acara</div></div>
        <div class="stat"><div class="k">Piutang</div><div class="v" style="font-size:24px">{{ rupiah($piutang) }}</div><div class="n">Sisa tagihan aktif</div></div>
        <div class="stat"><div class="k">Rata-rata pesanan</div><div class="v" style="font-size:24px">{{ rupiah($totalPesanan > 0 ? $totalNilai / $totalPesanan : 0) }}</div><div class="n">Per acara</div></div>
    </div>

    <div class="grid-2">
        <div class="panel">
            <div class="panel-head"><h2>Pembayaran per metode</h2></div>
            <table class="table">
                <thead><tr><th>Metode</th><th class="num">Transaksi</th><th class="num">Total</th></tr></thead>
                <tbody>
                @forelse($byMethod as $row)
                    <tr><td>{{ $row->metode }}</td><td class="num">{{ $row->jumlah_transaksi }}</td><td class="num">{{ rupiah($row->total) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="empty">Belum ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel">
            <div class="panel-head"><h2>Status pesanan</h2></div>
            @foreach(\App\Models\Pesanan::STATUSES as $status => $label)
                <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--line);font-size:13.5px">
                    <span>{{ $label }}</span><strong>{{ $byStatus[$status] ?? 0 }}</strong>
                </div>
            @endforeach
            <div class="panel-head" style="margin-top:22px"><h2>Paket teratas</h2></div>
            @forelse($topPaket as $row)
                <div style="display:flex;justify-content:space-between;gap:10px;padding:7px 0;font-size:13.5px">
                    <span>{{ $row->paket?->nama_paket ?? 'Paket dihapus' }} <span style="color:var(--muted)">({{ $row->jumlah }})</span></span>
                    <strong>{{ rupiah($row->nilai) }}</strong>
                </div>
            @empty
                <p style="color:var(--muted);font-size:13.5px">Belum ada data.</p>
            @endforelse
        </div>
    </div>

    <div class="panel" style="padding:0;margin-top:20px">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kode</th><th>Acara</th><th>Customer</th><th>Paket</th><th>Status</th><th class="num">Total</th><th class="num">Terbayar</th><th class="num">Sisa</th></tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><a href="{{ route('admin.pesanan.detail', $row->id) }}">{{ $row->kode_pesanan }}</a></td>
                        <td>{{ $row->tanggal_event?->format('d M Y') }}</td>
                        <td>{{ $row->user?->name }}</td>
                        <td>{{ $row->paket?->nama_paket }}</td>
                        <td><span class="badge badge-neutral">{{ $row->status_label }}</span></td>
                        <td class="num">{{ rupiah($row->total_harga) }}</td>
                        <td class="num">{{ rupiah($row->paid_total) }}</td>
                        <td class="num">{{ rupiah($row->remaining) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">Tidak ada pesanan pada periode ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $rows->links() }}
@endsection
