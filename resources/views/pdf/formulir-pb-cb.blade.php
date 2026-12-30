<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir Perhitungan Usulan PB / CB - {{ $inmate->nomor_register }}</title>
    <style>
        @page { margin: 12mm 16mm; size: A4 portrait; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 9pt;
            color: #000000;
            background: #ffffff;
            line-height: 1.3;
            margin: 0;
        }
        .header-title {
            text-align: center;
            font-weight: bold;
            font-size: 10pt;
            border-bottom: 2px solid #000000;
            padding-bottom: 4px;
            margin-bottom: 8px;
        }
        .sec-title {
            font-weight: bold;
            font-size: 9pt;
            text-transform: uppercase;
            margin: 8px 0 4px 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .id-table td { padding: 1.5px 2px; vertical-align: top; }
        .lbl { width: 28%; }
        .sep { width: 3%; }
        .val { width: 69%; border-bottom: 1px dotted #000000; }
        .rem-table { border: 1px solid #000000; margin-top: 4px; }
        .rem-table th, .rem-table td { border: 1px solid #000000; padding: 3px 6px; font-size: 8.5pt; }
        .rem-table th { text-align: left; font-weight: bold; }
        .center { text-align: center !important; }
        .frac-block { margin: 6px 0 6px 8px; }
        .frac-block p { margin: 1px 0; }
        .dot-line { display: inline-block; min-width: 150px; border-bottom: 1px dotted #000000; font-weight: bold; }
        .final-box { border-top: 2px solid #000000; margin-top: 8px; padding-top: 6px; }
        .final-box p { margin: 2px 0; }
        .footer-note { margin-top: 8px; font-size: 7.5pt; color: #333333; border-top: 1px dotted #666666; padding-top: 4px; }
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
        return [
            'y' => intdiv($abs, 360),
            'm' => intdiv($abs % 360, 30),
            'd' => $abs % 30,
        ];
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
@endphp

<div class="header-title">
    PERHITUNGAN USULAN PEMBEBASAN BERSYARAT / CUTI BERSYARAT
</div>

<div class="sec-title">IDENTITAS NARAPIDANA</div>
<table class="id-table">
    <tr><td class="lbl">Nama</td><td class="sep">:</td><td class="val"><strong>{{ $inmate->nama_lengkap }} {{ $inmate->bin_binti }}</strong></td></tr>
    <tr><td class="lbl">No. Register</td><td class="sep">:</td><td class="val">{{ $inmate->nomor_register }}</td></tr>
    <tr><td class="lbl">Perkara</td><td class="sep">:</td><td class="val">{{ $inmate->jenis_perkara }}</td></tr>
    <tr><td class="lbl">Pidana</td><td class="sep">:</td><td class="val">{{ $inmate->lama_pidana_tahun }} Tahun {{ $inmate->lama_pidana_bulan }} Bulan {{ $inmate->lama_pidana_hari > 0 ? $inmate->lama_pidana_hari . ' Hari' : '' }}</td></tr>
    <tr><td class="lbl">No. Pidana</td><td class="sep">:</td><td class="val">{{ $inmate->nomor_putusan ?? '-' }}</td></tr>
    <tr><td class="lbl">Denda / Subsider</td><td class="sep">:</td><td class="val">{{ ($subDenda['total_hari'] ?? 0) > 0 ? $subDenda['label'] : '-' }}</td></tr>
    <tr><td class="lbl">Tanggal Ekspirasi</td><td class="sep">:</td><td class="val"><strong>{{ $fmt($result['ekspirasi']['ekspirasi_awal'] ?? null) }}</strong></td></tr>
    <tr><td class="lbl">Tgl 2/3 SDP</td><td class="sep">:</td><td class="val">{{ $fmt($f23['tanggal'] ?? null) }}</td></tr>
</table>

<p style="margin: 5px 0;">
    Ditahan: <span class="dot-line" style="min-width: 110px;">{{ $fmt($inmate->tanggal_awal_penahanan?->format('Y-m-d')) }}</span>
    &nbsp;&nbsp;&nbsp;
    Diputus: <span class="dot-line" style="min-width: 110px;">{{ $fmt($inmate->tanggal_putusan?->format('Y-m-d')) }}</span>
</p>

<div class="sec-title">RIWAYAT REMISI</div>
<table class="rem-table">
    <thead>
        <tr>
            <th>Jenis</th>
            <th class="center" style="width: 22%;">Bulan</th>
            <th class="center" style="width: 22%;">Hari</th>
        </tr>
    </thead>
    <tbody>
        @for($i = 0; $i < $rowsCount; $i++)
            @php $r = $remItems->get($i); @endphp
            <tr>
                <td>{{ $r ? $r['jenis_remisi'] . (!empty($r['nomor_sk']) ? ' (' . $r['nomor_sk'] . ')' : '') : 'Remisi ' . ($i + 1) }}</td>
                <td class="center">{{ $r ? (($r['tahun'] * 12) + $r['bulan']) : '...' }}</td>
                <td class="center">{{ $r ? $r['hari'] : '...' }}</td>
            </tr>
        @endfor
        <tr style="font-weight: bold;">
            <td>Total</td>
            <td class="center">{{ $totalRemMonths }} Bulan</td>
            <td class="center">{{ $remYmd['d'] }} Hari</td>
        </tr>
    </tbody>
</table>

<div class="sec-title" style="border-bottom: 1px solid #000; padding-bottom: 2px;">PERHITUNGAN MASA PIDANA</div>

@foreach([
    ['label' => '1/3 Masa Pidana', 'pLabel' => '1/3 Pidana', 'k' => $k13, 's' => $s13, 'date' => $f13['tanggal'] ?? null],
    ['label' => '1/2 Masa Pidana', 'pLabel' => '1/2 Pidana', 'k' => $k12, 's' => $s12, 'date' => $f12['tanggal'] ?? null],
    ['label' => '2/3 Masa Pidana', 'pLabel' => '2/3 Pidana', 'k' => $k23, 's' => $s23, 'date' => $f23['tanggal'] ?? null],
] as $sec)
    <div class="frac-block">
        <p><strong>{{ $sec['label'] }}</strong></p>
        <p>{{ $sec['pLabel'] }}: {{ $sec['k']['y'] }} Tahun {{ $sec['k']['m'] }} Bulan {{ $sec['k']['d'] }} Hari</p>
        <p>Dikurangi Remisi: {{ $remYmd['y'] }} Tahun {{ $remYmd['m'] }} Bulan {{ $remYmd['d'] }} Hari</p>
        <p>Hasil: <strong>{{ $sec['s']['y'] }} Tahun {{ $sec['s']['m'] }} Bulan {{ $sec['s']['d'] }} Hari</strong></p>
        <p>Tanggal: <span class="dot-line">{{ $fmt($sec['date']) }}</span></p>
    </div>
@endforeach

<div class="final-box">
    <div class="sec-title" style="margin-top: 0;">HASIL AKHIR</div>
    <p>Ekspirasi PB / CMB / CB: <span class="dot-line">{{ $fmt($f23['tanggal'] ?? null) }}</span></p>
    <p>
        Ekspirasi Setelah Remisi:
        <span class="dot-line">
            {{ $fmt($result['ekspirasi']['ekspirasi_akhir'] ?? null) }}
            @if(($result['ekspirasi']['subsider']['total_hari'] ?? 0) > 0)
                (+ Subsider = {{ $fmt($result['ekspirasi']['hasil_akhir_dengan_subsider'] ?? null) }})
            @endif
        </span>
    </p>
</div>

<div class="footer-note">
    Metode: {{ $calculation->metode_perhitungan }} |
    Status Akurasi: <strong>{{ $result['validasi_berlapis']['status_akurasi'] ?? 'PERLU VERIFIKASI' }}</strong> |
    Petugas: {{ $calculation->officer?->name ?? '-' }} ({{ $generatedAt }})
</div>
</body>
</html>
