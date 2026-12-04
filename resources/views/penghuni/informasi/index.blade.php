@extends('layouts.penghuni')

@section('title', 'Informasi Kos')

@section('page-title', 'Informasi Kos')
@section('page-subtitle', 'Pengumuman dan informasi terbaru seputar kos.')

@section('content')

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h6 class="m-0 fw-bold">Informasi Terbaru</h6>
                <small class="text-gray-500">
                    Informasi berikut dipublikasikan oleh admin kos.
                </small>
            </div>

            <span class="badge badge-secondary">{{ $informasis->total() }} informasi</span>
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
                                {{ $informasi->published_at?->format('d-m-Y H:i') ?? $informasi->created_at?->format('d-m-Y H:i') }}
                            </span>
                        </div>

                        <h3>{{ $informasi->judul }}</h3>
                        <p class="info-excerpt">{{ $informasi->ringkasan(180) }}</p>
                    </a>
                @empty
                    <p class="muted mb-0">
                        Belum ada informasi yang dipublikasikan oleh admin.
                    </p>
                @endforelse
            </div>
        </div>

        @if($informasis->hasPages())
            <div class="card-footer bg-white">
                {{ $informasis->links('pagination.monochrome') }}
            </div>
        @endif
    </div>

@endsection
