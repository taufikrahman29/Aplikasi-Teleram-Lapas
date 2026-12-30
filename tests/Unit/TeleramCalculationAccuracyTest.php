<?php

namespace Tests\Unit;

use App\Services\CalculationEngineService;
use App\Services\DetentionCalculationService;
use App\Services\EligibilityCalculationService;
use App\Services\ExpirationCalculationService;
use App\Services\RemissionCalculationService;
use App\Services\TeleramCalculationService;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Tests\TestCase;

class TeleramCalculationAccuracyTest extends TestCase
{
    private TeleramCalculationService $teleram;
    private DetentionCalculationService $detention;
    private RemissionCalculationService $remission;
    private ExpirationCalculationService $expiration;
    private EligibilityCalculationService $eligibility;
    private CalculationEngineService $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teleram = new TeleramCalculationService();
        $this->detention = new DetentionCalculationService($this->teleram);
        $this->remission = new RemissionCalculationService($this->teleram);
        $this->expiration = new ExpirationCalculationService($this->teleram, $this->remission);
        $this->eligibility = new EligibilityCalculationService($this->teleram);
        $this->engine = new CalculationEngineService(
            $this->teleram,
            $this->detention,
            $this->remission,
            $this->expiration,
            $this->eligibility,
            new \App\Services\LayeredValidationService($this->teleram)
        );
    }

    public function test_konversi_360_30_dan_golden_test_sepertiga(): void
    {
        // Contoh manual SDP:
        // Tanggal awal penahanan: 01/01/2010
        // Pidana: 5 tahun 3 bulan 5 hari = 1.895 hari
        // Remisi: 4 bulan 15 hari = 135 hari
        $conv = $this->teleram->convertSentenceToDays(5, 3, 5);
        $this->assertSame(1895, $conv['total_hari']);

        $rem = $this->teleram->convertSentenceToDays(0, 4, 15);
        $this->assertSame(135, $rem['total_hari']);

        $fractions = $this->teleram->calculateFractions('2010-01-01', 1895, 135);
        $this->assertSame(631, $fractions['sepertiga']['hari_kotor']);
        $this->assertSame(496, $fractions['sepertiga']['sisa_hari']);

        // Pada kalender Gregorian / tabel TELERAM (2010-01-01 + 496 hari = Grup 2, Kolom 17, Baris 17): 2011-05-12
        // Catatan: selisih 5 hari dari 17/05/2011 pada contoh teks (yang memakai aritmatika bulan 30 hari)
        // dicatat secara transparan tanpa menyembunyikan perbedaan.
        $this->assertSame('2011-05-12', $fractions['sepertiga']['tanggal']);
        $this->assertSame(2, $fractions['sepertiga']['teleram']['grup']);
        $this->assertSame(17, $fractions['sepertiga']['teleram']['kolom']);
        $this->assertSame(17, $fractions['sepertiga']['teleram']['baris']);
    }

    public function test_tahun_kabisat_dan_posisi_teleram_schrikkeljaren(): void
    {
        // 29 Februari 2024 harus valid dan berada di Grup 3 (Schrikkeljaren), Kolom 27, Baris 9
        $leapDate = CarbonImmutable::create(2024, 2, 29);
        $loc = $this->teleram->locateInTeleram($leapDate);
        $this->assertTrue($loc['tahun_kabisat']);
        $this->assertSame(3, $loc['grup']);
        $this->assertSame(27, $loc['kolom']);
        $this->assertSame(10, $loc['baris']);

        // Penambahan 1 hari dari 28 Feb 2024 -> 29 Feb 2024 (kabisat)
        $this->assertSame('2024-02-29', $this->teleram->addDaysGregorian(CarbonImmutable::create(2024, 2, 28), 1)->format('Y-m-d'));
        // Penambahan 1 hari dari 28 Feb 2025 -> 01 Mar 2025 (bukan kabisat)
        $this->assertSame('2025-03-01', $this->teleram->addDaysGregorian(CarbonImmutable::create(2025, 2, 28), 1)->format('Y-m-d'));
    }

    public function test_pergantian_bulan_dan_tahun(): void
    {
        $this->assertSame('2025-02-01', $this->teleram->addDaysGregorian(CarbonImmutable::create(2025, 1, 31), 1)->format('Y-m-d'));
        $this->assertSame('2025-05-01', $this->teleram->addDaysGregorian(CarbonImmutable::create(2025, 4, 30), 1)->format('Y-m-d'));
        $this->assertSame('2026-01-01', $this->teleram->addDaysGregorian(CarbonImmutable::create(2025, 12, 31), 1)->format('Y-m-d'));
    }

    public function test_pembulatan_floor_sepertiga_seperdua_duapertiga(): void
    {
        // 100 hari: 1/3 = 33, 1/2 = 50, 2/3 = 66
        $res = $this->teleram->calculateFractions('2025-01-01', 100, 0);
        $this->assertSame(33, $res['sepertiga']['hari_kotor']);
        $this->assertSame(50, $res['seperdua']['hari_kotor']);
        $this->assertSame(66, $res['duapertiga']['hari_kotor']);
    }

    public function test_potah_golden_example_1_jan_2009_to_2_jan_2010_is_12_bulan_6_hari(): void
    {
        $potah = $this->detention->calculateAutomaticPotah('2009-01-01', '2010-01-02');
        $this->assertSame(366, $potah['total_hari_potah']);
        $this->assertSame(12, $potah['potah_bulan_hari']['bulan']);
        $this->assertSame(6, $potah['potah_bulan_hari']['hari']);
        $this->assertSame('12 bulan 6 hari', $potah['potah_bulan_hari']['label']);
    }

    public function test_mode_penahanan_normal_dan_terputus_menggunakan_tanggal_acuan_berbeda(): void
    {
        $dates = [
            'tanggal_awal_penahanan' => '2024-01-01',
            'tanggal_penahanan_akhir' => '2024-06-01',
            'tanggal_mulai_menjalani_putusan' => '2024-08-01',
        ];

        $normal = $this->detention->resolveReferenceDate('normal', $dates);
        $terputus1 = $this->detention->resolveReferenceDate('terputus_1', $dates);
        $terputus2 = $this->detention->resolveReferenceDate('terputus_2', $dates);

        $this->assertSame('2024-01-01', $normal['tanggal_acuan']);
        $this->assertSame('2024-06-01', $terputus1['tanggal_acuan']);
        $this->assertSame('2024-08-01', $terputus2['tanggal_acuan']);
    }

    public function test_tahanan_rumah_dan_tahanan_kota_dengan_pembulatan(): void
    {
        // Tahanan Rumah 10 hari -> 10 / 3 = 3.33 -> dibulatkan ke bawah = 3 hari
        $rumah10 = $this->detention->calculateManualPotah([
            ['jenis' => 'rumah', 'tanggal_mulai' => '2025-01-01', 'tanggal_selesai' => '2025-01-11'],
        ]);
        $this->assertSame(3, $rumah10['total_hari_potah']);

        // Tahanan Rumah 11 hari -> 11 / 3 = 3.66 -> dibulatkan ke atas = 4 hari
        $rumah11 = $this->detention->calculateManualPotah([
            ['jenis' => 'rumah', 'tanggal_mulai' => '2025-01-01', 'tanggal_selesai' => '2025-01-12'],
        ]);
        $this->assertSame(4, $rumah11['total_hari_potah']);

        // Tahanan Kota 12 hari -> 12 / 5 = 2.4 -> dibulatkan ke bawah = 2 hari
        $kota12 = $this->detention->calculateManualPotah([
            ['jenis' => 'kota', 'tanggal_mulai' => '2025-01-01', 'tanggal_selesai' => '2025-01-13'],
        ]);
        $this->assertSame(2, $kota12['total_hari_potah']);

        // Tahanan Kota 13 hari -> 13 / 5 = 2.6 -> dibulatkan ke atas = 3 hari
        $kota13 = $this->detention->calculateManualPotah([
            ['jenis' => 'kota', 'tanggal_mulai' => '2025-01-01', 'tanggal_selesai' => '2025-01-14'],
        ]);
        $this->assertSame(3, $kota13['total_hari_potah']);
    }

    public function test_pembantaran_penangguhan_dan_overlap_tidak_menghitung_ganda(): void
    {
        // Periode 1: Rutan 1 Jan s/d 21 Jan (20 hari)
        // Periode 2: Rutan 11 Jan s/d 31 Jan (20 hari, overlap 10 hari!)
        // Periode 3: Pembantaran 25 Jan s/d 31 Jan (6 hari, memutus potah pada hari itu)
        $res = $this->detention->calculateManualPotah([
            ['jenis' => 'rutan', 'tanggal_mulai' => '2025-01-01', 'tanggal_selesai' => '2025-01-21'],
            ['jenis' => 'rutan', 'tanggal_mulai' => '2025-01-11', 'tanggal_selesai' => '2025-01-31'],
            ['jenis' => 'pembantaran', 'tanggal_mulai' => '2025-01-25', 'tanggal_selesai' => '2025-01-31'],
        ]);

        $this->assertTrue($res['overlap_terdeteksi']);
        $this->assertSame(30, $res['total_hari_kalender_unik']);
        $this->assertSame(6, $res['hari_pembantaran']);
        $this->assertSame(24, $res['total_hari_potah']);
    }

    public function test_remisi_usulan_tidak_mengurangi_pidana_dan_cegah_duplikasi(): void
    {
        $res = $this->remission->processRemissions([
            ['jenis_remisi' => 'Remisi Umum', 'tahun' => 0, 'bulan' => 1, 'hari' => 0, 'nomor_sk' => 'SK-01', 'tanggal_sk' => '2025-08-17', 'status' => 'disahkan'],
            ['jenis_remisi' => 'Remisi Umum', 'tahun' => 0, 'bulan' => 1, 'hari' => 0, 'nomor_sk' => 'SK-01', 'tanggal_sk' => '2025-08-17', 'status' => 'disahkan'],
            ['jenis_remisi' => 'Remisi Khusus', 'tahun' => 0, 'bulan' => 2, 'hari' => 0, 'nomor_sk' => 'SK-02', 'tanggal_sk' => '2025-04-01', 'status' => 'usulan'],
        ]);

        $this->assertSame(30, $res['total_remisi_disahkan_hari']);
        $this->assertSame(60, $res['total_remisi_usulan_hari']);
        $this->assertNotEmpty($res['peringatan_duplikasi']);
    }

    public function test_remisi_langsung_bebas_dan_ekspirasi_subsider_terpisah(): void
    {
        $exp = $this->expiration->calculate([
            'tanggal_putusan' => '2025-01-01',
            'total_hari_pidana' => 180,
            'potah_hari' => 30,
            'remisi_disahkan_hari' => 60,
            'tanggal_sk_terakhir_disahkan' => '2025-08-17',
            'subsider_denda' => ['tahun' => 0, 'bulan' => 1, 'hari' => 0],
            'subsider_uang_pengganti' => ['tahun' => 0, 'bulan' => 2, 'hari' => 0],
            'subsider_restitusi' => ['tahun' => 0, 'bulan' => 0, 'hari' => 15],
        ]);

        // Ekspirasi awal: 2025-01-01 + 180 = 2025-06-30
        $this->assertSame('2025-06-30', $exp['ekspirasi_awal']);
        // Ekspirasi akhir: 2025-06-30 - 90 = 2025-04-01 (<= SK 2025-08-17 -> langsung bebas pada tanggal SK)
        $this->assertSame('2025-04-01', $exp['ekspirasi_akhir']);
        $this->assertTrue($exp['remisi_langsung_bebas']['langsung_bebas']);
        $this->assertSame('2025-08-17', $exp['remisi_langsung_bebas']['tanggal_bebas']);

        // Subsider terpisah: 30 + 60 + 15 = 105 hari
        $this->assertSame(30, $exp['subsider']['denda']['total_hari']);
        $this->assertSame(60, $exp['subsider']['uang_pengganti']['total_hari']);
        $this->assertSame(15, $exp['subsider']['restitusi']['total_hari']);
        $this->assertSame(105, $exp['subsider']['total_hari']);
    }

    public function test_kelayakan_tidak_otomatis_layak_tanpa_verifikasi_substantif(): void
    {
        $eval = $this->eligibility->evaluate([
            'tanggal_evaluasi' => '2026-01-01',
            'total_hari_pidana' => 720,
            'tanggal_2_3' => '2025-12-01', // Sudah lewat 2/3
            'ekspirasi_akhir' => '2026-06-01',
            'remisi_disahkan_hari' => 30,
            'syarat_substantif' => [
                'kelakuan_baik' => false,
                'dokumen_administratif_lengkap' => false,
                'verifikasi_petugas' => false,
            ],
        ]);

        $this->assertTrue($eval['pb']['memenuhi_syarat_waktu']);
        $this->assertNotSame(EligibilityCalculationService::STATUS_SUDAH_DIVERIFIKASI, $eval['pb']['status']);
        $this->assertSame(EligibilityCalculationService::STATUS_MENUNGGU_VERIFIKASI_ADMIN, $eval['pb']['status']);
    }

    public function test_data_tidak_lengkap_atau_tidak_konsisten_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->engine->calculateAll([
            'lama_pidana_tahun' => 0,
            'lama_pidana_bulan' => 0,
            'lama_pidana_hari' => 0,
        ]);
    }
}
