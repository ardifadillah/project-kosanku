@extends('layouts.penghuni')

@section('title', $informasi->judul)

@section('page-title', 'Detail Informasi')
@section('page-subtitle', 'Informasi resmi dari admin kos.')

@section('content')

    <a href="{{ route('penghuni.informasi.index') }}" class="info-back">
        <i class="bi bi-arrow-left"></i> Kembali ke daftar informasi
    </a>

    <div class="card mb-4">
        <div class="card-body">
            <div class="info-meta">
                @if($informasi->kategori)
                    <span class="info-kategori">{{ $informasi->kategori }}</span>
                @endif

                <span class="info-date">
                    {{ $informasi->published_at?->format('d-m-Y H:i') ?? $informasi->created_at?->format('d-m-Y H:i') }}
                </span>
            </div>

            <h2 class="h4 fw-bold text-gray-800 mt-2 mb-3">
                {{ $informasi->judul }}
            </h2>

            <div class="info-body">
                {!! nl2br(e($informasi->isi)) !!}
            </div>

            @if($informasi->user)
                <p class="muted mt-4 mb-0">
                    Dipublikasikan oleh {{ $informasi->user->name }}.
                </p>
            @endif
        </div>
    </div>

    <a href="{{ route('penghuni.informasi.index') }}" class="info-back">
        <i class="bi bi-arrow-left"></i> Kembali ke daftar informasi
    </a>

@endsection
