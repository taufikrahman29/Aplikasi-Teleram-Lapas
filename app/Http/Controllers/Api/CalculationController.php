<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Calculation;
use App\Models\Inmate;
use App\Models\Remission;
use App\Services\AuditLogger;
use App\Services\CalculationEngineService;
use App\Services\TeleramCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CalculationController extends Controller
{
    public function __construct(
        private readonly CalculationEngineService $engine,
        private readonly TeleramCalculationService $teleram
    ) {}

    public function preview(Request $request): JsonResponse
    {
        $payload = $this->validateCalculationPayload($request);
        $payload = $this->enrichBhtFromInmate($payload);

        try {
            $result = $this->engine->calculateAll($payload);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Perhitungan TELERAM berhasil diproses.',
            'data' => $result,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $payload = $this->validateCalculationPayload($request, true);
        $inmate = Inmate::findOrFail($payload['inmate_id']);
        $payload = $this->enrichBhtFromInmate($payload, $inmate);

        try {
            $result = $this->engine->calculateAll($payload);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $calculation = DB::transaction(function () use ($inmate, $payload, $result, $request) {
            // Sinkronkan tabel remisi WBP jika dikirim
            if (isset($payload['remisi']) && is_array($payload['remisi'])) {
                $inmate->remissions()->delete();
                foreach ($payload['remisi'] as $rem) {
                    $totalHari = ((int) ($rem['tahun'] ?? 0) * 360)
                        + ((int) ($rem['bulan'] ?? 0) * 30)
                        + (int) ($rem['hari'] ?? 0);

                    Remission::create([
                        'inmate_id' => $inmate->id,
                        'jenis_remisi' => $rem['jenis_remisi'] ?? 'Remisi Umum',
                        'tahun' => (int) ($rem['tahun'] ?? 0),
                        'bulan' => (int) ($rem['bulan'] ?? 0),
                        'hari' => (int) ($rem['hari'] ?? 0),
                        'total_hari' => $totalHari,
                        'nomor_sk' => $rem['nomor_sk'] ?? null,
                        'tanggal_sk' => !empty($rem['tanggal_sk']) ? $rem['tanggal_sk'] : null,
                        'status' => $rem['status'] ?? 'usulan',
                        'created_by' => $request->user()?->id,
                    ]);
                }
            }

            // Versioning: jangan pernah menghapus hasil perhitungan lama
            $latest = Calculation::where('inmate_id', $inmate->id)
                ->orderByDesc('version')
                ->first();

            $nextVersion = $latest ? $latest->version + 1 : 1;

            $hasWarnings = !empty($result['peringatan']);
            $defaultVerificationStatus = $hasWarnings ? 'perlu_pemeriksaan' : 'menunggu_verifikasi';

            $calc = Calculation::create([
                'inmate_id' => $inmate->id,
                'user_id' => $request->user()?->id,
                'version' => $nextVersion,
                'parent_calculation_id' => $latest?->id,
                'metode_perhitungan' => $payload['metode_perhitungan'] ?? ($payload['metode_potah'] === 'manual' ? 'TELERAM_SDP_MANUAL' : 'TELERAM_SDP_OTOMATIS'),
                'status_verifikasi' => $defaultVerificationStatus,
                'input_snapshot' => $payload,
                'remission_snapshot' => $result['remisi'],
                'result_snapshot' => $result,
                'catatan_petugas' => $payload['catatan_petugas'] ?? null,
            ]);

            AuditLogger::log(
                'calculate',
                "Menyimpan perhitungan versi v{$nextVersion} untuk {$inmate->nama_lengkap} (Reg: {$inmate->nomor_register}).",
                'Calculation',
                $calc->id,
                null,
                ['version' => $nextVersion, 'ekspirasi_akhir' => $result['ekspirasi']['ekspirasi_akhir']],
                $request
            );

            return $calc;
        });

        return response()->json([
            'message' => "Perhitungan versi v{$calculation->version} berhasil disimpan ke riwayat.",
            'data' => $calculation->load(['inmate:id,nama_lengkap,nomor_register', 'officer:id,name']),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Calculation::with([
            'inmate:id,nama_lengkap,nomor_register,jenis_perkara,status_penahanan',
            'officer:id,name,jabatan',
            'verifier:id,name',
        ]);

        if ($inmateId = $request->query('inmate_id')) {
            $query->where('inmate_id', $inmateId);
        }

        if ($status = $request->query('status_verifikasi')) {
            $query->where('status_verifikasi', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->whereHas('inmate', function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nomor_register', 'like', "%{$search}%");
            });
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 10)));
        return response()->json($query->orderByDesc('created_at')->paginate($perPage));
    }

    public function show(Calculation $calculation): JsonResponse
    {
        $calculation->load([
            'inmate.detentionPeriods',
            'inmate.remissions',
            'officer:id,name,jabatan',
            'verifier:id,name,jabatan',
        ]);

        $versions = Calculation::where('inmate_id', $calculation->inmate_id)
            ->orderByDesc('version')
            ->get(['id', 'version', 'status_verifikasi', 'created_at', 'user_id'])
            ->load('officer:id,name');

        return response()->json([
            'data' => $calculation,
            'versions' => $versions,
        ]);
    }

    public function verify(Request $request, Calculation $calculation): JsonResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:menunggu_verifikasi,perlu_pemeriksaan,terverifikasi,ditolak'],
            'catatan_petugas' => ['nullable', 'string'],
        ], [
            'status_verifikasi.required' => 'Status verifikasi wajib dipilih.',
            'status_verifikasi.in' => 'Status verifikasi tidak valid.',
        ]);

        $oldStatus = $calculation->status_verifikasi;
        $calculation->update([
            'status_verifikasi' => $validated['status_verifikasi'],
            'catatan_petugas' => $validated['catatan_petugas'] ?? $calculation->catatan_petugas,
            'verified_by' => $request->user()?->id,
            'verified_at' => now(),
        ]);

        AuditLogger::log(
            'verify',
            "Mengubah status verifikasi perhitungan #{$calculation->id} (v{$calculation->version}) dari {$oldStatus} menjadi {$validated['status_verifikasi']}.",
            'Calculation',
            $calculation->id,
            ['status_verifikasi' => $oldStatus],
            ['status_verifikasi' => $validated['status_verifikasi']],
            $request
        );

        return response()->json([
            'message' => 'Status verifikasi perhitungan berhasil diperbarui.',
            'data' => $calculation->fresh()->load(['inmate:id,nama_lengkap,nomor_register', 'officer:id,name', 'verifier:id,name']),
        ]);
    }

    public function teleramGrid(Request $request): JsonResponse
    {
        $year = (int) $request->query('year', date('Y'));
        return response()->json([
            'base_year' => $year,
            'grid' => $this->teleram->generateTeleramGrid($year),
        ]);
    }

    private function enrichBhtFromInmate(array $payload, ?Inmate $inmate = null): array
    {
        if (!$inmate && !empty($payload['inmate_id'])) {
            $inmate = Inmate::find($payload['inmate_id']);
        }

        if ($inmate && $inmate->tanggal_bht) {
            $payload['tanggal_bht'] = $inmate->tanggal_bht->format('Y-m-d');
            $payload['bht_source'] = 'Database Perkara WBP';
        } elseif (!empty($payload['tanggal_bht'])) {
            $payload['bht_source'] = 'Input Administrasi Perkara';
        } else {
            $payload['tanggal_bht'] = null;
            $payload['bht_source'] = 'Belum Tersedia';
        }

        return $payload;
    }

    private function validateCalculationPayload(Request $request, bool $requireInmate = false): array
    {
        return $request->validate([
            'inmate_id' => $requireInmate ? ['required', 'integer', 'exists:inmates,id'] : ['nullable', 'integer'],
            'lama_pidana_tahun' => ['required', 'integer', 'min:0', 'max:100'],
            'lama_pidana_bulan' => ['required', 'integer', 'min:0', 'max:11'],
            'lama_pidana_hari' => ['required', 'integer', 'min:0', 'max:29'],
            'lama_pidana_map_hari' => ['nullable', 'integer', 'min:0'],

            'mode_penahanan' => ['required', 'in:normal,terputus_1,terputus_2'],
            'metode_perhitungan' => ['nullable', 'in:TELERAM_360,KALENDER_FORMULIR'],
            'metode_potah' => ['required', 'in:otomatis,manual'],
            'jenis_penahanan_default' => ['nullable', 'in:rutan,rumah,kota,perpanjangan,pembantaran,penangguhan,lainnya'],

            'tanggal_awal_penahanan' => ['nullable', 'date'],
            'tanggal_penahanan_akhir' => ['nullable', 'date'],
            'tanggal_mulai_menjalani_putusan' => ['nullable', 'date'],
            'tanggal_putusan' => ['nullable', 'date'],
            'tanggal_bht' => ['nullable', 'date'],
            'tanggal_evaluasi' => ['nullable', 'date'],

            'riwayat_penahanan' => ['nullable', 'array'],
            'riwayat_penahanan.*.jenis' => ['required_with:riwayat_penahanan', 'in:rutan,rumah,kota,perpanjangan,pembantaran,penangguhan,lainnya'],
            'riwayat_penahanan.*.tanggal_mulai' => ['required_with:riwayat_penahanan', 'date'],
            'riwayat_penahanan.*.tanggal_selesai' => ['required_with:riwayat_penahanan', 'date'],
            'riwayat_penahanan.*.keterangan' => ['nullable', 'string'],

            'remisi' => ['nullable', 'array'],
            'remisi.*.jenis_remisi' => ['required_with:remisi', 'string'],
            'remisi.*.tahun' => ['nullable', 'integer', 'min:0'],
            'remisi.*.bulan' => ['nullable', 'integer', 'min:0', 'max:11'],
            'remisi.*.hari' => ['nullable', 'integer', 'min:0', 'max:29'],
            'remisi.*.nomor_sk' => ['nullable', 'string'],
            'remisi.*.tanggal_sk' => ['nullable', 'date'],
            'remisi.*.status' => ['required_with:remisi', 'in:usulan,disahkan,ditolak'],

            'subsider_denda' => ['nullable', 'array'],
            'subsider_uang_pengganti' => ['nullable', 'array'],
            'subsider_restitusi' => ['nullable', 'array'],
            'syarat_substantif' => ['nullable', 'array'],
            'catatan_petugas' => ['nullable', 'string'],
        ], [
            'inmate_id.required' => 'Pilih Warga Binaan terlebih dahulu sebelum menyimpan perhitungan.',
            'lama_pidana_tahun.required' => 'Lama pidana (tahun) wajib diisi.',
            'lama_pidana_bulan.required' => 'Lama pidana (bulan) wajib diisi.',
            'lama_pidana_hari.required' => 'Lama pidana (hari) wajib diisi.',
            'mode_penahanan.required' => 'Mode penahanan wajib dipilih.',
            'metode_potah.required' => 'Metode POTAH wajib dipilih.',
        ]);
    }
}

