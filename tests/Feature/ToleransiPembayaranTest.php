<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\TagihanBulananService;
use App\Services\TagihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ToleransiPembayaranTest extends TestCase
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
            'nama' => 'Rafli',
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'tanggal_masuk' => '2026-12-04',
            'status' => 'aktif',
        ]);
    }

    public function test_selisih_pembulatan_tidak_membuat_tagihan_menunggak(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));

        $penghuni = $this->penghuni();

        $tagihan = Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-12-04',
        ]);

        // Pembayaran transfer nyata bisa lebih kecil beberapa sen karena
        // pembulatan (mis. 799.999,92 untuk tagihan Rp 800.000).
        $pembayaran = Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 799999.92,
            'status' => 'lunas',
            'metode' => 'online',
            'tanggal_bayar' => '2026-12-04',
        ]);

        $rincian = app(TagihanBulananService::class)->rincian($tagihan, 799999.92);

        $this->assertSame('Lunas', $rincian['status']);
        $this->assertSame(0.0, $rincian['sisa']);
        $this->assertFalse($rincian['terlambat']);
        $this->assertSame(0, $rincian['hari_telat']);

        $ringkasan = app(TagihanService::class)->ringkasan(
            $penghuni,
            collect([$pembayaran]),
            Tagihan::where('penghuni_id', $penghuni->id)->pluck('jumlah', 'bulan')
        );

        $this->assertSame('Lunas', $ringkasan['status']);
        $this->assertEquals(0, $ringkasan['jumlah_tunggakan']);

        $this->actingAs($this->admin())
            ->get(route('admin.tagihan.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertDontSee('Menunggak')
            ->assertDontSee('hari telat');
    }

    public function test_ringkasan_tagihan_tidak_menampilkan_lama_nunggak_untuk_selisih_pembulatan(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));

        $penghuni = $this->penghuni();

        Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-12-04',
        ]);

        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 799999.92,
            'status' => 'lunas',
            'metode' => 'online',
            'tanggal_bayar' => '2026-12-04',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('Rafli')
            ->assertDontSee('hari telat');
    }
}
