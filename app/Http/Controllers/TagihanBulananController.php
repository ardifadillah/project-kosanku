<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Models\TagihanPengingat;
use App\Services\TagihanBulananService;
use App\Support\Nominal;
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
            ->filter(fn (array $item): bool => $item['sisa'] > Nominal::TOLERANSI)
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
            ->filter(fn (array $item): bool => $item['sisa'] > Nominal::TOLERANSI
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
     *     status_badge: string,
     *     terlambat: bool,
     *     hari_telat: int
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

        // "Dibayar" hanya dari pembayaran terverifikasi (status lunas)
        // yang cocok dengan penghuni DAN bulan tagihan yang sama.
        /** @var Collection<string, float> $dibayarPerTagihan */
        $dibayarPerTagihan = Pembayaran::query()
            ->where('status', 'lunas')
            ->where('bulan', $bulan)
            ->whereIn('penghuni_id', $daftar->pluck('penghuni_id'))
            ->get(['penghuni_id', 'bulan', 'jumlah', 'status'])
            ->groupBy(fn (Pembayaran $item): string => $item->penghuni_id.'|'.$item->bulan)
            ->map(fn (Collection $items): float => (float) $items->sum(
                fn (Pembayaran $item): float => (float) $item->jumlah
            ));

        return $daftar->map(function (Tagihan $item) use ($dibayarPerTagihan): array {
            $kunci = $item->penghuni_id.'|'.$item->bulan;
            $dibayar = (float) ($dibayarPerTagihan->get($kunci) ?? 0.0);
            $rincian = $this->tagihanBulananService->rincian($item, $dibayar);

            return [
                'tagihan' => $item,
                ...$rincian,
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
