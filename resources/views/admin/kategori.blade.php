@extends('layouts.admin')

@section('title', 'Kategori')
@section('eyebrow', 'Administrasi')

@section('content')
    <div class="grid-2">
        <div class="panel" style="padding:0">
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Urutan</th><th class="num">Paket</th><th></th></tr></thead>
                    <tbody>
                    @forelse($kategoris as $kategori)
                        <tr>
                            <td>
                                <form method="POST" action="{{ route('admin.kategori.update', $kategori->id) }}" style="display:flex;gap:6px;align-items:center">
                                    @csrf @method('PUT')
                                    <input name="nama" value="{{ $kategori->nama }}" style="max-width:200px">
                                    <input name="urutan" type="number" min="0" value="{{ $kategori->urutan }}" style="width:70px">
                                    <button class="btn btn-ghost btn-sm" type="submit">Simpan</button>
                                </form>
                            </td>
                            <td>{{ $kategori->urutan }}</td>
                            <td class="num">{{ $kategori->paket_count }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.kategori.destroy', $kategori->id) }}" onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada kategori.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><h2>Tambah kategori</h2></div>
            <form method="POST" action="{{ route('admin.kategori.store') }}">
                @csrf
                <div class="field"><label for="nama">Nama</label><input id="nama" name="nama" required></div>
                <div class="field"><label for="urutan">Urutan</label><input id="urutan" type="number" name="urutan" min="0" value="0"></div>
                <button class="btn btn-block" type="submit">Tambah</button>
            </form>
        </div>
    </div>
@endsection
