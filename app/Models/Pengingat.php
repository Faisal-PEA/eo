<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengingat extends Model
{
    use HasFactory;

    public const H7 = 'h7';

    public const H1 = 'h1';

    public const DP_3H = 'dp_3h';

    protected $fillable = [
        'pesanan_id',
        'jenis',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }
}
