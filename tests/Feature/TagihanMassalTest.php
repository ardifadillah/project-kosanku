<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\Tagihan;
use App\Models\TagihanPengingat;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\TagihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TagihanMassalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function kamar(string $nomor = 'A1', float $harga = 800000): Room
    {
        return Room::create([
            'nomor_kamar' => $nomor,
            'harga' => $harga,
            'status' => 'terisi',
            'fasilitas' => ['WiFi'],
        ]);
    }

    private function penghuni(
        Room $room,
        string $nama = 'Siti Aminah',
        string $status = 'aktif',
        string $masuk = '2026-11-01'
    ): Penghuni {
        return Penghuni::create([
            'nama' => $nama,
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'tanggal_masuk' => $masuk,
            'status' => $status,
        ]);
    }

    public function test_admin_bisa_membuat_tagihan_massal_untuk_penghuni_aktif(): void
    {
        $admin = $this->admin();

        $siti = $this->penghuni($this->kamar('A1', 800000), 'Siti Aminah');
        $budi = $this->penghuni($this->kamar('B1', 1000000), 'Budi Santoso', 'aktif', '2026-10-15');
        $this->penghuni($this->kamar('C1'), 'Mantan Penghuni', 'purna');

        $this->actingAs($admin)
            ->post(route('admin.tagihan.generate'), ['bulan' => '2026-11'])
            ->assertRedirect(route('admin.tagihan.index', ['bulan' => '2026-11']))
            ->assertSessionHas('success');

        $this->assertSame(2, Tagihan::count());

        $this->assertDatabaseHas('tagihans', [
            'penghuni_id' => $siti->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01 00:00:00',
            'user_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('tagihans', [
            'penghuni_id' => $budi->id,
            'bulan' => '2026-11',
            'jumlah' => 1000000,
            'jatuh_tempo' => '2026-11-15 00:00:00',
        ]);

        // Generate ulang tidak menduplikasi tagihan.
        $this->actingAs($admin)
            ->post(route('admin.tagihan.generate'), ['bulan' => '2026-11'])
            ->assertSessionHas('success');

        $this->assertSame(2, Tagihan::count());
    }

    public function test_nominal_tagihan_tidak_berubah_saat_harga_kamar_naik(): void
    {
        // Kunci waktu sebelum jatuh tempo Desember agar test tidak gagal
        // hanya karena tanggal sistem sudah melewati 1 Desember.
        $this->travelTo(Carbon::parse('2026-11-15 10:00:00'));

        $room = $this->kamar('A1', 800000);
        $penghuni = $this->penghuni($room);

        Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01',
        ]);

        Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-12-01',
        ]);

        // Harga kamar naik setelah tagihan dibuat.
        $room->update(['harga' => 1200000]);
        $penghuni->refresh()->load('room');

        app(PembayaranService::class)->catat(
            $penghuni,
            1200000,
            '2026-11-05'
        );

        // Dana mengikuti snapshot: 800rb untuk November, 400rb untuk Desember.
        $this->assertDatabaseHas('pembayarans', [
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
        ]);

        $this->assertDatabaseHas('pembayarans', [
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 400000,
        ]);

        $ringkasan = app(TagihanService::class)->ringkasan(
            $penghuni,
            Pembayaran::where('penghuni_id', $penghuni->id)->get(),
            Tagihan::where('penghuni_id', $penghuni->id)->pluck('jumlah', 'bulan')
        );

        // Desember belum jatuh tempo, jadi belum dihitung sebagai tunggakan.
        $this->assertEquals(0, $ringkasan['jumlah_tunggakan']);
    }

    public function test_halaman_tagihan_menampilkan_status_belum_bayar_sebagian_dan_lunas(): void
    {
        // Kunci waktu tepat pada jatuh tempo agar status tidak berubah
        // menjadi Menunggak hanya karena tanggal sistem sudah lewat.
        $this->travelTo(Carbon::parse('2026-11-01 10:00:00'));

        $admin = $this->admin();
        $room = $this->kamar('A1', 800000);
        $penghuni = $this->penghuni($room);

        Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.tagihan.index', ['bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Tagihan Bulanan')
            ->assertSee('Belum Bayar')
            ->assertSee('Rp 800.000');

        app(PembayaranService::class)->catat($penghuni, 300000, '2026-11-05');

        $this->actingAs($admin)
            ->get(route('admin.tagihan.index', ['bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Sebagian')
            ->assertSee('Rp 500.000');

        app(PembayaranService::class)->catat($penghuni, 500000, '2026-11-10');

        $this->actingAs($admin)
            ->get(route('admin.tagihan.index', ['bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertDontSee('Belum Bayar');
    }

    public function test_pengingat_massal_hanya_menampilkan_tagihan_belum_lunas(): void
    {
        $admin = $this->admin();

        $penghuniLunas = $this->penghuni($this->kamar('A1'), 'Siti Aminah');
        $penghuniBelum = $this->penghuni($this->kamar('B1'), 'Budi Santoso');
        $penghuniPurna = $this->penghuni($this->kamar('C1'), 'Mantan Purna', 'purna');

        Tagihan::create([
            'penghuni_id' => $penghuniPurna->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01',
        ]);

        Tagihan::create([
            'penghuni_id' => $penghuniLunas->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01',
        ]);

        Tagihan::create([
            'penghuni_id' => $penghuniBelum->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01',
        ]);

        app(PembayaranService::class)->catat($penghuniLunas, 800000, '2026-11-03');

        $this->actingAs($admin)
            ->get(route('admin.tagihan.pengingat', ['bulan' => '2026-11']))
            ->assertOk()
            ->assertSee('Antrean Pengingat')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Siti Aminah')
            ->assertDontSee('Mantan Purna');
    }

    public function test_admin_bisa_mengirim_pengingat_tagihan_bulanan(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni($this->kamar('A1'));

        $tagihan = Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tagihan.invoice.kirim', $tagihan))
            ->assertRedirectContains('https://wa.me/6281234567890');

        $this->assertDatabaseHas('tagihan_pengingats', [
            'penghuni_id' => $penghuni->id,
            'tagihan_id' => $tagihan->id,
            'admin_id' => $admin->id,
            'jumlah' => 800000,
            'kanal' => 'whatsapp',
        ]);

        // Pengingat ganda dalam 24 jam tidak membuat halaman error.
        $this->actingAs($admin)
            ->post(route('admin.tagihan.invoice.kirim', $tagihan))
            ->assertRedirect(route('admin.tagihan.pengingat', ['bulan' => '2026-11']))
            ->assertSessionHas('error');

        $this->assertSame(1, TagihanPengingat::count());
    }

    public function test_pengingat_bulan_berbeda_tidak_saling_terkunci(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni($this->kamar('A1'));

        $november = Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-01',
        ]);

        $desember = Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-12-01',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.tagihan.invoice.kirim', $november))
            ->assertRedirectContains('https://wa.me/6281234567890');

        // Pengingat bulan lain tetap boleh dikirim.
        $this->actingAs($admin)
            ->post(route('admin.tagihan.invoice.kirim', $desember))
            ->assertRedirectContains('https://wa.me/6281234567890');

        $this->assertSame(2, TagihanPengingat::count());
    }

    public function test_penghuni_tidak_bisa_membuka_tagihan_bulanan(): void
    {
        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->get(route('admin.tagihan.index'))
            ->assertForbidden();

        $this->actingAs($user)
            ->post(route('admin.tagihan.generate'), ['bulan' => '2026-11'])
            ->assertForbidden();
    }
}
