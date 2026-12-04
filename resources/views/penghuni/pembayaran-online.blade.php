@extends('layouts.penghuni')

@section('title', 'Pembayaran Online')

@section('page-title', 'Pembayaran Online')
@section('page-subtitle', 'Unggah bukti transfer dan pantau persetujuan admin.')

@section('content')

    <section class="hero">
        <div>
            <span class="eyebrow">Transfer Manual</span>

            <h2>Bayar kos lewat transfer bank.</h2>

            <p>
                Transfer ke rekening admin, lalu unggah foto bukti transfer.
                Admin akan memverifikasi dan mencatat pembayaran kamu.
            </p>
        </div>

        <a href="{{ route('penghuni.pembayaran') }}" class="btn btn-inverse">
            <i class="bi bi-clock-history me-1"></i> Lihat Riwayat
        </a>
    </section>

    {{-- KONFIRMASI TRANSFER --}}
    <section class="card mb-4" id="konfirmasi-transfer">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h6 class="m-0 fw-bold">Konfirmasi Transfer</h6>
                <small class="text-gray-500">
                    Sudah transfer? Unggah foto bukti transfer agar admin dapat
                    memverifikasi dan mencatat pembayaran kamu.
                </small>
            </div>

            @php
                $menunggu = $konfirmasiPembayarans->where('status', 'menunggu')->count();
            @endphp

            @if($menunggu > 0)
                <span class="badge badge-warning mt-2 mt-md-0">{{ $menunggu }} menunggu</span>
            @endif
        </div>

        <div class="card-body">
            @if($rekeningAdmins->isEmpty())
                <div class="alert alert-error mb-0">
                    Admin belum menambahkan rekening tujuan transfer. Silakan
                    hubungi admin kos terlebih dahulu.
                </div>
            @else
                <form method="POST"
                      action="{{ route('penghuni.konfirmasi.store') }}"
                      enctype="multipart/form-data">
                    @csrf

                    <div class="form-grid">
                        <div class="mb-3" style="grid-column: 1 / -1;">
                            <label>Transfer Ke Rekening</label>
                            <select name="rekening_admin_id" class="form-control" required>
                                <option value="">Pilih rekening tujuan</option>

                                @foreach($rekeningAdmins as $rekening)
                                    <option value="{{ $rekening->id }}"
                                        @selected(old('rekening_admin_id') == $rekening->id)>
                                        {{ $rekening->nama_bank }} —
                                        {{ $rekening->nomor_rekening }} —
                                        a/n {{ $rekening->atas_nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label>Nominal yang Dikirim (Rp)</label>
                            <input type="number"
                                   name="nominal"
                                   class="form-control"
                                   min="1"
                                   step="0.01"
                                   value="{{ old('nominal', $ringkasan['jumlah_tunggakan'] > 0 ? $ringkasan['jumlah_tunggakan'] : $ringkasan['harga']) }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label>Tanggal Kirim</label>
                            <input type="date"
                                   name="tanggal_kirim"
                                   class="form-control"
                                   value="{{ old('tanggal_kirim', now()->format('Y-m-d')) }}"
                                   max="{{ now()->format('Y-m-d') }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label>Dikirim Dari Bank</label>
                            <input type="text"
                                   name="bank_pengirim"
                                   class="form-control"
                                   value="{{ old('bank_pengirim') }}"
                                   placeholder="Contoh: BCA, BRI, Mandiri"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label>Atas Nama Pengirim</label>
                            <input type="text"
                                   name="nama_pengirim"
                                   class="form-control"
                                   value="{{ old('nama_pengirim', $penghuni->nama) }}"
                                   required>
                        </div>

                        <div class="mb-3">
                            <label>No. Referensi (opsional)</label>
                            <input type="text"
                                   name="no_referensi"
                                   class="form-control"
                                   value="{{ old('no_referensi') }}"
                                   placeholder="Nomor referensi dari bank">
                        </div>

                        <div class="mb-3">
                            <label>Foto Bukti Transfer</label>
                            <input type="file"
                                   name="bukti_transfer"
                                   class="form-control"
                                   accept="image/jpeg,image/png,image/webp"
                                   required>

                            <p class="hint">
                                Format JPG, PNG, atau WEBP. Maksimal 4 MB.
                            </p>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send me-1"></i> Kirim Bukti Transfer
                        </button>
                    </div>
                </form>
            @endif

        </div>
    </section>

@endsection
