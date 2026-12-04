<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\TagihanPengingat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiklusPenghuniTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function kamar(string $nomor = 'A1'): Room
    {
        return Room::create([
            'nomor_kamar' => $nomor,
            'harga' => 800000,
            'status' => 'kosong',
            'fasilitas' => ['WiFi'],
        ]);
    }

    private function penghuni(Room $room, string $nama = 'Siti Aminah'): Penghuni
    {
        return Penghuni::create([
            'nama' => $nama,
            'no_wa' => '081234567890',
            'alamat' => 'Jl. Melati No. 2',
            'room_id' => $room->id,
            'tanggal_masuk' => now()->subMonths(3)->startOfMonth(),
        ]);
    }

    public function test_admin_bisa_menandai_penghuni_purna_dan_kamar_kosong(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        $this->actingAs($this->admin())
            ->post(route('admin.penghuni.keluar', $penghuni))
            ->assertRedirect(route('admin.penghuni.index'));

        $this->assertDatabaseHas('penghunis', [
            'id' => $penghuni->id,
            'status' => 'purna',
        ]);

        $this->assertNotNull($penghuni->fresh()->tanggal_keluar);
        $this->assertSame('kosong', $room->fresh()->status);
    }

    public function test_kamar_bisa_ditempati_penghuni_baru_setelah_yang_lama_purna(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $lama = $this->penghuni($room, 'Penghuni Lama');

        $this->actingAs($admin)->post(route('admin.penghuni.keluar', $lama));

        $response = $this->actingAs($admin)->post(route('admin.penghuni.store'), [
            'nama' => 'Penghuni Baru',
            'no_wa' => '081298765432',
            'room_id' => $room->id,
            'tanggal_masuk' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('admin.penghuni.index'));
        $this->assertSame('purna', $lama->fresh()->status);
        $this->assertSame('terisi', $room->fresh()->status);
        $this->assertDatabaseHas('penghunis', ['nama' => 'Penghuni Baru', 'status' => 'aktif']);
    }

    public function test_penghuni_purna_hanya_muncul_di_tab_purna(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $aktif = $this->penghuni($room, 'Masih Aktif');
        $purna = $this->penghuni($this->kamar('B2'), 'Sudah Purna');
        $this->actingAs($admin)->post(route('admin.penghuni.keluar', $purna));

        $this->actingAs($admin)->get(route('admin.penghuni.index'))
            ->assertOk()
            ->assertSee('Masih Aktif')
            ->assertDontSee('Sudah Purna');

        $this->actingAs($admin)->get(route('admin.penghuni.index', ['status' => 'purna']))
            ->assertOk()
            ->assertSee('Sudah Purna')
            ->assertDontSee('Masih Aktif');
    }

    public function test_riwayat_pembayaran_penghuni_purna_tetap_tersimpan(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->subMonth()->format('Y-m'),
            'jumlah' => 800000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->subMonth()->toDateString(),
        ]);

        $this->actingAs($this->admin())->post(route('admin.penghuni.keluar', $penghuni));

        $this->assertDatabaseHas('pembayarans', [
            'penghuni_id' => $penghuni->id,
            'jumlah' => 800000,
        ]);
        $this->assertSame('purna', $penghuni->fresh()->status);
    }

    public function test_kirim_tagihan_mencatat_pengingat_dan_mencegah_duplikat(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        $this->actingAs($admin)
            ->post(route('admin.tagihan.kirim', $penghuni))
            ->assertRedirect();

        $this->assertDatabaseHas('tagihan_pengingats', [
            'penghuni_id' => $penghuni->id,
            'admin_id' => $admin->id,
            'kanal' => 'whatsapp',
        ]);

        $this->assertSame(1, TagihanPengingat::count());

        $this->actingAs($admin)
            ->post(route('admin.tagihan.kirim', $penghuni))
            ->assertRedirect(route('admin.pembayaran.index', ['tab' => 'ringkasan']))
            ->assertSessionHas('error');

        $this->assertSame(1, TagihanPengingat::count());
    }

    public function test_dashboard_menampilkan_riwayat_pengingat(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $penghuni = $this->penghuni($room, 'Siti Pengingat');

        $this->actingAs($admin)->post(route('admin.tagihan.kirim', $penghuni));

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Pengingat')
            ->assertSee('Siti Pengingat');
    }

    public function test_hapus_penghuni_purna_tidak_mengosongkan_kamar_yang_ditempati_penghuni_lain(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $purna = $this->penghuni($room, 'Lama');

        $this->actingAs($admin)->post(route('admin.penghuni.keluar', $purna));

        $this->actingAs($admin)->post(route('admin.penghuni.store'), [
            'nama' => 'Baru',
            'no_wa' => '081298765432',
            'room_id' => $room->id,
            'tanggal_masuk' => now()->toDateString(),
        ]);

        $this->actingAs($admin)->delete(route('admin.penghuni.destroy', $purna))
            ->assertRedirect(route('admin.penghuni.index'));

        $this->assertSame('terisi', $room->fresh()->status);
    }
}
