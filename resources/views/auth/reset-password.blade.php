@extends('layouts.auth')

@section('title', 'Buat Password Baru')

@section('content')

    <span class="eyebrow">Password Baru</span>

    <h2>Buat password baru</h2>

    <p class="auth-sub">
        Masukkan password baru untuk akun Kosanku Anda. Gunakan minimal
        12 karakter agar akun tetap aman.
    </p>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="auth-field">
            <label for="email">Email</label>

            <input
                type="email"
                id="email"
                name="email"
                class="auth-input"
                placeholder="nama@gmail.com"
                value="{{ old('email', $email) }}"
                autocomplete="email"
                required
            >

            @error('email')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password">Password baru</label>

            <input
                type="password"
                id="password"
                name="password"
                class="auth-input"
                placeholder="Minimal 12 karakter"
                autocomplete="new-password"
                minlength="8"
                required
            >

            @error('password')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation">Ulangi password baru</label>

            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                class="auth-input"
                placeholder="Ulangi password baru"
                autocomplete="new-password"
                minlength="8"
                required
            >
        </div>

        <button type="submit" class="auth-submit">
            Simpan Password Baru
        </button>
    </form>

    <p class="auth-note">
        <strong>Link tidak berlaku?</strong>
        <a href="{{ route('password.request') }}">Minta link baru</a>.
    </p>

@endsection
