<?php

namespace Tests\Feature;

use App\Models\KonfirmasiPembayaran;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use App\Services\PembayaranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KoreksiPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function penghuni(): Penghuni
    {
        $room = Room::create([
            'nomor_kamar' => 'A1',
            'harga' => 800000,
            'status' => 'terisi',
            'fasilitas' => ['WiFi'],
        ]);

        return Penghuni::create([
            'nama' => 'Siti Aminah',
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'tanggal_masuk' => '2026-01-01',
        ]);
    }

    public function test_riwayat_admin_menampilkan_dropdown_dengan_aksi_koreksi_dan_batal(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-KOR-1',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'online',
            'tanggal_bayar' => '2026-11-03',
        ]);

        KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bukti_transfer' => 'bukti-transfer/contoh.png',
            'tanggal_kirim' => '2026-11-03',
            'bank_pengirim' => 'BRI',
            'nama_pengirim' => 'Siti Aminah',
            'nominal' => 800000,
            'status' => 'disetujui',
            'kode_transaksi' => 'TRX-KOR-1',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.pembayaran.index', ['tab' => 'riwayat']))
            ->assertOk()
            ->assertSee('bi-three-dots', false)
            ->assertSee('Koreksi')
            ->assertSee('Batal')
            ->assertSee('Bukti Pembayaran');

        $this->assertCount(1, $response->viewData('konfirmasiPerTransaksi'));
    }

    public function test_admin_bisa_mengoreksi_nominal_dan_alokasinya(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $kode = app(PembayaranService::class)->catat(
            $penghuni,
            1200000,
            '2026-11-03',
            null,
            'TRX-KOR-2',
            'manual'
        );

        $pembayaran = Pembayaran::where('kode_transaksi', $kode)->firstOrFail();

        $this->assertEquals(1200000, (float) Pembayaran::where('kode_transaksi', $kode)->sum('jumlah'));

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.koreksi', $pembayaran), [
                'nominal' => 900000,
                'catatan' => 'Nominal bukti berbeda',
            ])
            ->assertRedirect(route('admin.pembayaran.index', ['tab' => 'riwayat']))
            ->assertSessionHas('success');

        $this->assertEquals(900000, (float) Pembayaran::where('kode_transaksi', $kode)->sum('jumlah'));
        $this->assertEquals(800000, (float) Pembayaran::where('kode_transaksi', $kode)->where('bulan', '2026-01')->sum('jumlah'));
        $this->assertEquals(100000, (float) Pembayaran::where('kode_transaksi', $kode)->where('bulan', '2026-02')->sum('jumlah'));

        $catatan = (string) Pembayaran::where('kode_transaksi', $kode)->firstOrFail()->catatan;

        $this->assertStringContainsString('Nominal dikoreksi dari Rp 1.200.000 menjadi Rp 900.000', $catatan);
        $this->assertStringContainsString('Nominal bukti berbeda', $catatan);
    }

    public function test_koreksi_juga_memperbarui_nominal_konfirmasi_online(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-KOR-3',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 1000000,
            'status' => 'lunas',
            'metode' => 'online',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $konfirmasi = KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bukti_transfer' => 'bukti-transfer/contoh.png',
            'tanggal_kirim' => '2026-11-03',
            'bank_pengirim' => 'BRI',
            'nama_pengirim' => 'Siti Aminah',
            'nominal' => 1000000,
            'status' => 'disetujui',
            'kode_transaksi' => 'TRX-KOR-3',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.koreksi', $pembayaran), [
                'nominal' => 800000,
                'catatan' => 'Sesuai bukti transfer',
            ])
            ->assertSessionHas('success');

        $konfirmasi->refresh();

        $this->assertEquals(800000, (float) $konfirmasi->nominal);
        $this->assertSame('Sesuai bukti transfer', $konfirmasi->catatan_admin);
    }

    public function test_nominal_koreksi_tidak_valid_ditolak(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-KOR-4',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.koreksi', $pembayaran), [
                'nominal' => 0,
            ])
            ->assertSessionHasErrors('nominal');

        $this->assertEquals(800000, (float) $pembayaran->fresh()->jumlah);
    }

    public function test_transaksi_batal_tidak_bisa_dikoreksi(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-KOR-5',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'batal',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.koreksi', $pembayaran), [
                'nominal' => 900000,
            ])
            ->assertSessionHas('error');

        $this->assertEquals(800000, (float) $pembayaran->fresh()->jumlah);
    }

    public function test_penghuni_tidak_bisa_mengoreksi_pembayaran(): void
    {
        $penghuni = $this->penghuni();

        $pembayaran = Pembayaran::create([
            'kode_transaksi' => 'TRX-KOR-6',
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => '2026-11-03',
        ]);

        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->post(route('admin.pembayaran.koreksi', $pembayaran), [
                'nominal' => 900000,
            ])
            ->assertForbidden();

        $this->assertEquals(800000, (float) $pembayaran->fresh()->jumlah);
    }
}
