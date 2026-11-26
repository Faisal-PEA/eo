@extends('layouts.app')

@section('title', $pesanan->kode_pesanan)

@push('head')
    @if(config('services.midtrans.client_key'))
        <script src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
    @endif
@endpush

@section('content')
    <section class="section" style="padding-top:48px">
        <div class="container">
            <div style="display:flex;justify-content:space-between;gap:16px;flex-wrap:wrap;align-items:flex-end">
                <div>
                    <div class="eyebrow"><a href="{{ route('dashboard') }}">Pesanan saya</a> / {{ $pesanan->kode_pesanan }}</div>
                    <h1 style="font-size:clamp(30px,4.2vw,48px);margin:10px 0 6px">{{ $pesanan->paket?->nama_paket ?? 'Paket acara' }}</h1>
                    <div style="color:var(--muted);font-size:14px">{{ $pesanan->tanggal_event?->translatedFormat('l, d F Y') }} · {{ $pesanan->lokasi }}</div>
                </div>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                    <a href="{{ route('pesanan.invoice', $pesanan->id) }}" class="btn btn-ghost btn-sm">Unduh invoice</a>
                    <span class="badge {{ $pesanan->status === 'pending' ? 'badge-pending' : ($pesanan->status === 'dp_paid' ? 'badge-dp' : ($pesanan->status === 'cancelled' ? 'badge-danger' : 'badge-ok')) }}" style="font-size:12px;padding:7px 12px">{{ $pesanan->status_label }}</span>
                </div>
            </div>

            <div class="detail-grid" style="margin-top:26px">
                <div class="stack">
                    <div class="panel">
                        <div class="panel-head"><h2>Ringkasan biaya</h2></div>
                        <div class="grid-3">
                            <div><div class="eyebrow">Total</div><div class="money">{{ rupiah($pesanan->total_harga) }}</div></div>
                            <div><div class="eyebrow">Terbayar</div><div class="money">{{ rupiah($pesanan->paid_total) }}</div></div>
                            <div><div class="eyebrow">Sisa</div><div class="money">{{ rupiah($pesanan->remaining) }}</div></div>
                        </div>
                        <div class="progress"><span style="width:{{ $pesanan->total_harga > 0 ? min(100, round($pesanan->paid_total / $pesanan->total_harga * 100)) : 0 }}%"></span></div>

                        <dl class="kv" style="margin-top:20px">
                            <dt>Paket</dt><dd>{{ $pesanan->paket?->nama_paket }} · {{ rupiah($pesanan->paket?->harga ?? 0) }}</dd>
                            @foreach($pesanan->addons as $addon)
                                <dt>Add-on</dt><dd>{{ $addon->nama_addon }} · {{ rupiah($addon->pivot->subtotal) }}</dd>
                            @endforeach
                            <dt>Jumlah tamu</dt><dd>{{ number_format($pesanan->jumlah_tamu) }}</dd>
                            <dt>Catatan</dt><dd>{{ $pesanan->catatan ?: '—' }}</dd>
                        </dl>
                    </div>

                    @if(in_array($pesanan->status, ['pending', 'dp_paid']) && $pesanan->remaining > 0)
                        <div class="panel">
                            <div class="panel-head"><h2>Pilih metode pembayaran</h2></div>
                            <div class="pay-methods" role="tablist" aria-label="Metode pembayaran">
                                <button type="button" class="pay-option active" role="tab" aria-selected="true" aria-controls="panel-manual" data-pay-method="manual">
                                    <span class="pay-option-title">Transfer manual</span>
                                    <span class="pay-option-desc">Transfer ke rekening, lalu unggah bukti transfer.</span>
                                </button>
                                <button type="button" class="pay-option" role="tab" aria-selected="false" aria-controls="panel-midtrans" data-pay-method="midtrans" @disabled(! config('services.midtrans.client_key'))>
                                    <span class="pay-option-title">Midtrans</span>
                                    <span class="pay-option-desc">Kartu, QRIS, atau e-wallet — status otomatis terverifikasi.</span>
                                </button>
                            </div>
                            @if(! config('services.midtrans.client_key'))
                                <div class="help">Midtrans belum aktif. Isi kunci Server Key dan Client Key di pengaturan.</div>
                            @endif
                        </div>

                        <div class="panel" id="panel-manual" role="tabpanel">
                            <div class="panel-head"><h2>Transfer manual</h2></div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px">
                                <div>
                                    <div class="eyebrow">Rekening tujuan</div>
                                    <p style="white-space:pre-line;font-size:13.5px;margin-top:8px">{{ $site['bank_accounts'] ?? '' }}</p>
                                    <div class="eyebrow" style="margin-top:16px">Nominal</div>
                                    <p style="font-size:13.5px;margin-top:6px">
                                        DP {{ rupiah($pesanan->dp_amount) }}<br>
                                        Pelunasan {{ rupiah($pesanan->remaining) }}
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('pembayaran.store') }}" enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="pesanan_id" value="{{ $pesanan->id }}">
                                    <div class="field">
                                        <label for="tipe_pembayaran">Jenis</label>
                                        <select id="tipe_pembayaran" name="tipe_pembayaran" required>
                                            @if($pesanan->paid_total <= 0)<option value="dp">DP {{ rupiah($pesanan->dp_amount) }}</option>@endif
                                            <option value="pelunasan">Pelunasan {{ rupiah($pesanan->remaining) }}</option>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="metode">Bank pengirim</label>
                                        <select id="metode" name="metode" required>
                                            @foreach(['BCA','BRI','BNI','Mandiri','CIMB','Permata','Lainnya'] as $bank)
                                                <option value="{{ $bank }}">{{ $bank }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="bukti_transfer">Bukti transfer</label>
                                        <input id="bukti_transfer" type="file" name="bukti_transfer" accept="image/*" required>
                                    </div>
                                    <button class="btn btn-block" type="submit">Unggah bukti</button>
                                </form>
                            </div>
                        </div>

                        <div class="panel" id="panel-midtrans" role="tabpanel" hidden>
                            <div class="panel-head"><h2>Bayar dengan Midtrans</h2></div>
                            <p style="font-size:13.5px;color:var(--muted);margin-top:0">Pembayaran diproses oleh Midtrans. Status diperbarui otomatis setelah transaksi berhasil.</p>
                            <div style="display:flex;gap:8px;flex-wrap:wrap">
                                @if($pesanan->paid_total <= 0)
                                    <button class="btn btn-accent" type="button" onclick="payMidtrans('dp')">Bayar DP {{ rupiah($pesanan->dp_amount) }}</button>
                                @endif
                                <button class="btn" type="button" onclick="payMidtrans('pelunasan')">Bayar sisa {{ rupiah($pesanan->remaining) }}</button>
                            </div>
                        </div>
                    @endif

                    <div class="panel">
                        <div class="panel-head"><h2>Riwayat pembayaran</h2></div>
                        <table class="table">
                            <thead><tr><th>Tanggal</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Status</th></tr></thead>
                            <tbody>
                            @forelse($pesanan->pembayarans->sortByDesc('created_at') as $pay)
                                <tr>
                                    <td style="font-size:12.5px">{{ $pay->created_at?->format('d M Y') }}</td>
                                    <td>{{ strtoupper($pay->jenis) }}</td>
                                    <td>{{ $pay->metode }}</td>
                                    <td class="num">{{ rupiah($pay->nominal) }}</td>
                                    <td>
                                        <span class="badge {{ $pay->status === 'verified' ? 'badge-ok' : ($pay->status === 'rejected' ? 'badge-danger' : 'badge-pending') }}">{{ $pay->status_label }}</span>
                                        @if($pay->catatan_admin)<div style="font-size:11px;color:var(--muted)">{{ $pay->catatan_admin }}</div>@endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="color:var(--muted)">Belum ada pembayaran.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="stack">
                    <div class="panel">
                        <div class="panel-head"><h2>Status</h2></div>
                        <ul class="timeline">
                            @forelse($pesanan->histories as $history)
                                <li>
                                    <div class="when">{{ $history->created_at?->format('d M Y H:i') }}</div>
                                    <div class="what">{{ \App\Models\Pesanan::STATUSES[$history->to_status] ?? $history->to_status }}</div>
                                    @if($history->note)<div style="font-size:12.5px;color:var(--muted)">{{ $history->note }}</div>@endif
                                </li>
                            @empty
                                <li><div class="what">Pesanan dibuat.</div></li>
                            @endforelse
                        </ul>
                    </div>

                    <div class="panel">
                        <div class="panel-head"><h2>Tindakan</h2></div>
                        <div style="display:flex;flex-direction:column;gap:8px">
                            @if($pesanan->status === 'pending')
                                <a href="{{ route('pesanan.edit', $pesanan->id) }}" class="btn btn-ghost btn-block">Ubah detail</a>
                            @endif
                            @if(in_array($pesanan->status, ['pending','dp_paid']) && $pesanan->paid_total <= 0)
                                <form method="POST" action="{{ route('pesanan.destroy', $pesanan->id) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-block" type="submit" style="color:var(--danger)">Batalkan pesanan</button>
                                </form>
                            @endif
                            <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-block">Kembali</a>
                        </div>
                    </div>

                    <div class="panel" style="background:var(--sand);border-color:var(--sand-deep)">
                        <div class="eyebrow">Bantuan</div>
                        <p style="font-size:13px;margin:8px 0 0">{{ $site['phone'] ?? '' }}<br>{{ $site['email'] ?? '' }}</p>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const pesananId = {{ $pesanan->id }};
    const payOptions = document.querySelectorAll('[data-pay-method]');

    payOptions.forEach(function (button) {
        button.addEventListener('click', function () {
            payOptions.forEach(function (other) {
                const active = other === button;
                other.classList.toggle('active', active);
                other.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            const manual = button.dataset.payMethod === 'manual';
            document.getElementById('panel-manual').hidden = !manual;
            document.getElementById('panel-midtrans').hidden = manual;
        });
    });

    async function payMidtrans(tipe) {
        if (typeof snap === 'undefined') {
            alert('Layanan pembayaran online belum tersedia.');
            return;
        }
        try {
            const res = await fetch(`/midtrans/token/${pesananId}`, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                body: JSON.stringify({tipe})
            });
            const data = await res.json();
            if (!res.ok) { alert(data.message || 'Gagal membuat transaksi.'); return; }

            snap.pay(data.snap_token, {
                onSuccess: async function (result) {
                    await fetch(`/midtrans/finish/${pesananId}`, {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                        body: JSON.stringify({order_id: result.order_id})
                    });
                    window.location.reload();
                },
                onPending: function () { alert('Pembayaran menunggu penyelesaian. Status akan diperbarui otomatis.'); },
                onError: function () { alert('Pembayaran gagal. Silakan coba lagi.'); },
                onClose: function () { /* customer menutup popup */ }
            });
        } catch (e) {
            alert('Tidak dapat menghubungi layanan pembayaran.');
        }
    }
</script>
@endpush
