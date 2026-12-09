@extends('layouts.admin')

@section('title', 'Manajemen Pembayaran')

@section('page-title', 'Manajemen Pembayaran')
@section('page-subtitle', 'Catat pembayaran, pantau tunggakan, dan verifikasi konfirmasi transfer.')

@section('actions')
    <button type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#pembayaranCreateModal">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Catat Pembayaran
    </button>
@endsection

@section('content')

    @php
        $createError = old('_form') === 'pembayaran-create';
        $rekeningError = old('_form') === 'rekening-create';

        $activeTab = in_array(request()->query('tab'), ['ringkasan', 'konfirmasi', 'riwayat', 'rekening'], true)
            ? request()->query('tab')
            : 'ringkasan';

        if ($rekeningError) {
            $activeTab = 'rekening';
        }

        if ($errors->has('nominal')) {
            $activeTab = 'konfirmasi';
        }
    @endphp

    {{-- STATISTIK --}}
    <div class="row">
        <x-stat-card
            icon="bi-receipt"
            label="Total Transaksi Pembayaran"
            :value="$totalLunas"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-exclamation-circle"
            label="Penghuni Menunggak"
            :value="$totalBelumLunas"
            tone="warning"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-wallet2"
            label="Total Uang Masuk"
            :value="'Rp '.number_format($totalPemasukan, 0, ',', '.')"
            tone="success"
            col="col-xl-4 col-md-12 mb-4"
        />
    </div>

    {{-- TAB --}}
    <ul class="nav nav-tabs app-tabs tab-scroll" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link {{ $activeTab === 'ringkasan' ? 'active' : '' }}"
               id="tab-ringkasan-link"
               data-bs-toggle="tab"
               href="#tab-ringkasan"
               role="tab"
               aria-controls="tab-ringkasan"
               aria-selected="{{ $activeTab === 'ringkasan' ? 'true' : 'false' }}">
                Ringkasan Tagihan
            </a>
        </li>

        <li class="nav-item" role="presentation">
            <a class="nav-link {{ $activeTab === 'konfirmasi' ? 'active' : '' }}"
               id="tab-konfirmasi-link"
               data-bs-toggle="tab"
               href="#tab-konfirmasi"
               role="tab"
               aria-controls="tab-konfirmasi"
               aria-selected="{{ $activeTab === 'konfirmasi' ? 'true' : 'false' }}">
                Konfirmasi Transfer
                @if($konfirmasiMenunggu->isNotEmpty())
                    <span class="badge badge-danger">{{ $konfirmasiMenunggu->count() }}</span>
                @endif
            </a>
        </li>

        <li class="nav-item" role="presentation">
            <a class="nav-link {{ $activeTab === 'riwayat' ? 'active' : '' }}"
               id="tab-riwayat-link"
               data-bs-toggle="tab"
               href="#tab-riwayat"
               role="tab"
               aria-controls="tab-riwayat"
               aria-selected="{{ $activeTab === 'riwayat' ? 'true' : 'false' }}">
                Riwayat Pembayaran
            </a>
        </li>

        <li class="nav-item" role="presentation">
            <a class="nav-link {{ $activeTab === 'rekening' ? 'active' : '' }}"
               id="tab-rekening-link"
               data-bs-toggle="tab"
               href="#tab-rekening"
               role="tab"
               aria-controls="tab-rekening"
               aria-selected="{{ $activeTab === 'rekening' ? 'true' : 'false' }}">
                Rekening Tujuan
            </a>
        </li>
    </ul>

    <div class="tab-content">

        {{-- TAB: RINGKASAN TAGIHAN --}}
        <div class="tab-pane fade {{ $activeTab === 'ringkasan' ? 'show active' : '' }}"
             id="tab-ringkasan"
             role="tabpanel"
             aria-labelledby="tab-ringkasan-link">
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">Ringkasan Tagihan Penghuni</h6>
                    <small class="text-gray-500">Status tagihan setiap penghuni saat ini.</small>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-cards mb-0">
                            <thead>
                                <tr>
                                    <th>Nama Penghuni</th>
                                    <th>Kamar</th>
                                    <th>Harga Bulanan</th>
                                    <th>Jatuh Tempo</th>
                                    <th>Lama Nunggak</th>
                                    <th>Jumlah Tunggakan</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($penghunis as $penghuni)
                                    @php
                                        $ringkasan = $ringkasanPenghuni[$penghuni->id] ?? null;
                                        $status = $ringkasan['status'] ?? 'Data belum lengkap';
                                        $statusBadge = match ($status) {
                                            'Lunas' => 'badge-success',
                                            'Belum jatuh tempo' => 'badge-info',
                                            'Menunggak' => 'badge-danger',
                                            'Masa toleransi', 'Menunggu verifikasi' => 'badge-warning',
                                            default => 'badge-secondary',
                                        };
                                    @endphp

                                    <tr>
                                        <td>
                                            <span class="cell-title">{{ $penghuni->nama }}</span>
                                        </td>

                                        <td>{{ $penghuni->room?->nomor_kamar ?? '-' }}</td>

                                        <td class="amount">
                                            Rp {{ number_format($ringkasan['harga'] ?? 0, 0, ',', '.') }}
                                        </td>

                                        <td>
                                            {{ ! empty($ringkasan['jatuh_tempo'])
                                                ? $ringkasan['jatuh_tempo']->format('d-m-Y')
                                                : '-' }}
                                        </td>

                                        <td>
                                            @if(! empty($ringkasan['status_tempo']))
                                                <span class="badge {{ $ringkasan['status_tempo']['badge'] }}">
                                                    {{ $ringkasan['status_tempo']['label'] }}
                                                </span>
                                            @else
                                                <span class="text-gray-500">-</span>
                                            @endif
                                        </td>

                                        <td class="amount">
                                            Rp {{ number_format($ringkasan['jumlah_tunggakan'] ?? 0, 0, ',', '.') }}
                                        </td>

                                        <td>
                                            <span class="badge {{ $statusBadge }}">
                                                {{ $status }}
                                            </span>
                                        </td>

                                        <td>
                                            @if($status === 'Menunggak')
                                            @php
                                                $sudahDiingatkan = $pengingatTerakhir->get($penghuni->id);
                                            @endphp

                                            @if($sudahDiingatkan)
                                                <span class="badge badge-success d-block mb-1">
                                                    Sudah diingatkan
                                                </span>
                                                <small class="text-gray-500">
                                                    {{ $sudahDiingatkan->waktu_kirim->format('d-m-Y H:i') }}
                                                </small>
                                            @else
                                                <form method="POST"
                                                      action="{{ route('admin.tagihan.kirim', $penghuni->id) }}"
                                                      target="_blank"
                                                      data-wa-form>
                                                    @csrf
                                                    <button type="submit" class="btn btn-success btn-sm">
                                                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Kirim
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                                <span class="text-gray-500">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="empty-row">
                                        <td colspan="8" class="empty">
                                            Belum ada penghuni.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB: KONFIRMASI TRANSFER --}}
        <div class="tab-pane fade {{ $activeTab === 'konfirmasi' ? 'show active' : '' }}"
             id="tab-konfirmasi"
             role="tabpanel"
             aria-labelledby="tab-konfirmasi-link">
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 fw-bold text-gray-800">
                            Konfirmasi Transfer Menunggu
                        </h6>
                        <small class="text-gray-500">
                            Periksa nominal, rekening tujuan, dan foto bukti sebelum menyetujui.
                        </small>
                    </div>

                    <span class="badge badge-danger mt-2 mt-md-0">
                        {{ $konfirmasiMenunggu->count() }} menunggu
                    </span>
                </div>

                <div class="card-body p-0">
                    @if($konfirmasiMenunggu->isEmpty())
                        <div class="empty">
                            Tidak ada konfirmasi transfer yang menunggu verifikasi.
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover table-cards mb-0">
                                <thead>
                                    <tr>
                                        <th>Penghuni</th>
                                        <th>Detail Transfer</th>
                                        <th>Nominal</th>
                                        <th>Rekening Tujuan</th>
                                        <th>Bukti</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($konfirmasiMenunggu as $konfirmasi)
                                        <tr>
                                            <td>
                                                <span class="cell-title">
                                                    {{ $konfirmasi->penghuni?->nama ?? '-' }}
                                                </span>
                                                <div class="cell-sub">
                                                    Kamar {{ $konfirmasi->penghuni?->room?->nomor_kamar ?? '-' }}
                                                </div>
                                            </td>

                                            <td>
                                                <span class="cell-title">{{ $konfirmasi->bank_pengirim }}</span>
                                                <div class="cell-sub">
                                                    a/n {{ $konfirmasi->nama_pengirim }}<br>
                                                    {{ $konfirmasi->tanggal_kirim?->format('d-m-Y') ?? '-' }}
                                                    @if($konfirmasi->no_referensi)
                                                        · Ref {{ $konfirmasi->no_referensi }}
                                                    @endif
                                                </div>
                                            </td>

                                            <td class="amount">
                                                Rp {{ number_format($konfirmasi->nominal, 0, ',', '.') }}
                                            </td>

                                            <td>
                                                {{ $konfirmasi->rekeningAdmin?->nama_bank ?? '-' }}
                                                <div class="cell-sub">
                                                    {{ $konfirmasi->rekeningAdmin?->nomor_rekening ?? '-' }}<br>
                                                    a/n {{ $konfirmasi->rekeningAdmin?->atas_nama ?? '-' }}
                                                </div>
                                            </td>

                                            <td>
                                                <a href="{{ route('konfirmasi.bukti', $konfirmasi) }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="btn btn-light btn-sm">
                                                    <i class="bi bi-image me-1" aria-hidden="true"></i>
                                                    Lihat Bukti
                                                </a>
                                            </td>

                                            <td>
                                                <div class="table-actions">
                                                    <form method="POST"
                                                          action="{{ route('admin.konfirmasi.setujui', $konfirmasi) }}"
                                                          class="acc-form"
                                                          data-confirm="Setujui pembayaran dari {{ $konfirmasi->penghuni?->nama ?? 'penghuni' }} sebesar Rp {{ number_format($konfirmasi->nominal, 0, ',', '.') }}? Nominal akan dicatat sebagai pembayaran."
                                                          data-confirm-title="Setujui Konfirmasi Transfer"
                                                          data-confirm-ok="Ya, setujui pembayaran"
                                                          data-confirm-variant="primary">
                                                        @csrf
                                                        <input type="hidden" name="_form" value="konfirmasi-setujui">

                                                        <label class="acc-label d-block"
                                                               for="nominal-{{ $konfirmasi->id }}">
                                                            Nominal disetujui
                                                        </label>

                                                        <input type="number"
                                                               id="nominal-{{ $konfirmasi->id }}"
                                                               name="nominal"
                                                               class="form-control form-control-sm nominal-input @error('nominal') is-invalid @enderror"
                                                               value="{{ (float) $konfirmasi->nominal }}"
                                                               min="1"
                                                               step="1"
                                                               inputmode="numeric"
                                                               aria-label="Nominal disetujui untuk {{ $konfirmasi->penghuni?->nama ?? 'penghuni' }}"
                                                               required>

                                                        @error('nominal')
                                                            <div class="invalid-feedback">{{ $message }}</div>
                                                        @enderror

                                                        <button type="submit" class="btn btn-primary btn-sm mt-2">
                                                            <i class="bi bi-check2 me-1" aria-hidden="true"></i> Setujui
                                                        </button>
                                                    </form>

                                                    <details class="edit-toggle">
                                                        <summary>Tolak</summary>

                                                        <div class="edit-body" style="min-width: 240px;">
                                                            <form method="POST"
                                                                  action="{{ route('admin.konfirmasi.tolak', $konfirmasi) }}"
                                                                  data-confirm="Tolak konfirmasi transfer dari {{ $konfirmasi->penghuni?->nama ?? 'penghuni' }}? Alasan penolakan akan dikirim ke penghuni."
                                                                  data-confirm-title="Tolak Konfirmasi Transfer"
                                                                  data-confirm-ok="Ya, tolak">
                                                                @csrf

                                                                <label for="catatan_admin_{{ $konfirmasi->id }}">
                                                                    Alasan Penolakan
                                                                </label>
                                                                <textarea id="catatan_admin_{{ $konfirmasi->id }}"
                                                                          name="catatan_admin"
                                                                          class="form-control @error('catatan_admin') is-invalid @enderror"
                                                                          rows="3"
                                                                          required
                                                                          placeholder="Contoh: nominal tidak sesuai atau bukti tidak jelas">{{ old('catatan_admin') }}</textarea>

                                                                @error('catatan_admin')
                                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                                @enderror

                                                                <button type="submit"
                                                                        class="btn btn-danger btn-sm mt-2">
                                                                    Kirim Penolakan
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </details>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- TAB: RIWAYAT PEMBAYARAN --}}
        <div class="tab-pane fade {{ $activeTab === 'riwayat' ? 'show active' : '' }}"
             id="tab-riwayat"
             role="tabpanel"
             aria-labelledby="tab-riwayat-link">
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 fw-bold">Riwayat Pembayaran</h6>
                        <small class="text-gray-500">
                            Satu baris = satu transaksi. Pembayaran beberapa bulan digabung
                            dalam satu periode.
                        </small>
                    </div>

                    <div class="table-actions mt-2 mt-md-0">
                        <a href="{{ route('admin.pembayaran.export.pdf') }}"
                           class="btn btn-primary btn-sm"
                           title="Unduh seluruh riwayat pembayaran dalam format PDF">
                            <i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i> Cetak / PDF
                        </a>

                        <a href="{{ route('admin.pembayaran.export.csv') }}"
                           class="btn btn-light btn-sm"
                           title="Unduh seluruh riwayat pembayaran dalam format CSV">
                            <i class="bi bi-filetype-csv me-1" aria-hidden="true"></i> Export CSV
                        </a>
                    </div>
                </div>

                {{-- FILTER RIWAYAT --}}
                <div class="card-body border-bottom py-3">
                    <form method="GET"
                          action="{{ route('admin.pembayaran.index') }}"
                          class="filter-bar"
                          role="search">
                        <input type="hidden" name="tab" value="riwayat">

                        <div class="filter-field">
                            <label for="filter-q" class="filter-label">Cari</label>

                            <div class="input-group input-group-sm">
                                <span class="input-group-text" aria-hidden="true">
                                    <i class="bi bi-search"></i>
                                </span>

                                <input type="search"
                                       id="filter-q"
                                       name="q"
                                       class="form-control"
                                       value="{{ request('q') }}"
                                       placeholder="Nama penghuni atau kode transaksi">
                            </div>
                        </div>

                        <div class="filter-field">
                            <label for="filter-tahun" class="filter-label">Tahun</label>

                            <select id="filter-tahun" name="tahun" class="form-select form-select-sm">
                                <option value="">Semua tahun</option>

                                @foreach($tahunTersedia as $tahun)
                                    <option value="{{ $tahun }}" @selected(request('tahun') === $tahun)>
                                        {{ $tahun }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="filter-field">
                            <label for="filter-metode" class="filter-label">Metode</label>

                            <select id="filter-metode" name="metode" class="form-select form-select-sm">
                                <option value="">Semua metode</option>
                                <option value="manual" @selected(request('metode') === 'manual')>Manual</option>
                                <option value="online" @selected(request('metode') === 'online')>Online</option>
                            </select>
                        </div>

                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="bi bi-funnel me-1" aria-hidden="true"></i> Terapkan
                            </button>

                            <a href="{{ route('admin.pembayaran.index', ['tab' => 'riwayat']) }}"
                               class="btn btn-light btn-sm">
                                Reset
                            </a>
                        </div>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-cards table-riwayat mb-0">
                            <thead>
                                <tr>
                                    <th>Penghuni</th>
                                    <th>Periode</th>
                                    <th class="text-end">Total Pembayaran</th>
                                    <th>Tanggal &amp; Metode</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($pembayarans as $pembayaran)
                                    <tr>
                                        <td data-label="Penghuni">
                                            <span class="cell-title">
                                                {{ $pembayaran->penghuni?->nama ?? 'Penghuni dihapus' }}
                                            </span>

                                            <span class="cell-sub">
                                                Kamar {{ $pembayaran->penghuni?->room?->nomor_kamar ?? '-' }}
                                            </span>
                                        </td>

                                        <td data-label="Periode">
                                            <span class="cell-title">{{ $pembayaran->periode }}</span>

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

                                        <td data-label="Total Pembayaran" class="amount text-end">
                                            <span class="{{ $pembayaran->status === 'batal' ? 'text-danger text-decoration-line-through' : '' }}">
                                                Rp {{ number_format($pembayaran->total, 0, ',', '.') }}
                                            </span>
                                        </td>

                                        <td data-label="Tanggal &amp; Metode">
                                            <span class="cell-title">
                                                {{ $pembayaran->tanggal_bayar?->format('d-m-Y') ?? '-' }}
                                            </span>

                                            <span class="badge {{ $pembayaran->metode_badge }}">
                                                {{ $pembayaran->metode_label }}
                                            </span>

                                            <span class="badge {{ $pembayaran->status_badge }}">
                                                {{ $pembayaran->status_label }}
                                            </span>
                                        </td>

                                        <td data-label="Aksi">
                                            <div class="table-actions">
                                                @if($pembayaran->status === 'batal')
                                                    <span class="badge badge-danger">
                                                        <i class="bi bi-x-circle me-1" aria-hidden="true"></i> Batal
                                                    </span>
                                                @else
                                                    <div class="dropdown">
                                                        <button type="button"
                                                                class="btn btn-light btn-sm"
                                                                data-bs-toggle="dropdown"
                                                                aria-expanded="false"
                                                                aria-label="Aksi transaksi">
                                                            <i class="bi bi-three-dots" aria-hidden="true"></i>
                                                        </button>

                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            <li>
                                                                <button type="button"
                                                                        class="dropdown-item"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#pembayaranKoreksiModal{{ $pembayaran->id }}">
                                                                    <i class="bi bi-pencil-square me-2" aria-hidden="true"></i>
                                                                    Koreksi
                                                                </button>
                                                            </li>

                                                            <li>
                                                                <button type="button"
                                                                        class="dropdown-item text-danger"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#pembayaranVoidModal{{ $pembayaran->id }}">
                                                                    <i class="bi bi-x-octagon me-2" aria-hidden="true"></i>
                                                                    Batal
                                                                </button>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="empty-row">
                                        <td colspan="5" class="empty">
                                            {{ request()->hasAny(['q', 'tahun', 'metode'])
                                                ? 'Tidak ada transaksi yang cocok dengan filter.'
                                                : 'Belum ada pembayaran.' }}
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
                            <strong>{{ $totalTransaksiTampil }}</strong> transaksi
                        </span>

                        <span>
                            Total
                            <strong>Rp {{ number_format($totalNominalTampil, 0, ',', '.') }}</strong>
                        </span>
                    </div>

                    {{ $pembayarans->links('pagination.monochrome') }}
                </div>
            </div>

            {{-- MODAL BATAL (VOID) PEMBAYARAN --}}
            @foreach($pembayarans as $item)
                @php
                    $voidError = old('_form') === 'pembayaran-void-'.$item->id;
                @endphp

                <div class="modal fade"
                     id="pembayaranVoidModal{{ $item->id }}"
                     tabindex="-1"
                     role="dialog"
                     aria-labelledby="pembayaranVoidTitle{{ $item->id }}"
                     aria-hidden="true"
                     data-auto-open="{{ $voidError ? 'true' : 'false' }}">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST"
                                  action="{{ route('admin.pembayaran.void', $item->id) }}">
                                @csrf
                                <input type="hidden"
                                       name="_form"
                                       value="pembayaran-void-{{ $item->id }}">

                                <div class="modal-header">
                                    <h5 class="modal-title" id="pembayaranVoidTitle{{ $item->id }}">
                                        Batalkan Pembayaran
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>

                                <div class="modal-body">
                                    <p class="mb-3">
                                        Transaksi <strong>{{ $item->periode }}</strong> milik
                                        <strong>{{ $item->penghuni?->nama ?? 'penghuni' }}</strong>
                                        sebesar <strong>Rp {{ number_format($item->total, 0, ',', '.') }}</strong>
                                        akan dibatalkan.
                                    </p>

                                    <div class="alert alert-warning" role="alert">
                                        Data tidak dihapus dan tetap tersimpan untuk audit.
                                        Nominal ini tidak lagi dihitung sebagai pemasukan.
                                    </div>

                                    <label for="alasan-void-{{ $item->id }}" class="filter-label">
                                        Alasan pembatalan (opsional)
                                    </label>

                                    <textarea id="alasan-void-{{ $item->id }}"
                                              name="alasan"
                                              class="form-control form-control-sm @error('alasan') is-invalid @enderror"
                                              rows="2"
                                              maxlength="255"
                                              placeholder="Misalnya: transfer dibatalkan bank">{{ $voidError ? old('alasan') : '' }}</textarea>

                                    @error('alasan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">
                                        Tutup
                                    </button>

                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="bi bi-x-octagon me-1" aria-hidden="true"></i> Ya, batalkan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach

            {{-- MODAL KOREKSI NOMINAL PEMBAYARAN --}}
            @foreach($pembayarans as $item)
                @php
                    $koreksiError = old('_form') === 'pembayaran-koreksi-'.$item->id;
                    $bukti = $item->kode_transaksi
                        ? $konfirmasiPerTransaksi->get($item->kode_transaksi)
                        : null;
                @endphp

                <div class="modal fade"
                     id="pembayaranKoreksiModal{{ $item->id }}"
                     tabindex="-1"
                     role="dialog"
                     aria-labelledby="pembayaranKoreksiTitle{{ $item->id }}"
                     aria-hidden="true"
                     data-auto-open="{{ $koreksiError ? 'true' : 'false' }}">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST"
                                  action="{{ route('admin.pembayaran.koreksi', $item->id) }}">
                                @csrf
                                <input type="hidden"
                                       name="_form"
                                       value="pembayaran-koreksi-{{ $item->id }}">

                                <div class="modal-header">
                                    <h5 class="modal-title" id="pembayaranKoreksiTitle{{ $item->id }}">
                                        Koreksi Nominal Pembayaran
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>

                                <div class="modal-body">
                                    <p class="mb-3 small text-gray-500">
                                        {{ $item->penghuni?->nama ?? 'Penghuni' }} ·
                                        {{ $item->periode }} ·
                                        Kode: {{ $item->kode_transaksi ?: 'Transaksi lama' }}
                                    </p>

                                    <h6 class="mb-2">Bukti Pembayaran</h6>

                                    @if($bukti && $bukti->bukti_transfer)
                                        <a href="{{ route('konfirmasi.bukti', $bukti) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="d-block mb-2">
                                            <img src="{{ route('konfirmasi.bukti', $bukti) }}"
                                                 alt="Bukti transfer {{ $item->kode_transaksi }}"
                                                 class="img-fluid border rounded"
                                                 style="max-height: 220px; object-fit: contain;">
                                        </a>

                                        <p class="small text-gray-500 mb-3">
                                            {{ $bukti->bank_pengirim ?? '-' }} ·
                                            a/n {{ $bukti->nama_pengirim ?? '-' }}
                                            @if($bukti->no_referensi)
                                                · Ref: {{ $bukti->no_referensi }}
                                            @endif
                                        </p>
                                    @else
                                        <div class="alert alert-info small mb-3" role="alert">
                                            Tidak ada bukti transfer pada transaksi ini
                                            (pembayaran manual atau bukti belum tersedia).
                                        </div>
                                    @endif

                                    <label for="nominal-koreksi-{{ $item->id }}" class="filter-label">
                                        Nominal yang Diterima (Rp)
                                    </label>

                                    <input type="number"
                                           id="nominal-koreksi-{{ $item->id }}"
                                           name="nominal"
                                           class="form-control form-control-sm @error('nominal') is-invalid @enderror"
                                           value="{{ old('nominal', $item->total) }}"
                                           min="1"
                                           step="0.01"
                                           max="9999999999.99"
                                           required>

                                    @error('nominal')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    <label for="catatan-koreksi-{{ $item->id }}" class="filter-label mt-3">
                                        Catatan koreksi (opsional)
                                    </label>

                                    <textarea id="catatan-koreksi-{{ $item->id }}"
                                              name="catatan"
                                              class="form-control form-control-sm @error('catatan') is-invalid @enderror"
                                              rows="2"
                                              maxlength="255"
                                              placeholder="Misalnya: nominal bukti transfer berbeda">{{ $koreksiError ? old('catatan') : '' }}</textarea>

                                    @error('catatan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror

                                    <div class="alert alert-warning small mt-3 mb-0" role="alert">
                                        Koreksi akan mengalokasikan ulang nominal ke tagihan
                                        bulan terkait dan mencatat perubahan sebagai jejak audit.
                                    </div>
                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">
                                        Tutup
                                    </button>

                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <i class="bi bi-check2 me-1" aria-hidden="true"></i> Simpan Koreksi
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- TAB: REKENING TUJUAN --}}
        <div class="tab-pane fade {{ $activeTab === 'rekening' ? 'show active' : '' }}"
             id="tab-rekening"
             role="tabpanel"
             aria-labelledby="tab-rekening-link">
            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h6 class="m-0 fw-bold">Rekening Tujuan Transfer</h6>
                        <small class="text-gray-500">
                            Rekening ini muncul sebagai pilihan tujuan transfer di halaman
                            Pembayaran Online penghuni.
                        </small>
                    </div>

                    <button type="button"
                            class="btn btn-primary btn-sm mt-2 mt-sm-0"
                            data-bs-toggle="modal"
                            data-bs-target="#rekeningCreateModal">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Rekening
                    </button>
                </div>

                <div class="card-body p-0">
                    @if($rekeningAdmins->isNotEmpty())
                        <div class="table-responsive">
                            <table class="table table-hover table-cards mb-0">
                                <thead>
                                    <tr>
                                        <th>Bank</th>
                                        <th>Nomor Rekening</th>
                                        <th>Atas Nama</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @foreach($rekeningAdmins as $rekening)
                                        <tr>
                                            <td><span class="cell-title">{{ $rekening->nama_bank }}</span></td>
                                            <td>{{ $rekening->nomor_rekening }}</td>
                                            <td>{{ $rekening->atas_nama }}</td>
                                            <td>
                                                <span class="badge {{ $rekening->is_active ? 'badge-success' : 'badge-secondary' }}">
                                                    {{ $rekening->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="table-actions">
                                                    <form method="POST"
                                                          action="{{ route('admin.rekening.update', $rekening) }}"
                                                          data-confirm="{{ $rekening->is_active ? 'Nonaktifkan' : 'Aktifkan' }} rekening {{ $rekening->nama_bank }} {{ $rekening->nomor_rekening }}?"
                                                          data-confirm-title="{{ $rekening->is_active ? 'Nonaktifkan Rekening' : 'Aktifkan Rekening' }}"
                                                          data-confirm-ok="Ya, lanjutkan"
                                                          data-confirm-variant="primary">
                                                        @csrf
                                                        @method('PUT')

                                                        <input type="hidden" name="nama_bank" value="{{ $rekening->nama_bank }}">
                                                        <input type="hidden" name="nomor_rekening" value="{{ $rekening->nomor_rekening }}">
                                                        <input type="hidden" name="atas_nama" value="{{ $rekening->atas_nama }}">
                                                        <input type="hidden" name="is_active" value="{{ $rekening->is_active ? 0 : 1 }}">

                                                        <button type="submit" class="btn btn-light btn-sm">
                                                            {{ $rekening->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>

                                                    <form method="POST"
                                                          action="{{ route('admin.rekening.destroy', $rekening) }}"
                                                          data-confirm="Rekening {{ $rekening->nama_bank }} {{ $rekening->nomor_rekening }} a/n {{ $rekening->atas_nama }} akan dihapus. Lanjutkan?"
                                                          data-confirm-title="Hapus Rekening"
                                                          data-confirm-ok="Ya, hapus rekening">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="submit" class="btn btn-danger btn-sm">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="empty">
                            Belum ada rekening tujuan. Tambahkan rekening agar penghuni bisa
                            melakukan transfer.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH PEMBAYARAN --}}
    <div class="modal fade"
         id="pembayaranCreateModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="pembayaranCreateTitle"
         aria-hidden="true"
         data-auto-open="{{ $createError ? 'true' : 'false' }}">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.pembayaran.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="pembayaran-create">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="pembayaranCreateTitle">Catat Pembayaran</h5>
                            <small class="text-gray-500">
                                Masukkan jumlah uang yang benar-benar diterima. Sistem
                                mengalokasikannya ke tagihan tertua terlebih dahulu.
                            </small>
                        </div>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <div class="form-grid">
                            <div class="mb-3">
                                <label for="create_penghuni_id">
                                    Penghuni <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <select id="create_penghuni_id"
                                        name="penghuni_id"
                                        class="form-control @if($createError) @error('penghuni_id') is-invalid @enderror @endif"
                                        required>
                                    <option value="">Pilih penghuni</option>

                                    @foreach($penghunis as $penghuni)
                                        <option value="{{ $penghuni->id }}"
                                            @selected(old('penghuni_id') == $penghuni->id)>
                                            {{ $penghuni->nama }}
                                            — Kamar {{ $penghuni->room?->nomor_kamar ?? '-' }}
                                        </option>
                                    @endforeach
                                </select>

                                @if($createError)
                                    @error('penghuni_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_jumlah">
                                    Jumlah Uang Diterima (Rp) <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="number"
                                       id="create_jumlah"
                                       name="jumlah"
                                       class="form-control @if($createError) @error('jumlah') is-invalid @enderror @endif"
                                       min="1"
                                       step="0.01"
                                       value="{{ old('jumlah') }}"
                                       placeholder="Contoh: 500000"
                                       required>

                                @if($createError)
                                    @error('jumlah')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_tanggal_bayar">
                                    Tanggal Pembayaran <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="date"
                                       id="create_tanggal_bayar"
                                       name="tanggal_bayar"
                                       class="form-control @if($createError) @error('tanggal_bayar') is-invalid @enderror @endif"
                                       value="{{ old('tanggal_bayar', now()->format('Y-m-d')) }}"
                                       max="{{ now()->format('Y-m-d') }}"
                                       required>

                                @if($createError)
                                    @error('tanggal_bayar')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_catatan">Catatan (opsional)</label>
                                <textarea id="create_catatan"
                                          name="catatan"
                                          class="form-control @if($createError) @error('catatan') is-invalid @enderror @endif"
                                          rows="2"
                                          placeholder="Contoh: Pembayaran kos bulan ini">{{ old('catatan') }}</textarea>

                                @if($createError)
                                    @error('catatan')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH REKENING --}}
    <div class="modal fade"
         id="rekeningCreateModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="rekeningCreateTitle"
         aria-hidden="true"
         data-auto-open="{{ $rekeningError ? 'true' : 'false' }}">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.rekening.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="rekening-create">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="rekeningCreateTitle">Tambah Rekening Tujuan</h5>
                            <small class="text-gray-500">
                                Rekening ini akan muncul di halaman Pembayaran Online penghuni.
                            </small>
                        </div>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="create_nama_bank">
                                Nama Bank <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   id="create_nama_bank"
                                   name="nama_bank"
                                   class="form-control @if($rekeningError) @error('nama_bank') is-invalid @enderror @endif"
                                   value="{{ old('nama_bank') }}"
                                   placeholder="Contoh: BCA"
                                   required>

                            @if($rekeningError)
                                @error('nama_bank')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="create_nomor_rekening">
                                Nomor Rekening <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   id="create_nomor_rekening"
                                   name="nomor_rekening"
                                   class="form-control @if($rekeningError) @error('nomor_rekening') is-invalid @enderror @endif"
                                   value="{{ old('nomor_rekening') }}"
                                   placeholder="Contoh: 1234567890"
                                   required>

                            @if($rekeningError)
                                @error('nomor_rekening')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>

                        <div class="mb-3">
                            <label for="create_atas_nama">
                                Atas Nama <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <input type="text"
                                   id="create_atas_nama"
                                   name="atas_nama"
                                   class="form-control @if($rekeningError) @error('atas_nama') is-invalid @enderror @endif"
                                   value="{{ old('atas_nama') }}"
                                   placeholder="Nama pemilik rekening"
                                   required>

                            @if($rekeningError)
                                @error('atas_nama')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Rekening
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection
