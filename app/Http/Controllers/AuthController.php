<?php

namespace App\Http\Controllers;

use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $key = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ])->onlyInput('email');
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);

            return back()->withErrors([
                'email' => 'Email atau password yang Anda masukkan tidak sesuai.',
            ])->onlyInput('email');
        }

        $user = Auth::user();

        if ($user->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'Akun Anda ditangguhkan. Hubungi admin.'])->onlyInput('email');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        if ($user->canManageOperations() || $user->canManageFinance()) {
            return redirect()->route('admin.dashboard')->with('success', 'Selamat datang kembali, '.$user->name.'!');
        }

        return redirect()->intended(route('home'))->with('success', 'Berhasil masuk ke akun Anda!');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'telepon' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'telepon' => $data['telepon'] ?? null,
            'role' => 'customer',
            'status' => 'active',
            'password' => Hash::make($data['password']),
            'last_login_at' => now(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('home')->with('success', 'Pendaftaran berhasil. Selamat datang di AKTIVAEO.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil logout.');
    }

    public function redirectToGoogle()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()->route('login')->with('error', 'Login Google belum dikonfigurasi. Silakan masuk dengan email dan password.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')
                ->setHttpClient(new Client(['verify' => ! config('services.google.insecure_ssl', false)]))
                ->user();

            $user = User::where('google_id', $googleUser->getId())
                ->orWhere('email', $googleUser->getEmail())
                ->first();

            $isNew = ! $user;

            if ($user) {
                $update = ['google_id' => $googleUser->getId()];
                if (Schema::hasColumn('users', 'avatar')) {
                    $update['avatar'] = $googleUser->getAvatar();
                }
                if (! $user->last_login_at) {
                    $update['last_login_at'] = now();
                }
                $user->update($update);
            } else {
                $newUser = [
                    'name' => $googleUser->getName() ?: $googleUser->getNickname(),
                    'email' => $googleUser->getEmail(),
                    'google_id' => $googleUser->getId(),
                    'role' => 'customer',
                    'status' => 'active',
                    'password' => Hash::make(Str::random(24)),
                    'last_login_at' => now(),
                ];

                if (Schema::hasColumn('users', 'avatar')) {
                    $newUser['avatar'] = $googleUser->getAvatar();
                }

                $user = User::create($newUser);
            }

            if ($user->isSuspended()) {
                return redirect()->route('login')->with('error', 'Akun Anda ditangguhkan. Hubungi admin.');
            }

            Auth::login($user);
            $request->session()->regenerate();

            if ($user->canManageOperations() || $user->canManageFinance()) {
                return redirect()->route('admin.dashboard')->with('success', 'Selamat datang kembali, '.$user->name.'!');
            }

            return redirect()->route('home')->with('success', $isNew
                ? 'Pendaftaran berhasil dengan akun Google. Selamat datang di AKTIVAEO!'
                : 'Berhasil masuk dengan akun Google!');
        } catch (\Throwable $e) {
            \Log::error('Google OAuth callback failed: '.$e->getMessage());

            return redirect()->route('login')->with('error', 'Gagal masuk dengan Google. Silakan coba lagi.');
        }
    }
}
