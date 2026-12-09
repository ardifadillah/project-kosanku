@extends('layouts.penghuni')

@section('title', 'Dashboard Penghuni')

@section('page-title', 'Dashboard Penghuni')
@section('page-subtitle', 'Ringkasan kamar, tagihan, dan pembayaran kos kamu.')

@section('actions')
    <a href="{{ route('penghuni.pembayaran-online') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-cloud-upload me-1"></i> Bayar Online
    </a>
@endsection

@section('content')

    @php
        $statusClass = match ($ringkasan['status']) {
            'Lunas' => 'badge-success',
            'Belum jatuh tempo' => 'badge-info',
            'Menunggu verifikasi' => 'badge-warning',
            'Masa toleransi' => 'badge-warning',
            'Menunggak' => 'badge-danger',
            default => 'badge-secondary',
        };
    @endphp

    {{-- SAMBUTAN --}}
    <div class="card hero card-accent-primary mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="hero-icon" aria-hidden="true">
                    <i class="bi bi-house-door"></i>
                </span>

                <div>
                    <div class="eyebrow mb-2">
                        Area Penghuni · {{ now()->translatedFormat('d F Y') }}
                    </div>

                    <h2 class="h4 mb-2 fw-bold text-gray-800">
                        Halo, {{ $penghuni->nama }}.
                    </h2>

                    <p class="mb-0 text-gray-500 small">
                        Berikut ringkasan kamar dan pembayaran kos kamu.
                        @if($ringkasan['status'] === 'Menunggu verifikasi')
                            Bukti transfer kamu sedang menunggu verifikasi admin.
                        @elseif($ringkasan['status'] === 'Menunggak')
                            Segera lunasi tunggakan agar tidak menumpuk, ya.
                        @elseif($ringkasan['status'] === 'Masa toleransi')
                            Pembayaran kamu sudah mendekati batas toleransi.
                        @elseif($ringkasan['status'] === 'Belum jatuh tempo')
                            Tagihan berikutnya sudah terbit dan belum jatuh tempo.
                        @elseif($ringkasan['status'] === 'Lunas')
                            Semua pembayaran kamu sudah lunas. Terima kasih.
                        @endif
                    </p>
                </div>
            </div>

            <span class="badge {{ $statusClass }}">
                {{ $ringkasan['status'] }}
            </span>
        </div>
    </div>

    @foreach($notifikasis as $notifikasi)
        <form method="POST"
              action="{{ route('penghuni.notifikasi.baca', $notifikasi) }}"
              class="mb-3">
            @csrf

            <div class="alert alert-error d-flex justify-content-between align-items-start gap-3 mb-0" role="alert">
                <div>
                    <strong>{{ $notifikasi->judul }}</strong>
                    <div>{{ $notifikasi->pesan }}</div>

                    <small class="text-gray-500">
                        {{ $notifikasi->created_at?->translatedFormat('d F Y H:i') }}
                    </small>
                </div>

                <button type="submit"
                        class="btn-close flex-shrink-0"
                        aria-label="Tutup notifikasi"></button>
            </div>
        </form>
    @endforeach

    @php
        $konfirmasiTerbaru = $konfirmasiPembayarans->first();

        $alertKonfirmasi = match ($konfirmasiTerbaru?->status) {
            'menunggu' => ['tone' => 'warning'],
            'ditolak' => ['tone' => 'error'],
            'disetujui' => ['tone' => 'success'],
            default => null,
        };
    @endphp

    @if($alertKonfirmasi)
        <form method="POST"
              action="{{ route('penghuni.konfirmasi.tutup-notifikasi', $konfirmasiTerbaru) }}"
              class="mb-3">
            @csrf

            <div class="alert alert-{{ $alertKonfirmasi['tone'] }} d-flex justify-content-between align-items-start gap-3 mb-0" role="alert">
                <div>
                    @if($konfirmasiTerbaru->status === 'menunggu')
                        Bukti transfer kamu sebesar
                        <strong>Rp {{ number_format($konfirmasiTerbaru->nominal, 0, ',', '.') }}</strong>
                        sedang menunggu persetujuan admin.
                        <a href="{{ route('penghuni.pembayaran-online') }}#konfirmasi-transfer">
                            Lihat status
                        </a>
                    @elseif($konfirmasiTerbaru->status === 'ditolak')
                        Bukti transfer kamu ditolak admin.
                        @if($konfirmasiTerbaru->catatan_admin)
                            Alasan: {{ $konfirmasiTerbaru->catatan_admin }}.
                        @endif
                        <a href="{{ route('penghuni.pembayaran-online') }}#konfirmasi-transfer">
                            Unggah ulang bukti
                        </a>
                    @else
                        Pembayaran transfer sebesar
                        <strong>Rp {{ number_format($konfirmasiTerbaru->nominal, 0, ',', '.') }}</strong>
                        sudah disetujui dan dicatat.
                    @endif
                </div>

                <button type="submit"
                        class="btn-close flex-shrink-0"
                        aria-label="Tutup notifikasi"></button>
            </div>
        </form>
    @endif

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

    {{-- GRAFIK --}}
    <div class="row">

        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card card-accent-success h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        Pembayaran 6 Bulan Terakhir
                    </h6>
                    <small class="text-gray-500">
                        Jumlah pembayaran kos kamu setiap bulan.
                    </small>
                </div>

                <div class="card-body">
                    @include('layouts.partials.chart-line', [
                        'items' => $grafikPembayaran,
                        'datasetLabel' => 'Pembayaran',
                    ])
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card card-accent-info h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        Ringkasan Tagihan
                    </h6>
                    <small class="text-gray-500">
                        Perbandingan pembayaran dan tunggakan.
                    </small>
                </div>

                <div class="card-body">
                    @include('layouts.partials.chart-line', [
                        'items' => $grafikTagihan,
                        'datasetLabel' => 'Nominal',
                        'lineColor' => '#15803D',
                    ])
                </div>
            </div>
        </div>

    </div>

    {{-- PROFIL & KAMAR --}}
    <div class="row">

        <div class="col-lg-7 mb-4">
            <div class="card card-accent-primary h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h6 class="m-0 fw-bold">
                        Informasi Kamar &amp; Profil
                    </h6>

                    <a href="{{ route('penghuni.kamar') }}" class="small fw-semibold">
                        Detail kamar
                    </a>
                </div>

                <div class="card-body">
                    <dl class="detail-list">
                        <div class="detail-row">
                            <dt>Nama Penghuni</dt>
                            <dd>{{ $penghuni->nama }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Nomor Kamar</dt>
                            <dd>{{ $penghuni->room?->nomor_kamar ?? '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Harga Sewa</dt>
                            <dd>
                                Rp {{ number_format($ringkasan['harga'], 0, ',', '.') }}
                                / bulan
                            </dd>
                        </div>

                        <div class="detail-row">
                            <dt>Status Pembayaran</dt>
                            <dd>
                                <span class="badge {{ $statusClass }}">{{ $ringkasan['status'] }}</span>
                            </dd>
                        </div>

                        <div class="detail-row">
                            <dt>Pembayaran Terakhir</dt>
                            <dd>
                                {{ $pembayarans->first()?->tanggal_bayar?->format('d-m-Y') ?? '-' }}
                            </dd>
                        </div>

                        <div class="detail-row">
                            <dt>Jatuh Tempo Berikutnya</dt>
                            <dd>{{ $ringkasan['jatuh_tempo']?->format('d-m-Y') ?? '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Jumlah Tagihan</dt>
                            <dd>
                                Rp {{ number_format($ringkasan['jumlah_tunggakan'], 0, ',', '.') }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-4">
            <div class="card card-accent-secondary h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        Akses Cepat
                    </h6>
                </div>

                <div class="card-body">
                    <div class="quick-links">
                        <a href="{{ route('penghuni.pembayaran-online') }}" class="quick-link">
                            <span>
                                <strong>Pembayaran Online</strong>
                                <span>Transfer dan unggah bukti pembayaran.</span>
                            </span>
                            <span class="arrow"><i class="bi bi-arrow-right"></i></span>
                        </a>

                        <a href="{{ route('penghuni.pembayaran') }}" class="quick-link">
                            <span>
                                <strong>Riwayat Pembayaran</strong>
                                <span>Lihat semua pembayaran kos kamu.</span>
                            </span>
                            <span class="arrow"><i class="bi bi-arrow-right"></i></span>
                        </a>

                        <a href="{{ route('penghuni.data') }}" class="quick-link">
                            <span>
                                <strong>Data Saya</strong>
                                <span>Periksa data penghuni dan akun.</span>
                            </span>
                            <span class="arrow"><i class="bi bi-arrow-right"></i></span>
                        </a>

                        <a href="{{ route('penghuni.informasi.index') }}" class="quick-link">
                            <span>
                                <strong>Informasi Kos</strong>
                                <span>Baca pengumuman terbaru dari admin.</span>
                            </span>
                            <span class="arrow"><i class="bi bi-arrow-right"></i></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>

    {{-- PEMBAYARAN TERAKHIR --}}
    <div class="card card-accent-success mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h6 class="m-0 fw-bold">
                    Pembayaran Terakhir
                </h6>
                <small class="text-gray-500">
                    {{ $totalTransaksi }} transaksi ·
                    Total Rp {{ number_format($totalDibayar, 0, ',', '.') }}
                </small>
            </div>

            <a href="{{ route('penghuni.pembayaran') }}" class="small fw-semibold mt-2 mt-md-0">
                Lihat semua
            </a>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Bulan</th>
                            <th>Jumlah</th>
                            <th>Tanggal Bayar</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($pembayarans as $pembayaran)
                            <tr>
                                <td>{{ $pembayaran->bulan_label }}</td>

                                <td class="amount">
                                    Rp {{ number_format($pembayaran->jumlah, 0, ',', '.') }}
                                </td>

                                <td>
                                    {{ $pembayaran->tanggal_bayar?->format('d-m-Y') ?? '-' }}
                                </td>

                                <td>{{ $pembayaran->catatan ?: '-' }}</td>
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
    </div>

    {{-- INFORMASI --}}
    <div class="card card-accent-info mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h6 class="m-0 fw-bold">
                Informasi Terbaru
            </h6>

            <a href="{{ route('penghuni.informasi.index') }}" class="small fw-semibold">
                Lihat semua
            </a>
        </div>

        <div class="card-body">
            <div class="info-list">
                @forelse($informasis as $informasi)
                    <a href="{{ route('penghuni.informasi.show', $informasi) }}"
                       class="info-card">
                        <div class="info-meta">
                            @if($informasi->kategori)
                                <span class="info-kategori">{{ $informasi->kategori }}</span>
                            @endif

                            <span class="info-date">
                                {{ $informasi->published_at?->format('d-m-Y') ?? $informasi->created_at?->format('d-m-Y') }}
                            </span>
                        </div>

                        <h3>{{ $informasi->judul }}</h3>
                        <p class="info-excerpt">{{ $informasi->ringkasan() }}</p>
                    </a>
                @empty
                    <p class="muted mb-0">Belum ada informasi yang dipublikasikan.</p>
                @endforelse
            </div>
        </div>
    </div>

@endsection
