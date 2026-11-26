@extends('layouts.admin')

@section('title', 'Impor Data')
@section('eyebrow', 'Administrasi')

@section('content')
    <div class="grid-2">
        <div class="panel">
            <div class="panel-head"><h2>Unggah CSV</h2></div>
            <form method="POST" action="{{ route('admin.import.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="field"><label for="type">Jenis data</label><select id="type" name="type" class="input"><option value="paket">Paket</option><option value="addon">Add-on</option><option value="kategori">Kategori</option></select></div>
                <div class="field"><label for="file">File CSV</label><input id="file" type="file" name="file" accept=".csv,text/csv" required></div>
                <button class="btn" type="submit">Impor data</button>
            </form>
        </div>
        <div class="panel">
            <div class="panel-head"><h2>Format kolom</h2></div>
            <p style="font-size:13.5px;color:var(--muted)">Baris pertama adalah header. Kolom yang dikenali:</p>
            <pre style="background:var(--sand);padding:14px;font-size:12px;overflow:auto">nama_paket,kategori,deskripsi,harga,is_active
Intimate Wedding,Pernikahan,Paket 50 tamu,15000000,1</pre>
            <p style="font-size:12.5px;color:var(--muted)">Slug dibuat otomatis. Baris tanpa <code>nama_paket</code> dilewati.</p>
            <p style="font-size:12.5px;color:var(--muted)">Add-on: <code>nama_addon,kategori,harga,deskripsi,is_active</code></p>
            <p style="font-size:12.5px;color:var(--muted)">Kategori: <code>nama,urutan</code></p>
        </div>
    </div>
@endsection
