<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('username')->unique()->after('name');
            $table->string('role')->default('petugas')->after('password');
            $table->string('jabatan')->default('Petugas Registrasi')->after('role');
            $table->string('status')->default('aktif')->after('jabatan');
            $table->boolean('must_change_password')->default(false)->after('status');
            $table->timestamp('last_login_at')->nullable()->after('must_change_password');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username',
                'role',
                'jabatan',
                'status',
                'must_change_password',
                'last_login_at',
            ]);
        });
    }
};
