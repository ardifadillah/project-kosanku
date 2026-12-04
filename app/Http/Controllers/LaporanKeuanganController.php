<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanKeuanganController extends Controller
{
    /**
     * Laporan keuangan bulanan: pemasukan, pengeluaran operasional,
     * dan laba bersih.
     */
    public function index(Request $request): View
    {
        $mode = $this->mode($request);
        $tahun = $mode === 'tahun' ? $this->tahun($request) : null;

        if ($mode === 'tahun') {
            $awal = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
            $akhir = Carbon::createFromDate($tahun, 12, 31)->endOfDay();
            $labelPeriode = 'Tahun '.$tahun;
            $ringkasanBulanan = $this->ringkasanBulanan($tahun ?? now()->year);
        } else {
            $bulan = $this->bulan($request);
            [$awal, $akhir] = $this->rentang($bulan);
            $labelPeriode = $awal->translatedFormat('F Y');
            $ringkasanBulanan = null;
        }

        $pemasukan = $this->totalPemasukan($awal, $akhir);

        // Dipakai form pengeluaran & fallback saat mode tahunan.
        $bulan = $awal->format('Y-m');

        /** @var Collection<int, Pengeluaran> $semuaPengeluaran */
        $semuaPengeluaran = Pengeluaran::with('user')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $pengeluaran = (float) $semuaPengeluaran->sum(fn (Pengeluaran $item): float => (float) $item->jumlah);

        $rincianKategori = $semuaPengeluaran
            ->groupBy('kategori')
            ->map(fn (Collection $items): float => (float) $items->sum(
                fn (Pengeluaran $item): float => (float) $item->jumlah
            ))
            ->sortDesc();

        $daftarPengeluaran = Pengeluaran::with('user')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.laporan.index', [
            'bulan' => $bulan,
            'mode' => $mode,
            'tahun' => $tahun,
            'labelPeriode' => $labelPeriode,
            'labelBulan' => $labelPeriode,
            'ringkasanBulanan' => $ringkasanBulanan,
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'labaBersih' => $pemasukan - $pengeluaran,
            'rincianKategori' => $rincianKategori,
            'daftarPengeluaran' => $daftarPengeluaran,
            'kategori' => Pengeluaran::KATEGORI,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);

        unset($data['periode'], $data['mode'], $data['tahun']);

        $data['user_id'] = $request->user()?->id;

        Pengeluaran::create($data);

        return $this->redirectSetelahSimpan(
            $request,
            'Pengeluaran berhasil dicatat.'
        );
    }

    public function update(Request $request, Pengeluaran $pengeluaran): RedirectResponse
    {
        $data = $this->validasi($request);

        unset($data['periode'], $data['mode'], $data['tahun']);

        $pengeluaran->update($data);

        return $this->redirectSetelahSimpan(
            $request,
            'Pengeluaran berhasil diperbarui.'
        );
    }

    public function destroy(Request $request, Pengeluaran $pengeluaran): RedirectResponse
    {
        $pengeluaran->delete();

        return $this->redirectSetelahSimpan(
            $request,
            'Pengeluaran berhasil dihapus.'
        );
    }

    /**
     * Cetak / unduh laporan keuangan sebagai PDF.
     */
    public function pdf(Request $request): Response
    {
        $mode = $this->mode($request);
        $tahun = $mode === 'tahun' ? $this->tahun($request) : null;

        if ($mode === 'tahun') {
            $awal = Carbon::createFromDate($tahun, 1, 1)->startOfDay();
            $akhir = Carbon::createFromDate($tahun, 12, 31)->endOfDay();
            $labelPeriode = 'Tahun '.$tahun;
            $ringkasanBulanan = $this->ringkasanBulanan($tahun ?? now()->year);
        } else {
            $bulan = $this->bulan($request);
            [$awal, $akhir] = $this->rentang($bulan);
            $labelPeriode = $awal->translatedFormat('F Y');
            $ringkasanBulanan = null;
        }

        $pemasukan = $this->totalPemasukan($awal, $akhir);

        $bulan = $awal->format('Y-m');

        /** @var Collection<int, Pengeluaran> $pengeluaran */
        $pengeluaran = Pengeluaran::with('user')
            ->whereBetween('tanggal', [$awal, $akhir])
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $totalPengeluaran = (float) $pengeluaran->sum(
            fn (Pengeluaran $item): float => (float) $item->jumlah
        );

        $rincianKategori = $pengeluaran
            ->groupBy('kategori')
            ->map(fn (Collection $items): float => (float) $items->sum(
                fn (Pengeluaran $item): float => (float) $item->jumlah
            ))
            ->sortDesc();

        $html = view('exports.laporan-keuangan-pdf', [
            'labelBulan' => $labelPeriode,
            'labelPeriode' => $labelPeriode,
            'mode' => $mode,
            'tahun' => $tahun,
            'ringkasanBulanan' => $ringkasanBulanan,
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'totalPengeluaran' => $totalPengeluaran,
            'labaBersih' => $pemasukan - $totalPengeluaran,
            'rincianKategori' => $rincianKategori,
            'kategori' => Pengeluaran::KATEGORI,
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $namaPeriode = $mode === 'tahun' ? (string) $tahun : $bulan;
        $filename = 'laporan-keuangan-'.$namaPeriode.'-'.now()->format('Ymd-His').'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    // ==========================================
    // HELPER
    // ==========================================

    /**
     * @return array<string, mixed>
     */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'kategori' => [
                'required',
                Rule::in(array_keys(Pengeluaran::KATEGORI)),
            ],
            'keterangan' => ['required', 'string', 'max:255'],
            'jumlah' => ['required', 'numeric', 'min:1'],
            'tanggal' => ['required', 'date'],
            'periode' => ['nullable', 'date_format:Y-m'],
            'mode' => ['nullable', Rule::in(['bulan', 'tahun'])],
            'tahun' => ['nullable', 'digits:4'],
        ]);
    }

    private function mode(Request $request): string
    {
        $mode = $request->string('mode', 'bulan')->toString();

        return in_array($mode, ['bulan', 'tahun'], true) ? $mode : 'bulan';
    }

    private function tahun(Request $request): int
    {
        $tahun = $request->string('tahun', (string) now()->year)->toString();

        return preg_match('/^\d{4}$/', $tahun) === 1
            ? (int) $tahun
            : now()->year;
    }

    /**
     * Ringkasan 12 bulan dalam satu tahun.
     *
     * @return Collection<int, array{
     *     kode: string,
     *     label: string,
     *     pemasukan: float,
     *     pengeluaran: float,
     *     laba_bersih: float
     * }>
     */
    private function ringkasanBulanan(int $tahun): Collection
    {
        return collect(range(1, 12))->map(function (int $bulan) use ($tahun): array {
            $kode = sprintf('%04d-%02d', $tahun, $bulan);
            [$awal, $akhir] = $this->rentang($kode);

            $pemasukan = $this->totalPemasukan($awal, $akhir);
            $pengeluaran = (float) Pengeluaran::whereBetween('tanggal', [$awal, $akhir])
                ->sum('jumlah');

            return [
                'kode' => $kode,
                'label' => Carbon::parse($kode.'-01')->translatedFormat('F'),
                'pemasukan' => $pemasukan,
                'pengeluaran' => $pengeluaran,
                'laba_bersih' => $pemasukan - $pengeluaran,
            ];
        });
    }

    private function redirectSetelahSimpan(
        Request $request,
        string $pesan
    ): RedirectResponse {
        if ($request->input('mode') === 'tahun') {
            $tahun = $request->string('tahun', (string) now()->year)->toString();

            return redirect()
                ->route('admin.laporan.index', [
                    'mode' => 'tahun',
                    'tahun' => preg_match('/^\d{4}$/', $tahun) === 1 ? $tahun : now()->year,
                ])
                ->with('success', $pesan);
        }

        // Form simpan mengirim `periode`, sedangkan tombol hapus mengirim
        // `bulan` lewat query string. Keduanya harus dihormati agar filter
        // periode tidak kembali ke bulan berjalan setelah menghapus data.
        $periode = (string) ($request->input('periode')
            ?? $request->input('bulan')
            ?? now()->format('Y-m'));

        return redirect()
            ->route('admin.laporan.index', [
                'bulan' => preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode) === 1
                    ? $periode
                    : now()->format('Y-m'),
            ])
            ->with('success', $pesan);
    }

    private function bulan(Request $request): string
    {
        $bulan = (string) $request->query('bulan', now()->format('Y-m'));

        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) !== 1) {
            return now()->format('Y-m');
        }

        return $bulan;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rentang(string $bulan): array
    {
        $awal = Carbon::parse($bulan.'-01')->startOfMonth();

        return [$awal, $awal->copy()->endOfMonth()];
    }

    private function totalPemasukan(Carbon $awal, Carbon $akhir): float
    {
        return (float) Pembayaran::where('status', 'lunas')
            ->whereBetween('tanggal_bayar', [
                $awal,
                $akhir,
            ])
            ->sum('jumlah');
    }
}
