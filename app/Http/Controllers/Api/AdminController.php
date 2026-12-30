<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Calculation;
use App\Models\Inmate;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class AdminController extends Controller
{
    public function users(): JsonResponse
    {
        $users = User::orderBy('id')->get([
            'id',
            'name',
            'username',
            'email',
            'role',
            'jabatan',
            'status',
            'must_change_password',
            'last_login_at',
            'created_at',
        ]);

        return response()->json(['data' => $users]);
    }

    public function storeUser(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['super_admin', 'admin', 'petugas'])],
            'jabatan' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama petugas wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'jabatan' => $validated['jabatan'],
            'status' => 'aktif',
            'must_change_password' => true,
        ]);

        AuditLogger::log('create', "Menambahkan akun petugas: {$user->name} ({$user->username}, role: {$user->role}).", 'User', $user->id, null, ['username' => $user->username, 'role' => $user->role], $request);

        return response()->json([
            'message' => 'Akun petugas berhasil dibuat.',
            'data' => $user->only(['id', 'name', 'username', 'email', 'role', 'jabatan', 'status']),
        ], 201);
    }

    public function updateUser(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'role' => ['sometimes', Rule::in(['super_admin', 'admin', 'petugas'])],
            'jabatan' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['aktif', 'nonaktif'])],
            'new_password' => ['nullable', 'string', 'min:8'],
        ]);

        $old = $user->only(['name', 'role', 'jabatan', 'status']);

        if (!empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
            $user->must_change_password = true;
            unset($validated['new_password']);
        }

        $user->fill($validated)->save();

        AuditLogger::log('update', "Memperbarui akun petugas {$user->username}.", 'User', $user->id, $old, $user->only(['name', 'role', 'jabatan', 'status']), $request);

        return response()->json([
            'message' => 'Data akun petugas berhasil diperbarui.',
            'data' => $user->only(['id', 'name', 'username', 'email', 'role', 'jabatan', 'status', 'last_login_at']),
        ]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $query = AuditLog::query();

        if ($action = $request->query('action')) {
            $query->where('action', $action);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%");
            });
        }

        return response()->json($query->orderByDesc('created_at')->paginate(20));
    }

    public function settings(): JsonResponse
    {
        $settings = AppSetting::all()->pluck('value', 'key');
        return response()->json(['data' => $settings]);
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
        ]);

        foreach ($validated['settings'] as $key => $value) {
            AppSetting::updateOrCreate(
                ['key' => (string) $key],
                ['value' => (string) $value]
            );
        }

        AuditLogger::log('update', 'Memperbarui pengaturan aplikasi REMISI CALCULATOR.', 'AppSetting', null, null, $validated['settings'], $request);

        return response()->json([
            'message' => 'Pengaturan aplikasi berhasil disimpan.',
            'data' => AppSetting::all()->pluck('value', 'key'),
        ]);
    }

    public function backup(Request $request): Response
    {
        AuditLogger::log('backup', 'Mengunduh backup database aplikasi REMISI CALCULATOR.', 'System', null, null, null, $request);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'exported_by' => $request->user()?->username,
            'app' => 'REMISI CALCULATOR',
            'inmates' => Inmate::withTrashed()->with(['detentionPeriods', 'remissions'])->get()->toArray(),
            'calculations' => Calculation::all()->toArray(),
            'settings' => AppSetting::all()->toArray(),
            'audit_logs' => AuditLog::orderByDesc('id')->limit(1000)->get()->toArray(),
        ];

        $filename = 'backup-remisi-calculator-' . date('Ymd-His') . '.json';

        return response(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}

