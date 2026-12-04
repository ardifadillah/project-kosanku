@extends('layouts.auth')

@section('title', 'Login')

@section('content')

    <span class="eyebrow">Selamat Datang</span>

    <h2>Masuk ke akun Anda</h2>

    <p class="auth-sub">
        Gunakan email dan password yang diberikan oleh admin kos.
    </p>

    <form method="POST" action="{{ route('login.process') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email</label>

            <input
                type="email"
                id="email"
                name="email"
                class="auth-input"
                placeholder="nama@email.com"
                value="{{ old('email') }}"
                autocomplete="username"
                autofocus
                required
            >

            @error('email')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-field">
            <div class="auth-label-row">
                <label for="password">Password</label>

                <a href="{{ route('password.request') }}" class="auth-forgot">
                    Lupa password?
                </a>
            </div>

            <div class="auth-password">
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="auth-input"
                    placeholder="Masukkan password"
                    autocomplete="current-password"
                    required
                >

                <button
                    type="button"
                    class="auth-toggle"
                    id="togglePassword"
                    aria-label="Tampilkan password"
                    aria-pressed="false"
                >
                    <svg id="eyeIcon"
                         xmlns="http://www.w3.org/2000/svg"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.8"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>

            @error('password')
                <p class="invalid-feedback d-block">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="auth-submit">
            Masuk
        </button>
    </form>

    <p class="auth-note">
        <strong>Belum punya akun?</strong>
        Akun penghuni dibuat oleh admin kos melalui menu Penghuni.
    </p>

@endsection

@push('scripts')
    <script nonce="{{ $cspNonce ?? '' }}">
        function togglePasswordVisibility() {
            const password = document.getElementById('password');
            const button = document.getElementById('togglePassword');
            const eyeIcon = document.getElementById('eyeIcon');

            if (password.type === 'password') {
                password.type = 'text';

                button.setAttribute('aria-label', 'Sembunyikan password');
                button.setAttribute('aria-pressed', 'true');

                eyeIcon.innerHTML = `
                    <path d="M3 3l18 18"/>
                    <path d="M10.6 5.1A10.9 10.9 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-3.1 3.8"/>
                    <path d="M6.2 6.2C3.5 8.1 2 12 2 12s3.5 7 10 7a10 10 0 0 0 4.2-.9"/>
                `;
            } else {
                password.type = 'password';

                button.setAttribute('aria-label', 'Tampilkan password');
                button.setAttribute('aria-pressed', 'false');

                eyeIcon.innerHTML = `
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                    <circle cx="12" cy="12" r="3"/>
                `;
            }
        }

        document.getElementById('togglePassword')
            ?.addEventListener('click', togglePasswordVisibility);
    </script>
@endpush
