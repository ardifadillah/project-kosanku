<?php

namespace App\Http\Controllers;

use App\Models\KonfirmasiPembayaran;
use App\Models\Penghuni;
use App\Models\RekeningAdmin;
use App\Models\User;
use App\Services\PembayaranService;
use App\Support\Nominal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KonfirmasiPembayaranController extends Controller
{
    public function __construct(
        private PembayaranService $pembayaranService
    ) {}

    // ==========================================
    // PENGHUNI MENGIRIM BUKTI TRANSFER
    // ==========================================
    public function store(Request $request): RedirectResponse
    {
        $penghuni = $this->penghuni($request);

        $data = $request->validate([
            'rekening_admin_id' => 'required|exists:rekening_admins,id',
            'bukti_transfer' => 'required|image|mimes:jpg,jpeg,png,webp|max:4096',
            'no_referensi' => 'nullable|string|max:100',
            'tanggal_kirim' => 'required|date|before_or_equal:today',
            'bank_pengirim' => 'required|string|max:100',
            'nama_pengirim' => 'required|string|max:100',
            'nominal' => 'required|numeric|min:1|max:9999999999.99',
        ], [
            'bukti_transfer.required' => 'Foto bukti transfer wajib diunggah.',
            'bukti_transfer.image' => 'Bukti transfer harus berupa gambar.',
            'bukti_transfer.max' => 'Ukuran bukti transfer maksimal 4 MB.',
        ]);

        // Pastikan rekening tujuan masih aktif.
        /** @var RekeningAdmin $rekening */
        $rekening = RekeningAdmin::where('is_active', true)
            ->findOrFail($data['rekening_admin_id']);

        // Batasi maksimal 3 konfirmasi menunggu.
        $menunggu = KonfirmasiPembayaran::where('penghuni_id', $penghuni->id)
            ->where('status', 'menunggu')
            ->count();

        if ($menunggu >= 3) {
            return back()
                ->withInput($request->except('bukti_transfer'))
                ->with(
                    'error',
                    'Masih ada 3 konfirmasi yang menunggu persetujuan admin. Tunggu verifikasi sebelum mengirim bukti baru.'
                );
        }

        $path = $data['bukti_transfer']->store('bukti-transfer', 'local');

        KonfirmasiPembayaran::create([
            'penghuni_id' => $penghuni->id,
            'rekening_admin_id' => $rekening->id,
            'bukti_transfer' => $path,
            'no_referensi' => $data['no_referensi'] ?? null,
            'tanggal_kirim' => $data['tanggal_kirim'],
            'bank_pengirim' => $data['bank_pengirim'],
            'nama_pengirim' => $data['nama_pengirim'],
            'nominal' => $data['nominal'],
            'status' => 'menunggu',
        ]);

        return redirect()
            ->route('penghuni.pembayaran-online')
            ->with('success', 'Bukti transfer berhasil dikirim. Menunggu persetujuan admin.');
    }

    // ==========================================
    // ADMIN MENYETUJUI KONFIRMASI
    // ==========================================
    public function setujui(
        Request $request,
        KonfirmasiPembayaran $konfirmasi
    ): RedirectResponse {
        abort_unless($konfirmasi->status === 'menunggu', 409);

        // Admin boleh mengoreksi nominal pembayaran.
        $data = $request->validate([
            'nominal' => 'nullable|numeric|min:1|max:9999999999.99',
        ], [
            'nominal.numeric' => 'Nominal pembayaran harus berupa angka.',
            'nominal.min' => 'Nominal pembayaran minimal Rp 1.',
        ]);

        $nominal = isset($data['nominal'])
            ? (float) $data['nominal']
            : (float) $konfirmasi->nominal;

        $penghuni = Penghuni::with('room')
            ->findOrFail($konfirmasi->penghuni_id);

        try {
            DB::transaction(function () use (
                $konfirmasi,
                $penghuni,
                $nominal
            ): void {

                // Kunci baris untuk mencegah pembayaran tercatat dua kali.
                /** @var KonfirmasiPembayaran|null $terkunci */
                $terkunci = KonfirmasiPembayaran::query()
                    ->whereKey($konfirmasi->id)
                    ->lockForUpdate()
                    ->first();

                abort_unless(
                    $terkunci instanceof KonfirmasiPembayaran
                    && $terkunci->status === 'menunggu',
                    409
                );

                $catatan = trim(implode(' · ', array_filter([
                    'Transfer '.$terkunci->bank_pengirim,
                    'a/n '.$terkunci->nama_pengirim,
                    $terkunci->no_referensi
                        ? 'Ref: '.$terkunci->no_referensi
                        : null,
                    'Bukti transfer disetujui admin',
                    ! Nominal::sama($nominal, (float) $terkunci->nominal)
                        ? 'Nominal dikoreksi admin dari Rp '.number_format(
                            (float) $terkunci->nominal,
                            0,
                            ',',
                            '.'
                        )
                        : null,
                ])));

                $kodeTransaksi = $this->pembayaranService->catat(
                    $penghuni,
                    $nominal,
                    $terkunci->tanggal_kirim?->format('Y-m-d')
                        ?? now()->toDateString(),
                    $catatan,
                    null,
                    'online'
                );

                $terkunci->update([
                    'nominal' => $nominal,
                    'status' => 'disetujui',
                    'kode_transaksi' => $kodeTransaksi,
                    'diverifikasi_oleh' => auth()->id(),
                    'diverifikasi_pada' => now(),
                    'catatan_admin' => null,
                    'ditutup_pada' => null,
                ]);
            });
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.pembayaran.index')
                ->with(
                    'error',
                    collect($exception->errors())->flatten()->first()
                );
        }

        return redirect()
            ->route('admin.pembayaran.index')
            ->with(
                'success',
                'Konfirmasi transfer disetujui. Pembayaran berhasil dicatat.'
            );
    }

    // ==========================================
    // ADMIN MENOLAK KONFIRMASI
    // ==========================================
    public function tolak(
        Request $request,
        KonfirmasiPembayaran $konfirmasi
    ): RedirectResponse {
        abort_unless($konfirmasi->status === 'menunggu', 409);

        $data = $request->validate([
            'catatan_admin' => 'required|string|max:500',
        ]);

        DB::transaction(function () use ($konfirmasi, $data): void {

            // Kunci baris sebelum melakukan perubahan.
            /** @var KonfirmasiPembayaran|null $terkunci */
            $terkunci = KonfirmasiPembayaran::query()
                ->whereKey($konfirmasi->id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $terkunci instanceof KonfirmasiPembayaran
                && $terkunci->status === 'menunggu',
                409
            );

            $terkunci->update([
                'status' => 'ditolak',
                'catatan_admin' => $data['catatan_admin'],
                'diverifikasi_oleh' => auth()->id(),
                'diverifikasi_pada' => now(),
                'ditutup_pada' => null,
            ]);
        });

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Konfirmasi transfer ditolak.');
    }

    // ==========================================
    // BUKTI TRANSFER (HANYA ADMIN & PEMILIK)
    // ==========================================
    public function bukti(
        Request $request,
        KonfirmasiPembayaran $konfirmasi
    ): StreamedResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $boleh = $user->role === 'admin'
            || (
                $user->role === 'penghuni'
                && $konfirmasi->penghuni?->user_id === $user->id
            );

        abort_unless($boleh, 403);

        return $this->unduhBukti($konfirmasi->bukti_transfer);
    }

    // ==========================================
    // MENAMPILKAN BUKTI TRANSFER
    // ==========================================
    private function unduhBukti(?string $path): StreamedResponse
    {
        $path = (string) $path;

        abort_if($path === '', 404);

        foreach (['local', 'public'] as $disk) {
            $storage = Storage::disk($disk);

            if (! $storage->exists($path)) {
                continue;
            }

            $stream = $storage->readStream($path);

            if (! is_resource($stream)) {
                continue;
            }

            /** @var resource $stream */

            return response()->stream(
                function () use ($stream): void {
                    try {
                        fpassthru($stream);
                    } finally {
                        fclose($stream);
                    }
                },
                200,
                [
                    'Content-Type' => match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
                        'jpg', 'jpeg' => 'image/jpeg',
                        'png' => 'image/png',
                        'webp' => 'image/webp',
                        default => 'application/octet-stream',
                    },
                    'Content-Disposition' => 'inline; filename="bukti-transfer"',
                    'X-Content-Type-Options' => 'nosniff',
                ]
            );
        }

        abort(404);
    }

    // ==========================================
    // MENGAMBIL DATA PENGHUNI YANG LOGIN
    // ==========================================
    private function penghuni(Request $request): Penghuni
    {
        $user = $request->user();

        if (! $user instanceof User || $user->role !== 'penghuni') {
            abort(403);
        }

        $penghuni = Penghuni::query()
            ->where('user_id', $user->id)
            ->first();

        abort_if(
            ! $penghuni,
            404,
            'Akun penghuni belum terhubung dengan data penghuni.'
        );

        return $penghuni;
    }
}
