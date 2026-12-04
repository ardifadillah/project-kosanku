<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function kamar(string $nomor): Room
    {
        return Room::create([
            'nomor_kamar' => $nomor,
            'harga' => 800000,
            'status' => 'terisi',
            'fasilitas' => ['WiFi'],
        ]);
    }

    private function penghuni(Room $room, string $nama, ?User $user = null): Penghuni
    {
        return Penghuni::create([
            'nama' => $nama,
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'user_id' => $user?->id,
            'tanggal_masuk' => now()->subMonths(6)->startOfMonth(),
        ]);
    }

    /**
     * @param  array<int, string>  $bulan
     */
    private function transaksi(
        Penghuni $penghuni,
        string $kode,
        array $bulan,
        string $metode = 'manual',
        ?string $tanggalBayar = null
    ): void {
        foreach ($bulan as $index => $item) {
            Pembayaran::create([
                'kode_transaksi' => $kode,
                'penghuni_id' => $penghuni->id,
                'bulan' => $item,
                'jumlah' => 800000,
                'status' => 'lunas',
                'metode' => $metode,
                'tanggal_bayar' => $tanggalBayar ?? now()->toDateString(),
                'catatan' => $index === 0 ? 'Transfer bank' : null,
            ]);
        }
    }

    public function test_admin_bisa_mencari_dan_memfilter_riwayat(): void
    {
        $admin = $this->admin();
        $room = $this->kamar('A1');
        $online = $this->penghuni($room, 'Siti Online');

        $room2 = $this->kamar('A2');
        $manual = $this->penghuni($room2, 'Budi Manual');

        $this->transaksi(
            $online,
            'TRX-ONLINE-2026',
            [now()->format('Y-m')],
            'online'
        );

        $this->transaksi(
            $manual,
            'TRX-MANUAL-2025',
            [now()->subYear()->format('Y-m')],
            'manual'
        );

        $cari = $this->actingAs($admin)->get(route('admin.pembayaran.index', [
            'tab' => 'riwayat',
            'q' => 'TRX-ONLINE',
        ]));

        $cari->assertOk();
        $this->assertCount(1, $cari->viewData('pembayarans'));
        $this->assertSame('Siti Online', $cari->viewData('pembayarans')->first()->penghuni->nama);

        $filterMetode = $this->actingAs($admin)->get(route('admin.pembayaran.index', [
            'tab' => 'riwayat',
            'metode' => 'manual',
        ]));

        $this->assertCount(1, $filterMetode->viewData('pembayarans'));
        $this->assertSame('Budi Manual', $filterMetode->viewData('pembayarans')->first()->penghuni->nama);

        $filterTahun = $this->actingAs($admin)->get(route('admin.pembayaran.index', [
            'tab' => 'riwayat',
            'tahun' => now()->subYear()->format('Y'),
        ]));

        $this->assertCount(1, $filterTahun->viewData('pembayarans'));
        $this->assertSame('Budi Manual', $filterTahun->viewData('pembayarans')->first()->penghuni->nama);
    }

    public function test_ringkasan_total_mengikuti_hasil_filter(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni($this->kamar('B1'), 'Siti Aminah');

        // Satu transaksi 2 bulan (1,6 jt) + satu transaksi 1 bulan (800 rb).
        $this->transaksi(
            $penghuni,
            'TRX-DUA-BULAN',
            ['2026-01', '2026-02'],
            'online',
            '2026-02-10'
        );

        $this->transaksi(
            $penghuni,
            'TRX-SATU-BULAN',
            ['2026-03'],
            'manual',
            '2026-03-10'
        );

        $response = $this->actingAs($admin)->get(route('admin.pembayaran.index', [
            'tab' => 'riwayat',
        ]));

        $response->assertOk();
        $response->assertSee('Total');
        $response->assertSee('Rp 2.400.000');
        $this->assertSame(2, $response->viewData('totalTransaksiTampil'));
        $this->assertEquals(2400000, $response->viewData('totalNominalTampil'));
    }

    public function test_penghuni_melihat_chip_bulan_dan_total_dibayar(): void
    {
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($this->kamar('C1'), 'Budi Santoso', $user);

        $this->transaksi(
            $penghuni,
            'TRX-MULTI-BULAN',
            ['2026-01', '2026-02'],
            'online',
            '2026-02-05'
        );

        $response = $this->actingAs($user)->get(route('penghuni.pembayaran'));

        $response->assertOk();
        $response->assertSee('periode-chip', false);
        $response->assertSee('Januari 2026');
        $response->assertSee('Februari 2026');
        $response->assertSee('Rp 1.600.000');
        $response->assertSee('data-label="Periode"', false);
    }

    public function test_tabel_riwayat_memakai_label_mobile(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni($this->kamar('D1'), 'Siti Label');

        $this->transaksi($penghuni, 'TRX-LABEL', ['2026-01']);

        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index', ['tab' => 'riwayat']))
            ->assertOk()
            ->assertSee('data-label="Periode"', false)
            ->assertSee('data-label="Total Pembayaran"', false);
    }
}
