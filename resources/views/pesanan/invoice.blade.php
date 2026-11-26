<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $pesanan->kode_pesanan }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600&family=Instrument+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="{{ asset('css/theme.css') }}?v=10" rel="stylesheet">
    <style>
        body { background: #fff; }
        .invoice { width: min(820px, 100%); margin: 40px auto; padding: 0 24px; }
        .invoice-head { display: flex; justify-content: space-between; gap: 20px; border-bottom: 2px solid var(--ink); padding-bottom: 18px; }
        .invoice-head .brand { font-family: var(--serif); font-size: 34px; }
        .invoice-meta { text-align: right; font-size: 13px; color: var(--muted); }
        .invoice-meta strong { color: var(--ink); font-family: var(--serif); font-size: 22px; display: block; }
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin: 28px 0; font-size: 13.5px; }
        .cols h3 { font-size: 11px; letter-spacing: .12em; text-transform: uppercase; font-family: var(--sans); color: var(--muted); margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
        th { text-align: left; font-size: 10.5px; letter-spacing: .1em; text-transform: uppercase; color: var(--muted); padding: 8px 0; border-bottom: 1px solid var(--line); }
        td { padding: 10px 0; border-bottom: 1px solid var(--line); }
        .num { text-align: right; }
        .total { display: flex; justify-content: flex-end; gap: 40px; margin-top: 18px; font-size: 14px; }
        .total strong { font-family: var(--serif); font-size: 24px; }
        .foot { margin-top: 50px; border-top: 1px solid var(--line); padding-top: 14px; font-size: 11.5px; color: var(--muted); }
        @media print { .no-print { display: none; } .invoice { margin: 0; } }
        @media (max-width: 600px) { .cols { grid-template-columns: 1fr; gap: 18px; } }
    </style>
</head>
<body>
<div class="invoice">
    <div class="no-print" style="margin-bottom:18px;display:flex;gap:10px;flex-wrap:wrap">
        <button class="btn btn-sm" onclick="window.print()">Cetak / simpan PDF</button>
        <a class="btn btn-ghost btn-sm" href="{{ route('pesanan.show', $pesanan->id) }}">Kembali ke pesanan</a>
    </div>
    <div class="invoice-head">
        <div>
            <div class="brand">{{ $site['company_name'] ?? 'AKTIVAEO' }}.</div>
            <div style="font-size:12.5px;color:var(--muted);margin-top:6px">{{ $site['address'] ?? '' }}<br>{{ $site['phone'] ?? '' }} · {{ $site['email'] ?? '' }}</div>
        </div>
        <div class="invoice-meta">
            <strong>Invoice</strong>
            {{ $pesanan->kode_pesanan }}<br>
            {{ $pesanan->created_at?->format('d F Y') }}
        </div>
    </div>

    <div class="cols">
        <div>
            <h3>Ditagihkan kepada</h3>
            <strong>{{ $pesanan->user?->name }}</strong><br>
            {{ $pesanan->user?->email }}<br>
            {{ $pesanan->user?->telepon }}
        </div>
        <div>
            <h3>Detail acara</h3>
            {{ $pesanan->tanggal_event?->translatedFormat('l, d F Y') }}<br>
            {{ $pesanan->lokasi }}<br>
            {{ number_format($pesanan->jumlah_tamu) }} tamu
        </div>
    </div>

    <table>
        <thead><tr><th>Item</th><th class="num">Jumlah</th></tr></thead>
        <tbody>
        <tr><td>{{ $pesanan->paket?->nama_paket ?? 'Paket acara' }}</td><td class="num">{{ rupiah($pesanan->paket?->harga ?? 0) }}</td></tr>
        @foreach($pesanan->addons as $addon)
            <tr><td>{{ $addon->nama_addon }}</td><td class="num">{{ rupiah($addon->pivot->subtotal) }}</td></tr>
        @endforeach
        </tbody>
    </table>

    <div class="total">
        <div>Total</div>
        <strong>{{ rupiah($pesanan->total_harga) }}</strong>
    </div>
    <div class="total" style="margin-top:6px;font-size:12.5px;color:var(--muted)">
        <div>Terbayar</div><div>{{ rupiah($pesanan->paid_total) }}</div>
    </div>
    <div class="total" style="margin-top:2px;font-size:12.5px;color:var(--muted)">
        <div>Sisa</div><div>{{ rupiah($pesanan->remaining) }}</div>
    </div>

    <div class="foot">
        Pembayaran ke rekening:<br>
        <span style="white-space:pre-line">{{ $site['bank_accounts'] ?? '' }}</span><br><br>
        Status pesanan: {{ $pesanan->status_label }}. Terima kasih telah mempercayakan acara Anda kepada {{ $site['company_name'] ?? 'AKTIVAEO' }}.
    </div>
</div>
</body>
</html>
