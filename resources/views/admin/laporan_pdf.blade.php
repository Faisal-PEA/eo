<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Pesanan</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #143d2e; }
        h1 { font-size: 17px; margin: 0 0 4px; }
        h2 { font-size: 12px; margin: 0 0 8px; }
        .meta { color: #5f7d6d; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #d5e5db; padding: 5px 7px; text-align: left; }
        th { background: #e3f1e8; font-weight: bold; }
        .num { text-align: right; }
        .summary td { border: 0; padding: 3px 0; }
        .summary .label { color: #5f7d6d; }
        .summary .value { font-weight: bold; text-align: right; }
    </style>
</head>
<body>
    <h1>Laporan Pesanan</h1>
    <div class="meta">{{ $site['company_name'] ?? 'AKTIVAEO' }} &middot; {{ $from->format('d M Y') }} s/d {{ $to->format('d M Y') }}</div>

    <table class="summary">
        <tr><td class="label">Nilai pesanan</td><td class="value">{{ rupiah($totalNilai) }}</td></tr>
        <tr><td class="label">Pembayaran terverifikasi</td><td class="value">{{ rupiah($totalMasuk) }}</td></tr>
        <tr><td class="label">Total terbayar pesanan</td><td class="value">{{ rupiah($totalDibayar) }}</td></tr>
        <tr><td class="label">Jumlah pesanan</td><td class="value">{{ $orders->count() }}</td></tr>
    </table>

    <h2>Rincian pesanan</h2>
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Tanggal Event</th>
                <th>Customer</th>
                <th>Paket</th>
                <th>Status</th>
                <th class="num">Total</th>
                <th class="num">Terbayar</th>
                <th class="num">Sisa</th>
            </tr>
        </thead>
        <tbody>
        @forelse($orders as $order)
            <tr>
                <td>{{ $order->kode_pesanan }}</td>
                <td>{{ $order->tanggal_event?->format('Y-m-d') }}</td>
                <td>{{ $order->user?->name }}</td>
                <td>{{ $order->paket?->nama_paket }}</td>
                <td>{{ $order->status_label }}</td>
                <td class="num">{{ rupiah($order->total_harga) }}</td>
                <td class="num">{{ rupiah($order->paid_total) }}</td>
                <td class="num">{{ rupiah($order->remaining) }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Tidak ada pesanan pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
