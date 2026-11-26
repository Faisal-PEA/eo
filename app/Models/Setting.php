<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected static ?array $memo = null;

    public static function allMap(): array
    {
        if (static::$memo === null) {
            try {
                static::$memo = static::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                static::$memo = [];
            }
        }

        return static::$memo;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::allMap()[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public static function put(string $key, mixed $value, string $type = 'string', string $group = 'general', ?string $label = null): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type, 'group' => $group, 'label' => $label]
        );

        static::$memo = null;
    }

    public static function flush(): void
    {
        static::$memo = null;
    }

    public static function dpPercent(): float
    {
        return max(1, min(100, (float) static::get('dp_percent', 30)));
    }
}
