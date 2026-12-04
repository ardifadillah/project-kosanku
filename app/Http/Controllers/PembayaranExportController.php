<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\User;
use App\Support\TransaksiPembayaran;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranExportController extends Controller
{
    // ==========================================
    // ADMIN — SEMUA RIWAYAT PEMBAYARAN
    // ==========================================
    public function adminCsv(): StreamedResponse
    {
        $transaksi = $this->transaksiAdmin();

        return $this->unduhCsv(
            $transaksi,
            'riwayat-pembayaran-semua-penghuni',
            true
        );
    }

    public function adminPdf(): Response
    {
        $transaksi = $this->transaksiAdmin();

        return $this->unduhPdf(
            $transaksi,
            'Riwayat Pembayaran Seluruh Penghuni',
            'admin',
            null,
            'riwayat-pembayaran-semua-penghuni'
        );
    }

    // ==========================================
    // PENGHUNI — RIWAYAT PRIBADI
    // ==========================================
    public function penghuniCsv(Request $request): StreamedResponse
    {
        $penghuni = $this->penghuni($request);

        $transaksi = $this->transaksiPenghuni($penghuni);

        return $this->unduhCsv(
            $transaksi,
            'riwayat-pembayaran-'.$this->slugNama($penghuni->nama),
            true
        );
    }

    public function penghuniPdf(Request $request): Response
    {
        $penghuni = $this->penghuni($request);

        $transaksi = $this->transaksiPenghuni($penghuni);

        return $this->unduhPdf(
            $transaksi,
            'Riwayat Pembayaran Kos',
            'penghuni',
            $penghuni,
            'riwayat-pembayaran-'.$this->slugNama($penghuni->nama)
        );
    }

    // ==========================================
    // BUILDERS
    // ==========================================
    /**
     * @return Collection<int, TransaksiPembayaran>
     */
    private function transaksiAdmin(): Collection
    {
        /** @var Collection<int, Pembayaran> $pembayaran */
        $pembayaran = Pembayaran::with('penghuni.room')
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->get();

        return Pembayaran::kelompokkanTransaksi($pembayaran);
    }

    /**
     * @return Collection<int, TransaksiPembayaran>
     */
    private function transaksiPenghuni(Penghuni $penghuni): Collection
    {
        /** @var Collection<int, Pembayaran> $pembayaran */
        $pembayaran = Pembayaran::with('penghuni.room')
            ->where('penghuni_id', $penghuni->id)
            ->where('status', 'lunas')
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->get();

        return Pembayaran::kelompokkanTransaksi($pembayaran);
    }

    /**
     * Cegah CSV/formula injection: sel yang diawali =, +, -, @ akan
     * dieksekusi Excel/Sheets. Beri prefix kutip agar diperlakukan teks.
     */
    private function amanUntukCsv(bool|float|int|string|null $value): bool|float|int|string|null
    {
        if (! is_string($value)) {
            return $value;
        }

        $rapi = ltrim($value);

        if ($rapi !== '' && in_array($rapi[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * @param  Collection<int, TransaksiPembayaran>  $transaksi
     */
    private function unduhCsv(Collection $transaksi, string $namaFile, bool $denganPenghuni): StreamedResponse
    {
        $filename = $namaFile.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($transaksi, $denganPenghuni) {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                abort(500, 'Gagal membuat berkas CSV.');
            }

            // BOM agar Excel membaca UTF-8 dengan benar.
            fwrite($handle, "\xEF\xBB\xBF");

            $header = ['No.', 'Kode Transaksi'];

            if ($denganPenghuni) {
                $header[] = 'Nama Penghuni';
                $header[] = 'Kamar';
            }

            $header = array_merge($header, [
                'Periode',
                'Jumlah Bulan',
                'Total Dibayar (Rp)',
                'Tanggal Bayar',
                'Metode',
                'Catatan',
                'Status',
            ]);

            fputcsv($handle, $header, ',', '"', '\\');

            foreach ($transaksi->values() as $index => $item) {
                $baris = [
                    $index + 1,
                    $item->kode_transaksi ?: 'Transaksi lama',
                ];

                if ($denganPenghuni) {
                    $baris[] = $item->penghuni ? $item->penghuni->nama : 'Penghuni dihapus';
                    $baris[] = $item->penghuni?->room ? $item->penghuni->room->nomor_kamar : '-';
                }

                $baris = array_merge($baris, [
                    $item->periode,
                    $item->jumlah_bulan,
                    (float) $item->total,
                    $item->tanggal_bayar?->format('d-m-Y') ?? '-',
                    $item->metode_label,
                    $item->catatan ?: '-',
                    $item->status_label,
                ]);

                fputcsv($handle, array_map([$this, 'amanUntukCsv'], $baris), ',', '"', '\\');
            }

            // Baris total di bagian bawah.
            fputcsv($handle, [], ',', '"', '\\');
            fputcsv($handle, array_merge(
                ['', 'TOTAL'],
                $denganPenghuni ? ['', ''] : [],
                [
                    '',
                    '',
                    $transaksi->reduce(
                        fn (float $total, TransaksiPembayaran $item): float => $total + $item->total_dihitung,
                        0.0
                    ),
                    '',
                    '',
                    '',
                ]
            ), ',', '"', '\\');

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  Collection<int, TransaksiPembayaran>  $transaksi
     */
    private function unduhPdf(
        Collection $transaksi,
        string $judul,
        string $mode,
        ?Penghuni $penghuni,
        string $namaFile
    ): Response {
        $html = view('exports.pembayaran-pdf', [
            'transaksi' => $transaksi,
            'judul' => $judul,
            'mode' => $mode,
            'penghuni' => $penghuni,
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = $namaFile.'-'.now()->format('Ymd-His').'.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    // ==========================================
    // HELPER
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

    private function slugNama(?string $nama): string
    {
        $slug = Str::slug($nama ?: 'penghuni');

        return $slug !== '' ? $slug : 'penghuni';
    }
}
