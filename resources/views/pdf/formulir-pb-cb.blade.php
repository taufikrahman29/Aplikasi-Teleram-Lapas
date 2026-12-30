<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Perhitungan Usulan PB / CB - {{ $inmate->nomor_register }}</title>
    <style>
        @page { margin: 12mm 16mm; size: A4 portrait; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9.2pt;
            color: #000000;
            background: #ffffff;
            line-height: 1.32;
            margin: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1.5px 2px; vertical-align: top; }
        .lbl { width: 32%; }
        .sep { width: 3%; text-align: center; }
        .val { width: 65%; border-bottom: 1px dotted #000000; }
        .val-clean { width: 65%; }
        .title { font-weight: bold; font-size: 9.8pt; }
        .hr { border-top: 1px solid #000000; margin: 7px 0; }
        .hr-dash { border-top: 1px dashed #000000; margin: 3px 0; }
        .section-bold { font-weight: bold; }
        .indent { padding-left: 16px; }
        .mt-6 { margin-top: 6px; }
        .mt-8 { margin-top: 8px; }
        .num-box { display: inline-block; min-width: 24px; text-align: center; border-bottom: 1px dotted #000; }
        .date-line { border-bottom: 1px dotted #000000; display: inline-block; min-width: 180px; font-weight: bold; }
        .footer-note { margin-top: 10px; font-size: 7.5pt; color: #333333; border-top: 1px dotted #666; padding-top: 4px; }
    </style>
</head>
<body>
@php
    $fmt = static function (?string $d): string {
        if (!$d) return '.... - .... - ........';
        $p = explode('-', substr($d, 0, 10));
        return count($p) === 3 ? "{$p[2]} - {$p[1]} - {$p[0]}" : $d;
    };
    $splitYmd = static function (int $days): array {
        $abs = abs($days);
        $y = intdiv($abs, 360);
        $m = intdiv($abs % 360, 30);
        $d = $abs % 30;
        return ['y' => $y, 'm' => $m, 'd' => $d];
    };

    $totalRemDays = (int) ($result['remisi']['total_remisi_disahkan_hari'] ?? 0);
    $remYmd = $splitYmd($totalRemDays);
    $totalRemMonths = ($remYmd['y'] * 12) + $remYmd['m'];

    $f13 = $result['teleram_pecahan']['sepertiga'] ?? [];
    $f12 = $result['teleram_pecahan']['seperdua'] ?? [];
    $f23 = $result['teleram_pecahan']['duapertiga'] ?? [];

    $k13 = $splitYmd((int) ($f13['hari_kotor'] ?? 0));
    $s13 = $splitYmd((int) ($f13['sisa_hari'] ?? 0));
    $k12 = $splitYmd((int) ($f12['hari_kotor'] ?? 0));
    $s12 = $splitYmd((int) ($f12['sisa_hari'] ?? 0));
    $k23 = $splitYmd((int) ($f23['hari_kotor'] ?? 0));
    $s23 = $splitYmd((int) ($f23['sisa_hari'] ?? 0));

    $remItems = collect($result['remisi']['items'] ?? [])->where('status', 'disahkan')->values();
    $rowsCount = max(5, $remItems->count());

    $subDenda = $result['ekspirasi']['subsider']['denda'] ?? null;
    $dendaText = ($inmate->pidana_denda > 0 ? 'Rp ' . number_format((float)$inmate->pidana_denda, 0, ',', '.') : '-');
    if ($subDenda && ($subDenda['total_hari'] ?? 0) > 0) {
        $dendaText .= ' / ' . $subDenda['bulan'] . ' Bulan ' . ($subDenda['hari'] > 0 ? $subDenda['hari'] . ' Hari' : '');
    }
@endphp

<table>
    <tr>
        <td class="lbl">DAFTAR</td>
        <td class="sep">:</td>
        <td class="val-clean title">Perhitungan Usulan Pembebasan Bersyarat / Cuti Bersyarat.</td>
    </tr>
    <tr>
        <td class="lbl"></td>
        <td class="sep"></td>
        <td class="val"><strong>a.n. {{ $inmate->nama_lengkap }} {{ $inmate->bin_binti }}</strong></td>
    </tr>
    <tr>
        <td class="lbl indent">No. Register</td>
        <td class="sep">:</td>
        <td class="val">{{ $inmate->nomor_register }}</td>
    </tr>
    <tr>
        <td class="lbl indent">Perkara</td>
        <td class="sep">:</td>
        <td class="val">{{ $inmate->jenis_perkara }}</td>
    </tr>
    <tr>
        <td class="lbl indent">Pidana</td>
        <td class="sep">:</td>
        <td class="val">{{ $inmate->lama_pidana_tahun }} Tahun {{ $inmate->lama_pidana_bulan }} Bulan {{ $inmate->lama_pidana_hari > 0 ? $inmate->lama_pidana_hari . ' Hari' : '' }}</td>
    </tr>
    <tr>
        <td class="lbl indent">No. Pidana</td>
        <td class="sep">:</td>
        <td class="val">{{ $inmate->nomor_putusan ?? '-' }}</td>
    </tr>
    <tr>
        <td class="lbl indent">Denda / Subsider</td>
        <td class="sep">:</td>
        <td class="val">{{ $dendaText }}</td>
    </tr>
    <tr>
        <td class="lbl indent">Tanggal Ekspirasi</td>
        <td class="sep">:</td>
        <td class="val"><strong>{{ $fmt($result['ekspirasi']['ekspirasi_awal'] ?? null) }}</strong></td>
    </tr>
    <tr>
        <td class="lbl indent">Tgl 2/3 SDP</td>
        <td class="sep">:</td>
        <td class="val">{{ $fmt($f23['tanggal'] ?? null) }}</td>
    </tr>
</table>

<div class="hr"></div>

<table>
    <tr>
        <td class="lbl">Ditahan</td>
        <td class="sep">:</td>
        <td class="val">{{ $fmt($inmate->tanggal_awal_penahanan?->format('Y-m-d')) }}</td>
    </tr>
    <tr>
        <td class="lbl">Diputus</td>
        <td class="sep">:</td>
        <td class="val">{{ $fmt($inmate->tanggal_putusan?->format('Y-m-d')) }}</td>
    </tr>
</table>

<div class="mt-6"></div>

<table>
    @for($i = 0; $i < $rowsCount; $i++)
        @php $r = $remItems->get($i); @endphp
        <tr>
            <td class="lbl">Remisi <span style="border-bottom: 1px dotted #000; display:inline-block; min-width: 115px;">{{ $r ? $r['jenis_remisi'] : '' }}</span></td>
            <td class="sep">:</td>
            <td class="val-clean">
                <span class="num-box">{{ $r && $r['tahun'] > 0 ? $r['tahun'] : '' }}</span> Tahun
                <span class="num-box">{{ $r ? ($r['bulan'] > 0 ? $r['bulan'] : '') : '' }}</span> Bulan
                <span class="num-box">{{ $r ? ($r['hari'] > 0 ? $r['hari'] : '') : '' }}</span> Hari.
            </td>
        </tr>
    @endfor
    <tr>
        <td class="lbl section-bold">TOTAL REMISI</td>
        <td class="sep">:</td>
        <td class="val-clean section-bold">
            <span class="num-box">{{ $totalRemMonths }}</span> BULAN
            <span class="num-box">{{ $remYmd['d'] }}</span> HARI
            ({{ $remYmd['y'] }} Tahun {{ $remYmd['m'] }} Bulan {{ $remYmd['d'] }} Hari)
        </td>
    </tr>
</table>

<div class="mt-6"></div>

<table>
    <tr>
        <td class="lbl section-bold">Pidana</td>
        <td class="sep">:</td>
        <td class="val-clean">
            <span class="num-box">{{ $inmate->lama_pidana_tahun }}</span> Tahun
            <span class="num-box">{{ $inmate->lama_pidana_bulan }}</span> Bulan
            <span class="num-box">{{ $inmate->lama_pidana_hari }}</span> Hari
        </td>
    </tr>
</table>

{{-- A. 1/3 MASA PIDANA --}}
<div class="mt-8">
    <table>
        <tr>
            <td class="lbl section-bold">1/3 Masa Pidana</td>
            <td class="sep">:</td>
            <td class="val-clean">1/3 × {{ $inmate->lama_pidana_tahun }} Tahun {{ $inmate->lama_pidana_bulan }} Bulan {{ $inmate->lama_pidana_hari }} Hari = <strong>{{ $k13['y'] }} Tahun {{ $k13['m'] }} Bulan {{ $k13['d'] }} Hari</strong></td>
        </tr>
        <tr>
            <td class="lbl">1/3 Pidana - Remisi</td>
            <td class="sep">:</td>
            <td class="val-clean">{{ $k13['y'] }} Thn {{ $k13['m'] }} Bln {{ $k13['d'] }} Hr &minus; {{ $remYmd['y'] }} Thn {{ $remYmd['m'] }} Bln {{ $remYmd['d'] }} Hr</td>
        </tr>
        <tr>
            <td class="lbl"></td>
            <td class="sep">:</td>
            <td class="val-clean"><strong>{{ $s13['y'] }} Tahun {{ $s13['m'] }} Bulan {{ $s13['d'] }} Hari</strong></td>
        </tr>
        <tr>
            <td class="lbl"></td>
            <td class="sep">:</td>
            <td class="val-clean"><span class="date-line">{{ $fmt($f13['tanggal'] ?? null) }}</span></td>
        </tr>
    </table>
</div>

{{-- B. 1/2 MASA PIDANA --}}
<div class="mt-8">
    <table>
        <tr>
            <td class="lbl section-bold">1/2 Masa Pidana</td>
            <td class="sep">:</td>
            <td class="val-clean">1/2 × {{ $inmate->lama_pidana_tahun }} Tahun {{ $inmate->lama_pidana_bulan }} Bulan {{ $inmate->lama_pidana_hari }} Hari = <strong>{{ $k12['y'] }} Tahun {{ $k12['m'] }} Bulan {{ $k12['d'] }} Hari</strong></td>
        </tr>
        <tr>
            <td class="lbl">1/2 Pidana - Remisi</td>
            <td class="sep">:</td>
            <td class="val-clean">{{ $k12['y'] }} Thn {{ $k12['m'] }} Bln {{ $k12['d'] }} Hr &minus; {{ $remYmd['y'] }} Thn {{ $remYmd['m'] }} Bln {{ $remYmd['d'] }} Hr</td>
        </tr>
        <tr>
            <td class="lbl"></td>
            <td class="sep">:</td>
            <td class="val-clean"><strong>{{ $s12['y'] }} Tahun {{ $s12['m'] }} Bulan {{ $s12['d'] }} Hari</strong></td>
        </tr>
        <tr>
            <td class="lbl"></td>
            <td class="sep">:</td>
            <td class="val-clean"><span class="date-line">{{ $fmt($f12['tanggal'] ?? null) }}</span></td>
        </tr>
    </table>
</div>

{{-- C. 2/3 MASA PIDANA --}}
<div class="mt-8">
    <table>
        <tr>
            <td class="lbl section-bold">2/3 Masa Pidana</td>
            <td class="sep">:</td>
            <td class="val-clean">2/3 × {{ $inmate->lama_pidana_tahun }} Tahun {{ $inmate->lama_pidana_bulan }} Bulan {{ $inmate->lama_pidana_hari }} Hari = <strong>{{ $k23['y'] }} Tahun {{ $k23['m'] }} Bulan {{ $k23['d'] }} Hari</strong></td>
        </tr>
        <tr>
            <td class="lbl">2/3 Pidana - Remisi</td>
            <td class="sep">:</td>
            <td class="val-clean">{{ $k23['y'] }} Thn {{ $k23['m'] }} Bln {{ $k23['d'] }} Hr &minus; {{ $remYmd['y'] }} Thn {{ $remYmd['m'] }} Bln {{ $remYmd['d'] }} Hr</td>
        </tr>
        <tr>
            <td class="lbl"></td>
            <td class="sep">:</td>
            <td class="val-clean"><strong>{{ $s23['y'] }} Tahun {{ $s23['m'] }} Bulan {{ $s23['d'] }} Hari</strong></td>
        </tr>
        <tr>
            <td class="lbl"></td>
            <td class="sep">:</td>
            <td class="val-clean"><span class="date-line">{{ $fmt($f23['tanggal'] ?? null) }}</span></td>
        </tr>
    </table>
</div>

<div class="hr"></div>

<table>
    <tr>
        <td class="lbl section-bold">Ekspirasi PB / CMB / CB</td>
        <td class="sep">:</td>
        <td class="val">
            <strong>{{ $fmt($f23['tanggal'] ?? null) }}</strong>
            @if(($subDenda['total_hari'] ?? 0) > 0)
                + {{ $subDenda['bulan'] }} bln subsider
            @endif
        </td>
    </tr>
    <tr>
        <td class="lbl section-bold">Ekspirasi Setelah Remisi</td>
        <td class="sep">:</td>
        <td class="val">
            <strong>{{ $fmt($result['ekspirasi']['ekspirasi_akhir'] ?? null) }}</strong>
            @if(($result['ekspirasi']['subsider']['total_hari'] ?? 0) > 0)
                + subsider = <strong>{{ $fmt($result['ekspirasi']['hasil_akhir_dengan_subsider'] ?? null) }}</strong>
            @endif
        </td>
    </tr>
</table>

<div class="footer-note">
    Metode: {{ $calculation->metode_perhitungan }} |
    Status Akurasi: <strong>{{ $result['validasi_berlapis']['status_akurasi'] ?? 'PERLU VERIFIKASI' }}</strong> |
    Status Kelayakan Integrasi: {{ $result['kelayakan']['status_keseluruhan'] ?? '-' }} |
    Petugas: {{ $calculation->officer?->name ?? '-' }} ({{ $generatedAt }})
</div>
</body>
</html>

