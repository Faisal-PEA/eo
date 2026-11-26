@php($isEdit = $paket !== null)
<div class="form-grid">
    <div class="field">
        <label for="nama_paket_{{ $paket->id ?? 'new' }}">Nama paket</label>
        <input id="nama_paket_{{ $paket->id ?? 'new' }}" name="nama_paket" value="{{ $isEdit ? $paket->nama_paket : old('nama_paket') }}" required>
    </div>
    <div class="field">
        <label for="kategori_{{ $paket->id ?? 'new' }}">Kategori</label>
        <input id="kategori_{{ $paket->id ?? 'new' }}" name="kategori" list="kategoriList" value="{{ $isEdit ? $paket->kategori : old('kategori') }}" required>
        <datalist id="kategoriList">
            @foreach($kategoris as $kategori)<option value="{{ $kategori }}">@endforeach
        </datalist>
    </div>
    <div class="field">
        <label for="harga_{{ $paket->id ?? 'new' }}">Harga (Rp)</label>
        <input id="harga_{{ $paket->id ?? 'new' }}" type="number" name="harga" min="0" step="1000" value="{{ $isEdit ? (int) $paket->harga : old('harga') }}" required>
    </div>
    <div class="field">
        <label for="urutan_{{ $paket->id ?? 'new' }}">Urutan tampil</label>
        <input id="urutan_{{ $paket->id ?? 'new' }}" type="number" name="urutan" min="0" value="{{ $isEdit ? $paket->urutan : old('urutan', 0) }}">
    </div>
    <div class="field">
        <label for="slug_{{ $paket->id ?? 'new' }}">Slug (opsional)</label>
        <input id="slug_{{ $paket->id ?? 'new' }}" name="slug" value="{{ $isEdit ? $paket->slug : old('slug') }}">
        <div class="help">Kosongkan untuk dibuat otomatis.</div>
    </div>
    <div class="field">
        <label for="gambar_{{ $paket->id ?? 'new' }}">Gambar</label>
        <input id="gambar_{{ $paket->id ?? 'new' }}" type="file" name="gambar" accept="image/*">
        @if($isEdit && $paket->gambar)<div class="help">Kosongkan untuk mempertahankan gambar saat ini.</div>@endif
    </div>
    <div class="field full">
        <label for="deskripsi_{{ $paket->id ?? 'new' }}">Deskripsi</label>
        <textarea id="deskripsi_{{ $paket->id ?? 'new' }}" name="deskripsi" rows="4" required>{{ $isEdit ? $paket->deskripsi : old('deskripsi') }}</textarea>
    </div>
    <div class="field full">
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked($isEdit ? $paket->is_active : true)> Tampilkan di katalog publik</label>
    </div>
</div>
