<?php

namespace Tests\Feature;

use App\Models\KonfirmasiPembayaran;
use App\Models\Penghuni;
use App\Models\RekeningAdmin;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiPenghuniTest extends TestCase
{
    use RefreshDatabase;

    private function buatPenghuni(?User $user = null, string $nomorKamar = 'A1'): Penghuni
    {
        $room = Room::create([
            'nomor_kamar' => $nomorKamar,
            'harga' => 800000,
            'status' => 'terisi',
            'fasilitas' => ['WiFi'],
        ]);

        return Penghuni::create([
            'nama' => 'Siti Aminah',
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'user_id' => $user?->id,
            'tanggal_masuk' => '2026-01-01',
        ]);
    }

    private function buatKonfirmasi(Penghuni $penghuni): KonfirmasiPembayaran
    {
        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Kosanku',
            'is_active' => true,
        ]);

        return KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuni->id,
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => 'bukti-transfer/REF-001.jpg',
            'tanggal_kirim' => '2026-11-24',
            'bank_pengirim' => 'BRI',
            'nama_pengirim' => 'Siti Aminah',
            'nominal' => 800000,
            'status' => 'menunggu',
        ]);
    }

    public function test_notifikasi_konfirmasi_yang_ditutup_tidak_muncul_lagi_setelah_pindah_menu_dan_login_ulang(): void
    {
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->buatPenghuni($user);
        $konfirmasi = $this->buatKonfirmasi($penghuni);

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('sedang menunggu persetujuan admin');

        $this->actingAs($user)
            ->post(route('penghuni.konfirmasi.tutup-notifikasi', $konfirmasi))
            ->assertRedirect(route('penghuni.dashboard'));

        $this->assertNotNull($konfirmasi->fresh()->ditutup_pada);

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertDontSee('sedang menunggu persetujuan admin');

        $this->actingAs($user)
            ->get(route('penghuni.kamar'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertDontSee('sedang menunggu persetujuan admin');

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('penghuni.dashboard'));

        $dashboard = $this->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertDontSee('sedang menunggu persetujuan admin');

        $this->assertCount(0, $dashboard->viewData('konfirmasiPembayarans'));
    }

    public function test_penghuni_lain_tidak_bisa_menutup_notifikasi_konfirmasi(): void
    {
        $pemilik = $this->buatPenghuni(User::factory()->create(['role' => 'penghuni']));
        $lain = User::factory()->create(['role' => 'penghuni']);
        $this->buatPenghuni($lain, 'A2');

        $konfirmasi = $this->buatKonfirmasi($pemilik);

        $this->actingAs($lain)
            ->post(route('penghuni.konfirmasi.tutup-notifikasi', $konfirmasi))
            ->assertForbidden();

        $this->assertNull($konfirmasi->fresh()->ditutup_pada);
    }

    public function test_perubahan_status_admin_membuka_kembali_notifikasi_yang_sudah_ditutup(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->buatPenghuni($user);
        $konfirmasi = $this->buatKonfirmasi($penghuni);

        $this->actingAs($user)
            ->post(route('penghuni.konfirmasi.tutup-notifikasi', $konfirmasi))
            ->assertRedirect(route('penghuni.dashboard'));

        $this->assertNotNull($konfirmasi->fresh()->ditutup_pada);

        $this->actingAs($admin)->post(
            route('admin.konfirmasi.tolak', $konfirmasi),
            ['catatan_admin' => 'Bukti transfer buram']
        );

        $konfirmasi->refresh();

        $this->assertSame('ditolak', $konfirmasi->status);
        $this->assertNull($konfirmasi->ditutup_pada);

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Bukti transfer kamu ditolak admin.')
            ->assertSee('Bukti transfer buram');
    }
}
