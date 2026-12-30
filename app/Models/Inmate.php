<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Inmate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nama_lengkap',
        'bin_binti',
        'nama_orang_tua',
        'nomor_register',
        'tanggal_lahir',
        'agama',
        'kewarganegaraan',
        'jenis_perkara',
        'jenis_pidana',
        'nomor_putusan',
        'tanggal_putusan',
        'tanggal_bht',
        'lama_pidana_tahun',
        'lama_pidana_bulan',
        'lama_pidana_hari',
        'lama_pidana_map_hari',
        'pidana_denda',
        'subsider_denda_tahun',
        'subsider_denda_bulan',
        'subsider_denda_hari',
        'subsider_denda_dibayar',
        'subsider_up_tahun',
        'subsider_up_bulan',
        'subsider_up_hari',
        'subsider_up_dibayar',
        'subsider_restitusi_tahun',
        'subsider_restitusi_bulan',
        'subsider_restitusi_hari',
        'subsider_restitusi_dibayar',
        'tanggal_awal_penahanan',
        'tanggal_penahanan_akhir',
        'tanggal_mulai_menjalani_putusan',
        'tanggal_pertama_ditahan_golongan',
        'tanggal_eksekusi_ba8',
        'status_penahanan',
        'mode_penahanan',
        'catatan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date:Y-m-d',
        'tanggal_putusan' => 'date:Y-m-d',
        'tanggal_bht' => 'date:Y-m-d',
        'tanggal_awal_penahanan' => 'date:Y-m-d',
        'tanggal_penahanan_akhir' => 'date:Y-m-d',
        'tanggal_mulai_menjalani_putusan' => 'date:Y-m-d',
        'tanggal_pertama_ditahan_golongan' => 'date:Y-m-d',
        'tanggal_eksekusi_ba8' => 'date:Y-m-d',
        'subsider_denda_dibayar' => 'boolean',
        'subsider_up_dibayar' => 'boolean',
        'subsider_restitusi_dibayar' => 'boolean',
        'pidana_denda' => 'decimal:2',
    ];

    public function detentionPeriods(): HasMany
    {
        return $this->hasMany(DetentionPeriod::class);
    }

    public function remissions(): HasMany
    {
        return $this->hasMany(Remission::class);
    }

    public function calculations(): HasMany
    {
        return $this->hasMany(Calculation::class)->orderByDesc('version')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

