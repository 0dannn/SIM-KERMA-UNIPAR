<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SIM-KERMA UNIPAR - Sistem Informasi Dokumen Kerja Sama' }}</title>

    <!-- App favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo-unipar.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-unipar.png') }}">

    <!-- Google Fonts: IBM Plex Sans & Public Sans, Mulish, Instrument Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Instrument+Sans:wght@400;500;600;700&family=Mulish:wght@600;700&family=Spline+Sans+Mono:wght@400&display=swap" rel="stylesheet">

    <!-- Preloader CSS -->
    <link rel="stylesheet" href="{{ asset('partial/css/preloader.min.css') }}" type="text/css" />

    <!-- Bootstrap CSS (Minia theme) -->
    <link href="{{ asset('partial/css/bootstrap.min.css') }}" id="bootstrap-style" rel="stylesheet" type="text/css" />

    <!-- Icons CSS (Boxicons, Feather, Material Design, FontAwesome) -->
    <link href="{{ asset('partial/css/icons.min.css') }}" rel="stylesheet" type="text/css" />
    <!-- Bootstrap Icons (Supplementary) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- App CSS (Minia theme) -->
    <link href="{{ asset('partial/css/app.min.css') }}" id="app-style" rel="stylesheet" type="text/css" />

    <!-- SweetAlert2 CSS -->
    <link href="{{ asset('partial/libs/sweetalert2/sweetalert2.min.css') }}" rel="stylesheet" type="text/css" />

    <style>
        /* Penyesuaian Tema Minia & Harmonisasi Komponen SIM-KERMA UNIPAR */
        body {
            font-family: "IBM Plex Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f4f5f8;
            color: #495057;
        }

        /* Branding Navbar (Tema Terang Bersih Sesuai Minia) */
        .navbar-brand-box {
            background: #ffffff !important;
            border-right: 1px solid #e9e9ef !important;
            box-shadow: none !important;
        }
        .navbar-brand-box .logo-txt {
            font-size: 1.05rem;
            font-weight: 700;
            color: #5156be !important;
            letter-spacing: 0.8px;
        }

        /* Topbar & Search (Tema Terang) */
        #page-topbar,
        body[data-topbar="dark"] #page-topbar {
            background-color: #ffffff !important;
            border-bottom: 1px solid #e9e9ef !important;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03) !important;
        }
        .app-search .form-control {
            border-radius: 20px;
            padding-left: 18px;
            padding-right: 45px;
            background-color: #f3f3f9;
            font-size: 0.84rem;
        }
        .app-search .btn {
            border-radius: 20px;
            width: 34px;
            height: 34px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Vertical Sidebar Styling (Tema Terang Bersih Minia kerma_lama) */
        .vertical-menu,
        body[data-sidebar="dark"] .vertical-menu,
        body[data-sidebar="light"] .vertical-menu {
            background: #ffffff !important;
            border-right: 1px solid #e9e9ef !important;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04) !important;
        }
        #sidebar-menu ul li.menu-title,
        body[data-sidebar="dark"] #sidebar-menu ul li.menu-title {
            color: #7b8190 !important;
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-weight: 600;
            padding: 14px 20px 6px;
        }
        #sidebar-menu ul li a,
        body[data-sidebar="dark"] #sidebar-menu ul li a {
            color: #555b6d !important;
            font-size: 0.84rem;
            font-weight: 500;
            padding: 10px 18px;
            display: flex;
            align-items: center;
            transition: all 0.2s ease;
            text-decoration: none;
            border-radius: 6px;
            margin: 2px 10px;
        }
        #sidebar-menu ul li a i,
        body[data-sidebar="dark"] #sidebar-menu ul li a i {
            font-size: 1.15rem;
            min-width: 1.75rem;
            color: #74788d !important;
            transition: all 0.2s ease;
        }
        #sidebar-menu ul li a:hover,
        body[data-sidebar="dark"] #sidebar-menu ul li a:hover {
            color: #5156be !important;
            background-color: #f3f3f9 !important;
        }
        #sidebar-menu ul li a:hover i,
        body[data-sidebar="dark"] #sidebar-menu ul li a:hover i {
            color: #5156be !important;
        }
        #sidebar-menu ul li a.active,
        #sidebar-menu ul li.mm-active > a,
        body[data-sidebar="dark"] #sidebar-menu ul li a.active,
        body[data-sidebar="dark"] #sidebar-menu ul li.mm-active > a {
            color: #ffffff !important;
            background-color: #5156be !important;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(81, 86, 190, 0.3) !important;
        }
        #sidebar-menu ul li a.active i,
        #sidebar-menu ul li.mm-active > a i,
        body[data-sidebar="dark"] #sidebar-menu ul li a.active i,
        body[data-sidebar="dark"] #sidebar-menu ul li.mm-active > a i {
            color: #ffffff !important;
        }
        #sidebar-menu ul li a.has-arrow::after {
            margin-left: auto;
            font-size: 0.9rem;
        }
        #sidebar-menu ul li ul.sub-menu {
            padding: 4px 0 6px 0 !important;
            list-style: none;
        }
        #sidebar-menu ul li ul.sub-menu li a,
        body[data-sidebar="dark"] #sidebar-menu ul li ul.sub-menu li a {
            padding: 8px 14px 8px 38px !important;
            margin: 2px 10px 2px 14px !important;
            font-size: 0.81rem !important;
            font-weight: 500 !important;
            color: #555b6d !important;
            background-color: transparent !important;
            box-shadow: none !important;
            border-radius: 6px;
            position: relative;
        }
        #sidebar-menu ul li ul.sub-menu li a::before {
            content: "";
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background-color: #94a3b8;
            position: absolute;
            left: 22px;
            top: 50%;
            transform: translateY(-50%);
            transition: background-color 0.2s ease;
        }
        #sidebar-menu ul li ul.sub-menu li a:hover,
        body[data-sidebar="dark"] #sidebar-menu ul li ul.sub-menu li a:hover {
            color: #5156be !important;
            background-color: #f3f4fb !important;
        }
        #sidebar-menu ul li ul.sub-menu li a.active,
        body[data-sidebar="dark"] #sidebar-menu ul li ul.sub-menu li a.active {
            color: #5156be !important;
            background-color: #eef0fb !important;
            font-weight: 600 !important;
            box-shadow: none !important;
        }
        #sidebar-menu ul li ul.sub-menu li a.active::before {
            background-color: #5156be;
        }

        /* Sidebar Footer / User Identity (Tema Terang) */
        .sidebar-bottom-profile {
            background-color: #f8f9fa !important;
            border-top: 1px solid #e9e9ef !important;
            padding: 14px 18px;
            margin-top: auto;
            transition: all 0.2s ease;
        }

        /* ============================================================== */
        /* PERBAIKAN SIDEBAR KETIKA DI-MINIMIZE (data-sidebar-size="sm")  */
        /* ============================================================== */
        body[data-sidebar-size="sm"] .navbar-brand-box {
            width: 70px !important;
            padding: 0 !important;
            text-align: center !important;
        }
        body[data-sidebar-size="sm"] .navbar-brand-box .logo span.logo-lg {
            display: none !important;
        }
        body[data-sidebar-size="sm"] .navbar-brand-box .logo span.logo-sm {
            display: inline-block !important;
            line-height: 70px !important;
        }
        body[data-sidebar-size="sm"] #vertical-menu-btn {
            margin-left: 0 !important;
            margin-right: 15px !important;
        }
        body[data-sidebar-size="sm"] .vertical-menu {
            width: 70px !important;
            position: absolute !important;
            z-index: 1001 !important;
        }
        body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu .menu-title {
            display: none !important;
        }
        body[data-sidebar-size="sm"] #sidebar-menu ul li a {
            margin: 4px 0 !important;
            padding: 12px 0 !important;
            text-align: center !important;
            justify-content: center !important;
            border-radius: 0 !important;
            display: block !important;
            width: 70px !important;
        }
        body[data-sidebar-size="sm"] #sidebar-menu ul li a i {
            min-width: unset !important;
            margin: 0 auto !important;
            font-size: 1.35rem !important;
            display: block !important;
            line-height: 1 !important;
        }
        body[data-sidebar-size="sm"] #sidebar-menu ul li a span {
            display: none !important;
        }
        /* Hover flyout state for minimized sidebar items */
        body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu > ul > li:hover > a {
            position: relative !important;
            width: 250px !important;
            background-color: #ffffff !important;
            color: #5156be !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08) !important;
            border: 1px solid #e9e9ef !important;
            border-left: none !important;
            border-radius: 0 6px 6px 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: flex-start !important;
            padding: 12px 18px !important;
            z-index: 1005 !important;
            text-align: left !important;
        }
        body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu > ul > li:hover > a i {
            margin: 0 12px 0 0 !important;
            color: #5156be !important;
            font-size: 1.25rem !important;
            display: inline-block !important;
        }
        body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu > ul > li:hover > a span {
            display: inline !important;
            padding-left: 0 !important;
            white-space: nowrap !important;
            font-size: 0.84rem !important;
            font-weight: 600 !important;
            color: #5156be !important;
        }
        /* Active item in minimized state */
        body[data-sidebar-size="sm"] #sidebar-menu ul li.mm-active > a,
        body[data-sidebar-size="sm"] #sidebar-menu ul li a.active {
            background-color: #5156be !important;
            color: #ffffff !important;
        }
        body[data-sidebar-size="sm"] #sidebar-menu ul li.mm-active > a i,
        body[data-sidebar-size="sm"] #sidebar-menu ul li a.active i {
            color: #ffffff !important;
        }
        body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu > ul > li.mm-active:hover > a {
            background-color: #5156be !important;
            color: #ffffff !important;
        }
        body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu > ul > li.mm-active:hover > a i,
        body[data-sidebar-size="sm"] .vertical-menu #sidebar-menu > ul > li.mm-active:hover > a span {
            color: #ffffff !important;
        }
        /* Sembunyikan profil teks di bagian bawah sidebar saat di-minimize agar tidak overflow */
        body[data-sidebar-size="sm"] .sidebar-bottom-profile {
            display: none !important;
        }

        /* Cegah / Netralkan Segala Efek Tema Gelap (Force Pure Light) */
        body[data-layout-mode="dark"],
        body[data-layout-mode="dark"] .vertical-menu,
        body[data-layout-mode="dark"] #page-topbar,
        body[data-layout-mode="dark"] .navbar-brand-box {
            background-color: #ffffff !important;
            color: #495057 !important;
        }
        body[data-layout-mode="dark"] .card {
            background-color: #ffffff !important;
            color: #495057 !important;
            border-color: #e9e9ef !important;
        }

        /* Cards & Containers */
        .card, .card-wireframe {
            background-color: #ffffff;
            border: 1px solid #e9e9ef !important;
            border-radius: 8px !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04) !important;
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #ffffff !important;
            border-bottom: 1px solid #f3f3f9 !important;
            padding: 14px 20px !important;
            border-top-left-radius: 8px !important;
            border-top-right-radius: 8px !important;
        }
        .card-body {
            padding: 20px !important;
        }
        .card-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: #495057;
            margin-bottom: 0;
        }

        /* Tabel Sesuai Desain Eksak kerma_lama */
        .table-responsive {
            border: 1px solid #e9e9ef !important;
            border-radius: 6px;
            background-color: #ffffff;
            margin-bottom: 1rem;
        }
        /* Hilangkan double-border & margin bawah saat table-responsive berada langsung di dalam card */
        .card > .table-responsive,
        .card-wireframe > .table-responsive {
            border: none !important;
            border-radius: 0 !important;
            margin-bottom: 0 !important;
        }
        .card > .table-responsive > .table,
        .card-wireframe > .table-responsive > .table {
            border-left: none !important;
            border-right: none !important;
        }
        .card-footer {
            border-bottom-left-radius: 8px !important;
            border-bottom-right-radius: 8px !important;
        }
        .table, .table-wireframe, .table-bordered {
            margin-bottom: 0 !important;
            color: #495057;
            border: 1px solid #e9e9ef !important;
            border-collapse: collapse !important;
        }
        .table thead th, .table-wireframe thead th, .table-bordered thead th {
            background-color: #f8f9fa !important;
            color: #495057 !important;
            font-weight: 600 !important;
            font-size: 0.81rem !important;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 11px 14px !important;
            border: 1px solid #e9e9ef !important;
            vertical-align: middle;
        }
        .table tbody td, .table-wireframe tbody td, .table-bordered tbody td {
            padding: 11px 14px !important;
            border: 1px solid #e9e9ef !important;
            font-size: 0.84rem;
            vertical-align: middle;
            color: #495057;
        }
        .table tbody tr:nth-of-type(odd), .table-wireframe tbody tr:nth-of-type(odd) {
            background-color: #ffffff;
        }
        .table tbody tr:nth-of-type(even), .table-wireframe tbody tr:nth-of-type(even) {
            background-color: #fafbfe;
        }
        .table tbody tr:hover, .table-wireframe tbody tr:hover {
            background-color: #f1f5f9 !important;
        }

        /* Form Labels & Controls */
        .form-label {
            font-weight: 500;
            color: #495057;
            font-size: 0.84rem;
            margin-bottom: 6px;
        }
        .form-control, .form-select {
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 0.85rem;
            padding: 7px 12px;
            color: #495057;
        }
        .form-select {
            padding-right: 2.25rem;
            text-overflow: ellipsis;
        }
        .form-select-sm {
            padding-top: 0.34rem;
            padding-bottom: 0.34rem;
            padding-left: 0.7rem;
            padding-right: 2.1rem !important;
            font-size: 0.82rem;
            text-overflow: ellipsis;
        }
        .form-control:focus, .form-select:focus {
            border-color: #5156be;
            box-shadow: 0 0 0 0.15rem rgba(81, 86, 190, 0.2);
        }

        /* Tombol & Aksi (Minia Theme) */
        .btn {
            border-radius: 6px;
            font-size: 0.84rem;
            font-weight: 500;
            padding: 6px 14px;
            transition: all 0.2s;
        }
        .btn-sm {
            padding: 4px 10px;
            font-size: 0.76rem;
            border-radius: 4px;
        }
        .btn-primary {
            background-color: #5156be !important;
            border-color: #5156be !important;
            color: #ffffff !important;
        }
        .btn-primary:hover, .btn-primary:focus {
            background-color: #4549a2 !important;
            border-color: #4549a2 !important;
            color: #ffffff !important;
        }
        .btn-outline-primary {
            color: #4549a2 !important;
            border-color: #5156be !important;
        }
        .btn-outline-primary:hover, .btn-outline-primary:focus {
            background-color: #5156be !important;
            border-color: #5156be !important;
            color: #ffffff !important;
        }
        .btn-success {
            background-color: #157347 !important;
            border-color: #157347 !important;
            color: #ffffff !important;
        }
        .btn-info {
            background-color: #0c63a7 !important;
            border-color: #0c63a7 !important;
            color: #ffffff !important;
        }
        .btn-warning {
            background-color: #ffbf53 !important;
            border-color: #ffbf53 !important;
            color: #212529 !important;
        }
        .btn-danger {
            background-color: #fd625e !important;
            border-color: #fd625e !important;
        }

        /* Badges & Soft Badges */
        .badge {
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.72rem;
            letter-spacing: 0.02em;
        }
        .badge.bg-primary { background-color: #5156be !important; }
        .badge.bg-success { background-color: #147a50 !important; color: #ffffff !important; }
        .badge.bg-info    { background-color: #0c63a7 !important; color: #ffffff !important; }
        .badge.bg-warning { background-color: #ffbf53 !important; color: #212529 !important; }
        .badge.bg-danger  { background-color: #c0322f !important; color: #ffffff !important; }
        .badge.bg-secondary { background-color: #74788d !important; }
        .badge-soft-primary { background-color: rgba(81, 86, 190, 0.12) !important; color: #3c409c !important; }
        .badge-soft-success { background-color: rgba(42, 181, 125, 0.13) !important; color: #116944 !important; }
        .badge-soft-info    { background-color: rgba(75, 166, 239, 0.14) !important; color: #0c63a7 !important; }
        .badge-soft-warning { background-color: rgba(255, 191, 83, 0.20) !important; color: #805300 !important; }
        .badge-soft-danger  { background-color: rgba(253, 98, 94, 0.13)  !important; color: #c0322f !important; }
        .badge-soft-secondary { background-color: rgba(116, 120, 141, 0.14) !important; color: #545869 !important; }

        /* Subtle helpers & WCAG AA Muted/Secondary Contrast */
        .text-primary { color: #5156be !important; }
        .text-success { color: #116944 !important; }
        .kpi-val-warning { color: #9a5b00 !important; }
        .text-muted, .text-secondary { color: #595e70 !important; }
        .breadcrumb-item.active { color: #525768 !important; }
        .btn-outline-secondary { color: #525768 !important; border-color: #94a3b8 !important; }
        .btn-outline-secondary:hover { background-color: #525768 !important; border-color: #525768 !important; color: #ffffff !important; }
        .modal-header.bg-dark .text-white-50 { color: rgba(255, 255, 255, 0.80) !important; }
        .modal-header.bg-dark .modal-title,
        .modal-header.bg-primary .modal-title,
        .modal-header.text-white .modal-title {
            color: #ffffff !important;
        }
        .border-primary { border-color: #5156be !important; }
        .bg-soft-primary { background-color: rgba(81, 86, 190, 0.1) !important; }
        .bg-soft-success { background-color: rgba(42, 181, 125, 0.1) !important; }
        .bg-soft-warning { background-color: rgba(255, 191, 83, 0.1) !important; }
        .bg-soft-danger  { background-color: rgba(253, 98, 94, 0.1) !important; }
        .bg-soft-info    { background-color: rgba(75, 166, 239, 0.1) !important; }
        .bg-soft-secondary { background-color: rgba(116, 120, 141, 0.1) !important; }

        /* Kompatibilitas Bootstrap 5.3 subtle/emphasis & spacing halus pada Bootstrap 5.0.2 */
        .bg-primary-subtle { background-color: rgba(81, 86, 190, 0.12) !important; }
        .border-primary-subtle { border-color: rgba(81, 86, 190, 0.28) !important; }
        .bg-success-subtle { background-color: rgba(42, 181, 125, 0.12) !important; }
        .border-success-subtle { border-color: rgba(42, 181, 125, 0.28) !important; }
        .bg-info-subtle { background-color: rgba(75, 166, 239, 0.13) !important; }
        .border-info-subtle { border-color: rgba(75, 166, 239, 0.30) !important; }
        .text-info-emphasis { color: #1976b2 !important; }
        .bg-warning-subtle { background-color: rgba(255, 191, 83, 0.18) !important; }
        .border-warning-subtle { border-color: rgba(255, 191, 83, 0.42) !important; }
        .text-warning-emphasis { color: #7a4c00 !important; }
        .bg-danger-subtle { background-color: rgba(253, 98, 94, 0.12) !important; }
        .border-danger-subtle { border-color: rgba(253, 98, 94, 0.28) !important; }
        .bg-secondary-subtle { background-color: rgba(116, 120, 141, 0.12) !important; }
        .border-secondary-subtle { border-color: rgba(116, 120, 141, 0.28) !important; }
        .bg-light-subtle { background-color: #f8f9fa !important; }

        .p-2\.5 { padding: 0.625rem !important; }
        .p-3\.5 { padding: 0.875rem !important; }
        .py-0\.5 { padding-top: 0.125rem !important; padding-bottom: 0.125rem !important; }
        .py-1\.5 { padding-top: 0.375rem !important; padding-bottom: 0.375rem !important; }
        .py-2\.5 { padding-top: 0.625rem !important; padding-bottom: 0.625rem !important; }
        .px-1\.5 { padding-left: 0.375rem !important; padding-right: 0.375rem !important; }
        .px-2\.5 { padding-left: 0.625rem !important; padding-right: 0.625rem !important; }
        .mt-0\.5 { margin-top: 0.125rem !important; }
        .mb-0\.5 { margin-bottom: 0.125rem !important; }
        .mb-1\.5 { margin-bottom: 0.375rem !important; }
        .mb-2\.5 { margin-bottom: 0.625rem !important; }
        .me-0\.5 { margin-right: 0.125rem !important; }
        .me-1\.5 { margin-right: 0.375rem !important; }
        .gap-0\.5 { gap: 0.125rem !important; }
        .gap-1\.5 { gap: 0.375rem !important; }
        .gap-2\.5 { gap: 0.625rem !important; }
        .shadow-2xs { box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important; }
        .overflow-x-auto { overflow-x: auto !important; }
        .overflow-y-auto { overflow-y: auto !important; }
        .dropdown-toggle-no-caret::after { display: none !important; }

        /* Menu 1 Dashboard — Interactive Cards, Icon Boxes & Distribution Bars */
        .dash-kpi-card {
            transition: transform 0.15s ease, box-shadow 0.15s ease;
            cursor: pointer;
            text-decoration: none !important;
            display: block;
        }
        .dash-kpi-card:hover,
        .dash-kpi-card:focus-visible {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08) !important;
            outline: 2px solid rgba(81, 86, 190, 0.35);
        }
        .dash-kpi-icon {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .dash-dist-link {
            color: inherit;
            text-decoration: none !important;
            transition: background-color 0.15s ease;
        }
        .dash-dist-link:hover,
        .dash-dist-link:focus-visible {
            background-color: #f8f9ff !important;
        }
        .dash-dist-bar {
            height: 5px;
            border-radius: 999px;
            background-color: #eef0f7;
            overflow: hidden;
        }

        /* Menu 3 Repositori Dokumen — Table Card & Filter Bar Polish */
        .repo-filter-bar {
            background-color: #f8f9fa;
            border-bottom: 1px solid #e9e9ef;
            padding: 10px 16px 0 16px;
        }
        #repoTabs {
            border-bottom: none;
            gap: 4px;
            margin-bottom: 0;
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: none;
        }
        #repoTabs::-webkit-scrollbar {
            display: none;
        }
        @media (min-width: 992px) {
            #repoTabs {
                overflow: visible !important;
            }
        }
        #repoTabs .repo-tab-btn {
            border: 1px solid transparent;
            border-bottom: none;
            border-radius: 6px 6px 0 0;
            padding: 8px 12px;
            font-size: 0.78rem;
            color: #525768;
            background: transparent;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        #repoTabs .repo-tab-btn:focus-visible,
        #repoTable thead th.repo-sortable:focus-visible {
            outline: 2px solid #5156be !important;
            outline-offset: -2px;
        }
        #repoTabs .repo-tab-btn:hover:not(.active) {
            color: #5156be;
            background-color: rgba(81, 86, 190, 0.05);
        }
        #repoTabs .repo-tab-btn.active {
            background-color: #ffffff !important;
            color: #5156be !important;
            border-color: #e9e9ef !important;
            border-bottom: 1px solid #ffffff !important;
            margin-bottom: -1px;
            font-weight: 600;
        }
        .repo-controls {
            padding-bottom: 8px;
        }
        .repo-controls .repo-search-group {
            width: 255px;
        }
        @media (max-width: 575.98px) {
            .repo-controls {
                width: 100%;
            }
            .repo-controls .repo-search-group {
                width: 100% !important;
            }
        }
        .repo-controls .form-select-sm,
        #repoAdvancedFilterPanel .form-select-sm {
            padding-right: 1.85rem !important;
            text-overflow: ellipsis;
            white-space: nowrap;
            overflow: hidden;
        }
        .repo-controls .form-select-sm,
        .repo-controls .input-group-sm .form-control,
        .repo-controls .input-group-sm .input-group-text,
        .repo-controls .input-group-sm .btn {
            height: 31px !important;
            padding-top: 4px !important;
            padding-bottom: 4px !important;
            font-size: 0.78rem !important;
            line-height: 1.3 !important;
        }
        .repo-controls .input-group-sm .input-group-text {
            padding-left: 10px !important;
            padding-right: 8px !important;
        }
        #repoTable {
            table-layout: fixed;
            width: 100%;
            min-width: 880px;
            border-color: #e2e6ee !important;
        }
        #repoTable th,
        #repoTable td {
            border-color: #e2e6ee !important;
        }
        #repoTable thead th {
            padding: 10px 8px !important;
            font-size: 0.78rem !important;
            line-height: 1.25;
            white-space: nowrap;
            text-align: center !important;
        }
        #partnerTable thead th {
            padding: 10px 8px !important;
            font-size: 0.74rem !important;
            line-height: 1.25;
            white-space: nowrap;
            text-align: center !important;
        }
        #repoTable thead th.repo-sortable,
        #partnerTable thead th.partner-sortable {
            cursor: pointer;
            user-select: none;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        #repoTable thead th.repo-sortable:hover,
        #partnerTable thead th.partner-sortable:hover {
            background-color: #eef0f7 !important;
            color: #5156be !important;
        }
        #repoTable thead th.repo-sortable.sort-active,
        #partnerTable thead th.partner-sortable.sort-active {
            color: #5156be !important;
            background-color: #f3f4fb !important;
        }
        .repo-sort-icon,
        .partner-sort-icon {
            font-size: 0.75rem;
            margin-left: 4px;
            opacity: 0.72;
            vertical-align: middle;
        }
        #repoTable thead th.sort-active .repo-sort-icon,
        #partnerTable thead th.sort-active .partner-sort-icon {
            opacity: 1;
            color: #5156be;
        }
        #repoTable tbody tr:nth-of-type(odd) {
            background-color: #ffffff;
        }
        #repoTable tbody tr:nth-of-type(even) {
            background-color: #f8f9fc !important;
        }
        #repoTable tbody tr:hover {
            background-color: #eef1fb !important;
        }
        #repoTable tbody td {
            padding: 11px 8px !important;
            font-size: 0.78rem !important;
            line-height: 1.4;
            word-wrap: break-word;
            overflow-wrap: anywhere;
        }
        #repoTable.hide-legacy-badges .repo-legacy-badge {
            display: none !important;
        }
        .repo-doc-title:hover,
        .repo-file-link:hover {
            color: #5156be !important;
            text-decoration: underline !important;
        }
        .btn-repo-xs {
            padding: 4px 10px !important;
            font-size: 0.75rem !important;
            line-height: 1.25 !important;
            border-radius: 5px !important;
            min-height: 30px;
        }
        #repoTable .repo-action-btn {
            min-width: 31px;
            min-height: 31px;
            height: 31px;
            border-radius: 4px !important;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 10px !important;
            font-size: 0.75rem !important;
        }
        #repoTable .repo-action-icon {
            width: 31px;
            padding: 0 !important;
        }
        .repo-inline-pill {
            min-height: 24px !important;
            padding: 3px 8px !important;
            font-size: 0.72rem !important;
            display: inline-flex !important;
            align-items: center;
            gap: 4px;
        }
        #repoPaginationWrapper .btn,
        #repoPerPage {
            min-height: 30px !important;
            min-width: 30px !important;
            font-size: 0.76rem !important;
        }
        .repo-cta-primary {
            min-height: 32px !important;
            display: inline-flex !important;
            align-items: center;
        }
        .repo-kpi-chip {
            background-color: #ffffff !important;
            border-color: #d8dce6 !important;
            color: #334155 !important;
            font-weight: 500;
            min-height: 30px !important;
            font-size: 0.75rem !important;
            transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
        }
        .repo-kpi-chip:hover {
            background-color: #f8f9ff !important;
            border-color: #5156be !important;
            color: #373ca1 !important;
        }
        .repo-kpi-chip.active {
            background-color: #eef0fb !important;
            border-color: #5156be !important;
            color: #373ca1 !important;
            font-weight: 600;
        }
        .repo-legacy-badge {
            background-color: #f1f5f9 !important;
            color: #475569 !important;
            border: 1px solid #cbd5e1 !important;
        }
        .repo-partner-wrap {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.3;
        }
        .table-audit-modal thead th {
            background-color: #343a40 !important;
            color: #ffffff !important;
            border-color: #454d55 !important;
        }
        .badge-repo-compact {
            padding: 3px 7px !important;
            font-size: 0.72rem !important;
            font-weight: 600;
            border-radius: 4px;
            display: inline-block;
            line-height: 1.2;
        }
        /* Pembeda Visual Jenis Dokumen Menu 3 & Menu 4 (MoU = Level 1 Indigo, MoA/PKS = Level 2 Teal, IA = Level 3 Plum) */
        .badge-doc-mou {
            background-color: #5156be !important;
            color: #ffffff !important;
            border: 1px solid #4549a2 !important;
        }
        .badge-doc-moa {
            background-color: rgba(13, 148, 136, 0.12) !important;
            color: #0d6860 !important;
            border: 1px solid rgba(13, 148, 136, 0.35) !important;
        }
        .badge-doc-ia {
            background-color: rgba(147, 51, 234, 0.10) !important;
            color: #6b21a8 !important;
            border: 1px solid rgba(147, 51, 234, 0.32) !important;
        }
        .repo-type-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            margin-right: 5px;
            vertical-align: middle;
        }

        /* Menu 2 Data Mitra — Proporsi Tabel Tetap, Ergonomis & Bebas Garis Kisi Vertikal */
        #partnerTable {
            table-layout: fixed;
            width: 100%;
            min-width: 900px;
            border-left: none !important;
            border-right: none !important;
        }
        #partnerTable th,
        #partnerTable td {
            border-left: none !important;
            border-right: none !important;
        }
        #partnerTable thead th {
            padding: 10px 8px !important;
        }
        #partnerTable thead th.partner-sortable:focus-visible {
            outline: 2px solid #5156be !important;
            outline-offset: -2px;
        }
        #partnerTable tbody tr:nth-of-type(odd) {
            background-color: #ffffff;
        }
        #partnerTable tbody tr:nth-of-type(even) {
            background-color: #f8f9fc !important;
        }
        #partnerTable tbody tr:hover {
            background-color: #eef1fb !important;
        }
        #partnerTable tbody td {
            padding: 10px 8px !important;
            font-size: 0.78rem !important;
            line-height: 1.38;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .partner-sector-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            border: 1px solid #cbd5e1;
            background-color: #ffffff;
            color: #334155;
            font-size: 0.72rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.14s ease;
            white-space: nowrap;
        }
        .partner-sector-chip:hover {
            background-color: #eef2ff;
            border-color: #a5b4fc;
            color: #3730a3;
        }
        .partner-sector-chip.active {
            background-color: #373ca1;
            border-color: #373ca1;
            color: #ffffff;
        }
        .partner-sector-chip.active .partner-chip-count {
            background-color: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }
        .partner-chip-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 1px 6px;
            border-radius: 999px;
            background-color: #f1f5f9;
            color: #475569;
            font-size: 0.67rem;
            font-weight: 700;
        }
        .partner-type-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            gap: 5px;
        }
        .partner-type-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 3px 9px;
            border-radius: 7px;
            font-size: 0.73rem;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .partner-comp-line {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 0.7rem;
            line-height: 1.2;
            flex-wrap: wrap;
        }
        .partner-comp-track {
            width: 46px;
            height: 5px;
            border-radius: 999px;
            background-color: #e2e8f0;
            overflow: hidden;
            flex-shrink: 0;
        }
        #partnerTable .partner-action-btn {
            height: 32px !important;
            min-width: 32px !important;
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            white-space: nowrap !important;
            line-height: 1 !important;
        }
        .btn-partner-profile {
            background-color: #f3f4fb !important;
            color: #3c409c !important;
            border: 1px solid #c7cbf2 !important;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
        }
        .btn-partner-profile:hover,
        .btn-partner-profile:focus-visible {
            background-color: #5156be !important;
            color: #ffffff !important;
            border-color: #5156be !important;
        }
        .partner-filter-bar {
            background-color: #f8f9fa !important;
            border-bottom: 1px solid #e9e9ef !important;
        }
        .partner-filter-bar .form-select-sm,
        .partner-filter-bar .form-control,
        .partner-filter-bar .btn {
            min-height: 32px !important;
            font-size: 0.80rem !important;
        }
        .partner-toolbar .btn {
            min-height: 32px !important;
            display: inline-flex;
            align-items: center;
            font-size: 0.78rem !important;
        }
        #partnerPaginationWrapper .btn,
        #partnerPerPage {
            min-height: 30px !important;
            min-width: 30px !important;
            font-size: 0.76rem !important;
        }
        .badge-partner-cat {
            background-color: #f8fafc !important;
            color: #334155 !important;
            border: 1px solid #94a3b8 !important;
        }
        /* Color-Coding 5 Sektor Resmi Mitra Menu 2 */
        .badge-cat-pt { background-color: #eef0fb !important; color: #373ca1 !important; border: 1px solid #c7cbf2 !important; }
        .badge-cat-gov { background-color: #e0f2fe !important; color: #0369a1 !important; border: 1px solid #7dd3fc !important; }
        .badge-cat-ind { background-color: #fef3c7 !important; color: #92400e !important; border: 1px solid #fcd34d !important; }
        .badge-cat-eduhealth { background-color: #ccfbf1 !important; color: #0f766e !important; border: 1px solid #5eead4 !important; }
        .badge-cat-org { background-color: #f3e8ff !important; color: #6b21a8 !important; border: 1px solid #d8b4fe !important; }

        .badge-scope-intl { background-color: #e0f2fe !important; color: #0369a1 !important; border: 1px solid #7dd3fc !important; }
        .badge-scope-local { background-color: #f8fafc !important; color: #475569 !important; border: 1px solid #cbd5e1 !important; }
        .badge-naskah-soft { background-color: #eef0f7 !important; color: #373ca1 !important; border: 1px solid #c7cbf2 !important; }
        .badge-comp-neutral { background-color: #f8fafc !important; color: #334155 !important; border: 1px solid #cbd5e1 !important; }

        /* Menu 5 Pemantauan Pelaksanaan Kerja Sama — Estetika Calm SaaS (Stripe / Linear / Refactoring UI) */
        .act-hero-strip {
            background: linear-gradient(135deg, #ffffff 0%, #f5f7ff 100%);
            border: 1px solid #e2e8f0 !important;
            border-left: 4px solid #5156be !important;
            border-radius: 12px !important;
        }
        .act-progress-track {
            height: 6px;
            border-radius: 999px;
            background-color: #e2e8f0;
            overflow: hidden;
        }
        .act-kpi-card {
            width: 100%;
            text-align: left;
            background-color: #ffffff;
            border: 1px solid #e5e7eb !important;
            border-radius: 10px !important;
            padding: 13px 15px !important;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease, background-color 0.15s ease;
            cursor: pointer;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .act-kpi-card:hover,
        .act-kpi-card:focus-visible {
            transform: translateY(-2px);
            border-color: #c7d2fe !important;
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.06);
            outline: none;
        }
        .act-kpi-card.active {
            background-color: #f5f7ff !important;
            border: 1.5px solid #5156be !important;
            box-shadow: 0 4px 14px rgba(81, 86, 190, 0.12);
        }
        .act-kpi-icon {
            width: 38px;
            height: 38px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1.1rem;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .act-kpi-label {
            font-size: 0.76rem;
            font-weight: 600;
            color: #475569;
            line-height: 1.25;
        }
        .act-kpi-value {
            font-size: 1.45rem;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.15;
            margin-top: 3px;
            font-variant-numeric: tabular-nums;
        }
        .act-kpi-sub {
            font-size: 0.73rem;
            color: #475569;
            line-height: 1.25;
            margin-top: 3px;
        }
        /* Redam penekanan visual pada kartu bernilai 0 agar mata fokus pada data aktif (tetap lolos WCAG 2.2 AA >= 4.5:1) */
        .act-kpi-card.is-zero:not(.active) .act-kpi-value {
            color: #64748b;
            font-weight: 600;
        }
        .act-kpi-card.is-zero:not(.active) .act-kpi-icon {
            background-color: #f8fafc !important;
            color: #64748b !important;
            border: 1px solid #cbd5e1;
        }
        .act-shell-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 18px;
        }
        .act-nav-tabs {
            border-bottom: none;
            gap: 6px;
        }
        .act-nav-tabs .nav-link {
            border: 1px solid transparent !important;
            border-radius: 8px !important;
            padding: 7px 13px !important;
            color: #475569 !important;
            font-size: 0.81rem !important;
            font-weight: 600;
            background-color: transparent !important;
            transition: all 0.14s ease;
        }
        .act-nav-tabs .nav-link:hover {
            background-color: #f8fafc !important;
            color: #0f172a !important;
        }
        .act-nav-tabs .nav-link.active {
            background-color: #eef2ff !important;
            border-color: #c7d2fe !important;
            color: #373ca1 !important;
        }
        .act-toolbar-strip {
            background-color: #fafbfe;
            border-bottom: 1px solid #eef2f6;
            padding: 12px 18px;
        }
        /* Batas input/dropdown jelas memenuhi WCAG 2.2 SC 1.4.11 (>= 3.0:1) */
        .act-toolbar-strip .form-control,
        .act-toolbar-strip .form-select,
        .act-toolbar-strip .input-group-text,
        #tab-uncovered-pane .form-control,
        #tab-uncovered-pane .form-select,
        #tab-uncovered-pane .input-group-text {
            border-color: #8292a8 !important;
        }
        .act-toolbar-strip .form-control:focus,
        .act-toolbar-strip .form-select:focus,
        #tab-uncovered-pane .form-control:focus,
        #tab-uncovered-pane .form-select:focus {
            border-color: #5156be !important;
        }
        .act-callout-strip {
            background-color: #fffbeb;
            border: 1px solid #fde68a;
            border-left: 3.5px solid #d97706;
            border-radius: 8px;
            padding: 10px 14px;
            font-size: 0.78rem;
            color: #78350f;
            line-height: 1.45;
        }
        @media (max-width: 575.98px) {
            .act-kpi-card {
                padding: 10px !important;
                gap: 9px;
            }
            .act-kpi-icon {
                width: 32px;
                height: 32px;
                font-size: 0.95rem;
                border-radius: 8px;
            }
            .act-kpi-label {
                font-size: 0.72rem;
            }
            .act-kpi-value {
                font-size: 1.25rem;
            }
            .act-kpi-sub {
                display: none !important;
            }
        }
        @media (min-width: 992px) {
            .act-table-wrap {
                overflow: visible !important;
            }
            #activityTable,
            #uncoveredDocsTable {
                min-width: 100% !important;
            }
            #activityTable thead th,
            #uncoveredDocsTable thead th {
                position: sticky;
                top: 70px;
                z-index: 5;
                box-shadow: inset 0 -1px 0 #cbd5e1;
            }
        }
        #activityTable,
        #uncoveredDocsTable {
            table-layout: fixed;
            width: 100%;
            min-width: 860px;
            border: none !important;
        }
        #activityTable th,
        #activityTable td,
        #uncoveredDocsTable th,
        #uncoveredDocsTable td {
            border-left: none !important;
            border-right: none !important;
            border-top: none !important;
            border-bottom: 1px solid #eef2f6 !important;
        }
        #activityTable thead th,
        #uncoveredDocsTable thead th {
            background-color: #f8fafc !important;
            color: #475569 !important;
            padding: 11px 12px !important;
            font-size: 0.74rem !important;
            font-weight: 600 !important;
            letter-spacing: 0.03em;
            white-space: nowrap;
            border-bottom: 1px solid #e2e8f0 !important;
        }
        #activityTable tbody tr,
        #uncoveredDocsTable tbody tr {
            background-color: #ffffff !important;
            transition: background-color 0.14s ease;
        }
        #activityTable tbody tr.is-zebra,
        #uncoveredDocsTable tbody tr.is-zebra {
            background-color: #f8faff !important;
        }
        #activityTable tbody tr:hover,
        #uncoveredDocsTable tbody tr:hover {
            background-color: #eef2ff !important;
        }
        #activityTable tbody td,
        #uncoveredDocsTable tbody td {
            padding: 15px 12px !important;
            font-size: 0.78rem !important;
            line-height: 1.45;
            vertical-align: top !important;
            color: #475569;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        #activityTable th:first-child,
        #activityTable td:first-child,
        #uncoveredDocsTable th:first-child,
        #uncoveredDocsTable td:first-child {
            padding-left: 6px !important;
            padding-right: 6px !important;
        }
        .act-title {
            font-size: 0.845rem;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.42;
            margin-bottom: 5px;
        }
        @media (min-width: 768px) {
            #activityTable .act-title {
                display: -webkit-box;
                -webkit-line-clamp: 3;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
        }
        @media (max-width: 767.98px) {
            .act-table-wrap {
                overflow-x: visible !important;
                padding: 6px 10px !important;
                background-color: #f8fafc;
            }
            #activityTable,
            #uncoveredDocsTable {
                min-width: 0 !important;
                width: 100% !important;
                display: block !important;
            }
            #activityTable thead,
            #uncoveredDocsTable thead {
                display: none !important;
            }
            #activityTable tbody,
            #uncoveredDocsTable tbody {
                display: flex;
                flex-direction: column;
                gap: 10px;
                width: 100%;
            }
            #activityTable tbody tr.activity-row,
            #uncoveredDocsTable tbody tr.uncovered-doc-row {
                display: block !important;
                width: 100%;
                background-color: #ffffff !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 10px !important;
                padding: 12px 14px !important;
                box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            }
            #activityTable tbody tr:not(.activity-row),
            #uncoveredDocsTable tbody tr:not(.uncovered-doc-row) {
                display: block !important;
                width: 100%;
                background-color: #ffffff !important;
                border: 1px dashed #cbd5e1 !important;
                border-radius: 10px !important;
            }
            #activityTable tbody tr:not(.activity-row) td,
            #uncoveredDocsTable tbody tr:not(.uncovered-doc-row) td {
                display: block !important;
                width: 100% !important;
                border-bottom: none !important;
                text-align: center !important;
                padding: 20px 14px !important;
            }
            #activityTable tbody tr.activity-row td,
            #uncoveredDocsTable tbody tr.uncovered-doc-row td {
                display: block !important;
                width: 100% !important;
                padding: 4px 0 !important;
                border-bottom: none !important;
                text-align: left !important;
            }
            #activityTable tbody tr.activity-row td:first-child,
            #uncoveredDocsTable tbody tr.uncovered-doc-row td:first-child {
                font-size: 0.72rem !important;
                color: #64748b !important;
                margin-bottom: 2px;
            }
            #activityTable tbody tr.activity-row td:first-child::before {
                content: "Agenda #";
            }
            #uncoveredDocsTable tbody tr.uncovered-doc-row td:first-child::before {
                content: "Naskah #";
            }
            #activityTable tbody tr.activity-row td:last-child,
            #uncoveredDocsTable tbody tr.uncovered-doc-row td:last-child {
                display: flex !important;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-top: 8px;
                padding-top: 10px !important;
                border-top: 1px solid #eef2f6 !important;
            }
            #activityTable tbody tr.activity-row td:last-child > .mb-2,
            #uncoveredDocsTable tbody tr.uncovered-doc-row td:last-child > .mb-2 {
                margin-bottom: 0 !important;
            }
        }
        .act-partner {
            font-size: 0.835rem;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.38;
            margin-bottom: 4px;
        }
        .act-meta {
            font-size: 0.775rem;
            color: #475569;
            line-height: 1.45;
        }
        .act-doc-ref {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-top: 7px;
            font-size: 0.75rem;
        }
        .act-doc-num {
            font-size: 0.74rem;
            font-variant-numeric: tabular-nums;
            color: #475569;
            font-weight: 500;
        }
        .act-micro-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .act-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
            flex-shrink: 0;
        }
        /* Linear-style dot pill status */
        .act-dot-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 600;
            line-height: 1.25;
        }
        .act-dot-pill.is-done { background-color: #eef2ff; color: #3730a3; }
        .act-dot-pill.is-done .act-dot { background-color: #4f46e5; }
        .act-dot-pill.is-running { background-color: #ecfdf5; color: #047857; }
        .act-dot-pill.is-running .act-dot { background-color: #10b981; }
        .act-dot-pill.is-pending { background-color: #fffbeb; color: #92400e; }
        .act-dot-pill.is-pending .act-dot { background-color: #f59e0b; }
        .act-dot-pill.is-delayed { background-color: #fef2f2; color: #b91c1c; }
        .act-dot-pill.is-delayed .act-dot { background-color: #ef4444; }
        .act-dot-pill.is-doc-active { background-color: #ecfdf5; color: #047857; }
        .act-dot-pill.is-doc-active .act-dot { background-color: #10b981; }
        .act-dot-pill.is-doc-warning { background-color: #fffbeb; color: #92400e; }
        .act-dot-pill.is-doc-warning .act-dot { background-color: #f59e0b; }
        .act-dot-pill.is-doc-expired { background-color: #f1f5f9; color: #475569; }
        .act-dot-pill.is-doc-expired .act-dot { background-color: #64748b; }

        /* Quiet clickable cue menggantikan kotak kuning berulang di setiap baris */
        .act-quiet-cue {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 0;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 0.76rem;
            font-weight: 500;
            cursor: pointer;
            text-align: left;
            transition: color 0.14s ease;
        }
        .act-quiet-cue .act-cue-action {
            color: #5156be;
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .act-quiet-cue:hover,
        .act-quiet-cue:hover .act-cue-action {
            color: #312e81;
        }
        /* Minimal file chips ala Notion / Linear */
        .act-file-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 7px;
            border: 1px solid #e2e8f0;
            background-color: #f8fafc;
            color: #334155 !important;
            font-size: 0.74rem;
            font-weight: 500;
            text-decoration: none !important;
            transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
            white-space: nowrap;
        }
        .act-file-chip:hover {
            background-color: #eef2ff;
            border-color: #c7d2fe;
            color: #3730a3 !important;
        }
        /* Soft Primary CTA + Ghost Icon Actions */
        .act-btn-soft-edit {
            height: 28px;
            padding: 0 9px;
            border-radius: 7px;
            background-color: #f3f4fb;
            color: #3c409c;
            border: 1px solid #c7cbf2;
            font-size: 0.74rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            cursor: pointer;
            transition: all 0.14s ease;
            white-space: nowrap;
        }
        .act-btn-soft-edit:hover {
            background-color: #5156be;
            border-color: #5156be;
            color: #ffffff;
        }
        .act-btn-ghost {
            width: 26px;
            height: 28px;
            border-radius: 7px;
            border: 1px solid transparent;
            background: transparent;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            text-decoration: none !important;
            transition: all 0.14s ease;
        }
        .act-btn-ghost:hover {
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .act-btn-ghost.is-danger:hover {
            background-color: #fef2f2;
            color: #dc2626;
        }
        #activityPaginationWrapper .btn,
        #activityPerPage,
        #uncoveredPaginationWrapper .btn,
        #uncoveredPerPage {
            min-height: 30px !important;
            min-width: 30px !important;
            font-size: 0.76rem !important;
        }
        .act-modal-section {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #4f46e5;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-top: 4px;
        }

        .tag-wireframe {
            font-size: 0.72rem;
            font-weight: 500;
            padding: 3px 8px;
            background-color: #f1f3f7;
            color: #495057;
            border-radius: 4px;
            border: 1px solid #ced4da;
        }

        /* Upload Dashed Box */
        .upload-dashed-box {
            border: 2px dashed #ced4da;
            border-radius: 6px;
            background-color: #fafbfe;
            padding: 20px;
            text-align: center;
            color: #74788d;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .upload-dashed-box:hover {
            border-color: #5156be;
            background-color: rgba(81, 86, 190, 0.04);
            color: #5156be;
        }

        /* Tipografi Form Submission */
        .form-kerma-submission .col-form-label {
            font-size: 0.92rem !important;
            font-weight: 600 !important;
            color: #343a40 !important;
        }

        /* Page Content Padding */
        .page-content {
            padding: 90px 20px 60px !important;
        }
        @media (max-width: 991.98px) {
            .page-content {
                padding: 85px 12px 60px !important;
            }
        }

        /* Print Style */
        @media print {
            #page-topbar, .vertical-menu, .footer, .btn, .breadcrumb, .modal {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }
            .page-content {
                padding: 0 !important;
            }
            .card {
                border: 1px solid #ccc !important;
                box-shadow: none !important;
            }
        }
        /* =========================================================================
           FSM WORKFLOW MODAL STYLES (Tema Ungu Harmonis SIMKERMA UNIPAR #5156be)
           ========================================================================= */
        :root {
            --fsm-royal-violet: #5156be;
            --fsm-soft-lavender: rgba(81, 86, 190, 0.08);
            --fsm-on-primary-container: #2b2e6b;
            --fsm-border: #E2E4EC;
            --fsm-error: #DC2626;
            --fsm-error-container: #FEF2F2;
        }

        .fsm-modal-dialog {
            max-width: 960px !important;
        }
        .fsm-modal-content {
            border-radius: 12px !important;
            border: 1px solid #E2E4EC !important;
            overflow: hidden;
            background-color: #ffffff;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
            font-family: 'Instrument Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }
        .fsm-header {
            background-color: #5156be !important;
            color: #ffffff !important;
            padding: 16px 24px;
            flex-shrink: 0;
        }
        .fsm-header-subtitle {
            font-size: 0.82rem;
            color: rgba(255, 255, 255, 0.88);
            line-height: 1.45;
        }
        .fsm-header-icon {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background-color: #ffffff;
            color: #5156be;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .fsm-close-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            color: #ffffff;
            background: transparent;
            border: none;
            transition: background-color 0.15s ease;
        }
        .fsm-close-btn:hover {
            background-color: rgba(255, 255, 255, 0.18);
            color: #ffffff;
        }
        .fsm-summary-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
        }
        .fsm-kv-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 6px 0;
            border-bottom: 1px dashed #e2e8f0;
        }
        .fsm-kv-item:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .fsm-kv-label {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 500;
        }
        .fsm-kv-value {
            font-size: 0.83rem;
            color: #0f172a;
            font-weight: 500;
            line-height: 1.45;
            word-break: break-word;
        }
        .fsm-btn-toggle-outline {
            background-color: #ffffff;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 5px 11px;
            transition: all 0.15s ease;
        }
        .fsm-btn-toggle-outline:hover,
        .fsm-btn-toggle-outline:focus-visible {
            background-color: #f1f5f9;
            color: #0f172a;
            border-color: #94a3b8;
        }
        .fsm-card-elevated {
            background-color: #ffffff;
            border: 1px solid #E2E4EC;
            border-radius: 10px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }
        .fsm-card-elevated .card-header {
            background-color: rgba(81, 86, 190, 0.07) !important;
            border-bottom: 1px solid #E2E4EC !important;
            padding: 12px 16px;
            color: #5156be;
            font-weight: 700;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .fsm-card-elevated .card-body {
            padding: 16px;
            font-size: 0.84rem;
            line-height: 1.5;
        }
        .fsm-footer {
            flex-shrink: 0;
            background-color: #ffffff !important;
            border-top: 1px solid #E2E4EC !important;
            padding: 12px 24px !important;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            z-index: 5;
        }
        .fsm-btn-primary {
            background-color: #5156be !important;
            color: #ffffff !important;
            border: 1px solid #5156be !important;
            padding: 8px 18px;
            min-height: 38px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.15s ease-in-out;
        }
        .fsm-btn-primary:hover {
            background-color: #4549a2 !important;
            border-color: #4549a2 !important;
            color: #ffffff !important;
        }
        .fsm-btn-secondary {
            background-color: #ffffff !important;
            color: #1E202B !important;
            border: 1px solid #CBD5E1 !important;
            padding: 8px 15px;
            min-height: 38px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.15s ease-in-out;
        }
        .fsm-btn-secondary:hover {
            background-color: #F8FAFC !important;
            border-color: #94A3B8 !important;
            color: #0F172A !important;
        }
        .fsm-btn-destructive {
            background-color: #ffffff !important;
            color: #DC2626 !important;
            border: 1px solid rgba(220, 38, 38, 0.45) !important;
            padding: 8px 15px;
            min-height: 38px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.15s ease-in-out;
        }
        .fsm-btn-destructive:hover {
            background-color: #FEF2F2 !important;
            color: #B91C1C !important;
        }
        .fsm-btn-warning-outline {
            background-color: #ffffff !important;
            color: #92400e !important;
            border: 1px solid #f59e0b !important;
            padding: 8px 14px;
            min-height: 38px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.15s ease-in-out;
        }
        .fsm-btn-warning-outline:hover {
            background-color: #fffbeb !important;
            color: #78350f !important;
        }
        .fsm-btn-danger-outline {
            background-color: #ffffff !important;
            color: #b91c1c !important;
            border: 1px solid rgba(220, 38, 38, 0.45) !important;
            padding: 8px 14px;
            min-height: 38px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.15s ease-in-out;
        }
        .fsm-btn-danger-outline:hover {
            background-color: #fef2f2 !important;
            color: #991b1b !important;
        }

        /* =========================================================================
           DETAIL DOKUMEN KERJA SAMA (ISOLATED SCOPED CSS - HIGH READABILITY)
           ========================================================================= */
        .detail-doc-shell {
            max-width: 1440px;
            margin: 0 auto;
            font-size: 0.875rem;
            line-height: 1.5;
            color: #1e293b;
        }
        .detail-doc-shell .detail-page-bar {
            gap: 12px;
            margin-bottom: 14px;
        }
        .detail-doc-shell .detail-page-heading {
            font-size: 1rem;
            font-weight: 700;
            color: #334155;
            letter-spacing: -0.01em;
        }
        .detail-doc-shell .detail-back-btn {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            border-color: #cbd5e1;
            color: #334155;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #ffffff;
            transition: all 0.15s ease;
        }
        .detail-doc-shell .detail-back-btn:hover {
            background: #f8fafc;
            border-color: #5156be;
            color: #5156be;
        }

        /* Scoped Card Overrides (Bebas dari global .card-header/.card-body 20px !important) */
        .detail-doc-shell .detail-card {
            background-color: #ffffff;
            border: 1px solid #e2e8f0 !important;
            border-radius: 10px !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04) !important;
            margin-bottom: 16px;
        }
        .detail-doc-shell .detail-card > .card-header {
            background-color: #ffffff !important;
            border-bottom: 1px solid #f1f5f9 !important;
            padding: 12px 18px !important;
            border-top-left-radius: 10px !important;
            border-top-right-radius: 10px !important;
        }
        .detail-doc-shell .detail-card > .card-body {
            padding: 16px 18px !important;
        }
        .detail-doc-shell .detail-card > .card-body.p-0 {
            padding: 0 !important;
        }
        .detail-doc-shell .detail-card-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Summary Banner */
        .detail-doc-shell .detail-summary-banner > .card-body {
            padding: 16px 20px !important;
        }
        .detail-doc-shell .detail-doc-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .detail-doc-shell .detail-doc-title {
            font-size: 1.25rem;
            font-weight: 700;
            line-height: 1.35;
            color: #0f172a;
            letter-spacing: -0.02em;
            margin-bottom: 6px;
        }
        .detail-doc-shell .detail-doc-parties {
            font-size: 0.86rem;
            color: #475569;
        }

        /* Underline Modern Nav Tabs */
        .detail-doc-shell .detail-tabs {
            border-bottom: 2px solid #e2e8f0;
            gap: 4px;
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            scrollbar-width: none;
            margin-bottom: 16px;
        }
        .detail-doc-shell .detail-tabs::-webkit-scrollbar {
            display: none;
        }
        .detail-doc-shell .detail-tabs .nav-link {
            border: none !important;
            border-bottom: 2px solid transparent !important;
            margin-bottom: -2px;
            background: transparent !important;
            color: #475569 !important;
            font-size: 0.85rem;
            font-weight: 500;
            padding: 10px 14px !important;
            white-space: nowrap;
            border-radius: 6px 6px 0 0;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
        }
        .detail-doc-shell a:focus-visible,
        .detail-doc-shell button:focus-visible,
        .detail-doc-shell .detail-tabs .nav-link:focus-visible {
            outline: 2px solid #5156be !important;
            outline-offset: 2px;
        }
        .detail-doc-shell .detail-tabs .nav-link:hover:not(.active) {
            color: #5156be !important;
            background-color: rgba(81, 86, 190, 0.05) !important;
        }
        .detail-doc-shell .detail-tabs .nav-link.active {
            color: #5156be !important;
            font-weight: 700 !important;
            border-bottom-color: #5156be !important;
            background-color: rgba(81, 86, 190, 0.04) !important;
        }

        /* Symmetrical 6-Node Horizontal Stepper */
        .detail-doc-shell .detail-stepper-scroll {
            overflow-x: auto;
            padding-bottom: 6px;
            margin-bottom: 12px;
            -webkit-overflow-scrolling: touch;
        }
        .detail-doc-shell .detail-stepper-track {
            position: relative;
            min-width: 610px;
            padding-top: 2px;
        }
        .detail-doc-shell .detail-stepper-line {
            position: absolute;
            top: 15px;
            left: calc(100% / 12);
            right: calc(100% / 12);
            height: 3px;
            background-color: #e2e8f0;
            z-index: 1;
            border-radius: 2px;
            overflow: hidden;
        }
        .detail-doc-shell .detail-stepper-grid {
            display: grid;
            grid-template-columns: repeat(6, minmax(0, 1fr));
            position: relative;
            z-index: 2;
            gap: 4px;
        }
        .detail-doc-shell .detail-step-node {
            text-align: center;
            padding: 0 2px;
        }
        .detail-doc-shell .detail-step-circle {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            font-size: 0.78rem;
        }
        .detail-doc-shell .detail-step-label {
            font-size: 0.78rem;
            line-height: 1.35;
            margin-top: 6px;
            color: #334155;
        }
        .detail-doc-shell .detail-step-date {
            font-size: 0.75rem;
            line-height: 1.35;
            margin-top: 2px;
            color: #475569;
        }
        .detail-doc-shell .detail-step-warning-text {
            color: #9a4700 !important;
        }
        .detail-doc-shell .badge {
            font-size: 0.75rem;
        }

        /* Clean Key-Value List (Bebas border kotak global .table) */
        .detail-doc-shell .detail-kv-list {
            display: flex;
            flex-direction: column;
        }
        .detail-doc-shell .detail-kv-group-title {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            margin: 12px 0 6px;
            padding-top: 10px;
            border-top: 1px dashed #e2e8f0;
        }
        .detail-doc-shell .detail-kv-group-title:first-child {
            margin-top: 0;
            padding-top: 0;
            border-top: 0;
        }
        .detail-doc-shell .detail-kv-measure {
            max-width: 68ch;
            line-height: 1.6;
        }
        .detail-doc-shell .detail-kv-row {
            display: flex;
            flex-direction: column;
            gap: 2px;
            padding: 8px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .detail-doc-shell .detail-kv-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .detail-doc-shell .detail-kv-row:first-child {
            padding-top: 0;
        }
        @media (min-width: 576px) {
            .detail-doc-shell .detail-kv-row {
                flex-direction: row;
                align-items: baseline;
                gap: 12px;
            }
            .detail-doc-shell .detail-kv-label {
                width: 175px;
                flex-shrink: 0;
            }
        }
        .detail-doc-shell .detail-kv-label {
            font-size: 0.82rem;
            font-weight: 500;
            color: #475569;
        }
        .detail-doc-shell .detail-kv-value {
            font-size: 0.86rem;
            font-weight: 500;
            color: #0f172a;
            line-height: 1.55;
            flex: 1;
            min-width: 0;
            word-break: break-word;
        }

        /* Scoped Clean Data Tables in Detail Tabs */
        .detail-doc-shell .detail-data-table {
            border: 1px solid #e2e8f0 !important;
            border-radius: 8px;
            margin-bottom: 0 !important;
            font-size: 0.82rem !important;
            line-height: 1.45;
        }
        .detail-doc-shell .detail-data-table thead th {
            background-color: #f8fafc !important;
            color: #475569 !important;
            font-size: 0.74rem !important;
            font-weight: 700 !important;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            padding: 10px 12px !important;
            border-color: #e2e8f0 !important;
            white-space: nowrap;
        }
        .detail-doc-shell .detail-data-table thead.detail-thead-dark th {
            background-color: #1e293b !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }
        .detail-doc-shell .detail-data-table tbody td {
            padding: 10px 12px !important;
            border-color: #f1f5f9 !important;
            font-size: 0.82rem !important;
            color: #1e293b;
            vertical-align: middle;
        }
        .detail-doc-shell .detail-data-table tbody tr:nth-of-type(even) {
            background-color: #fcfdff;
        }
        .detail-doc-shell .detail-data-table tbody tr:hover {
            background-color: #f4f6fb !important;
        }

        /* Right Panel File Cards & 2-Line Clamped Timeline */
        .detail-doc-shell .detail-file-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 10px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background-color: #f8fafc;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .detail-doc-shell .detail-file-item + .detail-file-item {
            margin-top: 10px;
        }
        .detail-doc-shell .detail-file-item:hover {
            border-color: #cbd5e1;
            background-color: #ffffff;
        }
        .detail-doc-shell .detail-file-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1rem;
        }
        .detail-doc-shell .detail-file-item .btn {
            min-width: 32px;
            min-height: 32px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .detail-doc-shell .detail-file-name {
            font-size: 0.84rem;
            font-weight: 600;
            color: #0f172a;
        }
        .detail-doc-shell .detail-file-meta {
            font-size: 0.76rem;
            color: #475569;
        }
        .detail-doc-shell .detail-timeline {
            position: relative;
            padding-left: 20px;
            margin-left: 8px;
            border-left: 2px solid #e2e8f0;
        }
        .detail-doc-shell .detail-timeline-item {
            position: relative;
            padding-left: 6px;
            margin-bottom: 14px;
        }
        .detail-doc-shell .detail-timeline-item:last-child {
            margin-bottom: 0;
        }
        .detail-doc-shell .detail-timeline-dot {
            position: absolute;
            left: -31px;
            top: 2px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 0.68rem;
            box-shadow: 0 0 0 3px #ffffff;
        }
        .detail-doc-shell .detail-timeline-note {
            font-size: 0.81rem;
            font-weight: 600;
            color: #1e293b;
            line-height: 1.45;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .detail-doc-shell .detail-timeline-meta {
            font-size: 0.76rem;
            color: #475569;
            margin-top: 3px;
        }

        /* Tab 2 PDF Preview Frame */
        .detail-doc-shell .detail-pdf-frame {
            width: 100%;
            height: 440px;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            background-color: #ffffff;
            overflow: hidden;
        }
        .detail-doc-shell .detail-pdf-frame iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }
        @media (min-width: 768px) {
            .detail-doc-shell .border-md-0 {
                border-top: 0 !important;
            }
        }
        @media (min-width: 992px) {
            .detail-doc-shell .detail-sticky-col {
                position: sticky;
                top: 82px;
            }
        }
        @media (max-width: 767.98px) {
            .detail-doc-shell .detail-pdf-frame {
                height: 320px;
            }
            .detail-doc-shell .detail-doc-title {
                font-size: 1.06rem;
            }
            .detail-doc-shell .detail-tabs {
                flex-wrap: wrap;
                overflow-x: visible;
                gap: 4px;
                padding-bottom: 4px;
                border-bottom: 1px solid #e2e8f0;
            }
            .detail-doc-shell .detail-tabs .nav-link {
                font-size: 0.78rem;
                padding: 7px 10px !important;
                margin-bottom: 0;
                border-radius: 6px;
            }
            .detail-doc-shell .detail-tabs .nav-link.active {
                border-bottom: 2px solid #5156be !important;
                background-color: rgba(81, 86, 190, 0.08) !important;
            }
        }
        @media (max-width: 575.98px) {
            .detail-doc-shell .detail-summary-banner > .card-body {
                padding: 14px 14px !important;
            }
            .detail-doc-shell .detail-summary-banner .detail-doc-icon {
                width: 38px;
                height: 38px;
            }
            .detail-doc-shell .detail-summary-banner .detail-doc-icon i {
                font-size: 1.15rem !important;
            }
            .detail-doc-shell .detail-stepper-scroll {
                overflow-x: visible;
                padding-bottom: 2px;
                margin-bottom: 14px;
            }
            .detail-doc-shell .detail-stepper-track {
                min-width: 0;
            }
            .detail-doc-shell .detail-stepper-line {
                display: none;
            }
            .detail-doc-shell .detail-stepper-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 14px 6px;
            }
        }
        .doc-row a.doc-title-link {
            text-decoration: none;
            transition: color 0.15s ease;
        }
        .doc-row a.doc-title-link:hover {
            color: #5156be !important;
            text-decoration: underline !important;
        }
    </style>
    @stack('styles')
</head>

<body data-layout-mode="light" data-topbar="light" data-sidebar="light">
<script>
(function() {
    try {
        if (window.innerWidth >= 992) {
            var savedSize = localStorage.getItem('kerma_sidebar_size');
            if (savedSize === 'sm' || savedSize === 'lg') {
                document.body.setAttribute('data-sidebar-size', savedSize);
            }
        }
    } catch (e) {}
})();
</script>

<!-- Begin page -->
<div id="layout-wrapper">

    <!-- ============================================================== -->
    <!-- TOP NAVIGATION BAR (Header Minia - Tema Terang)               -->
    <!-- ============================================================== -->
    <header id="page-topbar">
        <div class="navbar-header">
            <div class="d-flex align-items-center">
                <!-- LOGO -->
                <div class="navbar-brand-box">
                    <a href="{{ route('simkerma.index') }}" class="logo logo-dark">
                        <span class="logo-sm">
                            <img src="{{ asset('partial/images/logo/kerma-unipar-logo.png') }}" alt="KERMA UNIPAR" height="28">
                        </span>
                        <span class="logo-lg">
                            <img src="{{ asset('partial/images/logo/kerma-unipar-logo.png') }}" alt="KERMA UNIPAR" height="28"> <span class="logo-txt">KERMA UNIPAR</span>
                        </span>
                    </a>

                    <a href="{{ route('simkerma.index') }}" class="logo logo-light">
                        <span class="logo-sm">
                            <img src="{{ asset('partial/images/logo/kerma-unipar-logo.png') }}" alt="KERMA UNIPAR" height="28">
                        </span>
                        <span class="logo-lg">
                            <img src="{{ asset('partial/images/logo/kerma-unipar-logo.png') }}" alt="KERMA UNIPAR" height="28"> <span class="logo-txt">KERMA UNIPAR</span>
                        </span>
                    </a>
                </div>

                <button type="button" class="btn btn-sm px-3 font-size-16 header-item waves-effect" id="vertical-menu-btn">
                    <i class="fa fa-fw fa-bars"></i>
                </button>

                <h4 class="mb-0 ms-1 ms-sm-2 fw-bold text-uppercase text-dark text-truncate" style="font-size: clamp(1.05rem, 1.35vw, 1.3rem); max-width: 48vw; letter-spacing: 0.02em;">
                    {{ $current['title'] }}
                </h4>
            </div>

            <div class="d-flex align-items-center gap-1">
                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 d-none d-md-inline-flex align-items-center {{ (($isViewingDetail ?? false) || in_array($activeMenu ?? 0, [1, 2, 3, 4, 5], true)) ? '' : 'd-none' }}" id="btnToggleSpecAlert" onclick="toggleSpecAlert('{{ $activeMenu ?? '' }}')" title="Tampilkan Poin Spesifikasi" style="font-size: 0.74rem;">
                    <i class="mdi mdi-information-outline me-1"></i> Spesifikasi
                </button>
                <!-- NOTIFICATION BELL DROPDOWN (SISTEM NOTIFIKASI IN-APP) -->
                @php
                    $appNotifs = \App\Models\AppNotification::orderBy('id', 'desc')->take(8)->get();
                    $unreadCount = \App\Models\AppNotification::where('is_read', false)->count();
                @endphp
                <div class="dropdown d-inline-block me-1">
                    <button type="button" class="btn header-item noti-icon position-relative waves-effect d-flex align-items-center justify-content-center p-2" id="page-header-notifications-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" title="Pemberitahuan Sistem">
                        <i class="bx bx-bell font-size-22 text-secondary"></i>
                        @if ($unreadCount > 0)
                            <span class="badge bg-danger rounded-pill position-absolute" style="top: 12px; right: 4px; font-size: 0.65rem; padding: 0.2em 0.45em;">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end p-0 shadow-lg border" aria-labelledby="page-header-notifications-dropdown" style="min-width: 320px; max-width: 360px; border-radius: 8px;">
                        <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="m-0 fw-bold font-size-14 text-dark">
                                    <i class="bi bi-bell-fill text-primary me-1"></i> Notifikasi Sistem
                                </h6>
                                @if ($unreadCount > 0)
                                    <span class="badge bg-primary rounded-pill font-size-11">{{ $unreadCount }} Baru</span>
                                @endif
                            </div>
                            @if ($unreadCount > 0)
                                <form method="POST" action="{{ route('simkerma.notifications.mark-all-read') }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="btn btn-link p-0 text-primary text-decoration-none" style="font-size: 0.72rem;">
                                        Tandai Semua Dibaca
                                    </button>
                                </form>
                            @endif
                        </div>

                        <div style="max-height: 330px; overflow-y: auto;">
                            @forelse ($appNotifs as $notif)
                                <form method="POST" action="{{ route('simkerma.notifications.mark-read', $notif->id) }}" class="m-0">
                                    @csrf
                                    <button type="submit" class="w-100 text-start border-0 border-bottom p-2.5 d-flex align-items-start gap-2.5 text-decoration-none" style="background-color: {{ $notif->is_read ? '#ffffff' : '#f0f7ff' }}; cursor: pointer; transition: background 0.15s;">
                                        <div class="flex-shrink-0 mt-0.5">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-2xs" style="width: 32px; height: 32px; font-size: 0.85rem; background-color: {{ match($notif->type) { 'success' => '#16a34a', 'warning' => '#d97706', 'danger' => '#dc2626', default => '#2563eb' } }};">
                                                <i class="bi {{ $notif->icon ?: 'bi-bell' }}"></i>
                                            </div>
                                        </div>
                                        <div class="flex-grow-1 overflow-hidden">
                                            <div class="d-flex justify-content-between align-items-center mb-0.5">
                                                <h6 class="mb-0 fw-bold text-dark text-truncate" style="font-size: 0.78rem;">{{ $notif->title }}</h6>
                                                @if (!$notif->is_read)
                                                    <span class="badge bg-primary p-1 rounded-circle" style="width: 6px; height: 6px;" title="Belum dibaca"></span>
                                                @endif
                                            </div>
                                            <div class="text-secondary small mb-1" style="font-size: 0.72rem; line-height: 1.35; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                                {{ $notif->message }}
                                            </div>
                                            <div class="text-muted d-flex align-items-center gap-1" style="font-size: 0.66rem;">
                                                <i class="bi bi-clock"></i> {{ $notif->created_at ? $notif->created_at->diffForHumans() : 'Baru saja' }}
                                                @if ($notif->doc_id)
                                                    &bull; <span class="fw-semibold text-primary">{{ $notif->doc_id }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </button>
                                </form>
                            @empty
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-bell-slash text-secondary fs-3 d-block mb-1"></i>
                                    <div class="small">Belum ada pemberitahuan baru</div>
                                </div>
                            @endforelse
                        </div>

                        <div class="p-2 border-top text-center bg-light">
                            <a href="{{ route('simkerma.index', ['menu' => 4]) }}" class="small text-primary fw-semibold text-decoration-none" style="font-size: 0.74rem;">
                                Buka Menu Pengajuan Kerja Sama &rarr;
                            </a>
                        </div>
                    </div>
                </div>

                <!-- User Profile Dropdown -->
                @if (auth()->check())
                    <div class="dropdown d-inline-block">
                        <button type="button" class="btn header-item bg-soft-light border-start border-end waves-effect" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="d-none d-xl-inline-block fw-medium">{{ auth()->user()->name }}</span>
                            <span class="badge bg-primary ms-1 d-none d-md-inline-block">{{ auth()->user()->role }}</span>
                            <i class="mdi mdi-chevron-down d-none d-xl-inline-block"></i>
                        </button>
                        <div class="dropdown-menu dropdown-menu-end shadow-sm">
                            <div class="px-3 py-2 border-bottom">
                                <div class="fw-bold font-size-14">{{ auth()->user()->name }}</div>
                                <div class="text-muted font-size-12">{{ auth()->user()->email }}</div>
                                <span class="badge bg-soft-primary text-primary mt-1">Role: {{ auth()->user()->role }}</span>
                                @if(auth()->user()->unit)
                                    <div class="text-muted font-size-12 mt-1">Unit: {{ auth()->user()->unit }}</div>
                                @endif
                            </div>
                            <a class="dropdown-item" href="{{ route('simkerma.index', ['menu' => 9]) }}">
                                <i class="mdi mdi-cog font-size-16 align-middle me-1"></i> Konfigurasi Sistem
                            </a>
                            <div class="dropdown-divider"></div>
                            <a class="dropdown-item text-danger" href="{{ route('logout') }}">
                                <i class="mdi mdi-logout font-size-16 align-middle me-1"></i> Logout (Keluar)
                            </a>
                        </div>
                    </div>
                @else
                    <div class="ms-2">
                        <a href="{{ route('login') }}" class="btn btn-sm btn-primary">
                            <i class="bx bx-log-in me-1"></i> Login Portal
                        </a>
                    </div>
                @endif

            </div>
        </div>
    </header>

    <!-- ============================================================== -->
    <!-- LEFT SIDEBAR NAVIGASI (7 MENU UTAMA)                          -->
    <!-- ============================================================== -->
    <div class="vertical-menu">

        <div data-simplebar class="h-100 d-flex flex-column justify-content-between">

            <!--- Sidemenu -->
            <div id="sidebar-menu">
                <!-- Left Menu Start -->
                <ul class="metismenu list-unstyled" id="side-menu">
                    <li class="menu-title" data-key="t-menu">Main Navigation</li>

                    <!-- 1. Dashboard -->
                    <li class="{{ $activeMenu === 1 ? 'mm-active' : '' }}">
                        <a href="{{ route('simkerma.index', ['menu' => 1]) }}" class="{{ $activeMenu === 1 ? 'active' : '' }}">
                            <i class="bx bx-home-circle"></i>
                            <span data-key="t-dashboard">Dashboard</span>
                        </a>
                    </li>

                    <!-- 2. Master Data Mitra -->
                    <li class="{{ $activeMenu === 2 ? 'mm-active' : '' }}">
                        <a href="{{ route('simkerma.index', ['menu' => 2]) }}" class="{{ $activeMenu === 2 ? 'active' : '' }}">
                            <i class="bx bx-buildings"></i>
                            <span data-key="t-mitra">Data Master Mitra</span>
                        </a>
                    </li>

                    <!-- 3. Pengelolaan Dokumen Kerja Sama -->
                    <li class="{{ $activeMenu === 3 ? 'mm-active' : '' }}">
                        <a href="{{ route('simkerma.index', ['menu' => 3]) }}" class="{{ $activeMenu === 3 ? 'active' : '' }}">
                            <i class="bx bx-folder"></i>
                            <span data-key="t-dokumen">Dokumen Kerja Sama</span>
                        </a>
                    </li>

                    <!-- 4. Pengajuan & Persetujuan (Berbasis Sub-Menu Peran) -->
                    <li class="{{ $activeMenu === 4 ? 'mm-active' : '' }}">
                        <a href="javascript: void(0);" class="has-arrow {{ $activeMenu === 4 ? 'active' : '' }}">
                            <i class="bx bx-check-double"></i>
                            <span data-key="t-pengajuan">Pengajuan &amp; Persetujuan</span>
                        </a>
                        <ul class="sub-menu {{ $activeMenu === 4 ? 'mm-show' : '' }}" aria-expanded="{{ $activeMenu === 4 ? 'true' : 'false' }}">
                            @if ($canCreateSubmission4 ?? in_array(strtoupper((string) ($activeRole ?? '')), ['UNIT', 'ADMIN', 'MASTER'], true))
                                <li>
                                    <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'pengajuan']) }}" class="{{ ($activeMenu === 4 && ($activeSubMenu4 ?? '') === 'pengajuan') ? 'active' : '' }}">
                                        <span>Pengajuan</span>
                                    </a>
                                </li>
                            @endif
                            <li>
                                <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'tindak_lanjut']) }}" class="d-flex align-items-center justify-content-between {{ ($activeMenu === 4 && ($activeSubMenu4 ?? '') === 'tindak_lanjut') ? 'active' : '' }}">
                                    <span>Tindak Lanjut</span>
                                    @if (($menu4FollowUpCount ?? 0) > 0)
                                        <span class="badge rounded-pill bg-warning text-dark ms-1" style="font-size: 0.66rem; padding: 2px 6px;">{{ $menu4FollowUpCount }}</span>
                                    @endif
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'kerja_sama']) }}" class="{{ ($activeMenu === 4 && ($activeSubMenu4 ?? '') === 'kerja_sama') ? 'active' : '' }}">
                                    <span>Kerja Sama</span>
                                </a>
                            </li>
                        </ul>
                    </li>

                    <li class="menu-title" data-key="t-monitoring">Pelaksanaan & Evaluasi</li>

                    <!-- 5. Pemantauan Pelaksanaan -->
                    <li class="{{ $activeMenu === 5 ? 'mm-active' : '' }}">
                        <a href="{{ route('simkerma.index', ['menu' => 5]) }}" class="{{ $activeMenu === 5 ? 'active' : '' }}">
                            <i class="bx bx-calendar-check"></i>
                            <span data-key="t-pemantauan">Pemantauan Kegiatan</span>
                        </a>
                    </li>

                    <!-- 6. Monitoring Masa Berlaku & Evaluasi -->
                    <li class="{{ $activeMenu === 6 ? 'mm-active' : '' }}">
                        <a href="{{ route('simkerma.index', ['menu' => 6]) }}" class="{{ $activeMenu === 6 ? 'active' : '' }}">
                            <i class="bx bx-time-five"></i>
                            <span data-key="t-evaluasi">Masa Berlaku & Evaluasi</span>
                        </a>
                    </li>

                    <li class="menu-title" data-key="t-reporting">Laporan & Tata Kelola</li>

                    <!-- 7. Laporan dan Analitik -->
                    <li class="{{ $activeMenu === 7 ? 'mm-active' : '' }}">
                        <a href="{{ route('simkerma.index', ['menu' => 7]) }}" class="{{ $activeMenu === 7 ? 'active' : '' }}">
                            <i class="bx bx-bar-chart-alt-2"></i>
                            <span data-key="t-laporan">Laporan &amp; Analitik</span>
                        </a>
                    </li>

                    <!-- 8. Pusat Template & Panduan SOP -->
                    <li class="{{ $activeMenu === 8 ? 'mm-active' : '' }}">
                        <a href="{{ route('simkerma.index', ['menu' => 8]) }}" class="{{ $activeMenu === 8 ? 'active' : '' }}">
                            <i class="bx bx-book-open"></i>
                            <span data-key="t-template">Template &amp; Panduan</span>
                        </a>
                    </li>

                    @if (in_array(strtoupper((string) ($activeRole ?? '')), ['MASTER', 'ADMIN'], true))
                        <!-- 9. Konfigurasi & Tata Kelola (Khusus Admin / Master) -->
                        <li class="{{ $activeMenu === 9 ? 'mm-active' : '' }}">
                            <a href="{{ route('simkerma.index', ['menu' => 9]) }}" class="{{ $activeMenu === 9 ? 'active' : '' }}">
                                <i class="bx bx-cog"></i>
                                <span data-key="t-konfigurasi">Konfigurasi &amp; Pengguna</span>
                            </a>
                        </li>
                    @endif
                </ul>
            </div>
            <!-- Sidebar -->

            <!-- Sidebar Bottom Attribution (Tema Terang) -->
            <div class="sidebar-bottom-profile mt-auto">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <div class="avatar-xs flex-shrink-0">
                        <span class="avatar-title rounded-circle bg-primary text-white font-size-12">
                            <i class="bx bx-user"></i>
                        </span>
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-dark text-truncate font-size-12 fw-semibold">
                            {{ auth()->check() ? auth()->user()->name : 'Tamu (Guest)' }}
                        </div>
                        <span class="badge bg-soft-primary text-primary font-size-10 py-0">
                            {{ auth()->check() ? auth()->user()->role : 'Public' }}
                        </span>
                    </div>
                </div>
                <div class="font-size-11 text-secondary">
                    Jordan Immanuel Pusung &bull; 2355201011<br>
                    Teknik Informatika &bull; UNIPAR
                </div>
            </div>

        </div>
    </div>
    <!-- Left Sidebar End -->

    <!-- ============================================================== -->
    <!-- START RIGHT CONTENT HERE                                       -->
    <!-- ============================================================== -->
    <div class="main-content">

        <div class="page-content">
            <div class="container-fluid">

                <!-- Kotak Informasi Spesifikasi Dokumen Resmi -->
                <div class="alert alert-secondary alert-dismissible fade {{ (($isViewingDetail ?? false) || in_array($activeMenu ?? 0, [1, 2, 3, 4, 5], true)) ? 'd-none' : 'show' }} border-0 bg-soft-secondary mb-4" id="specDocAlert" role="alert">
                    <div class="d-flex align-items-start gap-2">
                        <i class="mdi mdi-information-outline font-size-18 text-secondary mt-1"></i>
                        <div class="small">
                            <strong class="d-block text-uppercase mb-1">Poin Spesifikasi Sesuai Dokumen Resmi:</strong>
                            <ul class="mb-0 ps-3">
                                @foreach ($current['subfeatures'] as $sf)
                                    <li>{{ $sf }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close" onclick="dismissSpecAlert('{{ $activeMenu ?? '' }}')"></button>
                </div>

                <!-- Dynamic Content Blade -->
                @yield('content')

            </div>
            <!-- container-fluid -->
        </div>
        <!-- End Page-content -->

        <footer class="footer">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-sm-6">
                        <script>document.write(new Date().getFullYear())</script> © Universitas Parna Raya Manado (UNIPAR).
                    </div>
                    <div class="col-sm-6">
                        <div class="text-sm-end d-none d-sm-block">
                            SIM-KERMA UNIPAR — Sistem Informasi Dokumen Kerja Sama
                        </div>
                    </div>
                </div>
            </div>
        </footer>
    </div>
    <!-- end main content-->

</div>
<!-- END layout-wrapper -->

<!-- ========================================================================================= -->
<!-- MODAL INTERAKTIF: LEMBAR REGISTRASI & QR CODE RESMI DOKUMEN SIMKERMA UNIPAR               -->
<!-- ========================================================================================= -->
<div class="modal fade" id="qrModal" tabindex="-1" aria-labelledby="qrModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 580px;">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="bg-primary text-white p-1 rounded-2 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                        <i class="bx bx-qr-scan font-size-18"></i>
                    </div>
                    <div>
                        <h6 class="modal-title text-white fw-bold mb-0" id="qrModalLabel" style="font-size: 0.95rem;">Lembar Registrasi &amp; QR Code Resmi Dokumen</h6>
                        <small class="text-white-50" style="font-size: 0.7rem;">Sistem Informasi Dokumen Kerja Sama UNIPAR</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 p-md-4">
                
                <!-- Kotak Registrasi & Validasi QR Code -->
                <div class="row align-items-center mb-3 g-3">
                    <div class="col-sm-5 text-center">
                        <div id="qrcodeCanvas" class="d-inline-flex p-2 bg-white border border-secondary border-opacity-25 rounded-3 shadow-sm justify-content-center align-items-center" style="min-width: 160px; min-height: 160px;">
                            <!-- QR Code di-generate via QRCode.js -->
                        </div>
                        <div class="mt-2">
                            <span class="badge bg-dark font-monospace px-2 py-1" id="qrModalRegBadge" style="font-size: 0.72rem;">REG-UNIPAR-2026-000</span>
                        </div>
                    </div>
                    <div class="col-sm-7">
                        <div class="mb-2">
                            <span class="text-muted fw-bold d-block" style="font-size: 0.72rem;">NOMOR NASKAH PIHAK 1:</span>
                            <div class="fw-bold font-monospace text-dark" id="qrModalDocNum" style="font-size: 0.85rem;">-</div>
                        </div>
                        <div class="mb-2" id="qrModalPartnerDocContainer">
                            <span class="text-muted fw-bold d-block" style="font-size: 0.72rem;">NOMOR NASKAH PIHAK 2:</span>
                            <div class="fw-semibold font-monospace text-primary" id="qrModalPartnerDocNum" style="font-size: 0.82rem;">-</div>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted fw-bold d-block" style="font-size: 0.72rem;">JUDUL KERJA SAMA:</span>
                            <div class="fw-semibold text-dark small" id="qrModalTitle" style="font-size: 0.8rem; line-height: 1.35;">-</div>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted fw-bold d-block" style="font-size: 0.72rem;">MITRA UTAMA:</span>
                            <div class="text-dark small" id="qrModalPartner" style="font-size: 0.8rem;">-</div>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted fw-bold d-block" style="font-size: 0.72rem;">STATUS DOKUMEN:</span>
                            <span id="qrModalStatusBadge" class="badge bg-secondary text-white">Draf Usulan</span>
                        </div>
                        <div>
                            <span id="qrModalDateLabel" class="text-muted fw-bold d-block" style="font-size: 0.72rem;">TANGGAL PERSETUJUAN / PENGESAHAN:</span>
                            <span id="qrModalDate" class="text-muted small">30 Oktober 2026</span>
                        </div>
                    </div>
                </div>

                <!-- Kotak Petunjuk Keamanan & Prosedur Fisik FSM Sinkron -->
                <div id="qrModalAlertBox" class="alert alert-primary py-2 px-3 small border-0 bg-soft-primary text-dark d-flex align-items-start gap-2 mb-0">
                    <i id="qrModalAlertIcon" class="bx bx-lock-alt text-primary mt-1 font-size-16"></i>
                    <div id="qrModalAlertText" style="font-size: 0.78rem;">
                        <strong>Mekanisme Fisik &amp; Digital:</strong> Draf naskah pada tahap <em>Siap Tanda Tangan</em> telah lolos telaah Tim Legal dan data pokoknya dikunci. QR Code ini disematkan otomatis pada naskah PDF resmi yang dicetak untuk ditandatangani basah dan ditempeli meterai fisik Rp10.000 di hadapan pimpinan kedua belah pihak.
                    </div>
                </div>

            </div>
            <div class="modal-footer bg-light py-2 px-3 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <a id="qrModalVerifyLink" href="/verify/REG-UNIPAR-2026-042" target="_blank" class="btn btn-outline-dark btn-sm fw-semibold w-100 w-sm-auto">
                    <i class="bx bx-link-external me-1"></i> Buka Verifikasi Publik
                </a>
                <div class="d-flex gap-2 w-100 w-sm-auto justify-content-end">
                    <button type="button" class="btn btn-primary btn-sm fw-bold px-3 waves-effect waves-light" onclick="openPrintableVerification()">
                        <i class="bx bx-printer me-1"></i> Buka / Cetak Lembar Registrasi Resmi
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm waves-effect" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- JAVASCRIPTS (Theme Minia kerma_lama)                           -->
<!-- ============================================================== -->
<script src="{{ asset('partial/libs/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('partial/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('partial/libs/metismenu/metisMenu.min.js') }}"></script>
<script src="{{ asset('partial/libs/simplebar/simplebar.min.js') }}"></script>
<script src="{{ asset('partial/libs/node-waves/waves.min.js') }}"></script>
<script src="{{ asset('partial/libs/feather-icons/feather.min.js') }}"></script>
<script src="{{ asset('partial/libs/sweetalert2/sweetalert2.min.js') }}"></script>

<!-- App js -->
<script src="{{ asset('partial/js/app.js') }}"></script>

<!-- ExcelJS (.xlsx) Offline Library & SIM-KERMA Exporter -->
<script src="{{ asset('partial/libs/exceljs/exceljs.min.js') }}"></script>
<script src="{{ asset('partial/js/simkerma-xlsx-exporter.js') }}"></script>

<!-- Script QRCode JS -->
<script src="{{ asset('js/qrcode.min.js') }}"></script>
<script>
// Fallback if local asset fails to load
if (typeof QRCode === 'undefined') {
    document.write('<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"><\/script>');
}
</script>

<!-- SCRIPT PENGENDALI QR CODE & FSM INTERACTIVE ACTIONS -->
<script>
let currentQrInstance = null;

function showQrModal(regId, docNum, title, partner, status, date, partnerDocNum) {
    document.getElementById('qrModalLabel').innerText = 'Lembar Registrasi & QR Code Resmi: ' + regId;
    document.getElementById('qrModalRegBadge').innerText = regId;
    document.getElementById('qrModalDocNum').innerText = (docNum && docNum.trim() !== '') ? docNum : '-';
    document.getElementById('qrModalTitle').innerText = title || '-';
    document.getElementById('qrModalPartner').innerText = partner || '-';
    document.getElementById('qrModalDate').innerText = date || '30 Oktober 2026';
    
    // Partner Document Number (Pihak 2)
    const partnerContainer = document.getElementById('qrModalPartnerDocContainer');
    const partnerEl = document.getElementById('qrModalPartnerDocNum');
    if (partnerEl) {
        partnerEl.innerText = (partnerDocNum && partnerDocNum.trim() !== '') ? partnerDocNum : '-';
    }

    // Pemetaan Status Dokumen UNIPAR dalam Bahasa Pengguna
    const fsmStatusConfig = {
        'DRAFT': {
            badgeClass: 'badge bg-secondary text-white ms-1',
            badgeText: 'Draf Usulan',
            alertBoxClass: 'alert alert-secondary py-2 px-3 small border-0 bg-soft-secondary text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-edit text-secondary mt-1 font-size-16',
            alertText: '<strong>Tahap Penyusunan Draf:</strong> Naskah usulan kerja sama sedang dirancang oleh unit pengusul di UNIPAR dan belum diajukan untuk pemeriksaan.',
            dateLabel: 'TANGGAL INISIASI DRAF:'
        },
        'REVIEW': {
            badgeClass: 'badge bg-info text-white ms-1',
            badgeText: 'Pemeriksaan Legal',
            alertBoxClass: 'alert alert-info py-2 px-3 small border-0 bg-soft-info text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-time text-info mt-1 font-size-16',
            alertText: '<strong>Tahap Pemeriksaan Naskah:</strong> Draf naskah kerja sama sedang ditelaah oleh Tim Legal UNIPAR. Jika disetujui berlanjut ke Siap Tanda Tangan, atau dikembalikan ke Draf Usulan bila perlu perbaikan.',
            dateLabel: 'TANGGAL PENGAJUAN TELAAH:'
        },
        'VERIFIED': {
            badgeClass: 'badge bg-primary text-white ms-1',
            badgeText: 'Siap Tanda Tangan',
            alertBoxClass: 'alert alert-primary py-2 px-3 small border-0 bg-soft-primary text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-badge-check text-primary mt-1 font-size-16',
            alertText: '<strong>Naskah Terverifikasi Legal:</strong> Draf telah lolos telaah mutu dan hukum oleh Tim Legal. Data pokok naskah dikunci dan siap dicetak untuk penandatanganan fisik (tanda tangan basah & bea meterai Rp10.000).',
            dateLabel: 'TANGGAL VERIFIKASI LEGAL:'
        },
        'APPROVED': {
            badgeClass: 'badge bg-primary text-white ms-1',
            badgeText: 'Siap Tanda Tangan',
            alertBoxClass: 'alert alert-primary py-2 px-3 small border-0 bg-soft-primary text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-badge-check text-primary mt-1 font-size-16',
            alertText: '<strong>Naskah Terverifikasi Legal:</strong> Draf telah lolos telaah mutu dan hukum oleh Tim Legal. Data pokok naskah dikunci dan siap dicetak untuk penandatanganan fisik.',
            dateLabel: 'TANGGAL VERIFIKASI LEGAL:'
        },
        'ACTIVE': {
            badgeClass: 'badge bg-success text-white ms-1',
            badgeText: 'Aktif Berlaku',
            alertBoxClass: 'alert alert-success py-2 px-3 small border-0 bg-soft-success text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-check-circle text-success mt-1 font-size-16',
            alertText: '<strong>Dokumen Sah Berlaku:</strong> Eksemplar fisik asli bertanda tangan basah dan bermeterai sah telah diverifikasi keabsahannya serta tersimpan resmi di SIMKERMA UNIPAR.',
            dateLabel: 'TANGGAL PENGESAHAN / AKTIF:'
        },
        'WARNING': {
            badgeClass: 'badge bg-warning text-dark ms-1',
            badgeText: 'Akan Berakhir (H-90)',
            alertBoxClass: 'alert alert-warning py-2 px-3 small border-0 bg-soft-warning text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-error text-warning mt-1 font-size-16',
            alertText: '<strong>Peringatan Ambang Batas Kedaluwarsa:</strong> Kerja sama masih aktif berlaku, namun sisa masa berlaku telah memasuki ambang batas peringatan dini (H-90/H-60). Diimbau segera menindaklanjuti perpanjangan.',
            dateLabel: 'TANGGAL PERINGATAN DINI:'
        },
        'EXPIRED': {
            badgeClass: 'badge bg-danger text-white ms-1',
            badgeText: 'Kedaluwarsa',
            alertBoxClass: 'alert alert-danger py-2 px-3 small border-0 bg-soft-danger text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-x-circle text-danger mt-1 font-size-16',
            alertText: '<strong>Masa Berlaku Telah Berakhir:</strong> Masa perjanjian kerja sama ini telah habis secara formal. Hubungan kemitraan dapat dipulihkan melalui perpanjangan/reaktivasi naskah.',
            dateLabel: 'TANGGAL KEDALUWARSA / BERAKHIR:'
        },
        'CANCELLED': {
            badgeClass: 'badge bg-dark text-white ms-1',
            badgeText: 'Dibatalkan',
            alertBoxClass: 'alert alert-dark py-2 px-3 small border-0 bg-soft-secondary text-dark d-flex align-items-start gap-2 mb-0',
            alertIconClass: 'bx bx-block text-dark mt-1 font-size-16',
            alertText: '<strong>Usulan Kemitraan Dibatalkan:</strong> Pengusulan dokumen kerja sama ini telah dihentikan secara permanen oleh pengusul.',
            dateLabel: 'TANGGAL PEMBATALAN:'
        }
    };

    const cfg = fsmStatusConfig[status] || {
        badgeClass: 'badge bg-secondary text-white ms-1',
        badgeText: status || 'Belum Diketahui',
        alertBoxClass: 'alert alert-secondary py-2 px-3 small border-0 bg-soft-secondary text-dark d-flex align-items-start gap-2 mb-0',
        alertIconClass: 'bx bx-info-circle text-secondary mt-1 font-size-16',
        alertText: 'Status dokumen saat ini tercatat sebagai <strong>' + (status || '-') + '</strong> di sistem SIMKERMA.',
        dateLabel: 'TANGGAL DOKUMEN:'
    };

    // Update Status Badge
    const badgeEl = document.getElementById('qrModalStatusBadge');
    badgeEl.className = cfg.badgeClass;
    badgeEl.innerText = cfg.badgeText;

    // Update Alert Petunjuk & Deskripsi Prosedur
    const alertBox = document.getElementById('qrModalAlertBox');
    const alertIcon = document.getElementById('qrModalAlertIcon');
    const alertText = document.getElementById('qrModalAlertText');
    const dateLabel = document.getElementById('qrModalDateLabel');
    if (alertBox) alertBox.className = cfg.alertBoxClass;
    if (alertIcon) alertIcon.className = cfg.alertIconClass;
    if (alertText) alertText.innerHTML = cfg.alertText;
    if (dateLabel) dateLabel.innerText = cfg.dateLabel;
    
    // Set Link Verifikasi Resmi
    const verifyUrl = window.location.origin + '/verify/' + encodeURIComponent(regId);
    document.getElementById('qrModalVerifyLink').href = verifyUrl;
    
    // Generate QR Code ke dalam kontainer
    const container = document.getElementById('qrcodeCanvas');
    container.innerHTML = '';
    
    try {
        currentQrInstance = new QRCode(container, {
            text: verifyUrl,
            width: 150,
            height: 150,
            colorDark: "#2a3042",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.M
        });
    } catch (e) {
        container.innerHTML = '<div class="alert alert-secondary p-2 small mb-0"><i class="bx bx-qr font-size-24 d-block text-dark"></i>' + regId + '</div>';
    }
    
    const qrModal = new bootstrap.Modal(document.getElementById('qrModal'));
    qrModal.show();
}

function openPrintableVerification() {
    const link = document.getElementById('qrModalVerifyLink');
    if (link && link.href) {
        window.open(link.href, '_blank');
    }
}

// Pengelolaan Banner Poin Spesifikasi Dokumen Resmi (Penyimpanan Status di localStorage)
function dismissSpecAlert(curMenu) {
    if (!curMenu) return;
    try {
        localStorage.setItem('hide_spec_alert_' + curMenu, 'true');
        const toggleBtn = document.getElementById('btnToggleSpecAlert');
        if (toggleBtn) toggleBtn.classList.remove('d-none');
    } catch(e) {}
}

function toggleSpecAlert(curMenu) {
    const alertEl = document.getElementById('specDocAlert');
    const toggleBtn = document.getElementById('btnToggleSpecAlert');
    if (!alertEl) return;
    
    if (alertEl.classList.contains('d-none')) {
        alertEl.classList.remove('d-none');
        alertEl.classList.add('show');
        if (curMenu) {
            try {
                if (['1', '2', '3', '4', '5'].includes(curMenu)) localStorage.setItem('hide_spec_alert_' + curMenu, 'false');
                else localStorage.removeItem('hide_spec_alert_' + curMenu);
            } catch(e) {}
        }
        if (toggleBtn) toggleBtn.classList.add('d-none');
    } else {
        alertEl.classList.add('d-none');
        if (curMenu) {
            try { localStorage.setItem('hide_spec_alert_' + curMenu, 'true'); } catch(e) {}
        }
        if (toggleBtn) toggleBtn.classList.remove('d-none');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const burgerBtn = document.getElementById('vertical-menu-btn');
    if (burgerBtn) {
        burgerBtn.addEventListener('click', function () {
            setTimeout(function () {
                if (window.innerWidth >= 992) {
                    var nextSize = document.body.getAttribute('data-sidebar-size') === 'sm' ? 'sm' : 'lg';
                    try { localStorage.setItem('kerma_sidebar_size', nextSize); } catch (e) {}
                }
            }, 0);
        });
    }

    window.addEventListener('load', function () {
        if (window.innerWidth >= 992) {
            try {
                var savedSize = localStorage.getItem('kerma_sidebar_size');
                if (savedSize === 'sm' || savedSize === 'lg') {
                    document.body.setAttribute('data-sidebar-size', savedSize);
                }
            } catch (e) {}
        }
    });

    const curMenu = '{{ $activeMenu ?? "" }}';
    const alertEl = document.getElementById('specDocAlert');
    const toggleBtn = document.getElementById('btnToggleSpecAlert');
    if (curMenu && alertEl && toggleBtn) {
        try {
            if (['1', '2', '3', '4', '5'].includes(curMenu)) {
                if (localStorage.getItem('hide_spec_alert_' + curMenu) === 'false') {
                    alertEl.classList.remove('d-none');
                    alertEl.classList.add('show');
                    toggleBtn.classList.add('d-none');
                }
            } else if (localStorage.getItem('hide_spec_alert_' + curMenu) === 'true') {
                alertEl.classList.add('d-none');
                toggleBtn.classList.remove('d-none');
            }
        } catch(e) {}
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
});

// Kunci Sistem Hanya Menerapkan Tema Terang (Light Mode Only)
(function() {
    function enforceLightTheme() {
        document.body.setAttribute('data-layout-mode', 'light');
        document.body.setAttribute('data-topbar', 'light');
        document.body.setAttribute('data-sidebar', 'light');
        try {
            sessionStorage.removeItem('layout-mode');
            localStorage.removeItem('layout-mode');
            sessionStorage.setItem('is_visited', 'layout-ltr');
        } catch(e) {}
    }
    enforceLightTheme();
    window.addEventListener('DOMContentLoaded', enforceLightTheme);
})();
</script>

@stack('scripts')
</body>
</html>
