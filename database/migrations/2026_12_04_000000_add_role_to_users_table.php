<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengganti Filament Shield (spatie/laravel-permission) dengan kolom `role`
 * sederhana: "admin" atau "editor".
 *
 * Pada database lama, user dengan role `super_admin` otomatis menjadi admin.
 * Tabel-tabel permission lama (roles, permissions, dst.) TIDAK dihapus;
 * hapus manual bila sudah yakin tidak dibutuhkan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('editor')->after('password')->index();
        });

        if (Schema::hasTable('model_has_roles') && Schema::hasTable('roles')) {
            $adminIds = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->where('roles.name', 'super_admin')
                ->where('model_has_roles.model_type', 'App\\Models\\User')
                ->pluck('model_has_roles.model_id');

            if ($adminIds->isNotEmpty()) {
                DB::table('users')->whereIn('id', $adminIds)->update(['role' => 'admin']);
            }
        }

        // Pastikan selalu ada minimal satu admin agar panel tetap bisa dikelola.
        if (! DB::table('users')->where('role', 'admin')->exists()) {
            $firstUserId = DB::table('users')->orderBy('id')->value('id');

            if ($firstUserId) {
                DB::table('users')->where('id', $firstUserId)->update(['role' => 'admin']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
