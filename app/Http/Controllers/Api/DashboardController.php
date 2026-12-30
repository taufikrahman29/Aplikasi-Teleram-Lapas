<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Calculation;
use App\Models\Inmate;
use App\Models\Remission;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $totalWbp = Inmate::count();
        $totalPerhitungan = Calculation::count();
        $usulanRemisi = Remission::where('status', 'usulan')->count();

        // Hitung usulan PB, CB, CMB dari perhitungan terbaru per WBP
        $latestCalculationIds = Calculation::selectRaw('MAX(id) as id')
            ->groupBy('inmate_id')
            ->pluck('id');

        $latestCalcs = Calculation::with('inmate:id,nama_lengkap,nomor_register')
            ->whereIn('id', $latestCalculationIds)
            ->get();

        $usulanPb = 0;
        $usulanCb = 0;
        $usulanCmb = 0;

        foreach ($latestCalcs as $calc) {
            $kelayakan = $calc->result_snapshot['kelayakan'] ?? [];
            if (!empty($kelayakan['pb']['memenuhi_syarat_waktu'])) {
                $usulanPb++;
            }
            if (!empty($kelayakan['cb']['memenuhi_syarat_waktu'])) {
                $usulanCb++;
            }
            if (!empty($kelayakan['cmb']['memenuhi_syarat_waktu'])) {
                $usulanCmb++;
            }
        }

        $menungguVerifikasi = Calculation::whereIn('status_verifikasi', ['menunggu_verifikasi', 'perlu_pemeriksaan'])->count();

        // Grafik perhitungan bulanan (6 bulan terakhir dari database)
        $monthlyChart = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = Carbon::now()->subMonths($i)->startOfMonth();
            $monthEnd = Carbon::now()->subMonths($i)->endOfMonth();
            $count = Calculation::whereBetween('created_at', [$monthStart, $monthEnd])->count();
            $monthlyChart[] = [
                'bulan' => $monthStart->translatedFormat('M Y'),
                'jumlah' => $count,
            ];
        }

        $recentCalculations = Calculation::with(['inmate:id,nama_lengkap,nomor_register', 'officer:id,name'])
            ->orderByDesc('created_at')
            ->limit(6)
            ->get()
            ->map(fn (Calculation $c) => [
                'id' => $c->id,
                'inmate_id' => $c->inmate_id,
                'nama_wbp' => $c->inmate?->nama_lengkap ?? '-',
                'nomor_register' => $c->inmate?->nomor_register ?? '-',
                'petugas' => $c->officer?->name ?? 'Sistem',
                'version' => $c->version,
                'status_verifikasi' => $c->status_verifikasi,
                'ekspirasi_akhir' => $c->result_snapshot['ekspirasi']['ekspirasi_akhir'] ?? null,
                'created_at' => $c->created_at?->toIso8601String(),
            ]);

        $recentlyUpdatedInmates = Inmate::orderByDesc('updated_at')
            ->limit(6)
            ->get(['id', 'nama_lengkap', 'nomor_register', 'jenis_perkara', 'status_penahanan', 'updated_at']);

        return response()->json([
            'statistik' => [
                'total_wbp' => $totalWbp,
                'total_perhitungan' => $totalPerhitungan,
                'usulan_remisi' => $usulanRemisi,
                'usulan_pb' => $usulanPb,
                'usulan_cb' => $usulanCb,
                'usulan_cmb' => $usulanCmb,
                'menunggu_verifikasi' => $menungguVerifikasi,
            ],
            'grafik_bulanan' => $monthlyChart,
            'aktivitas_terbaru' => $recentCalculations,
            'wbp_terakhir_diperbarui' => $recentlyUpdatedInmates,
        ]);
    }
}

