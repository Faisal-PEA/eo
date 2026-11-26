@php($isEdit = $testimoni !== null)
<div class="field">
    <label for="nama_{{ $testimoni->id ?? 'new' }}">Nama klien</label>
    <input id="nama_{{ $testimoni->id ?? 'new' }}" name="nama" value="{{ $isEdit ? $testimoni->nama : old('nama') }}" required>
</div>
<div class="field">
    <label for="peran_{{ $testimoni->id ?? 'new' }}">Peran / acara</label>
    <input id="peran_{{ $testimoni->id ?? 'new' }}" name="peran" value="{{ $isEdit ? $testimoni->peran : old('peran') }}" placeholder="Contoh: Ibu Rina, wedding">
</div>
<div class="field">
    <label for="isi_{{ $testimoni->id ?? 'new' }}">Isi testimoni</label>
    <textarea id="isi_{{ $testimoni->id ?? 'new' }}" name="isi" rows="4" maxlength="1000" required>{{ $isEdit ? $testimoni->isi : old('isi') }}</textarea>
</div>
<div class="field">
    <label for="rating_{{ $testimoni->id ?? 'new' }}">Rating</label>
    <select id="rating_{{ $testimoni->id ?? 'new' }}" name="rating">
        @for($i = 5; $i >= 1; $i--)
            <option value="{{ $i }}" @selected($isEdit ? $testimoni->rating === $i : old('rating', 5) == $i)>{{ $i }} bintang</option>
        @endfor
    </select>
</div>
<div class="field">
    <label for="gambar_{{ $testimoni->id ?? 'new' }}">Foto {{ $isEdit ? '(opsional)' : '' }}</label>
    <input id="gambar_{{ $testimoni->id ?? 'new' }}" type="file" name="gambar" accept="image/*">
</div>
<div class="field">
    <label for="urutan_{{ $testimoni->id ?? 'new' }}">Urutan</label>
    <input id="urutan_{{ $testimoni->id ?? 'new' }}" type="number" name="urutan" min="0" value="{{ $isEdit ? $testimoni->urutan : old('urutan', 0) }}">
</div>
<div class="field">
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked($isEdit ? $testimoni->is_active : true)> Tampilkan di halaman depan</label>
</div>
