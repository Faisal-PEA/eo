@extends('layouts.app')

@section('title', 'Pesan ' . $paket->nama_paket)

@section('content')
    <section class="section" style="padding-top:48px">
        <div class="container">
            <div class="eyebrow"><a href="{{ route('paket.show', $paket->id) }}">{{ $paket->nama_paket }}</a> / Pesan</div>
            <div class="detail-grid" style="margin-top:20px">
                <form method="POST" action="{{ route('pesanan.store') }}" class="panel">
                    @csrf
                    <input type="hidden" name="paket_id" value="{{ $paket->id }}">
                    <div class="panel-head"><h2>Detail acara</h2></div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="tanggal_event">Tanggal acara</label>
                            <input id="tanggal_event" type="date" name="tanggal_event" min="{{ now()->addDay()->format('Y-m-d') }}" value="{{ old('tanggal_event') }}" required>
                        </div>
                        <div class="field">
                            <label for="jumlah_tamu">Jumlah tamu</label>
                            <input id="jumlah_tamu" type="number" name="jumlah_tamu" min="1" value="{{ old('jumlah_tamu') }}" required>
                        </div>
                        <div class="field full">
                            <label for="lokasi">Lokasi acara</label>
                            <input id="lokasi" name="lokasi" value="{{ old('lokasi') }}" placeholder="Nama venue dan kota" required>
                        </div>
                        <div class="field full">
                            <label for="catatan">Catatan untuk tim kami</label>
                            <textarea id="catatan" name="catatan" rows="3" placeholder="Kebutuhan khusus, susunan acara, atau pertanyaan.">{{ old('catatan') }}</textarea>
                        </div>
                    </div>

                    <div class="field">
                        <label>Add-on</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px 18px">
                            @forelse($addons as $addon)
                                <label class="check">
                                    <input type="checkbox" name="addons[]" value="{{ $addon->id }}" data-harga="{{ (float) $addon->harga }}" class="addonCheck" @checked(in_array($addon->id, old('addons', [])))>
                                    <span>{{ $addon->nama_addon }} <span style="color:var(--muted)">· {{ rupiah($addon->harga) }}</span></span>
                                </label>
                            @empty
                                <p style="color:var(--muted);font-size:13.5px">Tidak ada add-on.</p>
                            @endforelse
                        </div>
                    </div>

                    <button class="btn btn-accent" type="submit">Buat pesanan</button>
                </form>

                <aside class="stack">
                    <div class="panel">
                        <div class="eyebrow">Ringkasan</div>
                        <h3 style="font-size:22px;margin:6px 0 12px">{{ $paket->nama_paket }}</h3>
                        <dl class="kv" style="grid-template-columns:1fr auto">
                            <dt>Harga paket</dt><dd class="num">{{ rupiah($paket->harga) }}</dd>
                            <dt>Add-on</dt><dd class="num" id="addonTotal">{{ rupiah(0) }}</dd>
                            <dt>Total</dt><dd class="num money" id="grandTotal">{{ rupiah($paket->harga) }}</dd>
                            <dt>DP {{ (int) $dpPercent }}%</dt><dd class="num" id="dpTotal">{{ rupiah($paket->harga * $dpPercent / 100) }}</dd>
                        </dl>
                        <div class="help" style="margin-top:14px">DP dikonfirmasi setelah pembayaran diverifikasi admin. Sisa tagihan dibayar sebelum hari acara.</div>
                    </div>
                    <div class="panel" style="background:var(--sand);border-color:var(--sand-deep)">
                        <div class="eyebrow">Butuh diskusi?</div>
                        <p style="font-size:13px;margin:8px 0 0">{{ $site['phone'] ?? '' }}<br>{{ $site['email'] ?? '' }}</p>
                    </div>
                </aside>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const hargaPaket = {{ (float) $paket->harga }};
    const dpPercent = {{ (float) $dpPercent }};
    const fmt = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
    function recalc() {
        let addon = 0;
        document.querySelectorAll('.addonCheck:checked').forEach(c => addon += parseFloat(c.dataset.harga || 0));
        const total = hargaPaket + addon;
        document.getElementById('addonTotal').textContent = fmt(addon);
        document.getElementById('grandTotal').textContent = fmt(total);
        document.getElementById('dpTotal').textContent = fmt(total * dpPercent / 100);
    }
    document.querySelectorAll('.addonCheck').forEach(c => c.addEventListener('change', recalc));
    recalc();
</script>
@endpush
