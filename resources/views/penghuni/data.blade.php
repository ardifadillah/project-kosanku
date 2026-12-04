@extends('layouts.penghuni')

@section('title', 'Data Saya')

@section('page-title', 'Data Saya')
@section('page-subtitle', 'Data penghuni dan akun yang terhubung dengan kos kamu.')

@section('content')

    <div class="row">

        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        <i class="bi bi-person-badge me-1"></i> Data Penghuni
                    </h6>
                    <small class="text-gray-500">
                        Pastikan data di bawah ini sudah benar.
                    </small>
                </div>

                <div class="card-body">
                    <dl class="detail-list">
                        <div class="detail-row">
                            <dt>Nama</dt>
                            <dd>{{ $penghuni->nama }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Nomor WhatsApp</dt>
                            <dd>{{ $penghuni->no_wa }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>No. KTP / NIK</dt>
                            <dd>{{ $penghuni->nik ?: '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Foto KTP</dt>
                            <dd>{{ $penghuni->foto_ktp ? 'Tersimpan di admin kos' : '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Alamat</dt>
                            <dd>{{ $penghuni->alamat ?: '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Tanggal Masuk</dt>
                            <dd>{{ $penghuni->tanggal_masuk?->format('d-m-Y') ?? '-' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        <i class="bi bi-person-lock me-1"></i> Akun Login
                    </h6>
                    <small class="text-gray-500">
                        Akun yang digunakan untuk masuk ke area penghuni.
                    </small>
                </div>

                <div class="card-body">
                    <dl class="detail-list">
                        <div class="detail-row">
                            <dt>Email</dt>
                            <dd>{{ $penghuni->user?->email ?? '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Peran</dt>
                            <dd>Penghuni</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Kamar</dt>
                            <dd>{{ $penghuni->room?->nomor_kamar ?? '-' }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Status Pembayaran</dt>
                            <dd>{{ $ringkasan['status'] }}</dd>
                        </div>
                    </dl>

                    <p class="muted mt-3 mb-0">
                        Untuk mengubah email atau password, buka menu
                        <a href="{{ route('akun.edit') }}">Pengaturan Akun</a>.
                        Perubahan data penghuni (nama, kamar, kontak) tetap
                        dilakukan oleh admin kos.
                    </p>
                </div>
            </div>
        </div>

    </div>

@endsection
