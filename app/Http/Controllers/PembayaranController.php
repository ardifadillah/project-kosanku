<?php

namespace App\Http\Controllers;

use App\Models\KonfirmasiPembayaran;
use App\Models\NotifikasiPenghuni;
use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\RekeningAdmin;
use App\Models\Tagihan;
use App\Models\TagihanPengingat;
use App\Models\User;
use App\Services\PembayaranService;
use App\Services\TagihanService;
use App\Support\Nominal;
use App\Support\StatusTempo;
use App\Support\TransaksiPembayaran;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function __construct(
        private TagihanService $tagihanService,
        private PembayaranService $pembayaranService
    ) {}

    // ==========================================
    // HALAMAN DAFTAR PEMBAYARAN
    // ==========================================
    public function index(Request $request): View
    {
        /** @var Collection<int, Penghuni> $penghunis */
        $penghunis = Penghuni::with('room')
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        // Mengambil semua pembayaran yang sudah lunas.
        $semuaPembayaran = Pembayaran::whereIn(
            'penghuni_id',
            $penghunis->pluck('id')
        )
            ->where('status', 'lunas')
            ->get()
            ->groupBy('penghuni_id');

        // Nominal tagihan snapshot per penghuni.
        /** @var Collection<int, Collection<string, float>> $tagihanPerPenghuni */
        $tagihanPerPenghuni = Tagihan::whereIn('penghuni_id', $penghunis->pluck('id'))
            ->get()
            ->groupBy('penghuni_id')
            ->map(fn (Collection $items): Collection => $items->pluck('jumlah', 'bulan'));

        $ringkasanPenghuni = [];

        foreach ($penghunis as $penghuniModel) {
            // Memastikan riwayat berisi kumpulan model Pembayaran.
            /** @var Collection<int, Pembayaran>|null $riwayatRaw */
            $riwayatRaw = $semuaPembayaran->get(
                $penghuniModel->id,
                null
            );

            /** @var Collection<int, Pembayaran> $riwayat */
            $riwayat = $riwayatRaw ?? collect();

            $ringkasan = $this->tagihanService->ringkasan(
                $penghuniModel,
                $riwayat,
                $tagihanPerPenghuni->get($penghuniModel->id, collect())
            );

            // Label "lama nunggak" hanya relevan bila masih ada tunggakan.
            if (($ringkasan['jumlah_tunggakan'] ?? 0) > Nominal::TOLERANSI) {
                $ringkasan['status_tempo'] = StatusTempo::label(
                    $ringkasan['jatuh_tempo'] ?? null
                );
            }

            $ringkasanPenghuni[$penghuniModel->id] = $ringkasan;
        }

        // Pengingat terakhir (24 jam) agar tombol WhatsApp tidak diklik ulang.
        /** @var Collection<int, TagihanPengingat> $pengingatTerakhir */
        $pengingatTerakhir = TagihanPengingat::whereIn(
            'penghuni_id',
            $penghunis->pluck('id')
        )
            ->where('waktu_kirim', '>=', now()->subDay())
            ->latest('waktu_kirim')
            ->get()
            ->unique('penghuni_id')
            ->keyBy('penghuni_id');

        // Mengelompokkan alokasi bulanan menjadi satu transaksi.

        // Mengambil seluruh data pembayaran sebagai model Pembayaran.
        /** @var Collection<int, Pembayaran> $daftarPembayaran */
        $daftarPembayaran = Pembayaran::query()
            ->with('penghuni.room')
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->get();

        // Mengelompokkan alokasi bulanan menjadi satu transaksi.
        $transaksi = Pembayaran::kelompokkanTransaksi(
            $daftarPembayaran
        );

        // Bukti transfer untuk modal koreksi (satu query untuk semua transaksi).
        $kodeTransaksi = $transaksi
            ->pluck('kode_transaksi')
            ->filter()
            ->unique()
            ->values();

        $konfirmasiPerTransaksi = KonfirmasiPembayaran::whereIn(
            'kode_transaksi',
            $kodeTransaksi
        )
            ->get()
            ->keyBy('kode_transaksi');

        // Filter riwayat pembayaran (tetap memakai route yang sama).
        $cari = trim((string) $request->query('q', ''));
        $tahun = trim((string) $request->query('tahun', ''));
        $metode = trim((string) $request->query('metode', ''));

        $tahunTersedia = $daftarPembayaran
            ->map(fn (Pembayaran $pembayaran): ?string => $pembayaran->bulan
                ? substr($pembayaran->bulan, 0, 4)
                : $pembayaran->tanggal_bayar?->format('Y'))
            ->filter()
            ->unique()
            ->sortDesc()
            ->values();

        $transaksi = $transaksi
            ->when($cari !== '', fn (Collection $items): Collection => $items->filter(
                fn (TransaksiPembayaran $item): bool => mb_stripos(
                    $item->penghuni?->nama ?? '',
                    $cari
                ) !== false || mb_stripos(
                    $item->kode_transaksi ?? '',
                    $cari
                ) !== false
            ))
            ->when($tahun !== '', fn (Collection $items): Collection => $items->filter(
                fn (TransaksiPembayaran $item): bool => $item->rincian->contains(
                    fn (Pembayaran $baris): bool => str_starts_with(
                        (string) $baris->bulan,
                        $tahun.'-'
                    )
                )
            ))
            ->when($metode !== '', fn (Collection $items): Collection => $items->filter(
                fn (TransaksiPembayaran $item): bool => $item->metode === $metode
            ))
            ->values();

        $totalTransaksiTampil = $transaksi->count();
        $totalNominalTampil = $transaksi->reduce(
            fn (float $total, TransaksiPembayaran $item): float => $total + $item->total_dihitung,
            0.0
        );

        // Pagination transaksi.
        $perHalaman = 10;
        $halaman = Paginator::resolveCurrentPage();

        $pembayarans = (new LengthAwarePaginator(
            $transaksi->forPage($halaman, $perHalaman)->values(),
            $transaksi->count(),
            $perHalaman,
            $halaman,
            ['path' => Paginator::resolveCurrentPath()]
        ))->withQueryString();

        // Menghitung jumlah transaksi lunas yang unik.
        $transaksiLunas = Pembayaran::where('status', 'lunas')
            ->get();

        $totalLunas = $transaksiLunas
            ->pluck('kode_transaksi')
            ->filter()
            ->unique()
            ->count();

        $totalLunas += $transaksiLunas
            ->whereNull('kode_transaksi')
            ->count();

        // Menghitung total uang masuk.
        $totalPemasukan = Pembayaran::where('status', 'lunas')
            ->sum('jumlah');

        // Menghitung jumlah penghuni yang memiliki tunggakan.
        $totalBelumLunas = collect($ringkasanPenghuni)
            ->filter(fn (array $item): bool => $item['jumlah_tunggakan'] > Nominal::TOLERANSI)
            ->count();

        // Konfirmasi transfer dari penghuni yang menunggu persetujuan admin.
        $konfirmasiMenunggu = KonfirmasiPembayaran::with([
            'penghuni.room',
            'rekeningAdmin',
        ])
            ->where('status', 'menunggu')
            ->latest()
            ->get();

        $rekeningAdmins = RekeningAdmin::orderBy('nama_bank')->get();

        return view('admin.pembayaran.index', compact(
            'penghunis',
            'ringkasanPenghuni',
            'pengingatTerakhir',
            'konfirmasiPerTransaksi',
            'pembayarans',
            'totalLunas',
            'totalPemasukan',
            'totalBelumLunas',
            'konfirmasiMenunggu',
            'rekeningAdmins',
            'tahunTersedia',
            'totalTransaksiTampil',
            'totalNominalTampil'
        ));
    }

    // ==========================================
    // MENAMBAHKAN PEMBAYARAN
    // ==========================================
    public function store(Request $request): RedirectResponse
    {
        /** @var array{penghuni_id: int, jumlah: float|int|string, tanggal_bayar: string, catatan?: string|null} $data */
        $data = $this->validasi($request);

        /** @var Penghuni $penghuni */
        $penghuni = Penghuni::with('room')
            ->findOrFail($data['penghuni_id']);

        $this->pembayaranService->catat(
            $penghuni,
            (float) $data['jumlah'],
            $data['tanggal_bayar'],
            $data['catatan'] ?? null
        );

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Pembayaran berhasil disimpan dan dialokasikan.');
    }

    // ==========================================
    // MEMPERBARUI PEMBAYARAN
    // ==========================================
    public function update(
        Request $request,
        Pembayaran $pembayaran
    ): RedirectResponse {

        /** @var array{penghuni_id: int, jumlah: float|int|string, tanggal_bayar: string, catatan?: string|null} $data */
        $data = $this->validasi($request);

        DB::transaction(function () use ($data, $pembayaran) {

            // Sumber pembayaran dipertahankan saat transaksi diperbarui.
            $metode = $pembayaran->metode ?: 'manual';

            if ($pembayaran->kode_transaksi) {

                Pembayaran::where(
                    'kode_transaksi',
                    $pembayaran->kode_transaksi
                )->delete();

            } else {

                $pembayaran->delete();
            }

            /** @var Penghuni $penghuni */
            $penghuni = Penghuni::with('room')
                ->findOrFail($data['penghuni_id']);

            $this->pembayaranService->catat(
                $penghuni,
                (float) $data['jumlah'],
                $data['tanggal_bayar'],
                $data['catatan'] ?? null,
                null,
                $metode
            );
        });

        return redirect()
            ->route('admin.pembayaran.index')
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    // ==========================================
    // MEMBATALKAN PEMBAYARAN (VOID, BUKAN HAPUS)
    // ==========================================
    public function void(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($pembayaran->status === 'batal') {
            return redirect()
                ->route('admin.pembayaran.index', ['tab' => 'riwayat'])
                ->with('error', 'Transaksi ini sudah dibatalkan sebelumnya.');
        }

        $admin = $request->user();

        abort_unless($admin instanceof User, 403);

        $alasan = trim((string) ($data['alasan'] ?? ''));
        $keterangan = 'Dibatalkan oleh '.$admin->name
            .($alasan !== '' ? ' · '.$alasan : '');

        DB::transaction(function () use (
            $pembayaran,
            $admin,
            $alasan,
            $keterangan
        ): void {
            $query = $pembayaran->kode_transaksi
                ? Pembayaran::where('kode_transaksi', $pembayaran->kode_transaksi)
                : Pembayaran::where('id', $pembayaran->id);

            $total = (float) $query->sum('jumlah');
            $periode = (string) $query->min('bulan');

            $query->update([
                'status' => 'batal',
                'voided_at' => now(),
                'voided_by' => $admin->id,
                'void_keterangan' => $keterangan,
            ]);

            $labelPeriode = $periode !== ''
                ? Carbon::parse($periode.'-01')->translatedFormat('F Y')
                : '-';

            NotifikasiPenghuni::create([
                'penghuni_id' => $pembayaran->penghuni_id,
                'pembayaran_id' => $pembayaran->id,
                'admin_id' => $admin->id,
                'judul' => 'Pembayaran dibatalkan',
                'pesan' => 'Pembayaran sebesar Rp '.number_format($total, 0, ',', '.')
                    .' untuk periode '.$labelPeriode
                    .' dibatalkan oleh '.$admin->name
                    .($alasan !== '' ? '. Alasan: '.$alasan : '.'),
                'jumlah' => $total,
                'kode_transaksi' => $pembayaran->kode_transaksi,
                'periode' => $periode !== '' ? $periode : null,
            ]);
        });

        return redirect()
            ->route('admin.pembayaran.index', ['tab' => 'riwayat'])
            ->with('success', 'Transaksi berhasil dibatalkan. Data tetap tersimpan untuk audit dan tidak dihitung sebagai pemasukan.');
    }

    // ==========================================
    // KOREKSI NOMINAL PEMBAYARAN
    // ==========================================
    public function koreksi(Request $request, Pembayaran $pembayaran): RedirectResponse
    {
        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'min:1', 'max:9999999999.99'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        if ($pembayaran->status === 'batal') {
            return redirect()
                ->route('admin.pembayaran.index', ['tab' => 'riwayat'])
                ->with('error', 'Transaksi yang sudah dibatalkan tidak bisa dikoreksi.');
        }

        $admin = $request->user();

        abort_unless($admin instanceof User, 403);

        $baru = (float) $data['nominal'];
        $query = $pembayaran->kode_transaksi
            ? Pembayaran::where('kode_transaksi', $pembayaran->kode_transaksi)
            : Pembayaran::where('id', $pembayaran->id);

        $lama = (float) $query->sum('jumlah');

        if (Nominal::sama($lama, $baru)) {
            return redirect()
                ->route('admin.pembayaran.index', ['tab' => 'riwayat'])
                ->with('error', 'Nominal baru sama dengan nominal yang tersimpan.');
        }

        $catatan = trim(implode(' · ', array_filter([
            $pembayaran->catatan,
            'Nominal dikoreksi dari Rp '.number_format($lama, 0, ',', '.')
                .' menjadi Rp '.number_format($baru, 0, ',', '.')
                .' oleh '.$admin->name,
            $data['catatan'] ?? null,
        ])));

        try {
            DB::transaction(function () use (
                $pembayaran,
                $baru,
                $catatan,
                $data
            ) {
                $this->pembayaranService->koreksi(
                    $pembayaran,
                    $baru,
                    $pembayaran->tanggal_bayar?->format('Y-m-d')
                        ?? now()->toDateString(),
                    $catatan
                );

                if ($pembayaran->kode_transaksi) {
                    KonfirmasiPembayaran::where(
                        'kode_transaksi',
                        $pembayaran->kode_transaksi
                    )->update([
                        'nominal' => $baru,
                        'catatan_admin' => $data['catatan'] ?? null,
                    ]);
                }
            });
        } catch (ValidationException $exception) {
            return redirect()
                ->route('admin.pembayaran.index', ['tab' => 'riwayat'])
                ->with('error', collect($exception->errors())->flatten()->first());
        }

        return redirect()
            ->route('admin.pembayaran.index', ['tab' => 'riwayat'])
            ->with('success', 'Nominal pembayaran berhasil dikoreksi. Alokasi tagihan diperbarui.');
    }

    // ==========================================
    // VALIDASI INPUT PEMBAYARAN
    // ==========================================
    /**
     * @return array{penghuni_id: int, jumlah: float|int|string, tanggal_bayar: string, catatan?: string|null}
     */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'penghuni_id' => 'required|exists:penghunis,id',
            'jumlah' => 'required|numeric|min:1|max:9999999999.99',
            'tanggal_bayar' => 'required|date|before_or_equal:today',
            'catatan' => 'nullable|string|max:1000',
        ]);
    }
}
