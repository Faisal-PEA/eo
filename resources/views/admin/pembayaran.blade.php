@extends('layouts.admin')

@section('title', 'Pembayaran')
@section('eyebrow', 'Keuangan')

@section('actions')
    <a href="{{ route('admin.pembayaran.export', request()->query()) }}" class="btn btn-ghost btn-sm">Ekspor CSV</a>
    <button class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#manualPay">Catat manual</button>
@endsection

@section('content')
    <div class="stat-grid" style="grid-template-columns:repeat(3,1fr)">
        <div class="stat"><div class="k">Menunggu</div><div class="v" style="font-size:24px">{{ rupiah($totals['pending']) }}</div></div>
        <div class="stat"><div class="k">Terverifikasi</div><div class="v" style="font-size:24px">{{ rupiah($totals['verified']) }}</div></div>
        <div class="stat"><div class="k">Ditolak</div><div class="v" style="font-size:24px">{{ rupiah($totals['rejected']) }}</div></div>
    </div>

    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari kode, customer, metode, order ID…">
        <select name="status">
            <option value="all">Semua status</option>
            <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
            <option value="verified" @selected(request('status') === 'verified')>Terverifikasi</option>
            <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
        </select>
        <input class="input" type="date" name="date_from" value="{{ request('date_from') }}">
        <input class="input" type="date" name="date_to" value="{{ request('date_to') }}">
        <button class="btn btn-sm" type="submit">Filter</button>
        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Tanggal</th><th>Pesanan</th><th>Customer</th><th>Jenis</th><th>Metode</th><th class="num">Nominal</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($pembayarans as $pay)
                    <tr>
                        <td style="font-size:12.5px">{{ $pay->created_at?->format('d M Y H:i') }}</td>
                        <td><a href="{{ route('admin.pesanan.detail', $pay->pesanan_id) }}">{{ $pay->pesanan?->kode_pesanan }}</a></td>
                        <td>{{ $pay->pesanan?->user?->name }}</td>
                        <td>{{ strtoupper($pay->jenis) }}</td>
                        <td>{{ $pay->metode }}</td>
                        <td class="num">{{ rupiah($pay->nominal) }}</td>
                        <td>
                            <span class="badge {{ $pay->status === 'verified' ? 'badge-ok' : ($pay->status === 'rejected' ? 'badge-danger' : 'badge-pending') }}">{{ $pay->status_label }}</span>
                            @if($pay->catatan_admin)<div style="font-size:11px;color:var(--muted);max-width:180px">{{ $pay->catatan_admin }}</div>@endif
                        </td>
                        <td>
                            <div class="actions">
                                @if($pay->bukti_transfer && ! in_array($pay->bukti_transfer, ['midtrans_auto','manual_admin']))
                                    <button type="button" class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#buktiModal" data-bukti-src="{{ asset('uploads/bukti/'.$pay->bukti_transfer) }}">Bukti</button>
                                @endif
                                @if($pay->status === 'pending')
                                    <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $pay->id) }}">
                                        @csrf <input type="hidden" name="status" value="verified">
                                        <button class="btn btn-sm" type="submit" onclick="return confirm('Verifikasi pembayaran ini?')">Verifikasi</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $pay->id) }}">
                                        @csrf <input type="hidden" name="status" value="rejected">
                                        <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('Tolak pembayaran ini?')">Tolak</button>
                                    </form>
                                @elseif($pay->status === 'verified')
                                    <form method="POST" action="{{ route('admin.pembayaran.void', $pay->id) }}">
                                        @csrf
                                        <input type="hidden" name="catatan_admin" value="Dibatalkan dari daftar pembayaran.">
                                        <button class="btn btn-ghost btn-sm" type="submit" onclick="return confirm('Batalkan verifikasi pembayaran ini?')">Void</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8"><div class="empty"><div class="serif">Tidak ada pembayaran</div>Coba ubah filter.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $pembayarans->links() }}

    <div class="modal fade" id="manualPay" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('admin.pembayaran.manual') }}" style="border-radius:2px">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Catat pembayaran manual</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    <div class="field"><label for="pesanan_id">ID Pesanan</label><input id="pesanan_id" type="number" name="pesanan_id" required><div class="help">Buka detail pesanan untuk melihat ID di URL.</div></div>
                    <div class="field"><label for="jenis">Jenis</label><select id="jenis" name="jenis" required><option value="dp">DP</option><option value="pelunasan">Pelunasan</option></select></div>
                    <div class="field"><label for="jumlah">Nominal</label><input id="jumlah" type="number" name="jumlah" min="1" required></div>
                    <div class="field"><label for="metode">Metode</label><input id="metode" name="metode" placeholder="Transfer BCA / tunai" required></div>
                    <div class="field"><label for="catatan_admin">Catatan</label><textarea id="catatan_admin" name="catatan_admin" rows="2"></textarea></div>
                </div>
                <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan</button></div>
            </form>
        </div>
    </div>
@endsection
