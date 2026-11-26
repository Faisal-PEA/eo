<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $headline }}</title>
</head>
<body style="font-family: Georgia, 'Times New Roman', serif; background:#f7f3ec; color:#1c1917; padding:32px;">
    <div style="max-width:560px;margin:0 auto;background:#fffdf9;border:1px solid #e7ddcf;padding:36px;">
        <p style="font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:#8a7f72;margin:0 0 12px;">{{ setting('company_name', 'AKTIVAEO') }}</p>
        <h1 style="font-size:26px;line-height:1.2;margin:0 0 18px;font-weight:600;">{{ $headline }}</h1>
        <p style="font-size:15px;line-height:1.7;color:#4a4139;">{{ $body }}</p>
        @if($note)
            <p style="font-size:14px;line-height:1.7;color:#4a4139;border-left:3px solid #b4552d;padding-left:14px;">{{ $note }}</p>
        @endif
        <table style="width:100%;border-collapse:collapse;margin:24px 0;font-size:14px;">
            <tr><td style="padding:8px 0;color:#8a7f72;">Kode</td><td style="text-align:right;">{{ $pesanan->kode_pesanan }}</td></tr>
            <tr><td style="padding:8px 0;color:#8a7f72;">Paket</td><td style="text-align:right;">{{ $pesanan->paket?->nama_paket }}</td></tr>
            <tr><td style="padding:8px 0;color:#8a7f72;">Tanggal acara</td><td style="text-align:right;">{{ $pesanan->tanggal_event?->translatedFormat('d F Y') }}</td></tr>
            <tr><td style="padding:8px 0;color:#8a7f72;">Total</td><td style="text-align:right;">{{ rupiah($pesanan->total_harga) }}</td></tr>
        </table>
        <p style="font-size:13px;color:#8a7f72;margin:24px 0 0;">Email otomatis. Balas email ini bila perlu bantuan.</p>
    </div>
</body>
</html>
