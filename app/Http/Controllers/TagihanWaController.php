<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Penghuni;
use App\Models\Tagihan;
use App\Models\TagihanPengingat;
use App\Services\TagihanService;
use App\Support\Nominal;
use App\Support\Whatsapp;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TagihanWaController extends Controller
{
    /**
     * Kirim tagihan ke penghuni yang benar-benar berstatus Menunggak.
     * Tidak memakai gateway: memakai wa.me deeplink yang dibuka di browser.
     */
    public function kirim(
        Request $request,
        Penghuni $penghuni,
        TagihanService $tagihanService
    ): RedirectResponse|JsonResponse {
        $riwayat = Pembayaran::where('penghuni_id', $penghuni->id)
            ->where('status', 'lunas')
            ->get();

        $ringkasan = $tagihanService->ringkasan(
            $penghuni,
            $riwayat,
            Tagihan::where('penghuni_id', $penghuni->id)->pluck('jumlah', 'bulan')
        );

        if ($penghuni->status !== 'aktif') {
            return $this->kembaliKeRingkasan(
                $penghuni,
                'Penghuni sudah berstatus purna, pengingat tidak dikirim.'
            );
        }

        if (
            $ringkasan['status'] !== 'Menunggak'
            || $ringkasan['jumlah_tunggakan'] <= Nominal::TOLERANSI
        ) {
            return $this->kembaliKeRingkasan(
                $penghuni,
                'Tagihan penghuni ini sudah lunas, tidak perlu diingatkan.'
            );
        }

        $pengingatTerakhir = TagihanPengingat::where('penghuni_id', $penghuni->id)
            ->where('waktu_kirim', '>=', now()->subDay())
            ->latest('waktu_kirim')
            ->first();

        if ($pengingatTerakhir !== null) {
            return $this->kembaliKeRingkasan(
                $penghuni,
                'Pengingat untuk '.$penghuni->nama.' sudah dikirim pada '
                .$pengingatTerakhir->waktu_kirim->format('d-m-Y H:i')
                .'. Tunggu 24 jam sebelum mengirim ulang.'
            );
        }

        $link = Whatsapp::link(
            (string) $penghuni->no_wa,
            $this->pesan($penghuni, $ringkasan)
        );

        if ($link === '') {
            return $this->kembaliKeRingkasan(
                $penghuni,
                'Nomor WhatsApp '.$penghuni->nama.' belum diisi atau tidak valid.'
            );
        }

        TagihanPengingat::create([
            'penghuni_id' => $penghuni->id,
            'admin_id' => $request->user()?->id,
            'jumlah' => $ringkasan['jumlah_tunggakan'],
            'kanal' => 'whatsapp',
            'waktu_kirim' => now(),
            'keterangan' => 'Pengingat tagihan via WhatsApp',
        ]);

        // Dipanggil lewat fetch dari tombol WhatsApp: kembalikan URL agar
        // browser membuka wa.me langsung (tanpa redirect form yang diblokir
        // CSP form-action). Tanpa JS, perilaku lama tetap dipertahankan.
        if ($request->expectsJson()) {
            return response()->json(['url' => $link]);
        }

        return redirect()->away($link);
    }

    /**
     * Kirim pengingat untuk satu tagihan bulanan (snapshot).
     */
    public function kirimTagihan(
        Request $request,
        Tagihan $tagihan
    ): RedirectResponse|JsonResponse {
        $tagihan->load('penghuni.room');

        $penghuni = $tagihan->penghuni;

        abort_unless($penghuni !== null, 404);

        if ($penghuni->status !== 'aktif') {
            return $this->kembaliKeAntrean(
                $tagihan,
                'Penghuni sudah berstatus purna, pengingat tidak dikirim.'
            );
        }

        $dibayar = (float) Pembayaran::where('penghuni_id', $penghuni->id)
            ->where('bulan', $tagihan->bulan)
            ->where('status', 'lunas')
            ->sum('jumlah');

        $sisa = Nominal::sisa((float) $tagihan->jumlah, $dibayar);

        if ($sisa <= 0.0) {
            return $this->kembaliKeAntrean(
                $tagihan,
                'Tagihan ini sudah lunas.'
            );
        }

        $pengingatTerakhir = TagihanPengingat::where('tagihan_id', $tagihan->id)
            ->where('waktu_kirim', '>=', now()->subDay())
            ->latest('waktu_kirim')
            ->first();

        if ($pengingatTerakhir !== null) {
            return $this->kembaliKeAntrean(
                $tagihan,
                'Pengingat tagihan ini sudah dikirim pada '
                .$pengingatTerakhir->waktu_kirim->format('d-m-Y H:i')
                .'. Tunggu 24 jam sebelum mengirim ulang.'
            );
        }

        $link = Whatsapp::link(
            (string) $penghuni->no_wa,
            $this->pesanTagihan($tagihan, $dibayar, $sisa)
        );

        if ($link === '') {
            return $this->kembaliKeAntrean(
                $tagihan,
                'Nomor WhatsApp penghuni belum diisi atau tidak valid.'
            );
        }

        TagihanPengingat::create([
            'penghuni_id' => $penghuni->id,
            'tagihan_id' => $tagihan->id,
            'admin_id' => $request->user()?->id,
            'jumlah' => $sisa,
            'kanal' => 'whatsapp',
            'waktu_kirim' => now(),
            'keterangan' => 'Pengingat tagihan '.$tagihan->bulan,
        ]);

        if ($request->expectsJson()) {
            return response()->json(['url' => $link]);
        }

        return redirect()->away($link);
    }

    private function kembaliKeRingkasan(
        Penghuni $penghuni,
        string $pesan
    ): RedirectResponse|JsonResponse {
        if (request()->expectsJson()) {
            return response()->json(['message' => $pesan], 422);
        }

        return redirect()
            ->route('admin.pembayaran.index', ['tab' => 'ringkasan'])
            ->with('error', $pesan);
    }

    private function kembaliKeAntrean(
        Tagihan $tagihan,
        string $pesan
    ): RedirectResponse|JsonResponse {
        if (request()->expectsJson()) {
            return response()->json(['message' => $pesan], 422);
        }

        return redirect()
            ->route('admin.tagihan.pengingat', ['bulan' => $tagihan->bulan])
            ->with('error', $pesan);
    }

    private function pesanTagihan(
        Tagihan $tagihan,
        float $dibayar,
        float $sisa
    ): string {
        $penghuni = $tagihan->penghuni;
        $nomorKamar = $penghuni?->room?->nomor_kamar ?? '-';
        $periode = $tagihan->jatuh_tempo
            ? $tagihan->jatuh_tempo->translatedFormat('F Y')
            : $tagihan->bulan;

        return implode("\n", [
            'Halo '.($penghuni?->nama ?? 'Penghuni').',',
            '',
            'Berikut tagihan kos Anda untuk periode '.$periode.':',
            'Kamar: '.$nomorKamar,
            'Jumlah tagihan: Rp '.number_format((float) $tagihan->jumlah, 0, ',', '.'),
            'Sudah dibayar: Rp '.number_format($dibayar, 0, ',', '.'),
            'Sisa tagihan: Rp '.number_format($sisa, 0, ',', '.'),
            'Jatuh tempo: '.($tagihan->jatuh_tempo?->format('d-m-Y') ?? '-'),
            '',
            'Silakan lunasi melalui menu Pembayaran Online:',
            route('penghuni.pembayaran-online'),
            '',
            'Terima kasih.',
        ]);
    }

    /**
     * @param  array{jumlah_tunggakan: float, jatuh_tempo: Carbon|null}  $ringkasan
     */
    private function pesan(Penghuni $penghuni, array $ringkasan): string
    {
        $nomorKamar = $penghuni->room?->nomor_kamar ?? '-';
        $jumlah = 'Rp '.number_format((float) $ringkasan['jumlah_tunggakan'], 0, ',', '.');
        $jatuhTempo = $ringkasan['jatuh_tempo']?->format('d-m-Y') ?? '-';

        return implode("\n", [
            'Halo '.$penghuni->nama.',',
            '',
            'Berikut tagihan kos Anda:',
            'Kamar: '.$nomorKamar,
            'Jumlah tunggakan: '.$jumlah,
            'Jatuh tempo: '.$jatuhTempo,
            '',
            'Silakan lunasi melalui menu Pembayaran Online:',
            route('penghuni.pembayaran-online'),
            '',
            'Terima kasih.',
        ]);
    }
}
