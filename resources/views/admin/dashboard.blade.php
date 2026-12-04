@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('page-title', 'Dashboard Admin')
@section('page-subtitle', 'Kelola seluruh aktivitas kos melalui Kosanku.')

@section('actions')
    <a href="{{ route('admin.kamar.index') }}" class="btn btn-primary btn-sm">
        <i class="bi bi-door-open me-1" aria-hidden="true"></i> Kelola Kamar
    </a>
@endsection

@section('content')

    {{-- SAMBUTAN --}}
    <div class="card hero card-accent-primary mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="hero-icon" aria-hidden="true">
                    <i class="bi bi-stars"></i>
                </span>

                <div>
                    <div class="eyebrow mb-1">
                        Ringkasan Hari Ini &middot; {{ now()->translatedFormat('d F Y') }}
                    </div>

                    <h2 class="h4 mb-1">
                        Selamat datang, {{ auth()->user()->name }}.
                    </h2>

                    <p class="mb-0 text-gray-500">
                        Pantau kondisi kamar, kelola penghuni, dan atur administrasi
                        kos dengan lebih mudah.
                    </p>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge badge-primary d-none d-sm-inline-flex">
                    <i class="bi bi-activity" aria-hidden="true"></i>
                    {{ $totalKamar }} kamar terpantau
                </span>

                <a href="{{ route('admin.penghuni.index') }}" class="btn btn-light btn-sm">
                    <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Tambah Penghuni
                </a>
            </div>
        </div>
    </div>

    {{-- STATISTIK UTAMA --}}
    <div class="row">
        <x-stat-card
            icon="bi-door-open"
            label="Total Kamar"
            :value="$totalKamar"
            :meta="'Maintenance: '.$maintenance.' kamar'"
        />

        <x-stat-card
            icon="bi-person-check"
            label="Kamar Terisi"
            :value="$kamarTerisi"
            :meta="'Dari '.$totalKamar.' kamar tersedia'"
            tone="success"
        />

        <x-stat-card
            icon="bi-house-door"
            label="Kamar Kosong"
            :value="$kamarKosong"
            meta="Siap diisi penghuni baru"
            tone="info"
        />

        <x-stat-card
            icon="bi-credit-card"
            label="Penghuni Belum Bayar"
            :value="$belumBayar"
            meta="Perlu ditindaklanjuti"
            tone="warning"
        />

        <x-stat-card
            icon="bi-cash-stack"
            label="Pemasukan Bulan Ini"
            :value="'Rp '.number_format($totalPemasukanBulanIni, 0, ',', '.')"
            :meta="now()->translatedFormat('F Y')"
            tone="primary"
        />

        <x-stat-card
            icon="bi-exclamation-triangle"
            label="Total Tunggakan"
            :value="'Rp '.number_format($totalTunggakan, 0, ',', '.')"
            meta="Penghuni aktif dengan tunggakan"
            tone="danger"
        />
    </div>

    {{-- GRAFIK --}}
    <div class="row">
        <div class="col-xl-8 col-lg-7 mb-4">
            <div class="card card-accent-success h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="m-0">Pemasukan 6 Bulan Terakhir</h6>
                        <small>Total pembayaran lunas yang masuk setiap bulan.</small>
                    </div>

                    @if($trenPemasukan !== null)
                        <span class="badge {{ $trenPemasukan >= 0 ? 'badge-success' : 'badge-danger' }}">
                            <i class="bi {{ $trenPemasukan >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}" aria-hidden="true"></i>
                            {{ number_format(abs($trenPemasukan), 1, ',', '.') }}%
                            vs bulan lalu
                        </span>
                    @endif
                </div>

                <div class="card-body">
                    @include('layouts.partials.chart-line', [
                        'items' => $grafikPemasukan,
                        'datasetLabel' => 'Pemasukan',
                    ])
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-lg-5 mb-4">
            <div class="card card-accent-info h-100">
                <div class="card-header">
                    <h6 class="m-0">Status Kamar</h6>
                    <small>Komposisi keterisian seluruh kamar · {{ $persenTerisi }}% terisi.</small>
                </div>

                <div class="card-body">
                    @include('layouts.partials.chart-doughnut', [
                        'items' => $grafikKamar,
                        'datasetLabel' => 'Kamar',
                    ])

                    <div class="occupancy-meter">
                        <div class="occupancy-meter-head">
                            <span>Tingkat keterisian</span>
                            <strong>{{ $persenTerisi }}%</strong>
                        </div>

                        <progress class="occupancy-meter-bar"
                                  max="100"
                                  value="{{ $persenTerisi }}"
                                  aria-label="Tingkat keterisian kamar {{ $persenTerisi }} persen">
                        </progress>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- RINGKASAN PEMBAYARAN --}}
    <div class="row">
        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card card-accent-success h-100">
                <div class="card-body">
                    <div class="text-xs fw-bold text-uppercase mb-1">
                        Total Uang Masuk
                    </div>

                    <div class="income-value">
                        Rp {{ number_format($totalUangMasuk, 0, ',', '.') }}
                    </div>

                    <p class="small text-gray-500 mb-0 mt-2">
                        Akumulasi seluruh pembayaran lunas.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card card-accent-success h-100">
                <div class="card-body">
                    <div class="text-xs fw-bold text-success text-uppercase mb-1">
                        Pemasukan Bulan Ini
                    </div>

                    <div class="income-value">
                        Rp {{ number_format($totalPemasukanBulanIni, 0, ',', '.') }}
                    </div>

                    <p class="small text-gray-500 mb-0 mt-2">
                        Periode {{ now()->format('m/Y') }}.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-12 mb-4">
            <div class="card card-accent-info h-100">
                <div class="card-body">
                    <div class="text-xs fw-bold text-info text-uppercase mb-1">
                        Statistik Pembayaran
                    </div>

                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div>
                            <div class="h5 mb-0 fw-bold text-gray-800">
                                {{ $belumBayar }} belum bayar
                            </div>

                            <p class="small text-gray-500 mb-0 mt-1">
                                dari {{ $totalKamar }} kamar terdaftar
                            </p>
                        </div>

                        <span class="stat-card-icon" aria-hidden="true">
                            <i class="bi bi-pie-chart"></i>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- KONFIRMASI TRANSFER --}}
    @if($jumlahKonfirmasiMenunggu > 0)
        <div class="alert alert-warning mb-4" role="alert">
            <strong>Ada {{ $jumlahKonfirmasiMenunggu }} bukti transfer menunggu verifikasi.</strong>
            Periksa nominal dan rekening tujuan sebelum menyetujui pembayaran.
            <a href="{{ route('admin.pembayaran.index') }}">Buka sekarang <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
        </div>

        <div class="card card-accent-warning mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="m-0">Konfirmasi Transfer Menunggu</h6>
                    <small>
                        {{ $jumlahKonfirmasiMenunggu }} bukti transfer dari penghuni
                        menunggu persetujuan admin.
                    </small>
                </div>

                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-primary btn-sm">
                    Buka Pembayaran
                </a>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Penghuni</th>
                                <th>Nominal</th>
                                <th>Bank Pengirim</th>
                                <th>Tanggal Kirim</th>
                                <th>Rekening Tujuan</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($konfirmasiMenunggu as $konfirmasi)
                                <tr>
                                    <td>
                                        <span class="cell-title">{{ $konfirmasi->penghuni?->nama ?? '-' }}</span>
                                        <span class="cell-sub">
                                            Kamar {{ $konfirmasi->penghuni?->room?->nomor_kamar ?? '-' }}
                                        </span>
                                    </td>

                                    <td class="amount">
                                        Rp {{ number_format($konfirmasi->nominal, 0, ',', '.') }}
                                    </td>

                                    <td>{{ $konfirmasi->bank_pengirim }}</td>

                                    <td>{{ $konfirmasi->tanggal_kirim?->format('d-m-Y') ?? '-' }}</td>

                                    <td>
                                        {{ $konfirmasi->rekeningAdmin?->nama_bank ?? '-' }}
                                        <span class="cell-sub">
                                            {{ $konfirmasi->rekeningAdmin?->nomor_rekening ?? '-' }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- PEMBAYARAN TERBARU & PENGHUNI --}}
    <div class="row">
        <div class="col-lg-7 mb-4">
            <div class="card card-accent-primary h-100">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <h6 class="m-0">Pembayaran Terbaru</h6>

                    <a href="{{ route('admin.pembayaran.index') }}" class="small fw-semibold">
                        Lihat semua
                    </a>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Penghuni</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($pembayaranTerbaru as $pembayaran)
                                    <tr>
                                        <td>
                                            <span class="cell-title">
                                                {{ $pembayaran->penghuni?->nama ?? 'Penghuni dihapus' }}
                                            </span>
                                            <span class="cell-sub">
                                                Kamar {{ $pembayaran->penghuni?->room?->nomor_kamar ?? '-' }}
                                            </span>
                                        </td>

                                        <td class="amount">
                                            Rp {{ number_format($pembayaran->jumlah, 0, ',', '.') }}
                                        </td>

                                        <td>{{ $pembayaran->tanggal_bayar?->format('d-m-Y') ?? '-' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="empty">
                                            Belum ada pembayaran tercatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5 mb-4">
            <div class="card card-accent-primary h-100">
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <h6 class="m-0">Penghuni Terbaru</h6>

                    <a href="{{ route('admin.penghuni.index') }}" class="small fw-semibold">
                        Lihat semua
                    </a>
                </div>

                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse($penghuniTerbaru as $penghuni)
                            <div class="list-group-item d-flex justify-content-between align-items-center border-0 border-bottom px-4 py-3">
                                <span>
                                    <strong class="cell-title">{{ $penghuni->nama }}</strong>
                                    <small class="d-block text-gray-500">
                                        Kamar {{ $penghuni->room?->nomor_kamar ?? '-' }}
                                    </small>
                                </span>

                                <small class="text-gray-500">
                                    {{ $penghuni->tanggal_masuk?->format('d-m-Y') ?? '-' }}
                                </small>
                            </div>
                        @empty
                            <div class="list-group-item text-gray-500 border-0 px-4 py-3">
                                Belum ada penghuni terdaftar.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- AKTIVITAS TERBARU --}}
    @php
        $aktivitas = [];

        foreach ($pembayaranTerbaru->take(2) as $pembayaranAktif) {
            $aktivitas[] = [
                'icon' => 'bi-cash-coin',
                'tone' => 'success',
                'title' => 'Pembayaran diterima dari ' . ($pembayaranAktif->penghuni?->nama ?? 'Penghuni'),
                'detail' => 'Kamar ' . ($pembayaranAktif->penghuni?->room?->nomor_kamar ?? '-')
                    . ' · Rp ' . number_format($pembayaranAktif->jumlah, 0, ',', '.'),
                'time' => $pembayaranAktif->tanggal_bayar?->format('d-m-Y H:i'),
                'timestamp' => $pembayaranAktif->tanggal_bayar?->timestamp ?? 0,
            ];
        }

        foreach ($penghuniTerbaru->take(2) as $penghuniAktif) {
            $aktivitas[] = [
                'icon' => 'bi-person-plus',
                'tone' => 'primary',
                'title' => 'Penghuni baru: ' . $penghuniAktif->nama,
                'detail' => 'Kamar ' . ($penghuniAktif->room?->nomor_kamar ?? '-'),
                'time' => $penghuniAktif->created_at?->format('d-m-Y H:i'),
                'timestamp' => $penghuniAktif->created_at?->timestamp ?? 0,
            ];
        }

        foreach ($konfirmasiMenunggu->take(1) as $konfirmasiAktif) {
            $aktivitas[] = [
                'icon' => 'bi-cloud-upload',
                'tone' => 'warning',
                'title' => 'Bukti transfer menunggu verifikasi',
                'detail' => $konfirmasiAktif->penghuni?->nama ?? 'Penghuni',
                'time' => $konfirmasiAktif->created_at?->format('d-m-Y H:i'),
                'timestamp' => $konfirmasiAktif->created_at?->timestamp ?? 0,
            ];
        }

        foreach ($informasiTerbaru->take(1) as $informasiAktif) {
            $aktivitas[] = [
                'icon' => 'bi-megaphone',
                'tone' => 'info',
                'title' => 'Informasi baru: ' . $informasiAktif->judul,
                'detail' => $informasiAktif->kategori ?: 'Pengumuman kos',
                'time' => ($informasiAktif->published_at ?? $informasiAktif->created_at)?->format('d-m-Y H:i'),
                'timestamp' => ($informasiAktif->published_at ?? $informasiAktif->created_at)?->timestamp ?? 0,
            ];
        }

        $aktivitas = collect($aktivitas)->sortByDesc('timestamp')->take(5);
    @endphp

    <div class="card card-accent-secondary mb-4">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <h6 class="m-0">Aktivitas Terbaru</h6>
            <small>Ringkasan aktivitas kos terkini</small>
        </div>

        <div class="card-body">
            @forelse($aktivitas as $item)
                <div class="activity-item">
                    <span class="activity-icon activity-{{ $item['tone'] }}" aria-hidden="true">
                        <i class="bi {{ $item['icon'] }}"></i>
                    </span>

                    <div class="activity-content">
                        <span class="activity-title">{{ $item['title'] }}</span>
                        <span class="activity-detail">{{ $item['detail'] }}</span>
                    </div>

                    <span class="activity-time">{{ $item['time'] ?? '-' }}</span>
                </div>
            @empty
                <p class="muted mb-0">Belum ada aktivitas tercatat.</p>
            @endforelse
        </div>
    </div>

    {{-- PERLU DITAGIH / JATUH TEMPO --}}
    <div class="card card-accent-danger mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h6 class="m-0">
                    <i class="bi bi-bell me-1" aria-hidden="true"></i> Perlu Ditagih
                    <span class="badge badge-danger ms-1">{{ $belumBayar }}</span>
                </h6>
                <small>Jatuh Tempo / Belum Lunas — kirim pengingat langsung via WhatsApp.</small>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if($riwayatPengingat->isNotEmpty())
                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#riwayatPengingatModal">
                        <i class="bi bi-clock-history me-1" aria-hidden="true"></i> Riwayat Pengingat
                    </button>
                @endif

                @if($semuaPenunggak->isNotEmpty())
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#kirimSemuaModal">
                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Kirim Semua
                    </button>
                @endif

                <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-outline-primary btn-sm">
                    Kelola pembayaran <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0 table-tagihan">
                    <thead>
                        <tr>
                            <th>Penyewa</th>
                            <th>Kamar</th>
                            <th>Jatuh Tempo</th>
                            <th>Tagihan</th>
                            <th>Status Tempo</th>
                            <th>Pengingat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($penunggak as $item)
                            @php
                                $jatuhTempo = $item['ringkasan']['jatuh_tempo'];
                                $statusTempo = \App\Support\StatusTempo::label($jatuhTempo);
                            @endphp
                            <tr>
                                <td>
                                    <span class="cell-title">{{ $item['penghuni']->nama }}</span>
                                </td>

                                <td>{{ $item['penghuni']->room?->nomor_kamar ?? '-' }}</td>

                                <td>{{ $jatuhTempo?->format('d-m-Y') ?? '-' }}</td>

                                <td class="amount">
                                    Rp {{ number_format($item['ringkasan']['jumlah_tunggakan'], 0, ',', '.') }}
                                </td>

                                <td>
                                    <span class="badge {{ $statusTempo['badge'] }}">
                                        {{ $statusTempo['label'] }}
                                    </span>
                                </td>

                                <td>
                                    @if($item['pengingat_terakhir'])
                                        <span class="badge badge-info">
                                            {{ $item['pengingat_terakhir']->waktu_kirim->translatedFormat('d M Y') }}
                                        </span>
                                    @else
                                        <span class="text-gray-500">Belum</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="table-actions">
                                        <form method="POST" action="{{ route('admin.tagihan.kirim', $item['penghuni']->id) }}" target="_blank" data-wa-form>
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Kirim
                                            </button>
                                        </form>

                                        <a href="{{ route('admin.pembayaran.index') }}" class="btn btn-primary btn-sm">
                                            <i class="bi bi-cash me-1" aria-hidden="true"></i> Bayar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="empty">
                                    Semua penghuni sudah lunas. Tidak ada tunggakan
                                    yang perlu ditagih saat ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- KIRIM SEMUA (satu link per penghuni, browser tidak membuka banyak tab sekaligus) --}}
    <div class="modal fade" id="kirimSemuaModal" tabindex="-1" aria-labelledby="kirimSemuaTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="kirimSemuaTitle">Kirim Tagihan ke Semua Penunggak</h5>
                        <small class="text-gray-500">Pilih penghuni lalu tombol Kirim akan membuka WhatsApp dengan pesan siap pakai.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="daftar-kirim">
                        @foreach($semuaPenunggak as $item)
                            <div class="daftar-kirim-item">
                                <div>
                                    <span class="cell-title">{{ $item['penghuni']->nama }}</span>
                                    <small class="d-block text-gray-500">
                                        Kamar {{ $item['penghuni']->room?->nomor_kamar ?? '-' }} ·
                                        Rp {{ number_format($item['ringkasan']['jumlah_tunggakan'], 0, ',', '.') }}
                                    </small>
                                </div>

                                <form method="POST" action="{{ route('admin.tagihan.kirim', $item['penghuni']->id) }}" target="_blank" data-wa-form>
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">
                                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Kirim
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- RIWAYAT PENGINGAT TAGIHAN --}}
    <div class="modal fade" id="riwayatPengingatModal" tabindex="-1" aria-labelledby="riwayatPengingatTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="riwayatPengingatTitle">Riwayat Pengingat Tagihan</h5>
                        <small class="text-gray-500">10 pengingat terakhir yang dikirim admin.</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body">
                    <div class="daftar-kirim">
                        @forelse($riwayatPengingat as $pengingat)
                            <div class="daftar-kirim-item">
                                <div>
                                    <span class="cell-title">{{ $pengingat->penghuni?->nama ?? '-' }}</span>
                                    <small class="d-block text-gray-500">
                                        Kamar {{ $pengingat->penghuni?->room?->nomor_kamar ?? '-' }} ·
                                        Rp {{ number_format($pengingat->jumlah, 0, ',', '.') }}
                                    </small>
                                </div>

                                <div class="text-end">
                                    <span class="badge badge-info">{{ $pengingat->kanal }}</span>
                                    <small class="d-block text-gray-500">
                                        {{ $pengingat->waktu_kirim->translatedFormat('d M Y H:i') }}
                                        @if($pengingat->admin) &middot; {{ $pengingat->admin->name }} @endif
                                    </small>
                                </div>
                            </div>
                        @empty
                            <p class="muted mb-0">Belum ada pengingat yang tercatat.</p>
                        @endforelse
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    {{-- PENGUMUMAN --}}
    <div class="card card-accent-info mb-4">
        <div class="card-header d-flex justify-content-between align-items-center gap-2">
            <h6 class="m-0">Informasi &amp; Pengumuman Terbaru</h6>

            <a href="{{ route('admin.informasi.index') }}" class="small fw-semibold">
                Kelola informasi
            </a>
        </div>

        <div class="card-body">
            <div class="info-list">
                @forelse($informasiTerbaru as $informasi)
                    <div class="info-card">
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
                    </div>
                @empty
                    <p class="muted mb-0">Belum ada informasi yang dipublikasikan.</p>
                @endforelse
            </div>
        </div>
    </div>

@endsection
