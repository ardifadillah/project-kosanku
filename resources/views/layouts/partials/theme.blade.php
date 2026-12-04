/* ============================================================
   KOSANKU — Design System
   Calm proptech SaaS. Bootstrap 5 base + custom tokens.
   Dimuat setelah Bootstrap CSS.
   ============================================================ */

@font-face {
    font-family: 'Plus Jakarta Sans';
    font-style: normal;
    font-weight: 400 800;
    font-display: swap;
    src: url("{{ asset('vendor/fonts/plus-jakarta-sans/plus-jakarta-sans-latin.woff2') }}") format('woff2');
}

:root {
    --canvas: #F6F8FB;
    --surface: #FFFFFF;
    --surface-soft: #F8FAFC;
    --surface-muted: #F1F5F9;
    --border: #E6EAF2;
    --border-strong: #D7DEEA;

    --text: #0F172A;
    --text-soft: #334155;
    --muted: #64748B;
    --subtle: #94A3B8;

    --primary: #2563EB;
    --primary-hover: #1D4ED8;
    --primary-soft: #EFF6FF;
    --primary-ring: rgba(37, 99, 235, 0.16);

    --success: #15803D;
    --success-soft: #ECFDF5;
    --success-line: #BBF7D0;

    --warning: #B45309;
    --warning-soft: #FFF7ED;
    --warning-line: #FED7AA;

    --danger: #B91C1C;
    --danger-soft: #FEF2F2;
    --danger-line: #FECACA;

    --info: #0369A1;
    --info-soft: #F0F9FF;
    --info-line: #BAE6FD;

    --sidebar: #0F172A;
    --sidebar-soft: #1E293B;
    --sidebar-line: rgba(148, 163, 184, 0.14);
    --sidebar-text: #B6C2D4;

    --sidebar-width: 264px;
    --sidebar-mini: 84px;
    --topbar-height: 64px;

    --radius-sm: 9px;
    --radius: 12px;
    --radius-lg: 16px;
    --font-sans: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;

    --shadow-xs: 0 1px 2px rgba(15, 23, 42, 0.04);
    --shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 12px rgba(15, 23, 42, 0.04);
    --shadow-md: 0 1px 2px rgba(15, 23, 42, 0.04), 0 12px 32px rgba(15, 23, 42, 0.08);
    --shadow-lg: 0 24px 60px rgba(15, 23, 42, 0.18);
}

/* ------------------------------------------------------------
   Base
   ------------------------------------------------------------ */

*,
*::before,
*::after {
    box-sizing: border-box;
}

html {
    min-height: 100%;
    -webkit-text-size-adjust: 100%;
}

body.app {
    margin: 0;
    min-height: 100vh;
    background: var(--canvas);
    color: var(--text);
    font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
    font-size: 0.875rem;
    line-height: 1.6;
    font-weight: 400;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
    overflow-x: hidden;
}

body.app h1,
body.app h2,
body.app h3,
body.app h4,
body.app h5,
body.app h6 {
    color: var(--text);
    font-weight: 700;
    letter-spacing: -0.015em;
    line-height: 1.3;
}

body.app p {
    margin-top: 0;
}

/* Spesifisitas rendah agar warna komponen (button, dropdown, kartu)
   tidak tertimpa oleh warna tautan dasar. */
:where(body.app) a {
    color: var(--primary);
    text-decoration: none;
    transition: color 0.15s ease;
}

:where(body.app) a:hover {
    color: var(--primary-hover);
}

body.app small {
    font-size: 0.8125rem;
}

::selection {
    background: var(--primary-ring);
}

:focus-visible {
    outline: 2px solid var(--primary);
    outline-offset: 2px;
}

/* ------------------------------------------------------------
   Utilitas kompatibilitas (dipakai sebagian view lama)
   ------------------------------------------------------------ */

.me-1 { margin-right: 0.25rem !important; }
.me-2 { margin-right: 0.5rem !important; }
.me-3 { margin-right: 1rem !important; }
.me-md-4 { margin-right: 1.5rem !important; }
.ms-1 { margin-left: 0.25rem !important; }
.ms-2 { margin-left: 0.5rem !important; }
.ms-auto { margin-left: auto !important; }
.g-0 { margin-right: 0 !important; margin-left: 0 !important; }
.g-0 > * { padding-right: 0 !important; padding-left: 0 !important; }
.fw-bold { font-weight: 700 !important; }
.text-xs { font-size: 0.75rem !important; line-height: 1.5; }
.text-kosanku,
.text-primary { color: var(--primary) !important; }
.text-gray-300 { color: var(--subtle) !important; }
.text-gray-400 { color: var(--subtle) !important; }
.text-gray-500 { color: var(--muted) !important; }
.text-gray-600 { color: var(--text-soft) !important; }
.text-gray-800 { color: var(--text) !important; }
.text-success { color: var(--success) !important; }
.text-warning { color: var(--warning) !important; }
.text-danger { color: var(--danger) !important; }
.text-info { color: var(--info) !important; }
.text-muted { color: var(--muted) !important; }
.bi-sm { font-size: 0.875em; }
.bi-fw { display: inline-block; width: 1.25em; text-align: center; }
.bi-2x { font-size: 1.5em; }
.muted { color: var(--muted) !important; }
.amount,
.nominal-input {
    font-variant-numeric: tabular-nums;
    font-feature-settings: 'tnum';
    font-weight: 600;
    white-space: nowrap;
}
.empty-row { background: transparent !important; }
.required-mark { color: var(--danger); font-weight: 700; }
.hint,
.small-note {
    display: block;
    margin-top: 0.375rem;
    color: var(--muted);
    font-size: 0.75rem;
    line-height: 1.55;
}

/* ------------------------------------------------------------
   Topbar
   ------------------------------------------------------------ */

.sb-topnav {
    position: fixed;
    inset: 0 0 auto 0;
    z-index: 1050;
    height: var(--topbar-height);
    display: flex;
    align-items: center;
    gap: 0.85rem;
    padding: 0 1.5rem;
    background: rgba(255, 255, 255, 0.94);
    backdrop-filter: saturate(160%) blur(8px);
    border-bottom: 1px solid var(--border);
}

.app-brand {
    display: inline-flex;
    align-items: center;
    gap: 0.65rem;
    margin: 0;
    padding: 0;
    color: var(--text) !important;
    font-size: 0.95rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    white-space: nowrap;
}

.app-brand:hover {
    color: var(--text) !important;
}

.brand-mark {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 10px;
    background: var(--sidebar);
    color: #fff;
    font-size: 0.95rem;
    font-weight: 800;
    letter-spacing: 0;
    box-shadow: 0 4px 10px rgba(15, 23, 42, 0.18);
}

.brand-sub {
    display: inline-block;
    padding-left: 0.7rem;
    border-left: 1px solid var(--border);
    color: var(--muted);
    font-size: 0.75rem;
    font-weight: 600;
    letter-spacing: 0.01em;
}

.brand-lockup {
    display: inline-flex;
    align-items: center;
    gap: 0.7rem;
}

.brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.25;
}

.brand-name {
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}

.brand-tagline {
    font-size: 0.72rem;
    font-weight: 500;
}

.topbar-toggle,
.sidebar-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    padding: 0;
    border: 1px solid var(--border);
    border-radius: 10px;
    background: var(--surface);
    color: var(--muted);
    font-size: 1.1rem;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.topbar-toggle:hover,
.sidebar-toggle:hover {
    border-color: var(--border-strong);
    background: var(--surface-muted);
    color: var(--text);
}

.topnav-caption {
    color: var(--muted);
    font-size: 0.8125rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.sb-topnav-user {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}

.profile-toggle {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
    padding: 0.3rem 0.55rem 0.3rem 0.3rem;
    border: 1px solid transparent;
    border-radius: 10px;
    background: transparent;
    color: var(--text);
    text-align: left;
    transition: background 0.15s ease, border-color 0.15s ease;
}

.profile-toggle:hover,
.profile-toggle:focus {
    border-color: var(--border);
    background: var(--surface-soft);
    color: var(--text);
}

.profile-toggle::after {
    margin-left: 0.1rem;
    border-top-color: var(--subtle);
}

.avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    flex: 0 0 40px;
    border-radius: 11px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}

.avatar.small {
    width: 34px;
    height: 34px;
    flex-basis: 34px;
    border-radius: 9px;
    font-size: 0.72rem;
}

.user-meta {
    display: flex;
    flex-direction: column;
    min-width: 0;
    line-height: 1.25;
}

.user-meta strong {
    overflow: hidden;
    font-size: 0.8125rem;
    font-weight: 600;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.user-meta small {
    color: var(--muted);
    font-size: 0.72rem;
    white-space: nowrap;
}

.dropdown-menu {
    min-width: 220px;
    margin-top: 0.5rem;
    padding: 0.4rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow-md);
    font-size: 0.8125rem;
}

.dropdown-header {
    padding: 0.5rem 0.65rem 0.35rem;
    color: var(--subtle);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.5rem 0.65rem;
    border-radius: 8px;
    color: var(--text-soft);
    font-weight: 500;
}

.dropdown-item:hover,
.dropdown-item:focus {
    background: var(--primary-soft);
    color: var(--primary);
}

.dropdown-item i {
    color: var(--subtle);
    font-size: 0.95rem;
}

.dropdown-item:hover i {
    color: var(--primary);
}

.dropdown-item.text-danger {
    color: var(--danger);
}

.dropdown-item.text-danger i {
    color: var(--danger);
}

.dropdown-item.text-danger:hover {
    background: var(--danger-soft);
    color: var(--danger);
}

.dropdown-divider {
    margin: 0.35rem 0.3rem;
    border-top-color: var(--border);
}

/* ------------------------------------------------------------
   Sidebar
   ------------------------------------------------------------ */

#layoutSidenav {
    min-height: 100vh;
    padding-top: var(--topbar-height);
}

#layoutSidenav_nav {
    position: fixed;
    top: var(--topbar-height);
    bottom: 0;
    left: 0;
    z-index: 1040;
    width: var(--sidebar-width);
    overflow-x: hidden;
    overflow-y: auto;
    background: var(--sidebar);
    border-right: 1px solid rgba(255, 255, 255, 0.04);
    transition: width 0.2s ease, transform 0.2s ease;
}

#layoutSidenav_content {
    display: flex;
    flex-direction: column;
    min-height: calc(100vh - var(--topbar-height));
    margin-left: var(--sidebar-width);
    transition: margin-left 0.2s ease;
}

body.sb-sidenav-toggled #layoutSidenav_nav {
    width: var(--sidebar-mini);
}

body.sb-sidenav-toggled #layoutSidenav_content {
    margin-left: var(--sidebar-mini);
}

.sb-sidenav {
    display: flex;
    flex-direction: column;
    min-height: 100%;
    width: 100%;
    background: transparent;
    color: var(--sidebar-text);
}

.sb-sidenav-menu {
    flex: 1 1 auto;
    padding: 1.25rem 0.75rem 1rem;
}

.sb-sidenav-menu-heading {
    margin: 0 0.65rem 0.7rem;
    color: #64748B;
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    white-space: nowrap;
}

.sb-sidenav .nav {
    gap: 0.15rem;
}

.sb-sidenav .nav-link {
    position: relative;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    min-height: 42px;
    padding: 0.55rem 0.75rem;
    border-radius: 9px;
    color: var(--sidebar-text);
    font-size: 0.8125rem;
    font-weight: 500;
    white-space: nowrap;
    transition: background 0.15s ease, color 0.15s ease;
}

.sb-sidenav .nav-link:hover {
    background: rgba(148, 163, 184, 0.1);
    color: #FFFFFF;
}

.sb-sidenav .nav-link.active {
    background: var(--sidebar-soft);
    color: #FFFFFF;
    font-weight: 600;
}

.sb-sidenav .nav-link.active::before {
    content: '';
    position: absolute;
    top: 10px;
    bottom: 10px;
    left: -0.75rem;
    width: 3px;
    border-radius: 0 3px 3px 0;
    background: var(--primary);
}

.sb-nav-link-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    flex: 0 0 20px;
    color: #8FA0BB;
    font-size: 1rem;
    transition: color 0.15s ease;
}

.sb-sidenav .nav-link:hover .sb-nav-link-icon,
.sb-sidenav .nav-link.active .sb-nav-link-icon {
    color: #93C5FD;
}

.nav-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 20px;
    margin-left: auto;
    padding: 0 0.35rem;
    border-radius: 6px;
    background: rgba(37, 99, 235, 0.28);
    color: #BFDBFE;
    font-size: 0.6875rem;
    font-weight: 700;
}

.sb-sidenav-footer {
    padding: 0.85rem 0.75rem 1.1rem;
    border-top: 1px solid var(--sidebar-line);
}

.sidebar-card {
    padding: 0 0.15rem;
}

.sb-sidenav .user-card {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.4rem 0.3rem 0.75rem;
}

.sb-sidenav .user-card .avatar {
    background: rgba(37, 99, 235, 0.24);
    color: #BFDBFE;
}

.sb-sidenav .user-card .user-meta strong {
    color: #F1F5F9;
}

.sb-sidenav .user-card .user-meta small {
    color: #94A3B8;
}

.logout-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    width: 100%;
    padding: 0.5rem 0.7rem;
    border: 1px solid rgba(248, 113, 113, 0.22);
    border-radius: 8px;
    background: rgba(248, 113, 113, 0.06);
    color: #FCA5A5;
    font-size: 0.78rem;
    font-weight: 600;
    transition: background 0.15s ease, color 0.15s ease;
}

.logout-btn:hover {
    background: rgba(248, 113, 113, 0.14);
    color: #FEE2E2;
}

body.sb-sidenav-toggled .sb-sidenav-menu-heading,
body.sb-sidenav-toggled .nav-link > .nav-label,
body.sb-sidenav-toggled .sb-sidenav .user-meta,
body.sb-sidenav-toggled .logout-btn span,
body.sb-sidenav-toggled .nav-badge {
    display: none !important;
}

body.sb-sidenav-toggled .sb-sidenav .nav-link {
    justify-content: center;
    padding-left: 0;
    padding-right: 0;
}

body.sb-sidenav-toggled .sb-sidenav .user-card {
    justify-content: center;
    padding-left: 0;
    padding-right: 0;
}

body.sb-sidenav-toggled .logout-btn {
    font-size: 0;
}

body.sb-sidenav-toggled .logout-btn i {
    font-size: 0.95rem;
}

/* ------------------------------------------------------------
   Halaman, breadcrumb, footer
   ------------------------------------------------------------ */

#layoutSidenav_content main {
    flex: 1 1 auto;
}

.container-fluid {
    width: 100%;
    max-width: 1480px;
    margin: 0 auto;
    padding: 1.75rem 2rem 2.5rem;
}

.page-header {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.page-heading h1 {
    margin: 0 0 0.15rem;
    font-size: 1.625rem;
    font-weight: 700;
    letter-spacing: -0.025em;
}

.page-subtitle-text {
    margin: 0 0 0.55rem;
    color: var(--muted);
    font-size: 0.8125rem;
}

.breadcrumb {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
    margin: 0;
    padding: 0;
    background: transparent;
    font-size: 0.75rem;
}

.breadcrumb-item {
    color: var(--subtle);
}

.breadcrumb-item + .breadcrumb-item::before {
    content: '/';
    padding-right: 0.35rem;
    color: var(--border-strong);
}

.breadcrumb-item a {
    color: var(--muted);
}

.breadcrumb-item a:hover {
    color: var(--primary);
}

.breadcrumb-item.active {
    color: var(--text-soft);
    font-weight: 500;
}

.page-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.sb-footer {
    border-top: 1px solid var(--border);
    background: var(--surface);
}

.sb-footer-inner {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    max-width: 1480px;
    margin: 0 auto;
    padding: 1rem 2rem;
    color: var(--subtle);
    font-size: 0.75rem;
}

.sb-footer-links {
    display: inline-flex;
    align-items: center;
    gap: 0.6rem;
}

.sb-footer-links a {
    color: var(--muted);
}

.sb-footer-links a:hover {
    color: var(--primary);
}

.dot {
    color: var(--border-strong);
}

/* ------------------------------------------------------------
   Kartu
   ------------------------------------------------------------ */

.card {
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--surface);
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}

.card.shadow {
    box-shadow: var(--shadow-sm);
}

/* Garis warna di atas kartu dashboard (tanpa menggeser layout) */
.card-accent-primary,
.stat-card.tone-primary {
    box-shadow: inset 0 4px 0 var(--primary), var(--shadow-sm);
}

.card-accent-success,
.stat-card.tone-success {
    box-shadow: inset 0 4px 0 var(--success), var(--shadow-sm);
}

.card-accent-warning,
.stat-card.tone-warning {
    box-shadow: inset 0 4px 0 var(--warning), var(--shadow-sm);
}

.card-accent-danger,
.stat-card.tone-danger {
    box-shadow: inset 0 4px 0 var(--danger), var(--shadow-sm);
}

.card-accent-info,
.stat-card.tone-info {
    box-shadow: inset 0 4px 0 var(--info), var(--shadow-sm);
}

.card-accent-secondary,
.stat-card.tone-secondary {
    box-shadow: inset 0 4px 0 var(--subtle), var(--shadow-sm);
}

.card-header {
    padding: 1.1rem 1.35rem;
    border-bottom: 1px solid var(--border);
    background: var(--surface);
    border-radius: 0 !important;
}

.card-header:first-child {
    border-radius: 0;
}

.card-body {
    padding: 1.35rem;
}

.card-title,
.card-header h6,
.card-header h5 {
    margin: 0;
    font-size: 0.9375rem;
    font-weight: 700;
    letter-spacing: -0.01em;
}

.card-header small,
.card-header .small {
    display: block;
    margin-top: 0.15rem;
    color: var(--muted);
    font-size: 0.78rem;
}

.card-footer {
    padding: 1rem 1.35rem;
    border-top: 1px solid var(--border);
    background: var(--surface);
}

.card-header .card-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
}

.card-header .card-actions > * {
    flex-shrink: 0;
}

.card-header .card-actions .search-field {
    flex: 1 1 200px;
    max-width: 260px;
}

.border-left-primary,
.border-left-success,
.border-left-info,
.border-left-warning,
.border-left-danger,
.border-left-secondary {
    border-left: 1px solid var(--border) !important;
}

/* KPI card */
.stat-card {
    display: flex;
    align-items: flex-start;
    gap: 0.9rem;
    height: 100%;
    padding: 1.15rem 1.25rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--surface);
    box-shadow: var(--shadow-sm);
}

.stat-card-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 42px;
    height: 42px;
    flex: 0 0 42px;
    border-radius: 11px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 1.15rem;
}

.stat-card-body {
    display: flex;
    flex-direction: column;
    min-width: 0;
    flex: 1 1 auto;
}

.stat-card-label {
    color: var(--muted);
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.03em;
    text-transform: uppercase;
}

.stat-card-value {
    margin-top: 0.2rem;
    color: var(--text);
    font-size: 1.5rem;
    font-weight: 700;
    letter-spacing: -0.03em;
    line-height: 1.25;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}

.stat-card-meta {
    margin-top: 0.25rem;
    color: var(--muted);
    font-size: 0.75rem;
    font-weight: 500;
}

.stat-card-meta a {
    font-weight: 600;
}

.stat-card.tone-success .stat-card-icon { background: var(--success-soft); color: var(--success); }
.stat-card.tone-warning .stat-card-icon { background: var(--warning-soft); color: var(--warning); }
.stat-card.tone-danger .stat-card-icon { background: var(--danger-soft); color: var(--danger); }
.stat-card.tone-info .stat-card-icon { background: var(--info-soft); color: var(--info); }
.stat-card.tone-secondary .stat-card-icon { background: var(--surface-muted); color: var(--text-soft); }

.income-value {
    color: var(--text);
    font-size: 1.5rem;
    font-weight: 700;
    letter-spacing: -0.03em;
    font-variant-numeric: tabular-nums;
    overflow-wrap: anywhere;
}

/* Hero */
.hero {
    padding: 1.5rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background:
        radial-gradient(circle at 100% 0%, rgba(37, 99, 235, 0.08), transparent 42%),
        linear-gradient(135deg, #FFFFFF 0%, #F8FAFF 100%);
}

section.hero {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1.25rem;
    margin-bottom: 1.5rem;
}

section.hero h2 {
    margin: 0 0 0.4rem;
    font-size: 1.25rem;
    font-weight: 700;
}

section.hero p {
    margin: 0;
    max-width: 62ch;
    color: var(--muted);
    font-size: 0.8125rem;
    line-height: 1.65;
}

.card.hero .card-body {
    padding: 1.5rem;
}

.hero .btn {
    box-shadow: none;
}

.eyebrow {
    display: block;
    margin-bottom: 0.4rem;
    color: var(--primary);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.1em;
    text-transform: uppercase;
}

.hero-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    flex: 0 0 48px;
    border-radius: 13px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 1.3rem;
}

/* ------------------------------------------------------------
   Tombol
   ------------------------------------------------------------ */

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
    min-height: 38px;
    padding: 0.45rem 0.9rem;
    border: 1px solid transparent;
    border-radius: var(--radius-sm);
    font-family: inherit;
    font-size: 0.8125rem;
    font-weight: 600;
    line-height: 1.35;
    white-space: nowrap;
    transition: background 0.15s ease, border-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
}

.btn-sm {
    min-height: 32px;
    padding: 0.3rem 0.65rem;
    font-size: 0.75rem;
}

.btn:disabled,
.btn.is-loading {
    cursor: not-allowed;
    opacity: 0.65;
}

.btn-primary {
    background: var(--primary);
    border-color: var(--primary);
    color: #fff;
    box-shadow: 0 1px 2px rgba(37, 99, 235, 0.2);
}

.btn-primary:hover,
.btn-primary:focus {
    background: var(--primary-hover);
    border-color: var(--primary-hover);
    color: #fff;
}

.btn-outline-primary {
    border-color: var(--border-strong);
    background: var(--surface);
    color: var(--primary);
}

.btn-outline-primary:hover,
.btn-outline-primary:focus {
    background: var(--primary-soft);
    border-color: #BFDBFE;
    color: var(--primary);
}

.btn-light,
.btn-secondary,
.btn-inverse {
    background: var(--surface);
    border-color: var(--border-strong);
    color: var(--text-soft);
}

.btn-light:hover,
.btn-secondary:hover,
.btn-inverse:hover {
    background: var(--surface-muted);
    border-color: var(--border-strong);
    color: var(--text);
}

/* Tombol bahaya versi tenang: merah lembut, bukan merah padat */
.btn-danger {
    background: var(--danger-soft);
    border-color: var(--danger-line);
    color: var(--danger);
}

.btn-danger:hover,
.btn-danger:focus {
    background: #FEE2E2;
    border-color: #FCA5A5;
    color: #991B1B;
}

.btn-danger-solid {
    background: #DC2626;
    border-color: #DC2626;
    color: #fff;
}

.btn-danger-solid:hover,
.btn-danger-solid:focus {
    background: #B91C1C;
    border-color: #B91C1C;
    color: #fff;
}

.btn-outline-danger {
    border-color: var(--border-strong);
    background: var(--surface);
    color: var(--danger);
}

.btn-outline-danger:hover {
    background: var(--danger-soft);
    border-color: var(--danger-line);
    color: #991B1B;
}

.btn-success {
    background: var(--success-soft);
    border-color: var(--success-line);
    color: var(--success);
}

.btn-success:hover {
    background: #DCFCE7;
    color: #166534;
}

.btn-warning {
    background: var(--warning-soft);
    border-color: var(--warning-line);
    color: var(--warning);
}

.btn-warning:hover {
    background: #FFEDD5;
    color: #92400E;
}

.btn-link {
    min-height: auto;
    padding: 0.1rem 0.25rem;
    color: var(--primary);
    box-shadow: none;
}

.btn-link:hover {
    color: var(--primary-hover);
}

.btn-icon {
    width: 32px;
    min-height: 32px;
    padding: 0;
    border-color: transparent;
    background: transparent;
    color: var(--muted);
}

.btn-icon:hover {
    background: var(--surface-muted);
    color: var(--text);
}

/* ------------------------------------------------------------
   Badge & chip
   ------------------------------------------------------------ */

.badge {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.22rem 0.55rem;
    border-radius: 999px;
    font-size: 0.72rem;
    font-weight: 600;
    letter-spacing: 0.005em;
    line-height: 1.35;
    white-space: nowrap;
}

.badge-primary { background: var(--primary-soft); color: var(--primary); }
.badge-success { background: var(--success-soft); color: var(--success); }
.badge-warning { background: var(--warning-soft); color: var(--warning); }
.badge-danger { background: var(--danger-soft); color: var(--danger); }
.badge-info { background: var(--info-soft); color: var(--info); }
.badge-secondary { background: var(--surface-muted); color: var(--text-soft); }
.badge-light { background: var(--surface-soft); color: var(--muted); }

.chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
}

.chip {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.6rem;
    border: 1px solid var(--border);
    border-radius: 999px;
    background: var(--surface-soft);
    color: var(--text-soft);
    font-size: 0.75rem;
    font-weight: 500;
}

/* ------------------------------------------------------------
   Tabel
   ------------------------------------------------------------ */

.table {
    --bs-table-bg: transparent;
    --bs-table-border-color: var(--border);
    --bs-table-hover-bg: var(--surface-soft);
    margin-bottom: 0;
    color: var(--text-soft);
    font-size: 0.8125rem;
    vertical-align: middle;
}

.table thead th {
    padding: 0.7rem 1.1rem;
    border-bottom: 1px solid var(--border);
    background: var(--surface-soft);
    color: var(--muted);
    font-size: 0.6875rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    white-space: nowrap;
}

.table tbody td {
    padding: 0.8rem 1.1rem;
    border-bottom: 1px solid #EEF2F7;
    vertical-align: middle;
}

.table tbody tr:last-child td {
    border-bottom: 0;
}

.table tbody tr:hover {
    background: var(--surface-soft);
}

.table-responsive {
    border-radius: 0;
}

.table-actions {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    flex-wrap: wrap;
}

.table-actions .btn {
    min-height: 30px;
    padding: 0.25rem 0.55rem;
    font-size: 0.72rem;
    border-color: transparent;
    background: transparent;
    color: var(--muted);
}

.table-actions .btn:hover {
    background: var(--surface-muted);
    color: var(--text);
}

.table-actions .btn-danger {
    background: transparent;
    border-color: transparent;
    color: var(--danger);
}

.table-actions .btn-danger:hover {
    background: var(--danger-soft);
    color: #991B1B;
}

.cell-title {
    display: block;
    color: var(--text);
    font-weight: 600;
}

.cell-sub {
    display: block;
    margin-top: 0.1rem;
    color: var(--muted);
    font-size: 0.75rem;
}

.empty {
    padding: 2rem 1.5rem !important;
    color: var(--muted);
    text-align: center;
}

/* ------------------------------------------------------------
   Form
   ------------------------------------------------------------ */

.mb-3 {
    margin-bottom: 1rem;
}

.form-label,
.mb-3 > label,
label {
    display: block;
    margin-bottom: 0.35rem;
    color: var(--text-soft);
    font-size: 0.78rem;
    font-weight: 600;
}

.form-control,
.form-select,
.custom-select {
    min-height: 42px;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--border-strong);
    border-radius: var(--radius-sm);
    background-color: var(--surface);
    color: var(--text);
    font-family: inherit;
    font-size: 0.8125rem;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.form-control-sm,
.form-select-sm {
    min-height: 36px;
    padding: 0.35rem 0.65rem;
    font-size: 0.78rem;
}

.form-select {
    padding-right: 2.25rem;
    background-position: right 0.7rem center;
}

.form-select-sm {
    padding-right: 2rem;
    background-position: right 0.55rem center;
}

.form-control:focus,
.form-select:focus,
.custom-select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--primary-ring);
    color: var(--text);
}

.form-control::placeholder {
    color: var(--subtle);
}

.form-control.is-invalid,
.form-select.is-invalid {
    border-color: #FCA5A5;
    background-image: none;
}

.form-control.is-invalid:focus,
.form-select.is-invalid:focus {
    box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.12);
}

.invalid-feedback {
    display: none;
    margin-top: 0.3rem;
    color: var(--danger);
    font-size: 0.75rem;
}

.is-invalid ~ .invalid-feedback,
.invalid-feedback.d-block {
    display: block;
}

.form-control-file {
    padding: 0.55rem;
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius-sm);
    background: var(--surface-soft);
}

.form-control[type="file"] {
    padding: 0.4rem 0.5rem;
    color: var(--muted);
}

.form-control[type="file"]::file-selector-button {
    margin-right: 0.75rem;
    padding: 0.35rem 0.8rem;
    border: 1px solid var(--border-strong);
    border-radius: 7px;
    background: var(--surface-muted);
    color: var(--text-soft);
    font-family: inherit;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease;
}

.form-control[type="file"]::file-selector-button:hover {
    border-color: var(--border-strong);
    background: #E2E8F0;
    color: var(--text);
}

.form-check-input {
    border-color: var(--border-strong);
}

.form-check-input:checked {
    background-color: var(--primary);
    border-color: var(--primary);
}

.form-check-label {
    font-size: 0.8125rem;
    color: var(--text-soft);
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0 1rem;
}

.form-grid .form-grid-full {
    grid-column: 1 / -1;
}

.form-actions,
.export-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.checkbox-row {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.75rem;
}

.checkbox-row .form-check-input {
    margin-top: 0;
}

.acc-label {
    margin-bottom: 0.25rem;
    color: var(--muted);
    font-size: 0.72rem;
    font-weight: 600;
}

.acc-form .nominal-input {
    min-width: 140px;
}

.edit-toggle {
    display: block;
}

.edit-toggle > summary {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.25rem 0.55rem;
    border: 1px solid var(--border);
    border-radius: 7px;
    background: var(--surface);
    color: var(--danger);
    font-size: 0.72rem;
    font-weight: 600;
    list-style: none;
    cursor: pointer;
}

.edit-toggle > summary::-webkit-details-marker {
    display: none;
}

.edit-toggle > summary:hover {
    border-color: var(--danger-line);
    background: var(--danger-soft);
}

.edit-toggle[open] > summary {
    margin-bottom: 0.5rem;
}

.edit-body {
    padding: 0.75rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--surface-soft);
}

.search-field {
    position: relative;
    display: inline-flex;
    align-items: center;
}

.search-field > i {
    position: absolute;
    left: 0.7rem;
    color: var(--subtle);
    font-size: 0.85rem;
    pointer-events: none;
}

.search-field .form-control {
    min-height: 36px;
    padding-left: 2rem;
    min-width: 210px;
}

/* ------------------------------------------------------------
   Detail list
   ------------------------------------------------------------ */

.detail-list {
    margin: 0;
}

.detail-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.65rem 0;
    border-bottom: 1px solid #EEF2F7;
}

.detail-row:last-child {
    border-bottom: 0;
    padding-bottom: 0;
}

.detail-row dt {
    color: var(--muted);
    font-size: 0.78rem;
    font-weight: 500;
}

.detail-row dd {
    margin: 0;
    color: var(--text);
    font-size: 0.8125rem;
    font-weight: 600;
    text-align: right;
}

/* ------------------------------------------------------------
   Alert, validasi
   ------------------------------------------------------------ */

.alert {
    padding: 0.85rem 1.05rem;
    border: 1px solid transparent;
    border-radius: var(--radius);
    font-size: 0.8125rem;
    line-height: 1.6;
}

.alert-success { background: var(--success-soft); border-color: var(--success-line); color: #166534; }
.alert-danger,
.alert-error { background: var(--danger-soft); border-color: var(--danger-line); color: #991B1B; }
.alert-warning { background: var(--warning-soft); border-color: var(--warning-line); color: #92400E; }
.alert-info { background: var(--info-soft); border-color: var(--info-line); color: #075985; }

.validation-summary {
    margin-bottom: 1.25rem;
    padding: 0.95rem 1.1rem;
    border: 1px solid var(--danger-line);
    border-radius: var(--radius);
    background: var(--danger-soft);
    color: #991B1B;
    font-size: 0.8125rem;
}

.validation-summary-head {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.35rem;
}

.validation-summary ul {
    margin: 0;
    padding-left: 1.2rem;
}

.validation-summary li + li {
    margin-top: 0.15rem;
}

/* Sambutan login */
.welcome-modal .modal-content {
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
}

.welcome-modal-body {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.65rem;
    padding: 2.25rem 1.75rem;
    text-align: center;
}

.welcome-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 1.75rem;
}

.welcome-title {
    margin: 0;
    color: var(--text);
    font-size: 1.25rem;
    font-weight: 700;
    letter-spacing: -0.02em;
}

.welcome-text {
    margin: 0 0 0.5rem;
    color: var(--text-soft);
    font-size: 0.9rem;
}

/* ------------------------------------------------------------
   Modal
   ------------------------------------------------------------ */

.modal-content {
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    box-shadow: var(--shadow-lg);
    overflow: hidden;
}

.modal-header {
    padding: 1.1rem 1.35rem;
    border-bottom: 1px solid var(--border);
    background: var(--surface);
}

.modal-title {
    font-size: 1rem;
    font-weight: 700;
}

.modal-title + small {
    display: block;
    margin-top: 0.15rem;
    color: var(--muted);
    font-size: 0.75rem;
}

.modal-body {
    padding: 1.35rem;
}

.modal-footer {
    padding: 0.9rem 1.35rem;
    border-top: 1px solid var(--border);
    background: var(--surface-soft);
}

.modal-backdrop.show {
    opacity: 0.4;
}

/* ------------------------------------------------------------
   Notifikasi SweetAlert2 (popup tengah login & toast aksi dari atas)
   ------------------------------------------------------------ */

.kosanku-swal-welcome .swal2-popup {
    border-radius: var(--radius-lg);
    font-family: var(--font-sans);
    max-width: 380px;
    padding: 1.5rem 1.75rem;
}

.kosanku-swal-welcome .swal2-title {
    font-size: 1.15rem;
}

.kosanku-swal-welcome .swal2-html-container,
.kosanku-swal-welcome .swal2-content {
    font-size: 0.9rem;
}

.kosanku-swal-welcome .swal2-confirm {
    padding: 0.6rem 1.25rem;
    font-size: 0.9rem;
}

.kosanku-swal-welcome .swal2-title {
    color: var(--text);
    font-weight: 700;
}

.kosanku-swal-welcome .swal2-html-container,
.kosanku-swal-welcome .swal2-content {
    color: var(--text-soft);
}

.kosanku-swal-welcome .swal2-confirm {
    background-color: var(--primary);
    border-color: var(--primary);
    color: #fff;
}

.kosanku-swal-welcome .swal2-confirm:hover {
    background-color: var(--primary-hover, #1d4ed8);
    border-color: var(--primary-hover, #1d4ed8);
}

.kosanku-swal-action .swal2-popup {
    border-radius: var(--radius);
    font-family: var(--font-sans);
    font-size: 0.875rem;
}

.kosanku-swal-action .swal2-title {
    color: var(--text);
    font-weight: 600;
    font-size: 0.9375rem;
}

.kosanku-swal-action .swal2-html-container,
.kosanku-swal-action .swal2-content {
    color: var(--text-soft);
}

.kosanku-swal-action .swal2-close {
    color: var(--subtle);
}

.kosanku-swal-action .swal2-close:hover {
    color: var(--text);
}

/* ------------------------------------------------------------
   Tab
   ------------------------------------------------------------ */

.app-tabs {
    display: flex;
    gap: 0.25rem;
    padding: 0.3rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--surface-soft);
}

.tab-scroll {
    overflow-x: auto;
    scrollbar-width: none;
}

.tab-scroll::-webkit-scrollbar { display: none; }

.app-tabs .nav-item {
    display: flex;
}

.app-tabs .nav-link {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.5rem 0.85rem;
    border: 0;
    border-radius: 8px;
    color: var(--muted);
    font-size: 0.78rem;
    font-weight: 600;
    white-space: nowrap;
}

.app-tabs .nav-link:hover { color: var(--text); }

.app-tabs .nav-link.active {
    background: var(--surface);
    color: var(--text);
    box-shadow: var(--shadow-xs);
}

.app-tabs .nav-link .badge {
    padding: 0.05rem 0.4rem;
    font-size: 0.6875rem;
}

.tab-content > .tab-pane {
    padding-top: 1.25rem;
}

/* ------------------------------------------------------------
   Loading spinner
   ------------------------------------------------------------ */

.btn-spinner {
    display: inline-block;
    width: 0.8rem;
    height: 0.8rem;
    border: 2px solid currentColor;
    border-right-color: transparent;
    border-radius: 50%;
    vertical-align: -0.1em;
    animation: btnSpin 0.6s linear infinite;
}

@keyframes btnSpin {
    to { transform: rotate(360deg); }
}

/* ------------------------------------------------------------
   Grafik
   ------------------------------------------------------------ */

.chart-line {
    position: relative;
    width: 100%;
    height: 320px;
}

.chart-empty {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    height: 100%;
    gap: 0.3rem;
    border: 1px dashed var(--border-strong);
    border-radius: var(--radius);
    background: var(--surface-soft);
    color: var(--muted);
    text-align: center;
}

.chart-empty i {
    color: var(--subtle);
    font-size: 1.75rem;
}

.chart-empty strong {
    color: var(--text-soft);
    font-size: 0.875rem;
}

.chart-empty span {
    font-size: 0.75rem;
}

.chart-note {
    margin: 0.5rem 0 0;
    color: var(--subtle);
    font-size: 0.72rem;
    text-align: center;
}

/* ------------------------------------------------------------
   Quick link & info
   ------------------------------------------------------------ */

.quick-links {
    display: grid;
    gap: 0.5rem;
}

.quick-link {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.75rem 0.85rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--surface);
    color: var(--text) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    transition: border-color 0.15s ease, background 0.15s ease;
}

.quick-link:hover {
    border-color: #BFDBFE;
    background: var(--primary-soft);
    color: var(--text) !important;
}

.quick-link > span:first-child {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.quick-link strong {
    font-size: 0.8125rem;
    font-weight: 600;
}

.quick-link > span:first-child > span {
    margin-top: 0.1rem;
    color: var(--muted);
    font-size: 0.75rem;
    font-weight: 400;
}

.quick-link .arrow {
    margin-left: auto;
    color: var(--subtle);
}

.quick-link:hover .arrow {
    color: var(--primary);
}

.info-list {
    display: grid;
    gap: 0.65rem;
}

.info-card {
    display: block;
    padding: 0.9rem 1rem;
    border: 1px solid var(--border);
    border-radius: var(--radius);
    background: var(--surface);
    color: var(--text) !important;
    transition: border-color 0.15s ease, background 0.15s ease;
}

.info-card:hover {
    border-color: #BFDBFE;
    background: var(--surface-soft);
    color: var(--text) !important;
}

.info-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.3rem;
    color: var(--muted);
    font-size: 0.72rem;
}

.info-kategori {
    display: inline-flex;
    align-items: center;
    padding: 0.15rem 0.5rem;
    border-radius: 999px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 0.68rem;
    font-weight: 600;
}

.info-date {
    color: var(--subtle);
}

.info-card h3 {
    margin: 0;
    font-size: 0.875rem;
    font-weight: 600;
}

.info-excerpt,
.info-body {
    margin: 0.3rem 0 0;
    color: var(--muted);
    font-size: 0.8125rem;
    line-height: 1.7;
}

.info-body {
    margin-top: 0;
    color: var(--text-soft);
}

.info-back {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    margin-bottom: 0.85rem;
    color: var(--muted) !important;
    font-size: 0.78rem;
    font-weight: 600;
}

.info-back:hover {
    color: var(--primary) !important;
}

/* ------------------------------------------------------------
   Pagination
   ------------------------------------------------------------ */

.pager {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
}

.pager-info {
    color: var(--muted);
    font-size: 0.75rem;
}

.pager-links {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 0.25rem;
}

.pager-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 0.55rem;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--surface);
    color: var(--muted) !important;
    font-size: 0.75rem;
    font-weight: 600;
}

.pager-link:hover {
    border-color: #BFDBFE;
    background: var(--primary-soft);
    color: var(--primary) !important;
}

.pager-link.active {
    border-color: var(--primary);
    background: var(--primary);
    color: #fff !important;
}

.pager-link.disabled {
    opacity: 0.45;
    pointer-events: none;
}

/* ------------------------------------------------------------
   Activity
   ------------------------------------------------------------ */

.activity-item {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding: 0.75rem 0;
    border-bottom: 1px solid #EEF2F7;
}

.activity-item:first-child { padding-top: 0.1rem; }
.activity-item:last-child { border-bottom: 0; padding-bottom: 0.1rem; }

.activity-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    flex: 0 0 34px;
    border-radius: 9px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 0.95rem;
}

.activity-success { background: var(--success-soft); color: var(--success); }
.activity-warning { background: var(--warning-soft); color: var(--warning); }
.activity-info { background: var(--info-soft); color: var(--info); }

.activity-content {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-width: 0;
}

.activity-title {
    color: var(--text);
    font-size: 0.8125rem;
    font-weight: 600;
}

.activity-detail {
    color: var(--muted);
    font-size: 0.75rem;
}

.activity-time {
    color: var(--subtle);
    font-size: 0.72rem;
    white-space: nowrap;
}

/* ------------------------------------------------------------
   Auth
   ------------------------------------------------------------ */

body.auth-page {
    margin: 0;
    min-height: 100vh;
    background: var(--surface);
    color: var(--text);
    font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
    font-size: 0.875rem;
    line-height: 1.6;
    -webkit-font-smoothing: antialiased;
}

body.auth-page a {
    color: var(--primary);
    text-decoration: none;
}

body.auth-page a:hover {
    color: var(--primary-hover);
}

.auth-shell {
    display: grid;
    grid-template-columns: 1.02fr 0.98fr;
    min-height: 100vh;
}

.auth-brand {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 2.5rem;
    padding: 3rem 3.25rem;
    background-color: #0F172A;
    background-image:
        linear-gradient(150deg, rgba(11, 18, 32, 0.92) 0%, rgba(15, 23, 42, 0.82) 52%, rgba(37, 99, 235, 0.62) 100%),
        radial-gradient(circle at 82% 6%, rgba(59, 130, 246, 0.28) 0%, rgba(59, 130, 246, 0) 44%),
        url("{{ asset('images/auth-kos.jpg') }}");
    background-position: center, center, center 35%;
    background-size: cover;
    background-repeat: no-repeat;
    color: #fff;
}

.auth-brand::after {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
        linear-gradient(rgba(148, 163, 184, 0.06) 1px, transparent 1px),
        linear-gradient(90deg, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
    background-size: 44px 44px;
    mask-image: radial-gradient(circle at 60% 40%, #000 0%, transparent 72%);
    pointer-events: none;
}

.auth-brand > * {
    position: relative;
    z-index: 1;
}

.auth-brand .brand-lockup {
    display: inline-flex;
    align-items: center;
    gap: 0.7rem;
}

.auth-brand .brand-name {
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: 0.04em;
}

.auth-brand .brand-tagline {
    display: block;
    font-size: 0.72rem;
}

.auth-copy {
    max-width: 30rem;
}

.auth-copy .eyebrow {
    color: #93C5FD;
}

.auth-copy h1 {
    margin: 0 0 1rem;
    color: #fff;
    font-size: 2.15rem;
    font-weight: 700;
    line-height: 1.18;
    letter-spacing: -0.035em;
}

.auth-copy p {
    margin: 0;
    color: rgba(226, 232, 240, 0.78);
    font-size: 0.875rem;
    line-height: 1.75;
}

.auth-points {
    display: grid;
    gap: 0.65rem;
    margin: 1.5rem 0 0;
    padding: 0;
    list-style: none;
}

.auth-points li {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    color: rgba(226, 232, 240, 0.88);
    font-size: 0.8125rem;
}

.auth-points i {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    flex: 0 0 22px;
    border-radius: 50%;
    background: rgba(37, 99, 235, 0.24);
    color: #93C5FD;
    font-size: 0.7rem;
}

.auth-copyright {
    color: rgba(148, 163, 184, 0.6);
    font-size: 0.72rem;
}

.auth-panel {
    display: grid;
    place-items: center;
    padding: 2.75rem 2rem;
    background: var(--surface-soft);
}

.auth-card {
    width: 100%;
    max-width: 420px;
    padding: 2rem;
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    background: var(--surface);
    box-shadow: var(--shadow-lg);
}

.auth-mobile-brand {
    display: none;
    margin-bottom: 1.5rem;
}

.auth-card h2 {
    margin: 0 0 0.35rem;
    font-size: 1.5rem;
    font-weight: 700;
    letter-spacing: -0.025em;
}

.auth-sub {
    margin: 0 0 1.6rem;
    color: var(--muted);
    font-size: 0.8125rem;
    line-height: 1.6;
}

.auth-field {
    margin-bottom: 1rem;
}

.auth-field label {
    display: block;
    margin-bottom: 0.35rem;
    color: var(--text-soft);
    font-size: 0.78rem;
    font-weight: 600;
}

.auth-input {
    width: 100%;
    min-height: 44px;
    padding: 0.6rem 0.8rem;
    border: 1px solid var(--border-strong);
    border-radius: var(--radius-sm);
    background: var(--surface);
    color: var(--text);
    font-family: inherit;
    font-size: 0.875rem;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.auth-input::placeholder {
    color: var(--subtle);
}

.auth-input:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px var(--primary-ring);
}

.auth-password {
    position: relative;
}

.auth-password input {
    padding-right: 3rem;
}

.auth-toggle {
    position: absolute;
    top: 50%;
    right: 0.4rem;
    transform: translateY(-50%);
    display: flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    padding: 0;
    border: none;
    border-radius: 7px;
    background: transparent;
    color: var(--muted);
    cursor: pointer;
}

.auth-toggle:hover {
    background: var(--surface-muted);
    color: var(--text);
}

.auth-toggle svg {
    width: 18px;
    height: 18px;
}

.auth-label-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 0.35rem;
}

.auth-label-row label {
    margin-bottom: 0;
}

.auth-forgot {
    font-size: 0.75rem;
    font-weight: 600;
}

.auth-submit {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    min-height: 44px;
    margin-top: 0.35rem;
    padding: 0.6rem 1rem;
    border: 1px solid var(--primary);
    border-radius: var(--radius-sm);
    background: var(--primary);
    color: #fff;
    font-family: inherit;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease;
}

.auth-submit:hover {
    background: var(--primary-hover);
    border-color: var(--primary-hover);
}

.auth-note {
    margin: 1.5rem 0 0;
    padding-top: 1.1rem;
    border-top: 1px solid var(--border);
    color: var(--muted);
    font-size: 0.75rem;
    line-height: 1.65;
}

.auth-note strong {
    color: var(--text-soft);
    font-weight: 600;
}

.auth-alert {
    margin-bottom: 1.1rem;
    padding: 0.75rem 0.9rem;
    border: 1px solid var(--border);
    border-left: 3px solid var(--primary);
    border-radius: var(--radius-sm);
    background: var(--surface-soft);
    color: var(--text-soft);
    font-size: 0.78rem;
    line-height: 1.55;
}

.auth-alert-success {
    border-left-color: var(--success);
    background: var(--success-soft);
    border-color: var(--success-line);
    color: #166534;
}

.auth-alert-danger {
    border-left-color: var(--danger);
    background: var(--danger-soft);
    border-color: var(--danger-line);
    color: #991B1B;
}

.auth-links {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-top: 1rem;
    font-size: 0.78rem;
}

/* ------------------------------------------------------------
   Responsif
   ------------------------------------------------------------ */

@media (max-width: 1199.98px) {
    .container-fluid { padding: 1.5rem; }
    .sb-footer-inner { padding: 1rem 1.5rem; }
    .topnav-caption { display: none; }
}

@media (max-width: 991.98px) {
    :root { --topbar-height: 60px; }

    #layoutSidenav_nav {
        width: min(300px, 84vw);
        transform: translateX(-100%);
        box-shadow: var(--shadow-lg);
    }

    body.sb-sidenav-toggled #layoutSidenav_nav {
        width: min(300px, 84vw);
        transform: translateX(0);
    }

    body.sb-sidenav-toggled #layoutSidenav_content {
        margin-left: 0;
    }

    #layoutSidenav_content { margin-left: 0; }

    body.sb-sidenav-toggled .sb-sidenav-menu-heading,
    body.sb-sidenav-toggled .nav-link > .nav-label,
    body.sb-sidenav-toggled .sb-sidenav .user-meta,
    body.sb-sidenav-toggled .logout-btn span,
    body.sb-sidenav-toggled .nav-badge {
        display: revert !important;
    }

    body.sb-sidenav-toggled .sb-sidenav .nav-link {
        justify-content: flex-start;
        padding-left: 0.75rem;
        padding-right: 0.75rem;
    }

    body.sb-sidenav-toggled .logout-btn { font-size: 0.78rem; }
    body.sb-sidenav-toggled .sb-sidenav .user-card {
        justify-content: flex-start;
        padding-left: 0.3rem;
        padding-right: 0.3rem;
    }

    .sidebar-backdrop {
        position: fixed;
        inset: var(--topbar-height) 0 0 0;
        z-index: 1035;
        background: rgba(15, 23, 42, 0.42);
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.2s ease, visibility 0.2s ease;
    }

    body.sb-sidenav-toggled .sidebar-backdrop {
        opacity: 1;
        visibility: visible;
    }

    .sb-topnav { padding: 0 1rem; gap: 0.7rem; }
    .container-fluid { padding: 1.25rem 1rem 2rem; }
    .page-header { margin-bottom: 1.25rem; }
    .form-grid { grid-template-columns: 1fr; }
    .sb-footer-inner { padding: 1rem; }

    .auth-shell { grid-template-columns: 1fr; }
    .auth-brand { display: none; }
    .auth-mobile-brand { display: block; }
    .auth-panel { min-height: 100vh; padding: 2.25rem 1.25rem; }
    .auth-card { padding: 1.5rem; }
}

@media (max-width: 767.98px) {
    body.app { font-size: 0.875rem; }
    .brand-sub { display: none; }
    .sb-topnav .app-brand { font-size: 0.88rem; }
    .profile-toggle .user-meta { display: none; }
    .page-heading h1 { font-size: 1.375rem; }
    .page-actions { width: 100%; }
    .page-actions .btn { flex: 1 1 auto; }
    .card-body { padding: 1.1rem; }
    .card-header { padding: 0.95rem 1.1rem; }
    .stat-card { padding: 1rem; }
    .stat-card-value { font-size: 1.35rem; }
    .chart-line { height: 270px; }

    table.table-cards { display: block; }
    table.table-cards thead { display: none; }
    table.table-cards tbody { display: block; }
    table.table-cards tbody tr {
        display: block;
        margin: 0.75rem;
        padding: 0.25rem 0;
        border: 1px solid var(--border);
        border-radius: var(--radius);
        background: var(--surface);
        box-shadow: var(--shadow-xs);
    }
    table.table-cards tbody tr.empty-row { box-shadow: none; }
    table.table-cards tbody td {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 1rem;
        width: 100% !important;
        padding: 0.5rem 0.85rem;
        border: 0;
        text-align: right;
        overflow-wrap: anywhere;
    }
    table.table-cards tbody td + td { border-top: 1px dashed #F1F5F9; }
    table.table-cards tbody td::before {
        content: attr(data-label);
        flex: 0 0 40%;
        color: var(--muted);
        font-size: 0.72rem;
        font-weight: 600;
        letter-spacing: 0.02em;
        text-align: left;
    }
    table.table-cards tbody td[data-label=""]::before,
    table.table-cards tbody td:not([data-label])::before { content: none; }
    table.table-cards tbody td .table-actions {
        flex-wrap: wrap;
        justify-content: flex-end;
    }
    table.table-cards tbody td[colspan] { display: block; text-align: center; }
    table.table-cards tbody td[colspan]::before { content: none; }

    .detail-row { flex-direction: column; gap: 0.1rem; }
    .detail-row dd { text-align: left; }
    .activity-item { flex-wrap: wrap; }
    .activity-time { margin-left: 44px; }
    .hero-icon { width: 42px; height: 42px; flex-basis: 42px; }
    .modal-dialog { margin: 0.75rem; }
    section.hero { padding: 1.1rem; }
}

@media (max-width: 479.98px) {
    .avatar.small { display: none; }
    .sb-topnav { padding: 0 0.75rem; }
    .card-header h6 { font-size: 0.85rem; }
    .info-meta { font-size: 0.7rem; }
    .app-tabs .nav-link { padding: 0.45rem 0.65rem; font-size: 0.74rem; }
}

/* ------------------------------------------------------------
   Kompatibilitas modul baru (tagihan, riwayat, grafik donat)
   ------------------------------------------------------------ */
.chart-doughnut {
    position: relative;
    width: 100%;
    height: 288px;
}

.chart-doughnut canvas {
    display: block;
    width: 100% !important;
    max-width: 100% !important;
    height: 100% !important;
}

.periode-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 0.35rem;
}

.periode-chip {
    display: inline-block;
    padding: 0.15rem 0.45rem;
    border-radius: 999px;
    background: var(--primary-soft);
    color: var(--primary);
    font-size: 0.7rem;
    font-weight: 600;
}

.table-summary {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 1rem;
    color: var(--muted);
    font-size: 0.78rem;
}

.table-summary strong { color: var(--text); }
.table-riwayat td,
.table-tagihan td { vertical-align: middle; }

@media print {
    .sb-topnav,
    #layoutSidenav_nav,
    .page-actions,
    .sb-footer,
    .pager { display: none !important; }
    #layoutSidenav_content { margin-left: 0; }
    .card { border: 1px solid #CBD5E1; box-shadow: none; }
}
