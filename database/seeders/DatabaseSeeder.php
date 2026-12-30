<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun Super Administrator Utama: Wulan
        $initialPassword = env('ADMIN_INITIAL_PASSWORD');
        if (empty($initialPassword)) {
            $initialPassword = bin2hex(random_bytes(12));
        }

        User::updateOrCreate(
            ['username' => 'Wulan'],
            [
                'name' => 'Wulan',
                'email' => 'wulan.admin@lapas.go.id',
                'password' => Hash::make($initialPassword),
                'role' => 'super_admin',
                'jabatan' => 'Super Administrator',
                'status' => 'aktif',
                'must_change_password' => true,
            ]
        );

        // Pengaturan awal aplikasi
        $defaults = [
            ['key' => 'nama_instansi', 'value' => 'Lembaga Pemasyarakatan', 'description' => 'Nama UPT Pemasyarakatan'],
            ['key' => 'kota_instansi', 'value' => 'Bekasi', 'description' => 'Kota/Kabupaten UPT'],
            ['key' => 'kepala_seksi_registrasi', 'value' => 'Kepala Subseksi Registrasi', 'description' => 'Jabatan penandatangan laporan'],
            ['key' => 'versi_teleram', 'value' => 'TELERAM REGISTRASI - 2017 (Schrikkeljaren 2000-2028)', 'description' => 'Referensi kalender TELERAM'],
        ];

        foreach ($defaults as $setting) {
            AppSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
