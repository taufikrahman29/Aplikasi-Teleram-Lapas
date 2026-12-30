<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Mesin Perhitungan Remisi.
 *
 * Memisahkan remisi usulan dan remisi yang sudah disahkan.
 * Hanya remisi berstatus 'disahkan' yang mengurangi masa pidana final.
 * Mencegah penghitungan remisi ganda dan menangani remisi langsung bebas.
 */
class RemissionCalculationService
{
    public const STATUS_USULAN = 'usulan';
    public const STATUS_DISAHKAN = 'disahkan';
    public const STATUS_DITOLAK = 'ditolak';

    public function __construct(
        private readonly TeleramCalculationService $teleram
    ) {}

    /**
     * Memproses daftar baris remisi dinamis, memvalidasi duplikasi,
     * serta menghitung total remisi disahkan vs usulan.
     */
    public function processRemissions(array $remissions): array
    {
        $seenSignatures = [];
        $duplicateWarnings = [];
        $processed = [];

        $approvedDays = 0;
        $proposedDays = 0;
        $rejectedDays = 0;
        $latestApprovedSkDate = null;

        foreach ($remissions as $idx => $item) {
            $years = (int) ($item['tahun'] ?? 0);
            $months = (int) ($item['bulan'] ?? 0);
            $days = (int) ($item['hari'] ?? 0);

            if ($years < 0 || $months < 0 || $days < 0) {
                throw new InvalidArgumentException('Komponen remisi pada baris ke-' . ($idx + 1) . ' tidak boleh negatif.');
            }

            $converted = $this->teleram->convertSentenceToDays($years, $months, $days);
            $totalItemDays = $converted['total_hari'];

            $status = strtolower((string) ($item['status'] ?? self::STATUS_USULAN));
            if (!in_array($status, [self::STATUS_USULAN, self::STATUS_DISAHKAN, self::STATUS_DITOLAK], true)) {
                throw new InvalidArgumentException("Status remisi tidak valid pada baris ke-" . ($idx + 1) . ": {$status}.");
            }

            $nomorSk = trim((string) ($item['nomor_sk'] ?? ''));
            $tanggalSk = !empty($item['tanggal_sk']) ? (string) $item['tanggal_sk'] : null;
            if ($tanggalSk !== null) {
                $this->teleram->parseDate($tanggalSk);
            }

            $jenis = trim((string) ($item['jenis_remisi'] ?? 'Remisi Umum'));

            // Cegah remisi dihitung dua kali berdasarkan SK + jenis + tanggal SK
            if ($nomorSk !== '') {
                $sig = mb_strtolower($nomorSk . '|' . $jenis . '|' . ($tanggalSk ?? ''));
                if (isset($seenSignatures[$sig])) {
                    $duplicateWarnings[] = "Terdeteksi duplikasi Nomor SK '{$nomorSk}' ({$jenis}) pada baris ke-" . ($idx + 1) . ". Baris duplikat tidak dihitung dua kali.";
                    $processed[] = [
                        'nomor' => $idx + 1,
                        'jenis_remisi' => $jenis,
                        'tahun' => $years,
                        'bulan' => $months,
                        'hari' => $days,
                        'total_hari' => $totalItemDays,
                        'nomor_sk' => $nomorSk,
                        'tanggal_sk' => $tanggalSk,
                        'status' => $status,
                        'duplikat' => true,
                        'dihitung' => false,
                    ];
                    continue;
                }
                $seenSignatures[$sig] = true;
            }

            if ($status === self::STATUS_DISAHKAN) {
                $approvedDays += $totalItemDays;
                if ($tanggalSk !== null && ($latestApprovedSkDate === null || $tanggalSk > $latestApprovedSkDate)) {
                    $latestApprovedSkDate = $tanggalSk;
                }
            } elseif ($status === self::STATUS_USULAN) {
                $proposedDays += $totalItemDays;
            } else {
                $rejectedDays += $totalItemDays;
            }

            $processed[] = [
                'nomor' => $idx + 1,
                'jenis_remisi' => $jenis,
                'tahun' => $years,
                'bulan' => $months,
                'hari' => $days,
                'total_hari' => $totalItemDays,
                'nomor_sk' => $nomorSk,
                'tanggal_sk' => $tanggalSk,
                'status' => $status,
                'duplikat' => false,
                'dihitung' => $status === self::STATUS_DISAHKAN,
            ];
        }

        return [
            'items' => $processed,
            'total_remisi_disahkan_hari' => $approvedDays,
            'total_remisi_disahkan_label' => $this->teleram->convertDaysToMonthsAndDays($approvedDays)['label'],
            'total_remisi_usulan_hari' => $proposedDays,
            'total_remisi_usulan_label' => $this->teleram->convertDaysToMonthsAndDays($proposedDays)['label'],
            'total_remisi_ditolak_hari' => $rejectedDays,
            'tanggal_sk_terakhir_disahkan' => $latestApprovedSkDate,
            'peringatan_duplikasi' => $duplicateWarnings,
        ];
    }

    /**
     * Memeriksa apakah remisi yang disahkan menyebabkan WBP langsung bebas
     * berdasarkan tanggal SK dan tanggal ekspirasi setelah remisi.
     */
    public function checkDirectRelease(
        string $expirationAfterRemissionDate,
        ?string $latestApprovedSkDate
    ): array {
        if (!$latestApprovedSkDate) {
            return [
                'langsung_bebas' => false,
                'tanggal_bebas' => null,
                'alasan' => null,
            ];
        }

        $exp = $this->teleram->parseDate($expirationAfterRemissionDate);
        $sk = $this->teleram->parseDate($latestApprovedSkDate);

        if ($exp->lte($sk)) {
            return [
                'langsung_bebas' => true,
                'tanggal_bebas' => $sk->format('Y-m-d'),
                'alasan' => "Tanggal ekspirasi setelah remisi ({$exp->format('d/m/Y')}) telah terlampaui atau tepat pada tanggal SK remisi ({$sk->format('d/m/Y')}), sehingga WBP langsung bebas pada tanggal SK.",
            ];
        }

        return [
            'langsung_bebas' => false,
            'tanggal_bebas' => null,
            'alasan' => null,
        ];
    }
}

