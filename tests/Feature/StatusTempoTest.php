<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use App\Services\TagihanService;
use App\Support\StatusTempo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatusTempoTest extends TestCase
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
            'status' => 'kosong',
            'fasilitas' => ['WiFi'],
        ]);
    }

    private function penghuni(Room $room, string $nama): Penghuni
    {
        return Penghuni::create([
            'nama' => $nama,
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'tanggal_masuk' => now()->subMonths(3)->startOfMonth(),
        ]);
    }

    public function test_helper_status_tempo_memberi_label_telat_maju_dan_kosong(): void
    {
        $telat = StatusTempo::label(now()->subDays(6));

        $this->assertSame('6 hari telat', $telat['label']);
        $this->assertSame('badge-danger', $telat['badge']);
        $this->assertTrue($telat['telat']);

        $maju = StatusTempo::label(now()->addDays(15));

        $this->assertSame('15 hari lagi', $maju['label']);
        $this->assertSame('badge-success', $maju['badge']);
        $this->assertFalse($maju['telat']);

        $kosong = StatusTempo::label(null);

        $this->assertSame('Belum ditentukan', $kosong['label']);
        $this->assertSame('badge-warning', $kosong['badge']);
    }

    public function test_ringkasan_tagihan_menampilkan_lama_nunggak_dan_kirim_hanya_untuk_menunggak(): void
    {
        $admin = $this->admin();
        $menunggak = $this->penghuni($this->kamar('A1'), 'Siti Menunggak');

        $lunas = $this->penghuni($this->kamar('A2'), 'Budi Lunas');
        Pembayaran::create([
            'penghuni_id' => $lunas->id,
            'bulan' => now()->subMonths(3)->format('Y-m'),
            'jumlah' => 800000 * 12,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.pembayaran.index'));

        $response->assertOk();
        $response->assertSee('Lama Nunggak');
        $response->assertSee('hari telat');
        $response->assertSee(route('admin.tagihan.kirim', $menunggak->id), false);
        $response->assertDontSee(route('admin.tagihan.kirim', $lunas->id), false);
    }

    public function test_dashboard_menampilkan_kartu_total_tunggakan(): void
    {
        $admin = $this->admin();
        $penghuni = $this->penghuni($this->kamar('B1'), 'Siti Tunggak');

        $total = app(TagihanService::class)
            ->ringkasan($penghuni, collect())['jumlah_tunggakan'];

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Total Tunggakan');
        $response->assertSee('Rp '.number_format($total, 0, ',', '.'));
    }
}
