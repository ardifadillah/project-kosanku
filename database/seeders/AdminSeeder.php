<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun admin awal.
     *
     * Kredensial TIDAK ditulis di dalam kode. ADMIN_EMAIL wajib diisi di
     * .env (tidak ada nilai default). ADMIN_PASSWORD boleh dikosongkan
     * agar password acak dibuat dan ditampilkan sekali saat seeding.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');

        if (! $email) {
            throw new \RuntimeException('ADMIN_EMAIL wajib diisi di .env sebelum menjalankan db:seed.');
        }

        if (User::where('email', $email)->exists()) {
            $this->command?->info("Akun admin {$email} sudah ada, seeding dilewati.");

            return;
        }

        $password = env('ADMIN_PASSWORD');
        $passwordAcak = false;

        if (! $password) {
            $password = Str::password(24, symbols: true);
            $passwordAcak = true;
        }

        User::create([
            'name' => env('ADMIN_NAME') ?: 'Admin Kosanku',
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->command?->info("Akun admin {$email} berhasil dibuat.");

        if ($passwordAcak) {
            $this->command?->warn("Password sementara: {$password}");
            $this->command?->warn('Simpan password ini, lalu segera ganti melalui menu Pengaturan Akun.');
        }
    }
}
