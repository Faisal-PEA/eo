@extends('layouts.admin')

@section('title', 'Add-on')
@section('eyebrow', 'Katalog')

@section('actions')
    <button class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#addAddon">Tambah add-on</button>
@endsection

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari add-on…">
        <button class="btn btn-sm" type="submit">Cari</button>
        <a href="{{ route('admin.addon.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Nama</th><th>Kategori</th><th class="num">Harga</th><th>Status</th><th>Deskripsi</th><th></th></tr></thead>
                <tbody>
                @forelse($addons as $addon)
                    <tr>
                        <td><strong>{{ $addon->nama_addon }}</strong></td>
                        <td>{{ $addon->kategori }}</td>
                        <td class="num">{{ rupiah($addon->harga) }}</td>
                        <td><span class="badge {{ $addon->is_active ? 'badge-ok' : 'badge-neutral' }}">{{ $addon->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td style="max-width:280px;color:var(--muted);font-size:12.5px">{{ \Illuminate\Support\Str::limit($addon->deskripsi, 80) }}</td>
                        <td>
                            <div class="actions">
                                <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editAddon{{ $addon->id }}">Ubah</button>
                                <form method="POST" action="{{ route('admin.addon.destroy', $addon->id) }}" onsubmit="return confirm('Pindahkan add-on ke sampah?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty"><div class="serif">Belum ada add-on</div>Tambahkan layanan tambahan.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $addons->links() }}

    <div class="modal fade" id="addAddon" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('admin.addon.store') }}" style="border-radius:2px">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Tambah add-on</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">@include('admin.partials.addon-form', ['addon' => null])</div>
                <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan</button></div>
            </form>
        </div>
    </div>

    @foreach($addons as $addon)
        <div class="modal fade" id="editAddon{{ $addon->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('admin.addon.update', $addon->id) }}" style="border-radius:2px">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Ubah add-on</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">@include('admin.partials.addon-form', ['addon' => $addon])</div>
                    <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
