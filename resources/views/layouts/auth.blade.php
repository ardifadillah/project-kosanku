<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Akun') - Kosanku</title>

    <link rel="preload"
          href="{{ asset('vendor/fonts/plus-jakarta-sans/plus-jakarta-sans-latin.woff2') }}"
          as="font"
          type="font/woff2"
          crossorigin>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">

    <style nonce="{{ $cspNonce ?? '' }}">
        @include('layouts.partials.theme')
        @include('layouts.partials.polish')
    </style>
</head>

<body class="auth-page">

    <div class="auth-shell">

        <section class="auth-brand">
            <x-logo tone="light" />

            <div class="auth-copy">
                <span class="eyebrow">Sistem Manajemen Kos</span>

                <h1>Kelola kos dengan rapi dan terkendali.</h1>

                <p>
                    Data kamar, penghuni, pembayaran, dan informasi kos
                    dalam satu tempat yang terorganisir.
                </p>

                <ul class="auth-points">
                    <li>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        Pantau kamar dan penghuni secara real-time
                    </li>

                    <li>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        Catat pembayaran dan tunggakan otomatis
                    </li>

                    <li>
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        Sampaikan informasi langsung ke penghuni
                    </li>
                </ul>
            </div>

            <p class="auth-copyright">
                &copy; {{ date('Y') }} Kosanku. Sistem Manajemen Kos.
            </p>
        </section>

        <section class="auth-panel">
            <div class="auth-card">

                <div class="auth-mobile-brand">
                    <x-logo tone="dark" />
                </div>

                @if(session('success'))
                    <div class="auth-alert auth-alert-success" role="status">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('login_welcome'))
                    <div class="auth-alert auth-alert-success" role="status">
                        {{ session('login_welcome') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="auth-alert auth-alert-danger" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div class="auth-alert auth-alert-danger" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                @yield('content')

            </div>
        </section>

    </div>

    @stack('scripts')

</body>
</html>
