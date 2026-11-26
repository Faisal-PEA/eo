@extends('layouts.admin')

@section('title', $pesanan->kode_pesanan)
@section('eyebrow', 'Pesanan · ' . $pesanan->created_at?->format('d M Y'))

@section('actions')
    <a href="{{ route('admin.pesanan.invoice', $pesanan->id) }}" class="btn btn-ghost btn-sm" target="_blank">Invoice</a>
    @if(auth()->user()->canManageOperations())
        <a href="{{ route('admin.pesanan.edit', $pesanan->id) }}" class="btn btn-sm">Ubah pesanan</a>
    @endif
@endsection

@section('content')
    <div class="detail-grid">
        <div class="stack">
            <div class="panel">
                <div class="panel-head">
                    <h2>Rincian acara</h2>
                    <span class="badge {{ $pesanan->status === 'pending' ? 'badge-pending' : ($pesanan->status === 'dp_paid' ? 'badge-dp' : ($pesanan->status === 'cancelled' ? 'badge-danger' : 'badge-ok')) }}">{{ $pesanan->status_label }}</span>
                </div>
                <dl class="kv">
                    <dt>Customer</dt><dd>@if(auth()->user()->isAdmin())<a href="{{ route('admin.users.show', $pesanan->user_id) }}">{{ $pesanan->user?->name }}</a>@else{{ $pesanan->user?->name }}@endif<br><span style="font-size:12px;color:var(--muted)">{{ $pesanan->user?->email }} · {{ $pesanan->user?->telepon }}</span></dd>
                    <dt>Paket</dt><dd>{{ $pesanan->paket?->nama_paket ?? 'Paket dihapus' }} <span style="color:var(--muted)">({{ $pesanan->paket?->kategori }})</span></dd>
                    <dt>Tanggal acara</dt><dd>{{ $pesanan->tanggal_event?->translatedFormat('l, d F Y') }}</dd>
                    <dt>Lokasi</dt><dd>{{ $pesanan->lokasi }}</dd>
                    <dt>Jumlah tamu</dt><dd>{{ number_format($pesanan->jumlah_tamu) }} orang</dd>
                    <dt>Catatan customer</dt><dd>{{ $pesanan->catatan ?: '—' }}</dd>
                    <dt>Catatan admin</dt><dd>{{ $pesanan->admin_note ?: '—' }}</dd>
                </dl>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Add-on</h2></div>
                @if($pesanan->addons->isEmpty())
                    <p style="color:var(--muted);font-size:13.5px;margin:0">Tidak ada add-on.</p>
                @else
                    <table class="table">
                        <thead><tr><th>Add-on</th><th>Kategori</th><th class="num">Subtotal</th></tr></thead>
                        <tbody>
                        @foreach($pesanan->addons as $addon)
                            <tr><td>{{ $addon->nama_addon }}</td><td>{{ $addon->kategori }}</td><td class="num">{{ rupiah($addon->pivot->subtotal) }}</td></tr>
                        @endforeach
                        </tbody>
                    </table>
                @endif
                <div style="display:flex;justify-content:space-between;border-top:1px solid var(--line);margin-top:14px;padding-top:14px">
                    <span class="eyebrow">Total tagihan</span>
                    <span class="money">{{ rupiah($totalBiaya) }}</span>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <h2>Pembayaran</h2>
                    @if(auth()->user()->canManageFinance())
                        <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#manualPay">Catat manual</button>
                    @endif
                </div>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                        @forelse($pesanan->pembayarans->sortByDesc('created_at') as $pay)
                            <tr>
                                <td>{{ $pay->created_at?->format('d M Y H:i') }}</td>
                                <td>{{ strtoupper($pay->jenis) }}</td>
                                <td>{{ $pay->metode }}</td>
                                <td class="num">{{ rupiah($pay->nominal) }}</td>
                                <td>
                                    <span class="badge {{ $pay->status === 'verified' ? 'badge-ok' : ($pay->status === 'rejected' ? 'badge-danger' : 'badge-pending') }}">{{ $pay->status_label }}</span>
                                    @if($pay->catatan_admin)<div style="font-size:11px;color:var(--muted)">{{ $pay->catatan_admin }}</div>@endif
                                </td>
                                <td>
                                    @if(auth()->user()->canManageFinance())
                                        <div class="actions">
                                            @if($pay->bukti_transfer && $pay->bukti_transfer !== 'midtrans_auto' && $pay->bukti_transfer !== 'manual_admin')
                                                <button type="button" class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#buktiModal" data-bukti-src="{{ asset('uploads/bukti/'.$pay->bukti_transfer) }}">Bukti</button>
                                            @endif
                                            @if($pay->status === 'pending')
                                                <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $pay->id) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="verified">
                                                    <button class="btn btn-sm" type="submit" onclick="return confirm('Verifikasi pembayaran ini?')">Verifikasi</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $pay->id) }}">
                                                    @csrf
                                                    <input type="hidden" name="status" value="rejected">
                                                    <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('Tolak pembayaran ini?')">Tolak</button>
                                                </form>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="empty">Belum ada pembayaran.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="grid-3" style="margin-top:18px">
                    <div><div class="eyebrow">Total</div><div class="money">{{ rupiah($totalBiaya) }}</div></div>
                    <div><div class="eyebrow">Terbayar</div><div class="money">{{ rupiah($sudahDibayar) }}</div></div>
                    <div><div class="eyebrow">Sisa</div><div class="money" style="color:var(--danger)">{{ rupiah($sisaTagihan) }}</div></div>
                </div>
                <div class="progress"><span style="width:{{ $totalBiaya > 0 ? min(100, round($sudahDibayar / $totalBiaya * 100)) : 0 }}%"></span></div>
            </div>
        </div>

        <div class="stack">
            <div class="panel">
                <div class="panel-head"><h2>Ubah status</h2></div>
                <form method="POST" action="{{ route('admin.pesanan.updateStatus', $pesanan->id) }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="status">Status baru</label>
                        <select id="status" name="status" class="input" required>
                            @foreach(\App\Models\Pesanan::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected($pesanan->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="note">Catatan (dikirim ke customer)</label>
                        <textarea id="note" name="note" rows="3" placeholder="Contoh: pembayaran DP terverifikasi."></textarea>
                    </div>
                    <button class="btn btn-block" type="submit">Simpan status</button>
                </form>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>Riwayat</h2></div>
                <ul class="timeline">
                    @forelse($pesanan->histories as $history)
                        <li>
                            <div class="when">{{ $history->created_at?->format('d M Y H:i') }} · {{ $history->changedBy?->name ?? 'Sistem' }}</div>
                            <div class="what">{{ $history->from_status ? (\App\Models\Pesanan::STATUSES[$history->from_status] ?? $history->from_status).' → ' : '' }}{{ \App\Models\Pesanan::STATUSES[$history->to_status] ?? $history->to_status }}</div>
                            @if($history->note)<div style="font-size:12.5px;color:var(--muted)">{{ $history->note }}</div>@endif
                        </li>
                    @empty
                        <li><div class="what" style="color:var(--muted)">Belum ada riwayat.</div></li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    @if(auth()->user()->canManageFinance())
        <div class="modal fade" id="manualPay" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('admin.pembayaran.manual') }}" style="border-radius:2px">
                    @csrf
                    <input type="hidden" name="pesanan_id" value="{{ $pesanan->id }}">
                    <div class="modal-header"><h5 class="modal-title">Catat pembayaran manual</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="field">
                            <label for="jenis">Jenis</label>
                            <select id="jenis" name="jenis" class="input" required>
                                <option value="dp">DP</option>
                                <option value="pelunasan">Pelunasan</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="jumlah">Nominal</label>
                            <input id="jumlah" type="number" name="jumlah" min="1" max="{{ (int) $sisaTagihan }}" value="{{ (int) $sisaTagihan }}" required>
                            <div class="help">Sisa tagihan {{ rupiah($sisaTagihan) }}.</div>
                        </div>
                        <div class="field">
                            <label for="metode">Metode</label>
                            <input id="metode" name="metode" placeholder="Transfer BCA / tunai" required>
                        </div>
                        <div class="field">
                            <label for="catatan_admin">Catatan</label>
                            <textarea id="catatan_admin" name="catatan_admin" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan pembayaran</button></div>
                </form>
            </div>
        </div>
    @endif
@endsection
