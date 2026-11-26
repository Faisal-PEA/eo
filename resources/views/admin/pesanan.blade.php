@extends('layouts.admin')

@section('title', 'Pesanan')
@section('eyebrow', 'Operasional')

@section('actions')
    <a href="{{ route('admin.pesanan.export', request()->query()) }}" class="btn btn-ghost btn-sm">Ekspor CSV</a>
@endsection

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari kode, customer, lokasi…">
        <select name="status">
            <option value="all">Semua status</option>
            @foreach(\App\Models\Pesanan::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="payment">
            <option value="all">Semua pembayaran</option>
            <option value="lunas" @selected(request('payment') === 'lunas')>Lunas</option>
            <option value="sebagian" @selected(request('payment') === 'sebagian')>Sebagian</option>
            <option value="belum" @selected(request('payment') === 'belum')>Belum bayar</option>
        </select>
        <select name="paket_id">
            <option value="">Semua paket</option>
            @foreach($pakets as $paket)
                <option value="{{ $paket->id }}" @selected((string) request('paket_id') === (string) $paket->id)>{{ $paket->nama_paket }}</option>
            @endforeach
        </select>
        <input class="input" type="date" name="date_from" value="{{ request('date_from') }}">
        <input class="input" type="date" name="date_to" value="{{ request('date_to') }}">
        <button class="btn btn-sm" type="submit">Terapkan</button>
        <a href="{{ route('admin.pesanan.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    @if(auth()->user()->canManageOperations())
        <form method="POST" action="{{ route('admin.pesanan.bulkStatus') }}" id="bulkForm" class="toolbar" style="background:var(--surface);border:1px solid var(--line);padding:12px">
            @csrf
            <strong style="font-size:13px">Aksi massal</strong>
            <select id="bulkStatus" name="status" required>
                <option value="">Pilih status…</option>
                @foreach(\App\Models\Pesanan::STATUSES as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
            <input class="input grow" name="note" placeholder="Catatan perubahan (opsional)">
            <span class="help" style="margin:0">Langsung diterapkan saat status dipilih.</span>
        </form>
    @endif

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th style="width:34px">@if(auth()->user()->canManageOperations())<input type="checkbox" id="checkAll" aria-label="Pilih semua">@endif</th>
                    <th>Kode</th>
                    <th>Customer</th>
                    <th>Acara</th>
                    <th>Paket</th>
                    <th class="num">Total</th>
                    <th class="num">Terbayar</th>
                    <th>Status</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse($pesanans as $p)
                    <tr>
                        <td>@if(auth()->user()->canManageOperations())<input type="checkbox" name="ids[]" value="{{ $p->id }}" form="bulkForm" class="rowCheck">@endif</td>
                        <td>
                            <a href="{{ route('admin.pesanan.detail', $p->id) }}" style="font-weight:600">{{ $p->kode_pesanan }}</a>
                            <div style="font-size:11px;color:var(--muted)">{{ $p->created_at?->format('d M Y') }}</div>
                        </td>
                        <td>
                            {{ $p->user?->name ?? '—' }}
                            <div style="font-size:11px;color:var(--muted)">{{ $p->user?->email }}</div>
                        </td>
                        <td>
                            {{ $p->tanggal_event?->format('d M Y') }}
                            <div style="font-size:11px;color:var(--muted)">{{ $p->lokasi }}</div>
                        </td>
                        <td>{{ $p->paket?->nama_paket ?? 'Paket dihapus' }}</td>
                        <td class="num">{{ rupiah($p->total_harga) }}</td>
                        <td class="num">
                            {{ rupiah($p->paid_total) }}
                            @if($p->remaining > 0)
                                <div style="font-size:11px;color:var(--danger)">Sisa {{ rupiah($p->remaining) }}</div>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $p->status === 'pending' ? 'badge-pending' : ($p->status === 'dp_paid' ? 'badge-dp' : ($p->status === 'cancelled' ? 'badge-danger' : 'badge-ok')) }}">{{ $p->status_label }}</span>
                            <div style="font-size:11px;color:var(--muted);margin-top:3px">{{ $p->payment_status }}</div>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.pesanan.detail', $p->id) }}" class="btn btn-ghost btn-sm">Detail</a>
                                @if(auth()->user()->canManageOperations())
                                    <a href="{{ route('admin.pesanan.edit', $p->id) }}" class="btn btn-ghost btn-sm">Ubah</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9"><div class="empty"><div class="serif">Belum ada pesanan</div>Coba ubah filter atau tunggu pesanan masuk.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $pesanans->links() }}

    @push('scripts')
    <script>
        const all = document.getElementById('checkAll');
        all?.addEventListener('change', () => document.querySelectorAll('.rowCheck').forEach(c => c.checked = all.checked));

        document.getElementById('bulkStatus')?.addEventListener('change', function () {
            if (! this.value) return;
            if (document.querySelectorAll('.rowCheck:checked').length === 0) {
                alert('Pilih minimal satu pesanan terlebih dahulu.');
                this.value = '';
                return;
            }
            document.getElementById('bulkForm').submit();
        });
    </script>
    @endpush
@endsection
