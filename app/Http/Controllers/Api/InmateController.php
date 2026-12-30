<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DetentionPeriod;
use App\Models\Inmate;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class InmateController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Inmate::query()->withCount(['remissions', 'calculations']);

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nomor_register', 'like', "%{$search}%")
                    ->orWhere('jenis_perkara', 'like', "%{$search}%")
                    ->orWhere('nomor_putusan', 'like', "%{$search}%");
            });
        }

        if ($status = $request->query('status_penahanan')) {
            $query->where('status_penahanan', $status);
        }

        if ($perkara = $request->query('jenis_perkara')) {
            $query->where('jenis_perkara', $perkara);
        }

        if ($mode = $request->query('mode_penahanan')) {
            $query->where('mode_penahanan', $mode);
        }

        $perPage = min(50, max(5, (int) $request->query('per_page', 10)));
        $inmates = $query->orderByDesc('updated_at')->paginate($perPage);

        return response()->json($inmates);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateInmate($request);

        $inmate = DB::transaction(function () use ($validated, $request) {
            $periods = $validated['riwayat_penahanan'] ?? [];
            unset($validated['riwayat_penahanan']);

            $validated['created_by'] = $request->user()?->id;
            $validated['updated_by'] = $request->user()?->id;

            $inmate = Inmate::create($validated);

            foreach ($periods as $period) {
                $inmate->detentionPeriods()->create($period);
            }

            AuditLogger::log(
                'create',
                "Menambahkan data WBP: {$inmate->nama_lengkap} (Reg: {$inmate->nomor_register}).",
                'Inmate',
                $inmate->id,
                null,
                $inmate->toArray(),
                $request
            );

            return $inmate;
        });

        return response()->json([
            'message' => 'Data Warga Binaan berhasil disimpan.',
            'data' => $inmate->load(['detentionPeriods', 'remissions']),
        ], 201);
    }

    public function show(Inmate $inmate): JsonResponse
    {
        return response()->json([
            'data' => $inmate->load([
                'detentionPeriods',
                'remissions' => fn ($q) => $q->orderByDesc('tanggal_sk')->orderByDesc('id'),
                'calculations.officer:id,name',
                'calculations.verifier:id,name',
            ]),
        ]);
    }

    public function update(Request $request, Inmate $inmate): JsonResponse
    {
        $validated = $this->validateInmate($request, $inmate->id);

        $oldValues = $inmate->toArray();

        DB::transaction(function () use ($validated, $inmate, $oldValues, $request) {
            $periods = $validated['riwayat_penahanan'] ?? null;
            unset($validated['riwayat_penahanan']);

            $validated['updated_by'] = $request->user()?->id;
            $inmate->update($validated);

            if (is_array($periods)) {
                $inmate->detentionPeriods()->delete();
                foreach ($periods as $period) {
                    $inmate->detentionPeriods()->create($period);
                }
            }

            AuditLogger::log(
                'update',
                "Memperbarui data WBP: {$inmate->nama_lengkap} (Reg: {$inmate->nomor_register}).",
                'Inmate',
                $inmate->id,
                $oldValues,
                $inmate->fresh()->toArray(),
                $request
            );
        });

        return response()->json([
            'message' => 'Data Warga Binaan berhasil diperbarui.',
            'data' => $inmate->fresh()->load(['detentionPeriods', 'remissions']),
        ]);
    }

    public function destroy(Request $request, Inmate $inmate): JsonResponse
    {
        $old = $inmate->toArray();
        $inmate->delete();

        AuditLogger::log(
            'delete',
            "Menghapus data WBP: {$old['nama_lengkap']} (Reg: {$old['nomor_register']}).",
            'Inmate',
            $old['id'],
            $old,
            null,
            $request
        );

        return response()->json(['message' => 'Data Warga Binaan berhasil dihapus (tersimpan di audit log).']);
    }

    private function validateInmate(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'bin_binti' => ['nullable', 'string', 'max:255'],
            'nama_orang_tua' => ['nullable', 'string', 'max:255'],
            'nomor_register' => [
                'required',
                'string',
                'max:100',
                Rule::unique('inmates', 'nomor_register')->ignore($ignoreId),
            ],
            'tanggal_lahir' => ['nullable', 'date'],
            'agama' => ['nullable', 'string', 'max:50'],
            'kewarganegaraan' => ['nullable', 'string', 'max:80'],

            'jenis_perkara' => ['required', 'string', 'max:150'],
            'jenis_pidana' => ['nullable', 'string', 'max:100'],
            'nomor_putusan' => ['nullable', 'string', 'max:150'],
            'tanggal_putusan' => ['nullable', 'date'],
            'tanggal_bht' => ['nullable', 'date'],
            'lama_pidana_tahun' => ['required', 'integer', 'min:0', 'max:100'],
            'lama_pidana_bulan' => ['required', 'integer', 'min:0', 'max:11'],
            'lama_pidana_hari' => ['required', 'integer', 'min:0', 'max:29'],
            'lama_pidana_map_hari' => ['nullable', 'integer', 'min:0'],
            'pidana_denda' => ['nullable', 'numeric', 'min:0'],

            'subsider_denda_tahun' => ['nullable', 'integer', 'min:0'],
            'subsider_denda_bulan' => ['nullable', 'integer', 'min:0'],
            'subsider_denda_hari' => ['nullable', 'integer', 'min:0'],
            'subsider_denda_dibayar' => ['nullable', 'boolean'],

            'subsider_up_tahun' => ['nullable', 'integer', 'min:0'],
            'subsider_up_bulan' => ['nullable', 'integer', 'min:0'],
            'subsider_up_hari' => ['nullable', 'integer', 'min:0'],
            'subsider_up_dibayar' => ['nullable', 'boolean'],

            'subsider_restitusi_tahun' => ['nullable', 'integer', 'min:0'],
            'subsider_restitusi_bulan' => ['nullable', 'integer', 'min:0'],
            'subsider_restitusi_hari' => ['nullable', 'integer', 'min:0'],
            'subsider_restitusi_dibayar' => ['nullable', 'boolean'],

            'tanggal_awal_penahanan' => ['nullable', 'date'],
            'tanggal_penahanan_akhir' => ['nullable', 'date'],
            'tanggal_mulai_menjalani_putusan' => ['nullable', 'date'],
            'tanggal_pertama_ditahan_golongan' => ['nullable', 'date'],
            'tanggal_eksekusi_ba8' => ['nullable', 'date'],
            'status_penahanan' => ['nullable', 'string', 'max:100'],
            'mode_penahanan' => ['nullable', Rule::in(['normal', 'terputus_1', 'terputus_2'])],
            'catatan' => ['nullable', 'string'],

            'riwayat_penahanan' => ['nullable', 'array'],
            'riwayat_penahanan.*.jenis_penahanan' => ['required_with:riwayat_penahanan', 'string'],
            'riwayat_penahanan.*.tanggal_mulai' => ['required_with:riwayat_penahanan', 'date'],
            'riwayat_penahanan.*.tanggal_selesai' => ['required_with:riwayat_penahanan', 'date', 'after_or_equal:riwayat_penahanan.*.tanggal_mulai'],
            'riwayat_penahanan.*.keterangan' => ['nullable', 'string'],
        ], [
            'nama_lengkap.required' => 'Nama lengkap Warga Binaan wajib diisi.',
            'nomor_register.required' => 'Nomor register wajib diisi.',
            'nomor_register.unique' => 'Nomor register sudah terdaftar di database.',
            'jenis_perkara.required' => 'Jenis perkara wajib diisi.',
            'lama_pidana_tahun.required' => 'Lama pidana (tahun) wajib diisi.',
            'lama_pidana_bulan.required' => 'Lama pidana (bulan) wajib diisi.',
            'lama_pidana_hari.required' => 'Lama pidana (hari) wajib diisi.',
        ]);
    }
}

