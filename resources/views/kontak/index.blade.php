@extends('layouts.app')

@section('title', 'Kontak & Konsultasi')

@section('content')
    <section class="section" style="padding-top:64px">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Hubungi kami</div>
                    <h1 style="font-size:clamp(34px,5vw,60px);margin:12px 0 14px">Ceritakan acara Anda.</h1>
                    <p style="color:var(--muted);max-width:640px;font-size:16px;line-height:1.75">Isi formulir berikut. Tim {{ $site['company_name'] ?? 'AKTIVAEO' }} akan menghubungi Anda untuk mendiskusikan konsep, tanggal, dan estimasi biaya.</p>
                </div>
            </div>

            <div class="detail-grid" style="margin-top:36px;align-items:start">
                <div class="panel" style="padding:28px">
                    <h2 style="font-family:var(--serif);font-size:28px;margin:0 0 20px">Form konsultasi</h2>
                    <form method="POST" action="{{ route('kontak.store') }}">
                        @csrf
                        <div class="form-grid">
                            <div class="field">
                                <label for="nama">Nama lengkap *</label>
                                <input id="nama" name="nama" type="text" value="{{ old('nama') }}" required autocomplete="name">
                                @error('nama')<div style="color:var(--danger);font-size:12px;margin-top:6px">{{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="telepon">No. WhatsApp *</label>
                                <input id="telepon" name="telepon" type="tel" value="{{ old('telepon') }}" required autocomplete="tel">
                                @error('telepon')<div style="color:var(--danger);font-size:12px;margin-top:6px">{{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="email">Email *</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
                                @error('email')<div style="color:var(--danger);font-size:12px;margin-top:6px">{{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="jenis_acara">Jenis acara</label>
                                <input id="jenis_acara" name="jenis_acara" type="text" value="{{ old('jenis_acara') }}" placeholder="Contoh: pernikahan, seminar, ulang tahun">
                                @error('jenis_acara')<div style="color:var(--danger);font-size:12px;margin-top:6px">{{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="tanggal_acara">Rencana tanggal acara</label>
                                <input id="tanggal_acara" name="tanggal_acara" type="date" value="{{ old('tanggal_acara') }}">
                                @error('tanggal_acara')<div style="color:var(--danger);font-size:12px;margin-top:6px">{{ $message }}</div>@enderror
                            </div>
                            <div class="field">
                                <label for="anggaran">Estimasi anggaran</label>
                                <input id="anggaran" name="anggaran" type="text" value="{{ old('anggaran') }}" placeholder="Contoh: 50 juta – 100 juta">
                                @error('anggaran')<div style="color:var(--danger);font-size:12px;margin-top:6px">{{ $message }}</div>@enderror
                            </div>
                            <div class="field full">
                                <label for="pesan">Ceritakan kebutuhan Anda *</label>
                                <textarea id="pesan" name="pesan" rows="5" required placeholder="Jumlah tamu, lokasi, gaya acara, atau hal khusus yang ingin disiapkan.">{{ old('pesan') }}</textarea>
                                @error('pesan')<div style="color:var(--danger);font-size:12px;margin-top:6px">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <button type="submit" class="btn">Kirim pertanyaan</button>
                    </form>
                </div>

                <div class="stack">
                    <div class="panel" style="padding:28px">
                        <div class="eyebrow">Kontak langsung</div>
                        <h2 style="font-family:var(--serif);font-size:26px;margin:10px 0 18px">Lebih suka chat?</h2>
                        <p style="color:var(--muted);font-size:14px;line-height:1.7;margin:0 0 18px">Tim kami siap menjawab lewat WhatsApp. Pertanyaan Anda juga bisa dicek lewat panel chat di pojok kanan bawah.</p>
                        <a class="btn btn-ghost" href="{{ wa_url($site['phone'] ?? config('eventku.phone'), 'Halo, saya ingin konsultasi acara.') }}" target="_blank" rel="noopener">Chat WhatsApp</a>
                    </div>
                    <div class="panel" style="padding:28px">
                        <div class="eyebrow">Alamat</div>
                        <p style="font-size:14px;line-height:1.7;margin:12px 0 18px">{{ $site['address'] ?? config('eventku.address') }}</p>
                        <a class="btn btn-ghost" href="{{ maps_url($site['address'] ?? config('eventku.address')) }}" target="_blank" rel="noopener">Buka di Google Maps</a>
                    </div>
                    <div class="panel" style="padding:28px">
                        <div class="eyebrow">Cek tanggal</div>
                        <p style="font-size:14px;line-height:1.7;margin:12px 0 18px">Ingin tahu tanggal yang masih tersedia? Lihat kalender ketersediaan kami.</p>
                        <a class="btn btn-ghost" href="{{ route('kalender.index') }}">Lihat kalender</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
