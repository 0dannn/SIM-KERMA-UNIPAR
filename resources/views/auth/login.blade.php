<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - SIKERMA Universitas Parna Raya</title>

    <!-- App favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-unipar.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-unipar.png') }}">

    <!-- Google Fonts: Merriweather Sans & Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Merriweather+Sans:wght@400;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap CSS (Minia BS 5.0.2) -->
    <link href="{{ asset('partial/css/bootstrap.min.css') }}" rel="stylesheet">
    <!-- Icons CSS -->
    <link href="{{ asset('partial/css/icons.min.css') }}" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        :root {
            --base-700: #0a2140;
            --base-600: #0c294f;
            --base-500: #0f325e;
            --accent-gold: #fbbf24;
            --text-main: #1e293b;
            --text-soft: #475569;
            --border-hairline: #dbe3ee;
        }

        html,
        body {
            min-height: 100vh;
            overflow-x: hidden;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f3f6fa;
            color: var(--text-main);
            line-height: 1.55;
            display: flex;
            flex-direction: column;
        }

        h1, h2, h3, h4, .navbar-brand {
            font-family: 'Merriweather Sans', 'Plus Jakarta Sans', sans-serif;
        }

        .text-muted,
        .text-secondary {
            color: var(--text-soft) !important;
        }

        /* Navbar */
        .unipar-navbar {
            background-color: var(--base-700);
            border-bottom: 2px solid var(--accent-gold);
            padding-top: 0.55rem;
            padding-bottom: 0.55rem;
        }

        .unipar-navbar .navbar-brand {
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none;
        }

        .brand-logo-wrap {
            width: 38px;
            height: 38px;
            border-radius: 8px;
            background-color: #ffffff;
            padding: 3px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .brand-logo-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .brand-title {
            font-size: 0.98rem;
            font-weight: 800;
            letter-spacing: 0.015em;
            line-height: 1.15;
            color: #ffffff;
        }

        .brand-subtitle {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 0.75rem;
            font-weight: 500;
            color: #fde68a;
            display: block;
        }

        .unipar-navbar .nav-link {
            color: rgba(255, 255, 255, 0.88);
            font-weight: 600;
            font-size: 0.88rem;
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .unipar-navbar .nav-link:hover,
        .unipar-navbar .nav-link:focus-visible {
            color: #fde68a;
            background-color: rgba(255, 255, 255, 0.08);
        }

        .btn-nav-back {
            color: #ffffff;
            background-color: #163761;
            border: 1px solid rgba(255, 255, 255, 0.24);
            font-size: 0.84rem;
            font-weight: 600;
            padding: 0.38rem 0.85rem;
            border-radius: 7px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: background-color 0.15s ease, border-color 0.15s ease;
        }

        .btn-nav-back:hover {
            background-color: #1f487c;
            border-color: rgba(255, 255, 255, 0.45);
            color: #ffffff;
        }

        /* Quiet Breadcrumb Strip */
        .auth-breadcrumb-bar {
            background-color: #ffffff;
            border-bottom: 1px solid var(--border-hairline);
            padding: 0.5rem 0;
        }

        .auth-breadcrumb-bar .breadcrumb-item a {
            color: var(--base-500);
            font-weight: 600;
            text-decoration: none;
        }

        .auth-breadcrumb-bar .breadcrumb-item a:hover {
            text-decoration: underline;
        }

        .auth-breadcrumb-bar .breadcrumb-item.active {
            color: #475569;
            font-weight: 500;
        }

        .unit-caption {
            font-size: 0.8rem;
            color: #475569;
            font-weight: 500;
        }

        /* Centered Split Container */
        .login-main {
            flex: 1 0 auto;
            display: flex;
            align-items: center;
            padding: 1.5rem 0;
        }

        .auth-split-shell {
            max-width: 980px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 1px solid var(--border-hairline);
            border-radius: 14px;
            box-shadow: 0 12px 32px rgba(10, 33, 64, 0.08);
            overflow: hidden;
        }

        /* Left Editorial Campus Photo Panel */
        .campus-editorial-panel {
            position: relative;
            height: 100%;
            min-height: 460px;
            background-color: var(--base-700);
            background-image:
                linear-gradient(180deg, rgba(10, 33, 64, 0.18) 0%, rgba(10, 33, 64, 0.58) 42%, rgba(10, 33, 64, 0.96) 66%, #0a2140 100%),
                url("{{ asset('images/gedung-unipar.png') }}");
            background-size: cover;
            background-position: center top;
            color: #ffffff;
            padding: 2rem;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .editorial-kicker {
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #fde68a;
            margin-bottom: 0.4rem;
        }

        .editorial-title {
            font-size: 1.5rem;
            font-weight: 800;
            line-height: 1.25;
            color: #ffffff;
            margin-bottom: 0.55rem;
        }

        .editorial-desc {
            font-size: 0.9rem;
            color: #e2e8f0;
            margin-bottom: 1.15rem;
            line-height: 1.55;
        }

        .editorial-divider {
            height: 1px;
            background-color: rgba(255, 255, 255, 0.18);
            margin-bottom: 0.85rem;
        }

        .editorial-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem 1rem;
            font-size: 0.8rem;
            color: #cbd5e1;
            font-weight: 500;
        }

        .editorial-meta span {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .editorial-meta i {
            color: var(--accent-gold);
        }

        /* Right Focused Form Panel */
        .auth-form-panel {
            padding: 2rem 2.25rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-header {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            margin-bottom: 1.4rem;
        }

        .form-crest {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background-color: #f8fafc;
            border: 1px solid var(--border-hairline);
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .form-crest img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .form-header-title {
            font-size: 1.22rem;
            font-weight: 800;
            color: var(--base-700);
            margin-bottom: 0.1rem;
        }

        .form-header-sub {
            font-size: 0.84rem;
            color: var(--text-soft);
            margin-bottom: 0;
        }

        .form-label-unipar {
            font-size: 0.84rem;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }

        .input-group-unipar .input-group-text {
            background-color: #f8fafc;
            border-color: #cbd5e1;
            color: var(--base-600);
            padding: 0.55rem 0.8rem;
        }

        .input-group-unipar .form-control {
            border-color: #cbd5e1;
            color: #0f172a;
            font-size: 0.92rem;
            padding: 0.56rem 0.85rem;
        }

        .input-group-unipar .form-control::placeholder {
            color: #64748b;
        }

        .input-group-unipar .form-control:focus {
            border-color: var(--base-500);
            box-shadow: 0 0 0 0.18rem rgba(15, 50, 94, 0.14);
        }

        .btn-eye-toggle {
            background-color: #ffffff;
            border-color: #cbd5e1;
            color: #334155;
            padding: 0.55rem 0.8rem;
        }

        .btn-eye-toggle:hover,
        .btn-eye-toggle:focus-visible {
            background-color: #f1f5f9;
            color: var(--base-700);
        }

        .help-link-quiet {
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--base-500);
            text-decoration: none;
        }

        .help-link-quiet:hover {
            text-decoration: underline;
            color: var(--base-700);
        }

        .btn-login-submit {
            background-color: var(--base-700);
            border: 1px solid var(--base-700);
            color: #ffffff;
            font-weight: 700;
            font-size: 0.94rem;
            padding: 0.68rem 1.2rem;
            border-radius: 8px;
            transition: background-color 0.16s ease, border-color 0.16s ease;
        }

        .btn-login-submit:hover,
        .btn-login-submit:focus-visible {
            background-color: var(--base-500);
            border-color: var(--base-500);
            color: #ffffff;
        }

        /* Collapsible Demo Drawer */
        .demo-drawer-wrap {
            margin-top: 1.25rem;
            padding-top: 0.95rem;
            border-top: 1px solid var(--border-hairline);
        }

        .demo-toggle-btn {
            background: transparent;
            border: 0;
            padding: 0;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.82rem;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
        }

        .demo-toggle-btn:hover {
            color: var(--base-700);
        }

        .demo-roles-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.5rem;
            margin-top: 0.75rem;
        }

        .role-fill-btn {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            padding: 0.45rem 0.65rem;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.15s ease, border-color 0.15s ease;
            width: 100%;
        }

        .role-fill-btn:hover,
        .role-fill-btn.is-active {
            background-color: #e6effa;
            border-color: var(--base-500);
        }

        .role-fill-name {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--base-700);
            line-height: 1.25;
        }

        .role-fill-email {
            display: block;
            font-size: 0.75rem;
            color: #475569;
            line-height: 1.25;
        }

        /* Alerts */
        .alert-unipar-danger {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            border-left: 4px solid #b91c1c;
            color: #7f1d1d;
            font-size: 0.84rem;
            border-radius: 8px;
            padding: 0.65rem 0.85rem;
        }

        .alert-unipar-info {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-left: 4px solid #1d4ed8;
            color: #1e3a8a;
            font-size: 0.84rem;
            border-radius: 8px;
            padding: 0.65rem 0.85rem;
        }

        /* Compact Institutional Footer */
        .unipar-footer {
            background-color: var(--base-700);
            color: #e2e8f0;
            padding: 0.95rem 0;
            border-top: 2px solid var(--accent-gold);
            margin-top: auto;
        }

        .unipar-footer a {
            color: #e2e8f0;
            text-decoration: none;
            font-size: 0.83rem;
            font-weight: 500;
        }

        .unipar-footer a:hover {
            color: #fde68a;
        }

        @media (max-width: 991.98px) {
            .login-main {
                padding: 1.25rem 0;
            }
            .auth-form-panel {
                padding: 1.65rem 1.4rem;
            }
        }
    </style>
</head>
<body>

    <!-- Top Navigation Bar -->
    <nav class="navbar navbar-expand-lg navbar-dark unipar-navbar">
        <div class="container px-3 px-lg-4">
            <a class="navbar-brand" href="{{ route('home') }}">
                <span class="brand-logo-wrap">
                    <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo Universitas Parna Raya">
                </span>
                <span>
                    <span class="brand-title d-block">SIKERMA UNIPAR</span>
                    <span class="brand-subtitle">Universitas Parna Raya</span>
                </span>
            </a>

            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#loginNavbar" aria-controls="loginNavbar" aria-expanded="false" aria-label="Toggle navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="loginNavbar">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1 mt-3 mt-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#stats">Statistik</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#info">Kerja Sama</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('home') }}#contact">Kontak</a>
                    </li>
                    <li class="nav-item ms-lg-2 mt-2 mt-lg-0">
                        <a class="btn-nav-back" href="{{ route('home') }}">
                            <i class="bi bi-arrow-left"></i>
                            <span>Beranda</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Clean Breadcrumb Strip -->
    <div class="auth-breadcrumb-bar">
        <div class="container px-3 px-lg-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0" style="font-size: 0.84rem;">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Beranda</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Masuk</li>
                </ol>
            </nav>
            <span class="unit-caption d-none d-sm-inline">Biro Kerja Sama &amp; Urusan Internasional (BKUI)</span>
        </div>
    </div>

    <!-- Main Centered Split-Surface Login -->
    <main class="login-main">
        <div class="container px-3 px-lg-4">
            <div class="auth-split-shell">
                <div class="row g-0">

                    <!-- Left Editorial Photo Panel -->
                    <div class="col-lg-6 d-none d-lg-block">
                        <div class="campus-editorial-panel">
                            <div class="editorial-kicker">Universitas Parna Raya &middot; BKUI</div>
                            <h1 class="editorial-title">Sistem Informasi Kerja Sama</h1>
                            <p class="editorial-desc">
                                Pengelolaan arsip naskah MoU, MoA, dan IA lintas unit kerja, peninjauan tim hukum, hingga pengesahan pimpinan institusi secara tertib dan terdokumentasi.
                            </p>
                            <div class="editorial-divider"></div>
                            <div class="editorial-meta">
                                <span><i class="bi bi-file-earmark-text"></i>MoU, MoA &amp; IA</span>
                                <span><i class="bi bi-check2-circle"></i>Verifikasi Berjenjang</span>
                                <span><i class="bi bi-shield-lock"></i>Akses Terkendali</span>
                            </div>
                        </div>
                    </div>

                    <!-- Right Focused Login Form Panel -->
                    <div class="col-lg-6">
                        <div class="auth-form-panel">
                            <div class="form-header">
                                <div class="form-crest">
                                    <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo UNIPAR">
                                </div>
                                <div>
                                    <h2 class="form-header-title">Masuk ke SIKERMA</h2>
                                    <p class="form-header-sub">Gunakan email dan kata sandi akun UNIPAR Anda.</p>
                                </div>
                            </div>

                            @if (session('flash'))
                                @php
                                    $flashType = session('flash')['type'] ?? 'info';
                                    $alertClass = $flashType === 'danger' ? 'alert-unipar-danger' : 'alert-unipar-info';
                                @endphp
                                <div class="alert {{ $alertClass }} alert-dismissible fade show mb-3" data-auto-dismiss="3500" role="alert">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi {{ $flashType === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill' }} mt-1"></i>
                                        <div>{{ session('flash')['msg'] }}</div>
                                    </div>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-unipar-danger mb-3" role="alert">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-exclamation-octagon-fill"></i>
                                        <span>{{ $errors->first() }}</span>
                                    </div>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('login.post') }}" novalidate>
                                @csrf

                                <div class="mb-3">
                                    <label for="email" class="form-label form-label-unipar">Email Institusi</label>
                                    <div class="input-group input-group-unipar">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email"
                                               class="form-control @error('email') is-invalid @enderror"
                                               id="email"
                                               name="email"
                                               value="{{ old('email') }}"
                                               placeholder="nama@unipar.ac.id"
                                               autocomplete="username"
                                               required
                                               autofocus>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="password" class="form-label form-label-unipar">Kata Sandi</label>
                                    <div class="input-group input-group-unipar">
                                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                        <input type="password"
                                               class="form-control @error('password') is-invalid @enderror"
                                               id="password"
                                               name="password"
                                               placeholder="Masukkan kata sandi"
                                               autocomplete="current-password"
                                               required>
                                        <button type="button"
                                                class="btn btn-eye-toggle"
                                                id="togglePasswordBtn"
                                                aria-label="Tampilkan atau sembunyikan kata sandi">
                                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="remember" name="remember" checked>
                                        <label class="form-check-label" for="remember" style="font-size: 0.84rem; color: #334155;">
                                            Ingat sesi saya
                                        </label>
                                    </div>
                                    <a href="{{ route('home') }}#contact" class="help-link-quiet">Kendala akses? Hubungi BKUI</a>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-login-submit">
                                        <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke SIKERMA
                                    </button>
                                </div>
                            </form>

                            <!-- Collapsible Demo Account Drawer for Testing -->
                            <div class="demo-drawer-wrap">
                                <button class="demo-toggle-btn"
                                        type="button"
                                        id="demoToggleBtn"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#demoAccountDrawer"
                                        aria-expanded="false"
                                        aria-controls="demoAccountDrawer">
                                    <span><i class="bi bi-key me-1"></i>Gunakan Akun Demo Pengujian</span>
                                    <i class="bi bi-chevron-down" id="demoToggleChevron"></i>
                                </button>

                                <div class="collapse" id="demoAccountDrawer">
                                    <div class="demo-roles-grid">
                                        <button type="button"
                                                class="role-fill-btn"
                                                data-role-name="Admin BKUI"
                                                onclick="fillCredential('admin@unipar.ac.id', 'admin123', this)">
                                            <span class="role-fill-name">Admin BKUI</span>
                                            <span class="role-fill-email">admin@unipar.ac.id</span>
                                        </button>
                                        <button type="button"
                                                class="role-fill-btn"
                                                data-role-name="Pengusul / Unit"
                                                onclick="fillCredential('unit@unipar.ac.id', 'unit123', this)">
                                            <span class="role-fill-name">Pengusul / Unit</span>
                                            <span class="role-fill-email">unit@unipar.ac.id</span>
                                        </button>
                                        <button type="button"
                                                class="role-fill-btn"
                                                data-role-name="Tim Legal"
                                                onclick="fillCredential('legal@unipar.ac.id', 'legal123', this)">
                                            <span class="role-fill-name">Tim Legal</span>
                                            <span class="role-fill-email">legal@unipar.ac.id</span>
                                        </button>
                                        <button type="button"
                                                class="role-fill-btn"
                                                data-role-name="Rektorat"
                                                onclick="fillCredential('rektor@unipar.ac.id', 'rektor123', this)">
                                            <span class="role-fill-name">Pimpinan / Rektorat</span>
                                            <span class="role-fill-email">rektor@unipar.ac.id</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                </div>
            </div>
        </div>
    </main>

    <!-- Compact Footer -->
    <footer class="unipar-footer">
        <div class="container px-3 px-lg-4 d-flex align-items-center justify-content-center">
            <div class="d-flex align-items-center gap-2 text-center">
                <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo UNIPAR" width="24" height="24" style="background: #ffffff; border-radius: 5px; padding: 2px; object-fit: contain;">
                <span style="font-size: 0.82rem; font-weight: 500;">
                    &copy; {{ date('Y') }} Universitas Parna Raya &middot; Biro Kerja Sama &amp; Urusan Internasional
                </span>
            </div>
        </div>
    </footer>

    <script src="{{ asset('partial/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        (function () {
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const pwdInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePasswordIcon');

            if (toggleBtn && pwdInput && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = pwdInput.getAttribute('type') === 'password';
                    pwdInput.setAttribute('type', isHidden ? 'text' : 'password');
                    toggleIcon.classList.toggle('bi-eye', !isHidden);
                    toggleIcon.classList.toggle('bi-eye-slash', isHidden);
                });
            }

            const demoDrawer = document.getElementById('demoAccountDrawer');
            const demoChevron = document.getElementById('demoToggleChevron');
            if (demoDrawer && demoChevron) {
                demoDrawer.addEventListener('shown.bs.collapse', function () {
                    demoChevron.classList.replace('bi-chevron-down', 'bi-chevron-up');
                });
                demoDrawer.addEventListener('hidden.bs.collapse', function () {
                    demoChevron.classList.replace('bi-chevron-up', 'bi-chevron-down');
                });
            }

            document.querySelectorAll('.alert[data-auto-dismiss]').forEach(function (alertEl) {
                const delay = parseInt(alertEl.getAttribute('data-auto-dismiss') || '3500', 10);
                if (isNaN(delay) || delay <= 0) return;
                let timerId = null;
                const scheduleClose = function () {
                    timerId = setTimeout(function () {
                        if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                            const inst = bootstrap.Alert.getInstance ? bootstrap.Alert.getInstance(alertEl) : null;
                            (inst || new bootstrap.Alert(alertEl)).close();
                        } else {
                            alertEl.classList.remove('show');
                            setTimeout(function () { alertEl.remove(); }, 200);
                        }
                    }, delay);
                };
                alertEl.addEventListener('mouseenter', function () {
                    if (timerId) { clearTimeout(timerId); timerId = null; }
                });
                alertEl.addEventListener('mouseleave', scheduleClose);
                scheduleClose();
            });
        })();

        function fillCredential(email, password, btnEl) {
            const emailInput = document.getElementById('email');
            const pwdInput = document.getElementById('password');
            if (emailInput) emailInput.value = email;
            if (pwdInput) pwdInput.value = password;

            document.querySelectorAll('.role-fill-btn').forEach(function (el) {
                el.classList.remove('is-active');
            });
            if (btnEl) {
                btnEl.classList.add('is-active');
            }
        }
    </script>
</body>
</html>
