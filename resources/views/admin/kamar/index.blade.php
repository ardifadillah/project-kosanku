@extends('layouts.admin')

@section('title', 'Manajemen Kamar')

@section('page-title', 'Manajemen Kamar')
@section('page-subtitle', 'Kelola informasi dan ketersediaan kamar kos.')

@section('actions')
    <button type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#kamarCreateModal">
        <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Kamar
    </button>
@endsection

@section('content')

    @php
        $createError = old('_form') === 'kamar-create';
    @endphp

    {{-- STATISTIK --}}
    <div class="row">
        <x-stat-card
            icon="bi-door-open"
            label="Total Kamar"
            :value="$totalKamar"
        />

        <x-stat-card
            icon="bi-person-check"
            label="Kamar Terisi"
            :value="$kamarTerisi"
            tone="success"
        />

        <x-stat-card
            icon="bi-house-door"
            label="Kamar Kosong"
            :value="$kamarKosong"
            tone="info"
        />

        <x-stat-card
            icon="bi-tools"
            label="Maintenance"
            :value="$maintenance"
            tone="warning"
        />
    </div>

    {{-- DAFTAR KAMAR --}}
    <div class="card mb-4">
        <x-card-header title="Daftar Kamar" subtitle="Semua kamar yang terdaftar di Kosanku.">
            <div class="search-field">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search"
                       id="cariKamar"
                       class="form-control form-control-sm"
                       placeholder="Cari nomor kamar..."
                       aria-label="Cari nomor kamar">
            </div>

            <select id="filterStatusKamar" class="form-select form-select-sm w-auto" aria-label="Filter status kamar">
                <option value="">Semua status</option>
                <option value="kosong">Kosong</option>
                <option value="terisi">Terisi</option>
                <option value="maintenance">Maintenance</option>
            </select>

            <button type="button"
                    class="btn btn-primary btn-sm"
                    data-bs-toggle="modal"
                    data-bs-target="#kamarCreateModal">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah
            </button>
        </x-card-header>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-cards mb-0">
                    <thead>
                        <tr>
                            <th>Nomor Kamar</th>
                            <th>Harga / Bulan</th>
                            <th>Status</th>
                            <th>Fasilitas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($rooms as $room)
                            <tr data-kamar-row data-nomor="{{ strtolower($room->nomor_kamar) }}" data-status="{{ $room->status }}">
                                <td>
                                    <span class="cell-title">{{ $room->nomor_kamar }}</span>
                                </td>

                                <td class="amount">
                                    Rp {{ number_format($room->harga, 0, ',', '.') }}
                                </td>

                                <td>
                                    <span class="badge
                                        {{ $room->status === 'kosong' ? 'badge-success' : '' }}
                                        {{ $room->status === 'terisi' ? 'badge-primary' : '' }}
                                        {{ $room->status === 'maintenance' ? 'badge-warning' : '' }}">
                                        {{ ucfirst($room->status) }}
                                    </span>

                                    @if($room->penghuniAktif)
                                        <span class="cell-sub">
                                            Dihuni: {{ $room->penghuniAktif->nama }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    {{ implode(', ', $room->fasilitas ?? []) ?: '-' }}
                                </td>

                                <td>
                                    <div class="table-actions">
                                        <button type="button"
                                            class="btn btn-light btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#kamarEditModal{{ $room->id }}"
                                            aria-label="Edit kamar {{ $room->nomor_kamar }}">
                                        <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit
                                    </button>

                                        <form method="POST"
                                              action="{{ route('admin.kamar.destroy', $room->id) }}"
                                              data-confirm="Kamar {{ $room->nomor_kamar }} akan dihapus permanen. Lanjutkan?"
                                              data-confirm-title="Hapus Kamar"
                                              data-confirm-ok="Ya, hapus kamar">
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
                                    Belum ada data kamar.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white">
            {{ $rooms->links('pagination.monochrome') }}
        </div>
    </div>

    {{-- MODAL TAMBAH --}}
    <div class="modal fade"
         id="kamarCreateModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="kamarCreateTitle"
         aria-hidden="true"
         data-auto-open="{{ old('_form') === 'kamar-create' ? 'true' : 'false' }}">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.kamar.store') }}">
                    @csrf
                    <input type="hidden" name="_form" value="kamar-create">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="kamarCreateTitle">Tambah Kamar Baru</h5>
                            <small class="text-gray-500">Nomor kamar harus unik.</small>
                        </div>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <div class="form-grid">
                            <div class="mb-3">
                                <label for="create_nomor_kamar">
                                    Nomor Kamar <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       id="create_nomor_kamar"
                                       name="nomor_kamar"
                                       class="form-control @if($createError) @error('nomor_kamar') is-invalid @enderror @endif"
                                       value="{{ old('nomor_kamar') }}"
                                       placeholder="Contoh: A1"
                                       aria-describedby="create_nomor_kamar_error"
                                       required>

                                @if($createError)
                                    @error('nomor_kamar')
                                        <div class="invalid-feedback" id="create_nomor_kamar_error">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_harga">
                                    Harga / Bulan <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="number"
                                       id="create_harga"
                                       name="harga"
                                       class="form-control @if($createError) @error('harga') is-invalid @enderror @endif"
                                       min="0"
                                       step="0.01"
                                       value="{{ old('harga') }}"
                                       placeholder="Contoh: 800000"
                                       aria-describedby="create_harga_error"
                                       required>

                                @if($createError)
                                    @error('harga')
                                        <div class="invalid-feedback" id="create_harga_error">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_status">
                                    Status <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <select id="create_status"
                                        name="status"
                                        class="form-control @if($createError) @error('status') is-invalid @enderror @endif"
                                        aria-describedby="create_status_error"
                                        required>
                                    <option value="kosong" @selected(old('status') === 'kosong')>
                                        Kosong
                                    </option>
                                    <option value="terisi" @selected(old('status') === 'terisi')>
                                        Terisi
                                    </option>
                                    <option value="maintenance" @selected(old('status') === 'maintenance')>
                                        Maintenance
                                    </option>
                                </select>

                                @if($createError)
                                    @error('status')
                                        <div class="invalid-feedback" id="create_status_error">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_fasilitas">Fasilitas</label>
                                <input type="text"
                                       id="create_fasilitas"
                                       name="fasilitas"
                                       class="form-control @if($createError) @error('fasilitas') is-invalid @enderror @endif"
                                       value="{{ old('fasilitas') }}"
                                       placeholder="WiFi, AC, Kasur"
                                       aria-describedby="create_fasilitas_error">

                                @if($createError)
                                    @error('fasilitas')
                                        <div class="invalid-feedback" id="create_fasilitas_error">{{ $message }}</div>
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
                            <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Kamar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT --}}
    @foreach($rooms as $room)
        @php
            $editError = old('_form') === 'kamar-edit-'.$room->id;
        @endphp
        <div class="modal fade"
             id="kamarEditModal{{ $room->id }}"
             tabindex="-1"
             role="dialog"
             aria-labelledby="kamarEditTitle{{ $room->id }}"
             aria-hidden="true"
             data-auto-open="{{ old('_form') === 'kamar-edit-'.$room->id ? 'true' : 'false' }}">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.kamar.update', $room->id) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_form" value="kamar-edit-{{ $room->id }}">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="kamarEditTitle{{ $room->id }}">
                                    Edit Kamar {{ $room->nomor_kamar }}
                                </h5>
                                <small class="text-gray-500">
                                    Perbarui data kamar sesuai kondisi saat ini.
                                </small>
                            </div>

                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            @if($room->penghuniAktif)
                                <div class="alert alert-info"
                                     data-kamar="{{ $room->nomor_kamar }}"
                                     data-penghuni="{{ $room->penghuniAktif->nama }}">
                                    <strong>Kamar Sedang Diisi</strong>
                                    <p class="mb-1">
                                        Kamar {{ $room->nomor_kamar }} sedang diisi oleh
                                        <strong>{{ $room->penghuniAktif->nama }}</strong>.
                                        Harga dapat diubah untuk kenaikan sewa. Status dan data kamar lain
                                        tidak dapat diubah sebelum penghuni keluar kos.
                                    </p>
                                    <a href="{{ route('admin.penghuni.index') }}">
                                        Buka Manajemen Penghuni
                                    </a>
                                </div>
                                <input type="hidden" name="status" value="terisi">
                            @endif

                            <div class="form-grid">
                                <div class="mb-3">
                                    <label for="edit_nomor_kamar_{{ $room->id }}">
                                        Nomor Kamar <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           id="edit_nomor_kamar_{{ $room->id }}"
                                           name="nomor_kamar"
                                           class="form-control @if($editError) @error('nomor_kamar') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('nomor_kamar') : $room->nomor_kamar }}"
                                           @disabled($room->penghuniAktif)
                                           required>

                                    @if($editError)
                                        @error('nomor_kamar')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_harga_{{ $room->id }}">
                                        Harga / Bulan <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="number"
                                           id="edit_harga_{{ $room->id }}"
                                           name="harga"
                                           class="form-control @if($editError) @error('harga') is-invalid @enderror @endif"
                                           min="0"
                                           step="0.01"
                                           value="{{ $editError ? old('harga') : $room->harga }}"
                                           required>

                                    @if($editError)
                                        @error('harga')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif

                                    @if($room->penghuniAktif)
                                        @php
                                            $tagihanMendatang = $room->penghuniAktif->firstTagihanFrom(now()->format('Y-m'));
                                        @endphp
                                        @if($tagihanMendatang)
                                            <small class="text-gray-500 d-block mt-1">
                                                Harga baru berlaku mulai
                                                {{ \Carbon\Carbon::parse($tagihanMendatang->bulan.'-01')->locale('id')->translatedFormat('F Y') }}
                                                (periode pertama belum dibayar).
                                                Periode yang sudah dibayar tidak berubah.
                                            </small>
                                        @else
                                            <small class="text-gray-500 d-block mt-1">
                                                Belum ada tagihan mendatang.
                                                Harga baru akan berlaku pada tagihan berikutnya yang dibuat.
                                            </small>
                                        @endif
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_status_{{ $room->id }}">
                                        Status <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <select id="edit_status_{{ $room->id }}"
                                            name="status"
                                            class="form-control @if($editError) @error('status') is-invalid @enderror @endif"
                                            @disabled($room->penghuniAktif)
                                            required>
                                        <option value="kosong" @selected($room->status === 'kosong')>
                                            Kosong
                                        </option>
                                        <option value="terisi" @selected($room->status === 'terisi')>
                                            Terisi
                                        </option>
                                        <option value="maintenance" @selected($room->status === 'maintenance')>
                                            Maintenance
                                        </option>
                                    </select>

                                    @if($editError)
                                        @error('status')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_fasilitas_{{ $room->id }}">Fasilitas</label>
                                    <input type="text"
                                           id="edit_fasilitas_{{ $room->id }}"
                                           name="fasilitas"
                                           class="form-control @if($editError) @error('fasilitas') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('fasilitas') : implode(', ', $room->fasilitas ?? []) }}"
                                           @disabled($room->penghuniAktif)>

                                    @if($editError)
                                        @error('fasilitas')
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
                                <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach

@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
    (function () {
        const search = document.getElementById('cariKamar');
        const filter = document.getElementById('filterStatusKamar');
        const rows = document.querySelectorAll('[data-kamar-row]');

        function applyFilter() {
            const keyword = (search ? search.value : '').trim().toLowerCase();
            const status = filter ? filter.value : '';

            rows.forEach(function (row) {
                const matchKeyword = ! keyword || (row.dataset.nomor || '').includes(keyword);
                const matchStatus = ! status || row.dataset.status === status;
                row.style.display = matchKeyword && matchStatus ? '' : 'none';
            });
        }

        if (search) { search.addEventListener('input', applyFilter); }
        if (filter) { filter.addEventListener('change', applyFilter); }
    })();
</script>
@endpush
