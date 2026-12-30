<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Perhitungan REMISI CALCULATOR - {{ $inmate->nomor_register }}</title>
    <style>
        @page { margin: 16mm 14mm; size: A4 portrait; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #1e293b; line-height: 1.4; }
        .header { border-bottom: 2.5px solid #0f2942; padding-bottom: 8px; margin-bottom: 12px; }
        .header-title { font-size: 14pt; font-weight: bold; color: #0f2942; margin: 0; }
        .header-sub { font-size: 9pt; color: #475569; margin: 2px 0 0 0; }
        .meta { font-size: 8pt; color: #64748b; margin-top: 4px; }
        .section-title { background: #0f2942; color: #ffffff; padding: 4px 8px; font-size: 9.5pt; font-weight: bold; margin: 12px 0 6px 0; border-radius: 3px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; font-size: 8.5pt; vertical-align: top; }
        th { background: #f1f5f9; color: #0f2942; font-weight: bold; }
        .grid-2 { width: 100%; }
        .grid-2 td { border: none; padding: 2px 6px 2px 0; }
        .label { color: #475569; width: 34%; }
        .val { font-weight: bold; color: #0f172a; }
        .box { border: 1px solid #cbd5e1; background: #f8fafc; padding: 7px; border-radius: 4px; margin-bottom: 8px; }
        .warning { border: 1px solid #f59e0b; background: #fffbeb; color: #92400e; padding: 6px 8px; font-size: 8.5pt; margin-bottom: 8px; }
        .sign-table { width: 100%; margin-top: 18px; border: none; }
        .sign-table td { border: none; text-align: center; width: 50%; padding: 6px; }
        .sign-space { height: 54px; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 3px; font-size: 8pt; font-weight: bold; background: #e2e8f0; color: #0f2942; }
    </style>
</head>
<body>
    <div class="header">
        <table style="border: none; margin: 0;">
            <tr>
                <td style="border: none; width: 58px; padding: 0 10px 0 0; vertical-align: middle;">
                    <img src="{{ public_path('images/logo-kemenimipas.png') }}" alt="Logo Kemenimipas" style="width: 52px; height: 52px;">
                </td>
                <td style="border: none; padding: 0; vertical-align: middle;">
                    <p class="header-title">REMISI CALCULATOR — LAPORAN PERHITUNGAN MASA PIDANA &amp; TELERAM</p>
                    <p class="header-sub">{{ $settings['nama_instansi'] ?? 'Lembaga Pemasyarakatan' }} — {{ $settings['kota_instansi'] ?? 'Indonesia' }}</p>
                    <p class="meta">
                        Versi Perhitungan: v{{ $calculation->version }} |
                        Metode: {{ $calculation->metode_perhitungan }} |
                        Status Verifikasi: {{ strtoupper(str_replace('_', ' ', $calculation->status_verifikasi)) }} |
                        Dicetak: {{ $generatedAt }}
                    </p>
                </td>
            </tr>
        </table>
    </div>

    @if(!empty($result['peringatan']))
        <div class="warning">
            <strong>Peringatan Validasi Sistem:</strong>
            <ul style="margin: 3px 0 0 16px; padding: 0;">
                @foreach($result['peringatan'] as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="section-title">A. IDENTITAS, DATA PERKARA, DAN PENAHANAN</div>
    <table class="grid-2">
        <tr>
            <td style="width: 50%;">
                <table>
                    <tr><td class="label">Nama Lengkap</td><td class="val">{{ $inmate->nama_lengkap }}</td></tr>
                    <tr><td class="label">Bin / Binti</td><td>{{ $inmate->bin_binti ?? '-' }}</td></tr>
                    <tr><td class="label">Nomor Register</td><td class="val">{{ $inmate->nomor_register }}</td></tr>
                    <tr><td class="label">Jenis Perkara</td><td>{{ $inmate->jenis_perkara }}</td></tr>
                    <tr><td class="label">Nomor Putusan</td><td>{{ $inmate->nomor_putusan ?? '-' }}</td></tr>
                    <tr><td class="label">Tanggal Putusan</td><td>{{ $inmate->tanggal_putusan?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td class="label">Tanggal BHT</td><td>{{ $inmate->tanggal_bht?->format('d/m/Y') ?? '-' }}</td></tr>
                </table>
            </td>
            <td style="width: 50%; padding-right: 0;">
                <table>
                    <tr><td class="label">Lama Pidana</td><td class="val">{{ $inmate->lama_pidana_tahun }} Thn {{ $inmate->lama_pidana_bulan }} Bln {{ $inmate->lama_pidana_hari }} Hr ({{ $result['konversi_pidana']['total_hari'] ?? 0 }} hr)</td></tr>
                    <tr><td class="label">Awal Penahanan</td><td>{{ $inmate->tanggal_awal_penahanan?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td class="label">Penahanan Akhir</td><td>{{ $inmate->tanggal_penahanan_akhir?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td class="label">Mulai Menjalani</td><td>{{ $inmate->tanggal_mulai_menjalani_putusan?->format('d/m/Y') ?? '-' }}</td></tr>
                    <tr><td class="label">Mode Penahanan</td><td>{{ strtoupper($result['mode_penahanan']['mode'] ?? 'normal') }}</td></tr>
                    <tr><td class="label">Tanggal Acuan</td><td class="val">{{ $result['mode_penahanan']['tanggal_acuan'] ?? '-' }}</td></tr>
                    <tr><td class="label">POTAH</td><td class="val">{{ $result['potah']['potah_bulan_hari']['label'] ?? '0 bulan 0 hari' }} ({{ $result['potah']['total_hari_potah'] ?? 0 }} hr)</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="section-title">B. HASIL PERHITUNGAN PECAHAN TELERAM &amp; EKSPIRASI</div>
    <table>
        <thead>
            <tr>
                <th>Tahapan</th>
                <th>Hari Kotor (FLOOR)</th>
                <th>Remisi Disahkan</th>
                <th>Sisa Hari</th>
                <th>Tanggal Hasil</th>
                <th>Koordinat TELERAM</th>
            </tr>
        </thead>
        <tbody>
            @foreach(['sepertiga' => '1/3 Masa Pidana', 'seperdua' => '1/2 Masa Pidana', 'duapertiga' => '2/3 Masa Pidana'] as $k => $lbl)
                @php $p = $result['teleram_pecahan'][$k] ?? []; @endphp
                <tr>
                    <td><strong>{{ $lbl }}</strong></td>
                    <td>{{ $p['hari_kotor'] ?? 0 }} hari</td>
                    <td>{{ $p['remisi_hari'] ?? 0 }} hari</td>
                    <td>{{ $p['sisa_hari'] ?? 0 }} hari</td>
                    <td><strong>{{ $p['tanggal'] ?? '-' }}</strong></td>
                    <td>{{ $p['teleram']['posisi'] ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th>Ekspirasi Awal</th>
                <th>Potong Tahanan</th>
                <th>Remisi Disahkan</th>
                <th>Ekspirasi Akhir</th>
                <th>Subsider Denda</th>
                <th>Subsider UP</th>
                <th>Subsider Restitusi</th>
                <th>Hasil Akhir</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $result['ekspirasi']['ekspirasi_awal'] ?? '-' }}</td>
                <td>{{ $result['ekspirasi']['potah_label'] ?? '-' }}</td>
                <td>{{ $result['remisi']['total_remisi_disahkan_label'] ?? '-' }}</td>
                <td><strong>{{ $result['ekspirasi']['ekspirasi_akhir'] ?? '-' }}</strong></td>
                <td>{{ $result['ekspirasi']['subsider']['denda']['label'] ?? '-' }}</td>
                <td>{{ $result['ekspirasi']['subsider']['uang_pengganti']['label'] ?? '-' }}</td>
                <td>{{ $result['ekspirasi']['subsider']['restitusi']['label'] ?? '-' }}</td>
                <td><strong>{{ $result['ekspirasi']['hasil_akhir_dengan_subsider'] ?? '-' }}</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">C. RINCIAN REMISI</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Jenis Remisi</th>
                <th>Thn / Bln / Hr</th>
                <th>Total Hari</th>
                <th>Nomor SK</th>
                <th>Tanggal SK</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($result['remisi']['items'] ?? [] as $item)
                <tr>
                    <td>{{ $item['nomor'] }}</td>
                    <td>{{ $item['jenis_remisi'] }}</td>
                    <td>{{ $item['tahun'] }}T {{ $item['bulan'] }}B {{ $item['hari'] }}H</td>
                    <td>{{ $item['total_hari'] }} hari</td>
                    <td>{{ $item['nomor_sk'] ?: '-' }}</td>
                    <td>{{ $item['tanggal_sk'] ?: '-' }}</td>
                    <td><span class="badge">{{ strtoupper($item['status']) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align: center;">Belum ada data remisi tercatat.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">D. JEJAK PERHITUNGAN TELERAM &amp; STATUS KELAYAKAN</div>
    <div class="box">
        @foreach($result['jejak_perhitungan']['langkah'] ?? [] as $step)
            <div style="margin-bottom: 3px;"><strong>{{ $step['tahap'] }}:</strong> {{ $step['detail'] }}</div>
        @endforeach
    </div>
    <div class="box">
        <strong>Status PB:</strong> {{ $result['kelayakan']['pb']['status'] ?? '-' }} |
        <strong>Status CB:</strong> {{ $result['kelayakan']['cb']['status'] ?? '-' }} |
        <strong>Status CMB:</strong> {{ $result['kelayakan']['cmb']['status'] ?? '-' }}<br>
        <span style="font-size: 8pt; color: #475569;">{{ $result['kelayakan']['catatan_hukum'] ?? '' }}</span>
    </div>

    <div class="section-title">E. TIMELINE MASA PIDANA</div>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Tahapan</th><th>Keterangan</th></tr>
        </thead>
        <tbody>
            @foreach($result['timeline'] ?? [] as $node)
                <tr>
                    <td><strong>{{ $node['tanggal'] }}</strong></td>
                    <td>{{ $node['label'] }}</td>
                    <td>{{ $node['detail'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Petugas Registrasi Pembuat Perhitungan,
                <div class="sign-space"></div>
                <strong><u>{{ $calculation->officer?->name ?? '-' }}</u></strong><br>
                {{ $calculation->officer?->jabatan ?? 'Petugas Registrasi' }}
            </td>
            <td>
                {{ $settings['kota_instansi'] ?? 'Bekasi' }}, {{ now()->format('d/m/Y') }}<br>
                Mengetahui / Verifikator,
                <div class="sign-space"></div>
                <strong><u>{{ $calculation->verifier?->name ?? '_________________________' }}</u></strong><br>
                {{ $settings['kepala_seksi_registrasi'] ?? 'Kepala Subseksi Registrasi' }}
            </td>
        </tr>
    </table>
</body>
</html>
