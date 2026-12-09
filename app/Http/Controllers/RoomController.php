<?php

namespace App\Http\Controllers;

use App\Models\NotifikasiPenghuni;
use App\Models\Pembayaran;
use App\Models\Room;
use App\Models\Tagihan;
use App\Support\Nominal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    // =====================================
    // MENAMPILKAN DATA KAMAR
    // =====================================
    public function index(): View
    {
        // Ambil data kamar
        $rooms = Room::with('penghuniAktif')
            ->latest()
            ->paginate(10);

        // Statistik kamar
        $totalKamar = Room::count();

        $kamarTerisi = Room::where(
            'status',
            'terisi'
        )->count();

        $kamarKosong = Room::where(
            'status',
            'kosong'
        )->count();

        $maintenance = Room::where(
            'status',
            'maintenance'
        )->count();

        return view('admin.kamar.index', compact(
            'rooms',
            'totalKamar',
            'kamarTerisi',
            'kamarKosong',
            'maintenance'
        ));
    }

    // =====================================
    // MENAMBAHKAN KAMAR BARU
    // =====================================
    public function store(Request $request): RedirectResponse
    {
        // Validasi input
        $validated = $request->validate([
            'nomor_kamar' => [
                'required',
                'string',
                'max:50',
                Rule::unique('rooms', 'nomor_kamar'),
            ],

            'harga' => [
                'required',
                'numeric',
                'min:0',
            ],

            'status' => [
                'required',
                Rule::in([
                    'kosong',
                    'terisi',
                    'maintenance',
                ]),
            ],

            'fasilitas' => [
                'nullable',
                'string',
            ],
        ]);

        // Ubah fasilitas menjadi array
        $validated['fasilitas'] = $this->formatFasilitas(
            $validated['fasilitas'] ?? ''
        );

        // Simpan ke database
        Room::create($validated);

        return redirect()
            ->route('admin.kamar.index')
            ->with(
                'success',
                'Kamar berhasil ditambahkan!'
            );
    }

    // =====================================
    // MENGEDIT DATA KAMAR
    // =====================================
    public function update(Request $request, Room $room): RedirectResponse
    {
        $penghuniAktif = $room->penghuniAktif()->first();

        // Jika kamar sedang dihuni, hanya harga yang bisa diubah.
        // Status dan field lain tidak boleh diubah sebelum penghuni keluar kos.
        if ($penghuniAktif !== null) {
            // Jika mencoba mengubah status saat dihuni, tolak.
            if ($request->input('status') !== null && $request->input('status') !== 'terisi') {
                return back()
                    ->withInput()
                    ->with(
                        'error',
                        'Kamar '.$room->nomor_kamar.' sedang diisi oleh '.$penghuniAktif->nama
                        .'. Status kamar tidak dapat diubah sebelum penghuni keluar kos.'
                    );
            }

            $validated = $request->validate([
                'harga' => [
                    'required',
                    'numeric',
                    'min:0',
                ],
            ]);

            $hargaLama = (float) $room->harga;
            $hargaBaru = (float) $validated['harga'];

            DB::transaction(function () use ($room, $hargaLama, $hargaBaru, $penghuniAktif) {
                $room->update(['harga' => $hargaBaru]);

                // Harga tidak berubah, tidak perlu sinkronkan tagihan atau notifikasi.
                if (abs($hargaBaru - $hargaLama) <= 0.009) {
                    return;
                }

                $bulanKenaikan = now()->format('Y-m');

                // Sinkronkan tagihan yang belum lunas mulai dari bulan kenaikan.
                $tagihans = Tagihan::where('penghuni_id', $penghuniAktif->id)
                    ->where('bulan', '>=', $bulanKenaikan)
                    ->get();

                foreach ($tagihans as $tagihan) {
                    // Cek apakah tagihan bulan ini sudah lunas.
                    $sudahDibayar = (float) Pembayaran::where('penghuni_id', $penghuniAktif->id)
                        ->where('bulan', $tagihan->bulan)
                        ->where('status', 'lunas')
                        ->sum('jumlah');

                    if (Nominal::lunas((float) $tagihan->jumlah, $sudahDibayar)) {
                        // Sudah lunas, jangan ubah.
                        continue;
                    }

                    // Belum lunas dan dari bulan kenaikan ke depan -> update ke harga baru.
                    $tagihan->update(['jumlah' => $hargaBaru]);
                }

                // Buat notifikasi ke penghuni aktif.
                $bulanLabel = Carbon::parse($bulanKenaikan.'-01')->locale('id')->translatedFormat('F Y');

                NotifikasiPenghuni::create([
                    'penghuni_id' => $penghuniAktif->id,
                    'judul' => 'Perubahan Harga Sewa Kamar',
                    'pesan' => 'Harga sewa kamar '.$room->nomor_kamar.' telah diubah dari '
                        .number_format($hargaLama, 0, ',', '.')
                        .' menjadi '.number_format($hargaBaru, 0, ',', '.')
                        .' mulai periode '.$bulanLabel.'. Periode yang sudah dibayar tidak berubah.',
                    'jumlah' => $hargaBaru,
                    'periode' => $bulanKenaikan,
                    'admin_id' => auth()->id(),
                ]);
            });

            return redirect()
                ->route('admin.kamar.index')
                ->with(
                    'success',
                    'Data kamar berhasil diperbarui!'
                );
        }

        // Kamar kosong: semua field boleh diubah.
        // Validasi input
        $validated = $request->validate([
            'nomor_kamar' => [
                'required',
                'string',
                'max:50',
                Rule::unique(
                    'rooms',
                    'nomor_kamar'
                )->ignore($room->id),
            ],

            'harga' => [
                'required',
                'numeric',
                'min:0',
            ],

            'status' => [
                'required',
                Rule::in([
                    'kosong',
                    'terisi',
                    'maintenance',
                ]),
            ],

            'fasilitas' => [
                'nullable',
                'string',
            ],
        ]);

        // Format fasilitas
        $validated['fasilitas'] = $this->formatFasilitas(
            $validated['fasilitas'] ?? ''
        );

        // Update kamar
        $room->update($validated);

        return redirect()
            ->route('admin.kamar.index')
            ->with(
                'success',
                'Data kamar berhasil diperbarui!'
            );
    }

    // =====================================
    // MENGHAPUS KAMAR
    // =====================================
    public function destroy(Room $room): RedirectResponse
    {
        // Cegah hapus kamar yang masih dihuni atau berstatus terisi.
        if ($room->penghuniAktif()->exists() || $room->status === 'terisi') {
            return redirect()
                ->route('admin.kamar.index')
                ->with(
                    'error',
                    'Kamar yang sedang terisi tidak dapat dihapus!'
                );
        }

        // Hapus data kamar
        $room->delete();

        return redirect()
            ->route('admin.kamar.index')
            ->with(
                'success',
                'Kamar berhasil dihapus!'
            );
    }

    // =====================================
    // FORMAT FASILITAS KAMAR
    // =====================================
    /**
     * @return array<int, string>
     */
    private function formatFasilitas(string $fasilitas): array
    {
        // Contoh: WiFi, AC, Kasur
        // Menjadi array fasilitas

        return array_values(
            array_filter(
                array_map(
                    'trim',
                    explode(',', $fasilitas)
                ),
                fn ($item) => $item !== ''
            )
        );
    }
}
