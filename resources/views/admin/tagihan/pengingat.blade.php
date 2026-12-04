@extends('layouts.admin')

@section('title', 'Pengingat Tagihan Massal')

@section('page-title', 'Pengingat Tagihan Massal')
@section('page-subtitle', 'Buka WhatsApp untuk setiap tagihan yang belum lunas.')

@section('content')

    <div class="card mb-4">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h6 class="m-0 fw-bold">Periode {{ $labelBulan }}</h6>
                <small class="text-gray-500">
                    {{ $tagihan->count() }} tagihan belum lunas. Klik tombol
                    <strong>Buka WhatsApp</strong> pada tiap baris.
                </small>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.tagihan.index', ['bulan' => $bulan]) }}"
                   class="btn btn-light btn-sm">
                    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h6 class="m-0 fw-bold">Antrean Pengingat</h6>
            <small class="text-gray-500">
                Pengingat dicatat sebagai riwayat setelah tombol diklik.
                Sistem mencegah pengingat ganda dalam 24 jam.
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
                            <th class="text-end">Sisa</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($tagihan as $item)
                            @php
                                $model = $item['tagihan'];
                            @endphp

                            <tr>
                                <td data-label="Penghuni">
                                    <span class="cell-title">{{ $model->penghuni?->nama ?? '-' }}</span>
                                    <span class="cell-sub">{{ $model->penghuni?->no_wa ?? '-' }}</span>
                                </td>

                                <td data-label="Kamar">
                                    {{ $model->penghuni?->room?->nomor_kamar ?? '-' }}
                                </td>

                                <td data-label="Jatuh Tempo">
                                    {{ $model->jatuh_tempo?->format('d-m-Y') ?? '-' }}
                                </td>

                                <td class="amount text-end" data-label="Tagihan">
                                    Rp {{ number_format($item['jumlah'], 0, ',', '.') }}
                                </td>

                                <td class="amount text-end" data-label="Sisa">
                                    Rp {{ number_format($item['sisa'], 0, ',', '.') }}
                                </td>

                                <td data-label="Aksi">
                                    @if($item['diingatkan_pada'])
                                        <span class="badge badge-success d-block mb-1">
                                            Sudah diingatkan
                                        </span>
                                        <small class="text-gray-500">
                                            {{ $item['diingatkan_pada']->format('d-m-Y H:i') }}
                                        </small>
                                    @else
                                        <form method="POST"
                                              action="{{ route('admin.tagihan.invoice.kirim', $model) }}"
                                              target="_blank"
                                              data-wa-form>
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">
                                                <i class="bi bi-whatsapp me-1" aria-hidden="true"></i>
                                                Buka WhatsApp
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr class="empty-row">
                                <td colspan="6" class="empty">
                                    Tidak ada tagihan yang perlu diingatkan pada
                                    {{ $labelBulan }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

@endsection
