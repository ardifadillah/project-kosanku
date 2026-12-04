@extends('layouts.admin')

@section('title', 'Manajemen Penghuni')

@section('page-title', 'Manajemen Penghuni')
@section('page-subtitle', 'Kelola data penghuni, kamar, dan akun login.')

@section('actions')
    <button type="button"
            class="btn btn-primary btn-sm"
            data-bs-toggle="modal"
            data-bs-target="#penghuniCreateModal">
        <i class="bi bi-person-plus me-1" aria-hidden="true"></i> Tambah Penghuni
    </button>
@endsection

@section('content')

    @php
        $createError = old('_form') === 'penghuni-create';
    @endphp

    {{-- STATISTIK --}}
    <div class="row">
        <x-stat-card
            icon="bi-people"
            label="Penghuni Aktif"
            :value="$totalAktif"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-person-bounding-box"
            label="Penghuni Purna"
            :value="$totalPurna"
            tone="warning"
            col="col-xl-4 col-md-6 mb-4"
        />

        <x-stat-card
            icon="bi-door-open"
            label="Kamar Kosong Tersedia"
            :value="$rooms->count()"
            tone="info"
            col="col-xl-4 col-md-6 mb-4"
        />
    </div>

    {{-- TAB STATUS --}}
    <ul class="nav nav-tabs app-tabs tab-scroll mb-3" role="tablist">
        <li class="nav-item">
            <a class="nav-link {{ $status === 'aktif' ? 'active' : '' }}"
               href="{{ route('admin.penghuni.index', ['status' => 'aktif']) }}">
                <i class="bi bi-people me-1" aria-hidden="true"></i> Aktif
                <span class="badge badge-primary">{{ $totalAktif }}</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $status === 'purna' ? 'active' : '' }}"
               href="{{ route('admin.penghuni.index', ['status' => 'purna']) }}">
                <i class="bi bi-archive me-1" aria-hidden="true"></i> Purna
                <span class="badge badge-warning">{{ $totalPurna }}</span>
            </a>
        </li>
    </ul>

    {{-- DAFTAR PENGHUNI --}}
    <div class="card mb-4">
        <x-card-header
            :title="$status === 'purna' ? 'Daftar Mantan Penghuni' : 'Daftar Penghuni'"
            :subtitle="$status === 'purna' ? 'Arsip penghuni yang telah keluar kos. Riwayat pembayaran tetap tersimpan.' : 'Data penghuni aktif beserta status akun login.'">
            @if($status === 'aktif')
                <button type="button"
                        class="btn btn-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#penghuniCreateModal">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah
                </button>
            @endif
        </x-card-header>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-cards mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>WhatsApp</th>
                            <th>NIK</th>
                            <th>KTP</th>
                            <th>Akun Login</th>
                            <th>Kamar</th>
                            <th>Tanggal Masuk</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($penghunis as $penghuni)
                            <tr>
                                <td>
                                    <span class="cell-title">{{ $penghuni->nama }}</span>
                                </td>

                                <td>{{ $penghuni->no_wa }}</td>

                                <td>{{ $penghuni->nik ?: '-' }}</td>

                                <td>
                                    @if($penghuni->foto_ktp)
                                        <a href="{{ route('admin.penghuni.ktp', $penghuni->id) }}" target="_blank" rel="noopener" class="btn btn-light btn-sm">
                                            <i class="bi bi-image me-1" aria-hidden="true"></i> Lihat
                                        </a>
                                    @else
                                        <span class="text-gray-500">-</span>
                                    @endif
                                </td>

                                <td>
                                    @if($penghuni->user)
                                        <div>{{ $penghuni->user->email }}</div>
                                        <span class="badge badge-success mt-1">Aktif</span>
                                    @else
                                        <span class="text-gray-500">Belum ada akun</span>
                                    @endif
                                </td>

                                <td>{{ $penghuni->room?->nomor_kamar ?? '-' }}</td>

                                <td>
                                    {{ $penghuni->tanggal_masuk?->format('d-m-Y') ?? '-' }}
                                </td>

                                <td>
                                    @if($penghuni->status === 'purna')
                                        <span class="badge badge-warning">Purna</span>
                                        <small class="d-block text-gray-500">
                                            Keluar {{ $penghuni->tanggal_keluar?->format('d-m-Y') ?? '-' }}
                                        </small>
                                    @else
                                        <span class="badge badge-success">Aktif</span>
                                    @endif
                                </td>

                                <td>
                                    <div class="table-actions">
                                        @if($penghuni->status === 'aktif')
                                            <form method="POST"
                                                  action="{{ route('admin.penghuni.keluar', $penghuni->id) }}"
                                                  data-confirm="Penghuni {{ $penghuni->nama }} akan ditandai purna dan kamar {{ $penghuni->room?->nomor_kamar ?? '-' }} dikosongkan. Riwayat pembayaran tetap tersimpan. Lanjutkan?"
                                                  data-confirm-title="Keluar Kos"
                                                  data-confirm-ok="Ya, keluar kos">
                                                @csrf
                                                <button type="submit" class="btn btn-warning btn-sm">
                                                    <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Keluar Kos
                                                </button>
                                            </form>
                                        @endif

                                        <button type="button"
                                                class="btn btn-light btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#penghuniEditModal{{ $penghuni->id }}"
                                                aria-label="Edit penghuni {{ $penghuni->nama }}">
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> Edit
                                        </button>

                                        <form method="POST"
                                              action="{{ route('admin.penghuni.destroy', $penghuni->id) }}"
                                              data-confirm="{{ $penghuni->status === 'aktif' ? 'Penghuni '.$penghuni->nama.' akan dihapus. Kamar akan kembali berstatus kosong. Lanjutkan?' : 'Penghuni purna '.$penghuni->nama.' akan dihapus permanen beserta riwayatnya. Lanjutkan?' }}"
                                              data-confirm-title="Hapus Penghuni"
                                              data-confirm-ok="Ya, hapus penghuni">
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
                                <td colspan="10" class="empty">
                                    {{ $status === 'purna' ? 'Belum ada penghuni purna.' : 'Belum ada data penghuni.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card-footer bg-white">
            {{ $penghunis->links('pagination.monochrome') }}
        </div>
    </div>

    {{-- MODAL TAMBAH --}}
    <div class="modal fade"
         id="penghuniCreateModal"
         tabindex="-1"
         role="dialog"
         aria-labelledby="penghuniCreateTitle"
         aria-hidden="true"
         data-auto-open="{{ $createError ? 'true' : 'false' }}">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <form method="POST" action="{{ route('admin.penghuni.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="_form" value="penghuni-create">

                    <div class="modal-header">
                        <div>
                            <h5 class="modal-title" id="penghuniCreateTitle">Tambah Penghuni</h5>
                            <small class="text-gray-500">
                                Email dan password bersifat opsional untuk membuat akun login.
                            </small>
                        </div>

                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>

                    <div class="modal-body">
                        <div class="form-grid">
                            <div class="mb-3">
                                <label for="create_nama">
                                    Nama Penghuni <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       id="create_nama"
                                       name="nama"
                                       class="form-control @if($createError) @error('nama') is-invalid @enderror @endif"
                                       value="{{ old('nama') }}"
                                       required>

                                @if($createError)
                                    @error('nama')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_no_wa">
                                    Nomor WhatsApp <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="text"
                                       id="create_no_wa"
                                       name="no_wa"
                                       class="form-control @if($createError) @error('no_wa') is-invalid @enderror @endif"
                                       value="{{ old('no_wa') }}"
                                       placeholder="08xxxxxxxxxx"
                                       required>

                                @if($createError)
                                    @error('no_wa')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_nik">No. KTP / NIK</label>
                                <input type="text"
                                       id="create_nik"
                                       name="nik"
                                       inputmode="numeric"
                                       maxlength="16"
                                       class="form-control @if($createError) @error('nik') is-invalid @enderror @endif"
                                       value="{{ old('nik') }}"
                                       placeholder="16 digit NIK">

                                @if($createError)
                                    @error('nik')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_room_id">
                                    Kamar <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <select id="create_room_id"
                                        name="room_id"
                                        class="form-control @if($createError) @error('room_id') is-invalid @enderror @endif"
                                        required>
                                    <option value="">Pilih kamar kosong</option>

                                    @foreach($rooms as $room)
                                        <option value="{{ $room->id }}"
                                            @selected(old('room_id') == $room->id)>
                                            Kamar {{ $room->nomor_kamar }}
                                        </option>
                                    @endforeach
                                </select>

                                @if($createError)
                                    @error('room_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_tanggal_masuk">
                                    Tanggal Masuk <span class="required-mark" aria-hidden="true">*</span>
                                </label>
                                <input type="date"
                                       id="create_tanggal_masuk"
                                       name="tanggal_masuk"
                                       class="form-control @if($createError) @error('tanggal_masuk') is-invalid @enderror @endif"
                                       value="{{ old('tanggal_masuk') }}"
                                       required>

                                @if($createError)
                                    @error('tanggal_masuk')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3" style="grid-column: 1 / -1;">
                                <label for="create_alamat">Alamat</label>
                                <textarea id="create_alamat"
                                          name="alamat"
                                          class="form-control @if($createError) @error('alamat') is-invalid @enderror @endif"
                                          rows="3">{{ old('alamat') }}</textarea>

                                @if($createError)
                                    @error('alamat')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3" style="grid-column: 1 / -1;">
                                <label for="create_foto_ktp">Foto KTP</label>
                                <div class="ktp-upload">
                                    <i class="bi bi-credit-card-front" aria-hidden="true"></i>
                                    <span>Klik untuk memilih foto KTP (JPG/PNG/WebP, maks. 2 MB)</span>
                                    <input type="file"
                                           id="create_foto_ktp"
                                           name="foto_ktp"
                                           accept="image/jpeg,image/png,image/webp"
                                           class="form-control @if($createError) @error('foto_ktp') is-invalid @enderror @endif">
                                </div>

                                @if($createError)
                                    @error('foto_ktp')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_email">Email Akun (opsional)</label>
                                <input type="email"
                                       id="create_email"
                                       name="email"
                                       class="form-control @if($createError) @error('email') is-invalid @enderror @endif"
                                       value="{{ old('email') }}"
                                       placeholder="penghuni@example.com">

                                @if($createError)
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3">
                                <label for="create_password">Password Akun (opsional)</label>
                                <input type="password"
                                       id="create_password"
                                       name="password"
                                       class="form-control @if($createError) @error('password') is-invalid @enderror @endif"
                                       minlength="8"
                                       placeholder="Minimal 12 karakter">

                                @if($createError)
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                @endif
                            </div>

                            <div class="mb-3" style="grid-column: 1 / -1;">
                                <p class="hint">
                                    Isi email dan password sekaligus untuk membuat akun login
                                    penghuni. Kosongkan keduanya jika belum ingin membuat akun.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">
                            Batal
                        </button>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1" aria-hidden="true"></i> Simpan Penghuni
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT --}}
    @foreach($penghunis as $penghuni)
        @php
            $editError = old('_form') === 'penghuni-edit-'.$penghuni->id;
        @endphp

        <div class="modal fade"
             id="penghuniEditModal{{ $penghuni->id }}"
             tabindex="-1"
             role="dialog"
             aria-labelledby="penghuniEditTitle{{ $penghuni->id }}"
             aria-hidden="true"
             data-auto-open="{{ $editError ? 'true' : 'false' }}">
            <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                <div class="modal-content">
                    <form method="POST" action="{{ route('admin.penghuni.update', $penghuni->id) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="_form" value="penghuni-edit-{{ $penghuni->id }}">

                        <div class="modal-header">
                            <div>
                                <h5 class="modal-title" id="penghuniEditTitle{{ $penghuni->id }}">
                                    Edit Penghuni · {{ $penghuni->nama }}
                                </h5>
                                <small class="text-gray-500">
                                    Perbarui data penghuni, kamar, dan akun login.
                                </small>
                            </div>

                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>

                        <div class="modal-body">
                            <div class="form-grid">
                                <div class="mb-3">
                                    <label for="edit_nama_{{ $penghuni->id }}">
                                        Nama Penghuni <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           id="edit_nama_{{ $penghuni->id }}"
                                           name="nama"
                                           class="form-control @if($editError) @error('nama') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('nama') : $penghuni->nama }}"
                                           required>

                                    @if($editError)
                                        @error('nama')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_no_wa_{{ $penghuni->id }}">
                                        Nomor WhatsApp <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="text"
                                           id="edit_no_wa_{{ $penghuni->id }}"
                                           name="no_wa"
                                           class="form-control @if($editError) @error('no_wa') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('no_wa') : $penghuni->no_wa }}"
                                           required>

                                    @if($editError)
                                        @error('no_wa')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_nik_{{ $penghuni->id }}">No. KTP / NIK</label>
                                    <input type="text"
                                           id="edit_nik_{{ $penghuni->id }}"
                                           name="nik"
                                           inputmode="numeric"
                                           maxlength="16"
                                           class="form-control @if($editError) @error('nik') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('nik') : $penghuni->nik }}"
                                           placeholder="16 digit NIK">

                                    @if($editError)
                                        @error('nik')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_room_id_{{ $penghuni->id }}">
                                        Kamar <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <select id="edit_room_id_{{ $penghuni->id }}"
                                            name="room_id"
                                            class="form-control @if($editError) @error('room_id') is-invalid @enderror @endif"
                                            required>
                                        @if($penghuni->room)
                                            <option value="{{ $penghuni->room_id }}"
                                                @selected(! $editError || old('room_id') == $penghuni->room_id)>
                                                Kamar {{ $penghuni->room->nomor_kamar }}
                                                (saat ini)
                                            </option>
                                        @endif

                                        @foreach($rooms as $room)
                                            @if($room->id != $penghuni->room_id)
                                                <option value="{{ $room->id }}"
                                                    @selected($editError && old('room_id') == $room->id)>
                                                    Kamar {{ $room->nomor_kamar }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>

                                    @if($editError)
                                        @error('room_id')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_tanggal_masuk_{{ $penghuni->id }}">
                                        Tanggal Masuk <span class="required-mark" aria-hidden="true">*</span>
                                    </label>
                                    <input type="date"
                                           id="edit_tanggal_masuk_{{ $penghuni->id }}"
                                           name="tanggal_masuk"
                                           class="form-control @if($editError) @error('tanggal_masuk') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('tanggal_masuk') : $penghuni->tanggal_masuk?->format('Y-m-d') }}"
                                           required>

                                    @if($editError)
                                        @error('tanggal_masuk')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3" style="grid-column: 1 / -1;">
                                    <label for="edit_alamat_{{ $penghuni->id }}">Alamat</label>
                                    <textarea id="edit_alamat_{{ $penghuni->id }}"
                                              name="alamat"
                                              class="form-control @if($editError) @error('alamat') is-invalid @enderror @endif"
                                              rows="3">{{ $editError ? old('alamat') : $penghuni->alamat }}</textarea>

                                    @if($editError)
                                        @error('alamat')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3" style="grid-column: 1 / -1;">
                                    <label for="edit_foto_ktp_{{ $penghuni->id }}">Foto KTP</label>

                                    @if($penghuni->foto_ktp)
                                        <div class="mb-2">
                                            <a href="{{ route('admin.penghuni.ktp', $penghuni->id) }}" target="_blank" rel="noopener">
                                                <i class="bi bi-image me-1" aria-hidden="true"></i> Lihat KTP yang tersimpan
                                            </a>
                                        </div>
                                    @endif

                                    <div class="ktp-upload">
                                        <i class="bi bi-credit-card-front" aria-hidden="true"></i>
                                        <span>Kosongkan jika tidak ingin mengganti foto.</span>
                                        <input type="file"
                                               id="edit_foto_ktp_{{ $penghuni->id }}"
                                               name="foto_ktp"
                                               accept="image/jpeg,image/png,image/webp"
                                               class="form-control @if($editError) @error('foto_ktp') is-invalid @enderror @endif">
                                    </div>

                                    @if($editError)
                                        @error('foto_ktp')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_email_{{ $penghuni->id }}">Email Akun</label>
                                    <input type="email"
                                           id="edit_email_{{ $penghuni->id }}"
                                           name="email"
                                           class="form-control @if($editError) @error('email') is-invalid @enderror @endif"
                                           value="{{ $editError ? old('email') : $penghuni->user?->email }}"
                                           placeholder="penghuni@example.com">

                                    @if($editError)
                                        @error('email')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3">
                                    <label for="edit_password_{{ $penghuni->id }}">Password Akun</label>
                                    <input type="password"
                                           id="edit_password_{{ $penghuni->id }}"
                                           name="password"
                                           class="form-control @if($editError) @error('password') is-invalid @enderror @endif"
                                           minlength="8"
                                           placeholder="{{ $penghuni->user ? 'Kosongkan jika tidak diubah' : 'Minimal 12 karakter' }}">

                                    @if($editError)
                                        @error('password')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    @endif
                                </div>

                                <div class="mb-3" style="grid-column: 1 / -1;">
                                    <p class="hint">
                                        @if($penghuni->user)
                                            Isi password baru untuk mereset password akun
                                            penghuni.
                                        @else
                                            Isi email dan password untuk membuat akun login.
                                        @endif
                                    </p>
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

                    @if($penghuni->user)
                        <div class="modal-body border-top">
                            <h6 class="fw-bold text-danger">Zona Berbahaya</h6>
                            <p class="hint mb-2">
                                Menghapus akun login tidak menghapus data penghuni, tetapi
                                penghuni tidak bisa masuk lagi sampai akun dibuat ulang.
                            </p>

                            <form method="POST"
                                  action="{{ route('admin.penghuni.akun.destroy', $penghuni->id) }}"
                                  data-confirm="Akun login {{ $penghuni->user->email }} milik {{ $penghuni->nama }} akan dihapus. Lanjutkan?"
                                  data-confirm-title="Hapus Akun Login"
                                  data-confirm-ok="Ya, hapus akun">
                                @csrf
                                @method('DELETE')

                                <button type="submit" class="btn btn-danger btn-sm">
                                    <i class="bi bi-person-slash me-1" aria-hidden="true"></i>
                                    Hapus Akun Login
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach

@endsection
