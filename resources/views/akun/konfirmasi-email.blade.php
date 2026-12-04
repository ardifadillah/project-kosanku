@extends('layouts.auth')

@section('title', 'Konfirmasi Email Baru')

@section('content')

    <span class="eyebrow">Verifikasi Akun</span>

    <h2>Konfirmasi email baru</h2>

    <p class="auth-sub">
        Anda akan menjadikan <strong>{{ $email }}</strong> sebagai email login.
        Email belum berubah sampai Anda memasukkan password akun yang valid.
    </p>

    <form method="POST" action="{{ route('akun.email.konfirmasi.proses', $token) }}">
        @csrf

        <input type="hidden" name="email" value="{{ $email }}">

        <div class="auth-field">
            <label for="current_password">Password Saat Ini</label>

            <input
                type="password"
                id="current_password"
                name="current_password"
                class="auth-input"
                placeholder="Masukkan password akun Anda"
                autocomplete="current-password"
                required
            >

            @error('current_password')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-submit">
            Konfirmasi Perubahan Email
        </button>
    </form>

    <p class="auth-note">
        Kode berlaku 15 menit dan hanya bisa dipakai sekali. Jika Anda tidak
        merasa meminta perubahan ini, cukup tutup halaman ini.
    </p>

@endsection
