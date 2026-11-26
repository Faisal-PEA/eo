<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pesanan extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'tanggal_event' => 'date',
            'total_harga' => 'float',
        ];
    }

    public const STATUSES = [
        'pending' => 'Menunggu Pembayaran',
        'dp_paid' => 'DP Terbayar',
        'confirmed' => 'Lunas',
        'preparation' => 'Persiapan',
        'done' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const STATUS_FLOW = [
        'pending' => ['dp_paid', 'cancelled'],
        'dp_paid' => ['confirmed', 'cancelled'],
        'confirmed' => ['preparation', 'done', 'cancelled'],
        'preparation' => ['done', 'cancelled'],
        'done' => [],
        'cancelled' => [],
    ];

    public static function canTransitionTo(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return in_array($to, self::STATUS_FLOW[$from] ?? [], true);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function paket()
    {
        return $this->belongsTo(Paket::class);
    }

    public function addons()
    {
        return $this->belongsToMany(Addon::class, 'pesanan_addons', 'pesanan_id', 'addon_id')
            ->withPivot('qty', 'subtotal')
            ->withTimestamps();
    }

    public function pembayarans()
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function verifiedPayments()
    {
        return $this->hasMany(Pembayaran::class)->where('status', 'verified');
    }

    public function histories()
    {
        return $this->hasMany(PesananStatusHistory::class)->latest();
    }

    public function getPaidTotalAttribute(): float
    {
        return (float) $this->pembayarans
            ->where('status', 'verified')
            ->sum(fn ($p) => $p->nominal);
    }

    public function getRemainingAttribute(): float
    {
        return max(0, (float) $this->total_harga - $this->paid_total);
    }

    public function getDpAmountAttribute(): float
    {
        return round((float) $this->total_harga * (Setting::dpPercent() / 100));
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getPaymentStatusAttribute(): string
    {
        if ($this->remaining <= 0) {
            return 'lunas';
        }

        return $this->paid_total > 0 ? 'sebagian' : 'belum';
    }

    public function scopeNotCancelled($query)
    {
        return $query->where('status', '!=', 'cancelled');
    }

    public function scopeUpcoming($query)
    {
        return $query->whereDate('tanggal_event', '>=', now()->toDateString());
    }
}
