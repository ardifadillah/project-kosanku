@extends('layouts.auth')

@section('title', 'Aktifkan Dua Faktor')

@section('content')

    <span class="eyebrow">Keamanan Akun</span>

    <h2>Aktifkan autentikasi dua faktor</h2>

    <p class="auth-sub">
        Masukkan rahasia di bawah ke aplikasi authenticator (Google
        Authenticator, Aegis, Microsoft Authenticator, dll.), lalu ketik
        kode 6 digit untuk mengaktifkan.
    </p>

    <div class="auth-field">
        <label for="rahasia">Rahasia akun Anda</label>

        <div id="rahasia"
             class="auth-input"
             style="font-family: monospace; letter-spacing: 1px; word-break: break-all;">
            {{ trim(chunk_split($rahasia, 4, ' ')) }}
        </div>

        <p class="hint mt-2">
            Jangan bagikan rahasia ini. Jika hilang, gunakan kode pemulihan
            yang ditampilkan setelah pengaktifan.
        </p>
    </div>

    <form method="POST" action="{{ route('two-factor.enable') }}">
        @csrf

        <div class="auth-field">
            <label for="code">Kode 6 digit dari aplikasi</label>

            <input
                type="text"
                id="code"
                name="code"
                class="auth-input"
                placeholder="123456"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                pattern="[0-9]*"
                required
            >

            @error('code')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-submit">
            Aktifkan Dua Faktor
        </button>
    </form>

    <p class="auth-note">
        Pastikan waktu perangkat Anda akurat. Kode berlaku sekitar 30 detik.
    </p>

@endsection
