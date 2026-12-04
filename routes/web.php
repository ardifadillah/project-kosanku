<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InformasiController;
use App\Http\Controllers\KonfirmasiPembayaranController;
use App\Http\Controllers\LaporanKeuanganController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PembayaranExportController;
use App\Http\Controllers\PenghuniAreaController;
use App\Http\Controllers\PenghuniController;
use App\Http\Controllers\RekeningAdminController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TagihanBulananController;
use App\Http\Controllers\TagihanWaController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;

// HALAMAN UTAMA
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    if (auth()->user()->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }

    return redirect()->route('penghuni.dashboard');
});

// LOGIN
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');

    // LUPA PASSWORD
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])
        ->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])
        ->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

// AUTENTIKASI DUA FAKTOR (TOTP, RFC 6238)
Route::get('/two-factor/challenge', [TwoFactorController::class, 'challenge'])
    ->name('two-factor.challenge');
Route::post('/two-factor/challenge', [TwoFactorController::class, 'verifyChallenge'])
    ->middleware('throttle:6,1')
    ->name('two-factor.verify');

// KONFIRMASI PERUBAHAN EMAIL
// Link dikirim ke email baru, jadi harus bisa dibuka juga saat belum login.
// Membuka link hanya menampilkan form konfirmasi; email baru aktif setelah
// password akun dimasukkan lewat POST di bawah.
Route::middleware('throttle:6,1')->group(function () {
    Route::get('/akun/email/konfirmasi/{token}', [AkunController::class, 'konfirmasiEmail'])
        ->name('akun.email.konfirmasi');
    Route::post('/akun/email/konfirmasi/{token}', [AkunController::class, 'prosesKonfirmasiEmail'])
        ->name('akun.email.konfirmasi.proses');
});

Route::middleware(['auth', 'sesi.tunggal'])->group(function () {
    // ==========================================
    // PENGATURAN AKUN (ADMIN & PENGHUNI)
    // ==========================================
    Route::get('/akun', [AkunController::class, 'edit'])->name('akun.edit');

    Route::put('/akun/email', [AkunController::class, 'updateEmail'])
        ->name('akun.email.update');

    // Autentikasi dua faktor dikelola dari Pengaturan Akun.
    Route::get('/akun/two-factor', [TwoFactorController::class, 'setup'])
        ->name('two-factor.setup');
    Route::post('/akun/two-factor', [TwoFactorController::class, 'enable'])
        ->middleware('throttle:6,1')
        ->name('two-factor.enable');
    Route::delete('/akun/two-factor', [TwoFactorController::class, 'disable'])
        ->name('two-factor.disable');

    // Password hanya bisa diganti lewat token reset yang dikirim ke email.
    Route::post('/akun/password-link', [AkunController::class, 'kirimLinkReset'])
        ->middleware('throttle:6,1')
        ->name('akun.password.link');

    // Bukti transfer: dapat diakses admin maupun penghuni pemilik.
    Route::get('/konfirmasi/{konfirmasi}/bukti', [KonfirmasiPembayaranController::class, 'bukti'])
        ->middleware('throttle:30,1')
        ->name('konfirmasi.bukti');

    // ==========================================
    // AREA ADMIN
    // ==========================================
    Route::middleware('admin')->group(function () {
        Route::get('/admin/dashboard', AdminDashboardController::class)
            ->name('admin.dashboard');

        // Manajemen kamar
        Route::get('/admin/kamar', [RoomController::class, 'index'])->name('admin.kamar.index');
        Route::post('/admin/kamar', [RoomController::class, 'store'])->name('admin.kamar.store');
        Route::put('/admin/kamar/{room}', [RoomController::class, 'update'])->name('admin.kamar.update');
        Route::delete('/admin/kamar/{room}', [RoomController::class, 'destroy'])->name('admin.kamar.destroy');

        // Manajemen penghuni
        Route::get('/admin/penghuni', [PenghuniController::class, 'index'])->name('admin.penghuni.index');
        Route::post('/admin/penghuni', [PenghuniController::class, 'store'])->name('admin.penghuni.store');
        Route::put('/admin/penghuni/{penghuni}', [PenghuniController::class, 'update'])->name('admin.penghuni.update');
        Route::delete('/admin/penghuni/{penghuni}', [PenghuniController::class, 'destroy'])->name('admin.penghuni.destroy');
        Route::post('/admin/penghuni/{penghuni}/keluar', [PenghuniController::class, 'keluar'])
            ->name('admin.penghuni.keluar');
        Route::delete('/admin/penghuni/{penghuni}/akun', [PenghuniController::class, 'destroyAkun'])
            ->name('admin.penghuni.akun.destroy');
        Route::get('/admin/penghuni/{penghuni}/ktp', [PenghuniController::class, 'ktp'])
            ->middleware('throttle:30,1')
            ->name('admin.penghuni.ktp');

        // Manajemen pembayaran
        Route::get('/admin/pembayaran', [PembayaranController::class, 'index'])->name('admin.pembayaran.index');
        Route::post('/admin/pembayaran', [PembayaranController::class, 'store'])->name('admin.pembayaran.store');
        Route::put('/admin/pembayaran/{pembayaran}', [PembayaranController::class, 'update'])->name('admin.pembayaran.update');
        Route::post('/admin/pembayaran/{pembayaran}/void', [PembayaranController::class, 'void'])->name('admin.pembayaran.void');
        Route::post('/admin/pembayaran/{pembayaran}/koreksi', [PembayaranController::class, 'koreksi'])->name('admin.pembayaran.koreksi');

        // Ekspor riwayat pembayaran (admin)
        Route::get('/admin/pembayaran/export/csv', [PembayaranExportController::class, 'adminCsv'])
            ->name('admin.pembayaran.export.csv');
        Route::get('/admin/pembayaran/export/pdf', [PembayaranExportController::class, 'adminPdf'])
            ->name('admin.pembayaran.export.pdf');

        // Tagihan bulanan massal
        Route::get('/admin/tagihan', [TagihanBulananController::class, 'index'])
            ->name('admin.tagihan.index');
        Route::post('/admin/tagihan/generate', [TagihanBulananController::class, 'generate'])
            ->name('admin.tagihan.generate');
        Route::get('/admin/tagihan/pengingat', [TagihanBulananController::class, 'pengingat'])
            ->name('admin.tagihan.pengingat');
        Route::post('/admin/tagihan/{tagihan}/kirim', [TagihanWaController::class, 'kirimTagihan'])
            ->middleware('throttle:20,1')
            ->name('admin.tagihan.invoice.kirim');

        // Laporan keuangan & pengeluaran operasional
        Route::get('/admin/laporan-keuangan', [LaporanKeuanganController::class, 'index'])
            ->name('admin.laporan.index');
        Route::post('/admin/laporan-keuangan', [LaporanKeuanganController::class, 'store'])
            ->name('admin.laporan.store');
        Route::put('/admin/laporan-keuangan/{pengeluaran}', [LaporanKeuanganController::class, 'update'])
            ->name('admin.laporan.update');
        Route::delete('/admin/laporan-keuangan/{pengeluaran}', [LaporanKeuanganController::class, 'destroy'])
            ->name('admin.laporan.destroy');
        Route::get('/admin/laporan-keuangan/export/pdf', [LaporanKeuanganController::class, 'pdf'])
            ->name('admin.laporan.export.pdf');

        // Rekening tujuan transfer
        Route::post('/admin/rekening', [RekeningAdminController::class, 'store'])->name('admin.rekening.store');
        Route::put('/admin/rekening/{rekeningAdmin}', [RekeningAdminController::class, 'update'])->name('admin.rekening.update');
        Route::delete('/admin/rekening/{rekeningAdmin}', [RekeningAdminController::class, 'destroy'])->name('admin.rekening.destroy');

        // Konfirmasi transfer dari penghuni
        Route::post('/admin/konfirmasi/{konfirmasi}/setujui', [KonfirmasiPembayaranController::class, 'setujui'])
            ->name('admin.konfirmasi.setujui');
        Route::post('/admin/konfirmasi/{konfirmasi}/tolak', [KonfirmasiPembayaranController::class, 'tolak'])
            ->name('admin.konfirmasi.tolak');

        // Kirim tagihan via WhatsApp deeplink (tanpa gateway)
        Route::post('/admin/tagihan/kirim/{penghuni}', [TagihanWaController::class, 'kirim'])
            ->middleware('throttle:20,1')
            ->name('admin.tagihan.kirim');

        // Manajemen informasi
        Route::get('/admin/informasi', [InformasiController::class, 'index'])->name('admin.informasi.index');
        Route::post('/admin/informasi', [InformasiController::class, 'store'])->name('admin.informasi.store');
        Route::put('/admin/informasi/{informasi}', [InformasiController::class, 'update'])->name('admin.informasi.update');
        Route::delete('/admin/informasi/{informasi}', [InformasiController::class, 'destroy'])->name('admin.informasi.destroy');
    });

    // ==========================================
    // AREA PENGHUNI
    // ==========================================
    Route::get('/penghuni/dashboard', [PenghuniAreaController::class, 'dashboard'])
        ->name('penghuni.dashboard');
    Route::post('/penghuni/notifikasi/{notifikasi}/baca', [PenghuniAreaController::class, 'bacaNotifikasi'])
        ->name('penghuni.notifikasi.baca');
    Route::get('/penghuni/kamar', [PenghuniAreaController::class, 'kamar'])
        ->name('penghuni.kamar');
    Route::get('/penghuni/pembayaran', [PenghuniAreaController::class, 'pembayaran'])
        ->name('penghuni.pembayaran');

    // Ekspor riwayat pembayaran (penghuni)
    Route::get('/penghuni/pembayaran/export/csv', [PembayaranExportController::class, 'penghuniCsv'])
        ->name('penghuni.pembayaran.export.csv');
    Route::get('/penghuni/pembayaran/export/pdf', [PembayaranExportController::class, 'penghuniPdf'])
        ->name('penghuni.pembayaran.export.pdf');
    Route::get('/penghuni/pembayaran-online', [PenghuniAreaController::class, 'pembayaranOnline'])
        ->name('penghuni.pembayaran-online');
    Route::post('/penghuni/konfirmasi', [KonfirmasiPembayaranController::class, 'store'])
        ->middleware('throttle:5,10')
        ->name('penghuni.konfirmasi.store');
    Route::post('/penghuni/konfirmasi/{konfirmasi}/tutup-notifikasi', [PenghuniAreaController::class, 'tutupNotifikasiKonfirmasi'])
        ->name('penghuni.konfirmasi.tutup-notifikasi');
    Route::get('/penghuni/data', [PenghuniAreaController::class, 'data'])
        ->name('penghuni.data');
    Route::get('/penghuni/informasi', [PenghuniAreaController::class, 'informasi'])
        ->name('penghuni.informasi.index');
    Route::get('/penghuni/informasi/{informasi}', [PenghuniAreaController::class, 'detailInformasi'])
        ->name('penghuni.informasi.show');

    // LOGOUT
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
