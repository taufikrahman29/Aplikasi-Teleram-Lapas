<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Mesin Perhitungan Masa Penahanan, Mode Penahanan, dan Potong Tahanan (POTAH).
 */
class DetentionCalculationService
{
    public const MODE_NORMAL = 'normal';
    public const MODE_TERPUTUS_1 = 'terputus_1';
    public const MODE_TERPUTUS_2 = 'terputus_2';

    public const TYPE_RUTAN = 'rutan';
    public const TYPE_RUMAH = 'rumah';
    public const TYPE_KOTA = 'kota';
    public const TYPE_PERPANJANGAN = 'perpanjangan';
    public const TYPE_PEMBANTARAN = 'pembantaran';
    public const TYPE_PENANGGUHAN = 'penangguhan';
    public const TYPE_LAINNYA = 'lainnya';

    public function __construct(
        private readonly TeleramCalculationService $teleram
    ) {}

    /**
     * Menentukan tanggal acuan berdasarkan mode penahanan dan memvalidasi kelengkapan tanggal.
     */
    public function resolveReferenceDate(string $mode, array $dates): array
    {
        $warnings = [];
        $referenceDate = null;
        $reason = '';

        switch ($mode) {
            case self::MODE_NORMAL:
                $referenceDate = $dates['tanggal_awal_penahanan'] ?? null;
                $reason = 'Mode Penahanan Normal / Tidak Terputus menggunakan Tanggal Awal Penahanan sebagai tanggal acuan.';
                if (!$referenceDate) {
                    throw new InvalidArgumentException('Tanggal awal penahanan wajib diisi untuk mode Penahanan Normal.');
                }
                break;

            case self::MODE_TERPUTUS_1:
                $referenceDate = $dates['tanggal_penahanan_akhir'] ?? null;
                $reason = 'Mode Penahanan Terputus 1 menggunakan Tanggal Penahanan Akhir sebagai tanggal acuan.';
                if (!$referenceDate) {
                    throw new InvalidArgumentException('Tanggal penahanan akhir wajib diisi untuk mode Penahanan Terputus 1.');
                }
                break;

            case self::MODE_TERPUTUS_2:
                $referenceDate = $dates['tanggal_mulai_menjalani_putusan'] ?? ($dates['tanggal_penahanan_akhir'] ?? null);
                $reason = 'Mode Penahanan Terputus 2 menggunakan Tanggal Mulai Menjalani Putusan sebagai tanggal acuan.';
                if (!$referenceDate) {
                    throw new InvalidArgumentException('Tanggal mulai menjalani putusan wajib diisi untuk mode Penahanan Terputus 2.');
                }
                break;

            default:
                throw new InvalidArgumentException("Mode penahanan tidak dikenal: {$mode}.");
        }

        // Validasi konsistensi kronologis tanggal
        if (!empty($dates['tanggal_awal_penahanan']) && !empty($dates['tanggal_putusan'])) {
            $awal = $this->teleram->parseDate($dates['tanggal_awal_penahanan']);
            $putusan = $this->teleram->parseDate($dates['tanggal_putusan']);
            if ($putusan->lt($awal)) {
                $warnings[] = 'Tanggal putusan lebih awal daripada tanggal awal penahanan. Perlu verifikasi petugas.';
            }
        }

        if (!empty($dates['tanggal_putusan']) && !empty($dates['tanggal_bht'])) {
            $putusan = $this->teleram->parseDate($dates['tanggal_putusan']);
            $bht = $this->teleram->parseDate($dates['tanggal_bht']);
            if ($bht->lt($putusan)) {
                $warnings[] = 'Tanggal BHT lebih awal daripada tanggal putusan. Perlu verifikasi petugas.';
            }
        }

        if (!empty($dates['tanggal_awal_penahanan']) && !empty($dates['tanggal_penahanan_akhir'])) {
            $awal = $this->teleram->parseDate($dates['tanggal_awal_penahanan']);
            $akhir = $this->teleram->parseDate($dates['tanggal_penahanan_akhir']);
            if ($akhir->lt($awal)) {
                $warnings[] = 'Tanggal penahanan akhir lebih awal daripada tanggal awal penahanan.';
            }
        }

        return [
            'mode' => $mode,
            'tanggal_acuan' => $referenceDate,
            'alasan' => $reason,
            'warnings' => $warnings,
        ];
    }

    /**
     * Menghitung Potong Tahanan (POTAH) secara otomatis dari tanggal awal penahanan sampai tanggal putusan.
     */
    public function calculateAutomaticPotah(
        string $tanggalAwalPenahanan,
        string $tanggalPutusan,
        string $jenisPenahanan = self::TYPE_RUTAN
    ): array {
        return $this->calculateManualPotah([
            [
                'jenis' => $jenisPenahanan,
                'tanggal_mulai' => $tanggalAwalPenahanan,
                'tanggal_selesai' => $tanggalPutusan,
                'keterangan' => 'Potah otomatis (awal penahanan s/d putusan)',
            ],
        ]);
    }

    /**
     * Menghitung Potong Tahanan (POTAH) secara manual dari rincian riwayat penahanan.
     *
     * Aturan:
     * - Menghindari penghitungan hari ganda jika terdapat periode yang bersinggungan (overlap).
     * - Tahanan Rutan / Perpanjangan / Lainnya: dihitung 100% (1/1).
     * - Tahanan Rumah: dihitung 1/3 masa penahanan (pembulatan: <0.5 ke bawah, >=0.5 ke atas).
     * - Tahanan Kota: dihitung 1/5 masa penahanan (pembulatan: <0.5 ke bawah, >=0.5 ke atas).
     * - Pembantaran & Penangguhan: 0 hari potong tahanan (dicatat sebagai periode non-aktif/jeda).
     * - Hasil akhir POTAH disajikan dalam Bulan & Hari (1 bulan = 30 hari), BUKAN tahun.
     */
    public function calculateManualPotah(array $periods): array
    {
        if (empty($periods)) {
            return [
                'total_hari_kalender_unik' => 0,
                'total_hari_potah' => 0,
                'potah_bulan_hari' => $this->teleram->convertDaysToMonthsAndDays(0),
                'rincian_periode' => [],
                'overlap_terdeteksi' => false,
                'hari_pembantaran' => 0,
                'hari_penangguhan' => 0,
            ];
        }

        // Prioritas tipe per hari untuk mencegah penghitungan ganda saat overlap
        // Pembantaran/Penangguhan menunda masa tahanan jika aktif di hari yang sama,
        // Rutan/Perpanjangan lebih tinggi daripada Rumah/Kota.
        $priority = [
            self::TYPE_PEMBANTARAN => 10,
            self::TYPE_PENANGGUHAN => 9,
            self::TYPE_RUTAN => 5,
            self::TYPE_PERPANJANGAN => 4,
            self::TYPE_LAINNYA => 3,
            self::TYPE_RUMAH => 2,
            self::TYPE_KOTA => 1,
        ];

        $dayMap = [];
        $overlapDetected = false;
        $periodDetails = [];

        foreach ($periods as $idx => $period) {
            $type = $period['jenis'] ?? self::TYPE_RUTAN;
            $start = $this->teleram->parseDate($period['tanggal_mulai']);
            $end = $this->teleram->parseDate($period['tanggal_selesai']);

            if ($end->lt($start)) {
                throw new InvalidArgumentException(
                    "Periode ke-" . ($idx + 1) . ": tanggal selesai ({$period['tanggal_selesai']}) lebih awal dari tanggal mulai ({$period['tanggal_mulai']})."
                );
            }

            // Sesuai contoh manual SDP: 1 Jan 2009 s/d 2 Jan 2010 = 366 hari (diffInDays) = 12 bulan 6 hari
            $rawDays = (int) $start->diffInDays($end);
            $effectiveRawDays = 0;
            $overlappedDays = 0;

            $cursor = $start;
            while ($cursor->lt($end)) {
                $key = $cursor->format('Y-m-d');
                if (isset($dayMap[$key])) {
                    $overlapDetected = true;
                    $overlappedDays++;
                    $existingPriority = $priority[$dayMap[$key]['type']] ?? 0;
                    $newPriority = $priority[$type] ?? 0;
                    if ($newPriority > $existingPriority) {
                        $dayMap[$key] = ['type' => $type, 'period_index' => $idx];
                    }
                } else {
                    $dayMap[$key] = ['type' => $type, 'period_index' => $idx];
                    $effectiveRawDays++;
                }
                $cursor = $cursor->addDay();
            }

            $periodDetails[] = [
                'index' => $idx + 1,
                'jenis' => $type,
                'tanggal_mulai' => $start->format('Y-m-d'),
                'tanggal_selesai' => $end->format('Y-m-d'),
                'hari_kalender_bruto' => $rawDays,
                'hari_overlap_dihindari' => $overlappedDays,
                'keterangan' => $period['keterangan'] ?? null,
            ];
        }

        // Hitung hari unik per jenis penahanan
        $countsByType = [];
        foreach ($dayMap as $entry) {
            $t = $entry['type'];
            $countsByType[$t] = ($countsByType[$t] ?? 0) + 1;
        }

        $rutanDays = ($countsByType[self::TYPE_RUTAN] ?? 0)
            + ($countsByType[self::TYPE_PERPANJANGAN] ?? 0)
            + ($countsByType[self::TYPE_LAINNYA] ?? 0);

        $rumahRaw = $countsByType[self::TYPE_RUMAH] ?? 0;
        $kotaRaw = $countsByType[self::TYPE_KOTA] ?? 0;
        $pembantaranDays = $countsByType[self::TYPE_PEMBANTARAN] ?? 0;
        $penangguhanDays = $countsByType[self::TYPE_PENANGGUHAN] ?? 0;

        // Pembulatan < 0.5 ke bawah, >= 0.5 ke atas
        $rumahCredit = $this->roundHalfUp($rumahRaw / 3);
        $kotaCredit = $this->roundHalfUp($kotaRaw / 5);

        $totalPotahDays = $rutanDays + $rumahCredit + $kotaCredit;

        return [
            'total_hari_kalender_unik' => count($dayMap),
            'rincian_hari_per_jenis' => [
                'rutan_dan_perpanjangan_hari' => $rutanDays,
                'tahanan_rumah_kalender' => $rumahRaw,
                'tahanan_rumah_potah' => $rumahCredit,
                'tahanan_kota_kalender' => $kotaRaw,
                'tahanan_kota_potah' => $kotaCredit,
                'pembantaran_hari' => $pembantaranDays,
                'penangguhan_hari' => $penangguhanDays,
            ],
            'total_hari_potah' => $totalPotahDays,
            'potah_bulan_hari' => $this->teleram->convertDaysToMonthsAndDays($totalPotahDays),
            'rincian_periode' => $periodDetails,
            'overlap_terdeteksi' => $overlapDetected,
            'hari_pembantaran' => $pembantaranDays,
            'hari_penangguhan' => $penangguhanDays,
        ];
    }

    /**
     * Pembulatan: kurang dari 0,5 dibulatkan ke bawah, >= 0,5 dibulatkan ke atas.
     */
    public function roundHalfUp(float $value): int
    {
        return (int) round($value, 0, PHP_ROUND_HALF_UP);
    }
}

