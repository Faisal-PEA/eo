<?php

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
