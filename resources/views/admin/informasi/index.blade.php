@extends('layouts.admin')

@section('title', 'Manajemen Informasi')

@section('page-title', 'Manajemen Informasi')
@section('page-subtitle', 'Kelola pengumuman dan informasi seputar kos untuk penghuni.')

@section('actions')
    <button type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#informasiCreateModal">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Informasi
    </button>
@endsection

@section('content')

    @php
        $createError = old('_form') === 'informasi-create';
    @endphp

    {{-- STATISTIK --}}
    <div class="row">
        <x-stat-card
            icon="bi-megaphone"
            label="Total Informasi"
            :value="$totalInformasi"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-check2-circle"
            label="Terbit"
            :value="$totalTerbit"
            tone="success"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-file-text"
            label="Draft"
            :value="$totalDraft"
            tone="secondary"
            col="col-xl-4 col-md-12 mb-4"
        />
    </div>

    {{-- DAFTAR INFORMASI --}}
    <div class="card mb-4">
        <x-card-header title="Daftar Informasi" subtitle="Semua informasi yang pernah dibuat admin.">
            <button type="button"
                    class="btn btn-primary btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#informasiCreateModal">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah
            </button>
        </x-card-header>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-cards mb-0">
                    <thead>
                        <tr>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Publikasi</th>
                            <th>Penulis</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($informasis as $informasi)
                            @php
                                $terjadwal = $informasi->is_published
                                    && $informasi->published_at
                                    && $informasi->published_at->isFuture();

                                $statusLabel = ! $informasi->is_published
                                    ? 'Draft'
                                    : ($terjadwal ? 'Terjadwal' : 'Terbit');

                                $statusBadge = ! $informasi->is_published
                                    ? 'badge-secondary'
                                    : ($terjadwal ? 'badge-warning' : 'badge-success');
                            @endphp

                            <tr>
                                <td>
                                    <span class="cell-title">{{ $informasi->judul }}</span>
                                    <div class="cell-sub">
                                        {{ $informasi->ringkasan(110) }}
                                    </div>
                                </td>

                                <td>{{ $informasi->kategori ?: '-' }}</td>

                                <td>
                                    <span class="badge {{ $statusBadge }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>

                                <td>
                                    {{ $informasi->published_at?->format('d-m-Y H:i') ?? '-' }}
                                </td>

                                <td>{{ $informasi->user?->name ?? 'Admin' }}</td>

                                <td>
                                    <div class="table-actions">
                                        <button type="button"
                                                class="btn btn-light btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#informasiEditModal{{ $informasi->id }}"
                                                aria-label="Edit informasi {{ $informasi->judul }}">
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit
                                        </button>

                                        <form method="POST"
                                              action="{{ route('admin.informasi.destroy', $informasi->id) }}"
                                              data-confirm="Informasi &quot;{{ $informasi->judul }}&quot; akan dihapus permanen. Lanjutkan?"
                                              data-confirm-title="Hapus Informasi"
                                              data-confirm-ok="Ya, hapus informasi">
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
                                <td colspan="6" class="empty">
                                    Belum ada informasi. Tambahkan informasi pertama
                                    untuk penghuni.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white">
            {{ $informasis->links('pagination.monochrome') }}
        </div>
    </div>

    {{-- MODAL TAMBAH --}}
    <div class="modal fade"
         id="informasiCreateModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="informasiCreateTitle"
         aria-hidden="true"
         data-auto-open="{{ $createError ? 'true' : 'false' }}">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.informasi.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="informasi-create">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="informasiCreateTitle">Tambah Informasi Baru</h5>
                            <small class="text-gray-500">
                                Informasi yang diterbitkan langsung terlihat oleh penghuni.
                            </small>
                        </div>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <div class="form-grid">
                            <div class="mb-3">
                                <label for="create_judul">
                                    Judul Informasi <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       id="create_judul"
                                       name="judul"
                                       class="form-control @if($createError) @error('judul') is-invalid @enderror @endif"
                                       value="{{ old('judul') }}"
                                       placeholder="Contoh: Jadwal pembersihan area kos"
                                       required>

                                @if($createError)
                                    @error('judul')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_kategori">Kategori</label>
                                <input type="text"
                                       id="create_kategori"
                                       name="kategori"
                                       class="form-control @if($createError) @error('kategori') is-invalid @enderror @endif"
                                       value="{{ old('kategori') }}"
                                       placeholder="Contoh: Pengumuman, Aturan, Kegiatan">

                                @if($createError)
                                    @error('kategori')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_published_at">Tanggal Publikasi</label>
                                <input type="datetime-local"
                                       id="create_published_at"
                                       name="published_at"
                                       class="form-control @if($createError) @error('published_at') is-invalid @enderror @endif"
                                       value="{{ old('published_at') }}">

                                <p class="hint">
                                    Kosongkan agar informasi langsung terbit saat disimpan.
                                </p>

                                @if($createError)
                                    @error('published_at')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label>Status</label>

                                <div class="checkbox-row">
                                    <input type="checkbox"
                                           id="is_published_tambah"
                                           name="is_published"
                                           value="1"
                                           @checked(old('is_published', true))>

                                    <label for="is_published_tambah">
                                        Terbitkan informasi ini
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="create_isi">
                                Isi Informasi <span class="required-mark" aria-hidden="true">*</span>
                            </label>
                            <textarea id="create_isi"
                                      name="isi"
                                      class="form-control @if($createError) @error('isi') is-invalid @enderror @endif"
                                      style="min-height: 150px;"
                                      placeholder="Tulis isi informasi secara lengkap..."
                                      required>{{ old('isi') }}</textarea>

                            @if($createError)
                                @error('isi')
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
                            <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Informasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT --}}
    @foreach($informasis as $informasi)
        @php
            $editError = old('_form') === 'informasi-edit-'.$informasi->id;
        @endphp

        <div class="modal fade"
             id="informasiEditModal{{ $informasi->id }}"
             tabindex="-1"
             role="dialog"
             aria-labelledby="informasiEditTitle{{ $informasi->id }}"
             aria-hidden="true"
             data-auto-open="{{ $editError ? 'true' : 'false' }}">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form method="POST"
                          action="{{ route('admin.informasi.update', $informasi->id) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_form" value="informasi-edit-{{ $informasi->id }}">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="informasiEditTitle{{ $informasi->id }}">
                                    Edit Informasi · {{ $informasi->judul }}
                                </h5>
                                <small class="text-gray-500">
                                    Perbarui judul, kategori, isi, atau status publikasi.
                                </small>
                            </div>

                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            <div class="form-grid">
                                <div class="mb-3">
                                    <label for="edit_judul_{{ $informasi->id }}">
                                        Judul Informasi <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           id="edit_judul_{{ $informasi->id }}"
                                           name="judul"
                                           class="form-control @if($editError) @error('judul') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('judul') : $informasi->judul }}"
                                           required>

                                    @if($editError)
                                        @error('judul')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_kategori_{{ $informasi->id }}">Kategori</label>
                                    <input type="text"
                                           id="edit_kategori_{{ $informasi->id }}"
                                           name="kategori"
                                           class="form-control @if($editError) @error('kategori') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('kategori') : $informasi->kategori }}">

                                    @if($editError)
                                        @error('kategori')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_published_at_{{ $informasi->id }}">
                                        Tanggal Publikasi
                                    </label>
                                    <input type="datetime-local"
                                           id="edit_published_at_{{ $informasi->id }}"
                                           name="published_at"
                                           class="form-control @if($editError) @error('published_at') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('published_at') : $informasi->published_at?->format('Y-m-d\TH:i') }}">

                                    <p class="hint">
                                        Kosongkan agar informasi langsung terbit.
                                    </p>

                                    @if($editError)
                                        @error('published_at')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label>Status</label>

                                    <div class="checkbox-row">
                                        <input type="checkbox"
                                               id="is_published_edit_{{ $informasi->id }}"
                                               name="is_published"
                                               value="1"
                                               @checked($editError ? old('is_published') : $informasi->is_published)>

                                        <label for="is_published_edit_{{ $informasi->id }}">
                                            Terbitkan informasi ini
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="edit_isi_{{ $informasi->id }}">
                                    Isi Informasi <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <textarea id="edit_isi_{{ $informasi->id }}"
                                          name="isi"
                                          class="form-control @if($editError) @error('isi') is-invalid @enderror @endif"
                                          style="min-height: 150px;"
                                          required>{{ $editError ? old('isi') : $informasi->isi }}</textarea>

                                @if($editError)
                                    @error('isi')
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
                                <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

@endsection
