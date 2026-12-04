<?php

namespace Tests\Feature;

use App\Models\Informasi;
use App\Models\KonfirmasiPembayaran;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\RekeningAdmin;
use App\Models\Room;
use App\Models\User;
use App\Notifications\EmailBerubah;
use App\Notifications\VerifikasiEmailBaru;
use App\Services\TwoFactorService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KosankuTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
        ]);
    }

    /**
     * Pastikan script UI global tidak memiliki kurung kurawal yang tidak
     * seimbang. Satu try/catch yang lupa ditutup membuat SELURUH script
     * gagal di-parse, sehingga notifikasi SweetAlert tidak pernah muncul.
     */
    private function assertUiScriptSeimbang(string $html): void
    {
        preg_match_all('/<script\b[^>]*>(.*?)<\/script>/s', $html, $matches);

        $script = null;

        foreach ($matches[1] as $candidate) {
            if (str_contains($candidate, 'Kosanku UI init error')) {
                $script = $candidate;
                break;
            }
        }

        $this->assertNotNull($script, 'Script UI tidak ditemukan pada halaman.');

        $depth = 0;
        $state = 'code';
        $length = strlen($script);

        for ($i = 0; $i < $length; $i++) {
            $char = $script[$i];
            $next = $i + 1 < $length ? $script[$i + 1] : '';

            if ($state === 'code') {
                if ($char === '/' && $next === '*') {
                    $state = 'block';
                    $i++;
                    continue;
                }

                if ($char === '/' && $next === '/') {
                    $state = 'line';
                    $i++;
                    continue;
                }

                if ($char === "'") {
                    $state = 'single';
                    continue;
                }

                if ($char === '"') {
                    $state = 'double';
                    continue;
                }

                if ($char === '{') {
                    $depth++;
                    continue;
                }

                if ($char === '}') {
                    $depth--;
                    $this->assertGreaterThanOrEqual(0, $depth, 'Kurung tutup berlebih.');
                    continue;
                }
            } elseif ($state === 'block') {
                if ($char === '*' && $next === '/') {
                    $state = 'code';
                    $i++;
                }
            } elseif ($state === 'line') {
                if ($char === "\n") {
                    $state = 'code';
                }
            } elseif ($state === 'single') {
                if ($char === '\\') {
                    $i++;
                    continue;
                }

                if ($char === "'") {
                    $state = 'code';
                }
            } elseif ($state === 'double') {
                if ($char === '\\') {
                    $i++;
                    continue;
                }

                if ($char === '"') {
                    $state = 'code';
                }
            }
        }

        $this->assertSame(0, $depth, 'Kurung kurawal script UI tidak seimbang.');
    }

    private function kamar(array $attributes = []): Room
    {
        return Room::create(array_merge([
            'nomor_kamar' => 'A1',
            'harga' => 800000,
            'status' => 'kosong',
            'fasilitas' => ['WiFi', 'AC'],
        ], $attributes));
    }

    private function penghuni(Room $room, ?User $user = null): Penghuni
    {
        return Penghuni::create([
            'nama' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'alamat' => 'Jl. Mawar No. 1',
            'room_id' => $room->id,
            'user_id' => $user?->id,
            'tanggal_masuk' => now()->subMonths(2)->startOfMonth(),
        ]);
    }

    public function test_admin_dashboard_menampilkan_data_asli(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $penghuni = $this->penghuni($room);

        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->format('Y-m'),
            'jumlah' => 250000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Penghuni Belum Bayar');
        $response->assertSee('Perlu Ditagih');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Rp 250.000');
        $response->assertDontSee('Data contoh');
    }

    public function test_layout_admin_tidak_membuat_stacking_context_di_atas_modal(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.kamar.index'));

        $response->assertOk();
        $response->assertSee('kamarCreateModal');

        $html = $response->getContent();

        // Modal Bootstrap berada di dalam #layoutSidenav. Bila elemen itu
        // diberi position/z-index, modal terkunci di stacking context dan
        // tertutup .modal-backdrop yang ditempel Bootstrap ke <body>.
        $this->assertDoesNotMatchRegularExpression(
            '/#layoutSidenav\s*\{[^}]*?(?:position|z-index)\s*:/',
            $html
        );
    }

    public function test_script_ui_memiliki_kurung_kurawal_seimbang(): void
    {
        $admin = $this->admin();

        $html = $this->actingAs($admin)
            ->get(route('admin.kamar.index'))
            ->getContent();

        $this->assertUiScriptSeimbang($html);
    }

    public function test_notifikasi_error_dan_sambutan_login_tampil_di_halaman_auth(): void
    {
        $this->withSession(['error' => 'Akun Anda belum terverifikasi.'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Akun Anda belum terverifikasi.')
            ->assertSee('auth-alert-danger', false);

        $this->withSession(['login_welcome' => 'Halo, selamat datang Budi!'])
            ->get(route('login'))
            ->assertOk()
            ->assertSee('Halo, selamat datang Budi!')
            ->assertSee('auth-alert-success', false);
    }

    public function test_penghuni_dashboard_menampilkan_ringkasan_dan_riwayat(): void
    {
        $room = $this->kamar([
            'status' => 'terisi',
        ]);

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penghuni',
        ]);

        $penghuni = $this->penghuni($room, $user);

        Pembayaran::create([
            'kode_transaksi' => '11111111-1111-1111-1111-111111111111',
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->format('Y-m'),
            'jumlah' => 800000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
            'catatan' => 'Transfer bank',
        ]);

        $response = $this->actingAs($user)->get(route('penghuni.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Penghuni - Kosanku');
        $response->assertSee('Budi Santoso');
        $response->assertSee('Kamar A1');
        $response->assertSee('MENU PENGHUNI');
        $response->assertSee('Kamar Saya');
        $response->assertSee('Data Saya');
        $response->assertSee('Riwayat Pembayaran');
        $response->assertSee('Transfer bank');
        $response->assertSee('Rp 800.000');
    }

    public function test_status_penghuni_lunas_saat_semua_bulan_terbayar(): void
    {
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);

        $penghuni = Penghuni::create([
            'nama' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'alamat' => 'Jl. Mawar No. 1',
            'room_id' => $room->id,
            'user_id' => $user->id,
            'tanggal_masuk' => now()->subMonths(2)->startOfMonth(),
        ]);

        foreach ([2, 1, 0] as $mundur) {
            Pembayaran::create([
                'penghuni_id' => $penghuni->id,
                'bulan' => now()->subMonths($mundur)->format('Y-m'),
                'jumlah' => 800000,
                'status' => 'lunas',
                'tanggal_bayar' => now()->toDateString(),
            ]);
        }

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertDontSee('Menunggak')
            ->assertDontSee('Masa toleransi');
    }

    public function test_status_penghuni_menunggu_verifikasi_saat_konfirmasi_pending(): void
    {
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user);

        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Pemilik Kos',
            'is_active' => true,
        ]);

        KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuni->id,
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => 'bukti-transfer/dummy.png',
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BCA',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 800000,
            'status' => 'menunggu',
        ]);

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Menunggu verifikasi')
            ->assertDontSee('Menunggak');

        // Admin juga melihat status yang sama pada daftar pembayaran.
        $this->actingAs($this->admin())
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('Menunggu verifikasi');
    }

    public function test_status_penghuni_tetap_menunggak_tanpa_konfirmasi(): void
    {
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $this->penghuni($room, $user);

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Menunggak')
            ->assertDontSee('Menunggu verifikasi');
    }

    public function test_status_penghuni_kembali_lunas_setelah_konfirmasi_disetujui(): void
    {
        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);

        $penghuni = Penghuni::create([
            'nama' => 'Budi Santoso',
            'no_wa' => '081234567890',
            'alamat' => 'Jl. Mawar No. 1',
            'room_id' => $room->id,
            'user_id' => $user->id,
            'tanggal_masuk' => now()->startOfMonth(),
        ]);

        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Pemilik Kos',
            'is_active' => true,
        ]);

        $konfirmasi = KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuni->id,
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => 'bukti-transfer/dummy.png',
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BCA',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 800000,
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.konfirmasi.setujui', $konfirmasi))
            ->assertRedirect(route('admin.pembayaran.index'));

        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Lunas')
            ->assertDontSee('Menunggu verifikasi')
            ->assertDontSee('Menunggak');
    }

    public function test_admin_bisa_membuat_akun_login_penghuni(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();

        $response = $this->actingAs($admin)->post(route('admin.penghuni.store'), [
            'nama' => 'Siti Aminah',
            'no_wa' => '081298765432',
            'alamat' => 'Jl. Melati No. 2',
            'room_id' => $room->id,
            'tanggal_masuk' => now()->toDateString(),
            'email' => 'siti@example.com',
            'password' => 'password12345',
        ]);

        $response->assertRedirect(route('admin.penghuni.index'));

        $user = User::where('email', 'siti@example.com')->first();

        $this->assertNotNull($user);
        $this->assertSame('penghuni', $user->role);
        $this->assertSame('Siti Aminah', $user->name);
        $this->assertTrue(Hash::check('password12345', $user->password));

        $this->assertDatabaseHas('penghunis', [
            'nama' => 'Siti Aminah',
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('rooms', [
            'id' => $room->id,
            'status' => 'terisi',
        ]);
    }

    public function test_admin_bisa_reset_password_dan_menghapus_akun_penghuni(): void
    {
        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);

        $user = User::factory()->create([
            'role' => 'penghuni',
            'email' => 'lama@example.com',
        ]);

        $penghuni = $this->penghuni($room, $user);

        $response = $this->actingAs($admin)->put(
            route('admin.penghuni.update', $penghuni),
            [
                'nama' => 'Budi Santoso',
                'no_wa' => '081234567890',
                'alamat' => 'Jl. Mawar No. 1',
                'room_id' => $room->id,
                'tanggal_masuk' => $penghuni->tanggal_masuk->format('Y-m-d'),
                'email' => 'baru@example.com',
                'password' => 'passwordbaru',
            ]
        );

        $response->assertRedirect(route('admin.penghuni.index'));

        $user->refresh();

        $this->assertSame('baru@example.com', $user->email);
        $this->assertTrue(Hash::check('passwordbaru', $user->password));

        $response = $this->actingAs($admin)->delete(
            route('admin.penghuni.akun.destroy', $penghuni)
        );

        $response->assertRedirect(route('admin.penghuni.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('penghunis', [
            'id' => $penghuni->id,
            'user_id' => null,
        ]);
    }

    public function test_halaman_login_dapat_ditampilkan(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Masuk ke akun Anda');
        $response->assertSee('Kosanku');
    }

    public function test_admin_bisa_membuka_semua_halaman_admin(): void
    {
        $admin = $this->admin();
        $room = $this->kamar();
        $this->penghuni($room);

        $halaman = [
            'admin.dashboard' => 'Dashboard Admin',
            'admin.kamar.index' => 'Manajemen Kamar',
            'admin.penghuni.index' => 'Manajemen Penghuni',
            'admin.pembayaran.index' => 'Manajemen Pembayaran',
            'admin.informasi.index' => 'Manajemen Informasi',
        ];

        foreach ($halaman as $route => $teks) {
            $response = $this->actingAs($admin)->get(route($route));

            $response->assertOk();
            $response->assertSee($teks);
            $response->assertSee('MENU ADMIN');
        }
    }

    public function test_penghuni_bisa_membuka_setiap_halaman_area_penghuni(): void
    {
        $room = $this->kamar(['status' => 'terisi']);

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penghuni',
        ]);

        $this->penghuni($room, $user);

        $halaman = [
            'penghuni.kamar' => 'Kamar Saya',
            'penghuni.pembayaran' => 'Riwayat Pembayaran',
            'penghuni.pembayaran-online' => 'Pembayaran Online',
            'penghuni.data' => 'Data Saya',
            'penghuni.informasi.index' => 'Informasi Kos',
        ];

        foreach ($halaman as $route => $teks) {
            $response = $this->actingAs($user)->get(route($route));

            $response->assertOk();
            $response->assertSee($teks);
            $response->assertSee('MENU PENGHUNI');
        }
    }

    public function test_admin_bisa_mengelola_informasi_kos(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->get(route('admin.informasi.index'));

        $response->assertOk();
        $response->assertSee('Manajemen Informasi');

        $response = $this->actingAs($admin)->post(route('admin.informasi.store'), [
            'judul' => 'Jadwal Pembersihan',
            'kategori' => 'Pengumuman',
            'isi' => 'Pembersihan area kos dilakukan setiap hari Sabtu.',
            'is_published' => '1',
        ]);

        $response->assertRedirect(route('admin.informasi.index'));

        $informasi = Informasi::where('judul', 'Jadwal Pembersihan')->first();

        $this->assertNotNull($informasi);
        $this->assertTrue($informasi->is_published);
        $this->assertSame($admin->id, $informasi->user_id);

        $response = $this->actingAs($admin)->put(
            route('admin.informasi.update', $informasi),
            [
                'judul' => 'Jadwal Pembersihan Diperbarui',
                'kategori' => 'Aturan',
                'isi' => 'Pembersihan dilakukan setiap hari Minggu.',
                'is_published' => '1',
            ]
        );

        $response->assertRedirect(route('admin.informasi.index'));

        $informasi->refresh();

        $this->assertSame('Jadwal Pembersihan Diperbarui', $informasi->judul);
        $this->assertSame('Aturan', $informasi->kategori);

        $response = $this->actingAs($admin)->delete(
            route('admin.informasi.destroy', $informasi)
        );

        $response->assertRedirect(route('admin.informasi.index'));
        $this->assertDatabaseMissing('informasis', ['id' => $informasi->id]);
    }

    public function test_penghuni_hanya_melihat_informasi_yang_terbit(): void
    {
        $room = $this->kamar(['status' => 'terisi']);
        $admin = $this->admin();

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penghuni',
        ]);

        $this->penghuni($room, $user);

        $terbit = Informasi::create([
            'user_id' => $admin->id,
            'judul' => 'Informasi Terbit',
            'kategori' => 'Pengumuman',
            'isi' => 'Isi informasi yang sudah terbit.',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);

        $draft = Informasi::create([
            'user_id' => $admin->id,
            'judul' => 'Informasi Draft',
            'isi' => 'Isi informasi draft.',
            'is_published' => false,
            'published_at' => null,
        ]);

        $terjadwal = Informasi::create([
            'user_id' => $admin->id,
            'judul' => 'Informasi Terjadwal',
            'isi' => 'Isi informasi terjadwal.',
            'is_published' => true,
            'published_at' => now()->addWeek(),
        ]);

        $response = $this->actingAs($user)->get(route('penghuni.informasi.index'));

        $response->assertOk();
        $response->assertSee('Informasi Terbit');
        $response->assertDontSee('Informasi Draft');
        $response->assertDontSee('Informasi Terjadwal');

        $this->actingAs($user)
            ->get(route('penghuni.informasi.show', $terbit))
            ->assertOk()
            ->assertSee('Isi informasi yang sudah terbit.');

        $this->actingAs($user)
            ->get(route('penghuni.informasi.show', $draft))
            ->assertNotFound();

        $this->actingAs($user)
            ->get(route('penghuni.informasi.show', $terjadwal))
            ->assertNotFound();
    }

    public function test_penghuni_bisa_mengunggah_bukti_transfer_dan_admin_menyetujui(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penghuni',
        ]);
        $penghuni = $this->penghuni($room, $user);

        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Pemilik Kos',
            'is_active' => true,
        ]);

        // Riwayat pembayaran hanya menampilkan riwayat, bukan form upload.
        $this->actingAs($user)
            ->get(route('penghuni.pembayaran'))
            ->assertOk()
            ->assertDontSee('Kirim Bukti Transfer');

        // Form pembayaran online berada di menu terpisah.
        $this->actingAs($user)
            ->get(route('penghuni.pembayaran-online'))
            ->assertOk()
            ->assertSee('Pembayaran Online')
            ->assertSee('Kirim Bukti Transfer')
            ->assertSee('BCA');

        $response = $this->actingAs($user)->post(route('penghuni.konfirmasi.store'), [
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => UploadedFile::fake()->createWithContent(
                'bukti.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl9sAAAAASUVORK5CYII=')
            ),
            'no_referensi' => 'REF-001',
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BCA',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 800000,
        ]);

        $response->assertRedirect(route('penghuni.pembayaran-online'));
        $response->assertSessionHas('success');

        $konfirmasi = KonfirmasiPembayaran::first();

        $this->assertNotNull($konfirmasi);
        $this->assertSame('menunggu', $konfirmasi->status);
        $this->assertSame($penghuni->id, $konfirmasi->penghuni_id);
        Storage::disk('local')->assertExists($konfirmasi->bukti_transfer);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Konfirmasi Transfer Menunggu')
            ->assertSee('Budi Santoso');

        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('REF-001');

        $response = $this->actingAs($admin)->post(
            route('admin.konfirmasi.setujui', $konfirmasi)
        );

        $response->assertRedirect(route('admin.pembayaran.index'));
        $response->assertSessionHas('success');

        $konfirmasi->refresh();

        $this->assertSame('disetujui', $konfirmasi->status);
        $this->assertNotNull($konfirmasi->kode_transaksi);
        $this->assertSame($admin->id, $konfirmasi->diverifikasi_oleh);

        $this->assertDatabaseHas('pembayarans', [
            'kode_transaksi' => $konfirmasi->kode_transaksi,
            'penghuni_id' => $penghuni->id,
            'status' => 'lunas',
            'metode' => 'online',
        ]);

        // Menu pembayaran online hanya berisi form upload, tanpa tabel riwayat.
        $this->actingAs($user)
            ->get(route('penghuni.pembayaran-online'))
            ->assertOk()
            ->assertDontSee('Riwayat Konfirmasi Transfer')
            ->assertDontSee('Semua Riwayat');

        // Setelah disetujui, transaksi dan bukti transfernya tampil di
        // menu Riwayat Pembayaran.
        $this->actingAs($user)
            ->get(route('penghuni.pembayaran'))
            ->assertOk()
            ->assertSee('Online')
            ->assertSee('Lunas')
            ->assertSee('Lihat');
    }

    public function test_admin_bisa_menolak_konfirmasi_transfer(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user);

        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BRI',
            'nomor_rekening' => '9876543210',
            'atas_nama' => 'Pemilik Kos',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('penghuni.konfirmasi.store'), [
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => UploadedFile::fake()->createWithContent(
                'bukti.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl9sAAAAASUVORK5CYII=')
            ),
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BRI',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 400000,
        ])->assertRedirect(route('penghuni.pembayaran-online'));

        $konfirmasi = KonfirmasiPembayaran::first();

        $response = $this->actingAs($admin)->post(
            route('admin.konfirmasi.tolak', $konfirmasi),
            ['catatan_admin' => 'Nominal tidak sesuai.']
        );

        $response->assertRedirect(route('admin.pembayaran.index'));

        $konfirmasi->refresh();

        $this->assertSame('ditolak', $konfirmasi->status);
        $this->assertSame('Nominal tidak sesuai.', $konfirmasi->catatan_admin);
        $this->assertDatabaseCount('pembayarans', 0);
    }

    public function test_admin_bisa_menambahkan_rekening_tujuan(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post(route('admin.rekening.store'), [
            'nama_bank' => 'Mandiri',
            'nomor_rekening' => '1122334455',
            'atas_nama' => 'Pemilik Kos',
        ]);

        $response->assertRedirect(route('admin.pembayaran.index'));

        $this->assertDatabaseHas('rekening_admins', [
            'nama_bank' => 'Mandiri',
            'nomor_rekening' => '1122334455',
            'atas_nama' => 'Pemilik Kos',
            'is_active' => true,
        ]);
    }

    public function test_admin_bisa_mengubah_nominal_saat_acc_konfirmasi(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user);

        RekeningAdmin::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Pemilik Kos',
            'is_active' => true,
        ]);

        // Penghuni mengisi nominal salah (950.000, seharusnya 800.000).
        $this->actingAs($user)->post(route('penghuni.konfirmasi.store'), [
            'rekening_admin_id' => RekeningAdmin::first()->id,
            'bukti_transfer' => UploadedFile::fake()->createWithContent(
                'bukti.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl9sAAAAASUVORK5CYII=')
            ),
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BCA',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 950000,
        ])->assertRedirect(route('penghuni.pembayaran-online'));

        $konfirmasi = KonfirmasiPembayaran::first();

        $this->assertNotNull($konfirmasi);
        $this->assertSame(950000.0, (float) $konfirmasi->nominal);

        // Form ACC menyediakan kolom koreksi nominal.
        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('Nominal disetujui')
            ->assertSee('950000')
            // Nominal yang sama dengan kiriman penghuni harus tetap valid.
            ->assertSee('step="1"', false);

        // Admin mengoreksi nominal menjadi 800.000 saat menyetujui.
        $response = $this->actingAs($admin)->post(
            route('admin.konfirmasi.setujui', $konfirmasi),
            ['nominal' => 800000]
        );

        $response->assertRedirect(route('admin.pembayaran.index'));
        $response->assertSessionHas('success');

        $konfirmasi->refresh();

        $this->assertSame('disetujui', $konfirmasi->status);
        $this->assertSame(800000.0, (float) $konfirmasi->nominal);

        $pembayaran = Pembayaran::where('kode_transaksi', $konfirmasi->kode_transaksi)->first();

        $this->assertNotNull($pembayaran);
        $this->assertSame(800000.0, (float) $pembayaran->jumlah);
        $this->assertSame('lunas', $pembayaran->status);
        $this->assertStringContainsString('Nominal dikoreksi admin', $pembayaran->catatan);
    }

    public function test_riwayat_pembayaran_menampilkan_sumber_manual_dan_online(): void
    {
        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user);

        // Pembayaran manual yang dicatat admin (default metode).
        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->format('Y-m'),
            'jumlah' => 800000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        // Pembayaran dari konfirmasi bukti transfer.
        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->subMonth()->format('Y-m'),
            'jumlah' => 800000,
            'status' => 'lunas',
            'metode' => 'online',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        $this->assertSame(
            'manual',
            Pembayaran::where('metode', 'manual')->first()->metode
        );

        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('Metode')
            ->assertSee('Manual')
            ->assertSee('Online');

        $this->actingAs($user)
            ->get(route('penghuni.pembayaran'))
            ->assertOk()
            ->assertSee('Manual')
            ->assertSee('Online');
    }

    public function test_nominal_acc_tidak_boleh_kosong_atau_negatif(): void
    {
        Storage::fake('public');

        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user);

        RekeningAdmin::create([
            'nama_bank' => 'BRI',
            'nomor_rekening' => '9876543210',
            'atas_nama' => 'Pemilik Kos',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('penghuni.konfirmasi.store'), [
            'rekening_admin_id' => RekeningAdmin::first()->id,
            'bukti_transfer' => UploadedFile::fake()->createWithContent(
                'bukti.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl9sAAAAASUVORK5CYII=')
            ),
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BRI',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 400000,
        ]);

        $konfirmasi = KonfirmasiPembayaran::first();

        $this->actingAs($admin)
            ->from(route('admin.pembayaran.index'))
            ->post(route('admin.konfirmasi.setujui', $konfirmasi), ['nominal' => -5000])
            ->assertSessionHasErrors('nominal');

        $konfirmasi->refresh();

        $this->assertSame('menunggu', $konfirmasi->status);
        $this->assertSame(400000.0, (float) $konfirmasi->nominal);
        $this->assertDatabaseCount('pembayarans', 0);
    }

    public function test_dashboard_admin_dan_penghuni_menampilkan_grafik_statistik(): void
    {
        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'role' => 'penghuni',
        ]);
        $penghuni = $this->penghuni($room, $user);

        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->format('Y-m'),
            'jumlah' => 800000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
        ]);

        // Dashboard admin: line chart pemasukan + doughnut status kamar.
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Pemasukan 6 Bulan Terakhir')
            ->assertSee('Status Kamar')
            ->assertSee('chart-line')
            ->assertSee('chart-doughnut')
            ->assertDontSee('chart-bars')
            ->assertDontSee('chart-donut');

        // Dashboard penghuni: dua grafik garis (pembayaran & ringkasan tagihan).
        $this->actingAs($user)
            ->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Pembayaran 6 Bulan Terakhir')
            ->assertSee('Ringkasan Tagihan')
            ->assertSee('chart-line')
            ->assertDontSee('chart-bars')
            ->assertDontSee('chart-donut');
    }

    // ==========================================
    // LUPA PASSWORD
    // ==========================================

    public function test_halaman_login_dan_lupa_password_dapat_ditampilkan(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Lupa password?');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset password akun')
            ->assertSee('Kirim Link Reset Password');
    }

    public function test_penghuni_bisa_meminta_link_reset_password_ke_email(): void
    {
        Notification::fake();

        $penghuni = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
        ]);

        $response = $this->post(route('password.email'), [
            'email' => 'budi@gmail.com',
        ]);

        $response->assertSessionHas('success');

        Notification::assertSentTo($penghuni, ResetPassword::class);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => 'budi@gmail.com',
        ]);
    }

    public function test_permintaan_reset_password_tidak_membocorkan_status_email(): void
    {
        Notification::fake();

        // Email tidak terdaftar tetap mendapat pesan sukses yang sama
        // agar penyerang tidak bisa memetakan email pengguna.
        $response = $this->from(route('password.request'))
            ->post(route('password.email'), [
                'email' => 'tidakada@gmail.com',
            ]);

        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        Notification::assertNothingSent();

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'tidakada@gmail.com',
        ]);
    }

    public function test_penghuni_bisa_mengatur_ulang_password_dengan_token_valid(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
            'password' => Hash::make('PasswordLama123'),
        ]);

        $token = Password::createToken($user);

        $this->get(route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]))
            ->assertOk()
            ->assertSee('Buat password baru');

        $response = $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaru456',
            'password_confirmation' => 'PasswordBaru456',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success');

        $this->assertTrue(
            Hash::check('PasswordBaru456', $user->fresh()->password)
        );

        // Password lama tidak berlaku lagi.
        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'PasswordLama123',
        ])->assertSessionHasErrors('email');

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'PasswordBaru456',
        ])->assertRedirect(route('penghuni.dashboard'));
    }

    public function test_reset_password_ditolak_dengan_token_palsu(): void
    {
        $user = User::factory()->create([
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
            'password' => Hash::make('PasswordLama123'),
        ]);

        $response = $this->from(route('password.reset', [
            'token' => 'token-palsu',
            'email' => $user->email,
        ]))->post(route('password.store'), [
            'token' => 'token-palsu',
            'email' => $user->email,
            'password' => 'PasswordBaru456',
            'password_confirmation' => 'PasswordBaru456',
        ]);

        $response->assertSessionHasErrors('email');

        $this->assertTrue(
            Hash::check('PasswordLama123', $user->fresh()->password)
        );
    }

    // ==========================================
    // EKSPOR RIWAYAT PEMBAYARAN
    // ==========================================

    private function siapkanDuaPenghuni(): array
    {
        $roomA = $this->kamar(['nomor_kamar' => 'A1', 'status' => 'terisi']);

        $userA = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
        ]);

        $penghuniA = $this->penghuni($roomA, $userA);

        $roomB = $this->kamar(['nomor_kamar' => 'B2', 'status' => 'terisi']);

        $userB = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@gmail.com',
            'role' => 'penghuni',
        ]);

        $penghuniB = Penghuni::create([
            'nama' => 'Siti Aminah',
            'no_wa' => '081298765432',
            'alamat' => 'Jl. Melati No. 2',
            'room_id' => $roomB->id,
            'user_id' => $userB->id,
            'tanggal_masuk' => now()->subMonths(2)->startOfMonth(),
        ]);

        Pembayaran::create([
            'kode_transaksi' => 'aaaa1111-1111-1111-1111-111111111111',
            'penghuni_id' => $penghuniA->id,
            'bulan' => now()->format('Y-m'),
            'jumlah' => 800000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
            'catatan' => 'Transfer BCA',
        ]);

        Pembayaran::create([
            'kode_transaksi' => 'bbbb2222-2222-2222-2222-222222222222',
            'penghuni_id' => $penghuniB->id,
            'bulan' => now()->format('Y-m'),
            'jumlah' => 750000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
            'catatan' => 'Transfer BRI',
        ]);

        return [$userA, $userB, $penghuniA, $penghuniB];
    }

    public function test_admin_bisa_mengunduh_riwayat_pembayaran_csv(): void
    {
        $admin = $this->admin();
        $this->siapkanDuaPenghuni();

        $response = $this->actingAs($admin)->get(route('admin.pembayaran.export.csv'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Nama Penghuni', $csv);
        $this->assertStringContainsString('Budi Santoso', $csv);
        $this->assertStringContainsString('Siti Aminah', $csv);
        $this->assertStringContainsString('800000', $csv);
        $this->assertStringContainsString('750000', $csv);
    }

    public function test_penghuni_bisa_mengunduh_riwayat_pembayaran_csv(): void
    {
        [$userA] = $this->siapkanDuaPenghuni();

        $response = $this->actingAs($userA)->get(route('penghuni.pembayaran.export.csv'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('Budi Santoso', $csv);
        $this->assertStringContainsString('800000', $csv);
        $this->assertStringNotContainsString('Siti Aminah', $csv);
    }

    public function test_admin_dan_penghuni_bisa_mengunduh_riwayat_pembayaran_pdf(): void
    {
        $admin = $this->admin();
        [$userA] = $this->siapkanDuaPenghuni();

        $adminPdf = $this->actingAs($admin)->get(route('admin.pembayaran.export.pdf'));

        $adminPdf->assertOk();
        $adminPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $adminPdf->getContent());

        $penghuniPdf = $this->actingAs($userA)->get(route('penghuni.pembayaran.export.pdf'));

        $penghuniPdf->assertOk();
        $penghuniPdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $penghuniPdf->getContent());
    }

    public function test_penghuni_tidak_bisa_mengakses_ekspor_admin(): void
    {
        [$userA] = $this->siapkanDuaPenghuni();

        $this->actingAs($userA)
            ->get(route('admin.pembayaran.export.csv'))
            ->assertForbidden();

        $this->actingAs($userA)
            ->get(route('admin.pembayaran.export.pdf'))
            ->assertForbidden();
    }

    // ==========================================
    // PENGATURAN AKUN
    // ==========================================

    public function test_admin_dan_penghuni_bisa_membuka_pengaturan_akun(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('akun.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Akun')
            ->assertSee('Alamat Email')
            ->assertSee('Kirim Link Reset Password')
            ->assertSee($admin->email);

        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user);

        $this->actingAs($user)
            ->get(route('akun.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Akun')
            ->assertSee('Kamar A1')
            ->assertSee($penghuni->nama);
    }

    public function test_pengaturan_akun_memerlukan_login(): void
    {
        $this->get(route('akun.edit'))->assertRedirect(route('login'));

        $this->put(route('akun.email.update'), [
            'email' => 'baru@example.com',
            'current_password' => 'password',
        ])->assertRedirect(route('login'));

        $this->post(route('akun.password.link'))->assertRedirect(route('login'));
    }

    public function test_ganti_email_butuh_konfirmasi_lewat_email_baru(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $emailAwal = $admin->email;

        $this->actingAs($admin)
            ->put(route('akun.email.update'), [
                'email' => 'admin.baru@example.com',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('success');

        $admin->refresh();

        // Email login BELUM berubah sebelum link dikonfirmasi.
        $this->assertSame($emailAwal, $admin->email);
        $this->assertSame('admin.baru@example.com', $admin->pending_email);
        $this->assertNotNull($admin->pending_email_token);
        $this->assertTrue($admin->pending_email_expires_at->isFuture());

        Notification::assertSentOnDemand(VerifikasiEmailBaru::class);
    }

    public function test_email_baru_aktif_setelah_password_diverifikasi(): void
    {
        Notification::fake();

        $admin = $this->admin();
        $token = 'token-konfirmasi-uji';
        $emailAwal = $admin->email;

        $admin->forceFill([
            'pending_email' => 'admin.baru@example.com',
            'pending_email_token' => hash('sha256', $token),
            'pending_email_expires_at' => now()->addMinutes(30),
        ])->save();

        // Membuka link hanya menampilkan form; email BELUM berubah.
        $this->actingAs($admin)
            ->get(route('akun.email.konfirmasi', [
                'token' => $token,
                'email' => 'admin.baru@example.com',
            ]))
            ->assertOk()
            ->assertSee('Konfirmasi Perubahan Email');

        $this->assertSame($emailAwal, $admin->fresh()->email);
        $this->assertSame('admin.baru@example.com', $admin->pending_email);

        $this->actingAs($admin)
            ->post(route('akun.email.konfirmasi.proses', $token), [
                'email' => 'admin.baru@example.com',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('success');

        $admin->refresh();

        $this->assertSame('admin.baru@example.com', $admin->email);
        $this->assertNull($admin->pending_email);
        $this->assertNull($admin->pending_email_token);
        $this->assertNotNull($admin->email_verified_at);

        Notification::assertSentOnDemand(EmailBerubah::class);
    }

    public function test_konfirmasi_email_membutuhkan_password_yang_benar(): void
    {
        $admin = $this->admin();
        $token = 'token-password-salah';
        $emailAwal = $admin->email;

        $admin->forceFill([
            'pending_email' => 'admin.baru@example.com',
            'pending_email_token' => hash('sha256', $token),
            'pending_email_expires_at' => now()->addMinutes(30),
        ])->save();

        $url = route('akun.email.konfirmasi', [
            'token' => $token,
            'email' => 'admin.baru@example.com',
        ]);

        $this->actingAs($admin)
            ->from($url)
            ->post(route('akun.email.konfirmasi.proses', $token), [
                'email' => 'admin.baru@example.com',
                'current_password' => 'password-salah',
            ])
            ->assertSessionHasErrors('current_password');

        $admin->refresh();

        $this->assertSame($emailAwal, $admin->email);
        $this->assertSame(hash('sha256', $token), $admin->pending_email_token);

        // Password benar -> perubahan email diproses.
        $this->actingAs($admin)
            ->post(route('akun.email.konfirmasi.proses', $token), [
                'email' => 'admin.baru@example.com',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('success');

        $this->assertSame('admin.baru@example.com', $admin->fresh()->email);
    }

    public function test_token_konfirmasi_email_hanya_bisa_dipakai_satu_kali(): void
    {
        $admin = $this->admin();
        $token = 'token-sekali-pakai';

        $admin->forceFill([
            'pending_email' => 'admin.baru@example.com',
            'pending_email_token' => hash('sha256', $token),
            'pending_email_expires_at' => now()->addMinutes(30),
        ])->save();

        $url = route('akun.email.konfirmasi', [
            'token' => $token,
            'email' => 'admin.baru@example.com',
        ]);

        $this->actingAs($admin)
            ->post(route('akun.email.konfirmasi.proses', $token), [
                'email' => 'admin.baru@example.com',
                'current_password' => 'password',
            ])
            ->assertRedirect(route('akun.edit'));

        // Klik ulang link yang sudah dipakai -> notifikasi kode tidak valid
        // dan pengguna dikembalikan ke dashboard.
        $this->actingAs($admin)
            ->get($url)
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error', 'Kode konfirmasi tidak valid.');

        $this->assertSame('admin.baru@example.com', $admin->fresh()->email);
    }

    public function test_link_konfirmasi_tidak_valid_mengarahkan_penghuni_ke_dashboard(): void
    {
        $penghuni = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($penghuni)
            ->get(route('akun.email.konfirmasi', [
                'token' => 'token-palsu',
                'email' => 'tidak-ada@example.com',
            ]))
            ->assertRedirect(route('penghuni.dashboard'))
            ->assertSessionHas('error', 'Kode konfirmasi tidak valid.');
    }

    public function test_link_konfirmasi_bisa_dibuka_sebelum_login(): void
    {
        $admin = $this->admin();
        $token = 'token-belum-login';

        $admin->forceFill([
            'pending_email' => 'admin.baru@example.com',
            'pending_email_token' => hash('sha256', $token),
            'pending_email_expires_at' => now()->addMinutes(30),
        ])->save();

        $url = route('akun.email.konfirmasi', [
            'token' => $token,
            'email' => 'admin.baru@example.com',
        ]);

        $this->get($url)->assertRedirect(route('login'));

        // Setelah login, pengguna dikembalikan ke link konfirmasi tersebut.
        $this->post(route('login.process'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect($url);

        $this->get($url)
            ->assertOk()
            ->assertSee('Konfirmasi Perubahan Email');
    }

    public function test_token_konfirmasi_email_palsu_atau_kedaluwarsa_ditolak(): void
    {
        $admin = $this->admin();

        $admin->forceFill([
            'pending_email' => 'admin.baru@example.com',
            'pending_email_token' => hash('sha256', 'token-asli'),
            'pending_email_expires_at' => now()->addMinutes(30),
        ])->save();

        $this->actingAs($admin)
            ->get(route('akun.email.konfirmasi', [
                'token' => 'token-palsu',
                'email' => 'admin.baru@example.com',
            ]))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error', 'Kode konfirmasi tidak valid.');

        $this->assertNotSame('admin.baru@example.com', $admin->fresh()->email);

        // Token asli tapi sudah kedaluwarsa.
        $admin->forceFill([
            'pending_email_expires_at' => now()->subMinute(),
        ])->save();

        $this->actingAs($admin)
            ->get(route('akun.email.konfirmasi', [
                'token' => 'token-asli',
                'email' => 'admin.baru@example.com',
            ]))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertNotSame('admin.baru@example.com', $admin->fresh()->email);
    }

    public function test_ganti_email_ditolak_jika_password_salah_atau_email_sudah_dipakai(): void
    {
        $admin = $this->admin();
        $emailAwal = $admin->email;

        $this->actingAs($admin)
            ->from(route('akun.edit'))
            ->put(route('akun.email.update'), [
                'email' => 'baru@example.com',
                'current_password' => 'password-salah',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertSame($emailAwal, $admin->fresh()->email);

        User::factory()->create(['email' => 'dipakai@example.com']);

        $this->actingAs($admin)
            ->from(route('akun.edit'))
            ->put(route('akun.email.update'), [
                'email' => 'dipakai@example.com',
                'current_password' => 'password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame($emailAwal, $admin->fresh()->email);
    }

    public function test_user_bisa_meminta_link_reset_password_dari_pengaturan_akun(): void
    {
        Notification::fake();

        $user = User::factory()->create(['role' => 'penghuni']);

        $this->actingAs($user)
            ->post(route('akun.password.link'))
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_user_bisa_mengaktifkan_dan_menonaktifkan_two_factor(): void
    {
        $user = $this->admin();
        $layanan = app(TwoFactorService::class);

        $this->actingAs($user)
            ->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee('Aktifkan autentikasi dua faktor');

        $rahasia = (string) session('two_factor.pending_secret');
        $this->assertNotSame('', $rahasia);

        $this->actingAs($user)
            ->post(route('two-factor.enable'), [
                'code' => $layanan->kode($rahasia),
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('success')
            ->assertSessionHas('two_factor.recovery_codes');

        $user->refresh();

        $this->assertNotNull($user->two_factor_enabled_at);
        $this->assertSame($rahasia, $layanan->rahasiaTersimpan($user));
        $this->assertNotSame($rahasia, $user->two_factor_secret);

        $this->actingAs($user)
            ->delete(route('two-factor.disable'), [
                'current_password' => 'password',
                'code' => $layanan->kode($rahasia),
            ])
            ->assertRedirect(route('akun.edit'))
            ->assertSessionHas('success');

        $user->refresh();

        $this->assertNull($user->two_factor_enabled_at);
        $this->assertNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_recovery_codes);
    }

    public function test_login_dengan_two_factor_membutuhkan_kode_otp(): void
    {
        $user = User::factory()->create([
            'role' => 'penghuni',
            'password' => Hash::make('PasswordLama123'),
        ]);

        $layanan = app(TwoFactorService::class);
        $rahasia = $layanan->buatRahasia();
        $layanan->aktifkan($user, $rahasia, $layanan->buatKodePemulihan());

        $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'PasswordLama123',
        ])->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();

        $kodeSalah = $layanan->kode($rahasia) === '000000' ? '111111' : '000000';

        $this->post(route('two-factor.verify'), ['code' => $kodeSalah])
            ->assertSessionHasErrors('code');

        $this->assertGuest();

        $this->post(route('two-factor.verify'), [
            'code' => $layanan->kode($rahasia),
        ])->assertRedirect(route('penghuni.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_kode_pemulihan_two_factor_hanya_bisa_dipakai_satu_kali(): void
    {
        $user = $this->admin();

        $layanan = app(TwoFactorService::class);
        $rahasia = $layanan->buatRahasia();
        $kodePemulihan = $layanan->buatKodePemulihan();
        $layanan->aktifkan($user, $rahasia, $kodePemulihan);

        $kredensial = [
            'email' => $user->email,
            'password' => 'password',
        ];

        $this->post(route('login.process'), $kredensial)
            ->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.verify'), ['code' => $kodePemulihan[0]])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'));

        $this->post(route('login.process'), $kredensial)
            ->assertRedirect(route('two-factor.challenge'));

        $this->post(route('two-factor.verify'), ['code' => $kodePemulihan[0]])
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    // ==========================================
    // KEAMANAN
    // ==========================================

    public function test_bukti_transfer_hanya_bisa_diakses_admin_dan_pemilik(): void
    {
        Storage::fake('local');

        $admin = $this->admin();

        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'Kosanku',
            'is_active' => true,
        ]);

        $roomA = $this->kamar(['status' => 'terisi']);
        $userA = User::factory()->create(['role' => 'penghuni']);
        $penghuniA = $this->penghuni($roomA, $userA);

        $roomB = $this->kamar(['nomor_kamar' => 'B2', 'status' => 'terisi']);
        $userB = User::factory()->create(['role' => 'penghuni']);
        $this->penghuni($roomB, $userB);

        Storage::disk('local')->put('bukti-transfer/uji.png', 'isi-gambar');

        $konfirmasi = KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuniA->id,
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => 'bukti-transfer/uji.png',
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BCA',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 800000,
            'status' => 'menunggu',
        ]);

        // Tamu (belum login) diarahkan ke halaman login.
        $this->get(route('konfirmasi.bukti', $konfirmasi))
            ->assertRedirect(route('login'));

        $this->actingAs($admin)
            ->get(route('konfirmasi.bukti', $konfirmasi))
            ->assertOk();

        $this->actingAs($userA)
            ->get(route('konfirmasi.bukti', $konfirmasi))
            ->assertOk();

        $this->actingAs($userB)
            ->get(route('konfirmasi.bukti', $konfirmasi))
            ->assertForbidden();
    }

    public function test_bukti_transfer_baru_disimpan_di_disk_privat(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $this->penghuni($room, $user);

        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BRI',
            'nomor_rekening' => '9876543210',
            'atas_nama' => 'Kosanku',
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('penghuni.konfirmasi.store'), [
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => UploadedFile::fake()->createWithContent(
                'bukti.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl9sAAAAASUVORK5CYII=')
            ),
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BRI',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 400000,
        ])->assertSessionHasNoErrors();

        $konfirmasi = KonfirmasiPembayaran::firstOrFail();

        Storage::disk('local')->assertExists($konfirmasi->bukti_transfer);
        Storage::disk('public')->assertMissing($konfirmasi->bukti_transfer);
    }

    public function test_halaman_web_mengirim_header_keamanan(): void
    {
        $response = $this->get(route('login'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');

        $csp = (string) $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self' 'nonce-", $csp);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $csp);

        preg_match("/'nonce-([A-Za-z0-9+\\/=]+)'/", $csp, $cocok);

        $this->assertNotEmpty($cocok);
        $response->assertSee('nonce="'.$cocok[1].'"', false);
        $response->assertDontSee('onclick=', false);
    }

    public function test_login_dibatasi_setelah_lima_percobaan_gagal(): void
    {
        $user = User::factory()->create([
            'email' => 'target@example.com',
            'password' => 'PasswordUji123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.process'), [
                'email' => $user->email,
                'password' => 'password-salah',
            ])->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 diblokir walau password benar.
        $this->from(route('login'))->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'PasswordUji123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        // Percobaan login dicatat untuk audit.
        $this->assertDatabaseCount('auth_logs', 6);
        $this->assertDatabaseHas('auth_logs', [
            'email' => 'target@example.com',
            'berhasil' => false,
        ]);
    }

    public function test_konfirmasi_transfer_dibatasi_tiga_yang_menunggu(): void
    {
        Storage::fake('local');

        $room = $this->kamar(['status' => 'terisi']);
        $user = User::factory()->create(['role' => 'penghuni']);
        $penghuni = $this->penghuni($room, $user);

        $rekening = RekeningAdmin::create([
            'nama_bank' => 'BNI',
            'nomor_rekening' => '1111222233',
            'atas_nama' => 'Kosanku',
            'is_active' => true,
        ]);

        foreach (range(1, 3) as $i) {
            KonfirmasiPembayaran::create([
                'penghuni_id' => $penghuni->id,
                'rekening_admin_id' => $rekening->id,
                'bukti_transfer' => 'bukti-transfer/lama-'.$i.'.png',
                'tanggal_kirim' => now()->toDateString(),
                'bank_pengirim' => 'BNI',
                'nama_pengirim' => 'Budi Santoso',
                'nominal' => 400000,
                'status' => 'menunggu',
            ]);
        }

        $this->actingAs($user)->post(route('penghuni.konfirmasi.store'), [
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => UploadedFile::fake()->createWithContent(
                'bukti.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9Y9Zl9sAAAAASUVORK5CYII=')
            ),
            'tanggal_kirim' => now()->toDateString(),
            'bank_pengirim' => 'BNI',
            'nama_pengirim' => 'Budi Santoso',
            'nominal' => 400000,
        ])->assertSessionHas('error');

        $this->assertSame(3, KonfirmasiPembayaran::count());
    }

    public function test_ekspor_csv_tidak_mengeksekusi_formula(): void
    {
        $admin = $this->admin();
        $room = $this->kamar(['status' => 'terisi']);
        $penghuni = $this->penghuni($room);

        Pembayaran::create([
            'penghuni_id' => $penghuni->id,
            'bulan' => now()->format('Y-m'),
            'jumlah' => 800000,
            'status' => 'lunas',
            'tanggal_bayar' => now()->toDateString(),
            'catatan' => '=HYPERLINK("http://jahat.test")',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.pembayaran.export.csv'));

        $response->assertOk();

        $isi = $response->streamedContent();

        $this->assertStringNotContainsString(',=HYPERLINK', $isi);
        $this->assertStringContainsString("'=HYPERLINK", $isi);
    }

    public function test_aksi_admin_tercatat_di_audit_trail(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.kamar.store'), [
            'nomor_kamar' => 'C3',
            'harga' => 900000,
            'status' => 'kosong',
            'fasilitas' => 'WiFi, AC',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'role' => 'admin',
            'method' => 'POST',
            'route' => 'admin.kamar.store',
        ]);
    }

    public function test_permintaan_token_reset_password_dibatasi_tiga_kali_per_hari(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $this->post(route('password.email'), ['email' => $user->email])
                ->assertSessionHas('success')
                ->assertSessionHasNoErrors();

            // Lewati throttle bawaan broker (60 detik) agar hitungan
            // harian yang diuji, bukan throttle per menit.
            $this->travel(61)->seconds();
        }

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasErrors([
                'email' => 'Batas 3 permintaan token per hari sudah tercapai. Silakan coba lagi besok.',
            ]);
    }

    public function test_token_reset_password_dan_konfirmasi_email_berlaku_lima_belas_menit(): void
    {
        $this->assertSame(15, (int) config('auth.passwords.users.expire'));

        Notification::fake();

        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
            'password' => Hash::make('PasswordLama123'),
        ]);

        $this->actingAs($user)->put(route('akun.email.update'), [
            'email' => 'baru@example.com',
            'current_password' => 'PasswordLama123',
        ])->assertSessionHas('success');

        $token = null;
        Notification::assertSentOnDemand(
            VerifikasiEmailBaru::class,
            function (VerifikasiEmailBaru $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            }
        );

        $this->travel(16)->minutes();

        $this->actingAs($user)
            ->get(route('akun.email.konfirmasi', [
                'token' => $token,
                'email' => 'baru@example.com',
            ]))
            ->assertRedirect(route('penghuni.dashboard'))
            ->assertSessionHas('error');

        $this->assertSame('budi@gmail.com', $user->fresh()->email);
    }

    public function test_login_berhasil_menampilkan_notifikasi_selamat_datang(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
            'password' => Hash::make('PasswordBaru456'),
        ]);

        $room = $this->kamar(['status' => 'terisi']);
        $this->penghuni($room, $user);

        $response = $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'PasswordBaru456',
        ]);

        $response->assertRedirect(route('penghuni.dashboard'));
        $response->assertSessionHas(
            'success',
            'Halo, selamat datang Budi Santoso!'
        );

        $this->get(route('penghuni.dashboard'))
            ->assertOk()
            ->assertSee('Halo, selamat datang Budi Santoso!')
            ->assertSee('id="sw-notif"', false)
            ->assertSee('data-kind="welcome"', false)
            ->assertSee('Selamat Datang');
    }

    public function test_email_memakai_logo_kosanku_bukan_logo_laravel(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@gmail.com',
            'role' => 'penghuni',
        ]);

        $html = (new VerifikasiEmailBaru('token-contoh', 'baru@example.com'))
            ->toMail($user)
            ->render();

        $this->assertStringContainsString('kosanku-logo.png', $html);
        $this->assertStringNotContainsString('laravel.com/img/notification-logo', $html);

        $this->assertFileExists(public_path('images/kosanku-logo.png'));
    }
}
