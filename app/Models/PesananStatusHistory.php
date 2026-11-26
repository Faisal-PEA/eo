<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PesananStatusHistory extends Model
{
    protected $guarded = ['id'];

    public function pesanan()
    {
        return $this->belongsTo(Pesanan::class);
    }

    public function changedBy()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
