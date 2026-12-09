<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
        ]);

        // Akun admin awal. Kata sandinya dibuat acak supaya tidak tersimpan di repositori, lalu ditampilkan sekali di
        // konsol (di Docker: docker compose logs app). Ganti lewat menu "Profil Saya".
        if (User::where('username', 'kominfo_1')->exists()) {
            return;
        }

        $password = Str::password(16, symbols: false);

        User::create([
            'name' => 'Admin',
            'username' => 'kominfo_1',
            'email' => 'berita@kendarikota.go.id',
            'password' => $password,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->command?->warn("Akun admin awal: kominfo_1 / {$password} (segera ganti).");
    }
}
