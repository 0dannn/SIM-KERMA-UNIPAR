<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Portal SIM-KERMA | Universitas Parna Raya</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-unipar.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-unipar.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('partial/css/bootstrap.min.css') }}">
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        html, body {
            margin: 0;
            padding: 0;
        }

        body.portal-login {
            margin: 0;
            background: #f4f5f8;
            color: #495057;
            font: 14px/1.6 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        .login-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            min-height: 100vh;
            min-height: 100dvh;
        }

        /* Left Story Panel (Indigo #5156be Admin Theme) */
        .login-story {
            position: relative;
            isolation: isolate;
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: clamp(26px, 3.6vh, 44px) clamp(36px, 5vw, 84px) clamp(24px, 3.6vh, 40px);
            overflow: hidden;
            background: #232763;
            color: #ffffff;
        }

        .login-story::before {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(ellipse at 80% 55%, rgba(81, 86, 190, 0.92) 0, transparent 66%);
            pointer-events: none;
            z-index: -1;
        }

        .login-story::after {
            content: "";
            position: absolute;
            width: 570px;
            height: 570px;
            top: -380px;
            right: -320px;
            border: 1px solid #ffffff18;
            border-radius: 50%;
            box-shadow: 0 0 0 70px #ffffff04, 0 0 0 140px #ffffff03;
            pointer-events: none;
            z-index: -1;
        }

        .login-brand {
            display: inline-flex;
            align-items: center;
            gap: 14px;
            color: #ffffff;
            text-decoration: none;
            width: fit-content;
        }

        .login-brand:hover {
            color: #ffffff;
        }

        .login-brand-logo {
            width: 64px;
            height: 64px;
            flex: 0 0 64px;
            display: grid;
            place-items: center;
            padding: 10px;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 10px 24px rgba(5, 19, 34, 0.22);
        }

        .login-brand-logo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .login-brand-text {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .login-brand-text span {
            color: #c7caf5;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            line-height: 1.3;
        }

        .login-brand-text strong {
            font-family: 'Plus Jakarta Sans', 'IBM Plex Sans', system-ui, sans-serif;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: -0.2px;
            color: #ffffff;
        }

        .login-story-center {
            width: 100%;
            max-width: 472px;
            margin: auto 0;
            padding: 20px 0 8px;
        }

        .login-story-copy {
            width: 100%;
        }

        .login-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 0 0 14px;
            color: #cbcef6;
            font-size: 10.5px;
            font-weight: 600;
            letter-spacing: 1.7px;
            text-transform: uppercase;
        }

        .login-eyebrow::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #6ee7b7;
            box-shadow: 0 0 0 5px rgba(110, 231, 183, 0.14);
            flex-shrink: 0;
        }

        .login-story h2 {
            margin: 0 0 14px;
            font-family: 'Plus Jakarta Sans', 'IBM Plex Sans', system-ui, sans-serif;
            font-size: clamp(28px, 2.75vw, 40px);
            font-weight: 600;
            line-height: 1.24;
            letter-spacing: -0.7px;
            color: #ffffff;
        }

        .login-story h2 em {
            font-style: normal;
            color: #b4b8ff;
        }

        .login-story-sub {
            margin: 0;
            width: 100%;
            color: #d6d9f4;
            font-size: 13.5px;
            line-height: 1.7;
        }

        /* Artwork Orbit + Document SVG + Floating Pill (Sejajar Rata Kiri dengan Teks) */
        .login-art {
            position: relative;
            width: 100%;
            margin: 22px 0 0;
            display: flex;
            flex-direction: column;
            align-items: stretch;
        }

        .login-art-stage {
            position: relative;
            width: 100%;
            height: 176px;
        }

        .login-orbit {
            position: absolute;
            left: 46%;
            top: 50%;
            border-radius: 50%;
            border: 1px solid #ffffff16;
            pointer-events: none;
        }

        .login-orbit-outer {
            width: 370px;
            height: 180px;
            transform: translate(-50%, -50%) rotate(-15deg);
        }

        .login-orbit-inner {
            width: 300px;
            height: 144px;
            border-color: #ffffff10;
            transform: translate(-50%, -50%) rotate(-15deg);
        }

        .login-art svg.login-art-svg {
            position: relative;
            z-index: 1;
            display: block;
            width: 100%;
            height: 100%;
        }

        .login-spark {
            position: absolute;
            z-index: 2;
            color: #6ee7b7;
            font-weight: 700;
            font-size: 16px;
            line-height: 1;
            user-select: none;
        }

        .login-spark-a {
            top: 14px;
            right: 76px;
        }

        .login-spark-b {
            bottom: 24px;
            left: 16px;
            font-size: 13px;
            opacity: 0.78;
        }

        .login-art-note {
            position: relative;
            z-index: 3;
            width: 100%;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 15px;
            border-radius: 10px;
            background: #2c3075;
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #e4e6fa;
            font-size: 11.5px;
            line-height: 1.5;
            box-shadow: 0 12px 28px rgba(17, 19, 54, 0.3);
        }

        .login-art-note-badge {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #2ab57d;
            color: #ffffff;
            display: grid;
            place-items: center;
            flex: 0 0 22px;
            font-size: 12px;
            font-weight: 700;
        }

        /* Right Form Panel (#f4f5f8 Admin Body Background) */
        .login-main {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-width: 0;
            padding: 44px 48px 24px;
            background: #f4f5f8;
        }

        .login-form-wrap {
            width: 100%;
            max-width: 400px;
            margin: auto 0;
            padding: 16px 0 32px;
        }

        .login-portal-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .login-portal-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 11px;
            border: 1px solid rgba(81, 86, 190, 0.28);
            border-radius: 6px;
            background: rgba(81, 86, 190, 0.12);
            color: #3c409c;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.2px;
        }

        .login-portal-label::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #5156be;
        }

        .login-home-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: #595e70;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .login-home-link:hover {
            color: #5156be;
        }

        .login-main h1 {
            margin: 0 0 8px;
            font-family: 'Plus Jakarta Sans', 'IBM Plex Sans', system-ui, sans-serif;
            font-size: clamp(28px, 2.5vw, 34px);
            font-weight: 700;
            line-height: 1.25;
            letter-spacing: -1px;
            color: #2b303a;
        }

        .login-intro {
            margin: 0 0 28px;
            color: #595e70;
            font-size: 13px;
            line-height: 1.7;
        }

        .login-alert {
            margin-bottom: 20px;
            border-radius: 8px;
            font-size: 12.5px;
            line-height: 1.5;
            padding: 11px 36px 11px 14px;
        }

        .login-field {
            margin-bottom: 18px;
        }

        .login-field > label {
            display: block;
            margin-bottom: 8px;
            font-size: 12px;
            font-weight: 600;
            color: #495057;
        }

        .login-field input[type="email"],
        .login-field input[type="password"],
        .login-field input[type="text"] {
            display: block;
            width: 100%;
            height: 50px;
            padding: 12px 14px;
            border: 1px solid #ced4da;
            border-radius: 8px;
            background: #ffffff;
            color: #495057;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .login-field input::placeholder {
            color: #8f95a5;
            font-size: 13px;
        }

        .login-field input:focus {
            border-color: #5156be;
            box-shadow: 0 0 0 0.2rem rgba(81, 86, 190, 0.2);
        }

        .login-pw-wrap {
            position: relative;
        }

        .login-pw-wrap input {
            padding-right: 46px !important;
        }

        .login-pw-toggle {
            position: absolute;
            top: 50%;
            right: 8px;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: #595e70;
            display: grid;
            place-items: center;
            cursor: pointer;
            padding: 0;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .login-pw-toggle:hover {
            color: #5156be;
            background: #f3f3f9;
        }

        .login-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 6px;
        }

        .login-remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin: 0;
            font-size: 12.5px;
            color: #495057;
            cursor: pointer;
            user-select: none;
        }

        .login-remember input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #5156be;
            cursor: pointer;
            margin: 0;
        }

        .login-submit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            min-height: 50px;
            margin-top: 24px;
            padding: 12px 18px;
            border: 1px solid #5156be;
            border-radius: 8px;
            background: #5156be;
            color: #ffffff;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(81, 86, 190, 0.28);
            transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
        }

        .login-submit:hover {
            background: #4549a2;
            border-color: #4549a2;
        }

        .login-submit:active {
            transform: translateY(1px);
        }

        .login-account-note {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #e9e9ef;
            color: #595e70;
            font-size: 11.5px;
            line-height: 1.6;
        }

        .login-demo-details {
            margin-top: 12px;
        }

        .login-demo-details summary {
            list-style: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #5156be;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
        }

        .login-demo-details summary::-webkit-details-marker {
            display: none;
        }

        .login-demo-details summary::after {
            content: "▾";
            font-size: 11px;
            transition: transform 0.15s ease;
        }

        .login-demo-details[open] summary::after {
            transform: rotate(180deg);
        }

        .login-demo-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            margin-top: 12px;
        }

        .login-demo-btn {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 2px;
            width: 100%;
            padding: 9px 11px;
            border: 1px solid #e2e4ec;
            border-radius: 8px;
            background: #ffffff;
            color: #495057;
            text-align: left;
            cursor: pointer;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .login-demo-btn:hover {
            border-color: #5156be;
            background: #f3f3f9;
        }

        .login-demo-btn strong {
            font-size: 11.5px;
            font-weight: 600;
            color: #2b303a;
        }

        .login-demo-btn span {
            font-size: 10.5px;
            color: #595e70;
            word-break: break-all;
        }

        .login-footer {
            width: 100%;
            max-width: 400px;
            margin-top: 16px;
            color: #595e70;
            font-size: 11px;
            text-align: center;
        }

        .login-submit:focus-visible,
        .login-pw-toggle:focus-visible,
        .login-demo-btn:focus-visible,
        .login-home-link:focus-visible {
            outline: 2px solid #5156be;
            outline-offset: 2px;
        }

        @media (max-width: 960px) {
            .login-story {
                padding: 36px 32px 28px;
            }

            .login-main {
                padding: 36px 28px 24px;
            }
        }

        @media (max-width: 767px) {
            .login-layout {
                grid-template-columns: 1fr;
                min-height: auto;
            }

            .login-story {
                padding: 28px 24px 28px;
            }

            .login-story-center {
                max-width: 100%;
                padding: 20px 0 0;
            }

            .login-art {
                height: auto;
                margin-top: 20px;
            }

            .login-main {
                padding: 32px 20px 28px;
            }

            .login-form-wrap {
                padding: 4px 0 20px;
            }

            .login-demo-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="portal-login">
    <main class="login-layout">
        <!-- Left Story Panel -->
        <aside class="login-story" aria-label="Informasi Portal SIM-KERMA">
            <a href="{{ route('home') }}" class="login-brand">
                <div class="login-brand-logo">
                    <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo Universitas Parna Raya">
                </div>
                <div class="login-brand-text">
                    <span>Universitas Parna Raya</span>
                    <strong>Portal SIM-KERMA</strong>
                </div>
            </a>

            <div class="login-story-center">
                <div class="login-story-copy">
                    <p class="login-eyebrow">Sistem Informasi Kerja Sama</p>
                    <h2>Kelola setiap kerja sama<br>dalam <em>satu ruang terpadu.</em></h2>
                    <p class="login-story-sub">
                        Pengajuan dokumen MoU, MoA, dan IA, persetujuan berjenjang, serta pemantauan masa berlaku mitra dalam satu portal terintegrasi.
                    </p>
                </div>

                <div class="login-art" aria-hidden="true">
                    <div class="login-art-stage">
                        <div class="login-orbit login-orbit-outer"></div>
                        <div class="login-orbit login-orbit-inner"></div>
                        <span class="login-spark login-spark-a">+</span>
                        <span class="login-spark login-spark-b">+</span>

                        <svg class="login-art-svg" viewBox="0 0 400 175" preserveAspectRatio="xMinYMid meet" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <!-- Back Document Card -->
                            <rect x="28" y="20" width="152" height="114" rx="12" fill="#2e337d" stroke="#a6aaf8" stroke-opacity="0.38" stroke-width="1.2"/>
                            <rect x="44" y="38" width="56" height="8" rx="4" fill="#a6aaf8" fill-opacity="0.45"/>
                            <rect x="44" y="54" width="100" height="6" rx="3" fill="#e5e7fc" fill-opacity="0.28"/>
                            <rect x="44" y="67" width="80" height="6" rx="3" fill="#e5e7fc" fill-opacity="0.2"/>

                            <!-- Front Main Document Card -->
                            <rect x="78" y="6" width="174" height="128" rx="14" fill="#FFFFFF" fill-opacity="0.98"/>
                            <rect x="94" y="22" width="52" height="16" rx="8" fill="#EEF0FB"/>
                            <text x="120" y="33" text-anchor="middle" fill="#5156BE" font-family="IBM Plex Sans, sans-serif" font-size="8.5" font-weight="700">MoU · MoA</text>
                            <circle cx="228" cy="30" r="10" fill="#2AB57D"/>
                            <path d="M223.5 30L226.5 33L232.5 27" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>

                            <rect x="94" y="52" width="118" height="8" rx="4" fill="#232763" fill-opacity="0.88"/>
                            <rect x="94" y="67" width="94" height="6" rx="3" fill="#595E70" fill-opacity="0.35"/>
                            <rect x="94" y="80" width="108" height="6" rx="3" fill="#595E70" fill-opacity="0.25"/>

                            <!-- Signature & Verification Stamp Bar -->
                            <rect x="94" y="98" width="142" height="22" rx="7" fill="#F3F4FA"/>
                            <path d="M104 111C109 104 114 114 119 107C123 102 127 111 133 108" stroke="#5156BE" stroke-width="1.8" stroke-linecap="round"/>
                            <rect x="176" y="105" width="48" height="8" rx="4" fill="#6EE7B7"/>

                            <!-- Floating Partner Chip -->
                            <rect x="206" y="84" width="88" height="50" rx="10" fill="#1C2054" stroke="#6EE7B7" stroke-opacity="0.6" stroke-width="1.2"/>
                            <circle cx="225" cy="103" r="7" fill="#A6AAF8" fill-opacity="0.28"/>
                            <circle cx="225" cy="103" r="3" fill="#6EE7B7"/>
                            <rect x="238" y="100" width="42" height="5" rx="2.5" fill="#E5E7FC"/>
                            <rect x="218" y="118" width="58" height="5" rx="2.5" fill="#A6AAF8" fill-opacity="0.52"/>
                        </svg>
                    </div>

                    <div class="login-art-note">
                        <span class="login-art-note-badge">✓</span>
                        <span>Terhubung langsung dengan basis data mitra, alur persetujuan, dan pengingat masa berlaku.</span>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Right Form Panel -->
        <section class="login-main" aria-label="Formulir Masuk">
            <div class="login-form-wrap">
                <div class="login-portal-row">
                    <span class="login-portal-label">Portal SIM-KERMA</span>
                    <a href="{{ route('home') }}" class="login-home-link">← Kembali ke Beranda</a>
                </div>

                <h1>Selamat datang.</h1>
                <p class="login-intro">
                    Masuk dengan akun universitas untuk mengakses dasbor dan pengelolaan dokumen kerja sama.
                </p>

                @php
                    $flashMsg = session('flash.msg') ?? session('flash.message');
                @endphp

                @if(session('flash') && filled($flashMsg))
                    <div class="alert alert-{{ session('flash.type', 'info') }} alert-dismissible fade show login-alert" role="alert" data-auto-dismiss="3500">
                        {{ $flashMsg }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show login-alert" role="alert">
                        {{ $errors->first() }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                <form action="{{ route('login.post') }}" method="POST" novalidate>
                    @csrf

                    <div class="login-field">
                        <label for="email">Email Universitas</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@unipar.ac.id"
                            autocomplete="email"
                            required
                            autofocus
                        >
                    </div>

                    <div class="login-field">
                        <label for="password">Kata Sandi</label>
                        <div class="login-pw-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                            >
                            <button
                                type="button"
                                class="login-pw-toggle"
                                id="togglePasswordBtn"
                                aria-label="Tampilkan kata sandi"
                                title="Tampilkan / sembunyikan kata sandi"
                            >
                                <svg id="eyeIconShow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                                <svg id="eyeIconHide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" hidden>
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                    <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                    <line x1="1" y1="1" x2="23" y2="23"/>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="login-options">
                        <label class="login-remember">
                            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                            <span>Ingat sesi saya</span>
                        </label>
                    </div>

                    <button type="submit" class="login-submit">
                        <span>Masuk</span>
                        <span aria-hidden="true">→</span>
                    </button>
                </form>

                <div class="login-account-note">
                    Akses dikelola oleh pengelola sistem kerja sama Universitas Parna Raya.

                    <details class="login-demo-details">
                        <summary>Akun Demo Pengujian</summary>
                        <div class="login-demo-grid">
                            <button type="button" class="login-demo-btn" data-demo-email="admin@unipar.ac.id" data-demo-pass="admin123">
                                <strong>Admin Kerja Sama</strong>
                                <span>admin@unipar.ac.id</span>
                            </button>
                            <button type="button" class="login-demo-btn" data-demo-email="unit@unipar.ac.id" data-demo-pass="unit123">
                                <strong>Unit Pengusul</strong>
                                <span>unit@unipar.ac.id</span>
                            </button>
                            <button type="button" class="login-demo-btn" data-demo-email="legal@unipar.ac.id" data-demo-pass="legal123">
                                <strong>Bagian Hukum / Legal</strong>
                                <span>legal@unipar.ac.id</span>
                            </button>
                            <button type="button" class="login-demo-btn" data-demo-email="rektor@unipar.ac.id" data-demo-pass="rektor123">
                                <strong>Pimpinan / Rektorat</strong>
                                <span>rektor@unipar.ac.id</span>
                            </button>
                        </div>
                    </details>
                </div>
            </div>

            <footer class="login-footer">
                &copy; {{ date('Y') }} Universitas Parna Raya Manado &middot; SIM-KERMA
            </footer>
        </section>
    </main>

    <script src="{{ asset('partial/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script>
        (function () {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const eyeShow = document.getElementById('eyeIconShow');
            const eyeHide = document.getElementById('eyeIconHide');
            const emailInput = document.getElementById('email');

            if (toggleBtn && passwordInput) {
                toggleBtn.addEventListener('click', function () {
                    const isHidden = passwordInput.type === 'password';
                    passwordInput.type = isHidden ? 'text' : 'password';
                    toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                    if (eyeShow && eyeHide) {
                        eyeShow.hidden = isHidden;
                        eyeHide.hidden = !isHidden;
                    }
                });
            }

            document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (emailInput) {
                        emailInput.value = btn.getAttribute('data-demo-email') || '';
                    }
                    if (passwordInput) {
                        passwordInput.value = btn.getAttribute('data-demo-pass') || '';
                    }
                    if (emailInput) {
                        emailInput.focus();
                    }
                });
            });

            document.querySelectorAll('[data-auto-dismiss]').forEach(function (el) {
                const ms = parseInt(el.getAttribute('data-auto-dismiss'), 10);
                if (!ms) return;
                setTimeout(function () {
                    if (window.bootstrap && window.bootstrap.Alert) {
                        const instance = window.bootstrap.Alert.getInstance(el) || new window.bootstrap.Alert(el);
                        instance.close();
                    } else {
                        el.remove();
                    }
                }, ms);
            });
        })();
    </script>
</body>
</html>
