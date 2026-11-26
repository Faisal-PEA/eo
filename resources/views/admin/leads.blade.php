@extends('layouts.admin')

@section('title', 'Lead / Calon Klien')
@section('eyebrow', 'CRM')

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama, email, atau WhatsApp…">
        <select class="input" name="status">
            <option value="all">Semua status</option>
            @foreach(\App\Models\Lead::STATUSES as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm" type="submit">Cari</button>
        <a href="{{ route('admin.leads.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama</th><th>Kontak</th><th>Rencana acara</th><th>Status</th><th>Pesan</th><th></th></tr></thead>
                <tbody>
                @forelse($leads as $lead)
                    <tr>
                        <td><strong>{{ $lead->nama }}</strong><br><span style="font-size:11.5px;color:var(--muted)">{{ $lead->created_at?->diffForHumans() }}</span></td>
                        <td>{{ $lead->email }}<br><span style="font-size:12px;color:var(--muted)">{{ $lead->telepon }}</span></td>
                        <td>{{ $lead->jenis_acara ?: '-' }}<br><span style="font-size:12px;color:var(--muted)">{{ $lead->tanggal_acara?->translatedFormat('d F Y') ?: 'Tanggal belum ditentukan' }}</span></td>
                        <td><span class="badge {{ $lead->status === 'konversi' ? 'badge-ok' : ($lead->status === 'ditutup' ? 'badge-danger' : 'badge-pending') }}">{{ $lead->status_label }}</span></td>
                        <td style="max-width:280px;color:var(--muted);font-size:12.5px">{{ \Illuminate\Support\Str::limit($lead->pesan, 90) }}</td>
                        <td>
                            <div class="actions">
                                <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#lead{{ $lead->id }}">Lihat</button>
                                <form method="POST" action="{{ route('admin.leads.destroy', $lead->id) }}" onsubmit="return confirm('Pindahkan lead ke sampah?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty"><div class="serif">Belum ada lead</div>Form kontak publik akan muncul di sini.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $leads->links() }}

    @foreach($leads as $lead)
        <div class="modal fade" id="lead{{ $lead->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content" style="border-radius:2px">
                    <div class="modal-header"><h5 class="modal-title">Lead — {{ $lead->nama }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <div class="grid-2" style="gap:18px">
                            <div>
                                <div class="eyebrow">Kontak</div>
                                <p style="font-size:14px;line-height:1.7">{{ $lead->email }}<br>{{ $lead->telepon }}</p>
                            </div>
                            <div>
                                <div class="eyebrow">Rencana</div>
                                <p style="font-size:14px;line-height:1.7">{{ $lead->jenis_acara ?: 'Jenis acara belum diisi' }}<br>{{ $lead->tanggal_acara?->translatedFormat('l, d F Y') ?: 'Tanggal belum ditentukan' }}<br>{{ $lead->anggaran ?: 'Anggaran belum diisi' }}</p>
                            </div>
                        </div>
                        <div class="eyebrow" style="margin-top:16px">Pesan</div>
                        <p style="font-size:14px;line-height:1.7;white-space:pre-line">{{ $lead->pesan }}</p>
                        <form method="POST" action="{{ route('admin.leads.update', $lead->id) }}" style="margin-top:20px">
                            @csrf @method('PUT')
                            <div class="field">
                                <label for="status{{ $lead->id }}">Status tindak lanjut</label>
                                <select id="status{{ $lead->id }}" name="status" class="input">
                                    @foreach(\App\Models\Lead::STATUSES as $value => $label)
                                        <option value="{{ $value }}" @selected($lead->status === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="btn btn-sm" type="submit">Simpan status</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
@endsection
