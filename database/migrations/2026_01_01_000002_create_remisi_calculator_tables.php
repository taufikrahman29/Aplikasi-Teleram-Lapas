<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inmates', function (Blueprint $table) {
            $table->id();
            // A. Identitas
            $table->string('nama_lengkap');
            $table->string('bin_binti')->nullable();
            $table->string('nama_orang_tua')->nullable();
            $table->string('nomor_register')->unique();
            $table->date('tanggal_lahir')->nullable();
            $table->string('agama')->nullable();
            $table->string('kewarganegaraan')->default('Indonesia');

            // B. Data Perkara
            $table->string('jenis_perkara');
            $table->string('jenis_pidana')->default('Pidana Penjara');
            $table->string('nomor_putusan')->nullable();
            $table->date('tanggal_putusan')->nullable();
            $table->date('tanggal_bht')->nullable();
            $table->unsignedInteger('lama_pidana_tahun')->default(0);
            $table->unsignedInteger('lama_pidana_bulan')->default(0);
            $table->unsignedInteger('lama_pidana_hari')->default(0);
            $table->unsignedInteger('lama_pidana_map_hari')->default(0);

            $table->decimal('pidana_denda', 18, 2)->default(0);
            $table->unsignedInteger('subsider_denda_tahun')->default(0);
            $table->unsignedInteger('subsider_denda_bulan')->default(0);
            $table->unsignedInteger('subsider_denda_hari')->default(0);
            $table->boolean('subsider_denda_dibayar')->default(false);

            $table->unsignedInteger('subsider_up_tahun')->default(0);
            $table->unsignedInteger('subsider_up_bulan')->default(0);
            $table->unsignedInteger('subsider_up_hari')->default(0);
            $table->boolean('subsider_up_dibayar')->default(false);

            $table->unsignedInteger('subsider_restitusi_tahun')->default(0);
            $table->unsignedInteger('subsider_restitusi_bulan')->default(0);
            $table->unsignedInteger('subsider_restitusi_hari')->default(0);
            $table->boolean('subsider_restitusi_dibayar')->default(false);

            // C. Data Penahanan
            $table->date('tanggal_awal_penahanan')->nullable();
            $table->date('tanggal_penahanan_akhir')->nullable();
            $table->date('tanggal_mulai_menjalani_putusan')->nullable();
            $table->date('tanggal_pertama_ditahan_golongan')->nullable();
            $table->date('tanggal_eksekusi_ba8')->nullable();
            $table->string('status_penahanan')->default('Narapidana');
            $table->string('mode_penahanan')->default('normal');
            $table->text('catatan')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('detention_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inmate_id')->constrained('inmates')->cascadeOnDelete();
            $table->string('jenis_penahanan')->default('rutan');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::create('remissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inmate_id')->constrained('inmates')->cascadeOnDelete();
            $table->string('jenis_remisi');
            $table->unsignedInteger('tahun')->default(0);
            $table->unsignedInteger('bulan')->default(0);
            $table->unsignedInteger('hari')->default(0);
            $table->unsignedInteger('total_hari')->default(0);
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('status')->default('usulan'); // usulan, disahkan, ditolak
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inmate_id')->constrained('inmates')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('parent_calculation_id')->nullable()->constrained('calculations')->nullOnDelete();
            $table->string('metode_perhitungan')->default('TELERAM_SDP');
            $table->string('status_verifikasi')->default('menunggu_verifikasi');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->json('input_snapshot');
            $table->json('remission_snapshot');
            $table->json('result_snapshot');
            $table->text('catatan_petugas')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('calculations');
        Schema::dropIfExists('remissions');
        Schema::dropIfExists('detention_periods');
        Schema::dropIfExists('inmates');
    }
};

