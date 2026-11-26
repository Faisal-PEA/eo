@extends('layouts.app')

@section('title', 'Ubah ' . $pesanan->kode_pesanan)

@section('content')
    <section class="section" style="padding-top:48px">
        <div class="container" style="max-width:820px">
            <div class="eyebrow"><a href="{{ route('pesanan.show', $pesanan->id) }}">{{ $pesanan->kode_pesanan }}</a> / Ubah</div>
            <h1 style="font-size:clamp(30px,4vw,44px);margin:10px 0 22px">Ubah detail acara</h1>

            <form method="POST" action="{{ route('pesanan.update', $pesanan->id) }}" class="panel">
                @csrf @method('PUT')
                <div class="form-grid">
                    <div class="field">
                        <label for="tanggal_event">Tanggal acara</label>
                        <input id="tanggal_event" type="date" name="tanggal_event" min="{{ now()->addDay()->format('Y-m-d') }}" value="{{ old('tanggal_event', $pesanan->tanggal_event?->format('Y-m-d')) }}" required>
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
                        <label for="catatan">Catatan</label>
                        <textarea id="catatan" name="catatan" rows="3">{{ old('catatan', $pesanan->catatan) }}</textarea>
                    </div>
                </div>

                <div class="field">
                    <label>Add-on</label>
                    @php($selected = old('addons', $pesanan->addons->pluck('id')->all()))
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px 18px">
                        @foreach($addons as $addon)
                            <label class="check">
                                <input type="checkbox" name="addons[]" value="{{ $addon->id }}" @checked(in_array($addon->id, $selected))>
                                <span>{{ $addon->nama_addon }} <span style="color:var(--muted)">· {{ rupiah($addon->harga) }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div style="display:flex;gap:8px">
                    <button class="btn btn-accent" type="submit">Simpan</button>
                    <a href="{{ route('pesanan.show', $pesanan->id) }}" class="btn btn-ghost">Batal</a>
                </div>
            </form>
        </div>
    </section>
@endsection
