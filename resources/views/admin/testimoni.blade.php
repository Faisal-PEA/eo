@extends('layouts.admin')

@section('title', 'Testimoni')
@section('eyebrow', 'Katalog')

@section('actions')
    <button class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#addTestimoni">Tambah testimoni</button>
@endsection

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama klien…">
        <button class="btn btn-sm" type="submit">Cari</button>
        <a href="{{ route('admin.testimoni.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama</th><th>Peran</th><th>Rating</th><th>Status</th><th>Isi</th><th></th></tr></thead>
                <tbody>
                @forelse($testimonis as $testimoni)
                    <tr>
                        <td><strong>{{ $testimoni->nama }}</strong></td>
                        <td>{{ $testimoni->peran ?: '-' }}</td>
                        <td style="color:var(--accent);letter-spacing:2px">{{ str_repeat('★', $testimoni->rating) }}<span style="color:var(--line)">{{ str_repeat('☆', 5 - $testimoni->rating) }}</span></td>
                        <td><span class="badge {{ $testimoni->is_active ? 'badge-ok' : 'badge-neutral' }}">{{ $testimoni->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td style="max-width:300px;color:var(--muted);font-size:12.5px">{{ \Illuminate\Support\Str::limit($testimoni->isi, 90) }}</td>
                        <td>
                            <div class="actions">
                                <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editTestimoni{{ $testimoni->id }}">Ubah</button>
                                <form method="POST" action="{{ route('admin.testimoni.destroy', $testimoni->id) }}" onsubmit="return confirm('Pindahkan testimoni ke sampah?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty"><div class="serif">Belum ada testimoni</div>Tambahkan pengalaman klien nyata untuk halaman depan.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $testimonis->links() }}

    <div class="modal fade" id="addTestimoni" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('admin.testimoni.store') }}" enctype="multipart/form-data" style="border-radius:2px">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Tambah testimoni</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">@include('admin.partials.testimoni-form', ['testimoni' => null])</div>
                <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan</button></div>
            </form>
        </div>
    </div>

    @foreach($testimonis as $testimoni)
        <div class="modal fade" id="editTestimoni{{ $testimoni->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('admin.testimoni.update', $testimoni->id) }}" enctype="multipart/form-data" style="border-radius:2px">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Ubah testimoni</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">@include('admin.partials.testimoni-form', ['testimoni' => $testimoni])</div>
                    <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
