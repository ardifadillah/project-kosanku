<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use App\Models\KonfirmasiPembayaran;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Room;
use App\Models\Tagihan;
use App\Models\TagihanPengingat;
use App\Services\TagihanService;
use App\Support\Nominal;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(TagihanService $tagihanService): View
    {
        // ==========================================
        // STATISTIK KAMAR
        // ==========================================

        // Satu query agregat untuk seluruh status (dulu 4 query terpisah).
        $statusKamar = Room::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $angka = fn (mixed $nilai): int => is_numeric($nilai) ? (int) $nilai : 0;

        $totalKamar = $angka($statusKamar->sum());
        $kamarTerisi = $angka($statusKamar->get('terisi'));
        $kamarKosong = $angka($statusKamar->get('kosong'));
        $maintenance = $angka($statusKamar->get('maintenance'));

        // ==========================================
        // DATA PENGHUNI
        // ==========================================

        /** @var \Illuminate\Database\Eloquent\Collection<int, Penghuni> $penghunis */
        $penghunis = Penghuni::with('room')
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        /** @var Collection<int, Collection<int, TagihanPengingat>> $pengingatTerakhir */
        $pengingatTerakhir = TagihanPengingat::whereIn('penghuni_id', $penghunis->pluck('id'))
            ->orderByDesc('waktu_kirim')
            ->get()
            ->groupBy('penghuni_id');

        // ==========================================
        // DATA PEMBAYARAN LUNAS
        // ==========================================

        /** @var Collection<int, Collection<int, Pembayaran>> $pembayaranLunas */
        $pembayaranLunas = Pembayaran::where('status', 'lunas')
            ->get()
            ->groupBy('penghuni_id');

        // Dipakai ulang untuk ringkasan & grafik agar tidak query berulang.
        /** @var Collection<int, Pembayaran> $semuaPembayaranLunas */
        $semuaPembayaranLunas = $pembayaranLunas->flatten();

        // Nominal tagihan snapshot per penghuni (satu query untuk semua).
        /** @var Collection<int, Collection<string, float>> $tagihanPerPenghuni */
        $tagihanPerPenghuni = Tagihan::whereIn('penghuni_id', $penghunis->pluck('id'))
            ->get()
            ->groupBy('penghuni_id')
            ->map(fn (Collection $items): Collection => $items->pluck('jumlah', 'bulan'));

        // ==========================================
        // RINGKASAN TAGIHAN PENGHUNI
        // ==========================================

        $ringkasanPenghuni = $penghunis->mapWithKeys(
            function (Penghuni $penghuni) use (
                $pembayaranLunas,
                $tagihanPerPenghuni,
                $tagihanService
            ) {

                /** @var Collection<int, Pembayaran> $riwayat */
                $riwayat = $pembayaranLunas->get(
                    $penghuni->id,
                    collect()
                );

                return [
                    $penghuni->id => $tagihanService->ringkasan(
                        $penghuni,
                        $riwayat,
                        $tagihanPerPenghuni->get($penghuni->id, collect())
                    ),
                ];
            }
        );

        // ==========================================
        // DAFTAR PENGHUNI MENUNGGAK
        // ==========================================

        $penunggak = $penghunis
            ->map(function (Penghuni $penghuni) use ($ringkasanPenghuni, $pengingatTerakhir) {

                return [
                    'penghuni' => $penghuni,
                    'ringkasan' => $ringkasanPenghuni->get($penghuni->id),
                    'pengingat_terakhir' => $pengingatTerakhir->get($penghuni->id)?->first(),
                ];
            })
            ->filter(function (array $item) {

                return ($item['ringkasan']['jumlah_tunggakan'] ?? 0) > Nominal::TOLERANSI;

            })
            ->sortByDesc(function (array $item) {

                return $item['ringkasan']['jumlah_tunggakan'];

            })
            ->values();

        $belumBayar = $penunggak->count();

        $totalTunggakan = (float) $penunggak->sum(
            fn (array $item): float => (float) ($item['ringkasan']['jumlah_tunggakan'] ?? 0)
        );

        /** @var Collection<int, TagihanPengingat> $riwayatPengingat */
        $riwayatPengingat = TagihanPengingat::with('penghuni.room')
            ->whereIn('penghuni_id', $penunggak->pluck('penghuni.id'))
            ->orderByDesc('waktu_kirim')
            ->limit(10)
            ->get();

        // ==========================================
        // TOTAL PEMASUKAN BULAN INI
        // ==========================================

        $awalBulan = now()->startOfMonth()->toDateString();
        $akhirBulan = now()->endOfMonth()->toDateString();

        $totalPemasukanBulanIni = (float) $semuaPembayaranLunas
            ->filter(function (Pembayaran $pembayaran) use ($awalBulan, $akhirBulan): bool {
                $tanggal = $pembayaran->tanggal_bayar?->toDateString();

                return $tanggal !== null && $tanggal >= $awalBulan && $tanggal <= $akhirBulan;
            })
            ->sum(fn (Pembayaran $pembayaran): float => (float) $pembayaran->jumlah);

        $totalUangMasuk = (float) $semuaPembayaranLunas
            ->sum(fn (Pembayaran $pembayaran): float => (float) $pembayaran->jumlah);

        // ==========================================
        // DATA GRAFIK DASHBOARD
        // ==========================================

        $bulanGrafik = collect(range(5, 0))->map(
            fn (int $mundur) => now()->startOfMonth()->subMonths($mundur)
        );

        $pemasukanPerBulan = $semuaPembayaranLunas
            ->groupBy(fn (Pembayaran $pembayaran): string => $pembayaran->tanggal_bayar?->format('Y-m') ?? '');

        $grafikPemasukan = $bulanGrafik->map(function (Carbon $bulan) use ($pemasukanPerBulan) {
            $nilai = $pemasukanPerBulan->get($bulan->format('Y-m'))?->sum('jumlah') ?? 0;
            $total = is_numeric($nilai) ? (float) $nilai : 0.0;

            $bulan->locale('id');

            return [
                'label' => $bulan->translatedFormat('M'),
                'value' => $total,
                'display' => Rupiah::singkat($total),
            ];
        })->values();

        $pemasukanBulanLalu = (float) ($grafikPemasukan->get(4)['value'] ?? 0);

        $trenPemasukan = $pemasukanBulanLalu > 0
            ? round((((float) $totalPemasukanBulanIni - $pemasukanBulanLalu) / $pemasukanBulanLalu) * 100, 1)
            : null;

        $grafikKamar = [
            [
                'label' => 'Terisi',
                'value' => $kamarTerisi,
                'display' => $kamarTerisi.' kamar',
                'color' => '#2563EB',
            ],
            [
                'label' => 'Kosong',
                'value' => $kamarKosong,
                'display' => $kamarKosong.' kamar',
                'color' => '#94A3B8',
            ],
            [
                'label' => 'Maintenance',
                'value' => $maintenance,
                'display' => $maintenance.' kamar',
                'color' => '#F59E0B',
            ],
        ];

        $persenTerisi = $totalKamar > 0
            ? (int) round(($kamarTerisi / $totalKamar) * 100)
            : 0;

        // ==========================================
        // KONFIRMASI TRANSFER MENUNGGU PERSETUJUAN
        // ==========================================

        $konfirmasiMenunggu = KonfirmasiPembayaran::with([
            'penghuni.room',
            'rekeningAdmin',
        ])
            ->where('status', 'menunggu')
            ->latest()
            ->get();

        $jumlahKonfirmasiMenunggu = $konfirmasiMenunggu->count();

        // ==========================================
        // DATA RINGKAS UNTUK DASHBOARD
        // ==========================================

        $pembayaranTerbaru = Pembayaran::with('penghuni.room')
            ->where('status', 'lunas')
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $penghuniTerbaru = Penghuni::with('room')
            ->latest()
            ->limit(5)
            ->get();

        $informasiTerbaru = Informasi::query()
            ->terbit()
            ->latest('published_at')
            ->latest('id')
            ->limit(3)
            ->get();

        // ==========================================
        // MENAMPILKAN DASHBOARD ADMIN
        // ==========================================

        return view('admin.dashboard', [
            'totalKamar' => $totalKamar,
            'kamarTerisi' => $kamarTerisi,
            'kamarKosong' => $kamarKosong,
            'maintenance' => $maintenance,
            'belumBayar' => $belumBayar,
            'totalTunggakan' => $totalTunggakan,
            'totalPemasukanBulanIni' => $totalPemasukanBulanIni,
            'totalUangMasuk' => $totalUangMasuk,
            'penunggak' => $penunggak->take(5),
            'semuaPenunggak' => $penunggak,
            'riwayatPengingat' => $riwayatPengingat,
            'konfirmasiMenunggu' => $konfirmasiMenunggu->take(5),
            'jumlahKonfirmasiMenunggu' => $jumlahKonfirmasiMenunggu,
            'pembayaranTerbaru' => $pembayaranTerbaru,
            'penghuniTerbaru' => $penghuniTerbaru,
            'informasiTerbaru' => $informasiTerbaru,
            'grafikPemasukan' => $grafikPemasukan,
            'grafikKamar' => $grafikKamar,
            'persenTerisi' => $persenTerisi,
            'trenPemasukan' => $trenPemasukan,
        ]);
    }
}
