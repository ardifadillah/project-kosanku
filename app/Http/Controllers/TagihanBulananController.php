<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Models\TagihanPengingat;
use App\Services\TagihanBulananService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class TagihanBulananController extends Controller
{
    public function __construct(
        private TagihanBulananService $tagihanBulananService
    ) {}

    /**
     * Daftar tagihan bulanan beserta status pembayarannya.
     */
    public function index(Request $request): View
    {
        $bulan = $this->bulan($request);

        $tagihan = $this->tagihanBulanan($bulan);

        $totalTagihan = (float) $tagihan->sum('jumlah');
        $totalDibayar = (float) $tagihan->sum('dibayar');
        $totalSisa = (float) $tagihan->sum('sisa');

        $totalBelumLunas = $tagihan
            ->filter(fn (array $item): bool => $item['sisa'] > 0.009)
            ->count();

        $penghuniAktif = Penghuni::where('status', 'aktif')->count();
        $belumDibuat = max(0, $penghuniAktif - $tagihan->count());

        return view('admin.tagihan.index', [
            'bulan' => $bulan,
            'labelBulan' => Carbon::createFromFormat('Y-m-d', $bulan.'-01')
                ->translatedFormat('F Y'),
            'tagihan' => $tagihan,
            'totalTagihan' => $totalTagihan,
            'totalDibayar' => $totalDibayar,
            'totalSisa' => $totalSisa,
            'totalBelumLunas' => $totalBelumLunas,
            'belumDibuat' => $belumDibuat,
        ]);
    }

    /**
     * Buat tagihan bulanan massal untuk seluruh penghuni aktif.
     */
    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bulan' => ['required', 'date_format:Y-m'],
        ]);

        $hasil = $this->tagihanBulananService->buat(
            $data['bulan'],
            $request->user()?->id
        );

        $pesan = $hasil['dibuat'].' tagihan berhasil dibuat.';

        if ($hasil['dilewati'] > 0) {
            $pesan .= ' '.$hasil['dilewati'].' dilewati karena sudah ada.';
        }

        if ($hasil['tanpa_harga'] > 0) {
            $pesan .= ' '.$hasil['tanpa_harga'].' dilewati karena harga kamar kosong.';
        }

        return redirect()
            ->route('admin.tagihan.index', ['bulan' => $data['bulan']])
            ->with('success', $pesan);
    }

    /**
     * Daftar pengingat untuk tagihan yang belum lunas.
     */
    public function pengingat(Request $request): View
    {
        $bulan = $this->bulan($request);

        $tagihan = $this->tagihanBulanan($bulan)
            ->filter(fn (array $item): bool => $item['sisa'] > 0.009
                && $item['tagihan']->penghuni?->status === 'aktif')
            ->values();

        // Penanda agar tombol tidak diklik ulang dalam 24 jam.
        /** @var Collection<int, TagihanPengingat> $pengingat */
        $pengingat = TagihanPengingat::whereIn(
            'tagihan_id',
            $tagihan->pluck('tagihan')->pluck('id')
        )
            ->where('waktu_kirim', '>=', now()->subDay())
            ->latest('waktu_kirim')
            ->get()
            ->unique('tagihan_id')
            ->keyBy('tagihan_id');

        $tagihan = $tagihan->map(function (array $item) use ($pengingat): array {
            $item['diingatkan_pada'] = $pengingat
                ->get($item['tagihan']->id)
                ?->waktu_kirim;

            return $item;
        });

        return view('admin.tagihan.pengingat', [
            'bulan' => $bulan,
            'labelBulan' => Carbon::createFromFormat('Y-m-d', $bulan.'-01')
                ->translatedFormat('F Y'),
            'tagihan' => $tagihan,
        ]);
    }

    /**
     * @return Collection<int, array{
     *     tagihan: Tagihan,
     *     jumlah: float,
     *     dibayar: float,
     *     sisa: float,
     *     status: string,
     *     status_badge: string
     * }>
     */
    private function tagihanBulanan(string $bulan): Collection
    {
        $daftar = Tagihan::with(['penghuni.room'])
            ->where('bulan', $bulan)
            ->get()
            ->sortBy(fn (Tagihan $item): string => sprintf(
                '%s-%s',
                $item->jatuh_tempo?->format('Y-m-d') ?? '',
                $item->penghuni?->nama ?? ''
            ))
            ->values();

        /** @var Collection<int, float> $dibayarPerPenghuni */
        $dibayarPerPenghuni = Pembayaran::where('status', 'lunas')
            ->where('bulan', $bulan)
            ->whereIn('penghuni_id', $daftar->pluck('penghuni_id'))
            ->get()
            ->groupBy('penghuni_id')
            ->map(fn (Collection $items): float => (float) $items->sum('jumlah'));

        return $daftar->map(function (Tagihan $item) use ($dibayarPerPenghuni): array {
            $jumlah = (float) $item->jumlah;
            $dibayar = (float) ($dibayarPerPenghuni->get($item->penghuni_id) ?? 0);
            $sisa = max(0, $jumlah - $dibayar);
            $status = $this->tagihanBulananService->status($jumlah, $dibayar);

            return [
                'tagihan' => $item,
                'jumlah' => $jumlah,
                'dibayar' => min($dibayar, $jumlah),
                'sisa' => $sisa,
                'status' => $status,
                'status_badge' => match ($status) {
                    'Lunas' => 'badge-success',
                    'Sebagian' => 'badge-warning',
                    default => 'badge-secondary',
                },
            ];
        });
    }

    private function bulan(Request $request): string
    {
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1
            ? $bulan
            : now()->format('Y-m');
    }
}
