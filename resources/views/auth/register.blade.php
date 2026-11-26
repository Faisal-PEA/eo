@extends('layouts.app')

@section('title', 'Daftar')

@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="eyebrow">Mulai perencanaan</div>
            <h1>Buat akun</h1>
            <p class="sub">Simpan pesanan dan pantau pembayaran di satu tempat.</p>

            <form method="POST" action="{{ route('register.post') }}">
                @csrf
                <div class="field">
                    <label for="name">Nama lengkap</label>
                    <input id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div class="field">
                    <label for="telepon">Nomor telepon</label>
                    <input id="telepon" name="telepon" value="{{ old('telepon') }}" autocomplete="tel">
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password">
                    <div class="help">Minimal 8 karakter.</div>
                </div>
                <div class="field">
                    <label for="password_confirmation">Ulangi password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                </div>
                <button class="btn btn-accent btn-block" type="submit">Daftar</button>
            </form>

            @if(config('services.google.client_id'))
                <div style="text-align:center;margin:18px 0;color:var(--muted);font-size:12px">atau</div>
                <a href="{{ route('auth.google') }}" class="btn btn-ghost btn-block">Daftar dengan Google</a>
            @endif

            <div class="auth-alt">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></div>
        </div>
    </div>
@endsection
