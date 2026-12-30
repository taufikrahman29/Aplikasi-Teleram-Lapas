<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemisiCalculatorApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        putenv('ADMIN_INITIAL_PASSWORD=pas Bekasi26');
        $_ENV['ADMIN_INITIAL_PASSWORD'] = 'pas Bekasi26';
        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_admin_wulan_can_login_and_access_protected_routes(): void
    {
        $res = $this->postJson('/api/auth/login', [
            'username' => 'Wulan',
            'password' => 'pas Bekasi26',
        ]);

        $res->assertOk()
            ->assertJsonPath('user.username', 'Wulan')
            ->assertJsonPath('user.role', 'super_admin')
            ->assertJsonPath('user.must_change_password', true);

        $this->getJson('/api/admin/users')->assertOk();
        $this->getJson('/api/dashboard')->assertOk();
    }

    public function test_petugas_cannot_access_admin_endpoints(): void
    {
        $petugas = User::create([
            'name' => 'Petugas Satu',
            'username' => 'petugas1',
            'password' => 'rahasia123',
            'role' => 'petugas',
            'jabatan' => 'Petugas Registrasi',
            'status' => 'aktif',
        ]);

        $this->actingAs($petugas)
            ->getJson('/api/admin/users')
            ->assertForbidden();
    }

    public function test_crud_inmate_versioned_calculation_and_exports(): void
    {
        $admin = User::where('username', 'Wulan')->firstOrFail();
        $this->actingAs($admin);

        // 1. Create WBP
        $createRes = $this->postJson('/api/inmates', [
            'nama_lengkap' => 'Budi Santoso',
            'nomor_register' => 'BI-2025-001',
            'jenis_perkara' => 'Pidana Umum',
            'lama_pidana_tahun' => 2,
            'lama_pidana_bulan' => 0,
            'lama_pidana_hari' => 0,
            'tanggal_awal_penahanan' => '2025-01-01',
            'tanggal_putusan' => '2025-03-01',
        ]);
        $createRes->assertCreated();
        $inmateId = $createRes->json('data.id');

        // 2. Store calculation v1
        $calcPayload = [
            'inmate_id' => $inmateId,
            'lama_pidana_tahun' => 2,
            'lama_pidana_bulan' => 0,
            'lama_pidana_hari' => 0,
            'mode_penahanan' => 'normal',
            'metode_potah' => 'otomatis',
            'tanggal_awal_penahanan' => '2025-01-01',
            'tanggal_putusan' => '2025-03-01',
            'remisi' => [
                ['jenis_remisi' => 'Remisi Umum', 'tahun' => 0, 'bulan' => 1, 'hari' => 0, 'nomor_sk' => 'SK-100', 'tanggal_sk' => '2025-08-17', 'status' => 'disahkan'],
            ],
        ];

        $calc1 = $this->postJson('/api/calculations', $calcPayload);
        $calc1->assertCreated()->assertJsonPath('data.version', 1);
        $calcId = $calc1->json('data.id');

        // 3. Store calculation v2 (pastikan v1 tetap ada!)
        $calc2 = $this->postJson('/api/calculations', $calcPayload);
        $calc2->assertCreated()->assertJsonPath('data.version', 2);

        $this->assertDatabaseHas('calculations', ['id' => $calcId, 'version' => 1]);

        // 4. Verify & Export PDF / Excel
        $this->postJson("/api/calculations/{$calcId}/verify", [
            'status_verifikasi' => 'terverifikasi',
            'catatan_petugas' => 'Sesuai berkas registrasi.',
        ])->assertOk()->assertJsonPath('data.status_verifikasi', 'terverifikasi');

        $pdfRes = $this->get("/api/calculations/{$calcId}/export/pdf");
        $pdfRes->assertOk();

        $formulirPdfRes = $this->get("/api/calculations/{$calcId}/export/formulir-pdf");
        $formulirPdfRes->assertOk();

        $excelRes = $this->get("/api/calculations/{$calcId}/export/excel");
        $excelRes->assertOk();
    }
}

