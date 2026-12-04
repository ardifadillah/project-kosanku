@extends('layouts.admin')

@section('title', 'Laporan Keuangan')

@section('page-title', 'Laporan Keuangan')
@section('page-subtitle', 'Pantau pemasukan, biaya operasional, dan laba bersih kos.')

@section('actions')
    <button type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#pengeluaranCreateModal">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Catat Pengeluaran
    </button>
@endsection

@section('content')

    @php
        $createError = old('_form') === 'pengeluaran-create';
    @endphp

    {{-- FILTER PERIODE --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET"
                  action="{{ route('admin.laporan.index') }}"
                  class="filter-bar align-items-end">
                <div class="filter-field">
                    <label class="filter-label d-block">Jenis Laporan</label>

                    <div class="btn-group btn-group-sm" role="group" aria-label="Jenis periode">
                        <a href="{{ route('admin.laporan.index') }}"
                           class="btn {{ $mode === 'bulan' ? 'btn-primary' : 'btn-light' }}">
                            Bulanan
                        </a>

                        <a href="{{ route('admin.laporan.index', ['mode' => 'tahun', 'tahun' => $tahun ?? now()->year]) }}"
                           class="btn {{ $mode === 'tahun' ? 'btn-primary' : 'btn-light' }}">
                            Tahunan
                        </a>
                    </div>
                </div>

                <input type="hidden" name="mode" value="{{ $mode }}">

                <div class="filter-field">
                    <label for="filter-periode" class="filter-label">
                        {{ $mode === 'tahun' ? 'Tahun Laporan' : 'Periode Laporan' }}
                    </label>

                    @if($mode === 'tahun')
                        <input type="number"
                               id="filter-periode"
                               name="tahun"
                               class="form-control form-control-sm"
                               value="{{ $tahun }}"
                               min="2000"
                               max="2100"
                               required>
                    @else
                        <input type="month"
                               id="filter-periode"
                               name="bulan"
                               class="form-control form-control-sm"
                               value="{{ $bulan }}"
                               required>
                    @endif
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i> Tampilkan
                    </button>

                    <a href="{{ $mode === 'tahun'
                        ? route('admin.laporan.index', ['mode' => 'tahun', 'tahun' => now()->year])
                        : route('admin.laporan.index') }}"
                       class="btn btn-light btn-sm">
                        {{ $mode === 'tahun' ? 'Tahun Ini' : 'Bulan Ini' }}
                    </a>

                    <a href="{{ $mode === 'tahun'
                        ? route('admin.laporan.export.pdf', ['mode' => 'tahun', 'tahun' => $tahun])
                        : route('admin.laporan.export.pdf', ['bulan' => $bulan]) }}"
                       class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-filetype-pdf me-1" aria-hidden="true"></i> Cetak / PDF
                    </a>
                </div>
            </form>
        </div>
    </div>

    {{-- RINGKASAN --}}
    <div class="row">
        <x-stat-card
            icon="bi-wallet2"
            label="Pemasukan"
            :value="'Rp '.number_format($pemasukan, 0, ',', '.')"
            :meta="'Pembayaran lunas · '.$labelBulan"
            tone="success"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-cart-dash"
            label="Pengeluaran"
            :value="'Rp '.number_format($pengeluaran, 0, ',', '.')"
            :meta="'Biaya operasional · '.$labelBulan"
            tone="warning"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-graph-up-arrow"
            label="Laba Bersih"
            :value="'Rp '.number_format($labaBersih, 0, ',', '.')"
            :meta="$labaBersih >= 0 ? 'Surplus dari pemasukan - pengeluaran' : 'Defisit pada periode ini'"
            :tone="$labaBersih >= 0 ? 'success' : 'danger'"
            col="col-xl-4 col-md-12 mb-4"
        />
    </div>

    @if($mode === 'tahun')
        {{-- REKAP PER BULAN --}}
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="m-0 fw-bold">Rekap Pemasukan &amp; Pengeluaran per Bulan</h6>
                    <small class="text-gray-500">{{ $labelPeriode }} · 12 bulan</small>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-cards mb-0">
                        <thead>
                            <tr>
                                <th>Bulan</th>
                                <th class="text-end">Pemasukan</th>
                                <th class="text-end">Pengeluaran</th>
                                <th class="text-end">Laba Bersih</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach($ringkasanBulanan as $item)
                                <tr>
                                    <td data-label="Bulan">
                                        <a href="{{ route('admin.laporan.index', ['bulan' => $item['kode']]) }}"
                                           class="cell-title text-decoration-none">
                                            {{ $item['label'] }}
                                        </a>
                                    </td>

                                    <td class="amount text-end" data-label="Pemasukan">
                                        Rp {{ number_format($item['pemasukan'], 0, ',', '.') }}
                                    </td>

                                    <td class="amount text-end" data-label="Pengeluaran">
                                        Rp {{ number_format($item['pengeluaran'], 0, ',', '.') }}
                                    </td>

                                    <td class="amount text-end" data-label="Laba Bersih">
                                        <span class="{{ $item['laba_bersih'] >= 0 ? 'text-success' : 'text-danger' }}">
                                            Rp {{ number_format($item['laba_bersih'], 0, ',', '.') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                        <tfoot>
                            <tr>
                                <th>Total Tahun</th>
                                <th class="amount text-end">Rp {{ number_format($pemasukan, 0, ',', '.') }}</th>
                                <th class="amount text-end">Rp {{ number_format($pengeluaran, 0, ',', '.') }}</th>
                                <th class="amount text-end">Rp {{ number_format($labaBersih, 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    @endif

    <div class="row">
        {{-- RINCIAN KATEGORI --}}
        <div class="col-xl-4 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0">Rincian Pengeluaran</h6>
                    <small class="text-gray-500">{{ $labelBulan }}</small>
                </div>

                <div class="card-body">
                    @forelse($rincianKategori as $namaKategori => $nominal)
                        @php
                            $persen = $pengeluaran > 0
                                ? round(($nominal / $pengeluaran) * 100, 1)
                                : 0;
                        @endphp

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="cell-title">
                                    {{ $kategori[$namaKategori] ?? ucfirst($namaKategori) }}
                                </span>

                                <span class="small text-gray-500">
                                    Rp {{ number_format($nominal, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="progress mt-1" role="progressbar"
                                 aria-label="{{ $kategori[$namaKategori] ?? $namaKategori }}"
                                 aria-valuenow="{{ $persen }}"
                                 aria-valuemin="0"
                                 aria-valuemax="100"
                                 style="height: 6px;">
                                <div class="progress-bar" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="muted mb-0">
                            Belum ada pengeluaran pada periode ini.
                        </p>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- DAFTAR PENGELUARAN --}}
        <div class="col-xl-8 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="m-0">Pengeluaran Operasional</h6>
                        <small class="text-gray-500">
                            Air, WiFi, gaji keamanan, sampah, maintenance, dan biaya lain.
                        </small>
                    </div>

                    <button type="button"
                            class="btn btn-primary btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#pengeluaranCreateModal">
                        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah
                    </button>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-cards mb-0">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Kategori</th>
                                    <th>Keterangan</th>
                                    <th class="text-end">Jumlah</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($daftarPengeluaran as $item)
                                    @php
                                        $editError = old('_form') === 'pengeluaran-edit-'.$item->id;
                                    @endphp

                                    <tr>
                                        <td data-label="Tanggal">
                                            <span class="cell-title">
                                                {{ $item->tanggal?->format('d-m-Y') ?? '-' }}
                                            </span>
                                        </td>

                                        <td data-label="Kategori">
                                            <span class="badge {{ $item->kategori_badge }}">
                                                {{ $item->kategori_label }}
                                            </span>
                                        </td>

                                        <td data-label="Keterangan">
                                            {{ $item->keterangan }}
                                        </td>

                                        <td class="amount text-end" data-label="Jumlah">
                                            Rp {{ number_format($item->jumlah, 0, ',', '.') }}
                                        </td>

                                        <td data-label="Aksi">
                                            <div class="table-actions">
                                                <button type="button"
                                                        class="btn btn-light btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#pengeluaranEditModal{{ $item->id }}">
                                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit
                                                </button>

                                                <form method="POST"
                                                      action="{{ route('admin.laporan.destroy', [
                                                          'pengeluaran' => $item,
                                                          'bulan' => $bulan,
                                                          'mode' => $mode,
                                                          'tahun' => $tahun,
                                                      ]) }}"
                                                      data-confirm="Pengeluaran {{ $item->kategori_label }} sebesar Rp {{ number_format($item->jumlah, 0, ',', '.') }} akan dihapus. Lanjutkan?"
                                                      data-confirm-title="Hapus Pengeluaran"
                                                      data-confirm-ok="Ya, hapus">
                                                    @csrf
                                                    @method('DELETE')

                                                    <button type="submit" class="btn btn-danger btn-sm">
                                                        <i class="bi bi-trash me-1" aria-hidden="true"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="empty-row">
                                        <td colspan="5" class="empty">
                                            Belum ada pengeluaran pada {{ $labelBulan }}.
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
                            <strong>{{ $daftarPengeluaran->total() }}</strong> pengeluaran
                        </span>

                        <span>
                            Total
                            <strong>Rp {{ number_format($pengeluaran, 0, ',', '.') }}</strong>
                        </span>
                    </div>

                    {{ $daftarPengeluaran->links('pagination.monochrome') }}
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL TAMBAH PENGELUARAN --}}
    <div class="modal fade"
         id="pengeluaranCreateModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="pengeluaranCreateTitle"
         aria-hidden="true"
         data-auto-open="{{ $createError ? 'true' : 'false' }}">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.laporan.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="pengeluaran-create">
                    <input type="hidden" name="periode" value="{{ $bulan }}">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <input type="hidden" name="tahun" value="{{ $tahun ?? now()->year }}">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="pengeluaranCreateTitle">Catat Pengeluaran</h5>
                            <small class="text-gray-500">Biaya operasional kos pada periode ini.</small>
                        </div>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        @include('admin.laporan.partials.form', [
                            'prefix' => 'create',
                            'item' => null,
                            'kategori' => $kategori,
                            'bulan' => $bulan,
                        ])
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT PENGELUARAN --}}
    @foreach($daftarPengeluaran as $item)
        @php
            $editError = old('_form') === 'pengeluaran-edit-'.$item->id;
        @endphp

        <div class="modal fade"
             id="pengeluaranEditModal{{ $item->id }}"
             tabindex="-1"
             role="dialog"
             aria-labelledby="pengeluaranEditTitle{{ $item->id }}"
             aria-hidden="true"
             data-auto-open="{{ $editError ? 'true' : 'false' }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.laporan.update', $item) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_form" value="pengeluaran-edit-{{ $item->id }}">
                        <input type="hidden" name="periode" value="{{ $bulan }}">
                    <input type="hidden" name="mode" value="{{ $mode }}">
                    <input type="hidden" name="tahun" value="{{ $tahun ?? now()->year }}">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="pengeluaranEditTitle{{ $item->id }}">
                                    Edit Pengeluaran
                                </h5>
                                <small class="text-gray-500">{{ $item->kategori_label }}</small>
                            </div>

                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @include('admin.laporan.partials.form', [
                                'prefix' => 'edit-'.$item->id,
                                'item' => $item,
                                'kategori' => $kategori,
                                'bulan' => $bulan,
                            ])
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

@endsection
