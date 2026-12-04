@extends('layouts.penghuni')

@section('title', 'Riwayat Pembayaran')

@section('page-title', 'Riwayat Pembayaran')
@section('page-subtitle', 'Pantau semua transaksi pembayaran kos kamu.')

@section('actions')
    <a href="{{ route('penghuni.pembayaran-online') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-cloud-upload me-1"></i> Pembayaran Online
    </a>
@endsection

@section('content')

    {{-- STATISTIK --}}
    <div class="row">
        <x-stat-card
            icon="bi-file-earmark-text"
            label="Tagihan Bulanan"
            :value="'Rp '.number_format($ringkasan['harga'], 0, ',', '.')"
        />

        <x-stat-card
            icon="bi-exclamation-circle"
            label="Total Tunggakan"
            :value="'Rp '.number_format($ringkasan['jumlah_tunggakan'], 0, ',', '.')"
            tone="danger"
        />

        <x-stat-card
            icon="bi-calendar3"
            label="Jatuh Tempo Berikutnya"
            :value="$ringkasan['jatuh_tempo']?->format('d-m-Y') ?? '-'"
            tone="warning"
        />

        <x-stat-card
            icon="bi-wallet2"
            label="Total Sudah Dibayar"
            :value="'Rp '.number_format($totalDibayar, 0, ',', '.')"
            tone="success"
        />
    </div>

    {{-- RIWAYAT --}}
    <div class="card mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h6 class="m-0 fw-bold">Riwayat Pembayaran</h6>
                <small class="text-gray-500">
                    Semua transaksi pembayaran kos yang sudah lunas.
                </small>
            </div>

            <div class="export-actions mt-2 mt-md-0">
                <span class="small-note me-2">{{ $totalTransaksi }} transaksi</span>

                <a href="{{ route('penghuni.pembayaran.export.pdf') }}"
                   class="btn btn-primary btn-sm"
                   title="Unduh riwayat pembayaran dalam format PDF">
                    <i class="bi bi-filetype-pdf me-1"></i> Cetak / PDF
                </a>

                <a href="{{ route('penghuni.pembayaran.export.csv') }}"
                   class="btn btn-light btn-sm"
                   title="Unduh riwayat pembayaran dalam format CSV">
                    <i class="bi bi-filetype-csv me-1"></i> Export CSV
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-cards table-riwayat mb-0">
                    <thead>
                        <tr>
                            <th>Periode</th>
                            <th class="text-end">Total Dibayar</th>
                            <th>Tanggal &amp; Metode</th>
                            <th>Bukti</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($pembayarans as $pembayaran)
                            <tr>
                                <td data-label="Periode">
                                    <span class="cell-title">{{ $pembayaran->periode }}</span>

                                    <span class="badge badge-success ms-1">Lunas</span>

                                    @if($pembayaran->jumlah_bulan > 1)
                                        <div class="periode-chips">
                                            @foreach($pembayaran->bulan_labels as $bulan)
                                                <span class="periode-chip">{{ $bulan }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <span class="cell-sub kode-transaksi"
                                          title="{{ $pembayaran->kode_transaksi ?? 'Transaksi lama' }}">
                                        Kode:
                                        {{ $pembayaran->kode_transaksi
                                            ? substr($pembayaran->kode_transaksi, 0, 8)
                                            : 'Transaksi lama' }}
                                    </span>

                                    @if($pembayaran->catatan)
                                        <span class="cell-sub catatan-transaksi">
                                            <i class="bi bi-chat-left-text me-1" aria-hidden="true"></i>
                                            {{ $pembayaran->catatan }}
                                        </span>
                                    @endif
                                </td>

                                <td class="amount text-end" data-label="Total Dibayar">
                                    Rp {{ number_format($pembayaran->total, 0, ',', '.') }}
                                </td>

                                <td data-label="Tanggal &amp; Metode">
                                    <span class="cell-title">
                                        {{ $pembayaran->tanggal_bayar?->format('d-m-Y') ?? '-' }}
                                    </span>

                                    <span class="badge {{ $pembayaran->metode_badge }}">
                                        {{ $pembayaran->metode_label }}
                                    </span>
                                </td>

                                <td data-label="Bukti">
                                    @php
                                        $bukti = $pembayaran->kode_transaksi
                                            ? $buktiTransfer->get($pembayaran->kode_transaksi)
                                            : null;
                                    @endphp

                                    @if($bukti)
                                        <a href="{{ route('konfirmasi.bukti', $bukti) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="btn btn-light btn-sm"
                                           title="Lihat bukti transfer">
                                            <i class="bi bi-image me-1"></i> Lihat
                                        </a>
                                    @else
                                        <span class="text-gray-500">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="empty">
                                    Belum ada pembayaran yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white">
            <div class="table-summary">
                <span>
                    <strong>{{ $totalTransaksi }}</strong> transaksi
                </span>

                <span>
                    Total dibayar
                    <strong>Rp {{ number_format($totalDibayar, 0, ',', '.') }}</strong>
                </span>
            </div>

            {{ $pembayarans->links('pagination.monochrome') }}
        </div>
    </div>

    {{-- INFORMASI TUNGGAKAN --}}
    @if($ringkasan['jumlah_tunggakan'] > 0.009)
        <div class="card mb-4">
            <div class="card-header">
                <h6 class="m-0 fw-bold text-gray-800">Informasi Tunggakan</h6>
            </div>

            <div class="card-body">
                <p class="muted">
                    Kamu memiliki sisa tagihan sebesar
                    <strong>Rp {{ number_format($ringkasan['jumlah_tunggakan'], 0, ',', '.') }}</strong>.
                </p>

                <p class="muted">
                    Status pembayaran:
                    <strong>{{ $ringkasan['status'] }}</strong>
                </p>

                <p class="muted mb-0">
                    Silakan lakukan pembayaran melalui menu
                    <a href="{{ route('penghuni.pembayaran-online') }}">Pembayaran Online</a>.
                </p>
            </div>
        </div>
    @endif

@endsection
