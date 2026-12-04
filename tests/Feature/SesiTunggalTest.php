<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SesiTunggalService;
use App\Services\TwoFactorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SesiTunggalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string $email = 'admin@example.com'): User
    {
        return User::factory()->create([
            'name' => 'Admin Kos',
            'email' => $email,
            'role' => 'admin',
            'password' => Hash::make('PasswordLama123'),
        ]);
    }

    private function login(User $user)
    {
        return $this->post(route('login.process'), [
            'email' => $user->email,
            'password' => 'PasswordLama123',
        ]);
    }

    public function test_login_menyimpan_token_sesi_aktif(): void
    {
        $admin = $this->admin();

        $this->login($admin)->assertRedirect(route('admin.dashboard'));

        $admin->refresh();

        $this->assertNotNull($admin->active_session_token);

        $tokenSesi = (string) session()->get(SesiTunggalService::KUNCI_SESI);

        $this->assertNotSame('', $tokenSesi);
        $this->assertSame(hash('sha256', $tokenSesi), $admin->active_session_token);

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_login_terbaru_mengeluarkan_perangkat_lama(): void
    {
        $admin = $this->admin();

        $this->login($admin)->assertRedirect(route('admin.dashboard'));

        $tokenLama = (string) session()->get(SesiTunggalService::KUNCI_SESI);
        $this->assertNotSame('', $tokenLama);

        // Simulasikan login di perangkat lain: token di database berganti.
        $admin->forceFill([
            'active_session_token' => hash('sha256', 'token-dari-perangkat-baru'),
        ])->save();

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas(
                'error',
                'Akun sedang digunakan di perangkat lain. Silakan login kembali.'
            );

        $this->assertGuest();
        $this->assertNull(session()->get(SesiTunggalService::KUNCI_SESI));
    }

    public function test_sesi_dengan_token_terbaru_tetap_bisa_mengakses_dashboard(): void
    {
        $admin = $this->admin();

        $this->login($admin)->assertRedirect(route('admin.dashboard'));

        // Token di database sama dengan token di sesi perangkat ini.
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_akun_tanpa_token_lama_tidak_dipaksa_logout(): void
    {
        $admin = $this->admin();
        $admin->forceFill(['active_session_token' => null])->save();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_logout_merotasi_token_dan_menggugurkan_sesi_lain(): void
    {
        $admin = $this->admin();

        $this->login($admin)->assertRedirect(route('admin.dashboard'));

        $tokenLama = (string) session()->get(SesiTunggalService::KUNCI_SESI);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $admin->refresh();

        $this->assertNotNull($admin->active_session_token);
        $this->assertNotSame(hash('sha256', $tokenLama), $admin->active_session_token);

        $this->assertGuest();
    }

    public function test_login_dengan_dua_faktor_baru_mengambil_alih_sesi_setelah_otp_valid(): void
    {
        $admin = $this->admin();

        $layanan = app(TwoFactorService::class);
        $rahasia = $layanan->buatRahasia();
        $layanan->aktifkan($admin, $rahasia, $layanan->buatKodePemulihan());

        $this->login($admin)->assertRedirect(route('two-factor.challenge'));

        $this->assertGuest();
        $this->assertNull($admin->fresh()->active_session_token);

        $this->post(route('two-factor.verify'), [
            'code' => $layanan->kode($rahasia),
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);

        $admin->refresh();

        $tokenSesi = (string) session()->get(SesiTunggalService::KUNCI_SESI);

        $this->assertNotNull($admin->active_session_token);
        $this->assertSame(hash('sha256', $tokenSesi), $admin->active_session_token);
    }

    public function test_penghuni_juga_mengikuti_aturan_satu_sesi(): void
    {
        $user = User::factory()->create([
            'role' => 'penghuni',
            'password' => Hash::make('PasswordLama123'),
        ]);

        $this->login($user)->assertRedirect(route('penghuni.dashboard'));

        $user->forceFill([
            'active_session_token' => hash('sha256', 'perangkat-lain'),
        ])->save();

        $this->get(route('penghuni.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
