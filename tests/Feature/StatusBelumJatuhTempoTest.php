<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\TagihanBulananService;
use App\Services\TagihanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StatusBelumJatuhTempoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    /**
     * @return array{penghuni: Penghuni, november: Tagihan, desember: Tagihan}
     */
    private function skenarioFadli(): array
    {
        $room = Room::create([
            'nomor_kamar' => 'A1',
            'harga' => 800000,
            'status' => 'terisi',
            'fasilitas' => ['WiFi'],
        ]);

        $penghuni = Penghuni::create([
            'nama' => 'Fadli Rahman',
            'no_wa' => '081234567890',
            'room_id' => $room->id,
            'tanggal_masuk' => '2026-11-27',
            'status' => 'aktif',
        ]);

        $november = Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-11',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-11-27',
        ]);

        $desember = Tagihan::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => '2026-12',
            'jumlah' => 800000,
            'jatuh_tempo' => '2026-12-27',
        ]);

        app(PembayaranService::class)->catat(
            $penghuni,
            800000,
            '2026-11-27',
            null,
            null,
            'online'
        );

        return compact('penghuni', 'november', 'desember');
    }

    private function ringkasan(Penghuni $penghuni): array
    {
        return app(TagihanService::class)->ringkasan(
            $penghuni,
            Pembayaran::where('penghuni_id', $penghuni->id)
                ->where('status', 'lunas')
                ->get(),
            Tagihan::where('penghuni_id', $penghuni->id)->pluck('jumlah', 'bulan')
        );
    }

    public function test_tagihan_bulan_depan_belum_jatuh_tempo_tidak_dianggap_menunggak(): void
    {
        $this->travelTo(Carbon::parse('2026-12-09 10:00:00'));

        ['penghuni' => $penghuni, 'desember' => $desember] = $this->skenarioFadli();

        $dibayar = (float) Pembayaran::where('penghuni_id', $penghuni->id)
            ->where('bulan', '2026-12')
            ->where('status', 'lunas')
            ->sum('jumlah');

        $rincian = app(TagihanBulananService::class)->rincian($desember, $dibayar);

        $this->assertSame('Belum jatuh tempo', $rincian['status']);
        $this->assertSame('badge-info', $rincian['status_badge']);
        $this->assertFalse($rincian['terlambat']);
        $this->assertSame(0, $rincian['hari_telat']);
        $this->assertEquals(800000, $rincian['sisa']);

        $ringkasan = $this->ringkasan($penghuni);

        $this->assertSame('Belum jatuh tempo', $ringkasan['status']);
        $this->assertEquals(0, $ringkasan['jumlah_tunggakan']);
        $this->assertSame('2026-12-27', $ringkasan['jatuh_tempo']->toDateString());

        $this->actingAs($this->admin())
            ->get(route('admin.tagihan.index', ['bulan' => '2026-12']))
            ->assertOk()
            ->assertSee('Belum jatuh tempo')
            ->assertDontSee('Menunggak')
            ->assertDontSee('hari telat');

        $this->actingAs($this->admin())
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('Fadli Rahman')
            ->assertSee('Belum jatuh tempo')
            ->assertDontSee('hari telat');
    }

    public function test_belum_bayar_baru_menjadi_menunggak_setelah_jatuh_tempo(): void
    {
        ['penghuni' => $penghuni] = $this->skenarioFadli();

        $layanan = app(TagihanBulananService::class);

        // Tepat pada hari jatuh tempo: masih "Belum Bayar".
        $this->travelTo(Carbon::parse('2026-12-27 10:00:00'));
        $tagihan = Tagihan::where('penghuni_id', $penghuni->id)
            ->where('bulan', '2026-12')
            ->firstOrFail();
        $rincianJatuhTempo = $layanan->rincian($tagihan, 0);

        $this->assertSame('Belum Bayar', $rincianJatuhTempo['status']);
        $this->assertSame('badge-danger', $rincianJatuhTempo['status_badge']);

        // Sehari setelah jatuh tempo baru berstatus Menunggak.
        $this->travelTo(Carbon::parse('2026-12-28 10:00:00'));
        $rincian = $layanan->rincian($tagihan, 0);

        $this->assertSame('Menunggak', $rincian['status']);
        $this->assertTrue($rincian['terlambat']);
        $this->assertSame(1, $rincian['hari_telat']);
    }
}
