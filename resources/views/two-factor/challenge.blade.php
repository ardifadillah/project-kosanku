@extends('layouts.auth')

@section('title', 'Verifikasi Dua Faktor')

@section('content')

    <span class="eyebrow">Langkah Kedua</span>

    <h2>Masukkan kode verifikasi</h2>

    <p class="auth-sub">
        Password Anda sudah benar. Buka aplikasi authenticator untuk mendapat
        kode 6 digit, atau gunakan salah satu kode pemulihan yang Anda simpan.
    </p>

    <form method="POST" action="{{ route('two-factor.verify') }}">
        @csrf

        <div class="auth-field">
            <label for="code">Kode verifikasi</label>

            <input
                type="text"
                id="code"
                name="code"
                class="auth-input"
                placeholder="123456 atau AB12-CD34"
                inputmode="text"
                autocomplete="one-time-code"
                required
                autofocus
            >

            @error('code')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-submit">
            Verifikasi
        </button>
    </form>

    <p class="auth-note">
        <a href="{{ route('login') }}">Kembali ke halaman login</a>
    </p>

@endsection
