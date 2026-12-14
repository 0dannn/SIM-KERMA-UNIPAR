<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIKERMA - Universitas Parna Raya</title>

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
    <!-- ApexCharts CSS -->
    <link href="{{ asset('partial/libs/apexcharts/apexcharts.css') }}" rel="stylesheet">

    <style>
        :root {
            --base-700: #0a2140;
            --base-600: #0c294f;
            --base-500: #0f325e;
            --base-100: #dbeafe;
            --accent-gold: #fbbf24;
            --accent-crimson: #b91c1c;
            --accent-crimson-hover: #991b1b;
            --surface: #f2f6fb;
            --text-main: #1e293b;
            --text-soft: #475569;
            --border-soft: rgba(15, 50, 94, 0.14);
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: radial-gradient(circle at top, #f8fbff 0%, #edf3fb 45%, #e6eef8 100%);
            color: var(--text-main);
            line-height: 1.6;
        }

        h1, h2, h3, .modern-heading, .navbar-brand {
            font-family: 'Merriweather Sans', 'Plus Jakarta Sans', sans-serif;
        }

        /* Kontras WCAG 2.1 AA atas Bootstrap Minia */
        .text-muted,
        .text-secondary {
            color: #475569 !important;
        }
        .text-primary {
            color: #0f325e !important;
        }
        .bg-primary {
            background-color: var(--base-500) !important;
        }
        .text-shadow {
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.42);
        }
        .drop-shadow {
            filter: drop-shadow(0 6px 14px rgba(0, 0, 0, 0.28));
        }

        hr.divider {
            height: 0.22rem;
            max-width: 3.25rem;
            margin: 1.25rem auto;
            background-color: var(--accent-gold);
            border: 0;
            opacity: 1;
            border-radius: 999px;
        }

        .modern-section {
            position: relative;
            overflow: clip;
        }

        .page-section {
            padding: 4.5rem 0;
            scroll-margin-top: 76px;
        }

        .modern-heading {
            color: var(--base-700);
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        .modern-subtext {
            color: var(--text-soft);
        }

        /* Navbar Transparan saat di Puncak Hero -> Glass Sticky on Scroll (.navbar-shrink) */
        #mainNav {
            background-color: transparent !important;
            backdrop-filter: none;
            -webkit-backdrop-filter: none;
            border-bottom: 1px solid transparent;
            box-shadow: none !important;
            transition: background-color 0.25s ease, box-shadow 0.25s ease, backdrop-filter 0.25s ease, border-color 0.25s ease;
        }
        #mainNav .navbar-brand {
            color: #ffffff;
            font-weight: 800;
            font-size: 1.15rem;
            letter-spacing: 0.02em;
            white-space: nowrap;
        }
        #mainNav .nav-link {
            color: rgba(255, 255, 255, 0.92);
            font-weight: 600;
            font-size: 0.9rem;
            padding: 0.5rem 0.9rem;
            white-space: nowrap;
            transition: color 0.18s ease;
        }
        #mainNav .nav-link:hover,
        #mainNav .nav-link:focus,
        #mainNav .nav-link.active {
            color: #fde68a;
        }
        #mainNav .navbar-toggler {
            border-color: rgba(255, 255, 255, 0.45);
            color: #ffffff;
        }
        #mainNav.navbar-shrink {
            background-color: rgba(15, 50, 94, 0.92) !important;
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 2px solid var(--accent-gold);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.16) !important;
        }

        @media (max-width: 991.98px) {
            #mainNav {
                background-color: rgba(10, 33, 64, 0.94) !important;
            }
        }

        /* Masthead Hero Penuh Gaya SIKERMA UNJ */
        header.masthead {
            min-height: 100vh;
            padding-top: 6.5rem;
            padding-bottom: 4.5rem;
            display: flex;
            align-items: center;
            background:
                radial-gradient(rgba(10, 33, 64, 0.72) 0%, rgba(15, 50, 94, 0.80) 100%),
                url("{{ asset('images/gedung-unipar.png') }}");
            background-color: var(--base-700);
            background-position: center 62%;
            background-repeat: no-repeat;
            background-size: cover;
        }
        header.masthead h1 {
            font-size: 2.1rem;
            line-height: 1.22;
        }
        @media (min-width: 992px) {
            header.masthead h1 {
                font-size: 2.85rem;
            }
        }
        @media (min-width: 1200px) {
            header.masthead h1 {
                font-size: 3.15rem;
            }
        }
        header.masthead .hero-desc {
            max-width: 46rem;
            margin-left: auto;
            margin-right: auto;
            font-size: 1.05rem;
            color: rgba(255, 255, 255, 0.94);
        }
        .btn-xl {
            padding: 0.95rem 2.15rem;
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-radius: 9999px;
        }
        .btn-unj-cta {
            background-color: var(--accent-crimson);
            border-color: var(--accent-crimson);
            color: #ffffff !important;
        }
        .btn-unj-cta:hover,
        .btn-unj-cta:focus {
            background-color: var(--accent-crimson-hover);
            border-color: var(--accent-crimson-hover);
            color: #ffffff !important;
        }

        /* Section #stats: Glass Section on Dark Gradient */
        .glass-section {
            background-color: var(--base-700);
            background-image: linear-gradient(135deg, var(--base-700) 0%, var(--base-500) 100%);
        }
        #stats .glass-card {
            background: rgba(255, 255, 255, 0.11);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-top: 3px solid var(--card-accent, #38bdf8);
            border-radius: 1rem;
            backdrop-filter: blur(16px) saturate(140%);
            -webkit-backdrop-filter: blur(16px) saturate(140%);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.22), inset 0 1px 0 rgba(255, 255, 255, 0.16);
            transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
        }
        #stats .glass-card.glass-card-mou { --card-accent: #38bdf8; }
        #stats .glass-card.glass-card-moa { --card-accent: #2dd4bf; }
        #stats .glass-card.glass-card-ia  { --card-accent: #fbbf24; }
        #stats .glass-card:hover {
            transform: translateY(-4px);
            background: rgba(255, 255, 255, 0.16);
            border-color: rgba(255, 255, 255, 0.34);
            border-top-color: var(--card-accent, #38bdf8);
            box-shadow: 0 14px 36px rgba(0, 0, 0, 0.3);
        }
        .glass-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background-color: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: var(--card-accent, #38bdf8);
            font-size: 1.35rem;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.16);
        }
        .glass-card-title {
            color: #ffffff;
            font-weight: 800;
            font-size: 1.15rem;
            letter-spacing: 0.01em;
        }
        .glass-card-sub {
            color: rgba(255, 255, 255, 0.88);
            font-size: 0.84rem;
        }
        .glass-card-num {
            color: #ffffff;
            font-weight: 800;
            font-size: 3rem;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            letter-spacing: -0.02em;
            text-shadow: 0 4px 16px rgba(0, 0, 0, 0.28);
        }

        /* Soft Panel untuk Grafik, Tabel & Kontak */
        .soft-panel {
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid var(--border-soft);
            border-radius: 1rem;
            box-shadow: 0 10px 26px rgba(10, 33, 64, 0.07);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
        }

        #graphic-stat {
            background: linear-gradient(180deg, #f3f7fc 0%, #ebf2f9 100%);
        }
        #info {
            background: linear-gradient(180deg, #ebf2f9 0%, #e4edf7 100%);
        }
        #contact {
            background: linear-gradient(145deg, rgba(15, 50, 94, 0.06), rgba(255, 255, 255, 0.88));
        }

        /* Chart Tabs */
        .custom-chart-tabs {
            gap: 6px;
        }
        .custom-chart-tabs .nav-link {
            color: var(--text-soft);
            background-color: #ffffff;
            border: 1px solid var(--border-soft);
            border-radius: 8px;
            padding: 8px 16px;
            font-size: 0.84rem;
            font-weight: 600;
            transition: all 0.18s ease;
        }
        .custom-chart-tabs .nav-link:hover {
            color: var(--base-700);
            background-color: #f1f5f9;
        }
        .custom-chart-tabs .nav-link.active {
            color: #ffffff;
            background-color: var(--base-500);
            border-color: var(--base-500);
            box-shadow: 0 4px 10px rgba(15, 50, 94, 0.22);
        }

        /* Badge WCAG AA Kompatibel BS 5.0.2 */
        .badge-unj {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 4px;
            line-height: 1.25;
        }
        .badge-unj-mou { background-color: #dbeafe; color: #1e3a8a; border: 1px solid #bfdbfe; }
        .badge-unj-moa { background-color: #ccfbf1; color: #115e59; border: 1px solid #99f6e4; }
        .badge-unj-ia  { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }

        .badge-st-active   { background-color: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-st-verified { background-color: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }
        .badge-st-review   { background-color: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-st-draft    { background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .badge-st-expired  { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        /* Tabel #table-info-kerjasama ala SIKERMA UNJ */
        #table-info-kerjasama {
            background-color: #ffffff;
            border-color: #cbd5e1;
        }
        #table-info-kerjasama thead th {
            background-color: var(--base-500);
            color: #ffffff;
            border-color: #164075;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 11px 10px;
            white-space: nowrap;
        }
        #table-info-kerjasama tbody td {
            font-size: 0.84rem;
            padding: 10px;
            border-color: #e2e8f0;
        }
        #table-info-kerjasama tbody tr:hover {
            background-color: rgba(15, 50, 94, 0.06);
        }

        .btn-detail-unj {
            background-color: #ffffff;
            color: var(--base-700) !important;
            border: 1px solid var(--base-500);
            font-weight: 600;
        }
        .btn-detail-unj:hover,
        .btn-detail-unj:focus {
            background-color: var(--base-500);
            color: #ffffff !important;
        }

        .pagination-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 0.82rem;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid var(--border-soft);
        }
        .home-page-btn {
            min-width: 30px;
            height: 30px;
            padding: 0 8px;
            font-size: 0.8rem;
            font-weight: 600;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            color: var(--base-700);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .home-page-btn:hover:not(:disabled) {
            background-color: #e2e8f0;
        }
        .home-page-btn.active {
            background-color: var(--base-500);
            border-color: var(--base-500);
            color: #ffffff;
        }
        .home-page-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        /* Peta & Kontak */
        #contact iframe {
            width: 100%;
            min-height: 380px;
            border-radius: 1rem;
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.14);
        }

        /* Visi & Misi Interaktif + Kartu Statistik Klik-Filter + Scroll Reveal */
        .vm-card {
            border-top: 3px solid #2563eb;
            transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }
        .vm-card.vm-card-misi {
            border-top-color: #059669;
        }
        .vm-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.08);
        }
        .vm-misi-item {
            padding: 8px 10px;
            border-radius: 8px;
            border-left: 3px solid transparent;
            transition: background-color 0.2s ease, border-color 0.2s ease;
        }
        .vm-misi-item:hover {
            background-color: #f8fafc;
            border-left-color: #10b981;
        }
        #stats .glass-card {
            cursor: pointer;
        }

        /* Modern Footer ala SIKERMA UNJ */
        .modern-footer {
            background-color: var(--base-700);
            background-image: linear-gradient(140deg, var(--base-700) 0%, var(--base-500) 100%);
            color: #ffffff;
            border-top: 3px solid var(--accent-gold);
        }
        .modern-footer .footer-copy p {
            margin-bottom: 0.35rem;
            color: rgba(255, 255, 255, 0.92);
        }
        .modern-footer .footer-link {
            color: rgba(255, 255, 255, 0.92) !important;
            text-decoration: none;
            transition: color 0.18s ease, transform 0.18s ease;
            display: inline-block;
        }
        .modern-footer .footer-link:hover {
            color: #fde68a !important;
            transform: translateX(2px);
        }
    </style>
</head>
<body id="page-top" class="welcome-landing">

    <!-- NAVBAR TRANSPARAN -> GLASSY STICKY ON SCROLL -->
    <nav class="navbar navbar-expand-lg fixed-top py-3" id="mainNav">
        <div class="container px-4 px-lg-5">
            <a class="navbar-brand text-shadow d-inline-flex align-items-center gap-2" href="#page-top">
                <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo UNIPAR" height="39" width="39" style="object-fit: contain;">
                <span>SIKERMA UNIPAR</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarResponsive" aria-controls="navbarResponsive" aria-expanded="false" aria-label="Toggle navigasi">
                <i class="bi bi-list fs-4"></i>
            </button>

            <div class="collapse navbar-collapse" id="navbarResponsive">
                <ul class="navbar-nav ms-auto my-2 my-lg-0 align-items-lg-center">
                    <li class="nav-item"><a class="nav-link text-shadow" href="#visi-misi">Visi &amp; Misi</a></li>
                    @auth
                        <li class="nav-item"><a class="nav-link text-shadow" href="#stats">Statistik</a></li>
                        <li class="nav-item"><a class="nav-link text-shadow" href="#graphic-stat">Grafik</a></li>
                        <li class="nav-item"><a class="nav-link text-shadow" href="#info">Kerja Sama</a></li>
                    @endauth
                    <li class="nav-item"><a class="nav-link text-shadow" href="#contact">Kontak</a></li>
                    @auth
                        <li class="nav-item"><a class="nav-link text-shadow" href="{{ route('simkerma.index') }}">Portal Internal</a></li>
                    @else
                        <li class="nav-item"><a class="nav-link text-shadow" href="{{ route('login') }}">Masuk</a></li>
                    @endauth
                </ul>
            </div>
        </div>
    </nav>

    <!-- MASTHEAD HERO TERPUSAT ALA SIKERMA UNJ -->
    <header class="masthead modern-section">
        <div class="container px-4 px-lg-5 h-100">
            <div class="row gx-4 gx-lg-5 h-100 align-items-center justify-content-center text-center">
                <div class="col-lg-10">
                    <!-- Logo Resmi Universitas Parna Raya -->
                    <div class="mb-3 drop-shadow d-inline-block">
                        <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo Universitas Parna Raya" style="height: 178px; width: auto; object-fit: contain;">
                    </div>

                    <h1 class="text-white fw-bold text-shadow mb-0">
                        Sistem Informasi Kerja Sama<br>Universitas Parna Raya
                    </h1>
                    <hr class="divider">
                    <p class="hero-desc mb-4 text-shadow">
                        Portal pengelolaan kerja sama internal Universitas Parna Raya untuk mendukung kolaborasi akademik, riset, pengabdian masyarakat, dan program MBKM secara terintegrasi.
                    </p>
                    @auth
                        <a class="btn btn-unj-cta btn-xl drop-shadow" href="{{ route('simkerma.index') }}">
                            <i class="bi bi-grid-fill me-2"></i>Buka Portal KERMA UNIPAR
                        </a>
                    @else
                        <a class="btn btn-unj-cta btn-xl drop-shadow" href="{{ route('login') }}">
                            <i class="bi bi-shield-lock-fill me-2"></i>Login Akun Internal
                        </a>
                        <div class="mt-3 text-white-50 small">
                            <i class="bi bi-lock-fill me-1"></i>Seluruh data naskah dan alur kerja bersifat rahasia internal Universitas Parna Raya
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </header>

    <!-- VISI & MISI UNIVERSITAS PARNA RAYA -->
    <section class="page-section modern-section" id="visi-misi">
        <div class="container px-4 px-lg-5">
            <div class="text-center">
                <h2 class="mt-0 modern-heading">Visi &amp; Misi Universitas Parna Raya</h2>
                <hr class="divider">
            </div>

            <div class="row g-4 mt-2 align-items-stretch">
                <div class="col-lg-5">
                    <div class="soft-panel vm-card p-4 h-100 d-flex flex-column justify-content-center">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                <i class="bi bi-eye-fill me-1"></i> Visi Universitas
                            </span>
                        </div>
                        <p class="mb-0 text-dark fw-medium" style="font-size: 1.02rem; line-height: 1.7;">
                            &ldquo;Menjadi universitas yang meluluskan sumber daya manusia berdaya saing tinggi, unggul di bidang teknologi dan kesehatan, mandiri, dan berjiwa entrepreneur.&rdquo;
                        </p>
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="soft-panel vm-card vm-card-misi p-4 h-100">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                <i class="bi bi-bullseye me-1"></i> Misi Universitas
                            </span>
                        </div>
                        <ol class="mb-0 ps-3 text-dark d-flex flex-column gap-1" style="font-size: 0.95rem; line-height: 1.65;">
                            <li class="vm-misi-item">Menyelenggarakan pendidikan yang berkualitas sesuai dengan standar kompetensi, berwawasan global, dan berorientasi pada <em>e-business</em>.</li>
                            <li class="vm-misi-item">Menghasilkan karya ilmiah melalui penelitian yang berorientasi pada pengembangan teknologi terkini.</li>
                            <li class="vm-misi-item">Menyelenggarakan pengabdian kepada masyarakat di dunia usaha yang bermanfaat untuk peningkatan di bidang teknologi dan <em>e-business</em> demi kesejahteraan masyarakat.</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @auth
    @php
        $statCards = [
            ['variant' => 'glass-card-mou', 'icon' => 'bi-journal-bookmark-fill', 'title' => 'MoU', 'sub' => 'Memorandum of Understanding', 'total' => $mouCount],
            ['variant' => 'glass-card-moa', 'icon' => 'bi-file-earmark-check-fill', 'title' => 'MoA', 'sub' => 'Memorandum of Agreement', 'total' => $moaCount],
            ['variant' => 'glass-card-ia', 'icon' => 'bi-lightning-charge-fill', 'title' => 'IA', 'sub' => 'Implementation Arrangement', 'total' => $iaCount],
        ];
    @endphp
    <!-- 1. STATISTIK DOKUMEN KERJA SAMA (FROSTED GLASS CARDS) -->
    <section class="page-section glass-section modern-section" id="stats">
        <div class="container px-4 px-lg-5">
            <h2 class="text-center mt-0 text-white fw-bold">Statistik Dokumen Kerja Sama</h2>
            <p class="text-center mb-0" style="color: rgba(255, 255, 255, 0.9);">Bagian ini memberikan gambaran umum mengenai dokumen kerja sama Universitas Parna Raya.</p>
            <hr class="divider">

            <div class="row g-4 text-center mt-2 justify-content-center">
                @foreach ($statCards as $sc)
                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 h-100 glass-card {{ $sc['variant'] }}" data-stat-type="{{ $sc['title'] }}" title="Klik untuk melihat daftar naskah {{ $sc['title'] }}">
                            <div class="card-body py-4 px-4 d-flex flex-column align-items-center justify-content-center">
                                <span class="glass-card-icon mb-3"><i class="bi {{ $sc['icon'] }}"></i></span>
                                <h5 class="glass-card-title mb-1">{{ $sc['title'] }}</h5>
                                <p class="glass-card-sub mb-3">{{ $sc['sub'] }}</p>
                                <div class="glass-card-num" data-target="{{ (int) $sc['total'] }}">{{ $sc['total'] }}</div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 2. GRAFIK KEMITRAAN (SOFT PANEL + GRID 3:9 & FILTER TAHUN) -->
    <section class="page-section modern-section" id="graphic-stat">
        <div class="container px-4 px-lg-5">
            <div class="soft-panel p-4 p-lg-5">
                <div class="row g-4 align-items-start">
                    <div class="col-lg-3 col-md-12">
                        <h3 class="h6 fw-bold text-center modern-heading mb-3">Komposisi Dokumen</h3>
                        <div id="document-partnership"></div>
                    </div>
                    <div class="col-lg-9 col-md-12">
                        <h3 class="h6 fw-bold text-center modern-heading mb-3">Distribusi Dokumen Kerja Sama Per Tahun (5 Tahun Terakhir)</h3>
                        <div id="document-per-year"></div>
                    </div>
                </div>

                <hr class="my-4" style="border-color: var(--border-soft); opacity: 1;">

                <div class="row">
                    <div class="col-12">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                            <div>
                                <h3 class="h5 fw-bold modern-heading mb-1">Statistik Dokumen Kerja Sama berdasarkan Tahun</h3>
                                <p class="modern-subtext small mb-0">Pilih tahun untuk menyaring grafik berdasarkan unit pengusul, klasifikasi mitra, dan asal mitra.</p>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <label for="yearFilterSelect" class="fw-semibold text-dark text-nowrap mb-0 small">Tahun:</label>
                                <select name="year" id="yearFilterSelect" class="form-select form-select-sm" style="min-width: 140px;">
                                    <option value="all">Semua Tahun</option>
                                    @foreach ($availableYears as $yr)
                                        <option value="{{ $yr }}">{{ $yr }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <ul class="nav nav-pills custom-chart-tabs mb-3" id="statsTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="tab-unit" data-bs-toggle="pill" data-bs-target="#pane-unit" type="button" role="tab">Unit Pengusul</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-cat" data-bs-toggle="pill" data-bs-target="#pane-cat" type="button" role="tab">Klasifikasi Mitra</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-nat" data-bs-toggle="pill" data-bs-target="#pane-nat" type="button" role="tab">Kewarganegaraan Mitra</button>
                            </li>
                        </ul>

                        <div class="tab-content" id="statsTabsContent">
                            <div class="tab-pane fade show active" id="pane-unit" role="tabpanel">
                                <div class="p-3 bg-white border rounded-3">
                                    <div id="chart-faculty-partnership" style="min-height: 360px;"></div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="pane-cat" role="tabpanel">
                                <div class="p-3 bg-white border rounded-3">
                                    <div id="chart-partner-classification" style="min-height: 360px;"></div>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="pane-nat" role="tabpanel">
                                <div class="p-3 bg-white border rounded-3">
                                    <div id="chart-partner-nationality" style="min-height: 360px;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. DAFTAR DOKUMEN KERJA SAMA (SOFT PANEL + PAGINATION 10 BARIS) -->
    <section class="page-section modern-section" id="info">
        <div class="container px-4 px-lg-5">
            <h2 class="text-center mt-0 modern-heading">Daftar Dokumen Kerja Sama Universitas Parna Raya</h2>
            <p class="text-center modern-subtext mb-0">Bagian ini menyediakan daftar dokumen kerja sama resmi Universitas Parna Raya.</p>
            <hr class="divider">

            <div class="soft-panel p-3 p-lg-4 mt-4">
                <!-- Filter Controls -->
                <div class="row g-2 mb-3 align-items-end">
                    <div class="col-md-3 col-sm-6">
                        <label for="filterJenisDok" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">Jenis Kerja Sama</label>
                        <select id="filterJenisDok" class="form-select form-select-sm">
                            <option value="">Semua Jenis</option>
                            <option value="MoU">MoU (Nota Kesepahaman)</option>
                            <option value="MoA">MoA (Perjanjian Kerja Sama)</option>
                            <option value="IA">IA (Implementation Arrangement)</option>
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label for="filterStatusDok" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">Status Naskah</label>
                        <select id="filterStatusDok" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            <option value="ACTIVE">Aktif</option>
                            <option value="VERIFIED">Terverifikasi</option>
                            <option value="REVIEW">Review</option>
                            <option value="DRAFT">Draf</option>
                            <option value="EXPIRED">Kedaluwarsa</option>
                        </select>
                    </div>
                    <div class="col-md-6 col-sm-12">
                        <label for="searchTableInput" class="form-label fw-semibold text-dark mb-1" style="font-size: 0.8rem;">Pencarian</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="searchTableInput" class="form-control" placeholder="Cari judul, mitra, atau nomor naskah...">
                            <button type="button" id="btnResetHomeFilter" class="btn btn-outline-secondary d-none">Reset</button>
                        </div>
                    </div>
                </div>

                <!-- Table -->
                <div class="table-responsive">
                    <table id="table-info-kerjasama" class="table table-sm table-bordered table-hover align-middle w-100 mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 5%;">No.</th>
                                <th class="text-center" style="width: 11%;">Jenis</th>
                                <th style="width: 40%;">Judul Kerja Sama</th>
                                <th class="text-center" style="width: 11%;">Tanggal Mulai</th>
                                <th class="text-center" style="width: 11%;">Tanggal Berakhir</th>
                                <th class="text-center" style="width: 12%;">Status</th>
                                <th class="text-center" style="width: 10%;">Detail</th>
                            </tr>
                        </thead>
                        <tbody id="tableBodyDocuments">
                            @forelse ($allDocuments as $index => $doc)
                                @php
                                    $typeBadgeClass = 'badge-unj-mou';
                                    $docTypeName = 'MoU';
                                    if (str_contains((string)$doc->doc_type, 'MoA')) {
                                        $typeBadgeClass = 'badge-unj-moa';
                                        $docTypeName = 'MoA';
                                    } elseif (str_contains((string)$doc->doc_type, 'IA')) {
                                        $typeBadgeClass = 'badge-unj-ia';
                                        $docTypeName = 'IA';
                                    }

                                    $statusBadge = '<span class="badge-unj badge-st-draft">DRAF</span>';
                                    if ($doc->status === 'ACTIVE') {
                                        $statusBadge = '<span class="badge-unj badge-st-active">AKTIF</span>';
                                    } elseif ($doc->status === 'VERIFIED') {
                                        $statusBadge = '<span class="badge-unj badge-st-verified">VERIFIED</span>';
                                    } elseif ($doc->status === 'REVIEW') {
                                        $statusBadge = '<span class="badge-unj badge-st-review">REVIEW</span>';
                                    } elseif ($doc->status === 'EXPIRED') {
                                        $statusBadge = '<span class="badge-unj badge-st-expired">KEDALUWARSA</span>';
                                    }

                                    $naskahUrl = '';
                                    $naskahExt = '';
                                    $naskahLabel = '';
                                    foreach (['signed_file' => 'Naskah Resmi', 'draft_file' => 'Draf Naskah', 'docx_path' => 'Draf Naskah (DOCX)'] as $fileCol => $fileLbl) {
                                        $rawPath = trim((string)($doc->{$fileCol} ?? ''));
                                        if ($rawPath !== '' && file_exists(public_path($rawPath))) {
                                            $naskahUrl = asset($rawPath);
                                            $naskahExt = strtolower(pathinfo($rawPath, PATHINFO_EXTENSION));
                                            $naskahLabel = $fileLbl;
                                            break;
                                        }
                                    }
                                @endphp
                                <tr class="home-doc-row" data-jenis="{{ $docTypeName }}" data-status="{{ $doc->status }}">
                                    <td class="text-center text-muted fw-semibold row-seq-num">{{ $index + 1 }}</td>
                                    <td class="text-center">
                                        <span class="badge-unj {{ $typeBadgeClass }}">{{ $docTypeName }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark" style="line-height: 1.35;">
                                            {{ $doc->title ?: ($doc->scope ?: 'Kerja Sama Kemitraan Tridharma') }}
                                        </div>
                                        <div class="text-muted" style="font-size: 0.78rem;">
                                            {{ $doc->partner_name }} &bull; {{ $doc->unit ?: 'Universitas' }}
                                        </div>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        {{ $doc->start_date ? \Carbon\Carbon::parse($doc->start_date)->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="text-center text-nowrap">
                                        {{ $doc->end_date ? \Carbon\Carbon::parse($doc->end_date)->format('d/m/Y') : '-' }}
                                    </td>
                                    <td class="text-center text-nowrap">
                                        {!! $statusBadge !!}
                                    </td>
                                    <td class="text-center">
                                        <button type="button"
                                                class="btn btn-detail-unj btn-sm px-2 py-1 btn-detail-doc"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modal-detail-kerjasama"
                                                data-id="{{ $doc->id }}"
                                                data-docid="{{ $doc->doc_id }}"
                                                data-regid="{{ $doc->reg_id }}"
                                                data-title="{{ $doc->title ?: $doc->scope }}"
                                                data-doctype="{{ $doc->doc_type }}"
                                                data-docnum="{{ $doc->doc_number ?: '-' }}"
                                                data-partnerdocnum="{{ $doc->partner_doc_number ?: '-' }}"
                                                data-partner="{{ $doc->partner_name }}"
                                                data-category="{{ $doc->partner_category }}"
                                                data-unit="{{ $doc->unit }}"
                                                data-status="{{ $doc->status }}"
                                                data-start="{{ $doc->start_date ? \Carbon\Carbon::parse($doc->start_date)->format('d F Y') : '-' }}"
                                                data-end="{{ $doc->end_date ? \Carbon\Carbon::parse($doc->end_date)->format('d F Y') : '-' }}"
                                                data-validity="{{ $doc->validity ?: '-' }}"
                                                data-scope="{{ $doc->scope ?: '-' }}"
                                                data-desc="{{ $doc->description ?: '-' }}"
                                                data-firstsigner="{{ $doc->first_party_signer ?: 'Rektor Universitas Parna Raya' }}"
                                                data-secondsigner="{{ $doc->second_party_signer ?: 'Pimpinan Mitra' }}"
                                                data-naskahurl="{{ $naskahUrl }}"
                                                data-naskahext="{{ $naskahExt }}"
                                                data-naskahlabel="{{ $naskahLabel }}">
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Belum ada dokumen kerja sama yang dipublikasikan.</td>
                                </tr>
                            @endforelse

                            <tr id="homeEmptyFilterRow" class="d-none">
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <div class="fw-semibold text-dark mb-1">Dokumen tidak ditemukan.</div>
                                    <button type="button" class="btn btn-detail-unj btn-sm" onclick="resetHomeTableFilters()">Reset Filter</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div class="pagination-container">
                    <div class="d-flex flex-wrap align-items-center gap-2 text-muted">
                        <span>Menampilkan <strong id="displayedDocCount" class="text-dark">{{ count($allDocuments) }}</strong> dari <strong>{{ count($allDocuments) }}</strong> entri</span>
                        <span>&bull;</span>
                        <div class="d-inline-flex align-items-center gap-1">
                            <label for="homePerPageSelect" class="mb-0">Tampilkan:</label>
                            <select id="homePerPageSelect" class="form-select form-select-sm" style="width: auto; font-size: 0.8rem;">
                                <option value="10" selected>10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="ALL">Semua</option>
                            </select>
                        </div>
                    </div>
                    <div id="homePaginationBtns" class="d-flex align-items-center gap-1 flex-wrap"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- MODAL DETAIL KERJA SAMA -->
    <div class="modal fade" id="modal-detail-kerjasama" tabindex="-1" aria-labelledby="modalDetailKerjasamaLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content rounded-3 border-0 shadow">
                <div class="modal-header text-white" style="background-color: var(--base-500); border-bottom: 2px solid var(--accent-gold);">
                    <h5 class="modal-title fw-bold" id="modalDetailKerjasamaLabel" style="color: #ffffff;">Detail Dokumen Kerja Sama</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="badge-unj badge-unj-mou font-monospace" id="modalDetailType">MoU</span>
                            <span class="badge-unj badge-st-active" id="modalDetailStatus">AKTIF</span>
                            <span class="badge-unj badge-st-draft font-monospace" id="modalDetailDocId">UNIPAR-2026-001</span>
                        </div>
                        <h5 class="fw-bold text-dark mb-1" id="modalDetailTitle">Judul Kerja Sama</h5>
                        <p class="text-muted mb-0 small">Mitra: <strong id="modalDetailPartner">-</strong> (<span id="modalDetailCategory">-</span>)</p>
                    </div>

                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="p-3 rounded bg-light border">
                                <div class="text-muted fw-semibold">Nomor Naskah Pihak I</div>
                                <div class="fw-bold text-dark font-monospace mt-1" id="modalDetailDocNum">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded bg-light border">
                                <div class="text-muted fw-semibold">Nomor Naskah Pihak II</div>
                                <div class="fw-bold text-dark font-monospace mt-1" id="modalDetailPartnerDocNum">-</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted">Unit Pengusul:</span>
                            <div class="fw-bold text-dark" id="modalDetailUnit">-</div>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted">Masa Berlaku:</span>
                            <div class="fw-bold text-dark" id="modalDetailValidity">-</div>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted">Tanggal Mulai:</span>
                            <div class="fw-semibold text-dark" id="modalDetailStart">-</div>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted">Tanggal Berakhir:</span>
                            <div class="fw-semibold text-dark" id="modalDetailEnd">-</div>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted">Penandatangan Pihak I:</span>
                            <div class="fw-semibold text-dark" id="modalDetailFirstSigner">-</div>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted">Penandatangan Pihak II:</span>
                            <div class="fw-semibold text-dark" id="modalDetailSecondSigner">-</div>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">Ruang Lingkup:</span>
                            <div class="p-2 bg-light border rounded mt-1" id="modalDetailScope">-</div>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">Deskripsi:</span>
                            <div class="p-2 bg-light border rounded mt-1" id="modalDetailDesc">-</div>
                        </div>
                        <div class="col-12 pt-2 border-top mt-3" id="modalDetailFileSection">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 rounded border bg-light">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-pdf-fill fs-4 text-danger" id="modalDetailFileIcon"></i>
                                    <div>
                                        <div class="fw-bold text-dark" id="modalDetailFileLabel">File Naskah Kerja Sama</div>
                                        <div class="text-muted" id="modalDetailFileSub" style="font-size: 0.78rem;">Dokumen tersedia untuk dilihat atau diunduh</div>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2" id="modalDetailFileActions">
                                    <button type="button" id="btnToggleNaskahPreview" class="btn btn-detail-unj btn-sm fw-semibold">
                                        <i class="bi bi-eye me-1"></i>Lihat Pratinjau
                                    </button>
                                    <a href="#" id="modalDetailFileOpenBtn" target="_blank" rel="noopener" class="btn btn-primary btn-sm fw-semibold" style="background-color: var(--base-500); border-color: var(--base-500);">
                                        <i class="bi bi-box-arrow-up-right me-1"></i>Buka Naskah
                                    </a>
                                </div>
                            </div>
                            <div id="modalDetailFileEmpty" class="alert alert-secondary py-2 px-3 small mt-2 mb-0 d-none">
                                <i class="bi bi-info-circle me-1"></i>Berkas naskah untuk dokumen ini belum tersedia.
                            </div>
                            <div id="modalDetailFilePreviewBox" class="mt-2 border rounded overflow-hidden d-none" style="background-color: #f8fafc;">
                                <iframe id="modalDetailPdfFrame" title="Pratinjau File Naskah Kerja Sama" src="about:blank" style="width: 100%; height: 430px; border: 0; display: block;"></iframe>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light border-top d-flex justify-content-between">
                    <a href="#" id="modalVerifyBtn" target="_blank" class="btn btn-primary btn-sm fw-bold" style="background-color: var(--base-500); border-color: var(--base-500);">
                        <i class="bi bi-qr-code-scan me-1"></i> Cek Sertifikat Verifikasi
                    </a>
                    <button type="button" class="btn btn-detail-unj btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    @endauth

    <!-- 4. KONTAK (PETA KIRI + INFO ALAMAT KANAN DALAM SOFT PANEL ALA SIKERMA UNJ) -->
    <section class="page-section modern-section" id="contact">
        <div class="container px-4 px-lg-5">
            <div class="row gx-4 gx-lg-5 justify-content-center">
                <div class="col-lg-8 col-xl-6 text-center">
                    <h2 class="mt-0 modern-heading">Kami Menyambut Pertanyaan Anda</h2>
                    <hr class="divider">
                    <p class="modern-subtext mb-5">Jika Anda tertarik untuk memulai kerja sama baru dengan Universitas Parna Raya, silakan hubungi Biro Kerja Sama kami.</p>
                </div>
            </div>

            <div class="row mb-2 soft-panel p-3 p-lg-4 align-items-center g-4">
                <div class="col-md-6">
                    <iframe
                        title="Peta Lokasi Kampus Universitas Parna Raya Manado"
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d1676.9441598607416!2d124.83974933471076!3d1.49078634586218!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3287756a8996d01f%3A0x28c6ce373038c67!2sUniversitas%20Parna%20Raya!5e0!3m2!1sen!2sid!4v1796017450032!5m2!1sen!2sid"
                        width="600"
                        height="450"
                        style="border:0;"
                        allowfullscreen=""
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin">
                    </iframe>
                </div>
                <div class="col-md-6">
                    <div class="mb-4">
                        <h5 class="fw-bold text-dark mb-1">Alamat</h5>
                        <p class="text-muted mb-0">
                            Biro Kerja Sama &amp; Urusan Internasional (BKUI)<br>
                            Gedung Rektorat Lt. 2, Universitas Parna Raya<br>
                            Jl. Sam Ratulangi 1 No.2-3, Wenang Utara, Kec. Wenang, Kota Manado, Sulawesi Utara 95111
                        </p>
                    </div>
                    <div class="mb-4">
                        <h5 class="fw-bold text-dark mb-1">Jam Operasional</h5>
                        <p class="text-muted mb-0">Senin &ndash; Jumat, 08:00 &ndash; 16:00 WITA</p>
                    </div>
                    <div class="mb-3">
                        <h5 class="fw-bold text-dark mb-1">Kontak</h5>
                        <p class="text-muted mb-0">kerjasama@unipar.ac.id</p>
                    </div>
                    <div class="pt-2 border-top d-flex flex-wrap gap-2">
                        @auth
                            <a href="{{ route('simkerma.index') }}" class="btn btn-primary btn-sm fw-semibold" style="background-color: var(--base-500); border-color: var(--base-500);">Buka Portal Internal</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-primary btn-sm fw-semibold" style="background-color: var(--base-500); border-color: var(--base-500);">Login Akun Internal UNIPAR</a>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER GRADIENT ALA SIKERMA UNJ -->
    <footer class="py-5 shadow-lg modern-footer">
        <div class="container px-4 px-lg-5">
            <div class="row align-items-start g-4">
                <div class="col-lg-8">
                    <div class="d-flex flex-column flex-md-row align-items-md-center">
                        <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo Universitas Parna Raya" width="87" height="87" class="me-md-4 mb-3 mb-md-0 flex-shrink-0 drop-shadow" style="object-fit: contain;">
                        <div class="text-white footer-copy">
                            <p>
                                Platform resmi Universitas Parna Raya untuk mengelola dokumen kemitraan, memantau perkembangan pelaksanaan kerja sama, dan mengkoordinasikannya dengan seluruh fakultas dan unit universitas.
                            </p>
                            <p class="mb-1 fw-bold">Universitas Parna Raya</p>
                            <p class="mb-0 small">Copyright &copy; 2021 &ndash; {{ date('Y') }} | SIM-KERMA UNIPAR</p>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <h5 class="text-white fw-bold mb-3">Tautan Cepat</h5>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><a href="#page-top" class="footer-link">Beranda</a></li>
                        <li class="mb-2"><a href="#visi-misi" class="footer-link">Visi &amp; Misi</a></li>
                        @auth
                            <li class="mb-2"><a href="#stats" class="footer-link">Statistik Dokumen</a></li>
                            <li class="mb-2"><a href="#graphic-stat" class="footer-link">Grafik Kemitraan</a></li>
                            <li class="mb-2"><a href="#info" class="footer-link">Daftar Kerja Sama</a></li>
                        @endauth
                        <li class="mb-2"><a href="#contact" class="footer-link">Kontak BKUI</a></li>
                        <li><a href="{{ auth()->check() ? route('simkerma.index') : route('login') }}" class="footer-link">Portal Internal KERMA UNIPAR</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="{{ asset('partial/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('partial/libs/apexcharts/apexcharts.min.js') }}"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Efek Navbar Shrink ala SIKERMA UNJ (Transparan -> Glass Sticky)
            const mainNav = document.getElementById('mainNav');
            const toggleNavbarShrink = () => {
                if (!mainNav) return;
                if (window.scrollY > 24) {
                    mainNav.classList.add('navbar-shrink');
                } else {
                    mainNav.classList.remove('navbar-shrink');
                }
            };
            toggleNavbarShrink();
            document.addEventListener('scroll', toggleNavbarShrink, { passive: true });

            @auth
            // 2. ApexCharts Row 1 (3:9 Layout Sejajar & Readability Terkalibrasi)
            const donutLabels = @json($chartTypeLabels);
            const donutSeries = @json($chartTypeSeries);

            new ApexCharts(document.querySelector("#document-partnership"), {
                chart: { type: 'donut', height: 320, fontFamily: 'Plus Jakarta Sans, sans-serif' },
                series: donutSeries,
                labels: donutLabels,
                colors: ['#0f325e', '#0f766e', '#b45309'],
                legend: { show: true, position: 'bottom', fontSize: '12.5px', labels: { colors: '#1e293b' } },
                dataLabels: { enabled: true, formatter: val => Math.round(val) + "%" },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '62%',
                            labels: {
                                show: true,
                                total: {
                                    show: true,
                                    label: 'Total',
                                    fontSize: '13px',
                                    fontWeight: 700,
                                    color: '#0a2140',
                                    formatter: w => w.globals.seriesTotals.reduce((a, b) => a + b, 0)
                                }
                            }
                        }
                    }
                },
                tooltip: { y: { formatter: val => val + " Dokumen" } }
            }).render();

            const docsPerYearData = @json($docsPerYearSeries);
            const maxYearDocVal = docsPerYearData.reduce((mx, s) => Math.max(mx, ...(s.data || [0])), 0);
            const yearAxisMax = Math.max(10, Math.ceil((maxYearDocVal * 1.2) / 5) * 5);

            new ApexCharts(document.querySelector("#document-per-year"), {
                chart: { type: 'bar', height: 320, toolbar: { show: false }, fontFamily: 'Plus Jakarta Sans, sans-serif' },
                series: docsPerYearData,
                colors: ['#0f325e', '#0f766e', '#b45309'],
                fill: { opacity: 1 },
                plotOptions: {
                    bar: {
                        horizontal: false,
                        columnWidth: '60%',
                        borderRadius: 4,
                        borderRadiusApplication: 'end',
                        dataLabels: { position: 'top' }
                    }
                },
                dataLabels: {
                    enabled: true,
                    offsetY: -20,
                    style: { fontSize: '12px', fontWeight: 700, colors: ['#0f172a'] },
                    formatter: val => (val > 0 ? val : '')
                },
                stroke: { show: true, width: 3, colors: ['transparent'] },
                grid: {
                    borderColor: '#e2e8f0',
                    strokeDashArray: 4,
                    yaxis: { lines: { show: true } }
                },
                xaxis: {
                    categories: @json($yearsRange),
                    labels: { style: { fontSize: '12.5px', fontWeight: 600, colors: '#1e293b' } }
                },
                yaxis: {
                    min: 0,
                    max: yearAxisMax,
                    tickAmount: 5,
                    title: { text: 'Jumlah Dokumen', style: { fontSize: '12px', fontWeight: 600, color: '#334155' } },
                    labels: {
                        style: { fontSize: '12px', colors: '#334155' },
                        formatter: val => Math.round(val)
                    }
                },
                tooltip: {
                    shared: true,
                    intersect: false,
                    y: { formatter: val => val + " Dokumen" }
                },
                legend: { position: 'bottom', fontSize: '12.5px', labels: { colors: '#1e293b' } }
            }).render();

            // 3. ApexCharts Row 2 Interactive (Lazy-Render per Tab + Full Y-Axis + Outer DataLabels)
            const allYearStats = @json($interactiveStats);

            function buildHorizontalChartOptions(color, seriesName, tooltipSuffix, labels, series) {
                const safeLabels = Array.isArray(labels) ? labels : [];
                const safeSeries = Array.isArray(series) ? series : [];
                const maxVal = safeSeries.length ? Math.max(0, ...safeSeries) : 0;
                const tickCount = (maxVal > 0 && maxVal <= 4) ? 4 : 5;
                const stepSize = maxVal > 0 ? Math.max(1, Math.ceil((maxVal * 1.18) / tickCount)) : 1;
                const xaxisMax = stepSize * tickCount;
                const dynHeight = safeLabels.length ? Math.max(240, Math.min(420, safeLabels.length * 44 + 95)) : 280;

                return {
                    chart: { type: 'bar', height: dynHeight, toolbar: { show: false }, fontFamily: 'Plus Jakarta Sans, sans-serif' },
                    colors: [color],
                    fill: { opacity: 1 },
                    series: safeSeries.length ? [{ name: seriesName, data: safeSeries }] : [],
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            borderRadius: 4,
                            borderRadiusApplication: 'end',
                            barHeight: '56%',
                            dataLabels: { position: 'top' }
                        }
                    },
                    dataLabels: {
                        enabled: true,
                        textAnchor: 'start',
                        offsetX: 8,
                        style: { fontSize: '12px', fontWeight: 700, colors: ['#0f172a'] },
                        formatter: val => String(val)
                    },
                    grid: {
                        borderColor: '#e2e8f0',
                        strokeDashArray: 4,
                        xaxis: { lines: { show: true } },
                        yaxis: { lines: { show: false } }
                    },
                    xaxis: {
                        categories: safeLabels,
                        min: 0,
                        max: xaxisMax,
                        tickAmount: tickCount,
                        title: { text: seriesName, style: { fontSize: '12px', fontWeight: 600, color: '#334155' } },
                        labels: {
                            style: { fontSize: '12px', colors: '#334155' },
                            formatter: val => String(Math.round(val))
                        }
                    },
                    yaxis: {
                        labels: {
                            show: true,
                            align: 'right',
                            minWidth: 160,
                            maxWidth: 365,
                            style: { fontSize: '12px', fontWeight: 500, colors: '#1e293b' }
                        }
                    },
                    noData: {
                        text: 'Belum ada dokumen kerja sama pada tahun terpilih.',
                        align: 'center',
                        verticalAlign: 'middle',
                        style: { color: '#475569', fontSize: '13px' }
                    },
                    tooltip: { y: { formatter: val => val + ' ' + tooltipSuffix } }
                };
            }

            const tabChartSpecs = {
                units: {
                    selector: '#chart-faculty-partnership',
                    color: '#0f325e',
                    seriesName: 'Jumlah Dokumen Kerja Sama',
                    tooltipSuffix: 'Dokumen',
                    instance: null
                },
                categories: {
                    selector: '#chart-partner-classification',
                    color: '#0f766e',
                    seriesName: 'Jumlah Mitra Kerja Sama',
                    tooltipSuffix: 'Mitra',
                    instance: null
                },
                nationalities: {
                    selector: '#chart-partner-nationality',
                    color: '#b45309',
                    seriesName: 'Jumlah Mitra Kerja Sama',
                    tooltipSuffix: 'Mitra',
                    instance: null
                }
            };

            const yearSelect = document.getElementById('yearFilterSelect');
            const getSelectedStats = () => {
                const yr = yearSelect ? yearSelect.value : 'all';
                return allYearStats[yr] || allYearStats['all'] || {};
            };

            function renderOrUpdateTabChart(key) {
                const spec = tabChartSpecs[key];
                const stats = getSelectedStats();
                const d = stats[key] || { labels: [], series: [] };
                const opts = buildHorizontalChartOptions(spec.color, spec.seriesName, spec.tooltipSuffix, d.labels, d.series);
                if (!spec.instance) {
                    const el = document.querySelector(spec.selector);
                    if (el) {
                        spec.instance = new ApexCharts(el, opts);
                        spec.instance.render();
                    }
                } else {
                    spec.instance.updateOptions(opts, false, true);
                }
            }

            // Render Tab 1 (aktif saat awal); Tab 2 & Tab 3 di-render saat tab dibuka agar lebar kontainer nyata > 0
            renderOrUpdateTabChart('units');

            if (yearSelect) {
                yearSelect.addEventListener('change', function () {
                    Object.keys(tabChartSpecs).forEach(key => {
                        if (tabChartSpecs[key].instance) {
                            renderOrUpdateTabChart(key);
                        }
                    });
                });
            }

            const statsTabs = document.getElementById('statsTabs');
            if (statsTabs) {
                statsTabs.addEventListener('shown.bs.tab', function (ev) {
                    const id = ev.target ? ev.target.id : '';
                    if (id === 'tab-unit') renderOrUpdateTabChart('units');
                    else if (id === 'tab-cat') renderOrUpdateTabChart('categories');
                    else if (id === 'tab-nat') renderOrUpdateTabChart('nationalities');
                });
            }

            // 4. Table Filter & Pagination
            const filterJenis = document.getElementById('filterJenisDok');
            const filterStatus = document.getElementById('filterStatusDok');
            const searchInput = document.getElementById('searchTableInput');
            const btnReset = document.getElementById('btnResetHomeFilter');
            const perPageSelect = document.getElementById('homePerPageSelect');
            const paginationBtns = document.getElementById('homePaginationBtns');
            const emptyRow = document.getElementById('homeEmptyFilterRow');
            const tableRows = Array.from(document.querySelectorAll('#tableBodyDocuments tr.home-doc-row'));
            const countDisplay = document.getElementById('displayedDocCount');
            let currentHomePage = 1;

            function renderHomeTable(resetPage = false) {
                if (resetPage) currentHomePage = 1;
                const jenisVal = (filterJenis ? filterJenis.value : '').toLowerCase().trim();
                const statusVal = (filterStatus ? filterStatus.value : '').toUpperCase().trim();
                const searchVal = (searchInput ? searchInput.value : '').toLowerCase().trim();

                if (btnReset) {
                    btnReset.classList.toggle('d-none', !(jenisVal || statusVal || searchVal));
                }

                const matched = tableRows.filter(row => {
                    const rowJenis = (row.getAttribute('data-jenis') || '').toLowerCase();
                    const rowStatus = (row.getAttribute('data-status') || '').toUpperCase();
                    const rowText = row.innerText.toLowerCase();
                    return (!jenisVal || rowJenis === jenisVal) &&
                           (!statusVal || rowStatus === statusVal) &&
                           (!searchVal || rowText.includes(searchVal));
                });

                const totalMatched = matched.length;
                if (countDisplay) countDisplay.innerText = totalMatched;

                if (totalMatched === 0) {
                    tableRows.forEach(r => r.style.display = 'none');
                    if (emptyRow) emptyRow.classList.remove('d-none');
                    if (paginationBtns) paginationBtns.innerHTML = '';
                    return;
                }
                if (emptyRow) emptyRow.classList.add('d-none');

                const perPageRaw = perPageSelect ? perPageSelect.value : '10';
                const pageSize = perPageRaw === 'ALL' ? totalMatched : Math.max(1, parseInt(perPageRaw, 10) || 10);
                const totalPages = Math.max(1, Math.ceil(totalMatched / pageSize));
                if (currentHomePage > totalPages) currentHomePage = totalPages;

                const startIdx = (currentHomePage - 1) * pageSize;
                const endIdx = startIdx + pageSize;
                let seq = startIdx + 1;

                tableRows.forEach(r => r.style.display = 'none');
                matched.slice(startIdx, endIdx).forEach(r => {
                    r.style.display = '';
                    const numCell = r.querySelector('.row-seq-num');
                    if (numCell) numCell.innerText = seq++;
                });

                if (paginationBtns) {
                    paginationBtns.innerHTML = '';
                    if (totalPages > 1) {
                        const addBtn = (label, targetPage, isActive, isDisabled) => {
                            const b = document.createElement('button');
                            b.type = 'button';
                            b.className = 'home-page-btn' + (isActive ? ' active' : '');
                            b.innerText = label;
                            b.disabled = !!isDisabled;
                            b.addEventListener('click', () => {
                                currentHomePage = targetPage;
                                renderHomeTable(false);
                            });
                            paginationBtns.appendChild(b);
                        };
                        addBtn('‹', currentHomePage - 1, false, currentHomePage === 1);
                        for (let p = 1; p <= totalPages; p++) {
                            if (p === 1 || p === totalPages || Math.abs(p - currentHomePage) <= 1) {
                                addBtn(String(p), p, p === currentHomePage, false);
                            } else if (Math.abs(p - currentHomePage) === 2) {
                                const ell = document.createElement('span');
                                ell.className = 'px-1 text-muted';
                                ell.innerText = '...';
                                paginationBtns.appendChild(ell);
                            }
                        }
                        addBtn('›', currentHomePage + 1, false, currentHomePage === totalPages);
                    }
                }
            }

            window.resetHomeTableFilters = function () {
                if (filterJenis) filterJenis.value = '';
                if (filterStatus) filterStatus.value = '';
                if (searchInput) searchInput.value = '';
                renderHomeTable(true);
            };

            if (filterJenis) filterJenis.addEventListener('change', () => renderHomeTable(true));
            if (filterStatus) filterStatus.addEventListener('change', () => renderHomeTable(true));
            if (searchInput) searchInput.addEventListener('input', () => renderHomeTable(true));
            if (perPageSelect) perPageSelect.addEventListener('change', () => renderHomeTable(true));
            if (btnReset) btnReset.addEventListener('click', window.resetHomeTableFilters);

            renderHomeTable(true);

            // 5. Modal Detail + Pratinjau File Naskah
            const detailModalEl = document.getElementById('modal-detail-kerjasama');
            const previewToggleBtn = document.getElementById('btnToggleNaskahPreview');
            const openFileBtn = document.getElementById('modalDetailFileOpenBtn');
            const fileActionsBox = document.getElementById('modalDetailFileActions');
            const fileEmptyAlert = document.getElementById('modalDetailFileEmpty');
            const previewBox = document.getElementById('modalDetailFilePreviewBox');
            const pdfFrame = document.getElementById('modalDetailPdfFrame');
            const fileLabelEl = document.getElementById('modalDetailFileLabel');
            const fileSubEl = document.getElementById('modalDetailFileSub');
            const fileIconEl = document.getElementById('modalDetailFileIcon');
            let currentNaskahUrl = '';

            function resetNaskahPreview() {
                if (previewBox) previewBox.classList.add('d-none');
                if (pdfFrame) pdfFrame.src = 'about:blank';
                if (previewToggleBtn) {
                    previewToggleBtn.innerHTML = '<i class="bi bi-eye me-1"></i>Lihat Pratinjau';
                }
            }

            if (previewToggleBtn) {
                previewToggleBtn.addEventListener('click', function () {
                    if (!currentNaskahUrl || !previewBox || !pdfFrame) return;
                    const isHidden = previewBox.classList.contains('d-none');
                    if (isHidden) {
                        pdfFrame.src = currentNaskahUrl;
                        previewBox.classList.remove('d-none');
                        previewToggleBtn.innerHTML = '<i class="bi bi-eye-slash me-1"></i>Tutup Pratinjau';
                    } else {
                        resetNaskahPreview();
                    }
                });
            }

            if (detailModalEl) {
                detailModalEl.addEventListener('hidden.bs.modal', resetNaskahPreview);
            }

            document.querySelectorAll('.btn-detail-doc').forEach(btn => {
                btn.addEventListener('click', function () {
                    resetNaskahPreview();

                    document.getElementById('modalDetailTitle').innerText = this.getAttribute('data-title') || '-';
                    document.getElementById('modalDetailType').innerText = this.getAttribute('data-doctype') || '-';
                    document.getElementById('modalDetailStatus').innerText = this.getAttribute('data-status') || '-';
                    document.getElementById('modalDetailDocId').innerText = this.getAttribute('data-docid') || '-';
                    document.getElementById('modalDetailPartner').innerText = this.getAttribute('data-partner') || '-';
                    document.getElementById('modalDetailCategory').innerText = this.getAttribute('data-category') || '-';
                    document.getElementById('modalDetailDocNum').innerText = this.getAttribute('data-docnum') || '-';
                    document.getElementById('modalDetailPartnerDocNum').innerText = this.getAttribute('data-partnerdocnum') || '-';
                    document.getElementById('modalDetailUnit').innerText = this.getAttribute('data-unit') || '-';
                    document.getElementById('modalDetailValidity').innerText = this.getAttribute('data-validity') || '-';
                    document.getElementById('modalDetailStart').innerText = this.getAttribute('data-start') || '-';
                    document.getElementById('modalDetailEnd').innerText = this.getAttribute('data-end') || '-';
                    document.getElementById('modalDetailFirstSigner').innerText = this.getAttribute('data-firstsigner') || '-';
                    document.getElementById('modalDetailSecondSigner').innerText = this.getAttribute('data-secondsigner') || '-';
                    document.getElementById('modalDetailScope').innerText = this.getAttribute('data-scope') || '-';
                    document.getElementById('modalDetailDesc').innerText = this.getAttribute('data-desc') || '-';

                    currentNaskahUrl = this.getAttribute('data-naskahurl') || '';
                    const naskahExt = (this.getAttribute('data-naskahext') || '').toLowerCase();
                    const naskahLabel = this.getAttribute('data-naskahlabel') || 'File Naskah Kerja Sama';

                    if (currentNaskahUrl) {
                        if (fileActionsBox) fileActionsBox.classList.remove('d-none');
                        if (fileEmptyAlert) fileEmptyAlert.classList.add('d-none');
                        if (fileLabelEl) fileLabelEl.innerText = naskahLabel;
                        if (fileSubEl) fileSubEl.innerText = naskahExt === 'pdf'
                            ? 'Format PDF — dapat dipratinjau langsung atau dibuka di tab baru'
                            : 'Klik Buka Naskah untuk mengunduh/melihat berkas (' + (naskahExt.toUpperCase() || 'DOC') + ')';
                        if (fileIconEl) {
                            fileIconEl.className = naskahExt === 'pdf'
                                ? 'bi bi-file-earmark-pdf-fill fs-4 text-danger'
                                : 'bi bi-file-earmark-word-fill fs-4 text-primary';
                        }
                        if (openFileBtn) openFileBtn.href = currentNaskahUrl;
                        if (previewToggleBtn) previewToggleBtn.classList.toggle('d-none', naskahExt !== 'pdf');
                    } else {
                        if (fileActionsBox) fileActionsBox.classList.add('d-none');
                        if (fileEmptyAlert) fileEmptyAlert.classList.remove('d-none');
                        if (fileLabelEl) fileLabelEl.innerText = 'File Naskah Kerja Sama';
                        if (fileSubEl) fileSubEl.innerText = 'Belum ada berkas terunggah';
                    }

                    const regId = this.getAttribute('data-regid');
                    const verifyBtn = document.getElementById('modalVerifyBtn');
                    if (verifyBtn && regId) {
                        verifyBtn.href = '/verify/' + regId;
                        verifyBtn.style.display = 'inline-flex';
                    } else if (verifyBtn) {
                        verifyBtn.style.display = 'none';
                    }
                });
            });

            // Interaktif: Klik Kartu Statistik (MoU/MoA/IA) untuk lompat & filter tabel
            document.querySelectorAll('#stats .glass-card[data-stat-type]').forEach(function(card) {
                card.addEventListener('click', function() {
                    var docType = this.getAttribute('data-stat-type');
                    var filterEl = document.getElementById('filterJenisDok');
                    var infoSec = document.getElementById('info');
                    if (filterEl && docType) {
                        filterEl.value = docType;
                        filterEl.dispatchEvent(new Event('change'));
                    }
                    if (infoSec) {
                        infoSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });

            // Animasi hitung angka saat #stats terlihat + sorot link navbar aktif saat scroll
            var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            var statNums = document.querySelectorAll('#stats .glass-card-num[data-target]');
            var statsSec = document.getElementById('stats');

            if (!reduceMotion && 'IntersectionObserver' in window && statNums.length > 0 && statsSec) {
                var counted = false;
                var startCountAnimation = function() {
                    if (counted) return;
                    counted = true;
                    var duration = 950;
                    var startTime = null;
                    function tick(now) {
                        if (!startTime) startTime = now;
                        var progress = Math.min(1, (now - startTime) / duration);
                        var eased = 1 - Math.pow(1 - progress, 3);
                        statNums.forEach(function(el) {
                            var target = parseInt(el.getAttribute('data-target') || '0', 10);
                            if (!isNaN(target)) {
                                el.textContent = String(Math.round(target * eased));
                            }
                        });
                        if (progress < 1) {
                            requestAnimationFrame(tick);
                        }
                    }
                    requestAnimationFrame(tick);
                };

                var checkStatsTrigger = function() {
                    if (counted) return;
                    var r = statsSec.getBoundingClientRect();
                    var vh = window.innerHeight || document.documentElement.clientHeight;
                    if (r.top <= vh - 40 && r.bottom > 0) {
                        startCountAnimation();
                    } else if (r.bottom <= 0) {
                        counted = true;
                        statNums.forEach(function(el) {
                            el.textContent = el.getAttribute('data-target') || '0';
                        });
                    }
                };

                var statsRect = statsSec.getBoundingClientRect();
                if (statsRect.bottom <= 0) {
                    counted = true;
                } else {
                    if (statsRect.top <= (window.innerHeight || document.documentElement.clientHeight) - 40) {
                        statNums.forEach(function(el) { el.textContent = '0'; });
                        startCountAnimation();
                    } else {
                        statNums.forEach(function(el) { el.textContent = '0'; });
                        var obs = new IntersectionObserver(function(entries) {
                            if (entries.some(function(e) { return e.isIntersecting; })) {
                                startCountAnimation();
                                obs.disconnect();
                            }
                        }, { threshold: 0.05 });
                        obs.observe(statsSec);
                        window.addEventListener('scroll', checkStatsTrigger, { passive: true });
                    }
                }
            }
            @endauth
        });
    </script>
</body>
</html>
