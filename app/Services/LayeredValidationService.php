<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Validasi Perhitungan Berlapis (3 Tahap) & Pemisahan Keluaran Matematis vs Verifikasi Hukum.
 *
 * Referensi Regulasi:
 * - UU Nomor 22 Tahun 2022 tentang Pemasyarakatan
 * - Permenkumham Nomor 3 Tahun 2018
 * - Permenkumham Nomor 18 Tahun 2019
 * - Permenkumham Nomor 7 Tahun 2022
 * - Permenkumham Nomor 16 Tahun 2023
 */
class LayeredValidationService
{
    public const STATUS_VALID = 'VALID';
    public const STATUS_PERLU_VERIFIKASI = 'PERLU VERIFIKASI';
    public const STATUS_TIDAK_VALID = 'TIDAK VALID';

    public function __construct(
        private readonly TeleramCalculationService $teleram
    ) {}

    public function validate(array $input, array $primaryResult): array
    {
        $discrepancies = [];
        $verificationReasons = [];

        // TAHAP 1: Ringkasan Perhitungan Utama
        $stage1 = [
            'sepertiga' => $primaryResult['teleram_pecahan']['sepertiga']['tanggal'],
            'seperdua' => $primaryResult['teleram_pecahan']['seperdua']['tanggal'],
            'duapertiga' => $primaryResult['teleram_pecahan']['duapertiga']['tanggal'],
            'ekspirasi_awal' => $primaryResult['ekspirasi']['ekspirasi_awal'],
            'ekspirasi_akhir' => $primaryResult['ekspirasi']['ekspirasi_akhir'],
        ];

        // TAHAP 2: Perhitungan Pembanding (Algoritma Independen)
        $tahun = (int) ($input['lama_pidana_tahun'] ?? 0);
        $bulan = (int) ($input['lama_pidana_bulan'] ?? 0);
        $hari = (int) ($input['lama_pidana_hari'] ?? 0);
        $independentTotalDays = ($tahun * 360) + ($bulan * 30) + $hari;

        if ($independentTotalDays !== (int) $primaryResult['konversi_pidana']['total_hari']) {
            $discrepancies[] = 'Total hari pidana tidak cocok dengan perhitungan pembanding.';
        }

        // Hitung ulang total remisi disahkan secara independen (cegah pengurangan ganda)
        $independentApprovedRem = 0;
        $seenSk = [];
        foreach ($input['remisi'] ?? [] as $r) {
            if (($r['status'] ?? 'usulan') === 'disahkan') {
                $sk = trim((string) ($r['nomor_sk'] ?? ''));
                $sig = $sk !== '' ? mb_strtolower($sk . '|' . ($r['jenis_remisi'] ?? '') . '|' . ($r['tanggal_sk'] ?? '')) : null;
                if ($sig && isset($seenSk[$sig])) {
                    continue;
                }
                if ($sig) {
                    $seenSk[$sig] = true;
                }
                $independentApprovedRem += ((int) ($r['tahun'] ?? 0) * 360)
                    + ((int) ($r['bulan'] ?? 0) * 30)
                    + (int) ($r['hari'] ?? 0);
            }
        }

        if ($independentApprovedRem !== (int) $primaryResult['remisi']['total_remisi_disahkan_hari']) {
            $discrepancies[] = 'Total remisi disahkan berbeda dengan penjumlahan pembanding.';
        }

        // Verifikasi ulang tanggal pecahan secara independen
        $refDate = CarbonImmutable::parse($primaryResult['mode_penahanan']['tanggal_acuan']);
        $method = $input['metode_perhitungan'] ?? 'TELERAM_360';

        $checkFraction = function (int $num, int $den, string $primaryDate) use ($refDate, $independentTotalDays, $independentApprovedRem, $method): ?string {
            $gross = intdiv($independentTotalDays * $num, $den);
            $net = $gross - $independentApprovedRem;
            if ($method === 'KALENDER_FORMULIR') {
                $y = intdiv(abs($net), 360);
                $d = abs($net) % 360;
                $expected = ($net < 0 ? $refDate->subYears($y)->subDays($d) : $refDate->addYears($y)->addDays($d))->format('Y-m-d');
            } else {
                $expected = ($net < 0 ? $refDate->subDays(abs($net)) : $refDate->addDays($net))->format('Y-m-d');
            }
            return $expected !== $primaryDate ? "Perbedaan pada pecahan {$num}/{$den}: utama={$primaryDate}, pembanding={$expected}." : null;
        };

        foreach ([[1, 3, 'sepertiga'], [1, 2, 'seperdua'], [2, 3, 'duapertiga']] as [$n, $d, $key]) {
            if ($diffMsg = $checkFraction($n, $d, $stage1[$key])) {
                $discrepancies[] = $diffMsg;
            }
        }

        // TAHAP 3: Validasi Kelengkapan, Konsistensi, & Dasar Hukum
        if (empty($input['tanggal_putusan'])) {
            $verificationReasons[] = 'Tanggal putusan belum diisi.';
        }
        if (empty($input['tanggal_bht'])) {
            $verificationReasons[] = 'Menunggu Verifikasi BHT: Tanggal BHT belum tersedia di database perkara WBP.';
        }
        if (empty($input['tanggal_awal_penahanan'])) {
            $verificationReasons[] = 'Tanggal awal penahanan belum diisi.';
        }
        if (!empty($primaryResult['peringatan'])) {
            $verificationReasons = array_merge($verificationReasons, $primaryResult['peringatan']);
        }

        $syarat = $input['syarat_substantif'] ?? [];
        $legalVerified = !empty($syarat['kelakuan_baik'])
            && !empty($syarat['mengikuti_program_pembinaan'])
            && !empty($syarat['penurunan_risiko'])
            && !empty($syarat['dokumen_administratif_lengkap'])
            && !empty($syarat['verifikasi_petugas']);

        if (!$legalVerified) {
            $verificationReasons[] = 'Persyaratan substantif, administratif, atau verifikasi petugas belum lengkap.';
        }

        if (!empty($discrepancies)) {
            $accuracyStatus = self::STATUS_TIDAK_VALID;
        } elseif (!empty($verificationReasons)) {
            $accuracyStatus = self::STATUS_PERLU_VERIFIKASI;
        } else {
            $accuracyStatus = self::STATUS_VALID;
        }

        $dasarHukum = [
            'UU Nomor 22 Tahun 2022 tentang Pemasyarakatan (Hak Integrasi & Remisi)',
            'Permenkumham Nomor 3 Tahun 2018 (Syarat & Tata Cara Pemberian Remisi, Asimilasi, CMK, PB, CMB, CB)',
            'Permenkumham Nomor 18 Tahun 2019 (Perubahan atas Permenkumham No. 3 Tahun 2018)',
            'Permenkumham Nomor 7 Tahun 2022 (Perubahan Kedua atas Permenkumham No. 3 Tahun 2018)',
            'Permenkumham Nomor 16 Tahun 2023 (Perubahan Ketiga atas Permenkumham No. 3 Tahun 2018)',
        ];

        return [
            'status_akurasi' => $accuracyStatus,
            'tahap_1_utama' => $stage1,
            'tahap_2_pembanding_lolos' => empty($discrepancies),
            'selisih_pembanding' => $discrepancies,
            'alasan_verifikasi' => $verificationReasons,
            'dasar_hukum' => $dasarHukum,
            'keluaran_matematis' => [
                'sepertiga' => $stage1['sepertiga'],
                'seperdua' => $stage1['seperdua'],
                'duapertiga' => $stage1['duapertiga'],
                'ekspirasi_awal' => $stage1['ekspirasi_awal'],
                'ekspirasi_akhir' => $stage1['ekspirasi_akhir'],
            ],
            'verifikasi_hukum' => [
                'status_kelayakan_integrasi' => $primaryResult['kelayakan']['status_keseluruhan'],
                'syarat_substantif_terpenuhi' => $legalVerified,
                'catatan' => 'Hasil matematis yang benar tidak otomatis menjadi keputusan kelayakan PB/CB/CMB sebelum verifikasi substantif, administratif, dan sidang TPP.',
            ],
        ];
    }
}

