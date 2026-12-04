@extends('layouts.auth')

@section('title', 'Lupa Password')

@section('content')

    <span class="eyebrow">Lupa Password</span>

    <h2>Reset password akun</h2>

    <p class="auth-sub">
        Masukkan email yang terdaftar pada akun Kosanku. Kami akan mengirim
        tautan untuk membuat password baru ke email tersebut.
    </p>

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email terdaftar</label>

            <input
                type="email"
                id="email"
                name="email"
                class="auth-input"
                placeholder="nama@gmail.com"
                value="{{ old('email') }}"
                autocomplete="email"
                autofocus
                required
            >

            @error('email')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-submit">
            Kirim Link Reset Password
        </button>
    </form>

    <p class="auth-note">
        <strong>Ingat password?</strong>
        <a href="{{ route('login') }}">Kembali ke halaman masuk</a>.
    </p>

@endsection
