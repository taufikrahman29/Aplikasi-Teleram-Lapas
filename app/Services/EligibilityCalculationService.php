<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Mesin Perhitungan Kelayakan Usulan PB, CB, dan CMB.
 *
 * PRINSIP WAJIB:
 * Tidak boleh otomatis menyatakan WBP berhak menerima PB, CB, atau CMB
 * hanya berdasarkan tanggal 2/3. Wajib memeriksa persyaratan substantif
 * dan administratif sesuai ketentuan yang berlaku.
 */
class EligibilityCalculationService
{
    public const STATUS_BELUM_MEMENUHI_WAKTU = 'Belum memenuhi syarat waktu';
    public const STATUS_MEMENUHI_WAKTU = 'Memenuhi syarat waktu';
    public const STATUS_MENUNGGU_VERIFIKASI_ADMIN = 'Menunggu verifikasi administrasi';
    public const STATUS_MEMERLUKAN_PEMERIKSAAN_PETUGAS = 'Memerlukan pemeriksaan petugas';
    public const STATUS_SUDAH_DIVERIFIKASI = 'Sudah diverifikasi';
    public const STATUS_BELUM_TERVERIFIKASI = 'BELUM TERVERIFIKASI';

    public function __construct(
        private readonly TeleramCalculationService $teleram
    ) {}

    /**
     * Mengevaluasi kelayakan PB, CB, dan CMB berdasarkan tanggal hasil perhitungan,
     * syarat waktu minimum, kelengkapan syarat substantif & administratif, serta verifikasi petugas.
     */
    public function evaluate(array $params): array
    {
        $asOfDate = $this->teleram->parseDate($params['tanggal_evaluasi'] ?? date('Y-m-d'));
        $totalSentenceDays = (int) $params['total_hari_pidana'];
        $dateTwoThirds = $this->teleram->parseDate($params['tanggal_2_3']);
        $dateExpiration = $this->teleram->parseDate($params['ekspirasi_akhir']);
        $approvedRemissionDays = (int) ($params['remisi_disahkan_hari'] ?? 0);

        $warnings = $params['warnings'] ?? [];

        // Syarat substantif & administratif dari checklist petugas
        $substantive = $params['syarat_substantif'] ?? [];
        $kelakuanBaik = (bool) ($substantive['kelakuan_baik'] ?? false);
        $programPembinaan = (bool) ($substantive['mengikuti_program_pembinaan'] ?? false);
        $penurunanRisiko = (bool) ($substantive['penurunan_risiko'] ?? false);
        $dokumenLengkap = (bool) ($substantive['dokumen_administratif_lengkap'] ?? false);
        $verifiedByOfficer = (bool) ($substantive['verifikasi_petugas'] ?? false);

        $allSubstantiveMet = $kelakuanBaik && $programPembinaan && $penurunanRisiko;

        // 1. Evaluasi Pembebasan Bersyarat (PB): 2/3 masa pidana, minimal menjalani 9 bulan (270 hari)
        $pbMin9MonthsMet = $totalSentenceDays >= 270; // Catatan: jika pidana < 9 bulan, PB tidak relevan (CB)
        $pbTimeMet = $asOfDate->gte($dateTwoThirds) && $pbMin9MonthsMet;
        $pbStatus = $this->determineStatus($pbTimeMet, $allSubstantiveMet, $dokumenLengkap, $verifiedByOfficer, $warnings);

        // 2. Evaluasi Cuti Bersyarat (CB): Umumnya untuk pidana <= 1 tahun 6 bulan (540 hari) & telah menjalani 2/3
        $cbEligibleSentence = $totalSentenceDays <= 540;
        $cbTimeMet = $cbEligibleSentence && $asOfDate->gte($dateTwoThirds);
        $cbStatus = $cbEligibleSentence
            ? $this->determineStatus($cbTimeMet, $allSubstantiveMet, $dokumenLengkap, $verifiedByOfficer, $warnings)
            : self::STATUS_BELUM_TERVERIFIKASI;

        // 3. Evaluasi Cuti Menjelang Bebas (CMB): 2/3 masa pidana dan lama CMB sebesar remisi terakhir (maksimal 6 bulan = 180 hari)
        $cmbDurationDays = min(180, max(0, $approvedRemissionDays));
        $cmbEstimatedDate = $this->teleram->addDaysGregorian($dateExpiration, -$cmbDurationDays);
        $cmbTimeMet = $asOfDate->gte($dateTwoThirds) && $asOfDate->gte($cmbEstimatedDate);
        $cmbStatus = $this->determineStatus($cmbTimeMet, $allSubstantiveMet, $dokumenLengkap, $verifiedByOfficer, $warnings);

        // Status keseluruhan
        $overallStatus = $this->determineStatus(
            $pbTimeMet || $cbTimeMet || $cmbTimeMet,
            $allSubstantiveMet,
            $dokumenLengkap,
            $verifiedByOfficer,
            $warnings
        );

        return [
            'tanggal_evaluasi' => $asOfDate->format('Y-m-d'),
            'status_keseluruhan' => $overallStatus,
            'peringatan' => $warnings,
            'catatan_hukum' => 'Hasil sistem merupakan alat bantu hitung administratif, bukan keputusan hukum final. Penetapan PB/CB/CMB wajib melalui verifikasi substantif, administratif, dan sidang TPP.',
            'pb' => [
                'program' => 'Pembebasan Bersyarat (PB)',
                'tanggal_perkiraan' => $dateTwoThirds->format('Y-m-d'),
                'memenuhi_syarat_waktu' => $pbTimeMet,
                'catatan_syarat_waktu' => $pbMin9MonthsMet
                    ? 'Berdasarkan 2/3 masa pidana.'
                    : 'Masa pidana di bawah 9 bulan (270 hari), periksa kelayakan CB.',
                'status' => $pbStatus,
            ],
            'cb' => [
                'program' => 'Cuti Bersyarat (CB)',
                'tanggal_perkiraan' => $dateTwoThirds->format('Y-m-d'),
                'memenuhi_syarat_waktu' => $cbTimeMet,
                'catatan_syarat_waktu' => $cbEligibleSentence
                    ? 'Pidana <= 1 tahun 6 bulan (540 hari), mengacu 2/3 masa pidana.'
                    : 'Pidana > 1 tahun 6 bulan (540 hari); ketentuan CB umum memerlukan pemeriksaan khusus petugas.',
                'status' => $cbStatus,
            ],
            'cmb' => [
                'program' => 'Cuti Menjelang Bebas (CMB)',
                'tanggal_perkiraan' => $cmbEstimatedDate->format('Y-m-d'),
                'durasi_maksimal_hari' => $cmbDurationDays,
                'memenuhi_syarat_waktu' => $cmbTimeMet,
                'catatan_syarat_waktu' => "Mengacu ekspirasi akhir dikurangi maksimal 6 bulan/remisi ({$cmbDurationDays} hari).",
                'status' => $cmbStatus,
            ],
            'checklist_verifikasi' => [
                'kelakuan_baik' => $kelakuanBaik,
                'mengikuti_program_pembinaan' => $programPembinaan,
                'penurunan_risiko' => $penurunanRisiko,
                'dokumen_administratif_lengkap' => $dokumenLengkap,
                'verifikasi_petugas' => $verifiedByOfficer,
            ],
        ];
    }

    private function determineStatus(
        bool $timeMet,
        bool $substantiveMet,
        bool $docsComplete,
        bool $verifiedByOfficer,
        array $warnings
    ): string {
        if (!empty($warnings)) {
            return self::STATUS_MEMERLUKAN_PEMERIKSAAN_PETUGAS;
        }
        if (!$timeMet) {
            return self::STATUS_BELUM_MEMENUHI_WAKTU;
        }
        if (!$docsComplete || !$substantiveMet) {
            return self::STATUS_MENUNGGU_VERIFIKASI_ADMIN;
        }
        if (!$verifiedByOfficer) {
            return self::STATUS_MEMERLUKAN_PEMERIKSAAN_PETUGAS;
        }
        return self::STATUS_SUDAH_DIVERIFIKASI;
    }
}

