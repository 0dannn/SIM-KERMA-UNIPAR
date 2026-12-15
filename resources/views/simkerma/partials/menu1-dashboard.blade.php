@php
    $m1User = auth()->user();
    $m1UserName = $m1User ? $m1User->name : 'Pengelola Kerja Sama UNIPAR';
    $m1RoleCode = $activeRole ?? ($m1User->role ?? 'ADMIN');
    $m1RoleLabel = \App\Services\FSMWorkflowEngineService::getRoleLabel($m1RoleCode);
    $m1Summary = $menu1Summary ?? [];

    $totalDocs = $documents->count();
    $activeDocs = (int) ($m1Summary['active_docs'] ?? $documents->filter(
        fn($d) => in_array($d->status, ['ACTIVE', 'WARNING'], true)
            || ($d->isInAddendumCycle() && in_array($d->active_snapshot['previous_status'] ?? '', ['ACTIVE', 'WARNING'], true))
    )->count());
    $activeWithActs = (int) ($m1Summary['active_with_acts'] ?? 0);
    $utilizationPct = (float) ($m1Summary['utilization_pct'] ?? 0.0);

    $draftDocs = $documents->where('status', 'DRAFT')->count();
    $reviewDocs = $documents->where('status', 'REVIEW')->count();
    $verifiedDocs = $documents->where('status', 'VERIFIED')->count();
    $processDocs = $draftDocs + $reviewDocs + $verifiedDocs;

    $warningDocs = $documents->where('status', 'WARNING')->count();
    $expiredDocs = $documents->where('status', 'EXPIRED')->count();
    $attentionCount = $warningDocs + $expiredDocs;

    $mouDashCount = 0;
    $moaDashCount = 0;
    $iaDashCount = 0;
    foreach ($documents as $docItem) {
        $tg = \App\Services\ReportAnalyticsService::resolveTypeGroup($docItem->doc_type);
        if ($tg === 'MoU') {
            $mouDashCount++;
        } elseif ($tg === 'MoA') {
            $moaDashCount++;
        } else {
            $iaDashCount++;
        }
    }

    // Statistik Master Mitra (Sinkron 100% dengan seluruh mitra di Menu 2)
    $totalPartners = $partners->count();
    $intlPartnersCount = $partners->where('scope_coverage', 'Internasional')->count();
    $domesticPartnersCount = max(0, $totalPartners - $intlPartnersCount);
    $domesticPartnersPct = $totalPartners > 0 ? round(($domesticPartnersCount / $totalPartners) * 100) : 0;
    $intlPartnersPct = $totalPartners > 0 ? (100 - $domesticPartnersPct) : 0;

    $verifiedPartnersCount = $partners->where('status_verification', 'Terverifikasi Sah')->count();
    $needUpdatePartnersCount = max(0, $totalPartners - $verifiedPartnersCount);
    $verifiedPartnersPct = $totalPartners > 0 ? round(($verifiedPartnersCount / $totalPartners) * 100) : 0;

    // Distribusi Sektor Mitra dihitung langsung dari Master Mitra agar total selalu klop 100% (47/47)
    $sectorPalette = [
        'Perguruan Tinggi' => ['icon' => 'bi-mortarboard-fill', 'color' => '#4338ca', 'bg' => '#eef2ff', 'bar' => '#4f46e5'],
        'Pemerintah' => ['icon' => 'bi-bank2', 'color' => '#15803d', 'bg' => '#dcfce7', 'bar' => '#16a34a'],
        'Industri / DUDI' => ['icon' => 'bi-building-gear', 'color' => '#b45309', 'bg' => '#fef3c7', 'bar' => '#d97706'],
        'BUMN / BUMD' => ['icon' => 'bi-buildings-fill', 'color' => '#0f766e', 'bg' => '#ccfbf1', 'bar' => '#0d9488'],
        'Sekolah' => ['icon' => 'bi-book-half', 'color' => '#0369a1', 'bg' => '#e0f2fe', 'bar' => '#0284c7'],
        'Rumah Sakit' => ['icon' => 'bi-hospital-fill', 'color' => '#be123c', 'bg' => '#ffe4e6', 'bar' => '#e11d48'],
        'Lembaga Penelitian' => ['icon' => 'bi-cpu-fill', 'color' => '#1d4ed8', 'bg' => '#dbeafe', 'bar' => '#2563eb'],
        'Organisasi / Lainnya' => ['icon' => 'bi-people-fill', 'color' => '#7e22ce', 'bg' => '#f3e8ff', 'bar' => '#9333ea'],
    ];

    $partnerSectorRows = $partners
        ->groupBy(fn($p) => \App\Models\Partner::normalizeCategoryGroup($p->category))
        ->map(function ($grp, $sectorName) use ($totalPartners, $sectorPalette) {
            $pCount = $grp->count();
            $dCount = $grp->sum(fn($p) => $p->relationLoaded('documents') ? $p->documents->count() : 0);
            $meta = $sectorPalette[$sectorName] ?? $sectorPalette['Organisasi / Lainnya'];
            return [
                'sector' => $sectorName,
                'partner_count' => $pCount,
                'doc_count' => $dCount,
                'pct' => $totalPartners > 0 ? round(($pCount / $totalPartners) * 100) : 0,
                'meta' => $meta,
            ];
        })
        ->sortByDesc('partner_count')
        ->values();

    // Distribusi Fakultas / Unit Pengusul untuk Grafik Batang & Drill-down Menu 3
    $unitsGroup = $documents
        ->groupBy(fn($d) => trim((string) $d->unit) !== '' ? trim((string) $d->unit) : 'Unit Belum Ditentukan')
        ->map(fn($g, $uName) => [
            'unit' => $uName,
            'short_unit' => \Illuminate\Support\Str::limit($uName, 34),
            'count' => $g->count(),
            'filter_key' => $uName !== 'Unit Belum Ditentukan' ? strtolower(trim($uName)) : '',
        ])
        ->sortByDesc('count')
        ->values();

    // Realisasi Kegiatan Menu 5 & Kesehatan Kemitraan (Sinkron penuh dengan Menu 7)
    $totalActs = (int) ($m1Summary['total_acts'] ?? $activities->count());
    $completedActs = (int) ($m1Summary['done_acts'] ?? $activities->where('execution_status', 'SELESAI')->count());
    $runningActs = (int) ($m1Summary['running_acts'] ?? $activities->where('execution_status', 'SEDANG_BERJALAN')->count());
    $evidenceActsCount = (int) ($m1Summary['evidence_files_count'] ?? $activities->filter(fn($a) => !empty($a->evidence_file) || !empty($a->evidence_photos))->count());
    $actProgressPercent = $totalActs > 0 ? (int) round((($completedActs + ($runningActs * 0.7)) / $totalActs) * 100) : 0;

    // Prioritas Cerdas Tabel Perlu Atensi:
    // 1) WARNING (Segera Berakhir) paling dekat jatuh tempo lebih dulu
    // 2) EXPIRED (Kedaluwarsa): utamakan MoU & MoA/PKS yang baru kedaluwarsa (bukan IA SK lama 2021-2022)
    $attentionList = $documents->whereIn('status', ['WARNING', 'EXPIRED'])
        ->sortBy(function ($d) {
            $isWarning = $d->status === 'WARNING';
            $tg = \App\Services\ReportAnalyticsService::resolveTypeGroup($d->doc_type);
            $tierOrder = match ($tg) {
                'MoU' => 0,
                'MoA' => 1,
                default => 2,
            };
            $ts = $d->end_date ? $d->end_date->timestamp : 0;
            return [
                $isWarning ? 0 : 1,
                $isWarning ? $ts : $tierOrder,
                $isWarning ? $tierOrder : -$ts,
            ];
        })
        ->take(5)
        ->values();

    $activePct = $totalDocs > 0 ? round(($activeDocs / $totalDocs) * 100) : 0;

    // Pemetaan visual untuk Linimasa Jejak Audit Terbaru
    $resolveAuditMeta = function (?string $event): array {
        $ev = strtoupper(trim((string) $event));
        return match (true) {
            str_contains($ev, 'REMINDER') => ['label' => 'Pengingat Kemitraan', 'icon' => 'bi-bell-fill', 'bg' => '#fef3c7', 'color' => '#b45309'],
            str_contains($ev, 'EVALUATION') => ['label' => 'Evaluasi Mutu (Menu 06)', 'icon' => 'bi-clipboard2-pulse-fill', 'bg' => '#f3e8ff', 'color' => '#7e22ce'],
            str_contains($ev, 'ADDENDUM') || str_contains($ev, 'RENEW') => ['label' => 'Inisiasi Adendum / Perpanjangan', 'icon' => 'bi-arrow-repeat', 'bg' => '#dbeafe', 'color' => '#1d4ed8'],
            str_contains($ev, 'SIGN') || str_contains($ev, 'ACTIVATE') => ['label' => 'Pengesahan & Aktivasi', 'icon' => 'bi-patch-check-fill', 'bg' => '#dcfce7', 'color' => '#15803d'],
            str_contains($ev, 'VERIFY') => ['label' => 'Verifikasi Legal Selesai', 'icon' => 'bi-shield-check', 'bg' => '#ccfbf1', 'color' => '#0f766e'],
            str_contains($ev, 'REJECT') || str_contains($ev, 'RETURN') => ['label' => 'Catatan Revisi Naskah', 'icon' => 'bi-arrow-return-left', 'bg' => '#ffe4e6', 'color' => '#be123c'],
            str_contains($ev, 'EXPIRE') || str_contains($ev, 'WARNING') => ['label' => 'Pembaruan Masa Berlaku', 'icon' => 'bi-clock-history', 'bg' => '#f1f5f9', 'color' => '#475569'],
            default => ['label' => 'Pencatatan / Pengajuan Naskah', 'icon' => 'bi-file-earmark-plus-fill', 'bg' => '#eef2ff', 'color' => '#4338ca'],
        };
    };
@endphp

@push('styles')
<link href="{{ asset('partial/libs/apexcharts/apexcharts.css') }}" rel="stylesheet" type="text/css" />
<style>
    /* Scope Khusus Menu 1 (Operational Command Center — Selaras Estetika Menu 7) */
    .m1-hero-card {
        background: linear-gradient(135deg, #ffffff 0%, #f5f7ff 100%);
        border: 1px solid #e2e8f0 !important;
        border-left: 4px solid #373ca1 !important;
        border-radius: 12px !important;
    }
    .m1-kpi-card {
        border: 1px solid #e5e7eb !important;
        border-radius: 10px !important;
        background-color: #ffffff;
        transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
        text-decoration: none !important;
        display: block;
    }
    .m1-kpi-card:hover,
    .m1-kpi-card:focus-visible {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px rgba(15, 23, 42, 0.07) !important;
        border-color: #c7d2fe !important;
    }
    .m1-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.18rem;
    }
    .m1-panel-card {
        border: 1px solid #e5e7eb !important;
        border-radius: 10px !important;
        background-color: #ffffff;
    }
    .m1-type-pill {
        display: inline-flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
        text-decoration: none !important;
        transition: background-color 0.15s ease, border-color 0.15s ease;
        font-size: 0.75rem;
    }
    .m1-type-pill:hover {
        background-color: #eef2ff;
        border-color: #c7d2fe;
    }
    .m1-sector-row {
        display: block;
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid transparent;
        text-decoration: none !important;
        transition: background-color 0.14s ease, border-color 0.14s ease;
    }
    .m1-sector-row:hover {
        background-color: #f8fafc;
        border-color: #e2e8f0;
    }
    .m1-sector-icon {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.88rem;
        flex-shrink: 0;
    }
    .m1-health-tile {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 9px;
        padding: 10px 12px;
        height: 100%;
        text-decoration: none !important;
        display: block;
        transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .m1-health-tile:hover {
        background-color: #f1f5f9;
        border-color: #cbd5e1;
    }
    .m1-audit-item {
        position: relative;
        padding: 10px 14px;
        border-bottom: 1px solid #f1f5f9;
        transition: background-color 0.14s ease;
    }
    .m1-audit-item:last-child {
        border-bottom: none;
    }
    .m1-audit-item:hover {
        background-color: #f8fafc;
    }
    .m1-audit-dot {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.9rem;
    }
    .m1-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.38;
    }
    .m1-badge-mou { background-color: #eef2ff; color: #3730a3; border: 1px solid #c7d2fe; }
    .m1-badge-moa { background-color: #ccfbf1; color: #115e59; border: 1px solid #99f6e4; }
    .m1-badge-ia  { background-color: #f3e8ff; color: #6b21a8; border: 1px solid #e9d5ff; }
    .m1-dist-toggle.active {
        background-color: #1e293b !important;
        border-color: #1e293b !important;
        color: #ffffff !important;
    }
</style>
@endpush

<!-- ZONA 1: HEADER SAMBUTAN PERAN AKTIF & BARIS PINTASAN CEPAT (OPERATIONAL COMMAND BAR) -->
<div class="card m1-hero-card shadow-sm mb-3">
    <div class="card-body py-3 px-3 px-md-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.68rem;">
                        WF-01 &bull; PUSAT KENDALI KEMITRAAN
                    </span>
                    <span class="badge bg-white text-dark border" style="font-size: 0.69rem;">
                        <i class="bi bi-person-check-fill text-primary me-1"></i>Peran Aktif: {{ $m1RoleLabel }}
                    </span>
                    <span class="text-muted" style="font-size: 0.73rem;">
                        <i class="bi bi-calendar3 me-1"></i>{{ now()->translatedFormat('d F Y') }}
                    </span>
                </div>
                <h5 class="fw-bold text-dark mb-1" style="font-size: 1.05rem;">
                    Selamat Datang, {{ $m1UserName }}
                </h5>
                <div class="text-muted" style="font-size: 0.79rem;">
                    Tercatat <strong class="text-dark">{{ $activeDocs }} kerja sama aktif</strong> bersama <strong class="text-dark">{{ $totalPartners }} mitra</strong>@if ($processDocs > 0), <strong class="text-primary">{{ $processDocs }} pengajuan dalam proses</strong>@endif, serta <strong class="text-warning-emphasis">{{ $attentionCount }} perjanjian</strong> perlu evaluasi masa berlaku atau perpanjangan.
                </div>
            </div>

            <div class="d-flex flex-wrap flex-xxl-nowrap align-items-center gap-1.5 flex-shrink-0">
                <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_mou']) }}" class="btn btn-primary btn-sm fw-semibold shadow-sm text-nowrap py-1.5 px-2.5" style="font-size: 0.76rem;">
                    <i class="bi bi-plus-circle-fill me-1"></i>Ajukan Naskah
                </a>
                <a href="{{ route('simkerma.index', ['menu' => 2, 'open_create' => 1]) }}" class="btn btn-outline-primary btn-sm fw-semibold bg-white text-nowrap py-1.5 px-2.5" style="font-size: 0.76rem;">
                    <i class="bi bi-building-add me-1"></i>Tambah Mitra
                </a>
                <a href="{{ route('simkerma.index', ['menu' => 6]) }}" class="btn btn-outline-dark btn-sm fw-semibold bg-white text-nowrap py-1.5 px-2.5" style="font-size: 0.76rem;">
                    <i class="bi bi-clock-history me-1"></i>Masa Berlaku
                </a>
                <a href="{{ route('simkerma.index', ['menu' => 7]) }}" class="btn btn-light border btn-sm fw-semibold text-dark text-nowrap py-1.5 px-2.5" style="font-size: 0.76rem;">
                    <i class="bi bi-bar-chart-line-fill text-primary me-1"></i>Analitik
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ZONA 2: 5 KARTU KPI MODERN SERAGAM MENU 7 (KLIK UNTUK DRILL-DOWN) -->
<div class="row g-3 mb-3 row-cols-1 row-cols-sm-2 row-cols-xl-5">
    <div class="col">
        <a href="{{ route('simkerma.index', ['menu' => 3, 'reset_filters' => 1]) }}" class="card m1-kpi-card shadow-sm p-3 h-100 mb-0" title="Buka seluruh dokumen di Repositori Menu 03">
            <div class="d-flex align-items-center gap-2.5">
                <div class="m1-kpi-icon" style="background-color: #eef2ff; color: #4338ca;">
                    <i class="bi bi-folder2-open"></i>
                </div>
                <div class="overflow-hidden flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted fw-medium" style="font-size: 0.73rem;">Total Dokumen</span>
                        <i class="bi bi-arrow-up-right text-muted" style="font-size: 0.7rem;"></i>
                    </div>
                    <h4 class="mb-0 fw-bold text-dark">{{ $totalDocs }}</h4>
                </div>
            </div>
            <div class="text-muted border-top mt-2 pt-1.5" style="font-size: 0.7rem;">
                {{ $mouDashCount }} MoU &bull; {{ $moaDashCount }} MoA &bull; {{ $iaDashCount }} IA
            </div>
        </a>
    </div>

    <div class="col">
        <a href="{{ route('simkerma.index', ['menu' => 3, 'filter_status' => 'ACTIVE']) }}" class="card m1-kpi-card shadow-sm p-3 h-100 mb-0" title="Saring dokumen aktif berlaku di Menu 03">
            <div class="d-flex align-items-center gap-2.5">
                <div class="m1-kpi-icon" style="background-color: #dcfce7; color: #15803d;">
                    <i class="bi bi-patch-check-fill"></i>
                </div>
                <div class="overflow-hidden flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted fw-medium" style="font-size: 0.73rem;">Kerja Sama Aktif</span>
                        <i class="bi bi-arrow-up-right text-muted" style="font-size: 0.7rem;"></i>
                    </div>
                    <h4 class="mb-0 fw-bold text-success">{{ $activeDocs }} <span class="fs-6 fw-normal text-muted">({{ $activePct }}%)</span></h4>
                </div>
            </div>
            <div class="text-muted border-top mt-2 pt-1.5" style="font-size: 0.7rem;">
                Sah Berlaku &amp; Bertanda Tangan
            </div>
        </a>
    </div>

    <div class="col">
        <a href="{{ route('simkerma.index', ['menu' => 2]) }}" class="card m1-kpi-card shadow-sm p-3 h-100 mb-0" title="Kelola direktori mitra di Menu 02">
            <div class="d-flex align-items-center gap-2.5">
                <div class="m1-kpi-icon" style="background-color: #ccfbf1; color: #0f766e;">
                    <i class="bi bi-globe-asia-australia"></i>
                </div>
                <div class="overflow-hidden flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted fw-medium" style="font-size: 0.73rem;">Jejaring Mitra</span>
                        <i class="bi bi-arrow-up-right text-muted" style="font-size: 0.7rem;"></i>
                    </div>
                    <h4 class="mb-0 fw-bold text-dark">{{ $totalPartners }}</h4>
                </div>
            </div>
            <div class="text-muted border-top mt-2 pt-1.5" style="font-size: 0.7rem;">
                {{ $domesticPartnersCount }} Dalam Negeri &bull; {{ $intlPartnersCount }} Internasional
            </div>
        </a>
    </div>

    <div class="col">
        <a href="{{ route('simkerma.index', ['menu' => 4]) }}" class="card m1-kpi-card shadow-sm p-3 h-100 mb-0" title="Buka alur pengajuan &amp; persetujuan di Menu 04">
            <div class="d-flex align-items-center gap-2.5">
                <div class="m1-kpi-icon" style="background-color: #dbeafe; color: #1d4ed8;">
                    <i class="bi bi-hourglass-split"></i>
                </div>
                <div class="overflow-hidden flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted fw-medium" style="font-size: 0.73rem;">Antrean Proses</span>
                        <i class="bi bi-arrow-up-right text-muted" style="font-size: 0.7rem;"></i>
                    </div>
                    <h4 class="mb-0 fw-bold text-primary">{{ $processDocs }}</h4>
                </div>
            </div>
            <div class="text-muted border-top mt-2 pt-1.5" style="font-size: 0.7rem;">
                {{ $draftDocs }} Draf &bull; {{ $reviewDocs }} Telaah &bull; {{ $verifiedDocs }} Verif
            </div>
        </a>
    </div>

    <div class="col">
        <a href="{{ route('simkerma.index', ['menu' => 6]) }}" class="card m1-kpi-card shadow-sm p-3 h-100 mb-0" title="Tindak lanjuti masa berlaku &amp; evaluasi di Menu 06">
            <div class="d-flex align-items-center gap-2.5">
                <div class="m1-kpi-icon" style="background-color: #fef3c7; color: #b45309;">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>
                <div class="overflow-hidden flex-grow-1">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="text-muted fw-medium" style="font-size: 0.73rem;">Perlu Atensi</span>
                        <i class="bi bi-arrow-up-right text-muted" style="font-size: 0.7rem;"></i>
                    </div>
                    <h4 class="mb-0 fw-bold" style="color: #b45309;">{{ $attentionCount }}</h4>
                </div>
            </div>
            <div class="text-muted border-top mt-2 pt-1.5" style="font-size: 0.7rem;">
                {{ $warningDocs }} H-90 &bull; {{ $expiredDocs }} Kedaluwarsa
            </div>
        </a>
    </div>
</div>

<!-- ZONA 3: VISUALISASI KOMPOSISI NASKAH (APEXCHARTS) & SEKTOR MITRA / KESEHATAN IKU 6 -->
<div class="row g-3 mb-3">
    <!-- Panel Kiri: Grafik Donat Proporsi MoU / MoA / IA + Cakupan Nasional vs Internasional -->
    <div class="col-lg-5">
        <div class="card m1-panel-card shadow-sm h-100 mb-0">
            <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.84rem;">Komposisi Jenis Naskah &amp; Cakupan</h6>
                    <small class="text-muted" style="font-size: 0.72rem;">Proporsi hierarki dokumen &amp; jangkauan mitra</small>
                </div>
                <span class="badge bg-light text-secondary border" style="font-size: 0.69rem;">{{ $totalDocs }} Naskah</span>
            </div>
            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <div id="m1ChartDocType" style="min-height: 225px;"></div>

                <div>
                    <!-- Pintasan Filter Cepat per Jenis Naskah -->
                    <div class="row g-2 mb-2.5">
                        <div class="col-4">
                            <a href="{{ route('simkerma.index', ['menu' => 3, 'filter_type' => 'MoU']) }}" class="m1-type-pill w-100">
                                <span class="d-flex align-items-center gap-1.5 text-dark fw-semibold">
                                    <span class="rounded-circle d-inline-block" style="width: 8px; height: 8px; background-color: #5156be;"></span>MoU
                                </span>
                                <span class="fw-bold text-dark">{{ $mouDashCount }}</span>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('simkerma.index', ['menu' => 3, 'filter_type' => 'MoA']) }}" class="m1-type-pill w-100">
                                <span class="d-flex align-items-center gap-1.5 text-dark fw-semibold">
                                    <span class="rounded-circle d-inline-block" style="width: 8px; height: 8px; background-color: #0d9488;"></span>MoA
                                </span>
                                <span class="fw-bold text-dark">{{ $moaDashCount }}</span>
                            </a>
                        </div>
                        <div class="col-4">
                            <a href="{{ route('simkerma.index', ['menu' => 3, 'filter_type' => 'IA']) }}" class="m1-type-pill w-100">
                                <span class="d-flex align-items-center gap-1.5 text-dark fw-semibold">
                                    <span class="rounded-circle d-inline-block" style="width: 8px; height: 8px; background-color: #7e22ce;"></span>IA
                                </span>
                                <span class="fw-bold text-dark">{{ $iaDashCount }}</span>
                            </a>
                        </div>
                    </div>

                    <!-- Bar Cakupan Mitra Dalam Negeri vs Luar Negeri (Standar Laporkerma) -->
                    <div class="p-2.5 rounded-3 border bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.73rem;">
                            <span class="fw-semibold text-dark"><i class="bi bi-geo-alt-fill text-primary me-1"></i>Dalam Negeri: <strong>{{ $domesticPartnersCount }}</strong> ({{ $domesticPartnersPct }}%)</span>
                            <span class="fw-semibold text-dark">Internasional: <strong>{{ $intlPartnersCount }}</strong> ({{ $intlPartnersPct }}%)<i class="bi bi-globe2 text-info ms-1"></i></span>
                        </div>
                        <div class="progress" style="height: 7px; border-radius: 999px;">
                            <div class="progress-bar" role="progressbar" style="width: {{ $domesticPartnersPct }}%; background-color: #4338ca;" aria-label="Mitra Dalam Negeri"></div>
                            <div class="progress-bar" role="progressbar" style="width: {{ $intlPartnersPct }}%; background-color: #06b6d4;" aria-label="Mitra Internasional"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Kanan: Sektor Mitra Berwarna / Grafik Unit Pengusul + 3 Indikator Kesehatan Tata Kelola -->
    <div class="col-lg-7">
        <div class="card m1-panel-card shadow-sm h-100 mb-0">
            <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                <div class="overflow-hidden">
                    <h6 class="mb-0 fw-bold text-dark text-truncate" style="font-size: 0.84rem;" id="m1DistPanelTitle">Sebaran Sektor Mitra Resmi</h6>
                    <small class="text-muted d-block text-truncate" style="font-size: 0.72rem;" id="m1DistPanelSub">Seluruh {{ $totalPartners }} mitra terdaftar dari Master Data Menu 02</small>
                </div>
                <div class="btn-group btn-group-sm flex-shrink-0" role="group" aria-label="Pilih tampilan sebaran">
                    <button type="button" class="btn btn-dark py-0.5 px-2.5 m1-dist-toggle active" data-pane="sector" style="font-size: 0.72rem;">
                        Sektor Mitra ({{ $totalPartners }})
                    </button>
                    <button type="button" class="btn btn-outline-secondary py-0.5 px-2.5 m1-dist-toggle" data-pane="unit" style="font-size: 0.72rem;">
                        Unit Kampus ({{ $unitsGroup->count() }})
                    </button>
                </div>
            </div>

            <div class="card-body p-3 d-flex flex-column justify-content-between">
                <!-- Mode 1: Daftar Sektor Mitra dengan Warna & Ikon Berbeda per Sektor -->
                <div id="m1PaneSector">
                    <div class="row g-2">
                        @forelse ($partnerSectorRows as $sRow)
                            <div class="col-md-6">
                                <a href="{{ route('simkerma.index', ['menu' => 2, 'partner_cat' => $sRow['sector']]) }}" class="m1-sector-row border bg-white h-100" title="Saring sektor {{ $sRow['sector'] }} di Menu 02">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5">
                                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                                            <span class="m1-sector-icon" style="background-color: {{ $sRow['meta']['bg'] }}; color: {{ $sRow['meta']['color'] }};">
                                                <i class="bi {{ $sRow['meta']['icon'] }}"></i>
                                            </span>
                                            <div class="overflow-hidden">
                                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.78rem;">{{ $sRow['sector'] }}</div>
                                                <div class="text-muted" style="font-size: 0.69rem;">{{ $sRow['doc_count'] }} Naskah Kerja Sama</div>
                                            </div>
                                        </div>
                                        <span class="badge rounded-pill fw-semibold flex-shrink-0" style="background-color: {{ $sRow['meta']['bg'] }}; color: {{ $sRow['meta']['color'] }}; font-size: 0.7rem;">
                                            {{ $sRow['partner_count'] }} Mitra
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 5px; background-color: #f1f5f9;">
                                        <div class="progress-bar" style="width: {{ max($sRow['pct'], 4) }}%; background-color: {{ $sRow['meta']['bar'] }};"></div>
                                    </div>
                                </a>
                            </div>
                        @empty
                            <div class="col-12 text-center text-muted py-3 small">Belum ada data sektor mitra.</div>
                        @endforelse
                        @if ($partnerSectorRows->count() % 2 === 1)
                            <div class="col-md-6">
                                <a href="{{ route('simkerma.index', ['menu' => 2]) }}" class="m1-sector-row border bg-light h-100 d-flex flex-column justify-content-center" title="Buka seluruh direktori mitra di Menu 02">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="m1-sector-icon" style="background-color: #e2e8f0; color: #334155;">
                                                <i class="bi bi-grid-fill"></i>
                                            </span>
                                            <div>
                                                <div class="fw-bold text-dark" style="font-size: 0.78rem;">Direktori Lengkap Mitra</div>
                                                <div class="text-muted" style="font-size: 0.69rem;">Kelola profil &amp; kontak {{ $totalPartners }} mitra</div>
                                            </div>
                                        </div>
                                        <i class="bi bi-arrow-right-circle-fill text-primary fs-6"></i>
                                    </div>
                                </a>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Mode 2: Grafik Batang Horizontal Fakultas & Unit Pengusul (ApexCharts) -->
                <div id="m1PaneUnit" class="d-none">
                    <div id="m1ChartUnits" style="min-height: 195px;"></div>
                </div>

                <!-- Strip Bawah: 3 Indikator Kesehatan Kemitraan & IKU 6 (100% Sinkron Menu 2, 5, & 7) -->
                <div class="mt-3 pt-2.5 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold text-uppercase text-secondary" style="font-size: 0.69rem; letter-spacing: 0.3px;">
                            <i class="bi bi-shield-check text-primary me-1"></i>Indikator Kesehatan Realisasi &amp; Tata Kelola Data
                        </span>
                        <span class="text-muted" style="font-size: 0.69rem;">Sinkron Menu 02, 05 &amp; 07</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <a href="{{ route('simkerma.index', ['menu' => 5]) }}" class="m1-health-tile" title="Buka realisasi kegiatan di Menu 05">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted" style="font-size: 0.7rem;">Agenda Selesai</span>
                                    <span class="fw-bold text-primary" style="font-size: 0.78rem;">{{ $completedActs }}/{{ $totalActs }}</span>
                                </div>
                                <div class="progress mb-1" style="height: 5px;">
                                    <div class="progress-bar bg-primary" style="width: {{ $actProgressPercent }}%;"></div>
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.67rem;">{{ $evidenceActsCount }} berkas bukti kegiatan</div>
                            </a>
                        </div>
                        <div class="col-sm-4">
                            <a href="{{ route('simkerma.index', ['menu' => 7]) }}" class="m1-health-tile" title="Lihat rincian utilisasi IKU 6 di Menu 07">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted" style="font-size: 0.7rem;">Utilisasi Aktif (IKU 6)</span>
                                    <span class="fw-bold" style="font-size: 0.78rem; color: #0f766e;">{{ number_format($utilizationPct, 1) }}%</span>
                                </div>
                                <div class="progress mb-1" style="height: 5px;">
                                    <div class="progress-bar" style="width: {{ max($utilizationPct, 4) }}%; background-color: #0d9488;"></div>
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.67rem;">{{ $activeWithActs }} dari {{ $activeDocs }} naskah aktif</div>
                            </a>
                        </div>
                        <div class="col-sm-4">
                            <a href="{{ route('simkerma.index', ['menu' => 2, 'partner_status' => 'VER_Perlu Pembaruan']) }}" class="m1-health-tile" title="Lengkapi kontak PIC mitra di Menu 02">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="text-muted" style="font-size: 0.7rem;">Kontak PIC Lengkap</span>
                                    <span class="fw-bold" style="font-size: 0.78rem; color: #b45309;">{{ $verifiedPartnersCount }}/{{ $totalPartners }}</span>
                                </div>
                                <div class="progress mb-1" style="height: 5px;">
                                    <div class="progress-bar bg-warning" style="width: {{ max($verifiedPartnersPct, 4) }}%;"></div>
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.67rem;">{{ $needUpdatePartnersCount }} mitra perlu dilengkapi</div>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ZONA 4: TABEL PRIORITAS TINDAK LANJUT & LINIMASA AKTIVITAS TERBARU (BEBAS RUANG KOSONG) -->
<div class="row g-3 mb-2">
    <!-- Panel Kiri: Prioritas Perjanjian Perlu Tindak Lanjut (H-90 & MoU/MoA Baru Kedaluwarsa) -->
    <div class="col-lg-7">
        <div class="card m1-panel-card shadow-sm h-100 mb-0">
            <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.84rem;">
                        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i> Prioritas Perjanjian Perlu Tindak Lanjut
                    </h6>
                    <small class="text-muted" style="font-size: 0.72rem;">Mendahulukan peringatan jatuh tempo (H-90) serta MoU/MoA terbaru untuk dievaluasi</small>
                </div>
                <a href="{{ route('simkerma.index', ['menu' => 6]) }}" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none">
                    {{ $attentionCount }} Naskah
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr style="font-size: 0.73rem;">
                            <th class="ps-3">Mitra &amp; Nomor Naskah</th>
                            <th class="text-nowrap">Jenis</th>
                            <th class="text-nowrap" style="min-width: 96px;">Jatuh Tempo</th>
                            <th class="text-nowrap">Status</th>
                            <th class="text-end pe-3 text-nowrap">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($attentionList as $wDoc)
                            @php
                                $wTypeGrp = \App\Services\ReportAnalyticsService::resolveTypeGroup($wDoc->doc_type);
                                $wTypeCls = match ($wTypeGrp) {
                                    'MoU' => 'm1-badge-mou',
                                    'MoA' => 'm1-badge-moa',
                                    default => 'm1-badge-ia',
                                };
                                $daysDiff = $wDoc->end_date ? (int) now()->startOfDay()->diffInDays($wDoc->end_date->copy()->startOfDay(), false) : null;
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    <div class="fw-bold text-dark" style="font-size: 0.8rem;">{{ $wDoc->partner_name }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 0.68rem;">{{ $wDoc->doc_number ?: $wDoc->doc_id }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $wTypeCls }}" style="font-size: 0.69rem;">{{ $wTypeGrp }}</span>
                                </td>
                                <td>
                                    <div class="text-dark fw-semibold" style="font-size: 0.77rem;">
                                        {{ $wDoc->end_date ? $wDoc->end_date->translatedFormat('d M Y') : '-' }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.68rem;">
                                        @if ($daysDiff !== null && $daysDiff >= 0)
                                            Sisa {{ $daysDiff }} hari
                                        @elseif ($daysDiff !== null)
                                            Lewat {{ abs($daysDiff) }} hari
                                        @else
                                            {{ $wDoc->validity ?: '-' }}
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    @if ($wDoc->status === 'WARNING')
                                        <span class="badge badge-soft-warning border border-warning-subtle" style="font-size: 0.69rem;">
                                            {{ $wDoc->warning_threshold ?: 'Segera Berakhir' }}
                                        </span>
                                    @else
                                        <span class="badge badge-soft-danger border border-danger-subtle" style="font-size: 0.69rem;">
                                            Kedaluwarsa
                                        </span>
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1 flex-nowrap">
                                        @if (in_array($activeRole, ['MASTER', 'ADMIN'], true) || ($activeRole === 'UNIT' && (!auth()->check() || $wDoc->belongsToUnitUser(auth()->user()))))
                                            <a href="{{ route('simkerma.index', ['menu' => 4, 'open_modal' => $wDoc->doc_id, 'intent' => 'renew', 'doc' => $wDoc->doc_id]) }}" class="btn btn-dark btn-sm py-0.5 px-2 fw-semibold text-nowrap d-inline-flex align-items-center gap-1" style="font-size: 0.69rem;" title="Inisiasi Adendum / Perpanjangan di Menu 04">
                                                <i class="bi bi-arrow-repeat"></i><span>Adendum</span>
                                            </a>
                                        @endif
                                        <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $wDoc->doc_id]) }}" class="btn btn-outline-secondary btn-sm py-0.5 px-1.5" style="font-size: 0.69rem;" title="Buka Detail Naskah di Menu 03" aria-label="Detail {{ $wDoc->doc_id }}">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="bi bi-check-circle-fill text-success fs-5 d-block mb-1"></i>
                                    Seluruh perjanjian berada dalam masa berlaku aman.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-footer bg-white py-2 px-3 border-top d-flex justify-content-between align-items-center small text-muted">
                <span style="font-size: 0.73rem;">Menampilkan {{ $attentionList->count() }} prioritas teratas dari {{ $attentionCount }} perjanjian perlu atensi</span>
                <a href="{{ route('simkerma.index', ['menu' => 6]) }}" class="text-primary fw-semibold text-decoration-none" style="font-size: 0.74rem;">
                    Pusat Evaluasi &amp; Pengingat (Menu 06) <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Panel Kanan: Linimasa Aktivitas & Jejak Audit Terbaru Sistem -->
    <div class="col-lg-5">
        <div class="card m1-panel-card shadow-sm h-100 mb-0">
            <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.84rem;">
                        <i class="bi bi-activity text-primary me-1"></i> Aktivitas &amp; Jejak Audit Terbaru
                    </h6>
                    <small class="text-muted" style="font-size: 0.72rem;">Rekam tindakan terakhir pada alur dokumen &amp; evaluasi</small>
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">Live Log</span>
            </div>

            <div class="card-body p-0">
                @forelse ($recentAudits as $audit)
                    @php
                        $aMeta = $resolveAuditMeta($audit->event);
                        $aDoc = $audit->document;
                    @endphp
                    <div class="m1-audit-item d-flex align-items-start gap-2.5">
                        <span class="m1-audit-dot mt-0.5" style="background-color: {{ $aMeta['bg'] }}; color: {{ $aMeta['color'] }};">
                            <i class="bi {{ $aMeta['icon'] }}"></i>
                        </span>
                        <div class="overflow-hidden flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="fw-bold text-dark text-truncate" style="font-size: 0.77rem;">{{ $aMeta['label'] }}</span>
                                <span class="text-muted flex-shrink-0" style="font-size: 0.67rem;">
                                    {{ $audit->created_at ? $audit->created_at->format('d M Y') : \Illuminate\Support\Str::limit((string) $audit->timestamp_wita, 10, '') }}
                                </span>
                            </div>
                            @if ($aDoc)
                                <div class="text-truncate mb-0.5" style="font-size: 0.72rem;">
                                    <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $aDoc->doc_id]) }}" class="fw-semibold text-primary text-decoration-none">
                                        {{ $aDoc->partner_name }}
                                    </a>
                                    <span class="text-muted font-monospace" style="font-size: 0.67rem;">&bull; {{ $aDoc->doc_id }}</span>
                                </div>
                            @endif
                            <div class="text-muted m1-clamp-2" style="font-size: 0.71rem;">
                                {{ $audit->notes ?: ('Oleh ' . ($audit->actor ?: 'Sistem')) }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-center text-muted small">
                        Belum ada riwayat aktivitas tercatat.
                    </div>
                @endforelse
            </div>

            <div class="card-footer bg-white py-2 px-3 border-top d-flex justify-content-between align-items-center small text-muted">
                <span style="font-size: 0.73rem;">{{ $recentAudits->count() }} aktivitas terbaru ditampilkan</span>
                <a href="{{ route('simkerma.index', ['menu' => 3, 'reset_filters' => 1]) }}" class="text-primary fw-semibold text-decoration-none" style="font-size: 0.74rem;">
                    Buka Repositori Dokumen <i class="bi bi-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('partial/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof ApexCharts === 'undefined') return;

    // 1. Grafik Donat Komposisi Naskah (MoU, MoA/PKS, IA) dengan klik ke Repositori Menu 3
    var docTypeEl = document.getElementById('m1ChartDocType');
    if (docTypeEl) {
        var typeUrls = [
            @json(route('simkerma.index', ['menu' => 3, 'filter_type' => 'MoU'])),
            @json(route('simkerma.index', ['menu' => 3, 'filter_type' => 'MoA'])),
            @json(route('simkerma.index', ['menu' => 3, 'filter_type' => 'IA']))
        ];
        var donutChart = new ApexCharts(docTypeEl, {
            chart: {
                type: 'donut',
                height: 225,
                fontFamily: 'inherit',
                events: {
                    dataPointSelection: function (event, chartContext, config) {
                        var idx = config.dataPointIndex;
                        if (typeUrls[idx]) window.location.href = typeUrls[idx];
                    }
                }
            },
            series: [{{ $mouDashCount }}, {{ $moaDashCount }}, {{ $iaDashCount }}],
            labels: ['MoU (Payung)', 'MoA / PKS', 'IA (Pelaksanaan)'],
            colors: ['#5156be', '#0d9488', '#7e22ce'],
            stroke: { width: 2, colors: ['#ffffff'] },
            dataLabels: {
                enabled: true,
                style: { fontSize: '11px', fontWeight: 600 },
                dropShadow: { enabled: false }
            },
            legend: {
                position: 'bottom',
                fontSize: '12px',
                markers: { width: 9, height: 9, radius: 9 }
            },
            plotOptions: {
                pie: {
                    donut: {
                        size: '64%',
                        labels: {
                            show: true,
                            name: { show: true, fontSize: '11px', color: '#64748b' },
                            value: { show: true, fontSize: '20px', fontWeight: 700, color: '#0f172a' },
                            total: {
                                show: true,
                                label: 'Total Naskah',
                                fontSize: '11px',
                                fontWeight: 600,
                                color: '#64748b',
                                formatter: function () { return '{{ $totalDocs }}'; }
                            }
                        }
                    }
                }
            },
            tooltip: {
                y: {
                    formatter: function (val) { return val + ' Dokumen (Klik untuk saring)'; }
                }
            }
        });
        donutChart.render();
    }

    // 2. Toggle Sektor Mitra vs Grafik Batang Unit Pengusul
    var unitRows = @json($unitsGroup);
    var unitChartRendered = false;
    var unitChartInstance = null;
    var toggleBtns = document.querySelectorAll('.m1-dist-toggle');
    var paneSector = document.getElementById('m1PaneSector');
    var paneUnit = document.getElementById('m1PaneUnit');
    var distTitle = document.getElementById('m1DistPanelTitle');
    var distSub = document.getElementById('m1DistPanelSub');

    function renderUnitBarChart() {
        var unitEl = document.getElementById('m1ChartUnits');
        if (!unitEl || !unitRows.length) return;

        var barCounts = unitRows.map(function (r) { return Number(r.count) || 0; });
        var barLabels = unitRows.map(function (r) { return r.short_unit; });
        var maxVal = Math.max.apply(null, [1].concat(barCounts));
        var tickAmt = Math.min(5, maxVal);
        var repoBaseUrl = @json(route('simkerma.index', ['menu' => 3]));

        var barOpts = {
            chart: {
                type: 'bar',
                height: 220,
                toolbar: { show: false },
                fontFamily: 'inherit',
                animations: { enabled: false },
                events: {
                    dataPointSelection: function (event, chartContext, config) {
                        var item = unitRows[config.dataPointIndex];
                        if (item && item.filter_key) {
                            window.location.href = repoBaseUrl + '&filter_unit=' + encodeURIComponent(item.filter_key);
                        }
                    }
                }
            },
            series: [{
                name: 'Dokumen Kerja Sama',
                data: barCounts
            }],
            xaxis: {
                categories: barLabels,
                min: 0,
                tickAmount: tickAmt,
                labels: {
                    formatter: function (v) { return String(Math.round(v)); }
                }
            },
            colors: ['#4f46e5'],
            plotOptions: {
                bar: {
                    horizontal: true,
                    borderRadius: 4,
                    barHeight: '58%'
                }
            },
            dataLabels: {
                enabled: true
            },
            tooltip: {
                y: {
                    formatter: function (val) { return val + ' Dokumen (Klik untuk saring di Menu 03)'; }
                }
            }
        };

        if (unitChartInstance) {
            unitChartInstance.updateOptions(barOpts, false, true);
        } else {
            unitChartInstance = new ApexCharts(unitEl, barOpts);
            unitChartInstance.render();
        }
        unitChartRendered = true;
    }

    toggleBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-pane');
            toggleBtns.forEach(function (b) {
                var active = b === btn;
                b.classList.toggle('active', active);
                b.classList.toggle('btn-dark', active);
                b.classList.toggle('btn-outline-secondary', !active);
            });
            if (mode === 'unit') {
                if (paneSector) paneSector.classList.add('d-none');
                if (paneUnit) paneUnit.classList.remove('d-none');
                if (distTitle) distTitle.textContent = 'Distribusi Fakultas & Unit Pengusul Kampus';
                if (distSub) distSub.textContent = 'Klik batang unit/prodi untuk menyaring di Repositori Menu 03';
                requestAnimationFrame(renderUnitBarChart);
            } else {
                if (paneUnit) paneUnit.classList.add('d-none');
                if (paneSector) paneSector.classList.remove('d-none');
                if (distTitle) distTitle.textContent = 'Sebaran Sektor Mitra Resmi';
                if (distSub) distSub.textContent = 'Seluruh {{ $totalPartners }} mitra terdaftar dari Master Data Menu 02';
            }
        });
    });
});
</script>
@endpush
