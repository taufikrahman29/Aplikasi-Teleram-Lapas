<?php

namespace App\Services;

/**
 * Mesin Perhitungan Ekspirasi Awal, Ekspirasi Akhir, dan Subsider.
 */
class ExpirationCalculationService
{
    public function __construct(
        private readonly TeleramCalculationService $teleram,
        private readonly RemissionCalculationService $remissionService
    ) {}

    /**
     * Menghitung Ekspirasi Awal, Ekspirasi Akhir, dan rincian Subsider (Denda, Uang Pengganti, Restitusi).
     *
     * Rumus:
     * - Ekspirasi Awal = Tanggal Putusan + Lama Hukuman + Lama Hukuman MAP
     * - Ekspirasi Akhir = Ekspirasi Awal - Potah - Remisi Disahkan
     * - Subsider Denda, Subsider Uang Pengganti, Subsider Restitusi dihitung terpisah.
     */
    public function calculate(array $params): array
    {
        $tanggalPutusan = $this->teleram->parseDate($params['tanggal_putusan']);
        $lamaPidanaHari = (int) $params['total_hari_pidana'];
        $lamaMapHari = (int) ($params['lama_pidana_map_hari'] ?? 0);
        $potahHari = (int) ($params['potah_hari'] ?? 0);
        $remisiDisahkanHari = (int) ($params['remisi_disahkan_hari'] ?? 0);
        $pembantaranHari = (int) ($params['hari_pembantaran'] ?? 0);
        $penangguhanHari = (int) ($params['hari_penangguhan'] ?? 0);

        $ekspirasiAwal = $this->teleram->addDaysGregorian(
            $tanggalPutusan,
            $lamaPidanaHari + $lamaMapHari
        );

        // Ekspirasi Akhir = Ekspirasi Awal - Potah - Remisi + (pembantaran/penangguhan jika jeda)
        $ekspirasiAkhir = $this->teleram->addDaysGregorian(
            $ekspirasiAwal,
            -($potahHari + $remisiDisahkanHari) + $pembantaranHari + $penangguhanHari
        );

        // Cek remisi langsung bebas
        $directRelease = $this->remissionService->checkDirectRelease(
            $ekspirasiAkhir->format('Y-m-d'),
            $params['tanggal_sk_terakhir_disahkan'] ?? null
        );

        // Rincian Subsider (wajib dipisah, tidak boleh digabung tanpa rincian)
        $subsiderDenda = $this->buildSubsiderDetail(
            'Subsider Denda',
            $params['subsider_denda'] ?? []
        );
        $subsiderUp = $this->buildSubsiderDetail(
            'Subsider Uang Pengganti',
            $params['subsider_uang_pengganti'] ?? []
        );
        $subsiderRestitusi = $this->buildSubsiderDetail(
            'Subsider Restitusi',
            $params['subsider_restitusi'] ?? []
        );

        $totalSubsiderHari = $subsiderDenda['total_hari']
            + $subsiderUp['total_hari']
            + $subsiderRestitusi['total_hari'];

        $tanggalMulaiSubsider = $directRelease['langsung_bebas']
            ? $this->teleram->parseDate($directRelease['tanggal_bebas'])
            : $ekspirasiAkhir;

        $cursor = $tanggalMulaiSubsider;
        $subsiderDenda['tanggal_mulai'] = $cursor->format('Y-m-d');
        $cursor = $this->teleram->addDaysGregorian($cursor, $subsiderDenda['total_hari']);
        $subsiderDenda['tanggal_selesai'] = $cursor->format('Y-m-d');

        $subsiderUp['tanggal_mulai'] = $cursor->format('Y-m-d');
        $cursor = $this->teleram->addDaysGregorian($cursor, $subsiderUp['total_hari']);
        $subsiderUp['tanggal_selesai'] = $cursor->format('Y-m-d');

        $subsiderRestitusi['tanggal_mulai'] = $cursor->format('Y-m-d');
        $cursor = $this->teleram->addDaysGregorian($cursor, $subsiderRestitusi['total_hari']);
        $subsiderRestitusi['tanggal_selesai'] = $cursor->format('Y-m-d');

        $hasilAkhir = $cursor;

        return [
            'tanggal_putusan' => $tanggalPutusan->format('Y-m-d'),
            'lama_pidana_hari' => $lamaPidanaHari,
            'lama_pidana_map_hari' => $lamaMapHari,
            'ekspirasi_awal' => $ekspirasiAwal->format('Y-m-d'),
            'potah_hari' => $potahHari,
            'potah_label' => $this->teleram->convertDaysToMonthsAndDays($potahHari)['label'],
            'remisi_disahkan_hari' => $remisiDisahkanHari,
            'hari_pembantaran' => $pembantaranHari,
            'hari_penangguhan' => $penangguhanHari,
            'ekspirasi_akhir' => $ekspirasiAkhir->format('Y-m-d'),
            'remisi_langsung_bebas' => $directRelease,
            'subsider' => [
                'denda' => $subsiderDenda,
                'uang_pengganti' => $subsiderUp,
                'restitusi' => $subsiderRestitusi,
                'total_hari' => $totalSubsiderHari,
            ],
            'hasil_akhir_dengan_subsider' => $hasilAkhir->format('Y-m-d'),
        ];
    }

    private function buildSubsiderDetail(string $label, array $input): array
    {
        $tahun = (int) ($input['tahun'] ?? 0);
        $bulan = (int) ($input['bulan'] ?? 0);
        $hari = (int) ($input['hari'] ?? 0);
        $dibayar = (bool) ($input['sudah_dibayar'] ?? false);

        if ($dibayar) {
            return [
                'nama' => $label,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'hari' => $hari,
                'sudah_dibayar' => true,
                'total_hari' => 0,
                'label' => 'Sudah dibayar (0 hari)',
            ];
        }

        $conv = $this->teleram->convertSentenceToDays($tahun, $bulan, $hari);

        return [
            'nama' => $label,
            'tahun' => $tahun,
            'bulan' => $bulan,
            'hari' => $hari,
            'sudah_dibayar' => false,
            'total_hari' => $conv['total_hari'],
            'label' => "{$tahun} thn {$bulan} bln {$hari} hr ({$conv['total_hari']} hari)",
        ];
    }
}

