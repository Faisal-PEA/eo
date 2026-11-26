<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Pembayaran Terverifikasi</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #143d2e; }
        h1 { font-size: 17px; margin: 0 0 4px; }
        .meta { color: #5f7d6d; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d5e5db; padding: 5px 7px; text-align: left; }
        th { background: #e3f1e8; font-weight: bold; }
        .num { text-align: right; }
        .total { font-weight: bold; }
    </style>
</head>
<body>
    <h1>Pembayaran Terverifikasi</h1>
    <div class="meta">{{ $site['company_name'] ?? 'AKTIVAEO' }} &middot; {{ $from->format('d M Y') }} s/d {{ $to->format('d M Y') }}</div>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Kode Pesanan</th>
                <th>Customer</th>
                <th>Paket</th>
                <th>Jenis</th>
                <th>Metode</th>
                <th class="num">Nominal</th>
                <th>Order ID</th>
            </tr>
        </thead>
        <tbody>
        @forelse($payments as $payment)
            <tr>
                <td>{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                <td>{{ $payment->pesanan?->kode_pesanan }}</td>
                <td>{{ $payment->pesanan?->user?->name }}</td>
                <td>{{ $payment->pesanan?->paket?->nama_paket }}</td>
                <td>{{ strtoupper($payment->jenis) }}</td>
                <td>{{ $payment->metode }}</td>
                <td class="num">{{ rupiah($payment->nominal) }}</td>
                <td>{{ $payment->order_id ?: '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="8">Tidak ada pembayaran pada periode ini.</td></tr>
        @endforelse
        </tbody>
        <tfoot>
            <tr><td colspan="6" class="total">Total</td><td class="num total">{{ rupiah($total) }}</td><td></td></tr>
        </tfoot>
    </table>
</body>
</html>
