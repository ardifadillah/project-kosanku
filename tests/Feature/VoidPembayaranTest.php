<?php

namespace Tests\Feature;

use App\Models\NotifikasiPenghuni;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VoidPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function penghuni(?User $user = null, string $nomorKamar = 'A1'): Penghuni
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

    public function test_admin_bisa_membatalkan_pembayaran_tanpa_menghapus_data(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-VOID-1',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.pembayaran.void', $pembayaran),
            ['alasan' => 'Transfer dibatalkan bank']
        );

        $response->assertRedirect(route('admin.pembayaran.index', ['tab' => 'riwayat']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pembayarans', [
            'id' => $pembayaran->id,
            'kode_transaksi' => 'TRX-VOID-1',
            'status' => 'batal',
            'voided_by' => $admin->id,
        ]);

        $pembayaran->refresh();

        $this->assertNotNull($pembayaran->voided_at);
        $this->assertStringContainsString('Transfer dibatalkan bank', (string) $pembayaran->void_keterangan);
    }

    public function test_void_membatalkan_semua_alokasi_satu_transaksi(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        foreach (['2026-10', '2026-11'] as $bulan) {
            Pembayaran::create([
                'kode_transaksi' => 'TRX-VOID-2',
                'penghuni_id' => $penghuni->id,
                'bulan' => $bulan,
                'jumlah' => 400000,
                'status' => 'lunas',
                'metode' => 'manual',
                'tanggal_bayar' => '2026-11-03',
            ]);
        }

        $pertama = Pembayaran::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.void', $pertama))
            ->assertRedirect(route('admin.pembayaran.index', ['tab' => 'riwayat']));

        $this->assertSame(2, Pembayaran::where('status', 'batal')->count());
        $this->assertSame(2, Pembayaran::count());
    }

    public function test_pembayaran_batal_tidak_dihitung_sebagai_pemasukan(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-VOID-3',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $laporan = $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['bulan' => '2026-11']));

        $this->assertEquals(800000, $laporan->viewData('pemasukan'));

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.void', $pembayaran));

        $laporan = $this->actingAs($admin)
            ->get(route('admin.laporan.index', ['bulan' => '2026-11']));

        $this->assertEquals(0, $laporan->viewData('pemasukan'));

        $riwayat = $this->actingAs($admin)
            ->get(route('admin.pembayaran.index', ['tab' => 'riwayat']));

        $riwayat->assertOk()
            ->assertSee('Siti Aminah')
            ->assertSee('Batal');

        $this->assertEquals(0, $riwayat->viewData('totalNominalTampil'));
    }

    public function test_transaksi_sudah_batal_tidak_bisa_dibatalkan_lagi(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-VOID-4',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'batal',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.void', $pembayaran))
            ->assertRedirect(route('admin.pembayaran.index', ['tab' => 'riwayat']))
            ->assertSessionHas('error');

        $this->assertSame(1, Pembayaran::count());
    }

    public function test_void_membuat_notifikasi_dengan_alasan_di_dashboard_penghuni(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($user);

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-NOTIF-1',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $this->actingAs($admin)->post(
            route('admin.pembayaran.void', $pembayaran),
            ['alasan' => 'Nominal tidak sesuai bukti']
        );

        $this->assertDatabaseHas('notifikasi_penghunis', [
            'penghuni_id' => $penghuni->id,
            'pembayaran_id' => $pembayaran->id,
            'admin_id' => $admin->id,
            'judul' => 'Pembayaran dibatalkan',
            'jumlah' => 800000,
        ]);

        $notifikasi = NotifikasiPenghuni::firstOrFail();

        $this->assertStringContainsString('Nominal tidak sesuai bukti', $notifikasi->pesan);
        $this->assertNull($notifikasi->dibaca_pada);

        $dashboard = $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Pembayaran dibatalkan')
            ->assertSee('Nominal tidak sesuai bukti');

        $this->assertCount(1, $dashboard->viewData('notifikasis'));
    }

    public function test_penghuni_bisa_menutup_notifikasi_dengan_tombol_x(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($user);

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-NOTIF-2',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $this->actingAs($admin)->post(route('admin.pembayaran.void', $pembayaran));

        $notifikasi = NotifikasiPenghuni::firstOrFail();

        $this->actingAs($user)
            ->post(route('penghuni.notifikasi.baca', $notifikasi))
            ->assertRedirect(route('penghuni.dashboard'));

        $this->assertNotNull($notifikasi->fresh()->dibaca_pada);

        $dashboard = $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertDontSee('Pembayaran dibatalkan');

        $this->assertCount(0, $dashboard->viewData('notifikasis'));
    }

    public function test_penghuni_lain_tidak_bisa_menutup_notifikasi(): void
    {
        $admin = $this->admin();
        $pemilik = $this->penghuni(User::factory()->create(['role' => 'penghuni']));
        $lain = User::factory()->create(['role' => 'penghuni']);
        $this->penghuni($lain, 'A2');

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-NOTIF-3',
            'penghuni_id' => $pemilik->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $this->actingAs($admin)->post(route('admin.pembayaran.void', $pembayaran));

        $notifikasi = NotifikasiPenghuni::firstOrFail();

        $this->actingAs($lain)
            ->post(route('penghuni.notifikasi.baca', $notifikasi))
            ->assertForbidden();

        $this->assertNull($notifikasi->fresh()->dibaca_pada);
    }

    public function test_penghuni_tidak_bisa_membatalkan_pembayaran(): void
    {
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-VOID-5',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->post(route('admin.pembayaran.void', $pembayaran))
            ->assertForbidden();

        $this->assertSame('lunas', $pembayaran->fresh()->status);
    }
}
