<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Remission extends Model
{
    protected $fillable = [
        'inmate_id',
        'jenis_remisi',
        'tahun',
        'bulan',
        'hari',
        'total_hari',
        'nomor_sk',
        'tanggal_sk',
        'status',
        'created_by',
    ];

    protected $casts = [
        'tanggal_sk' => 'date:Y-m-d',
    ];

    public function inmate(): BelongsTo
    {
        return $this->belongsTo(Inmate::class);
    }
}

