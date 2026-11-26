@extends('layouts.admin')

@section('title', 'Paket')
@section('eyebrow', 'Katalog')

@section('actions')
    <button class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#addPaket">Tambah paket</button>
@endsection

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama paket…">
        <button class="btn btn-sm" type="submit">Cari</button>
        <a href="{{ route('admin.paket.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="panel" style="padding:0">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Paket</th><th>Kategori</th><th class="num">Harga</th><th>Urutan</th><th>Status</th><th></th></tr></thead>
                <tbody>
                @forelse($pakets as $paket)
                    <tr>
                        <td>
                            <div style="display:flex;gap:12px;align-items:center">
                                @if($paket->gambar)
                                    <img src="{{ $paket->gambar }}" alt="" style="width:56px;height:42px;object-fit:cover;border:1px solid var(--line)">
                                @endif
                                <div>
                                    <strong>{{ $paket->nama_paket }}</strong>
                                    <div style="font-size:11px;color:var(--muted)">{{ $paket->slug }}</div>
                                </div>
                            </div>
                        </td>
                        <td>{{ $paket->kategori }}</td>
                        <td class="num">{{ rupiah($paket->harga) }}</td>
                        <td>{{ $paket->urutan }}</td>
                        <td><span class="badge {{ $paket->is_active ? 'badge-ok' : 'badge-neutral' }}">{{ $paket->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('paket.show', $paket->id) }}" class="btn btn-ghost btn-sm" target="_blank">Lihat</a>
                                <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#edit{{ $paket->id }}">Ubah</button>
                                <form method="POST" action="{{ route('admin.paket.destroy', $paket->id) }}" onsubmit="return confirm('Pindahkan paket ke sampah?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><div class="empty"><div class="serif">Belum ada paket</div>Tambahkan paket pertama untuk katalog publik.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    {{ $pakets->links() }}

    @php($kategoris = \App\Models\Kategori::ordered()->pluck('nama'))
    @if($kategoris->isEmpty()) @php($kategoris = \App\Models\Paket::withTrashed()->distinct()->orderBy('kategori')->pluck('kategori')) @endif

    <div class="modal fade" id="addPaket" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form class="modal-content" method="POST" action="{{ route('admin.paket.store') }}" enctype="multipart/form-data" style="border-radius:2px">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Tambah paket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">
                    @include('admin.partials.paket-form', ['paket' => null, 'kategoris' => $kategoris])
                </div>
                <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan paket</button></div>
            </form>
        </div>
    </div>

    @foreach($pakets as $paket)
        <div class="modal fade" id="edit{{ $paket->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <form class="modal-content" method="POST" action="{{ route('admin.paket.update', $paket->id) }}" enctype="multipart/form-data" style="border-radius:2px">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Ubah {{ $paket->nama_paket }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        @include('admin.partials.paket-form', ['paket' => $paket, 'kategoris' => $kategoris])
                    </div>
                    <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan perubahan</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
