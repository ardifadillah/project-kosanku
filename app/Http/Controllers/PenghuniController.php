<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PenghuniController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status') === 'purna' ? 'purna' : 'aktif';

        $penghunis = Penghuni::with(['room', 'user'])
            ->where('status', $status)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $rooms = Room::where('status', 'kosong')
            ->orderBy('nomor_kamar')
            ->get();

        $totalAktif = Penghuni::where('status', 'aktif')->count();
        $totalPurna = Penghuni::where('status', 'purna')->count();

        return view('admin.penghuni.index', compact(
            'penghunis',
            'rooms',
            'status',
            'totalAktif',
            'totalPurna'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var array{nama: string, room_id: int|string, email?: string|null, password?: string|null} $data */
        $data = $this->validasiStore($request);

        /** @var array{email?: string|null, password?: string|null} $akun */
        $akun = Arr::only($data, ['email', 'password']);
        unset($data['email'], $data['password']);

        $fotoKtp = $data['foto_ktp'] ?? null;
        unset($data['foto_ktp']);

        if ($fotoKtp instanceof UploadedFile) {
            $data['foto_ktp'] = $fotoKtp->store('ktp', 'local');
        }

        DB::transaction(function () use ($data, $akun) {
            $room = Room::where('id', $data['room_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $room->status !== 'kosong' ||
                Penghuni::where('room_id', $room->id)
                    ->where('status', 'aktif')
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'room_id' => 'Kamar sudah terisi atau tidak tersedia.',
                ]);
            }

            $user = null;

            $password = $akun['password'] ?? null;

            if (! empty($akun['email'])) {
                $user = User::create([
                    'name' => $data['nama'],
                    'email' => $akun['email'],
                    'password' => (string) $password,
                    'role' => 'penghuni',
                ]);
            }

            $data['user_id'] = $user?->id;

            Penghuni::create($data);

            $room->update([
                'status' => 'terisi',
            ]);
        });

        return redirect()
            ->route('admin.penghuni.index')
            ->with('success', 'Penghuni berhasil ditambahkan!');
    }

    public function update(Request $request, Penghuni $penghuni): RedirectResponse
    {
        /** @var array{nama: string, room_id: int|string, email?: string|null, password?: string|null} $data */
        $data = $this->validasiUpdate($request, $penghuni);

        /** @var array{email?: string|null, password?: string|null} $akun */
        $akun = Arr::only($data, ['email', 'password']);
        unset($data['email'], $data['password']);

        // Penghuni purna tidak bisa berpindah kamar; datanya hanya dikoreksi.
        if ($penghuni->status !== 'aktif') {
            $data['room_id'] = $penghuni->room_id;
        }

        $fotoKtpLama = $penghuni->foto_ktp;
        $fotoKtp = $data['foto_ktp'] ?? null;
        unset($data['foto_ktp']);

        if ($fotoKtp instanceof UploadedFile) {
            $data['foto_ktp'] = $fotoKtp->store('ktp', 'local');
        }

        DB::transaction(function () use ($data, $akun, $penghuni) {
            $oldRoomId = (int) $penghuni->room_id;
            $newRoomId = (int) $data['room_id'];

            if ($oldRoomId !== $newRoomId) {
                /** @var Collection<int, Room> $rooms */
                $rooms = Room::whereIn('id', [
                    $oldRoomId,
                    $newRoomId,
                ])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $oldRoom = $rooms->get($oldRoomId);
                $newRoom = $rooms->get($newRoomId);

                if ($oldRoom === null || $newRoom === null) {
                    throw ValidationException::withMessages([
                        'room_id' => 'Kamar tujuan tidak tersedia.',
                    ]);
                }

                if (
                    $newRoom->status !== 'kosong' ||
                    Penghuni::where('room_id', $newRoomId)
                        ->where('status', 'aktif')
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'room_id' => 'Kamar tujuan tidak tersedia.',
                    ]);
                }

                $penghuni->update($data);

                $oldRoom->update([
                    'status' => 'kosong',
                ]);

                $newRoom->update([
                    'status' => 'terisi',
                ]);
            } else {
                $penghuni->update($data);
            }

            $this->simpanAkun($penghuni, $akun, $data['nama']);
        });

        if (isset($data['foto_ktp']) && $fotoKtpLama && $fotoKtpLama !== $data['foto_ktp']) {
            Storage::disk('local')->delete($fotoKtpLama);
        }

        return redirect()
            ->route('admin.penghuni.index')
            ->with('success', 'Data penghuni berhasil diperbarui!');
    }

    /**
     * Tandai penghuni sebagai purna dan kosongkan kamarnya.
     * Riwayat pembayaran tetap disimpan.
     */
    public function keluar(Penghuni $penghuni): RedirectResponse
    {
        abort_if($penghuni->status !== 'aktif', 422, 'Penghuni ini sudah berstatus purna.');

        DB::transaction(function () use ($penghuni) {
            $room = Room::where('id', $penghuni->room_id)
                ->lockForUpdate()
                ->first();

            $penghuni->update([
                'status' => 'purna',
                'tanggal_keluar' => now()->toDateString(),
            ]);

            if (
                $room !== null
                && ! Penghuni::where('room_id', $room->id)
                    ->where('status', 'aktif')
                    ->exists()
            ) {
                $room->update(['status' => 'kosong']);
            }
        });

        return redirect()
            ->route('admin.penghuni.index')
            ->with('success', 'Penghuni ditandai purna dan kamar telah dikosongkan.');
    }

    public function destroy(Penghuni $penghuni): RedirectResponse
    {
        if ($penghuni->user_id !== null) {
            return redirect()
                ->route('admin.penghuni.index')
                ->with(
                    'error',
                    'Penghuni masih terhubung dengan akun login. Hapus akun login terlebih dahulu.'
                );
        }

        DB::transaction(function () use ($penghuni) {
            $room = $penghuni->status === 'aktif'
                ? Room::where('id', $penghuni->room_id)
                    ->lockForUpdate()
                    ->first()
                : null;

            $fotoKtp = $penghuni->foto_ktp;

            $penghuni->delete();

            if ($fotoKtp) {
                Storage::disk('local')->delete($fotoKtp);
            }

            if (
                $room !== null
                && ! Penghuni::where('room_id', $room->id)
                    ->where('status', 'aktif')
                    ->exists()
            ) {
                $room->update(['status' => 'kosong']);
            }
        });

        return redirect()
            ->route('admin.penghuni.index')
            ->with('success', 'Penghuni berhasil dihapus!');
    }

    public function destroyAkun(Penghuni $penghuni): RedirectResponse
    {
        if ($penghuni->user_id === null) {
            return redirect()
                ->route('admin.penghuni.index')
                ->with('error', 'Penghuni ini belum memiliki akun login.');
        }

        DB::transaction(function () use ($penghuni) {
            $user = $penghuni->user;

            $penghuni->update([
                'user_id' => null,
            ]);

            $user?->delete();
        });

        return redirect()
            ->route('admin.penghuni.index')
            ->with('success', 'Akun login penghuni berhasil dihapus.');
    }

    /**
     * Tampilkan foto KTP dari disk privat (hanya admin).
     */
    public function ktp(Penghuni $penghuni): StreamedResponse
    {
        $path = $penghuni->foto_ktp;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        $stream = Storage::disk('local')->readStream($path);

        abort_if(! is_resource($stream), 404);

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
                'Content-Disposition' => 'inline; filename="ktp-penghuni"',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );
    }

    /**
     * Simpan atau perbarui akun login milik penghuni.
     *
     * @param  array{email?: string|null, password?: string|null}  $akun
     */
    private function simpanAkun(Penghuni $penghuni, array $akun, string $nama): void
    {
        $email = $akun['email'] ?? null;
        $password = $akun['password'] ?? null;

        if ($penghuni->user) {
            $user = $penghuni->user;

            $user->name = $nama;

            if ($email !== null) {
                $user->email = $email;
            }

            if (! empty($password)) {
                $user->password = $password;
            }

            $user->save();

            return;
        }

        if (empty($email)) {
            return;
        }

        $user = User::create([
            'name' => $nama,
            'email' => $email,
            'password' => $password,
            'role' => 'penghuni',
        ]);

        $penghuni->update([
            'user_id' => $user->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiStore(Request $request): array
    {
        return $request->validate([
            'nama' => 'required|string|max:255',
            'no_wa' => [
                'required',
                'string',
                'regex:/^(?:\+62|62|0)8[0-9]{7,12}$/',
            ],
            'nik' => 'nullable|digits:16',
            'foto_ktp' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'alamat' => 'nullable|string',
            'room_id' => [
                'required',
                'exists:rooms,id',
                Rule::unique('penghunis', 'room_id')
                    ->where('status', 'aktif'),
            ],
            'tanggal_masuk' => 'required|date',
            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:users,email',
                'required_with:password',
            ],
            'password' => [
                'nullable',
                'string',
                PasswordRule::defaults(),
                'required_with:email',
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiUpdate(Request $request, Penghuni $penghuni): array
    {
        $punyaAkun = $penghuni->user_id !== null;

        return $request->validate([
            'nama' => 'required|string|max:255',
            'no_wa' => [
                'required',
                'string',
                'regex:/^(?:\+62|62|0)8[0-9]{7,12}$/',
            ],
            'nik' => 'nullable|digits:16',
            'foto_ktp' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'alamat' => 'nullable|string',
            'room_id' => [
                'required',
                'exists:rooms,id',
                Rule::unique('penghunis', 'room_id')
                    ->where('status', 'aktif')
                    ->ignore($penghuni->id),
            ],
            'tanggal_masuk' => 'required|date',
            'email' => array_filter([
                $punyaAkun ? 'required' : 'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')
                    ->ignore($penghuni->user_id),
                $punyaAkun ? null : 'required_with:password',
            ]),
            'password' => [
                'nullable',
                'string',
                PasswordRule::defaults(),
                $punyaAkun ? 'nullable' : 'required_with:email',
            ],
        ]);
    }
}
