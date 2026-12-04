<?php

namespace Tests\Feature;

use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusKamarTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function kamar(string $nomor = 'A1', string $status = 'terisi'): Room
    {
        return Room::create([
            'nomor_kamar' => $nomor,
            'harga' => 800000,
            'status' => $status,
            'fasilitas' => ['WiFi'],
        ]);
    }

    private function penghuni(Room $room, string $nama = 'Siti Aminah'): Penghuni
    {
        return Penghuni::create([
            'nama' => $nama,
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'tanggal_masuk' => now()->subMonths(3)->startOfMonth(),
        ]);
    }

    public function test_halaman_kamar_menampilkan_nama_penghuni_dan_popup_kamar_terisi(): void
    {
        $room = $this->kamar();
        $this->penghuni($room, 'Siti Aminah');

        $this->actingAs($this->admin())
            ->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('Dihuni: Siti Aminah')
            ->assertSee('Kamar Sedang Diisi')
            ->assertSee('sedang diisi oleh')
            ->assertSee('data-penghuni="Siti Aminah"', false);
    }

    public function test_kamar_terisi_bisa_mengubah_harga_lewat_form_edit(): void
    {
        $room = $this->kamar();
        $this->penghuni($room, 'Siti Aminah');

        $response = $this->actingAs($this->admin())
            ->get(route('admin.kamar.index'));

        $response->assertOk()
            ->assertSee('data-bs-target="#kamarEditModal'.$room->id.'"', false)
            ->assertSee('id="edit_harga_'.$room->id.'"', false)
            ->assertSee('data-penghuni="Siti Aminah"', false);

        // Field harga tidak disabled, field lain disabled.
        $html = $response->getContent();

        preg_match('/<input[^>]*id="edit_harga_'.$room->id.'"[^>]*>/', $html, $hargaInput);
        $this->assertNotEmpty($hargaInput);
        $this->assertStringNotContainsString('disabled', $hargaInput[0]);

        preg_match('/<input[^>]*id="edit_nomor_kamar_'.$room->id.'"[^>]*>/', $html, $nomorInput);
        $this->assertNotEmpty($nomorInput);
        $this->assertStringContainsString('disabled', $nomorInput[0]);
    }

    public function test_status_kamar_tidak_bisa_diubah_saat_masih_dihuni(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $this->penghuni($room, 'Siti Aminah');

        $response = $this->actingAs($admin)->put(route('admin.kamar.update', $room), [
            'nomor_kamar' => 'A1',
            'harga' => 800000,
            'status' => 'kosong',
            'fasilitas' => 'WiFi',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');

        $this->assertSame('terisi', $room->fresh()->status);
        $this->assertStringContainsString(
            'Siti Aminah',
            (string) session('error')
        );
    }

    public function test_data_lain_tetap_bisa_diperbarui_selama_status_tetap_terisi(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $this->penghuni($room);

        // Saat kamar terisi, hanya harga yang bisa diubah.
        $this->actingAs($admin)->put(route('admin.kamar.update', $room), [
            'harga' => 900000,
        ])->assertRedirect(route('admin.kamar.index'));

        $room->refresh();

        $this->assertSame('900000.00', $room->harga);
        $this->assertSame('terisi', $room->status);
        // Fasilitas tidak berubah saat kamar terisi.
        $this->assertSame(['WiFi'], $room->fasilitas);
    }

    public function test_kamar_yang_dihuni_tidak_bisa_dihapus(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $this->penghuni($room);

        $this->actingAs($admin)
            ->delete(route('admin.kamar.destroy', $room))
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('rooms', ['id' => $room->id]);
    }

    public function test_kamar_kosong_tetap_bisa_diedit_dan_diubah_statusnya(): void
    {
        $admin = $this->admin();
        $room = $this->kamar('B2', 'kosong');

        $this->actingAs($admin)
            ->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('kamarEditModal'.$room->id, false);

        $this->actingAs($admin)->put(route('admin.kamar.update', $room), [
            'nomor_kamar' => 'B2',
            'harga' => 850000,
            'status' => 'maintenance',
            'fasilitas' => 'WiFi',
        ])->assertRedirect(route('admin.kamar.index'));

        $this->assertSame('maintenance', $room->fresh()->status);
    }
}
