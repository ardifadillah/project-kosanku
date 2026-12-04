/* ============================================================
   KOSANKU — Visual polish (UI v2)
   Lapisan kecil di atas theme.blade.php. Hanya memperdalam
   tekstur, bayangan, aksen, dan mikro-interaksi; tidak menyentuh
   route, controller, model, atau skema database.
   ============================================================ */

:root {
    --polish-shadow: 0 1px 0 rgba(255, 255, 255, 0.85) inset,
        0 1px 2px rgba(15, 23, 42, 0.05),
        0 14px 34px rgba(15, 23, 42, 0.07);
    --polish-shadow-hover: 0 1px 0 rgba(255, 255, 255, 0.95) inset,
        0 2px 5px rgba(15, 23, 42, 0.07),
        0 20px 46px rgba(15, 23, 42, 0.12);
    --polish-grain: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='180' height='180' viewBox='0 0 180 180'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='.85' numOctaves='3' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='180' height='180' filter='url(%23n)' opacity='.45'/%3E%3C/svg%3E");
}

/* ------------------------------------------------------------
   Kanvas: gradasi tipis + butiran halus, bukan warna solid.
   ------------------------------------------------------------ */

body.app {
    position: relative;
    z-index: 0;
    background-color: var(--canvas);
    background-image:
        radial-gradient(ellipse 60% 45% at 8% 0%, rgba(37, 99, 235, 0.055), transparent 70%),
        radial-gradient(ellipse 45% 45% at 100% 20%, rgba(14, 165, 233, 0.045), transparent 70%),
        radial-gradient(ellipse 70% 40% at 50% 100%, rgba(99, 102, 241, 0.035), transparent 70%);
    background-attachment: fixed;
}

body.app::before {
    content: '';
    position: fixed;
    inset: 0;
    z-index: -1;
    background-image: var(--polish-grain);
    background-repeat: repeat;
    background-size: 180px 180px;
    /* Tanpa filter/mix-blend-mode: noise SVG sudah abu-abu. Ini menghindari
       repaint mahal saat scroll yang bisa terasa seperti halaman berat. */
    opacity: 0.04;
    pointer-events: none;
}

/* PENTING: jangan memberi position/z-index pada #layoutSidenav.
   Semua modal Bootstrap berada di dalam #layoutSidenav. Bila elemen ini
   membentuk stacking context (mis. z-index: 1), modal ikut terkunci di
   dalamnya, sementara .modal-backdrop (z-index 1050) ditempel Bootstrap
   langsung ke <body>. Akibatnya backdrop menutupi modal: layar abu-abu,
   form tidak terlihat, dan tidak bisa ditutup. */

/* Sidebar tidak ikut polos: bayangan dalam + cahaya biru di pojok. */
#layoutSidenav_nav {
    background:
        radial-gradient(circle at 0 0, rgba(37, 99, 235, 0.18), transparent 46%),
        linear-gradient(180deg, #0F172A 0%, #111C31 62%, #12213A 100%);
}

.sb-sidenav .nav-link.active {
    box-shadow:
        0 8px 20px rgba(2, 6, 23, 0.3),
        inset 0 1px 0 rgba(255, 255, 255, 0.05);
}

/* ------------------------------------------------------------
   Header halaman: aksi kecil yang memberi identitas, bukan banner.
   ------------------------------------------------------------ */

.page-header {
    position: relative;
    padding-top: 0.35rem;
}

.page-header::before {
    content: '';
    position: absolute;
    top: -0.25rem;
    left: 0;
    width: 46px;
    height: 3px;
    border-radius: 999px;
    background: linear-gradient(90deg, var(--primary), #38BDF8);
}

.page-heading h1 {
    font-size: 1.75rem;
    font-weight: 800;
    letter-spacing: -0.035em;
}

/* ------------------------------------------------------------
   Kartu: bayangan bertingkat, radius bervariasi, hover bernyawa.
   ------------------------------------------------------------ */

.card,
.stat-card {
    border-color: rgba(203, 213, 225, 0.78);
    box-shadow: var(--polish-shadow);
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
}

/* Kartu yang berisi modal tidak boleh ditransformasi: transform membuat
   elemen menjadi containing block sehingga modal position:fixed ikut
   terpotong dan tertutup backdrop abu-abu. */
.card:not(.hero):not(:has(.modal)):hover,
.stat-card:not(:has(.modal)):hover {
    transform: translateY(-2px);
    border-color: rgba(148, 163, 184, 0.58);
    box-shadow: var(--polish-shadow-hover);
}

/* Garis aksen lama tetap ada, kini digabung dengan bayangan baru. */
.card-accent-primary,
.stat-card.tone-primary { --polish-accent: var(--primary); }
.card-accent-success,
.stat-card.tone-success { --polish-accent: var(--success); }
.card-accent-warning,
.stat-card.tone-warning { --polish-accent: var(--warning); }
.card-accent-danger,
.stat-card.tone-danger { --polish-accent: var(--danger); }
.card-accent-info,
.stat-card.tone-info { --polish-accent: var(--info); }
.card-accent-secondary,
.stat-card.tone-secondary { --polish-accent: var(--subtle); }

.card[class*="card-accent-"],
.stat-card[class*="tone-"] {
    box-shadow: inset 0 3px 0 var(--polish-accent, var(--primary)), var(--polish-shadow);
}

.card[class*="card-accent-"]:not(.hero):hover,
.stat-card[class*="tone-"]:hover {
    box-shadow: inset 0 3px 0 var(--polish-accent, var(--primary)), var(--polish-shadow-hover);
}

.card.hero {
    border-radius: 20px;
    background:
        radial-gradient(circle at 86% 8%, rgba(59, 130, 246, 0.12), transparent 42%),
        linear-gradient(135deg, #FFFFFF 0%, #F8FBFF 100%);
}

.hero-icon {
    border: 1px solid rgba(37, 99, 235, 0.14);
    box-shadow: 0 8px 18px rgba(37, 99, 235, 0.14);
}

.stat-card-icon {
    position: relative;
}

.stat-card-icon::after {
    content: '';
    position: absolute;
    inset: -4px;
    border: 1px solid currentColor;
    border-radius: 15px;
    opacity: 0.1;
}

/* ------------------------------------------------------------
   Tombol: gradien halus pada aksi utama + feedback saat ditekan.
   ------------------------------------------------------------ */

.btn {
    border-radius: 10px;
    transition: transform 0.12s ease, background 0.15s ease,
        border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}

.btn:not(:disabled):active {
    transform: scale(0.98);
}

.btn-primary {
    background: linear-gradient(180deg, #3B82F6 0%, #2563EB 100%);
    border-color: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.22);
}

.btn-primary:hover,
.btn-primary:focus {
    background: linear-gradient(180deg, #2F76EE 0%, #1D4ED8 100%);
    border-color: #1D4ED8;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.26);
}

/* ------------------------------------------------------------
   Indikator keterisian kamar (progress native, tanpa inline style).
   ------------------------------------------------------------ */

.occupancy-meter {
    margin-top: 1rem;
}

.occupancy-meter-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.4rem;
    color: var(--muted);
    font-size: 0.72rem;
    font-weight: 600;
}

.occupancy-meter-head strong {
    color: var(--text);
    font-size: 0.78rem;
    font-variant-numeric: tabular-nums;
}

.occupancy-meter-bar {
    display: block;
    width: 100%;
    height: 8px;
    margin: 0;
    appearance: none;
    border: 0;
    border-radius: 999px;
    background: var(--surface-muted);
    overflow: hidden;
}

.occupancy-meter-bar::-webkit-progress-bar {
    border-radius: 999px;
    background: var(--surface-muted);
}

.occupancy-meter-bar::-webkit-progress-value {
    border-radius: 999px;
    background: linear-gradient(90deg, var(--primary), #38BDF8);
}

.occupancy-meter-bar::-moz-progress-bar {
    border-radius: 999px;
    background: linear-gradient(90deg, var(--primary), #38BDF8);
}

/* ------------------------------------------------------------
   Tombol tutup (X) pada notifikasi aksi: pastikan ikon X
   tetap terlihat jelas di atas latar alert, tidak hilang.
   ------------------------------------------------------------ */

.alert .btn-close {
    width: 1.25rem;
    height: 1.25rem;
    opacity: 0.85;
    padding: 0.2rem;
    flex: 0 0 auto;
}

.alert .btn-close:hover {
    opacity: 1;
}

/* Tombol X pada toast aksi SweetAlert2: ukuran dan warna eksplisit
   agar tidak hilang/terpotong oleh overflow bawaan library. */
.kosanku-swal-action .swal2-close {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 1.6rem;
    height: 1.6rem;
    margin: 0.35rem;
    overflow: visible;
    color: var(--text);
    font-size: 1.35rem;
    line-height: 1;
    opacity: 0.75;
}

.kosanku-swal-action .swal2-close:hover {
    color: var(--text);
    opacity: 1;
}

/* ------------------------------------------------------------
   Auth: panel kanan ikut bertekstur, kartu login tetap jelas.
   ------------------------------------------------------------ */

.auth-panel {
    background:
        radial-gradient(circle at 18% 14%, rgba(37, 99, 235, 0.07), transparent 38%),
        radial-gradient(circle at 92% 88%, rgba(14, 165, 233, 0.06), transparent 42%),
        var(--surface-soft);
}

.auth-card {
    box-shadow:
        inset 0 3px 0 var(--primary),
        0 24px 60px rgba(15, 23, 42, 0.16),
        0 2px 6px rgba(15, 23, 42, 0.06);
}

/* ------------------------------------------------------------
   Masuk halaman: kartu naik tipis, tanpa JS dan tanpa mengunci
   state hover setelah animasi selesai.
   ------------------------------------------------------------ */

@keyframes kosankuMasuk {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Wadah yang memuat modal dikecualikan dari animasi agar modal tidak
   terjebak di dalam stacking context/containing block saat dibuka. */
#layoutSidenav_content main > .container-fluid > .card:not(:has(.modal)),
#layoutSidenav_content main > .container-fluid > .row:not(:has(.modal)) > [class*="col"] {
    animation: kosankuMasuk 0.42s cubic-bezier(0.2, 0.7, 0.2, 1) backwards;
}

#layoutSidenav_content main > .container-fluid > .card:nth-child(2),
#layoutSidenav_content main > .container-fluid > .row:nth-child(2) > [class*="col"]:nth-child(2) { animation-delay: 0.06s; }
#layoutSidenav_content main > .container-fluid > .row:nth-child(3) > [class*="col"]:nth-child(2) { animation-delay: 0.06s; }
#layoutSidenav_content main > .container-fluid > .row:nth-child(3) > [class*="col"]:nth-child(3) { animation-delay: 0.12s; }
#layoutSidenav_content main > .container-fluid > .row:nth-child(4) > [class*="col"]:nth-child(2) { animation-delay: 0.06s; }
#layoutSidenav_content main > .container-fluid > .row:nth-child(4) > [class*="col"]:nth-child(3) { animation-delay: 0.12s; }

@media (prefers-reduced-motion: reduce) {
    #layoutSidenav_content main > .container-fluid > .card,
    #layoutSidenav_content main > .container-fluid > .row > [class*="col"] {
        animation: none !important;
    }

    .card,
    .stat-card,
    .btn {
        transition: none !important;
    }

    .card:not(.hero):hover,
    .stat-card:hover,
    .btn:not(:disabled):active {
        transform: none !important;
    }
}

/* Cetak tetap bersih: tanpa tekstur, bayangan, atau animasi. */
@media print {
    body.app,
    .auth-panel {
        background: #FFFFFF !important;
    }

    body.app::before,
    .page-header::before,
    .occupancy-meter {
        display: none !important;
    }

    .card,
    .stat-card,
    .card[class*="card-accent-"],
    .stat-card[class*="tone-"] {
        box-shadow: none !important;
        transform: none !important;
        animation: none !important;
    }
}
