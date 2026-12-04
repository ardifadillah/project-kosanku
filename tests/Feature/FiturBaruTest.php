<?php

namespace Tests\Feature;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use App\Support\Whatsapp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FiturBaruTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function kamar(): Room
    {
        return Room::create([
            'nomor_kamar' => 'B1',
            'harga' => 800000,
            'status' => 'kosong',
            'fasilitas' => ['WiFi'],
        ]);
    }

    private function penghuni(Room $room, ?User $user = null, array $extra = []): Penghuni
    {
        return Penghuni::create(array_merge([
            'nama' => 'Siti Aminah',
            'no_wa' => '081234567890',
            'alamat' => 'Jl. Melati No. 2',
            'room_id' => $room->id,
            'user_id' => $user?->id,
            'tanggal_masuk' => now()->subMonths(4)->startOfMonth(),
        ], $extra));
    }

    public function test_helper_whatsapp_menormalkan_nomor_dan_membuat_link(): void
    {
        $this->assertSame('6281234567890', Whatsapp::nomor('081234567890'));
        $this->assertSame('6281234567890', Whatsapp::nomor('+62 812-3456-7890'));

        $link = Whatsapp::link('081234567890', 'Halo, tagihan Anda Rp 100.000');

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $link);
        $this->assertStringContainsString('tagihan%20Anda', $link);
    }

    public function test_admin_bisa_menyimpan_nik_dan_foto_ktp_penghuni(): void
    {
        Storage::fake('local');

        $admin = $this->admin();
        $room = $this->kamar();

        $response = $this->actingAs($admin)->post(route('admin.penghuni.store'), [
            'nama' => 'Siti Aminah',
            'no_wa' => '081234567890',
            'nik' => '3174012005900003',
            'foto_ktp' => UploadedFile::fake()->createWithContent(
                'ktp.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
            ),
            'room_id' => $room->id,
            'tanggal_masuk' => now()->toDateString(),
        ]);

        $response->assertRedirect(route('admin.penghuni.index'));

        $penghuni = Penghuni::firstOrFail();

        $this->assertSame('3174012005900003', $penghuni->nik);
        $this->assertNotNull($penghuni->foto_ktp);
        Storage::disk('local')->assertExists($penghuni->foto_ktp);
    }

    public function test_nik_ditolak_jika_bukan_16_digit(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();

        $this->actingAs($admin)
            ->post(route('admin.penghuni.store'), [
                'nama' => 'Siti Aminah',
                'no_wa' => '081234567890',
                'nik' => '12345',
                'room_id' => $room->id,
                'tanggal_masuk' => now()->toDateString(),
            ])
            ->assertSessionHasErrors('nik');
    }

    public function test_foto_ktp_hanya_bisa_diakses_admin(): void
    {
        Storage::fake('local');

        $path = 'ktp/ktp-test.png';
        Storage::disk('local')->put($path, 'isi-ktp');

        $room = $this->kamar();
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user, ['foto_ktp' => $path]);

        $this->actingAs($this->admin())
            ->get(route('admin.penghuni.ktp', $penghuni))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($user)
            ->get(route('admin.penghuni.ktp', $penghuni))
            ->assertForbidden();
    }

    public function test_kirim_tagihan_mengarahkan_ke_wa_me_untuk_penghuni_menunggak(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        $response = $this->actingAs($this->admin())
            ->post(route('admin.tagihan.kirim', $penghuni));

        $location = urldecode((string) $response->headers->get('Location'));

        $response->assertRedirect();
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $location);
        $this->assertStringContainsString('Siti Aminah', $location);
        $this->assertStringContainsString('Jumlah tunggakan', $location);
    }

    public function test_form_kirim_tagihan_membuka_tab_baru_ke_whatsapp(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        // Perbaikan bug "tidak respon / halaman putih": form kirim WhatsApp
        // kembali memakai target="_blank" agar halaman admin tidak navigasi
        // jauh dan WhatsApp dibuka di tab baru. COOP diatur
        // same-origin-allow-popups supaya popup tidak diblokir.
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(
                'action="'.route('admin.tagihan.kirim', $penghuni).'" target="_blank"',
                false
            );
    }

    public function test_form_kirim_tagihan_memakai_fetch_agar_url_internal_tidak_tampil(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        // data-wa-form menandakan form diproses fetch + window.open, bukan
        // submit biasa (redirect 302 ke wa.me diblokir CSP form-action Chrome).
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-wa-form', false);
    }

    public function test_kirim_tagihan_mengembalikan_json_url_wa_me_untuk_fetch(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        $response = $this->actingAs($this->admin())
            ->postJson(route('admin.tagihan.kirim', $penghuni));

        $response->assertOk()
            ->assertJsonStructure(['url']);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $response->json('url'));
    }

    public function test_kirim_tagihan_gagal_mengembalikan_pesan_json_bukan_redirect(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->subMonths(4)->format('Y-m'),
            'jumlah' => 800000 * 5,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->postJson(route('admin.tagihan.kirim', $penghuni))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Tagihan penghuni ini sudah lunas, tidak perlu diingatkan.');
    }

    public function test_kirim_tagihan_ditolak_untuk_penghuni_yang_sudah_lunas(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->subMonths(4)->format('Y-m'),
            'jumlah' => 800000 * 5,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        $this->actingAs($this->admin())
            ->post(route('admin.tagihan.kirim', $penghuni))
            ->assertRedirect(route('admin.pembayaran.index', ['tab' => 'ringkasan']))
            ->assertSessionHas('error');
    }

    public function test_penghuni_tidak_bisa_mengirim_tagihan(): void
    {
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);
        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->post(route('admin.tagihan.kirim', $penghuni))
            ->assertForbidden();
    }

    public function test_notifikasi_sukses_tambah_kamar_muncul_dari_atas(): void
    {
        // Notifikasi aksi berhasil sekarang berupa SweetAlert toast dari atas
        // (bukan toast kanan bawah lama), ditandai oleh marker data-kind.
        $this->actingAs($this->admin())
            ->post(route('admin.kamar.store'), [
                'nomor_kamar' => 'D9',
                'harga' => 900000,
                'status' => 'kosong',
                'fasilitas' => 'WiFi',
            ])
            ->assertRedirect(route('admin.kamar.index'))
            ->assertSessionHas('success');

        // Flash berhasil tetap tersedia pada halaman tujuan setelah redirect,
        // dan merender marker SweetAlert toast dari atas.
        $this->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('data-kind="success"', false)
            ->assertSee('data-title="Berhasil"', false);
    }
}
