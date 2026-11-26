@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="auth-wrap">
        <div class="auth-card">
            <div class="eyebrow">Selamat datang kembali</div>
            <h1>Masuk</h1>
            <p class="sub">Lanjutkan perencanaan acara Anda.</p>

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password">
                </div>
                <div class="field">
                    <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                </div>
                <button class="btn btn-accent btn-block" type="submit">Masuk</button>
            </form>

            @if(config('services.google.client_id'))
                <div style="text-align:center;margin:18px 0;color:var(--muted);font-size:12px">atau</div>
                <a href="{{ route('auth.google') }}" class="btn btn-ghost btn-block">Masuk dengan Google</a>
            @endif

            <div class="auth-alt">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></div>
        </div>
    </div>
@endsection
