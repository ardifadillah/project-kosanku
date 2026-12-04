<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class LaporanKeuanganTest extends TestCase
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
            'tanggal_masuk' => now()->subMonths(3)->startOfMonth(),
        ]);
    }

    private function bayar(Penghuni $penghuni, string $bulan, string $tanggal, float $jumlah = 800000): void
    {
        Pembayaran::create([
            'kode_transaksi' => 'TRX-'.$bulan,
            'penghuni_id' => $penghuni->id,
            'bulan' => $bulan,
            'jumlah' => $jumlah,
            'status' => 'lunas',
            'metode' => 'manual',
            'tanggal_bayar' => $tanggal,
        ]);
    }

    public function test_admin_bisa_mencatat_pengeluaran(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.laporan.store'), [
            'kategori' => 'wifi',
            'keterangan' => 'Tagihan internet November',
            'jumlah' => 350000,
            'tanggal' => '2026-11-05',
            'periode' => '2026-11',
        ]);

        $response->assertRedirect(route('admin.laporan.index', ['bulan' => '2026-11']));

        $this->assertDatabaseHas('pengeluarans', [
            'kategori' => 'wifi',
            'keterangan' => 'Tagihan internet November',
            'jumlah' => 350000,
            'user_id' => $admin->id,
        ]);
    }

    public function test_laporan_menghitung_pemasukan_pengeluaran_dan_laba_bersih(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $this->bayar($penghuni, '2026-11', '2026-11-03', 800000);
        $this->bayar($penghuni, '2026-11', '2026-11-10', 400000);

        // Pengeluaran pada periode yang sama.
        Pengeluaran::create([
            'kategori' => 'air',
            'keterangan' => 'Tagihan air',
            'jumlah' => 150000,
            'tanggal' => '2026-11-06',
            'user_id' => $admin->id,
        ]);

        Pengeluaran::create([
            'kategori' => 'keamanan',
            'keterangan' => 'Gaji keamanan',
            'jumlah' => 500000,
            'tanggal' => '2026-11-30',
            'user_id' => $admin->id,
        ]);

        // Pengeluaran bulan lain tidak boleh ikut dihitung.
        Pengeluaran::create([
            'kategori' => 'sampah',
            'keterangan' => 'Uang sampah Oktober',
            'jumlah' => 100000,
            'tanggal' => '2026-10-15',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.index', [
            'bulan' => '2026-11',
        ]));

        $response->assertOk();
        $response->assertSee('Laporan Keuangan');
        $response->assertSee('Rp 1.200.000');
        $response->assertSee('Rp 650.000');
        $response->assertSee('Rp 550.000');

        $this->assertEquals(1200000, $response->viewData('pemasukan'));
        $this->assertEquals(650000, $response->viewData('pengeluaran'));
        $this->assertEquals(550000, $response->viewData('labaBersih'));
    }

    public function test_admin_bisa_mengubah_dan_menghapus_pengeluaran(): void
    {
        $admin = $this->admin();

        $pengeluaran = Pengeluaran::create([
            'kategori' => 'maintenance_kamar',
            'keterangan' => 'Perbaiki kunci',
            'jumlah' => 75000,
            'tanggal' => '2026-11-08',
            'user_id' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.laporan.update', $pengeluaran), [
                'kategori' => 'maintenance_kamar_mandi',
                'keterangan' => 'Perbaiki shower',
                'jumlah' => 125000,
                'tanggal' => '2026-11-09',
                'periode' => '2026-11',
            ])
            ->assertRedirect(route('admin.laporan.index', ['bulan' => '2026-11']));

        $this->assertDatabaseHas('pengeluarans', [
            'id' => $pengeluaran->id,
            'kategori' => 'maintenance_kamar_mandi',
            'jumlah' => 125000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.laporan.destroy', [
                'pengeluaran' => $pengeluaran,
                'bulan' => '2026-11',
            ]))
            ->assertRedirect(route('admin.laporan.index', ['bulan' => '2026-11']));

        $this->assertDatabaseMissing('pengeluarans', ['id' => $pengeluaran->id]);
    }

    public function test_pengeluaran_tidak_valid_ditolak(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.laporan.store'), [
                'kategori' => 'tidak-ada',
                'keterangan' => '',
                'jumlah' => 0,
                'tanggal' => 'bukan-tanggal',
            ])
            ->assertSessionHasErrors(['kategori', 'keterangan', 'jumlah', 'tanggal']);

        $this->assertSame(0, Pengeluaran::count());
    }

    public function test_laporan_bisa_dicetak_pdf(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.laporan.export.pdf', [
            'bulan' => '2026-11',
        ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_laporan_tahunan_menampilkan_rekap_per_bulan(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni();

        $this->bayar($penghuni, '2026-01', '2026-01-05', 800000);
        $this->bayar($penghuni, '2026-06', '2026-06-05', 500000);
        $this->bayar($penghuni, '2026-12', '2026-12-05', 300000);
        $this->bayar($penghuni, '2025-12', '2025-12-05', 900000);

        Pengeluaran::create([
            'kategori' => 'air',
            'keterangan' => 'Air Januari',
            'jumlah' => 100000,
            'tanggal' => '2026-01-06',
        ]);

        Pengeluaran::create([
            'kategori' => 'wifi',
            'keterangan' => 'WiFi Juni',
            'jumlah' => 200000,
            'tanggal' => '2026-06-06',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.laporan.index', [
            'mode' => 'tahun',
            'tahun' => '2026',
        ]));

        $response->assertOk()
            ->assertSee('Laporan Keuangan')
            ->assertSee('Rekap Pemasukan &amp; Pengeluaran per Bulan', false)
            ->assertSee('Juni');

        $this->assertEquals(1600000, $response->viewData('pemasukan'));
        $this->assertEquals(300000, $response->viewData('pengeluaran'));
        $this->assertEquals(1300000, $response->viewData('labaBersih'));

        /** @var Collection<int, array<string, mixed>> $rekap */
        $rekap = $response->viewData('ringkasanBulanan');

        $this->assertCount(12, $rekap);
        $this->assertEquals(800000, $rekap->get(0)['pemasukan']);
        $this->assertEquals(500000, $rekap->get(5)['pemasukan']);
        $this->assertEquals(300000, $rekap->get(11)['pemasukan']);
    }

    public function test_laporan_tahunan_bisa_dicetak_pdf_dan_pengeluaran_kembali_ke_tahun(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.laporan.export.pdf', [
                'mode' => 'tahun',
                'tahun' => '2026',
            ]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->post(route('admin.laporan.store'), [
                'kategori' => 'sampah',
                'keterangan' => 'Sampah tahunan',
                'jumlah' => 120000,
                'tanggal' => '2026-03-05',
                'periode' => '2026-03',
                'mode' => 'tahun',
                'tahun' => '2026',
            ])
            ->assertRedirect(route('admin.laporan.index', [
                'mode' => 'tahun',
                'tahun' => '2026',
            ]));
    }

    public function test_penghuni_tidak_bisa_membuka_laporan_keuangan(): void
    {
        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->get(route('admin.laporan.index'))
            ->assertForbidden();
    }
}
