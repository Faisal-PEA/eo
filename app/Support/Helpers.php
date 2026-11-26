<?php

use App\Models\Addon;
use App\Models\Paket;
use App\Models\Setting;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        $fallback = $default ?? config('eventku.'.$key);

        return Setting::get($key, $fallback);
    }
}

if (! function_exists('rupiah')) {
    function rupiah(mixed $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('dp_percent')) {
    function dp_percent(): float
    {
        return max(1, min(100, (float) setting('dp_percent', 30)));
    }
}

if (! function_exists('wa_url')) {
    function wa_url(mixed $phone, string $message = ''): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}

if (! function_exists('maps_url')) {
    function maps_url(mixed $address): string
    {
        return 'https://www.google.com/maps?q='.rawurlencode((string) $address);
    }
}

if (! function_exists('maps_embed_url')) {
    function maps_embed_url(mixed $address): string
    {
        return maps_url($address).'&output=embed';
    }
}

if (! function_exists('chat_context')) {
    function chat_context(): array
    {
        static $context = null;

        if ($context !== null) {
            return $context;
        }

        try {
            $site = array_merge(config('eventku'), Setting::allMap());
        } catch (Throwable) {
            $site = config('eventku');
        }

        try {
            $packages = Paket::active()->ordered()->get(['nama_paket', 'kategori', 'deskripsi', 'harga'])
                ->map(fn ($paket) => [
                    'nama' => $paket->nama_paket,
                    'kategori' => $paket->kategori,
                    'harga' => rupiah($paket->harga),
                    'deskripsi' => (string) $paket->deskripsi,
                ])->all();
        } catch (Throwable) {
            $packages = [];
        }

        try {
            $addons = Addon::active()->get(['nama_addon', 'kategori', 'deskripsi', 'harga'])
                ->map(fn ($addon) => [
                    'nama' => $addon->nama_addon,
                    'kategori' => $addon->kategori,
                    'harga' => rupiah($addon->harga),
                    'deskripsi' => (string) $addon->deskripsi,
                ])->all();
        } catch (Throwable) {
            $addons = [];
        }

        return $context = [
            'company' => $site['company_name'] ?? 'EventKu',
            'address' => $site['address'] ?? '',
            'phone' => $site['phone'] ?? '',
            'dp_percent' => (int) ($site['dp_percent'] ?? 30),
            'packages' => $packages,
            'addons' => $addons,
        ];
    }
}
