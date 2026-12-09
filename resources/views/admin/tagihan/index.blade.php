@extends('layouts.admin')

@section('title', 'Tagihan Bulanan')

@section('page-title', 'Tagihan Bulanan')
@section('page-subtitle', 'Buat tagihan massal, pantau pembayaran, dan siapkan pengingat.')

@section('content')

    {{-- FILTER & AKSI --}}
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET"
                  action="{{ route('admin.tagihan.index') }}"
                  class="filter-bar align-items-end">
                <div class="filter-field">
                    <label for="filter-bulan" class="filter-label">Periode Tagihan</label>

                    <input type="month"
                           id="filter-bulan"
                           name="bulan"
                           class="form-control form-control-sm"
                           value="{{ $bulan }}"
                           required>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1" aria-hidden="true"></i> Tampilkan
                    </button>

                    <a href="{{ route('admin.tagihan.index') }}" class="btn btn-light btn-sm">
                        Bulan Ini
                    </a>

                    <a href="{{ route('admin.tagihan.pengingat', ['bulan' => $bulan]) }}"
                       class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Pengingat Massal
                    </a>
                </div>
            </form>

            <hr>

            <form method="POST"
                  action="{{ route('admin.tagihan.generate') }}"
                  class="d-flex flex-wrap align-items-end gap-2"
                  data-confirm="Buat tagihan {{ $labelBulan }} untuk semua penghuni aktif? Tagihan yang sudah ada tidak akan diduplikasi."
                  data-confirm-title="Buat Tagihan Massal"
                  data-confirm-ok="Ya, buat tagihan">
                @csrf
                <input type="hidden" name="bulan" value="{{ $bulan }}">

                <div>
                    <span class="filter-label d-block">Tagihan {{ $labelBulan }}</span>
                    <small class="text-gray-500">
                        {{ $tagihan->count() }} tagihan sudah dibuat.
                        @if($belumDibuat > 0)
                            {{ $belumDibuat }} penghuni aktif belum punya tagihan.
                        @endif
                    </small>
                </div>

                <button type="submit" class="btn btn-success btn-sm ms-auto">
                    <i class="bi bi-receipt me-1" aria-hidden="true"></i>
                    Buat Tagihan Massal
                </button>
            </form>
        </div>
    </div>

    {{-- RINGKASAN --}}
    <div class="row">
        <x-stat-card
            icon="bi-receipt"
            label="Total Tagihan"
            :value="'Rp '.number_format($totalTagihan, 0, ',', '.')"
            :meta="$labelBulan"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-check2-circle"
            label="Sudah Dibayar"
            :value="'Rp '.number_format($totalDibayar, 0, ',', '.')"
            tone="success"
            :meta="$tagihan->count() - $totalBelumLunas.' tagihan lunas'"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-exclamation-circle"
            label="Sisa Tagihan"
            :value="'Rp '.number_format($totalSisa, 0, ',', '.')"
            tone="warning"
            :meta="$totalBelumLunas.' tagihan belum lunas'"
            col="col-xl-4 col-md-12 mb-4"
        />
    </div>

    {{-- DAFTAR TAGIHAN --}}
    <div class="card">
        <div class="card-header">
            <h6 class="m-0 fw-bold">Daftar Tagihan {{ $labelBulan }}</h6>
            <small class="text-gray-500">
                Nominal dikunci saat tagihan dibuat, sehingga perubahan harga kamar
                tidak mengubah tagihan yang sudah ada.
            </small>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-cards mb-0">
                    <thead>
                        <tr>
                            <th>Penghuni</th>
                            <th>Kamar</th>
                            <th>Jatuh Tempo</th>
                            <th class="text-end">Tagihan</th>
                            <th class="text-end">Dibayar</th>
                            <th class="text-end">Sisa</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($tagihan as $item)
                            @php
                                $model = $item['tagihan'];
                                $terlambat = $item['terlambat'] ?? false;
                            @endphp

                            <tr>
                                <td data-label="Penghuni">
                                    <span class="cell-title">{{ $model->penghuni?->nama ?? '-' }}</span>
                                    <span class="cell-sub">Periode {{ $bulan }}</span>
                                </td>

                                <td data-label="Kamar">
                                    {{ $model->penghuni?->room?->nomor_kamar ?? '-' }}
                                </td>

                                <td data-label="Jatuh Tempo">
                                    <span class="{{ $terlambat ? 'text-danger fw-semibold' : '' }}">
                                        {{ $model->jatuh_tempo?->format('d-m-Y') ?? '-' }}
                                    </span>
                                </td>

                                <td class="amount text-end" data-label="Tagihan">
                                    Rp {{ number_format($item['jumlah'], 0, ',', '.') }}
                                </td>

                                <td class="amount text-end" data-label="Dibayar">
                                    Rp {{ number_format($item['dibayar'], 0, ',', '.') }}
                                </td>

                                <td class="amount text-end" data-label="Sisa">
                                    Rp {{ number_format($item['sisa'], 0, ',', '.') }}
                                </td>

                                <td data-label="Status">
                                    <span class="badge {{ $item['status_badge'] }}">
                                        {{ $item['status'] }}
                                    </span>
                                    @if($terlambat)
                                        <div class="cell-sub text-danger">{{ $item['hari_telat'] }} hari telat</div>
                                    @endif
                                </td>

                                <td data-label="Aksi">
                                    @if($item['sisa'] > 0)
                                        <form method="POST"
                                              action="{{ route('admin.tagihan.invoice.kirim', $model) }}"
                                              target="_blank"
                                              data-wa-form>
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> Kirim
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-gray-500">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-row">
                                <td colspan="8" class="empty">
                                    Belum ada tagihan untuk {{ $labelBulan }}.
                                    Gunakan tombol <strong>Buat Tagihan Massal</strong> di atas.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($tagihan->isNotEmpty())
            <div class="card-footer bg-white">
                <div class="table-summary">
                    <span>
                        <strong>{{ $tagihan->count() }}</strong> tagihan
                    </span>

                    <span>
                        Total sisa
                        <strong>Rp {{ number_format($totalSisa, 0, ',', '.') }}</strong>
                    </span>
                </div>
            </div>
        @endif
    </div>

@endsection
