<?php

namespace Tests\Feature;

use App\Models\KonfirmasiPembayaran;
use App\Models\Penghuni;
use App\Models\RekeningAdmin;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BatasAksesFileTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function penghuni(array $atribut = []): Penghuni
    {
        $room = Room::create([
            'nomor_kamar' => 'A1',
            'harga' => 800000,
            'status' => 'terisi',
            'fasilitas' => ['WiFi'],
        ]);

        return Penghuni::create(array_merge([
            'nama' => 'Siti Aminah',
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'tanggal_masuk' => now()->subMonths(3)->startOfMonth(),
        ], $atribut));
    }

    public function test_akses_bukti_transfer_dibatasi_per_menit(): void
    {
        Storage::fake('local');

        $penghuni = $this->penghuni();

        Storage::disk('local')->put('bukti-transfer/uji.png', 'isi-gambar');

        $konfirmasi = KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuni->id,
            'rekening_admin_id' => RekeningAdmin::create([
                'nama_bank' => 'BCA',
                'nomor_rekening' => '1234567890',
                'atas_nama' => 'Kosanku',
                'is_active' => true,
            ])->id,
            'bukti_transfer' => 'bukti-transfer/uji.png',
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BCA',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 800000,
            'status' => 'menunggu',
        ]);

        $admin = $this->admin();

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($admin)
                ->get(route('konfirmasi.bukti', $konfirmasi))
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get(route('konfirmasi.bukti', $konfirmasi))
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }

    public function test_akses_foto_ktp_dibatasi_per_menit(): void
    {
        Storage::fake('local');

        $penghuni = $this->penghuni(['foto_ktp' => 'ktp/ktp-test.png']);

        Storage::disk('local')->put('ktp/ktp-test.png', 'isi-ktp');

        $admin = $this->admin();

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($admin)
                ->get(route('admin.penghuni.ktp', $penghuni))
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get(route('admin.penghuni.ktp', $penghuni))
            ->assertStatus(429)
            ->assertHeader('Retry-After');
    }
}
