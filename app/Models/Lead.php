<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUSES = [
        'baru' => 'Baru',
        'dihubungi' => 'Dihubungi',
        'konversi' => 'Konversi',
        'ditutup' => 'Ditutup',
    ];

    protected $fillable = [
        'nama',
        'email',
        'telepon',
        'jenis_acara',
        'tanggal_acara',
        'anggaran',
        'pesan',
        'status',
        'sumber',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_acara' => 'date',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function scopeLatestFirst($query)
    {
        return $query->latest();
    }
}
