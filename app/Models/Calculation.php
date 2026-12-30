<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Calculation extends Model
{
    protected $fillable = [
        'inmate_id',
        'user_id',
        'version',
        'parent_calculation_id',
        'metode_perhitungan',
        'status_verifikasi',
        'verified_by',
        'verified_at',
        'input_snapshot',
        'remission_snapshot',
        'result_snapshot',
        'catatan_petugas',
    ];

    protected $casts = [
        'input_snapshot' => 'array',
        'remission_snapshot' => 'array',
        'result_snapshot' => 'array',
        'verified_at' => 'datetime',
    ];

    public function inmate(): BelongsTo
    {
        return $this->belongsTo(Inmate::class);
    }

    public function officer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}

