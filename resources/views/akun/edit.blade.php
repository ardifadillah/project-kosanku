@extends($layout)

@section('title', 'Pengaturan Akun')

@section('page-title', 'Pengaturan Akun')
@section('page-subtitle', 'Kelola alamat email dan keamanan password akun Anda.')

@section('content')

    @if(session('two_factor.recovery_codes'))
        <div class="alert alert-warning mb-4">
            <i class="bi bi-key me-1" aria-hidden="true"></i>
            <strong>Simpan kode pemulihan berikut</strong> — hanya ditampilkan
            sekali. Gunakan jika aplikasi authenticator Anda hilang.
            <div class="mt-2" style="font-family: monospace; word-break: break-all;">
                {{ implode('   ', session('two_factor.recovery_codes')) }}
            </div>
        </div>
    @endif

    <div class="row">

        {{-- EMAIL --}}
        <div class="col-lg-7 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        <i class="bi bi-envelope-at me-1" aria-hidden="true"></i>
                        Alamat Email
                    </h6>
                    <small class="text-gray-500">
                        Email baru harus dikonfirmasi lewat link yang dikirim ke alamat tersebut.
                    </small>
                </div>

                <div class="card-body">
                    @if($user->pending_email && $user->pending_email_expires_at?->isFuture())
                        <div class="alert alert-warning">
                            <i class="bi bi-envelope-exclamation me-1" aria-hidden="true"></i>
                            Menunggu konfirmasi: <strong>{{ $user->pending_email }}</strong>.
                            Buka link yang kami kirim ke alamat tersebut sebelum
                            {{ $user->pending_email_expires_at->format('d-m-Y H:i') }}.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('akun.email.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="form-grid">
                            <div class="mb-3" style="grid-column: 1 / -1;">
                                <label for="email">Email</label>

                                <input type="email"
                                       id="email"
                                       name="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email', $user->email) }}"
                                       autocomplete="email"
                                       required>

                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3" style="grid-column: 1 / -1;">
                                <label for="current_password">Password Saat Ini</label>

                                <input type="password"
                                       id="current_password"
                                       name="current_password"
                                       class="form-control @error('current_password') is-invalid @enderror"
                                       autocomplete="current-password"
                                       required>

                                @error('current_password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <p class="hint mb-0">
                                    Password diminta untuk memastikan perubahan email
                                    dilakukan oleh pemilik akun.
                                </p>
                            </div>
                        </div>

                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-check2 me-1" aria-hidden="true"></i>
                                Simpan Email
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- PASSWORD --}}
        <div class="col-lg-5 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                        Password
                    </h6>
                    <small class="text-gray-500">
                        Demi keamanan, password hanya diubah melalui token reset.
                    </small>
                </div>

                <div class="card-body">
                    <dl class="detail-list">
                        <div class="detail-row">
                            <dt>Email Aktif</dt>
                            <dd>{{ $user->email }}</dd>
                        </div>

                        <div class="detail-row">
                            <dt>Peran</dt>
                            <dd>{{ $user->role === 'admin' ? 'Administrator' : 'Penghuni' }}</dd>
                        </div>

                        @if($penghuni)
                            <div class="detail-row">
                                <dt>Kamar</dt>
                                <dd>{{ $penghuni->room?->nomor_kamar ?? '-' }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="alert alert-info mt-3">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Password tidak dapat diganti langsung dari halaman ini.
                        Klik tombol di bawah untuk menerima <strong>link reset
                        berisi token</strong> di email Anda.
                    </div>

                    <form method="POST" action="{{ route('akun.password.link') }}">
                        @csrf

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i>
                            Kirim Link Reset Password
                        </button>
                    </form>

                    <p class="hint mt-3 mb-0">
                        Link berlaku selama 15 menit dan hanya bisa dipakai sekali.
                        Jika email tidak masuk, periksa folder spam atau coba lagi
                        beberapa saat.
                    </p>
                </div>
            </div>
        </div>

        {{-- TWO FACTOR AUTHENTICATION --}}
        <div class="col-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <h6 class="m-0 fw-bold">
                        <i class="bi bi-shield-check me-1" aria-hidden="true"></i>
                        Autentikasi Dua Faktor (2FA)
                    </h6>
                    <small class="text-gray-500">
                        Lapisan keamanan tambahan setelah password saat login.
                    </small>
                </div>

                <div class="card-body">
                    @if($user->two_factor_enabled_at)
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                            2FA <strong>aktif</strong> sejak
                            {{ $user->two_factor_enabled_at->format('d-m-Y H:i') }}.
                        </div>

                        <form method="POST" action="{{ route('two-factor.disable') }}">
                            @csrf
                            @method('DELETE')

                            <div class="form-grid">
                                <div class="mb-3">
                                    <label for="password_2fa">Password Saat Ini</label>
                                    <input type="password"
                                           id="password_2fa"
                                           name="current_password"
                                           class="form-control @error('current_password') is-invalid @enderror"
                                           autocomplete="current-password"
                                           required>
                                    @error('current_password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="mb-3">
                                    <label for="code_2fa">Kode 2FA / Kode Pemulihan</label>
                                    <input type="text"
                                           id="code_2fa"
                                           name="code"
                                           class="form-control @error('code') is-invalid @enderror"
                                           autocomplete="one-time-code"
                                           required>
                                    @error('code')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <button type="submit" class="btn btn-outline-danger">
                                <i class="bi bi-shield-x me-1" aria-hidden="true"></i>
                                Nonaktifkan 2FA
                            </button>
                        </form>
                    @else
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                            2FA belum aktif. Aktifkan untuk melindungi akun dari
                            pencurian password.
                        </div>

                        <a href="{{ route('two-factor.setup') }}" class="btn btn-primary">
                            <i class="bi bi-shield-plus me-1" aria-hidden="true"></i>
                            Aktifkan 2FA
                        </a>
                    @endif
                </div>
            </div>
        </div>

    </div>

@endsection
