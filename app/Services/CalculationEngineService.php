<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Orkestrator Utama Mesin Perhitungan REMISI CALCULATOR.
 * Menggabungkan 5 service terpisah untuk menghasilkan perhitungan yang konsisten
 * antara Tampilan Web, PDF, dan Excel.
 */
class CalculationEngineService
{
    public function __construct(
        private readonly TeleramCalculationService $teleram,
        private readonly DetentionCalculationService $detention,
        private readonly RemissionCalculationService $remission,
        private readonly ExpirationCalculationService $expiration,
        private readonly EligibilityCalculationService $eligibility,
        private readonly LayeredValidationService $layeredValidation
    ) {}

    /**
     * Menjalankan perhitungan lengkap dan transparan.
     */
    public function calculateAll(array $input): array
    {
        $warnings = [];

        // 1. Konversi masa pidana (360/30/1)
        $tahun = (int) ($input['lama_pidana_tahun'] ?? 0);
        $bulan = (int) ($input['lama_pidana_bulan'] ?? 0);
        $hari = (int) ($input['lama_pidana_hari'] ?? 0);

        if ($tahun === 0 && $bulan === 0 && $hari === 0) {
            throw new InvalidArgumentException('Lama pidana tidak boleh 0 tahun 0 bulan 0 hari.');
        }

        $sentenceConv = $this->teleram->convertSentenceToDays($tahun, $bulan, $hari);
        $mapDays = (int) ($input['lama_pidana_map_hari'] ?? 0);

        // 2. Mode Penahanan & Tanggal Acuan
        $modePenahanan = $input['mode_penahanan'] ?? DetentionCalculationService::MODE_NORMAL;
        $refResolved = $this->detention->resolveReferenceDate($modePenahanan, [
            'tanggal_awal_penahanan' => $input['tanggal_awal_penahanan'] ?? null,
            'tanggal_penahanan_akhir' => $input['tanggal_penahanan_akhir'] ?? null,
            'tanggal_mulai_menjalani_putusan' => $input['tanggal_mulai_menjalani_putusan'] ?? null,
            'tanggal_putusan' => $input['tanggal_putusan'] ?? null,
            'tanggal_bht' => $input['tanggal_bht'] ?? null,
        ]);
        $warnings = array_merge($warnings, $refResolved['warnings']);

        // 3. Potong Tahanan (POTAH) - Otomatis atau Manual
        $potahMethod = $input['metode_potah'] ?? 'otomatis';
        if ($potahMethod === 'manual' && !empty($input['riwayat_penahanan'])) {
            $potahResult = $this->detention->calculateManualPotah($input['riwayat_penahanan']);
        } else {
            if (empty($input['tanggal_awal_penahanan']) || empty($input['tanggal_putusan'])) {
                $potahResult = $this->detention->calculateManualPotah([]);
                $warnings[] = 'Tanggal awal penahanan atau tanggal putusan belum lengkap untuk POTAH otomatis.';
            } else {
                $potahResult = $this->detention->calculateAutomaticPotah(
                    $input['tanggal_awal_penahanan'],
                    $input['tanggal_putusan'],
                    $input['jenis_penahanan_default'] ?? DetentionCalculationService::TYPE_RUTAN
                );
            }
        }

        if ($potahResult['overlap_terdeteksi']) {
            $warnings[] = 'Terdeteksi periode penahanan yang bersinggungan (overlap); sistem otomatis mencegah penghitungan hari ganda.';
        }

        // 4. Remisi (pisahkan usulan & disahkan, cegah duplikasi)
        $remissionResult = $this->remission->processRemissions($input['remisi'] ?? []);
        $warnings = array_merge($warnings, $remissionResult['peringatan_duplikasi']);

        // 5. Pecahan 1/3, 1/2, 2/3 (TELERAM 360/30 atau Kalender Tahun/Bulan Langsung)
        $metodePerhitungan = $input['metode_perhitungan'] ?? 'TELERAM_360';
        $fractions = $metodePerhitungan === 'KALENDER_FORMULIR'
            ? $this->teleram->calculateFractionsCalendarMode(
                $refResolved['tanggal_acuan'],
                $sentenceConv['total_hari'],
                $remissionResult['total_remisi_disahkan_hari']
            )
            : $this->teleram->calculateFractions(
                $refResolved['tanggal_acuan'],
                $sentenceConv['total_hari'],
                $remissionResult['total_remisi_disahkan_hari']
            );

        // 6. Ekspirasi Awal, Ekspirasi Akhir & Subsider
        if ($metodePerhitungan === 'KALENDER_FORMULIR') {
            $ekspirasiAwalCal = $this->teleram->addDaysAsCalendarYmd(
                $this->teleram->parseDate($refResolved['tanggal_acuan']),
                $sentenceConv['total_hari'] + $mapDays
            );
            $ekspirasiAkhirCal = $this->teleram->addDaysGregorian(
                $ekspirasiAwalCal,
                -$remissionResult['total_remisi_disahkan_hari'] + $potahResult['hari_pembantaran'] + $potahResult['hari_penangguhan']
            );
            $expirationResult = $this->expiration->calculate([
                'tanggal_putusan' => $refResolved['tanggal_acuan'],
                'total_hari_pidana' => $sentenceConv['total_hari'],
                'lama_pidana_map_hari' => $mapDays,
                'potah_hari' => 0,
                'remisi_disahkan_hari' => $remissionResult['total_remisi_disahkan_hari'],
                'hari_pembantaran' => $potahResult['hari_pembantaran'],
                'hari_penangguhan' => $potahResult['hari_penangguhan'],
                'tanggal_sk_terakhir_disahkan' => $remissionResult['tanggal_sk_terakhir_disahkan'],
                'subsider_denda' => $input['subsider_denda'] ?? [],
                'subsider_uang_pengganti' => $input['subsider_uang_pengganti'] ?? [],
                'subsider_restitusi' => $input['subsider_restitusi'] ?? [],
            ]);
            $expirationResult['ekspirasi_awal'] = $ekspirasiAwalCal->format('Y-m-d');
            $expirationResult['ekspirasi_akhir'] = $ekspirasiAkhirCal->format('Y-m-d');

            $directReleaseCal = $this->remission->checkDirectRelease(
                $expirationResult['ekspirasi_akhir'],
                $remissionResult['tanggal_sk_terakhir_disahkan']
            );
            $expirationResult['remisi_langsung_bebas'] = $directReleaseCal;

            $cursorCal = $directReleaseCal['langsung_bebas']
                ? $this->teleram->parseDate($directReleaseCal['tanggal_bebas'])
                : $ekspirasiAkhirCal;

            foreach (['denda', 'uang_pengganti', 'restitusi'] as $subKey) {
                $expirationResult['subsider'][$subKey]['tanggal_mulai'] = $cursorCal->format('Y-m-d');
                $cursorCal = $this->teleram->addDaysGregorian($cursorCal, $expirationResult['subsider'][$subKey]['total_hari']);
                $expirationResult['subsider'][$subKey]['tanggal_selesai'] = $cursorCal->format('Y-m-d');
            }
            $expirationResult['hasil_akhir_dengan_subsider'] = $cursorCal->format('Y-m-d');
        } else {
            $tanggalPutusanForExp = $input['tanggal_putusan'] ?? $refResolved['tanggal_acuan'];
            if (empty($input['tanggal_putusan'])) {
                $warnings[] = 'Tanggal putusan belum diisi; ekspirasi dihitung sementara menggunakan tanggal acuan.';
            }

            $expirationResult = $this->expiration->calculate([
                'tanggal_putusan' => $tanggalPutusanForExp,
                'total_hari_pidana' => $sentenceConv['total_hari'],
                'lama_pidana_map_hari' => $mapDays,
                'potah_hari' => $potahResult['total_hari_potah'],
                'remisi_disahkan_hari' => $remissionResult['total_remisi_disahkan_hari'],
                'hari_pembantaran' => $potahResult['hari_pembantaran'],
                'hari_penangguhan' => $potahResult['hari_penangguhan'],
                'tanggal_sk_terakhir_disahkan' => $remissionResult['tanggal_sk_terakhir_disahkan'],
                'subsider_denda' => $input['subsider_denda'] ?? [],
                'subsider_uang_pengganti' => $input['subsider_uang_pengganti'] ?? [],
                'subsider_restitusi' => $input['subsider_restitusi'] ?? [],
            ]);
        }

        if ($expirationResult['remisi_langsung_bebas']['langsung_bebas']) {
            $warnings[] = $expirationResult['remisi_langsung_bebas']['alasan'];
        }

        // 7. Kelayakan PB / CB / CMB
        $eligibilityResult = $this->eligibility->evaluate([
            'tanggal_evaluasi' => $input['tanggal_evaluasi'] ?? date('Y-m-d'),
            'total_hari_pidana' => $sentenceConv['total_hari'],
            'tanggal_2_3' => $fractions['duapertiga']['tanggal'],
            'ekspirasi_akhir' => $expirationResult['ekspirasi_akhir'],
            'remisi_disahkan_hari' => $remissionResult['total_remisi_disahkan_hari'],
            'syarat_substantif' => $input['syarat_substantif'] ?? [],
            'warnings' => $warnings,
        ]);

        // 8. Jejak & Rincian Langkah TELERAM (untuk modal CEK PERHITUNGAN TELERAM & PDF)
        $trace = [
            'dasar_aturan' => [
                'Konversi masa pidana: 1 tahun = 360 hari, 1 bulan = 30 hari, 1 hari = 1 hari.',
                'Pecahan 1/3, 1/2, 2/3 dibulatkan ke bawah (FLOOR) sebelum dikurangi remisi yang telah disahkan.',
                'Penambahan hari ke tanggal menggunakan kalender Gregorian / TELERAM (menangani Februari 28/29 & tahun kabisat).',
                'Potong Tahanan (POTAH) disajikan dalam satuan Bulan dan Hari (1 bulan = 30 hari), bukan tahun.',
            ],
            'langkah' => [
                [
                    'tahap' => '1. Tanggal Acuan & Mode Penahanan',
                    'detail' => $refResolved['alasan'] . ' Tanggal acuan: ' . $refResolved['tanggal_acuan'] . ' (' . $fractions['teleram_awal']['posisi'] . ').',
                ],
                [
                    'tahap' => '2. Konversi Masa Pidana',
                    'detail' => $sentenceConv['rumus'],
                ],
                [
                    'tahap' => '3. Potong Tahanan (POTAH)',
                    'detail' => "Metode {$potahMethod}: {$potahResult['total_hari_potah']} hari = {$potahResult['potah_bulan_hari']['label']}.",
                ],
                [
                    'tahap' => '4. Remisi Disahkan',
                    'detail' => "Total remisi disahkan: {$remissionResult['total_remisi_disahkan_hari']} hari ({$remissionResult['total_remisi_disahkan_label']}). Remisi usulan ({$remissionResult['total_remisi_usulan_hari']} hari) tidak mengurangi masa pidana final.",
                ],
                [
                    'tahap' => '5. Perhitungan 1/3 Masa Pidana',
                    'detail' => "{$fractions['sepertiga']['rumus']}. Tanggal hasil: {$fractions['sepertiga']['tanggal']} ({$fractions['sepertiga']['teleram']['posisi']}).",
                ],
                [
                    'tahap' => '6. Perhitungan 1/2 Masa Pidana',
                    'detail' => "{$fractions['seperdua']['rumus']}. Tanggal hasil: {$fractions['seperdua']['tanggal']} ({$fractions['seperdua']['teleram']['posisi']}).",
                ],
                [
                    'tahap' => '7. Perhitungan 2/3 Masa Pidana',
                    'detail' => "{$fractions['duapertiga']['rumus']}. Tanggal hasil: {$fractions['duapertiga']['tanggal']} ({$fractions['duapertiga']['teleram']['posisi']}).",
                ],
                [
                    'tahap' => '8. Perhitungan Ekspirasi',
                    'detail' => "Ekspirasi Awal: {$expirationResult['ekspirasi_awal']}. Dikurangi POTAH ({$potahResult['total_hari_potah']} hr) & Remisi ({$remissionResult['total_remisi_disahkan_hari']} hr) => Ekspirasi Akhir: {$expirationResult['ekspirasi_akhir']}. Hasil akhir dgn subsider: {$expirationResult['hasil_akhir_dengan_subsider']}.",
                ],
            ],
        ];

        // 9. Timeline Masa Pidana
        $timeline = $this->buildTimeline($input, $potahResult, $remissionResult, $fractions, $expirationResult, $eligibilityResult);

        // 2b. Resolusi Otomatis Tanggal BHT (dilarang menyamakan dengan tanggal putusan atau mengira-ngira)
        $resolvedBht = !empty($input['tanggal_bht']) ? (string) $input['tanggal_bht'] : null;
        $bhtInfo = [
            'tanggal_bht' => $resolvedBht,
            'status_bht' => $resolvedBht ? 'Terverifikasi' : 'Menunggu Verifikasi BHT',
            'sumber' => $input['bht_source'] ?? ($resolvedBht ? 'Database Perkara WBP' : 'Belum Tersedia'),
        ];

        $result = [
            'bht' => $bhtInfo,
            'konversi_pidana' => $sentenceConv,
            'mode_penahanan' => $refResolved,
            'potah' => $potahResult,
            'remisi' => $remissionResult,
            'teleram_pecahan' => $fractions,
            'ekspirasi' => $expirationResult,
            'kelayakan' => $eligibilityResult,
            'jejak_perhitungan' => $trace,
            'timeline' => $timeline,
            'peringatan' => $warnings,
        ];

        $result['validasi_berlapis'] = $this->layeredValidation->validate($input, $result);

        return $result;
    }

    private function buildTimeline(
        array $input,
        array $potah,
        array $remission,
        array $fractions,
        array $expiration,
        array $eligibility
    ): array {
        $nodes = [];

        $addNode = static function (string $key, string $label, ?string $date, string $category, string $detail) use (&$nodes): void {
            if ($date) {
                $nodes[] = [
                    'key' => $key,
                    'label' => $label,
                    'tanggal' => $date,
                    'kategori' => $category,
                    'detail' => $detail,
                ];
            }
        };

        $addNode('awal_penahanan', 'Awal Penahanan', $input['tanggal_awal_penahanan'] ?? null, 'penahanan', 'Tanggal pertama kali ditahan.');
        $addNode('putusan', 'Tanggal Putusan', $input['tanggal_putusan'] ?? null, 'perkara', 'Tanggal putusan pengadilan.');
        $addNode('bht', 'Tanggal BHT', $input['tanggal_bht'] ?? null, 'perkara', 'Tanggal putusan berkekuatan hukum tetap.');
        $addNode('menjalani', 'Mulai Menjalani Putusan', $input['tanggal_mulai_menjalani_putusan'] ?? null, 'penahanan', 'Tanggal mulai menjalani pidana.');

        foreach ($potah['rincian_periode'] as $p) {
            if ($p['jenis'] === DetentionCalculationService::TYPE_PEMBANTARAN) {
                $addNode(
                    'pembantaran_' . $p['index'],
                    'Pembantaran',
                    $p['tanggal_mulai'],
                    'jeda',
                    "Periode pembantaran {$p['tanggal_mulai']} s/d {$p['tanggal_selesai']} ({$p['hari_kalender_bruto']} hari)."
                );
            }
        }

        foreach ($remission['items'] as $r) {
            if ($r['status'] === RemissionCalculationService::STATUS_DISAHKAN && !empty($r['tanggal_sk'])) {
                $addNode(
                    'remisi_' . $r['nomor'],
                    $r['jenis_remisi'],
                    $r['tanggal_sk'],
                    'remisi',
                    "SK {$r['nomor_sk']}: {$r['total_hari']} hari."
                );
            }
        }

        $addNode('sepertiga', '1/3 Masa Pidana', $fractions['sepertiga']['tanggal'], 'pecahan', $fractions['sepertiga']['rumus']);
        $addNode('seperdua', '1/2 Masa Pidana', $fractions['seperdua']['tanggal'], 'pecahan', $fractions['seperdua']['rumus']);
        $addNode('duapertiga', '2/3 Masa Pidana', $fractions['duapertiga']['tanggal'], 'pecahan', $fractions['duapertiga']['rumus']);
        $addNode('pb_cb', 'Perkiraan PB / CB', $eligibility['pb']['tanggal_perkiraan'], 'usulan', "Status PB: {$eligibility['pb']['status']}.");
        $addNode('cmb', 'Perkiraan CMB', $eligibility['cmb']['tanggal_perkiraan'], 'usulan', "Status CMB: {$eligibility['cmb']['status']}.");
        $addNode('ekspirasi_akhir', 'Ekspirasi Akhir', $expiration['ekspirasi_akhir'], 'ekspirasi', 'Tanggal bebas murni setelah POTAH & Remisi.');

        usort($nodes, static fn (array $a, array $b) => strcmp($a['tanggal'], $b['tanggal']));

        return $nodes;
    }
}

