@extends('layouts.penghuni')

@section('title', 'Kamar Saya')

@section('page-title', 'Kamar Saya')
@section('page-subtitle', 'Detail kamar yang sedang kamu tempati.')

@section('actions')
    <a href="{{ route('penghuni.pembayaran') }}" class="btn btn-light btn-sm">
        <i class="bi bi-receipt me-1"></i> Riwayat Pembayaran
    </a>
@endsection

@section('content')

    <div class="row">

        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">Info Kamar</h6>
                    <small class="text-gray-500">
                        Data kamar dan harga sewa yang berlaku untuk akun kamu.
                    </small>
                </div>

                <div class="card-body">
                    <dl class="detail-list">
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
                            <dt>Status Kamar</dt>
                            <dd>
                                <span class="badge {{ $penghuni->room?->status === 'terisi' ? 'badge-success' : 'badge-secondary' }}">
                                    {{ ucfirst($penghuni->room?->status ?? '-') }}
                                </span>
                            </dd>
                        </div>

                        <div class="detail-row">
                            <dt>Tanggal Masuk</dt>
                            <dd>{{ $penghuni->tanggal_masuk?->format('d-m-Y') ?? '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Status Pembayaran</dt>
                            <dd>{{ $ringkasan['status'] }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Jatuh Tempo Berikutnya</dt>
                            <dd>{{ $ringkasan['jatuh_tempo']?->format('d-m-Y') ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">Fasilitas Kamar</h6>
                    <small class="text-gray-500">
                        Fasilitas yang tersedia di kamar kamu.
                    </small>
                </div>

                <div class="card-body">
                    @if(! empty($penghuni->room?->fasilitas))
                        <div class="chips">
                            @foreach($penghuni->room->fasilitas as $fasilitas)
                                <span class="chip">{{ $fasilitas }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="muted mb-0">Belum ada data fasilitas.</p>
                    @endif

                    @if($penghuni->room?->deskripsi)
                        <p class="muted mt-3 mb-0">
                            {{ $penghuni->room->deskripsi }}
                        </p>
                    @endif
                </div>
            </div>
        </div>

    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h6 class="fw-bold mb-2">
                <i class="bi bi-info-circle me-1"></i> Catatan
            </h6>

            <p class="muted mb-0">
                Jika ada fasilitas yang rusak atau ingin mengajukan perbaikan,
                silakan hubungi admin kos. Data kamar hanya dapat diubah oleh admin.
            </p>
        </div>
    </div>

@endsection
