<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'jumlah' => 'float',
        ];
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getNominalAttribute(): float
    {
        return (float) ($this->jumlah ?? $this->jumlah_bayar ?? 0);
    }

    public function getTipeAttribute(): string
    {
        return $this->attributes['jenis'] ?? $this->attributes['tipe'] ?? $this->attributes['tipe_pembayaran'] ?? 'dp';
    }

    public function getIsMidtransAttribute(): bool
    {
        return $this->bukti_transfer === 'midtrans_auto';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default => 'Menunggu Verifikasi',
        };
    }
}
