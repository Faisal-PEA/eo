@extends('layouts.admin')

@section('title', 'Galeri')
@section('eyebrow', 'Katalog')

@section('actions')
    <button class="btn btn-sm" data-bs-toggle="modal" data-bs-target="#addGaleri">Tambah foto</button>
@endsection

@section('content')
    <form method="GET" class="toolbar">
        <input class="input grow" type="search" name="search" value="{{ request('search') }}" placeholder="Cari judul foto…">
        <button class="btn btn-sm" type="submit">Cari</button>
        <a href="{{ route('admin.galeri.index') }}" class="btn btn-ghost btn-sm">Reset</a>
    </form>

    <div class="gallery-grid">
        @forelse($galeris as $galeri)
            <div class="gallery-item">
                <div class="media">
                    <img src="{{ asset('uploads/galeri/'.$galeri->gambar) }}" alt="{{ $galeri->alt ?: $galeri->judul }}">
                </div>
                <div class="cap">
                    <div>
                        <strong style="display:block;font-size:13.5px">{{ $galeri->judul }}</strong>
                        <span style="font-size:11px;color:var(--muted)">{{ $galeri->kategori }} · {{ $galeri->is_active ? 'Aktif' : 'Nonaktif' }} · #{{ $galeri->urutan }}</span>
                    </div>
                    <div class="actions">
                        <button class="btn btn-ghost btn-sm" data-bs-toggle="modal" data-bs-target="#editGaleri{{ $galeri->id }}">Ubah</button>
                        <form method="POST" action="{{ route('admin.galeri.destroy', $galeri->id) }}" onsubmit="return confirm('Pindahkan foto ke sampah?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="empty" style="grid-column:1/-1"><div class="serif">Galeri kosong</div>Unggah foto acara untuk ditampilkan.</div>
        @endforelse
    </div>

    {{ $galeris->links() }}

    <div class="modal fade" id="addGaleri" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('admin.galeri.store') }}" enctype="multipart/form-data" style="border-radius:2px">
                @csrf
                <div class="modal-header"><h5 class="modal-title">Tambah foto</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body">@include('admin.partials.galeri-form', ['galeri' => null])</div>
                <div class="modal-footer"><button class="btn btn-sm" type="submit">Unggah</button></div>
            </form>
        </div>
    </div>

    @foreach($galeris as $galeri)
        <div class="modal fade" id="editGaleri{{ $galeri->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('admin.galeri.update', $galeri->id) }}" enctype="multipart/form-data" style="border-radius:2px">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Ubah foto</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">@include('admin.partials.galeri-form', ['galeri' => $galeri])</div>
                    <div class="modal-footer"><button class="btn btn-sm" type="submit">Simpan</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
