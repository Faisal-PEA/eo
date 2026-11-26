@extends('layouts.admin')

@section('title', 'Ubah ' . $pesanan->kode_pesanan)
@section('eyebrow', 'Pesanan · Admin')

@section('actions')
    <a href="{{ route('admin.pesanan.detail', $pesanan->id) }}" class="btn btn-ghost btn-sm">Kembali</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.pesanan.update', $pesanan->id) }}" class="panel" style="max-width:860px">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="field">
                <label for="tanggal_event">Tanggal acara</label>
                <input id="tanggal_event" type="date" name="tanggal_event" value="{{ old('tanggal_event', $pesanan->tanggal_event?->format('Y-m-d')) }}" required>
            </div>
            <div class="field">
                <label for="jumlah_tamu">Jumlah tamu</label>
                <input id="jumlah_tamu" type="number" name="jumlah_tamu" min="1" value="{{ old('jumlah_tamu', $pesanan->jumlah_tamu) }}" required>
            </div>
            <div class="field full">
                <label for="lokasi">Lokasi</label>
                <input id="lokasi" name="lokasi" value="{{ old('lokasi', $pesanan->lokasi) }}" required>
            </div>
            <div class="field full">
                <label for="catatan">Catatan customer</label>
                <textarea id="catatan" name="catatan" rows="3">{{ old('catatan', $pesanan->catatan) }}</textarea>
            </div>
            <div class="field full">
                <label for="admin_note">Catatan internal admin</label>
                <textarea id="admin_note" name="admin_note" rows="3">{{ old('admin_note', $pesanan->admin_note) }}</textarea>
            </div>
        </div>

        <div class="field">
            <label>Add-on</label>
            @php($selected = old('addons', $pesanan->addons->pluck('id')->all()))
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px 18px">
                @forelse($addons as $addon)
                    <label class="check">
                        <input type="checkbox" name="addons[]" value="{{ $addon->id }}" @checked(in_array($addon->id, $selected))>
                        <span>{{ $addon->nama_addon }} <span style="color:var(--muted)">· {{ rupiah($addon->harga) }}</span></span>
                    </label>
                @empty
                    <p style="color:var(--muted);font-size:13.5px">Tidak ada add-on aktif.</p>
                @endforelse
            </div>
            <div class="help">Total dihitung ulang dari paket + add-on terpilih.</div>
        </div>

        <button class="btn" type="submit">Simpan perubahan</button>
    </form>
@endsection
