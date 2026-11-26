@php($isEdit = $addon !== null)
<div class="field">
    <label for="nama_addon_{{ $addon->id ?? 'new' }}">Nama add-on</label>
    <input id="nama_addon_{{ $addon->id ?? 'new' }}" name="nama_addon" value="{{ $isEdit ? $addon->nama_addon : old('nama_addon') }}" required>
</div>
<div class="field">
    <label for="kategori_addon_{{ $addon->id ?? 'new' }}">Kategori</label>
    <input id="kategori_addon_{{ $addon->id ?? 'new' }}" name="kategori" value="{{ $isEdit ? $addon->kategori : old('kategori') }}" required>
</div>
<div class="field">
    <label for="harga_addon_{{ $addon->id ?? 'new' }}">Harga (Rp)</label>
    <input id="harga_addon_{{ $addon->id ?? 'new' }}" type="number" name="harga" min="0" step="1000" value="{{ $isEdit ? (int) $addon->harga : old('harga') }}" required>
</div>
<div class="field">
    <label for="deskripsi_addon_{{ $addon->id ?? 'new' }}">Deskripsi</label>
    <textarea id="deskripsi_addon_{{ $addon->id ?? 'new' }}" name="deskripsi" rows="3">{{ $isEdit ? $addon->deskripsi : old('deskripsi') }}</textarea>
</div>
<div class="field">
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked($isEdit ? $addon->is_active : true)> Aktif</label>
</div>
