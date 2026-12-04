<?php

namespace App\Http\Controllers;

use App\Models\Informasi;
use App\Models\KonfirmasiPembayaran;
use App\Models\NotifikasiPenghuni;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\RekeningAdmin;
use App\Models\Tagihan;
use App\Models\User;
use App\Services\TagihanService;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class PenghuniAreaController extends Controller
{
    public function __construct(
        private TagihanService $tagihanService
    ) {}

    // ==========================================
    // DASHBOARD PENGHUNI
    // ==========================================
    public function dashboard(Request $request): View
    {
        $penghuni = $this->penghuni($request);
        $ringkasan = $this->ringkasan($penghuni);

        $semuaPembayaran = $this->pembayaranQuery($penghuni)->get();

        $pembayarans = $semuaPembayaran->take(5);

        $informasis = Informasi::query()
            ->terbit()
            ->latest('published_at')
            ->latest('id')
            ->limit(3)
            ->get();

        $konfirmasiPembayarans = KonfirmasiPembayaran::where('penghuni_id', $penghuni->id)
            ->whereNull('ditutup_pada')
            ->latest()
            ->limit(5)
            ->get();

        $notifikasis = NotifikasiPenghuni::where('penghuni_id', $penghuni->id)
            ->whereNull('dibaca_pada')
            ->latest()
            ->limit(5)
            ->get();

        return view('penghuni.dashboard', [
            'penghuni' => $penghuni,
            'ringkasan' => $ringkasan,
            'pembayarans' => $pembayarans,
            'informasis' => $informasis,
            'konfirmasiPembayarans' => $konfirmasiPembayarans,
            'notifikasis' => $notifikasis,
            'totalDibayar' => $semuaPembayaran->reduce(
                fn (float $total, Pembayaran $pembayaran): float => $total + (float) $pembayaran->jumlah,
                0.0
            ),
            'totalTransaksi' => $this->hitungTransaksi($semuaPembayaran),
            'grafikPembayaran' => $this->grafikPembayaran($semuaPembayaran),
            'grafikTagihan' => $this->grafikTagihan($ringkasan, $semuaPembayaran),
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai dibaca lalu kembali ke dashboard.
     */
    public function bacaNotifikasi(
        Request $request,
        NotifikasiPenghuni $notifikasi
    ): RedirectResponse {
        $penghuni = $this->penghuni($request);

        abort_unless($notifikasi->penghuni_id === $penghuni->id, 403);

        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->update(['dibaca_pada' => now()]);
        }

        return redirect()->route('penghuni.dashboard');
    }

    /**
     * Tutup alert status konfirmasi transfer agar tidak muncul lagi setelah
     * berpindah menu atau login ulang.
     */
    public function tutupNotifikasiKonfirmasi(
        Request $request,
        KonfirmasiPembayaran $konfirmasi
    ): RedirectResponse {
        $penghuni = $this->penghuni($request);

        abort_unless($konfirmasi->penghuni_id === $penghuni->id, 403);

        if ($konfirmasi->ditutup_pada === null) {
            $konfirmasi->update(['ditutup_pada' => now()]);
        }

        return redirect()->route('penghuni.dashboard');
    }

    // ==========================================
    // DATA GRAFIK DASHBOARD PENGHUNI
    // ==========================================
    /**
     * @param  Collection<int, Pembayaran>  $pembayaran
     * @return Collection<int, array{label: string, value: float, display: string}>
     */
    private function grafikPembayaran(Collection $pembayaran): Collection
    {
        /** @var Collection<string, Collection<int, Pembayaran>> $perBulan */
        $perBulan = $pembayaran->groupBy('bulan');

        return collect(range(5, 0))
            ->map(function (int $mundur) use ($perBulan) {
                $bulan = now()->startOfMonth()->subMonths($mundur);
                $riwayatBulan = $perBulan->get($bulan->format('Y-m')) ?? collect();

                $total = $riwayatBulan->reduce(
                    fn (float $total, Pembayaran $pembayaran): float => $total + (float) $pembayaran->jumlah,
                    0.0
                );

                $bulan->locale('id');

                return [
                    'label' => $bulan->translatedFormat('M'),
                    'value' => $total,
                    'display' => Rupiah::singkat($total),
                ];
            })
            ->values();
    }

    /**
     * @param  array{harga: float, jatuh_tempo: Carbon|null, jumlah_tunggakan: float, status: string}  $ringkasan
     * @param  Collection<int, Pembayaran>  $pembayaran
     * @return array<int, array{label: string, value: float, display: string, color: string}>
     */
    private function grafikTagihan(array $ringkasan, Collection $pembayaran): array
    {
        $sudahDibayar = $pembayaran->reduce(
            fn (float $total, Pembayaran $pembayaran): float => $total + (float) $pembayaran->jumlah,
            0.0
        );
        $tunggakan = $ringkasan['jumlah_tunggakan'];

        return [
            [
                'label' => 'Sudah dibayar',
                'value' => $sudahDibayar,
                'display' => Rupiah::singkat($sudahDibayar),
                'color' => 'var(--accent)',
            ],
            [
                'label' => 'Tunggakan',
                'value' => $tunggakan,
                'display' => Rupiah::singkat($tunggakan),
                'color' => '#f0b429',
            ],
        ];
    }

    // ==========================================
    // INFORMASI KAMAR
    // ==========================================
    public function kamar(Request $request): View
    {
        $penghuni = $this->penghuni($request);

        return view('penghuni.kamar', [
            'penghuni' => $penghuni,
            'ringkasan' => $this->ringkasan($penghuni),
        ]);
    }

    // ==========================================
    // RIWAYAT PEMBAYARAN PENGHUNI
    // ==========================================
    public function pembayaran(Request $request): View
    {
        $penghuni = $this->penghuni($request);

        // Mengambil semua pembayaran milik penghuni yang login.
        $semuaPembayaran = $this->pembayaranQuery($penghuni)->get();

        // Menghitung ringkasan tagihan.
        $ringkasan = $this->ringkasan($penghuni, $semuaPembayaran);

        // Menggabungkan alokasi pembayaran menjadi satu transaksi.
        $transaksi = Pembayaran::kelompokkanTransaksi(
            $semuaPembayaran
        );

        // Menghitung total transaksi.
        $totalTransaksi = $transaksi->count();

        // Pagination berdasarkan transaksi.
        $perHalaman = 10;
        $halaman = Paginator::resolveCurrentPage();

        $pembayarans = new LengthAwarePaginator(
            $transaksi->forPage($halaman, $perHalaman)->values(),
            $totalTransaksi,
            $perHalaman,
            $halaman,
            [
                'path' => Paginator::resolveCurrentPath(),
            ]
        );

        $pembayarans->withQueryString();

        // Bukti transfer yang disetujui admin, dipetakan per kode transaksi
        // agar bisa ditautkan dari riwayat pembayaran.
        $buktiTransfer = KonfirmasiPembayaran::query()
            ->where('penghuni_id', $penghuni->id)
            ->where('status', 'disetujui')
            ->whereIn('kode_transaksi', $pembayarans->pluck('kode_transaksi')->filter()->values())
            ->get()
            ->keyBy('kode_transaksi');

        return view('penghuni.pembayaran', [
            'penghuni' => $penghuni,
            'ringkasan' => $ringkasan,
            'pembayarans' => $pembayarans,
            'buktiTransfer' => $buktiTransfer,
            'totalDibayar' => $semuaPembayaran->reduce(
                fn (float $total, Pembayaran $pembayaran): float => $total + (float) $pembayaran->jumlah,
                0.0
            ),
            'totalTransaksi' => $totalTransaksi,
        ]);
    }

    // ==========================================
    // PEMBAYARAN ONLINE (UPLOAD BUKTI TRANSFER)
    // ==========================================
    public function pembayaranOnline(Request $request): View
    {
        $penghuni = $this->penghuni($request);

        $semuaPembayaran = $this->pembayaranQuery($penghuni)->get();

        $ringkasan = $this->ringkasan($penghuni, $semuaPembayaran);

        $rekeningAdmins = RekeningAdmin::where('is_active', true)
            ->orderBy('nama_bank')
            ->get();

        $konfirmasiPembayarans = KonfirmasiPembayaran::with('rekeningAdmin')
            ->where('penghuni_id', $penghuni->id)
            ->latest()
            ->limit(10)
            ->get();

        return view('penghuni.pembayaran-online', [
            'penghuni' => $penghuni,
            'ringkasan' => $ringkasan,
            'rekeningAdmins' => $rekeningAdmins,
            'konfirmasiPembayarans' => $konfirmasiPembayarans,
        ]);
    }

    // ==========================================
    // DATA PENGHUNI
    // ==========================================
    public function data(Request $request): View
    {
        $penghuni = $this->penghuni($request);

        return view('penghuni.data', [
            'penghuni' => $penghuni,
            'ringkasan' => $this->ringkasan($penghuni),
        ]);
    }

    // ==========================================
    // DAFTAR INFORMASI
    // ==========================================
    public function informasi(Request $request): View
    {
        $penghuni = $this->penghuni($request);

        return view('penghuni.informasi.index', [
            'penghuni' => $penghuni,
            'ringkasan' => $this->ringkasan($penghuni),
            'informasis' => Informasi::query()
                ->terbit()
                ->latest('published_at')
                ->latest('id')
                ->paginate(8),
        ]);
    }

    // ==========================================
    // DETAIL INFORMASI
    // ==========================================
    public function detailInformasi(
        Request $request,
        Informasi $informasi
    ): View {
        $penghuni = $this->penghuni($request);

        abort_unless(
            $informasi->is_published
            && (
                ! $informasi->published_at
                || $informasi->published_at->lte(now())
            ),
            404
        );

        return view('penghuni.informasi.show', [
            'penghuni' => $penghuni,
            'ringkasan' => $this->ringkasan($penghuni),
            'informasi' => $informasi,
        ]);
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

        $penghuni = Penghuni::with(['room', 'user'])
            ->where('user_id', $user->id)
            ->first();

        abort_if(
            ! $penghuni,
            404,
            'Akun penghuni belum terhubung dengan data penghuni. Silakan hubungi admin.'
        );

        return $penghuni;
    }

    // ==========================================
    // RINGKASAN TAGIHAN
    // ==========================================
    /**
     * @param  Collection<int, Pembayaran>|null  $riwayat
     * @return array{harga: float, jatuh_tempo: Carbon|null, jumlah_tunggakan: float, status: string}
     */
    private function ringkasan(
        Penghuni $penghuni,
        ?Collection $riwayat = null
    ): array {
        return $this->tagihanService->ringkasan(
            $penghuni,
            $riwayat ?? $this->pembayaranQuery($penghuni)->get(),
            Tagihan::where('penghuni_id', $penghuni->id)->pluck('jumlah', 'bulan')
        );
    }

    // ==========================================
    // QUERY PEMBAYARAN
    // ==========================================
    /**
     * @return Builder<Pembayaran>
     */
    private function pembayaranQuery(Penghuni $penghuni): Builder
    {
        return Pembayaran::query()
            ->where('penghuni_id', $penghuni->id)
            ->where('status', 'lunas')
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id');
    }

    // ==========================================
    // MENGHITUNG TRANSAKSI UNIK
    // ==========================================
    /**
     * @param  Collection<int, Pembayaran>  $pembayarans
     */
    private function hitungTransaksi(Collection $pembayarans): int
    {
        return $pembayarans
            ->pluck('kode_transaksi')
            ->filter()
            ->unique()
            ->count()
            + $pembayarans->whereNull('kode_transaksi')->count();
    }
}
