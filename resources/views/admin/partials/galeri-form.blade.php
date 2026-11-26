@php($isEdit = $galeri !== null)
<div class="field">
    <label for="judul_{{ $galeri->id ?? 'new' }}">Judul</label>
    <input id="judul_{{ $galeri->id ?? 'new' }}" name="judul" value="{{ $isEdit ? $galeri->judul : old('judul') }}" required>
</div>
<div class="field">
    <label for="kategori_{{ $galeri->id ?? 'new' }}">Kategori</label>
    <input id="kategori_{{ $galeri->id ?? 'new' }}" name="kategori" value="{{ $isEdit ? $galeri->kategori : old('kategori') }}" required>
</div>
<div class="field">
    <label for="gambar_{{ $galeri->id ?? 'new' }}">Foto {{ $isEdit ? '(opsional)' : '' }}</label>
    <input id="gambar_{{ $galeri->id ?? 'new' }}" type="file" name="gambar" accept="image/*" @required(! $isEdit)>
</div>
<div class="field">
    <label for="alt_{{ $galeri->id ?? 'new' }}">Teks alternatif</label>
    <input id="alt_{{ $galeri->id ?? 'new' }}" name="alt" value="{{ $isEdit ? $galeri->alt : old('alt') }}">
</div>
<div class="field">
    <label for="urutan_{{ $galeri->id ?? 'new' }}">Urutan</label>
    <input id="urutan_{{ $galeri->id ?? 'new' }}" type="number" name="urutan" min="0" value="{{ $isEdit ? $galeri->urutan : old('urutan', 0) }}">
</div>
<div class="field">
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked($isEdit ? $galeri->is_active : true)> Tampilkan di galeri publik</label>
</div>
