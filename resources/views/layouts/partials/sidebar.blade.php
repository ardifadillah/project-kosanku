@php
    $role = $role ?? 'admin';
    $isAdmin = $role === 'admin';
    $user = auth()->user();

    $penghuni = $penghuni ?? null;

    $nama = $isAdmin
        ? ($user->name ?? 'Admin')
        : ($penghuni->nama ?? $user->name ?? 'Penghuni');

    $subLabel = $isAdmin
        ? 'Administrator'
        : ($penghuni?->room?->nomor_kamar
            ? 'Kamar ' . $penghuni->room->nomor_kamar
            : 'Penghuni');

    $initials = collect(explode(' ', trim($nama)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $konfirmasiMenunggu = $isAdmin
        ? \App\Models\KonfirmasiPembayaran::where('status', 'menunggu')->count()
        : 0;

    $konfirmasiMenungguPenghuni = (! $isAdmin && $penghuni)
        ? \App\Models\KonfirmasiPembayaran::where('penghuni_id', $penghuni->id)
            ->where('status', 'menunggu')
            ->count()
        : 0;

    if ($isAdmin) {
        $nav = [
            ['label' => 'Dashboard', 'url' => route('admin.dashboard'), 'icon' => 'bi-speedometer2', 'active' => request()->routeIs('admin.dashboard')],
            ['label' => 'Manajemen Kamar', 'url' => route('admin.kamar.index'), 'icon' => 'bi-door-open', 'active' => request()->routeIs('admin.kamar.*')],
            ['label' => 'Manajemen Penghuni', 'url' => route('admin.penghuni.index'), 'icon' => 'bi-people', 'active' => request()->routeIs('admin.penghuni.*')],
            ['label' => 'Manajemen Pembayaran', 'url' => route('admin.pembayaran.index'), 'icon' => 'bi-credit-card', 'active' => request()->routeIs('admin.pembayaran.*'), 'badge' => $konfirmasiMenunggu],
            ['label' => 'Tagihan Bulanan', 'url' => route('admin.tagihan.index'), 'icon' => 'bi-receipt-cutoff', 'active' => request()->routeIs('admin.tagihan.*')],
            ['label' => 'Laporan Keuangan', 'url' => route('admin.laporan.index'), 'icon' => 'bi-graph-up-arrow', 'active' => request()->routeIs('admin.laporan.*')],
            ['label' => 'Informasi / Pengumuman', 'url' => route('admin.informasi.index'), 'icon' => 'bi-megaphone', 'active' => request()->routeIs('admin.informasi.*')],
            ['label' => 'Pengaturan Akun', 'url' => route('akun.edit'), 'icon' => 'bi-gear', 'active' => request()->routeIs('akun.*')],
        ];

        $menuLabel = 'MENU ADMIN';
    } else {
        $nav = [
            ['label' => 'Dashboard', 'url' => route('penghuni.dashboard'), 'icon' => 'bi-speedometer2', 'active' => request()->routeIs('penghuni.dashboard')],
            ['label' => 'Kamar Saya', 'url' => route('penghuni.kamar'), 'icon' => 'bi-door-closed', 'active' => request()->routeIs('penghuni.kamar')],
            ['label' => 'Pembayaran Online', 'url' => route('penghuni.pembayaran-online'), 'icon' => 'bi-cloud-upload', 'active' => request()->routeIs('penghuni.pembayaran-online'), 'badge' => $konfirmasiMenungguPenghuni],
            ['label' => 'Riwayat Pembayaran', 'url' => route('penghuni.pembayaran'), 'icon' => 'bi-receipt', 'active' => request()->routeIs('penghuni.pembayaran')],
            ['label' => 'Data Saya', 'url' => route('penghuni.data'), 'icon' => 'bi-person', 'active' => request()->routeIs('penghuni.data')],
            ['label' => 'Pengumuman', 'url' => route('penghuni.informasi.index'), 'icon' => 'bi-megaphone', 'active' => request()->routeIs('penghuni.informasi.*')],
            ['label' => 'Pengaturan Akun', 'url' => route('akun.edit'), 'icon' => 'bi-gear', 'active' => request()->routeIs('akun.*')],
        ];

        $menuLabel = 'MENU PENGHUNI';
    }
@endphp

<nav class="sb-sidenav sb-sidenav-dark" id="accordionSidebar" aria-label="{{ $menuLabel }}">

    <div class="sb-sidenav-menu">
        <div class="sb-sidenav-menu-heading">{{ $menuLabel }}</div>

        <div class="nav flex-column">
            @foreach($nav as $item)
                <a href="{{ $item['url'] }}"
                   class="nav-link {{ $item['active'] ? 'active' : '' }}"
                   @if($item['active']) aria-current="page" @endif>
                    <span class="sb-nav-link-icon">
                        <i class="bi {{ $item['icon'] }}" aria-hidden="true"></i>
                    </span>

                    <span class="nav-label">{{ $item['label'] }}</span>

                    @if(! empty($item['badge']))
                        <span class="nav-badge" aria-label="{{ $item['badge'] }} menunggu">{{ $item['badge'] }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <div class="sb-sidenav-footer">
        <div class="sidebar-card">
            <div class="user-card">
                <span class="avatar" aria-hidden="true">{{ $initials }}</span>

                <span class="user-meta">
                    <strong>{{ $nama }}</strong>
                    <small>{{ $subLabel }}</small>
                </span>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="logout-btn" aria-label="Logout dari Kosanku">
                    <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </div>
</nav>
