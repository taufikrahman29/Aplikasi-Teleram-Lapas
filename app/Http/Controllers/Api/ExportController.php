<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Calculation;
use App\Models\Inmate;
use App\Services\AuditLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function calculationPdf(Request $request, Calculation $calculation): Response
    {
        $calculation->load(['inmate.detentionPeriods', 'inmate.remissions', 'officer', 'verifier']);
        $settings = AppSetting::all()->pluck('value', 'key');

        AuditLogger::log(
            'export_pdf',
            "Mengekspor PDF perhitungan #{$calculation->id} (v{$calculation->version}) untuk {$calculation->inmate->nama_lengkap}.",
            'Calculation',
            $calculation->id,
            null,
            null,
            $request
        );

        $pdf = Pdf::loadView('pdf.calculation', [
            'calculation' => $calculation,
            'inmate' => $calculation->inmate,
            'result' => $calculation->result_snapshot,
            'input' => $calculation->input_snapshot,
            'settings' => $settings,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait');

        $safeReg = preg_replace('/[^A-Za-z0-9\-_]/', '_', $calculation->inmate->nomor_register);
        $filename = "REMISI-CALCULATOR-{$safeReg}-v{$calculation->version}.pdf";

        return $pdf->download($filename);
    }

    public function formulirPdf(Request $request, Calculation $calculation): Response
    {
        $calculation->load(['inmate.detentionPeriods', 'inmate.remissions', 'officer', 'verifier']);

        AuditLogger::log(
            'export_pdf',
            "Mencetak PDF Formulir PB/CB hitam-putih #{$calculation->id} (v{$calculation->version}) untuk {$calculation->inmate->nama_lengkap}.",
            'Calculation',
            $calculation->id,
            null,
            null,
            $request
        );

        $pdf = Pdf::loadView('pdf.formulir-pb-cb', [
            'calculation' => $calculation,
            'inmate' => $calculation->inmate,
            'result' => $calculation->result_snapshot,
            'generatedAt' => now()->format('d/m/Y H:i'),
        ])->setPaper('a4', 'portrait');

        $safeReg = preg_replace('/[^A-Za-z0-9\-_]/', '_', $calculation->inmate->nomor_register);
        $filename = "FORMULIR-PB-CB-{$safeReg}-v{$calculation->version}.pdf";

        return $pdf->download($filename);
    }

    public function calculationExcel(Request $request, Calculation $calculation): StreamedResponse
    {
        $calculation->load(['inmate', 'officer', 'verifier']);
        $inmate = $calculation->inmate;
        $result = $calculation->result_snapshot;

        AuditLogger::log(
            'export_excel',
            "Mengekspor Excel perhitungan #{$calculation->id} (v{$calculation->version}) untuk {$inmate->nama_lengkap}.",
            'Calculation',
            $calculation->id,
            null,
            null,
            $request
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Ringkasan Perhitungan');

        // Header
        $sheet->setCellValue('A1', 'REMISI CALCULATOR — LAPORAN PERHITUNGAN MASA PIDANA & TELERAM');
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FFFFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF0F2942');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $rows = [
            ['', ''],
            ['IDENTITAS WARGA BINAAN', ''],
            ['Nama Lengkap', $inmate->nama_lengkap],
            ['Bin / Binti', $inmate->bin_binti ?? '-'],
            ['Nomor Register', $inmate->nomor_register],
            ['Jenis Perkara', $inmate->jenis_perkara],
            ['Nomor Putusan', $inmate->nomor_putusan ?? '-'],
            ['Tanggal Putusan', $inmate->tanggal_putusan?->format('Y-m-d') ?? '-'],
            ['Tanggal BHT', $inmate->tanggal_bht?->format('Y-m-d') ?? '-'],
            ['Lama Pidana', "{$inmate->lama_pidana_tahun} Tahun {$inmate->lama_pidana_bulan} Bulan {$inmate->lama_pidana_hari} Hari ({$result['konversi_pidana']['total_hari']} hari)"],
            ['Mode Penahanan', $result['mode_penahanan']['mode'] ?? '-'],
            ['Tanggal Acuan', $result['mode_penahanan']['tanggal_acuan'] ?? '-'],
            ['', ''],
            ['HASIL PERHITUNGAN TELERAM', ''],
            ['1/3 Masa Pidana', ($result['teleram_pecahan']['sepertiga']['tanggal'] ?? '-') . ' (' . ($result['teleram_pecahan']['sepertiga']['rumus'] ?? '') . ')'],
            ['1/2 Masa Pidana', ($result['teleram_pecahan']['seperdua']['tanggal'] ?? '-') . ' (' . ($result['teleram_pecahan']['seperdua']['rumus'] ?? '') . ')'],
            ['2/3 Masa Pidana', ($result['teleram_pecahan']['duapertiga']['tanggal'] ?? '-') . ' (' . ($result['teleram_pecahan']['duapertiga']['rumus'] ?? '') . ')'],
            ['', ''],
            ['POTAH & EKSPIRASI', ''],
            ['Potong Tahanan (POTAH)', ($result['potah']['potah_bulan_hari']['label'] ?? '-') . ' (' . ($result['potah']['total_hari_potah'] ?? 0) . ' hari)'],
            ['Total Remisi Disahkan', ($result['remisi']['total_remisi_disahkan_label'] ?? '-') . ' (' . ($result['remisi']['total_remisi_disahkan_hari'] ?? 0) . ' hari)'],
            ['Total Remisi Usulan (Belum Disahkan)', ($result['remisi']['total_remisi_usulan_label'] ?? '-') . ' (' . ($result['remisi']['total_remisi_usulan_hari'] ?? 0) . ' hari)'],
            ['Ekspirasi Awal', $result['ekspirasi']['ekspirasi_awal'] ?? '-'],
            ['Ekspirasi Akhir', $result['ekspirasi']['ekspirasi_akhir'] ?? '-'],
            ['Subsider Denda', $result['ekspirasi']['subsider']['denda']['label'] ?? '-'],
            ['Subsider Uang Pengganti', $result['ekspirasi']['subsider']['uang_pengganti']['label'] ?? '-'],
            ['Subsider Restitusi', $result['ekspirasi']['subsider']['restitusi']['label'] ?? '-'],
            ['Hasil Akhir Dengan Subsider', $result['ekspirasi']['hasil_akhir_dengan_subsider'] ?? '-'],
            ['', ''],
            ['STATUS KELAYAKAN & VERIFIKASI', ''],
            ['Status PB', $result['kelayakan']['pb']['status'] ?? '-'],
            ['Status CB', $result['kelayakan']['cb']['status'] ?? '-'],
            ['Status CMB', $result['kelayakan']['cmb']['status'] ?? '-'],
            ['Status Verifikasi Petugas', $calculation->status_verifikasi],
            ['Petugas Hitung', $calculation->officer?->name ?? '-'],
            ['Versi Perhitungan', 'v' . $calculation->version],
        ];

        $rowNum = 2;
        foreach ($rows as $r) {
            $sheet->setCellValue("A{$rowNum}", $r[0]);
            $sheet->setCellValue("B{$rowNum}", $r[1]);
            if ($r[1] === '' && $r[0] !== '') {
                $sheet->getStyle("A{$rowNum}")->getFont()->setBold(true);
            }
            $rowNum++;
        }

        // Sheet 2: Rincian Remisi
        $remSheet = $spreadsheet->createSheet();
        $remSheet->setTitle('Rincian Remisi');
        $headers = ['No', 'Jenis Remisi', 'Tahun', 'Bulan', 'Hari', 'Total Hari', 'Nomor SK', 'Tanggal SK', 'Status', 'Dihitung'];
        foreach ($headers as $i => $h) {
            $col = chr(65 + $i);
            $remSheet->setCellValue("{$col}1", $h);
            $remSheet->getStyle("{$col}1")->getFont()->setBold(true);
        }

        $rRow = 2;
        foreach ($result['remisi']['items'] ?? [] as $item) {
            $remSheet->setCellValue("A{$rRow}", $item['nomor']);
            $remSheet->setCellValue("B{$rRow}", $item['jenis_remisi']);
            $remSheet->setCellValue("C{$rRow}", $item['tahun']);
            $remSheet->setCellValue("D{$rRow}", $item['bulan']);
            $remSheet->setCellValue("E{$rRow}", $item['hari']);
            $remSheet->setCellValue("F{$rRow}", $item['total_hari']);
            $remSheet->setCellValue("G{$rRow}", $item['nomor_sk'] ?? '-');
            $remSheet->setCellValue("H{$rRow}", $item['tanggal_sk'] ?? '-');
            $remSheet->setCellValue("I{$rRow}", $item['status']);
            $remSheet->setCellValue("J{$rRow}", $item['dihitung'] ? 'Ya' : 'Tidak');
            $rRow++;
        }

        foreach ([$sheet, $remSheet] as $s) {
            foreach (range('A', 'J') as $col) {
                $s->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $safeReg = preg_replace('/[^A-Za-z0-9\-_]/', '_', $inmate->nomor_register);
        $filename = "REMISI-CALCULATOR-{$safeReg}-v{$calculation->version}.xlsx";

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function inmatesExcel(Request $request): StreamedResponse
    {
        $inmates = Inmate::orderBy('nama_lengkap')->get();

        AuditLogger::log('export_excel', 'Mengekspor daftar seluruh Warga Binaan ke Excel.', 'Inmate', null, null, null, $request);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Warga Binaan');

        $headers = [
            'No', 'Nomor Register', 'Nama Lengkap', 'Bin/Binti', 'Jenis Perkara',
            'Nomor Putusan', 'Tanggal Putusan', 'Tanggal BHT',
            'Pidana (Thn/Bln/Hr)', 'Tanggal Awal Penahanan', 'Status Penahanan', 'Mode Penahanan',
        ];
        foreach ($headers as $i => $h) {
            $col = chr(65 + $i);
            $sheet->setCellValue("{$col}1", $h);
            $sheet->getStyle("{$col}1")->getFont()->setBold(true);
        }

        $row = 2;
        foreach ($inmates as $idx => $w) {
            $sheet->setCellValue("A{$row}", $idx + 1);
            $sheet->setCellValue("B{$row}", $w->nomor_register);
            $sheet->setCellValue("C{$row}", $w->nama_lengkap);
            $sheet->setCellValue("D{$row}", $w->bin_binti ?? '-');
            $sheet->setCellValue("E{$row}", $w->jenis_perkara);
            $sheet->setCellValue("F{$row}", $w->nomor_putusan ?? '-');
            $sheet->setCellValue("G{$row}", $w->tanggal_putusan?->format('Y-m-d') ?? '-');
            $sheet->setCellValue("H{$row}", $w->tanggal_bht?->format('Y-m-d') ?? '-');
            $sheet->setCellValue("I{$row}", "{$w->lama_pidana_tahun}T {$w->lama_pidana_bulan}B {$w->lama_pidana_hari}H");
            $sheet->setCellValue("J{$row}", $w->tanggal_awal_penahanan?->format('Y-m-d') ?? '-');
            $sheet->setCellValue("K{$row}", $w->status_penahanan);
            $sheet->setCellValue("L{$row}", $w->mode_penahanan);
            $row++;
        }

        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'data-warga-binaan-' . date('Ymd-His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

