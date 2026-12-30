<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Mesin Perhitungan Kalender TELERAM (Tabel Kalender Pemasyarakatan).
 *
 * Referensi: Dokumen TELERAM (REGISTRASI - 2017, Schrikkeljaren 2000-2028)
 * dan Pedoman Kalkulator Ekspirasi SDP.
 */
class TeleramCalculationService
{
    public const DAYS_PER_YEAR = 360;
    public const DAYS_PER_MONTH = 30;

    /**
     * Mengonversi komponen pidana (tahun, bulan, hari) menjadi total hari pidana
     * menggunakan konversi baku 1 tahun = 360 hari, 1 bulan = 30 hari.
     */
    public function convertSentenceToDays(int $years, int $months, int $days): array
    {
        if ($years < 0 || $months < 0 || $days < 0) {
            throw new InvalidArgumentException('Komponen masa pidana tidak boleh bernilai negatif.');
        }

        $yearDays = $years * self::DAYS_PER_YEAR;
        $monthDays = $months * self::DAYS_PER_MONTH;
        $totalDays = $yearDays + $monthDays + $days;

        return [
            'tahun' => $years,
            'bulan' => $months,
            'hari' => $days,
            'konversi_tahun_hari' => $yearDays,
            'konversi_bulan_hari' => $monthDays,
            'total_hari' => $totalDays,
            'rumus' => "({$years} × 360) + ({$months} × 30) + {$days} = {$totalDays} hari",
        ];
    }

    /**
     * Mengonversi jumlah hari menjadi format (bulan, hari) menggunakan 1 bulan = 30 hari.
     * Digunakan untuk Potong Tahanan (POTAH) yang wajib dalam bulan & hari, bukan tahun.
     */
    public function convertDaysToMonthsAndDays(int $totalDays): array
    {
        $sign = $totalDays < 0 ? -1 : 1;
        $abs = abs($totalDays);
        $months = intdiv($abs, self::DAYS_PER_MONTH);
        $days = $abs % self::DAYS_PER_MONTH;

        return [
            'total_hari' => $totalDays,
            'bulan' => $months * $sign,
            'hari' => $days * $sign,
            'label' => "{$months} bulan {$days} hari",
        ];
    }

    /**
     * Menghitung pecahan 1/3, 1/2, dan 2/3 masa pidana dengan pembulatan ke bawah (FLOOR)
     * SEBELUM pengurangan remisi, lalu mengurangi remisi yang disahkan, lalu menambahkan
     * ke tanggal acuan menggunakan kalender Gregorian / TELERAM.
     */
    public function calculateFractions(
        string $referenceDate,
        int $totalSentenceDays,
        int $approvedRemissionDays
    ): array {
        $start = $this->parseDate($referenceDate);

        // Urutan operasi wajib: FLOOR terlebih dahulu, baru dikurangi remisi
        $rawOneThird = (int) floor($totalSentenceDays / 3);
        $rawOneHalf = (int) floor($totalSentenceDays / 2);
        $rawTwoThirds = (int) floor(($totalSentenceDays * 2) / 3);

        $netOneThird = $rawOneThird - $approvedRemissionDays;
        $netOneHalf = $rawOneHalf - $approvedRemissionDays;
        $netTwoThirds = $rawTwoThirds - $approvedRemissionDays;

        $dateOneThird = $this->addDaysGregorian($start, $netOneThird);
        $dateOneHalf = $this->addDaysGregorian($start, $netOneHalf);
        $dateTwoThirds = $this->addDaysGregorian($start, $netTwoThirds);

        return [
            'tanggal_acuan' => $start->format('Y-m-d'),
            'teleram_awal' => $this->locateInTeleram($start),
            'total_hari_pidana' => $totalSentenceDays,
            'total_remisi_disahkan' => $approvedRemissionDays,
            'sepertiga' => [
                'pecahan' => '1/3',
                'hari_kotor' => $rawOneThird,
                'remisi_hari' => $approvedRemissionDays,
                'sisa_hari' => $netOneThird,
                'tanggal' => $dateOneThird->format('Y-m-d'),
                'teleram' => $this->locateInTeleram($dateOneThird),
                'rumus' => "FLOOR({$totalSentenceDays} / 3) - {$approvedRemissionDays} = {$rawOneThird} - {$approvedRemissionDays} = {$netOneThird} hari",
            ],
            'seperdua' => [
                'pecahan' => '1/2',
                'hari_kotor' => $rawOneHalf,
                'remisi_hari' => $approvedRemissionDays,
                'sisa_hari' => $netOneHalf,
                'tanggal' => $dateOneHalf->format('Y-m-d'),
                'teleram' => $this->locateInTeleram($dateOneHalf),
                'rumus' => "FLOOR({$totalSentenceDays} / 2) - {$approvedRemissionDays} = {$rawOneHalf} - {$approvedRemissionDays} = {$netOneHalf} hari",
            ],
            'duapertiga' => [
                'pecahan' => '2/3',
                'hari_kotor' => $rawTwoThirds,
                'remisi_hari' => $approvedRemissionDays,
                'sisa_hari' => $netTwoThirds,
                'tanggal' => $dateTwoThirds->format('Y-m-d'),
                'teleram' => $this->locateInTeleram($dateTwoThirds),
                'rumus' => "FLOOR(({$totalSentenceDays} × 2) / 3) - {$approvedRemissionDays} = {$rawTwoThirds} - {$approvedRemissionDays} = {$netTwoThirds} hari",
            ],
        ];
    }

    /**
     * Menghitung pecahan 1/3, 1/2, dan 2/3 menggunakan Metode Kalender Tahun/Bulan Langsung
     * (sesuai formulir Daftar Usulan PB/CB Lapas).
     */
    public function calculateFractionsCalendarMode(
        string $referenceDate,
        int $totalSentenceDays,
        int $approvedRemissionDays
    ): array {
        $start = $this->parseDate($referenceDate);

        $rawOneThird = (int) floor($totalSentenceDays / 3);
        $rawOneHalf = (int) floor($totalSentenceDays / 2);
        $rawTwoThirds = (int) floor(($totalSentenceDays * 2) / 3);

        $netOneThird = $rawOneThird - $approvedRemissionDays;
        $netOneHalf = $rawOneHalf - $approvedRemissionDays;
        $netTwoThirds = $rawTwoThirds - $approvedRemissionDays;

        $dateOneThird = $this->addDaysAsCalendarYmd($start, $netOneThird);
        $dateOneHalf = $this->addDaysAsCalendarYmd($start, $netOneHalf);
        $dateTwoThirds = $this->addDaysAsCalendarYmd($start, $netTwoThirds);

        return [
            'tanggal_acuan' => $start->format('Y-m-d'),
            'teleram_awal' => $this->locateInTeleram($start),
            'total_hari_pidana' => $totalSentenceDays,
            'total_remisi_disahkan' => $approvedRemissionDays,
            'sepertiga' => [
                'pecahan' => '1/3',
                'hari_kotor' => $rawOneThird,
                'remisi_hari' => $approvedRemissionDays,
                'sisa_hari' => $netOneThird,
                'tanggal' => $dateOneThird->format('Y-m-d'),
                'teleram' => $this->locateInTeleram($dateOneThird),
                'rumus' => "Kalender YMD: {$this->formatYmdFromDays($netOneThird)} ({$netOneThird} hari) dari {$start->format('d/m/Y')}",
            ],
            'seperdua' => [
                'pecahan' => '1/2',
                'hari_kotor' => $rawOneHalf,
                'remisi_hari' => $approvedRemissionDays,
                'sisa_hari' => $netOneHalf,
                'tanggal' => $dateOneHalf->format('Y-m-d'),
                'teleram' => $this->locateInTeleram($dateOneHalf),
                'rumus' => "Kalender YMD: {$this->formatYmdFromDays($netOneHalf)} ({$netOneHalf} hari) dari {$start->format('d/m/Y')}",
            ],
            'duapertiga' => [
                'pecahan' => '2/3',
                'hari_kotor' => $rawTwoThirds,
                'remisi_hari' => $approvedRemissionDays,
                'sisa_hari' => $netTwoThirds,
                'tanggal' => $dateTwoThirds->format('Y-m-d'),
                'teleram' => $this->locateInTeleram($dateTwoThirds),
                'rumus' => "Kalender YMD: {$this->formatYmdFromDays($netTwoThirds)} ({$netTwoThirds} hari) dari {$start->format('d/m/Y')}",
            ],
        ];
    }

    public function addDaysAsCalendarYmd(CarbonImmutable $start, int $days): CarbonImmutable
    {
        $sign = $days < 0 ? -1 : 1;
        $abs = abs($days);
        $years = intdiv($abs, self::DAYS_PER_YEAR);
        $remainingDays = $abs % self::DAYS_PER_YEAR;

        if ($sign < 0) {
            return $start->subYears($years)->subDays($remainingDays);
        }

        return $start->addYears($years)->addDays($remainingDays);
    }

    private function formatYmdFromDays(int $days): string
    {
        $abs = abs($days);
        $y = intdiv($abs, self::DAYS_PER_YEAR);
        $m = intdiv($abs % self::DAYS_PER_YEAR, self::DAYS_PER_MONTH);
        $d = $abs % self::DAYS_PER_MONTH;
        return "{$y} Thn {$m} Bln {$d} Hr";
    }

    /**
     * Penambahan atau pengurangan hari menggunakan kalender Gregorian yang akurat
     * (menangani Februari 28/29 hari, tahun kabisat, pergantian bulan & tahun).
     */
    public function addDaysGregorian(CarbonImmutable $date, int $days): CarbonImmutable
    {
        return $days >= 0 ? $date->addDays($days) : $date->subDays(abs($days));
    }

    /**
     * Menghitung selisih hari kalender Gregorian antara dua tanggal.
     */
    public function diffDaysGregorian(string $startDate, string $endDate, bool $inclusive = false): int
    {
        $start = $this->parseDate($startDate);
        $end = $this->parseDate($endDate);

        if ($end->lt($start)) {
            throw new InvalidArgumentException("Tanggal akhir ({$endDate}) tidak boleh lebih awal dari tanggal awal ({$startDate}).");
        }

        $diff = (int) $start->diffInDays($end);
        return $inclusive ? $diff + 1 : $diff;
    }

    /**
     * Memetakan tanggal Gregorian ke koordinat tabel TELERAM (Grup Siklus 4 Tahun, Kolom 1-48, Baris 1-30).
     *
     * Dalam tabel TELERAM (Registrasi 2017):
     * - Siklus 4 tahun dimulai dari tahun L+2 (Grup 1: Kolom 1-12, 1 Jan di Kolom 1 Baris 1).
     * - Tahun L+3 (Grup 2: Kolom 13-24, 1 Jan di Kolom 13 Baris 6).
     * - Tahun Kabisat L / Schrikkeljaren (Grup 3: Kolom 25-36, 1 Jan di Kolom 25 Baris 11, 29 Feb di Kolom 27 Baris 9).
     * - Tahun L+1 (Grup 4: Kolom 37-48, 1 Jan di Kolom 37 Baris 17).
     */
    public function locateInTeleram(CarbonImmutable $date): array
    {
        $year = $date->year;
        $isLeap = $date->isLeapYear();

        // Cari tahun kabisat terdekat sebelumnya atau sama dengan $year (siklus 4 tahun)
        $mod = $year % 4;
        // Untuk tahun-tahun 2000-2099, kelipatan 4 adalah tahun kabisat (kecuali 2100)
        // Grup dalam TELERAM:
        // mod 2 -> Grup 1 (L+2, misal 2010, 2014, 2018, 2022, 2026) -> anchor 1 Jan = index 0 (Kol 1, Baris 1)
        // mod 3 -> Grup 2 (L+3, misal 2011, 2015, 2019, 2023, 2027) -> anchor 1 Jan = index 365 (Kol 13, Baris 6)
        // mod 0 -> Grup 3 (L, Schrikkeljaren, misal 2008, 2012, 2016, 2020, 2024) -> anchor 1 Jan = index 730 (Kol 25, Baris 11)
        // mod 1 -> Grup 4 (L+1, misal 2009, 2013, 2017, 2021, 2025) -> anchor 1 Jan = index 1096 (Kol 37, Baris 17)
        $groupMap = [
            2 => ['grup' => 1, 'label' => 'Tahun ke-1 (L+2)', 'jan1_offset' => 0],
            3 => ['grup' => 2, 'label' => 'Tahun ke-2 (L+3)', 'jan1_offset' => 365],
            0 => ['grup' => 3, 'label' => 'Tahun Kabisat (Schrikkeljaren)', 'jan1_offset' => 730],
            1 => ['grup' => 4, 'label' => 'Tahun ke-4 (L+1)', 'jan1_offset' => 1096],
        ];

        $info = $groupMap[$mod];
        $jan1 = CarbonImmutable::create($year, 1, 1);
        $dayOfYearZeroIndexed = (int) $jan1->diffInDays($date); // 0 untuk 1 Jan

        // Total offset dari awal tabel (Kol 1 Baris 1 = 0)
        $tableOffset = $info['jan1_offset'] + $dayOfYearZeroIndexed;
        $column = intdiv($tableOffset, 30) + 1;
        $row = ($tableOffset % 30) + 1;

        // Jika melewati 1440 (akhir siklus 4 tahun ke siklus berikutnya), wrap ke 1-48
        if ($column > 48) {
            $column = (($column - 1) % 48) + 1;
        }

        return [
            'tanggal' => $date->format('Y-m-d'),
            'tahun_kabisat' => $isLeap,
            'grup' => $info['grup'],
            'grup_label' => $info['label'],
            'kolom' => $column,
            'baris' => $row,
            'posisi' => "Grup {$info['grup']}, Kolom {$column}, Baris {$row}",
        ];
    }

    /**
     * Menghasilkan data grid lengkap TELERAM 48 kolom × 30 baris untuk tahun siklus tertentu
     * (misalnya berbasis tahun awal penahanan) agar petugas dapat memeriksa tabel secara visual.
     */
    public function generateTeleramGrid(int $baseCycleYear = 2026): array
    {
        // Cari tahun L+2 (mod 2) terdekat
        $offsetToL2 = (2 - ($baseCycleYear % 4) + 4) % 4;
        $startYear = $baseCycleYear + $offsetToL2 - ($offsetToL2 > 2 ? 4 : 0);
        $cursor = CarbonImmutable::create($startYear, 1, 1);

        $columns = [];
        for ($col = 1; $col <= 48; $col++) {
            $rows = [];
            for ($row = 1; $row <= 30; $row++) {
                $rows[] = [
                    'row' => $row,
                    'date' => $cursor->format('Y-m-d'),
                    'day' => $cursor->day,
                    'month' => $cursor->month,
                    'year' => $cursor->year,
                    'is_month_start' => $cursor->day === 1,
                    'is_leap_day' => $cursor->month === 2 && $cursor->day === 29,
                ];
                $cursor = $cursor->addDay();
            }
            $columns[] = [
                'column' => $col,
                'group' => intdiv($col - 1, 12) + 1,
                'rows' => $rows,
            ];
        }

        return $columns;
    }

    public function parseDate(string $date): CarbonImmutable
    {
        $parsed = CarbonImmutable::createFromFormat('Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException("Format tanggal tidak valid: {$date}. Gunakan YYYY-MM-DD.");
        }
        return $parsed->startOfDay();
    }
}

