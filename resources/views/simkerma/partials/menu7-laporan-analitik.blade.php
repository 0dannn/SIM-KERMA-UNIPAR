@php
    $m7Filters = $menu7Dataset['filters'] ?? ['years' => [], 'units' => [], 'categories' => [], 'types' => ['MoU', 'MoA', 'IA'], 'current_year' => (int) date('Y'), 'accred_start_year' => (int) date('Y') - 2];
    $m7Summary = $menu7Dataset['summary'] ?? [];
    $m7User = auth()->user();
    $m7PrinterName = $m7User ? $m7User->name : 'Tim Biro Kerja Sama UNIPAR';
    $m7PrinterRole = \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole ?? 'ADMIN');
    $m7AccredLabel = $m7Filters['accred_start_year'] . '–' . $m7Filters['current_year'];
@endphp

@push('styles')
<link href="{{ asset('partial/libs/apexcharts/apexcharts.css') }}" rel="stylesheet" type="text/css" />
<style>
    /* Scope khusus Menu 7 (Laporan dan Analitik Eksekutif) */
    .m7-kpi-card {
        border: 1px solid #e5e7eb !important;
        border-radius: 10px !important;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .m7-kpi-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06) !important;
    }
    .m7-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 1.2rem;
    }
    .m7-filter-panel .form-label {
        font-size: 0.74rem !important;
        font-weight: 700 !important;
        color: #334155 !important;
        margin-bottom: 4px !important;
    }
    .m7-filter-panel .form-select-sm,
    .m7-filter-panel .form-control-sm {
        font-size: 0.78rem !important;
        min-height: 32px;
    }
    .m7-active-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background-color: #eef2ff;
        color: #3730a3;
        border: 1px solid #c7d2fe;
        border-radius: 999px;
        padding: 2px 9px;
        font-size: 0.72rem;
        font-weight: 600;
    }
    .m7-nav-tabs .nav-link {
        color: #475569;
        font-size: 0.81rem;
        padding: 10px 14px;
        border-top-left-radius: 6px;
        border-top-right-radius: 6px;
    }
    .m7-nav-tabs .nav-link.active {
        color: #373ca1;
        font-weight: 700;
        background-color: #ffffff;
        border-color: #dee2e6 #dee2e6 #ffffff;
    }
    .m7-report-table th {
        font-size: 0.74rem !important;
        padding: 9px 10px !important;
        white-space: nowrap;
    }
    .m7-report-table td {
        font-size: 0.78rem !important;
        padding: 9px 10px !important;
        vertical-align: top !important;
    }
    .m7-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.38;
    }
    .m7-print-kop {
        border-bottom: 3px double #1e293b;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }
    .m7-print-meta-box {
        background-color: #f8fafc;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 8px 12px;
        margin-bottom: 12px;
        font-size: 0.78rem;
    }

    @media print {
        @page {
            size: A4 landscape;
            margin: 10mm 12mm;
        }
        .page-title-box,
        #specDocAlert,
        .alert[data-auto-dismiss],
        .no-print,
        .d-print-none {
            display: none !important;
        }
        body,
        .main-content,
        .page-content,
        .container-fluid {
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        .card,
        .card-wireframe {
            border: none !important;
            box-shadow: none !important;
            margin-bottom: 6px !important;
        }
        .card-body {
            padding: 6px 0 !important;
        }
        .table-responsive {
            overflow: visible !important;
            border: none !important;
            margin-bottom: 0 !important;
        }
        .m7-report-table th,
        .m7-report-table td {
            border: 1px solid #94a3b8 !important;
            padding: 5px 6px !important;
            font-size: 0.72rem !important;
            color: #0f172a !important;
        }
        .m7-report-table thead th {
            background-color: #f1f5f9 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .m7-clamp-2,
        .text-truncate {
            display: block !important;
            -webkit-line-clamp: unset !important;
            white-space: normal !important;
            overflow: visible !important;
            max-width: none !important;
        }
        .badge {
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            border: 1px solid #cbd5e1 !important;
        }
        #menu7PrintFooter {
            page-break-inside: avoid;
            break-inside: avoid;
        }
        tr {
            page-break-inside: avoid;
            break-inside: avoid;
        }
    }
</style>
@endpush

<div id="menu7ReportRoot">
    <!-- KOP RESMI KHUSUS MODE CETAK / SIMPAN PDF (TERSEMBUNYI DI LAYAR, TAMPIL SAAT CETAK) -->
    <div id="menu7PrintHeader" class="d-none d-print-block">
        <div class="m7-print-kop d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset('images/logo-unipar.png') }}" alt="Logo Universitas Parna Raya" style="width: 62px; height: 62px; object-fit: contain;">
                <div>
                    <div class="fw-bold text-uppercase" style="font-size: 0.95rem; letter-spacing: 0.4px; color: #0f172a;">
                        Universitas Parna Raya (UNIPAR) Manado
                    </div>
                    <div class="fw-semibold text-uppercase" style="font-size: 0.82rem; color: #334155;">
                        Biro Kerja Sama &amp; Urusan Internasional (BKUI) &bull; Sistem Informasi SIM-KERMA
                    </div>
                    <div class="text-muted" style="font-size: 0.72rem;">
                        Jl. Sam Ratulangi 1 No. 2-3, Wenang Utara, Kota Manado, Sulawesi Utara 95111 &bull; Email: kerjasama@unipar.ac.id
                    </div>
                </div>
            </div>
            <div class="text-end">
                <div class="fw-bold text-uppercase text-dark" id="m7PrintDocTitle" style="font-size: 0.9rem;">
                    Laporan Rekapitulasi Dokumen Kerja Sama
                </div>
                <div class="text-muted" style="font-size: 0.72rem;" id="m7PrintTimestamp">
                    Dicetak: {{ now()->format('d M Y H:i') }} WITA
                </div>
                <div class="text-muted" style="font-size: 0.72rem;">
                    Pencetak: {{ $m7PrinterName }} ({{ $m7PrinterRole }})
                </div>
            </div>
        </div>

        <div class="m7-print-meta-box">
            <div class="d-flex flex-wrap justify-content-between gap-2">
                <div><strong>Kriteria Filter Aktif:</strong> <span id="m7PrintFilterSummary">Semua Tahun, Semua Unit, Semua Kategori Mitra, Semua Jenis, Semua Status</span></div>
                <div><strong>Ringkasan Data:</strong> <span id="m7PrintKpiSummary">-</span></div>
            </div>
        </div>
    </div>

    <!-- HEADER UTAMA & KONTROL EKSPOR / CETAK -->
    <div class="card card-wireframe shadow-sm border mb-3 d-print-none">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h6 class="mb-0 fw-bold text-uppercase text-dark">
                        <i class="bi bi-bar-chart-line-fill text-primary me-1"></i> Pusat Laporan &amp; Analitik Kemitraan UNIPAR
                    </h6>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 0.68rem;">
                        WF-07 &bull; LKPS BAN-PT &amp; IKU 6
                    </span>
                </div>
                <small class="text-muted">Konsolidasi Real-Time Mitra, Naskah Hukum, Realisasi Kegiatan, Luaran IKU 6, &amp; Skor Evaluasi Mutu</small>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="width: auto;">
                    <span class="input-group-text bg-light fw-semibold text-secondary" style="font-size: 0.74rem;">Pengesah PDF:</span>
                    @php $defSigM7 = $systemSettings['default_print_signatory'] ?? 'BOTH'; @endphp
                    <select id="m7SignatorySelect" class="form-select form-select-sm" style="max-width: 195px; font-size: 0.74rem;">
                        <option value="BOTH" {{ $defSigM7 === 'BOTH' ? 'selected' : '' }}>Kepala BKUI &amp; Rektor</option>
                        <option value="BKUI" {{ $defSigM7 === 'BKUI' ? 'selected' : '' }}>Kepala BKUI Saja</option>
                        <option value="REKTOR" {{ $defSigM7 === 'REKTOR' ? 'selected' : '' }}>Rektor UNIPAR</option>
                        <option value="UNIT" {{ $defSigM7 === 'UNIT' ? 'selected' : '' }}>Dekan / Ketua Unit</option>
                    </select>
                </div>

                <button type="button" class="btn btn-success btn-sm fw-semibold" id="btnExportExcelM7" title="Unduh berkas Excel terformat rapi sesuai tab &amp; filter aktif">
                    <i class="bi bi-file-earmark-excel-fill me-1"></i> Excel (.xls)
                </button>
                <button type="button" class="btn btn-outline-dark btn-sm fw-semibold" id="btnExportCSVM7" title="Unduh data mentah UTF-8 CSV sesuai tab &amp; filter aktif">
                    <i class="bi bi-filetype-csv me-1"></i> CSV (.csv)
                </button>
                <button type="button" class="btn btn-primary btn-sm fw-semibold shadow-sm" id="btnPrintReportM7" title="Cetak laporan resmi A4 Landscape atau Simpan ke PDF">
                    <i class="bi bi-printer-fill me-1"></i> Cetak / Simpan PDF
                </button>
            </div>
        </div>

        <!-- PANEL FILTER MULTI-DIMENSI LENGKAP (SESUAI WF-07 POIN 2 & PRESET AKREDITASI) -->
        <div class="card-body bg-light border-bottom py-3 m7-filter-panel">
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-4 col-xl-2">
                    <label for="reportFilterYear" class="form-label">Periode / Tahun:</label>
                    <select id="reportFilterYear" class="form-select form-select-sm">
                        <option value="ALL">Semua Tahun</option>
                        <option value="LAST_3Y">3 Tahun Akreditasi ({{ $m7AccredLabel }})</option>
                        @foreach ($m7Filters['years'] as $yr)
                            <option value="{{ $yr }}">Tahun {{ $yr }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="reportFilterUnit" class="form-label">Unit / Fakultas / Prodi:</label>
                    <select id="reportFilterUnit" class="form-select form-select-sm">
                        <option value="ALL">Semua Unit ({{ count($m7Filters['units']) }})</option>
                        @foreach ($m7Filters['units'] as $un)
                            <option value="{{ $un }}">{{ $un }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="reportFilterCategory" class="form-label">Kategori Mitra:</label>
                    <select id="reportFilterCategory" class="form-select form-select-sm">
                        <option value="ALL">Semua Kategori Mitra</option>
                        @foreach ($m7Filters['categories'] as $catOpt)
                            <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="reportFilterScope" class="form-label">Tingkat Cakupan:</label>
                    <select id="reportFilterScope" class="form-select form-select-sm">
                        <option value="ALL">Semua Tingkat</option>
                        <option value="Internasional">Internasional / Luar Negeri</option>
                        <option value="Dalam Negeri">Dalam Negeri (Nasional/Lokal)</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="reportFilterType" class="form-label">Jenis Naskah:</label>
                    <select id="reportFilterType" class="form-select form-select-sm">
                        <option value="ALL">Semua Jenis</option>
                        <option value="MoU">MoU (Nota Kesepahaman)</option>
                        <option value="MoA">MoA / PKS</option>
                        <option value="IA">IA (Implementation Arrangement)</option>
                    </select>
                </div>

                <div class="col-6 col-md-4 col-xl-2">
                    <label for="reportFilterStatus" class="form-label">Status Keaktifan:</label>
                    <select id="reportFilterStatus" class="form-select form-select-sm">
                        <option value="ALL">Semua Status</option>
                        <option value="ACTIVE_GROUP">Aktif Berlaku (Aktif / H-90 / Adendum)</option>
                        <option value="INACTIVE_GROUP">Tidak Aktif (Kedaluwarsa / Batal)</option>
                        <option value="PROCESS_GROUP">Tahap Pengajuan / Verifikasi</option>
                    </select>
                </div>
            </div>

            <div class="row g-2 align-items-center mt-2">
                <div class="col-md-6 col-xl-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="reportFilterSearch" class="form-control border-start-0" placeholder="Cari nama mitra, judul naskah, nomor dokumen, kegiatan, atau luaran...">
                    </div>
                </div>
                <div class="col-md-6 col-xl-7 d-flex flex-wrap align-items-center justify-content-md-between gap-2">
                    <div id="m7ActiveFilterPills" class="d-flex flex-wrap align-items-center gap-1 small">
                        <span class="text-muted" style="font-size: 0.74rem;"><i class="bi bi-funnel me-1"></i>Menampilkan seluruh data universitas</span>
                    </div>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <button type="button" id="btnToggleChartsM7" class="btn btn-outline-primary btn-sm py-1 px-2.5 fw-semibold" style="font-size: 0.74rem;">
                            <i class="bi bi-pie-chart me-1"></i> Sembunyikan Grafik
                        </button>
                        <button type="button" id="btnResetReportFilter" class="btn btn-outline-secondary btn-sm py-1 px-2.5 fw-semibold" style="font-size: 0.74rem;">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Filter
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 6 KARTU KPI EKSEKUTIF LIVE (TERSINKRONISASI PENUH DENGAN FILTER) -->
    <div class="row g-3 mb-3 row-cols-2 row-cols-md-3 row-cols-xl-6 d-print-none" id="m7KpiRow">
        <div class="col">
            <div class="card m7-kpi-card shadow-sm bg-white p-3 h-100 mb-0">
                <div class="d-flex align-items-start gap-2.5">
                    <div class="m7-kpi-icon" style="background-color: #eef2ff; color: #4338ca;">
                        <i class="bi bi-folder2-open"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-muted fw-medium" style="font-size: 0.72rem;">Total Naskah</div>
                        <h4 class="mb-0 fw-bold text-dark" id="kpiTotalDocs">{{ $m7Summary['total_docs'] ?? 0 }}</h4>
                        <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="kpiTypeSplit">MoU &bull; MoA &bull; IA</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card m7-kpi-card shadow-sm bg-white p-3 h-100 mb-0">
                <div class="d-flex align-items-start gap-2.5">
                    <div class="m7-kpi-icon" style="background-color: #dcfce7; color: #15803d;">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-muted fw-medium" style="font-size: 0.72rem;">Aktif vs Tdk Aktif</div>
                        <h4 class="mb-0 fw-bold text-dark" id="kpiActiveCount">{{ $m7Summary['active_docs'] ?? 0 }} <span class="fs-6 fw-normal text-muted">/ {{ $m7Summary['inactive_docs'] ?? 0 }}</span></h4>
                        <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="kpiStatusSplit">0 Proses Pengajuan</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card m7-kpi-card shadow-sm bg-white p-3 h-100 mb-0">
                <div class="d-flex align-items-start gap-2.5">
                    <div class="m7-kpi-icon" style="background-color: #ccfbf1; color: #0f766e;">
                        <i class="bi bi-activity"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-muted fw-medium" style="font-size: 0.72rem;">Utilisasi Aktif</div>
                        <h4 class="mb-0 fw-bold text-dark" id="kpiUtilizationPct">{{ $m7Summary['utilization_pct'] ?? 0 }}%</h4>
                        <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="kpiUtilizationSub">0 / 0 naskah aktif</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card m7-kpi-card shadow-sm bg-white p-3 h-100 mb-0">
                <div class="d-flex align-items-start gap-2.5">
                    <div class="m7-kpi-icon" style="background-color: #dbeafe; color: #1d4ed8;">
                        <i class="bi bi-check2-circle"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-muted fw-medium" style="font-size: 0.72rem;">Realisasi Kegiatan</div>
                        <h4 class="mb-0 fw-bold text-dark" id="kpiActRealization">{{ $m7Summary['done_acts'] ?? 0 }} <span class="fs-6 fw-normal text-muted">/ {{ $m7Summary['total_acts'] ?? 0 }}</span></h4>
                        <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="kpiActSub">0 berjalan di lapangan</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card m7-kpi-card shadow-sm bg-white p-3 h-100 mb-0">
                <div class="d-flex align-items-start gap-2.5">
                    <div class="m7-kpi-icon" style="background-color: #fef3c7; color: #b45309;">
                        <i class="bi bi-award-fill"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-muted fw-medium" style="font-size: 0.72rem;">Luaran Sahih</div>
                        <h4 class="mb-0 fw-bold text-dark" id="kpiOutputCount">{{ $m7Summary['verified_output_acts'] ?? 0 }}</h4>
                        <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="kpiOutputSub">{{ $m7Summary['evidence_files_count'] ?? 0 }} berkas bukti terarsip</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card m7-kpi-card shadow-sm bg-white p-3 h-100 mb-0">
                <div class="d-flex align-items-start gap-2.5">
                    <div class="m7-kpi-icon" style="background-color: #f3e8ff; color: #6b21a8;">
                        <i class="bi bi-star-half"></i>
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-muted fw-medium" style="font-size: 0.72rem;">Mutu Evaluasi</div>
                        <h4 class="mb-0 fw-bold text-dark" id="kpiEvalAvg">{{ $m7Summary['avg_eval_score'] !== null ? number_format($m7Summary['avg_eval_score'], 2) : '-' }}</h4>
                        <div class="text-muted text-truncate" style="font-size: 0.68rem;" id="kpiEvalSub">{{ $m7Summary['evaluated_docs_count'] ?? 0 }} naskah dinilai</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- PANEL GRAFIK ANALITIK INTERAKTIF (APEXCHARTS LOKAL OFFLINE, IKUT BERUBAH SESUAI FILTER) -->
    <div class="row g-3 mb-4 d-print-none" id="m7ChartsSection">
        <div class="col-lg-5">
            <div class="card card-wireframe shadow-sm border h-100 mb-0">
                <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.8rem;">Tren &amp; Komposisi Naskah per Tahun</h6>
                        <small class="text-muted" style="font-size: 0.7rem;">Perbandingan MoU, MoA/PKS, dan IA sesuai filter</small>
                    </div>
                    <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;" id="m7ChartTrendBadge">0 Naskah</span>
                </div>
                <div class="card-body p-2" style="overflow-x: auto; overflow-y: hidden;" id="m7ChartYearlyWrap">
                    <div id="m7ChartYearly" style="min-height: 235px;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card card-wireframe shadow-sm border h-100 mb-0">
                <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.8rem;">Status Keaktifan</h6>
                        <small class="text-muted" style="font-size: 0.7rem;" id="m7ScopeMixLabel">Intl: 0 &bull; DN: 0</small>
                    </div>
                </div>
                <div class="card-body p-2">
                    <div id="m7ChartStatus" style="min-height: 235px;"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-wireframe shadow-sm border h-100 mb-0">
                <div class="card-header bg-white py-2.5 px-3 border-bottom d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.8rem;" id="m7ChartBarTitle">Distribusi Unit Pengusul</h6>
                        <small class="text-muted" style="font-size: 0.7rem;" id="m7ChartBarSub">Jumlah naskah per unit/prodi terfilter</small>
                    </div>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Ganti dimensi grafik batang">
                        <button type="button" class="btn btn-dark py-0 px-2 m7-bar-mode active" data-mode="unit" style="font-size: 0.68rem;">Unit</button>
                        <button type="button" class="btn btn-outline-secondary py-0 px-2 m7-bar-mode" data-mode="iku6" style="font-size: 0.68rem;">IKU 6</button>
                    </div>
                </div>
                <div class="card-body p-2">
                    <div id="m7ChartDimension" style="min-height: 235px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3 SUB-TAB MODE LAPORAN RESMI (DOKUMEN, KEGIATAN/LKPS, REKAPITULASI AGREGAT) -->
    <div class="card card-wireframe shadow-sm border mb-4">
        <div class="bg-light border-bottom px-3 pt-2 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 d-print-none">
            <ul class="nav nav-tabs border-bottom-0 m7-nav-tabs" id="menu7ReportTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="m7-tab-docs-btn" data-bs-toggle="tab" data-bs-target="#m7-tab-docs-pane" type="button" role="tab" data-tab-key="docs">
                        <i class="bi bi-file-earmark-text me-1"></i> Rekapitulasi Dokumen
                        <span class="badge bg-primary text-white ms-1" id="tabBadgeDocs">0</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="m7-tab-acts-btn" data-bs-toggle="tab" data-bs-target="#m7-tab-acts-pane" type="button" role="tab" data-tab-key="activities">
                        <i class="bi bi-journal-check me-1"></i> Realisasi Kegiatan &amp; Luaran (LKPS / IKU 6)
                        <span class="badge bg-secondary text-white ms-1" id="tabBadgeActs">0</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="m7-tab-summary-btn" data-bs-toggle="tab" data-bs-target="#m7-tab-summary-pane" type="button" role="tab" data-tab-key="summary">
                        <i class="bi bi-grid-3x3-gap me-1"></i> Rekapitulasi Unit &amp; Kategori Mitra
                        <span class="badge bg-dark text-white ms-1" id="tabBadgeUnits">0</span>
                    </button>
                </li>
            </ul>

            <div class="pb-2 pb-md-0 text-muted small" style="font-size: 0.73rem;">
                <i class="bi bi-info-circle me-1 text-primary"></i>Ekspor &amp; Cetak otomatis mengikuti tab dan filter aktif
            </div>
        </div>

        <div class="tab-content" id="menu7ReportTabsContent">
            <!-- SUB-TAB 1: REKAPITULASI DOKUMEN KERJA SAMA -->
            <div class="tab-pane fade show active" id="m7-tab-docs-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table table-wireframe table-hover align-middle mb-0 m7-report-table" id="m7DocsTable">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 38px;">No</th>
                                <th>Tahun &amp; Masa Berlaku</th>
                                <th style="min-width: 195px;">Mitra, Kategori &amp; Tingkat</th>
                                <th style="min-width: 160px;">Jenis &amp; Nomor Naskah</th>
                                <th>Unit Pengusul</th>
                                <th>Realisasi &amp; Luaran</th>
                                <th>Evaluasi Menu 06</th>
                                <th>Status Keaktifan</th>
                                <th class="text-center d-print-none">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="m7DocsTbody"></tbody>
                    </table>
                </div>
            </div>

            <!-- SUB-TAB 2: LAPORAN RENCANA, REALISASI KEGIATAN & LUARAN (FORMAT LKPS BAN-PT / IKU 6) -->
            <div class="tab-pane fade" id="m7-tab-acts-pane" role="tabpanel">
                <div class="px-3 py-2 bg-light border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 small d-print-none">
                    <span class="text-secondary" style="font-size: 0.74rem;">
                        <i class="bi bi-mortarboard text-primary me-1"></i>
                        <strong>Format Borang LKPS Tabel 1 &amp; IKU 6:</strong> Menampilkan seluruh agenda kegiatan secara penuh (tidak terpotong per dokumen) beserta bentuk IKU 6, sasaran, dan bukti sahih.
                    </span>
                    <a href="{{ route('simkerma.index', ['menu' => 5]) }}" class="text-decoration-none fw-semibold" style="font-size: 0.74rem;">
                        Kelola Pelaksanaan di Menu 05 &rarr;
                    </a>
                </div>
                <div class="table-responsive">
                    <table class="table table-wireframe table-hover align-middle mb-0 m7-report-table" id="m7ActsTable">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 38px;">No</th>
                                <th>Tahun</th>
                                <th style="min-width: 170px;">Lembaga Mitra &amp; Tingkat</th>
                                <th style="min-width: 155px;">Payung Naskah &amp; PJ</th>
                                <th style="min-width: 190px;">Judul &amp; Bentuk Kegiatan (IKU 6)</th>
                                <th>Target, Realisasi &amp; Sasaran</th>
                                <th>Waktu &amp; Status</th>
                                <th style="min-width: 185px;">Luaran &amp; Bukti Sahih</th>
                                <th class="text-center d-print-none">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="m7ActsTbody"></tbody>
                    </table>
                </div>
            </div>

            <!-- SUB-TAB 3: MATRIKS REKAPITULASI AGREGAT PER UNIT & KATEGORI MITRA -->
            <div class="tab-pane fade" id="m7-tab-summary-pane" role="tabpanel">
                <div class="p-3">
                    <h6 class="fw-bold text-uppercase text-dark mb-2" style="font-size: 0.82rem;">
                        <i class="bi bi-building-check text-primary me-1"></i> A. Rekapitulasi Kerja Sama per Unit / Fakultas / Program Studi
                    </h6>
                    <div class="table-responsive border rounded mb-4">
                        <table class="table table-wireframe table-hover align-middle mb-0 m7-report-table" id="m7UnitMatrixTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 38px;">No</th>
                                    <th>Unit / Fakultas / Prodi</th>
                                    <th class="text-center">MoU</th>
                                    <th class="text-center">MoA</th>
                                    <th class="text-center">IA</th>
                                    <th class="text-center">Total</th>
                                    <th class="text-center">Aktif</th>
                                    <th class="text-center">Tdk Aktif</th>
                                    <th class="text-center">Agenda (Selesai/Total)</th>
                                    <th class="text-center">Luaran Sahih</th>
                                    <th class="text-center">Utilisasi Aktif</th>
                                    <th class="text-center">Skor Evaluasi</th>
                                </tr>
                            </thead>
                            <tbody id="m7UnitMatrixTbody"></tbody>
                        </table>
                    </div>

                    <h6 class="fw-bold text-uppercase text-dark mb-2" style="font-size: 0.82rem;">
                        <i class="bi bi-diagram-3 text-success me-1"></i> B. Rekapitulasi Kerja Sama per Kategori Sektor Mitra &amp; Cakupan
                    </h6>
                    <div class="table-responsive border rounded">
                        <table class="table table-wireframe table-hover align-middle mb-0 m7-report-table" id="m7CatMatrixTable">
                            <thead>
                                <tr>
                                    <th class="text-center" style="width: 38px;">No</th>
                                    <th>Kategori Sektor Mitra</th>
                                    <th class="text-center">Dalam Negeri</th>
                                    <th class="text-center">Internasional</th>
                                    <th class="text-center">Total Naskah</th>
                                    <th class="text-center">Aktif Berlaku</th>
                                    <th class="text-center">Tidak Aktif</th>
                                    <th class="text-center">Total Agenda</th>
                                    <th class="text-center">Luaran Sahih</th>
                                </tr>
                            </thead>
                            <tbody id="m7CatMatrixTbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- BLOK PENGESAHAN RESMI KHUSUS MODE CETAK / SIMPAN PDF -->
    <div id="menu7PrintFooter" class="d-none d-print-block mt-4 pt-2">
        <div class="row justify-content-between align-items-start" id="m7PrintSignatureGrid" style="font-size: 0.78rem; color: #0f172a;"></div>
    </div>

    <!-- MODAL GALERI BACA-SAJA BUKTI SAHIH KEGIATAN (MENU 7) -->
    <div class="modal fade d-print-none" id="modalMenu7EvidenceGallery" tabindex="-1" aria-labelledby="modalMenu7EvidenceGalleryLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-dark text-white py-3">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <i class="bi bi-folder2-open text-warning fs-5 flex-shrink-0"></i>
                        <div class="min-w-0">
                            <h6 class="modal-title text-white fw-bold mb-0 text-truncate" id="modalMenu7EvidenceGalleryLabel">Arsip Bukti Sahih Kegiatan</h6>
                            <div class="small text-white-50 text-truncate" id="m7EvGalleryContext" style="font-size: 0.74rem;">Memuat informasi kegiatan...</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div class="d-flex flex-wrap align-items-center gap-1" id="m7EvGalleryFilterBar">
                            <button type="button" class="partner-sector-chip active" data-m7-ev-cat="ALL">Semua (<span id="m7EvCntALL">0</span>)</button>
                            <button type="button" class="partner-sector-chip" data-m7-ev-cat="LAPORAN">Laporan (<span id="m7EvCntLAPORAN">0</span>)</button>
                            <button type="button" class="partner-sector-chip" data-m7-ev-cat="FOTO">Foto (<span id="m7EvCntFOTO">0</span>)</button>
                            <button type="button" class="partner-sector-chip" data-m7-ev-cat="SERTIFIKAT">Sertifikat (<span id="m7EvCntSERTIFIKAT">0</span>)</button>
                            <button type="button" class="partner-sector-chip" data-m7-ev-cat="PUBLIKASI">Publikasi (<span id="m7EvCntPUBLIKASI">0</span>)</button>
                            <button type="button" class="partner-sector-chip" data-m7-ev-cat="LAINNYA">Lainnya (<span id="m7EvCntLAINNYA">0</span>)</button>
                        </div>
                        <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 0.72rem;" id="m7EvGalleryTotalBadge">0 Berkas</span>
                    </div>
                    <div id="m7EvGalleryItemsWrap" class="d-flex flex-column gap-2"></div>
                </div>
                <div class="modal-footer bg-light py-2 px-4 border-top justify-content-between">
                    <a href="{{ route('simkerma.index', ['menu' => 5]) }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-pencil-square me-1"></i>Kelola Berkas di Menu 05
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('partial/libs/apexcharts/apexcharts.min.js') }}"></script>
<script>
window.__MENU7_DATASET = @json($menu7Dataset);

document.addEventListener('DOMContentLoaded', function() {
    const rawDataset = window.__MENU7_DATASET || { docs: [], activities: [], filters: {} };
    const allDocs = Array.isArray(rawDataset.docs) ? rawDataset.docs : [];
    const allActs = Array.isArray(rawDataset.activities) ? rawDataset.activities : [];
    const metaFilters = rawDataset.filters || {};
    const currentYear = Number(metaFilters.current_year || new Date().getFullYear());
    const accredStartYear = Number(metaFilters.accred_start_year || (currentYear - 2));

    // DOM Referensi Filter & Kontrol
    const elYear = document.getElementById('reportFilterYear');
    const elUnit = document.getElementById('reportFilterUnit');
    const elCat = document.getElementById('reportFilterCategory');
    const elScope = document.getElementById('reportFilterScope');
    const elType = document.getElementById('reportFilterType');
    const elStatus = document.getElementById('reportFilterStatus');
    const elSearch = document.getElementById('reportFilterSearch');
    const elReset = document.getElementById('btnResetReportFilter');
    const elPills = document.getElementById('m7ActiveFilterPills');
    const elSignatory = document.getElementById('m7SignatorySelect');
    const elChartsSec = document.getElementById('m7ChartsSection');
    const elToggleCharts = document.getElementById('btnToggleChartsM7');

    // State Terkini Menu 7 (Single Source of Truth)
    const state = {
        activeTab: 'docs',
        barMode: 'unit',
        chartsVisible: true,
        filteredDocs: [],
        filteredActs: [],
        unitMatrix: [],
        catMatrix: [],
        kpis: {}
    };

    const charts = { yearly: null, status: null, dimension: null };

    function escapeHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function csvCell(val) {
        const clean = String(val === null || val === undefined ? '' : val)
            .replace(/\r?\n|\r/g, ' ')
            .trim()
            .replace(/"/g, '""');
        return '"' + clean + '"';
    }

    function getStatusBadgeHtml(doc) {
        const map = {
            'ACTIVE': 'bg-success-subtle text-success border border-success-subtle',
            'WARNING': 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'ADDENDUM': 'bg-primary-subtle text-primary border border-primary-subtle',
            'EXPIRED': 'bg-danger-subtle text-danger border border-danger-subtle',
            'CANCELLED': 'bg-dark text-white',
            'PROCESS': 'bg-info-subtle text-info-emphasis border border-info-subtle'
        };
        const cls = map[doc.status_sub_key] || 'bg-light text-dark border';
        let html = '<span class="badge ' + cls + '">' + escapeHtml(doc.status_detail) + '</span>';
        if (doc.addendum_label && !doc.is_addendum_cycle) {
            html += '<div class="mt-1"><span class="badge bg-light text-secondary border" style="font-size: 0.66rem;">' + escapeHtml(doc.addendum_label) + '</span></div>';
        }
        return html;
    }

    function getTypeBadgeHtml(typeGroup, rawType) {
        if (typeGroup === 'MoU') return '<span class="badge badge-doc-mou">MoU</span>';
        if (typeGroup === 'MoA') return '<span class="badge badge-doc-moa">MoA / PKS</span>';
        if (typeGroup === 'IA') return '<span class="badge badge-doc-ia">IA</span>';
        return '<span class="badge bg-light text-dark border">' + escapeHtml(rawType || '-') + '</span>';
    }

    function getActStatusBadgeHtml(execStatus, label, isOverdue) {
        const map = {
            'SEDANG_BERJALAN': 'bg-success-subtle text-success border border-success-subtle',
            'SELESAI': 'bg-primary-subtle text-primary border border-primary-subtle',
            'BELUM_DIMULAI': 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'TERTUNDA': 'bg-danger-subtle text-danger border border-danger-subtle',
            'TERKENDALA': 'bg-danger-subtle text-danger border border-danger-subtle'
        };
        const cls = map[execStatus] || 'bg-secondary-subtle text-secondary border';
        let out = '<span class="badge ' + cls + '">' + escapeHtml(label || execStatus) + '</span>';
        if (isOverdue) {
            out += '<div class="mt-1"><span class="badge bg-danger text-white" style="font-size: 0.64rem;">Lewat Jadwal</span></div>';
        }
        return out;
    }

    function getGradeBadgeClass(score) {
        if (score >= 4.2) return 'bg-success-subtle text-success border border-success-subtle';
        if (score >= 3.4) return 'bg-primary-subtle text-primary border border-primary-subtle';
        if (score >= 2.6) return 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
        if (score >= 1.8) return 'bg-danger-subtle text-danger border border-danger-subtle';
        return 'bg-dark text-white';
    }

    function resolveGradeLabel(avg) {
        if (avg >= 4.2) return 'Sangat Baik';
        if (avg >= 3.4) return 'Baik';
        if (avg >= 2.6) return 'Cukup';
        if (avg >= 1.8) return 'Kurang';
        return 'Sangat Kurang';
    }

    function readActiveFilters() {
        return {
            year: elYear ? elYear.value : 'ALL',
            unit: elUnit ? elUnit.value : 'ALL',
            category: elCat ? elCat.value : 'ALL',
            scope: elScope ? elScope.value : 'ALL',
            type: elType ? elType.value : 'ALL',
            status: elStatus ? elStatus.value : 'ALL',
            q: elSearch ? elSearch.value.trim().toLowerCase() : ''
        };
    }

    function matchesYearRule(yearVal, endYearVal, altYearVal, selectedYear) {
        if (selectedYear === 'ALL') return true;
        if (selectedYear === 'LAST_3Y') {
            const yMain = Number(yearVal || 0);
            const yEnd = endYearVal ? Number(endYearVal) : null;
            const yAlt = altYearVal ? Number(altYearVal) : null;
            const inMainRange = yMain >= accredStartYear && yMain <= currentYear;
            const inAltRange = yAlt !== null && yAlt >= accredStartYear && yAlt <= currentYear;
            const spansWindow = yMain <= currentYear && yEnd !== null && yEnd >= accredStartYear;
            return inMainRange || inAltRange || spansWindow;
        }
        const target = Number(selectedYear);
        return Number(yearVal) === target || (altYearVal !== null && Number(altYearVal) === target);
    }

    function filterData() {
        const f = readActiveFilters();

        state.filteredDocs = allDocs.filter(function(d) {
            if (!matchesYearRule(d.year, d.end_year, null, f.year)) return false;
            if (f.unit !== 'ALL' && d.unit !== f.unit) return false;
            if (f.category !== 'ALL' && d.category_group !== f.category) return false;
            if (f.scope !== 'ALL' && d.scope_tier !== f.scope) return false;
            if (f.type !== 'ALL' && d.type_group !== f.type) return false;
            if (f.status !== 'ALL' && d.status_group !== f.status) return false;
            if (f.q !== '' && String(d.search_blob || '').indexOf(f.q) === -1) return false;
            return true;
        });

        state.filteredActs = allActs.filter(function(a) {
            if (!matchesYearRule(a.year, a.end_year, a.act_year, f.year)) return false;
            if (f.unit !== 'ALL' && a.doc_unit !== f.unit && a.pic_unit !== f.unit) return false;
            if (f.category !== 'ALL' && a.category_group !== f.category) return false;
            if (f.scope !== 'ALL' && a.scope_tier !== f.scope) return false;
            if (f.type !== 'ALL' && a.type_group !== f.type) return false;
            if (f.status !== 'ALL' && a.status_group !== f.status) return false;
            if (f.q !== '' && String(a.search_blob || '').indexOf(f.q) === -1) return false;
            return true;
        });

        computeKpisAndMatrices();
        renderFilterPills(f);
        renderKpiCards();
        renderAllTables();
        renderAllCharts();
        updatePrintMetadata(f);
    }

    function computeKpisAndMatrices() {
        const docs = state.filteredDocs;
        const acts = state.filteredActs;

        let activeDocs = 0, inactiveDocs = 0, processDocs = 0, activeWithActs = 0;
        let mouCnt = 0, moaCnt = 0, iaCnt = 0;
        let intlDocs = 0, dnDocs = 0;
        let evalSum = 0, evalCnt = 0;

        const unitMap = {};
        const catMap = {};

        docs.forEach(function(d) {
            if (d.type_group === 'MoU') mouCnt++;
            else if (d.type_group === 'MoA') moaCnt++;
            else if (d.type_group === 'IA') iaCnt++;

            if (d.scope_tier === 'Internasional') intlDocs++;
            else dnDocs++;

            if (d.status_group === 'ACTIVE_GROUP') {
                activeDocs++;
                if (d.has_activity) activeWithActs++;
            } else if (d.status_group === 'INACTIVE_GROUP') {
                inactiveDocs++;
            } else {
                processDocs++;
            }

            if (d.eval_score !== null && d.eval_score !== undefined) {
                evalSum += Number(d.eval_score);
                evalCnt++;
            }

            // Matriks Unit
            if (!unitMap[d.unit]) {
                unitMap[d.unit] = {
                    unit: d.unit, mou: 0, moa: 0, ia: 0, total: 0,
                    active: 0, inactive: 0, process: 0, activeWithAct: 0,
                    actTotal: 0, actDone: 0, outputs: 0, evalSum: 0, evalCnt: 0
                };
            }
            const u = unitMap[d.unit];
            u.total++;
            if (d.type_group === 'MoU') u.mou++;
            else if (d.type_group === 'MoA') u.moa++;
            else if (d.type_group === 'IA') u.ia++;

            if (d.status_group === 'ACTIVE_GROUP') {
                u.active++;
                if (d.has_activity) u.activeWithAct++;
            } else if (d.status_group === 'INACTIVE_GROUP') {
                u.inactive++;
            } else {
                u.process++;
            }
            u.actTotal += Number(d.act_total || 0);
            u.actDone += Number(d.act_done || 0);
            u.outputs += Number(d.act_output_count || 0);
            if (d.eval_score !== null && d.eval_score !== undefined) {
                u.evalSum += Number(d.eval_score);
                u.evalCnt++;
            }

            // Matriks Kategori Mitra
            if (!catMap[d.category_group]) {
                catMap[d.category_group] = {
                    category: d.category_group, dn: 0, intl: 0, total: 0,
                    active: 0, inactive: 0, actTotal: 0, outputs: 0
                };
            }
            const c = catMap[d.category_group];
            c.total++;
            if (d.scope_tier === 'Internasional') c.intl++;
            else c.dn++;
            if (d.status_group === 'ACTIVE_GROUP') c.active++;
            else if (d.status_group === 'INACTIVE_GROUP') c.inactive++;
            c.actTotal += Number(d.act_total || 0);
            c.outputs += Number(d.act_output_count || 0);
        });

        let doneActs = 0, runningActs = 0, verifiedOutputs = 0, evidenceFiles = 0;
        acts.forEach(function(a) {
            if (a.execution_status === 'SELESAI') doneActs++;
            else if (a.execution_status === 'SEDANG_BERJALAN') runningActs++;
            if (a.has_verified_output) verifiedOutputs++;
            evidenceFiles += Number(a.evidence_count || ((a.has_evidence || a.has_photo) ? 1 : 0));
        });

        const totalDocs = docs.length;
        const utilPct = activeDocs > 0 ? Math.round((activeWithActs / activeDocs) * 1000) / 10 : 0;
        const avgEval = evalCnt > 0 ? (evalSum / evalCnt) : null;

        state.kpis = {
            totalDocs, mouCnt, moaCnt, iaCnt, intlDocs, dnDocs,
            activeDocs, inactiveDocs, processDocs, activeWithActs, utilPct,
            totalActs: acts.length, doneActs, runningActs, verifiedOutputs, evidenceFiles,
            avgEval, evalCnt
        };

        state.unitMatrix = Object.values(unitMap).sort(function(a, b) {
            return b.total - a.total || b.actTotal - a.actTotal || a.unit.localeCompare(b.unit);
        });
        state.catMatrix = Object.values(catMap).sort(function(a, b) {
            return b.total - a.total || a.category.localeCompare(b.category);
        });
    }

    function renderFilterPills(f) {
        if (!elPills) return;
        const pills = [];
        if (f.year === 'LAST_3Y') pills.push('Periode: 3 Thn Akreditasi (' + accredStartYear + '–' + currentYear + ')');
        else if (f.year !== 'ALL') pills.push('Tahun: ' + f.year);
        if (f.unit !== 'ALL') pills.push('Unit: ' + f.unit);
        if (f.category !== 'ALL') pills.push('Kategori: ' + f.category);
        if (f.scope !== 'ALL') pills.push('Tingkat: ' + f.scope);
        if (f.type !== 'ALL') pills.push('Jenis: ' + f.type);
        if (f.status !== 'ALL') {
            const stMap = {
                'ACTIVE_GROUP': 'Aktif Berlaku',
                'INACTIVE_GROUP': 'Tidak Aktif',
                'PROCESS_GROUP': 'Tahap Verifikasi/Draf'
            };
            pills.push('Status: ' + (stMap[f.status] || f.status));
        }
        if (f.q !== '') pills.push('Cari: "' + f.q + '"');

        if (pills.length === 0) {
            elPills.innerHTML = '<span class="text-muted" style="font-size: 0.74rem;"><i class="bi bi-funnel me-1"></i>Menampilkan seluruh data universitas (<strong>' + state.filteredDocs.length + ' Dokumen</strong> &bull; <strong>' + state.filteredActs.length + ' Agenda</strong>)</span>';
        } else {
            elPills.innerHTML = pills.map(function(p) {
                return '<span class="m7-active-pill">' + escapeHtml(p) + '</span>';
            }).join('') + ' <span class="text-muted ms-1" style="font-size: 0.72rem;">(' + state.filteredDocs.length + ' Dok &bull; ' + state.filteredActs.length + ' Keg)</span>';
        }
    }

    function renderKpiCards() {
        const k = state.kpis;
        document.getElementById('kpiTotalDocs').textContent = k.totalDocs;
        document.getElementById('kpiTypeSplit').textContent = k.mouCnt + ' MoU • ' + k.moaCnt + ' MoA • ' + k.iaCnt + ' IA';

        document.getElementById('kpiActiveCount').innerHTML = k.activeDocs + ' <span class="fs-6 fw-normal text-muted">/ ' + k.inactiveDocs + '</span>';
        document.getElementById('kpiStatusSplit').textContent = k.processDocs + ' draf/verifikasi (100% total)';

        document.getElementById('kpiUtilizationPct').textContent = k.utilPct + '%';
        document.getElementById('kpiUtilizationSub').textContent = k.activeWithActs + ' dari ' + k.activeDocs + ' naskah aktif';

        document.getElementById('kpiActRealization').innerHTML = k.doneActs + ' <span class="fs-6 fw-normal text-muted">/ ' + k.totalActs + '</span>';
        document.getElementById('kpiActSub').textContent = k.runningActs + ' berjalan di lapangan';

        document.getElementById('kpiOutputCount').textContent = k.verifiedOutputs;
        document.getElementById('kpiOutputSub').textContent = k.evidenceFiles + ' berkas bukti terarsip';

        document.getElementById('kpiEvalAvg').textContent = k.avgEval !== null ? k.avgEval.toFixed(2) : '-';
        document.getElementById('kpiEvalSub').textContent = k.evalCnt > 0 ? (resolveGradeLabel(k.avgEval) + ' (' + k.evalCnt + ' naskah)') : 'Belum ada evaluasi Menu 06';

        document.getElementById('tabBadgeDocs').textContent = k.totalDocs;
        document.getElementById('tabBadgeActs').textContent = k.totalActs;
        document.getElementById('tabBadgeUnits').textContent = state.unitMatrix.length;
        document.getElementById('m7ChartTrendBadge').textContent = k.totalDocs + ' Naskah';
        document.getElementById('m7ScopeMixLabel').textContent = 'Intl: ' + k.intlDocs + ' • DN: ' + k.dnDocs;
    }

    function renderAllTables() {
        // 1. Sub-Tab 1: Dokumen
        const docsTbody = document.getElementById('m7DocsTbody');
        if (docsTbody) {
            if (state.filteredDocs.length === 0) {
                docsTbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><i class="bi bi-funnel-fill d-block fs-4 mb-1 text-secondary"></i>Tidak ada dokumen kerja sama yang cocok dengan kriteria filter saat ini. <button type="button" class="btn btn-link btn-sm p-0 ms-1 fw-semibold" onclick="document.getElementById(\'btnResetReportFilter\').click()">Reset Filter</button></td></tr>';
            } else {
                docsTbody.innerHTML = state.filteredDocs.map(function(d, idx) {
                    const scopeBadge = d.scope_tier === 'Internasional'
                        ? '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.65rem;">Internasional</span>'
                        : '<span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">Dalam Negeri</span>';

                    const realHtml = d.act_total > 0
                        ? '<div><span class="badge bg-primary-subtle text-primary border border-primary-subtle">' + d.act_done + ' / ' + d.act_total + ' Selesai</span>'
                            + (d.act_running > 0 ? ' <span class="badge bg-success-subtle text-success border border-success-subtle">' + d.act_running + ' Berjalan</span>' : '') + '</div>'
                            + (d.outputs_summary ? '<div class="text-muted m7-clamp-2 mt-1" style="font-size: 0.72rem;" title="' + escapeHtml(d.outputs_summary) + '"><strong>Luaran:</strong> ' + escapeHtml(d.outputs_summary) + '</div>' : '')
                        : '<span class="text-muted fst-italic" style="font-size: 0.72rem;">Belum ada kegiatan</span>';

                    const evalHtml = d.eval_score !== null
                        ? '<span class="badge ' + getGradeBadgeClass(d.eval_score) + '">' + Number(d.eval_score).toFixed(2) + ' / 5 (' + escapeHtml(d.eval_grade) + ')</span>'
                            + '<div class="text-muted mt-1" style="font-size: 0.68rem;">' + escapeHtml(d.eval_recommendation || '') + '</div>'
                        : '<a href="' + escapeHtml(d.menu6_url) + '" class="text-muted text-decoration-none fst-italic" style="font-size: 0.72rem;">Belum dinilai &rarr;</a>';

                    return '<tr>'
                        + '<td class="text-center fw-semibold text-muted">' + (idx + 1) + '</td>'
                        + '<td class="text-nowrap">'
                            + '<span class="badge bg-light text-dark border fw-bold">' + escapeHtml(d.year) + '</span>'
                            + '<div class="text-muted mt-1" style="font-size: 0.69rem;">Mulai: ' + escapeHtml(d.start_date_text) + '</div>'
                            + '<div class="text-muted" style="font-size: 0.69rem;">Akhir: ' + escapeHtml(d.end_date_text) + '</div>'
                        + '</td>'
                        + '<td>'
                            + '<div class="fw-bold text-dark">' + escapeHtml(d.partner_name) + '</div>'
                            + '<div class="d-flex flex-wrap align-items-center gap-1 mt-1">'
                                + '<span class="text-muted" style="font-size: 0.7rem;">' + escapeHtml(d.category_group) + '</span>'
                                + scopeBadge
                            + '</div>'
                        + '</td>'
                        + '<td>'
                            + getTypeBadgeHtml(d.type_group, d.doc_type)
                            + '<div class="font-monospace text-dark fw-semibold mt-1" style="font-size: 0.73rem;">' + escapeHtml(d.doc_number) + '</div>'
                            + '<div class="text-muted m7-clamp-2" style="font-size: 0.69rem;">' + escapeHtml(d.title) + '</div>'
                        + '</td>'
                        + '<td>' + escapeHtml(d.unit) + '</td>'
                        + '<td>' + realHtml + '</td>'
                        + '<td>' + evalHtml + '</td>'
                        + '<td>' + getStatusBadgeHtml(d) + '</td>'
                        + '<td class="text-center text-nowrap d-print-none">'
                            + '<a href="' + escapeHtml(d.detail_url) + '" class="btn btn-outline-primary btn-sm py-0 px-2" title="Buka Detail Dokumen di Menu 03"><i class="bi bi-eye"></i></a> '
                            + '<a href="' + escapeHtml(d.menu5_url) + '" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Catat / Lihat Kegiatan Menu 05"><i class="bi bi-calendar-plus"></i></a>'
                        + '</td>'
                    + '</tr>';
                }).join('');
            }
        }

        // 2. Sub-Tab 2: Kegiatan & Luaran (Format LKPS / IKU 6)
        const actsTbody = document.getElementById('m7ActsTbody');
        if (actsTbody) {
            if (state.filteredActs.length === 0) {
                actsTbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted"><i class="bi bi-calendar-x d-block fs-4 mb-1 text-secondary"></i>Tidak ada catatan pelaksanaan kegiatan yang sesuai filter saat ini. <button type="button" class="btn btn-link btn-sm p-0 ms-1 fw-semibold" onclick="document.getElementById(\'btnResetReportFilter\').click()">Reset Filter</button></td></tr>';
            } else {
                actsTbody.innerHTML = state.filteredActs.map(function(a, idx) {
                    const scopeBadge = a.scope_tier === 'Internasional'
                        ? '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.65rem;">Internasional</span>'
                        : '<span class="badge bg-light text-secondary border" style="font-size: 0.65rem;">Dalam Negeri</span>';

                    const evList = Array.isArray(a.evidences) ? a.evidences : [];
                    const evCount = Number(a.evidence_count || evList.length || 0);
                    let evLinks = '<span class="badge bg-light text-muted border mt-1">' + escapeHtml(a.evidence_summary || 'Belum Diunggah') + '</span>';
                    if (evCount > 0) {
                        const firstEv = evList[0];
                        const shortCat = {
                            LAPORAN: 'Laporan',
                            FOTO: 'Foto',
                            SERTIFIKAT: 'Sertifikat',
                            PUBLIKASI: 'Publikasi',
                            LAINNYA: 'Berkas'
                        }[firstEv.category] || 'Berkas';
                        const iconCls = firstEv.ext === 'pdf'
                            ? 'bi-file-earmark-pdf text-danger'
                            : (firstEv.is_image ? 'bi-image text-success' : 'bi-file-earmark-text text-primary');
                        const btns = [
                            '<a href="' + escapeHtml(firstEv.url) + '" target="_blank" class="badge bg-light text-dark border text-decoration-none d-inline-flex align-items-center gap-1" title="' + escapeHtml((firstEv.category_label || shortCat) + ': ' + (firstEv.name || '')) + '"><i class="bi ' + iconCls + '"></i><span>' + escapeHtml(shortCat) + '</span></a>'
                        ];
                        if (evCount > 1) {
                            btns.push('<button type="button" class="badge bg-primary-subtle text-primary border border-primary-subtle d-inline-flex align-items-center gap-1" style="cursor:pointer;" onclick="openMenu7EvidenceModal(' + Number(a.id) + ')" title="Lihat semua ' + evCount + ' berkas bukti sahih"><i class="bi bi-collection-fill"></i><span>+' + (evCount - 1) + ' (' + evCount + ' File)</span></button>');
                        }
                        evLinks = '<div class="d-flex flex-wrap gap-1 mt-1">' + btns.join('') + '</div>';
                    } else if (a.has_evidence || a.has_photo) {
                        const btns = [];
                        if (a.has_evidence && a.evidence_url) {
                            btns.push('<a href="' + escapeHtml(a.evidence_url) + '" target="_blank" class="badge bg-danger-subtle text-danger border border-danger-subtle text-decoration-none"><i class="bi bi-file-earmark-pdf me-1"></i>Laporan</a>');
                        }
                        if (a.has_photo && a.photo_url) {
                            btns.push('<a href="' + escapeHtml(a.photo_url) + '" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none"><i class="bi bi-image me-1"></i>Foto</a>');
                        }
                        if (btns.length > 0) {
                            evLinks = '<div class="d-flex flex-wrap gap-1 mt-1">' + btns.join('') + '</div>';
                        }
                    }

                    return '<tr>'
                        + '<td class="text-center fw-semibold text-muted">' + (idx + 1) + '</td>'
                        + '<td class="text-nowrap"><span class="badge bg-light text-dark border fw-bold">' + escapeHtml(a.act_year) + '</span></td>'
                        + '<td>'
                            + '<div class="fw-bold text-dark">' + escapeHtml(a.partner_name) + '</div>'
                            + '<div class="d-flex flex-wrap align-items-center gap-1 mt-1">' + scopeBadge + ' <span class="text-muted" style="font-size: 0.69rem;">' + escapeHtml(a.category_group) + '</span></div>'
                        + '</td>'
                        + '<td>'
                            + getTypeBadgeHtml(a.type_group, a.doc_type)
                            + '<div class="font-monospace text-dark mt-1" style="font-size: 0.72rem;">' + escapeHtml(a.doc_number) + '</div>'
                            + '<div class="text-muted mt-0.5" style="font-size: 0.69rem;"><strong>PJ:</strong> ' + escapeHtml(a.pic_unit) + '</div>'
                        + '</td>'
                        + '<td>'
                            + '<div class="fw-bold text-dark">' + escapeHtml(a.activity_name) + '</div>'
                            + '<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle mt-1" style="font-size: 0.66rem;">' + escapeHtml(a.activity_category) + '</span>'
                        + '</td>'
                        + '<td>'
                            + '<div style="font-size: 0.72rem;"><strong>Target:</strong> ' + escapeHtml(a.target_qty) + '</div>'
                            + '<div style="font-size: 0.72rem;"><strong>Capaian:</strong> ' + escapeHtml(a.realized_qty) + '</div>'
                            + '<div class="text-muted mt-0.5" style="font-size: 0.69rem;"><strong>Peserta:</strong> ' + escapeHtml(a.parties_involved) + '</div>'
                        + '</td>'
                        + '<td>'
                            + '<div class="text-dark mb-1" style="font-size: 0.72rem;">' + escapeHtml(a.schedule_text) + '</div>'
                            + getActStatusBadgeHtml(a.execution_status, a.execution_label, a.is_overdue)
                        + '</td>'
                        + '<td>'
                            + '<div class="text-dark m7-clamp-2" style="font-size: 0.74rem;">' + escapeHtml(a.outputs) + '</div>'
                            + (a.budget_info !== '-' ? '<div class="text-muted mt-0.5" style="font-size: 0.68rem;">Anggaran: ' + escapeHtml(a.budget_info) + '</div>' : '')
                            + evLinks
                        + '</td>'
                        + '<td class="text-center text-nowrap d-print-none">'
                            + '<a href="' + escapeHtml(a.detail_url) + '" class="btn btn-outline-primary btn-sm py-0 px-2" title="Detail Naskah Induk"><i class="bi bi-file-earmark-text"></i></a>'
                        + '</td>'
                    + '</tr>';
                }).join('');
            }
        }

        // 3. Sub-Tab 3A: Matriks Per Unit
        const unitTbody = document.getElementById('m7UnitMatrixTbody');
        if (unitTbody) {
            if (state.unitMatrix.length === 0) {
                unitTbody.innerHTML = '<tr><td colspan="12" class="text-center py-4 text-muted">Tidak ada data unit untuk kriteria filter saat ini.</td></tr>';
            } else {
                const bodyRows = state.unitMatrix.map(function(u, idx) {
                    const util = u.active > 0 ? Math.round((u.activeWithAct / u.active) * 1000) / 10 : 0;
                    const avgEv = u.evalCnt > 0 ? (u.evalSum / u.evalCnt) : null;
                    return '<tr>'
                        + '<td class="text-center fw-semibold text-muted">' + (idx + 1) + '</td>'
                        + '<td class="fw-bold text-dark">' + escapeHtml(u.unit) + '</td>'
                        + '<td class="text-center">' + u.mou + '</td>'
                        + '<td class="text-center">' + u.moa + '</td>'
                        + '<td class="text-center">' + u.ia + '</td>'
                        + '<td class="text-center fw-bold text-dark">' + u.total + '</td>'
                        + '<td class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle">' + u.active + '</span></td>'
                        + '<td class="text-center"><span class="badge bg-danger-subtle text-danger border border-danger-subtle">' + u.inactive + '</span></td>'
                        + '<td class="text-center">' + u.actDone + ' / ' + u.actTotal + '</td>'
                        + '<td class="text-center">' + u.outputs + '</td>'
                        + '<td class="text-center"><span class="fw-semibold ' + (util >= 50 ? 'text-success' : 'text-secondary') + '">' + util + '%</span></td>'
                        + '<td class="text-center">' + (avgEv !== null ? '<span class="badge ' + getGradeBadgeClass(avgEv) + '">' + avgEv.toFixed(2) + '</span>' : '<span class="text-muted">-</span>') + '</td>'
                    + '</tr>';
                }).join('');

                const totU = state.unitMatrix.reduce(function(acc, u) {
                    acc.mou += u.mou; acc.moa += u.moa; acc.ia += u.ia; acc.total += u.total;
                    acc.active += u.active; acc.inactive += u.inactive; acc.activeWithAct += u.activeWithAct;
                    acc.actDone += u.actDone; acc.actTotal += u.actTotal; acc.outputs += u.outputs;
                    return acc;
                }, { mou: 0, moa: 0, ia: 0, total: 0, active: 0, inactive: 0, activeWithAct: 0, actDone: 0, actTotal: 0, outputs: 0 });
                const totUtil = totU.active > 0 ? Math.round((totU.activeWithAct / totU.active) * 1000) / 10 : 0;
                const totalRow = '<tr class="table-light fw-bold">'
                    + '<td colspan="2" class="text-end text-uppercase">Total Keseluruhan Terfilter:</td>'
                    + '<td class="text-center">' + totU.mou + '</td>'
                    + '<td class="text-center">' + totU.moa + '</td>'
                    + '<td class="text-center">' + totU.ia + '</td>'
                    + '<td class="text-center text-primary">' + totU.total + '</td>'
                    + '<td class="text-center text-success">' + totU.active + '</td>'
                    + '<td class="text-center text-danger">' + totU.inactive + '</td>'
                    + '<td class="text-center">' + totU.actDone + ' / ' + totU.actTotal + '</td>'
                    + '<td class="text-center">' + totU.outputs + '</td>'
                    + '<td class="text-center">' + totUtil + '%</td>'
                    + '<td class="text-center">' + (state.kpis.avgEval !== null ? state.kpis.avgEval.toFixed(2) : '-') + '</td>'
                + '</tr>';
                unitTbody.innerHTML = bodyRows + totalRow;
            }
        }

        // 4. Sub-Tab 3B: Matriks Kategori Mitra
        const catTbody = document.getElementById('m7CatMatrixTbody');
        if (catTbody) {
            if (state.catMatrix.length === 0) {
                catTbody.innerHTML = '<tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada data kategori mitra untuk filter saat ini.</td></tr>';
            } else {
                catTbody.innerHTML = state.catMatrix.map(function(c, idx) {
                    return '<tr>'
                        + '<td class="text-center fw-semibold text-muted">' + (idx + 1) + '</td>'
                        + '<td class="fw-bold text-dark">' + escapeHtml(c.category) + '</td>'
                        + '<td class="text-center">' + c.dn + '</td>'
                        + '<td class="text-center">' + c.intl + '</td>'
                        + '<td class="text-center fw-bold">' + c.total + '</td>'
                        + '<td class="text-center"><span class="badge bg-success-subtle text-success border border-success-subtle">' + c.active + '</span></td>'
                        + '<td class="text-center"><span class="badge bg-danger-subtle text-danger border border-danger-subtle">' + c.inactive + '</span></td>'
                        + '<td class="text-center">' + c.actTotal + '</td>'
                        + '<td class="text-center">' + c.outputs + '</td>'
                    + '</tr>';
                }).join('');
            }
        }
    }

    function renderAllCharts() {
        if (typeof ApexCharts === 'undefined') return;

        // Chart 1: Tren Tahunan Stacked (MoU, MoA, IA)
        const yearGroups = {};
        state.filteredDocs.forEach(function(d) {
            const y = String(d.year || currentYear);
            if (!yearGroups[y]) yearGroups[y] = { MoU: 0, MoA: 0, IA: 0 };
            if (d.type_group === 'MoU') yearGroups[y].MoU++;
            else if (d.type_group === 'MoA') yearGroups[y].MoA++;
            else yearGroups[y].IA++;
        });
        const sortedYears = Object.keys(yearGroups).sort();
        const trendCategories = sortedYears.length ? sortedYears : [String(currentYear)];
        const seriesMoU = sortedYears.length ? sortedYears.map(y => yearGroups[y].MoU) : [0];
        const seriesMoA = sortedYears.length ? sortedYears.map(y => yearGroups[y].MoA) : [0];
        const seriesIA = sortedYears.length ? sortedYears.map(y => yearGroups[y].IA) : [0];

        const maxStackedYear = sortedYears.length
            ? Math.max(1, ...sortedYears.map(y => yearGroups[y].MoU + yearGroups[y].MoA + yearGroups[y].IA))
            : 1;
        const yearlyTick = Math.min(5, maxStackedYear);

        const yearlyEl = document.querySelector('#m7ChartYearly');
        const yearlyWrap = document.getElementById('m7ChartYearlyWrap');
        const useHorizontalScroll = trendCategories.length > 7;
        const chartWidth = useHorizontalScroll ? (trendCategories.length * 64) : '100%';
        if (yearlyEl) {
            yearlyEl.style.minWidth = useHorizontalScroll ? (trendCategories.length * 64) + 'px' : '';
        }

        const yearlyOpts = {
            chart: { type: 'bar', width: chartWidth, height: 235, stacked: true, toolbar: { show: false }, fontFamily: 'IBM Plex Sans, sans-serif' },
            series: [
                { name: 'MoU', data: seriesMoU },
                { name: 'MoA / PKS', data: seriesMoA },
                { name: 'IA', data: seriesIA }
            ],
            xaxis: { categories: trendCategories },
            yaxis: { labels: { formatter: v => String(Math.round(v)) }, min: 0, tickAmount: yearlyTick, forceNiceScale: true },
            colors: ['#5156be', '#0d9488', '#d97706'],
            plotOptions: { bar: { columnWidth: useHorizontalScroll ? '52%' : '45%', borderRadius: 4 } },
            legend: { position: 'bottom', fontSize: '11px' },
            dataLabels: { enabled: state.filteredDocs.length > 0 }
        };
        if (charts.yearly) {
            charts.yearly.updateOptions(yearlyOpts, false, true);
        } else {
            charts.yearly = new ApexCharts(yearlyEl, yearlyOpts);
            charts.yearly.render();
        }
        if (useHorizontalScroll && yearlyWrap) {
            setTimeout(function() { yearlyWrap.scrollLeft = yearlyWrap.scrollWidth; }, 120);
        }

        // Chart 2: Donut Status Keaktifan Naskah
        const statusCounts = { ACTIVE: 0, WARNING: 0, ADDENDUM: 0, PROCESS: 0, INACTIVE: 0 };
        state.filteredDocs.forEach(function(d) {
            if (d.status_sub_key === 'ACTIVE') statusCounts.ACTIVE++;
            else if (d.status_sub_key === 'WARNING') statusCounts.WARNING++;
            else if (d.status_sub_key === 'ADDENDUM') statusCounts.ADDENDUM++;
            else if (d.status_group === 'INACTIVE_GROUP') statusCounts.INACTIVE++;
            else statusCounts.PROCESS++;
        });
        const rawDonut = [
            { label: 'Aktif Sah', val: statusCounts.ACTIVE, color: '#15803d' },
            { label: 'Peringatan H-90', val: statusCounts.WARNING, color: '#d97706' },
            { label: 'Siklus Adendum', val: statusCounts.ADDENDUM, color: '#4f46e5' },
            { label: 'Draf / Verifikasi', val: statusCounts.PROCESS, color: '#0284c7' },
            { label: 'Tidak Aktif', val: statusCounts.INACTIVE, color: '#dc2626' }
        ].filter(item => item.val > 0);

        const donutOpts = {
            chart: { type: 'donut', height: 235, fontFamily: 'IBM Plex Sans, sans-serif' },
            series: rawDonut.length ? rawDonut.map(x => x.val) : [1],
            labels: rawDonut.length ? rawDonut.map(x => x.label) : ['Belum Ada Data'],
            colors: rawDonut.length ? rawDonut.map(x => x.color) : ['#e2e8f0'],
            legend: { position: 'bottom', fontSize: '11px' },
            dataLabels: { enabled: rawDonut.length > 0 },
            plotOptions: {
                pie: {
                    donut: {
                        size: '62%',
                        labels: {
                            show: true,
                            total: {
                                show: true,
                                label: 'Total',
                                formatter: () => String(state.filteredDocs.length)
                            }
                        }
                    }
                }
            },
            tooltip: { enabled: rawDonut.length > 0 }
        };
        if (charts.status) {
            charts.status.updateOptions(donutOpts, false, true);
        } else {
            charts.status = new ApexCharts(document.querySelector('#m7ChartStatus'), donutOpts);
            charts.status.render();
        }

        // Chart 3: Horizontal Bar (Top Unit atau Bentuk Kegiatan IKU 6)
        let barLabels = [];
        let barValues = [];
        let barTitle = 'Distribusi Unit Pengusul';
        let barSub = 'Jumlah naskah per unit/prodi terfilter';
        let barColor = '#5156be';

        if (state.barMode === 'unit') {
            const topUnits = state.unitMatrix.slice(0, 6);
            barLabels = topUnits.length ? topUnits.map(u => u.unit.length > 28 ? u.unit.slice(0, 26) + '..' : u.unit) : ['Belum ada unit'];
            barValues = topUnits.length ? topUnits.map(u => u.total) : [0];
        } else {
            barTitle = 'Distribusi Bentuk Kegiatan (IKU 6)';
            barSub = 'Agenda pelaksanaan per taksonomi IKU 6';
            barColor = '#0d9488';
            const ikuMap = {};
            state.filteredActs.forEach(function(a) {
                const key = a.activity_category || 'Kegiatan Tridharma Lainnya';
                ikuMap[key] = (ikuMap[key] || 0) + 1;
            });
            const sortedIku = Object.entries(ikuMap).sort((a, b) => b[1] - a[1]).slice(0, 6);
            barLabels = sortedIku.length ? sortedIku.map(e => e[0].length > 28 ? e[0].slice(0, 26) + '..' : e[0]) : ['Belum ada kegiatan'];
            barValues = sortedIku.length ? sortedIku.map(e => e[1]) : [0];
        }

        document.getElementById('m7ChartBarTitle').textContent = barTitle;
        document.getElementById('m7ChartBarSub').textContent = barSub;

        const maxBarVal = barValues.length ? Math.max(1, ...barValues) : 1;
        const barTick = Math.min(5, maxBarVal);
        const barOpts = {
            chart: { type: 'bar', height: 235, toolbar: { show: false }, fontFamily: 'IBM Plex Sans, sans-serif' },
            series: [{ name: state.barMode === 'unit' ? 'Dokumen' : 'Kegiatan', data: barValues }],
            xaxis: { categories: barLabels, min: 0, tickAmount: barTick, labels: { formatter: v => String(Math.round(v)) } },
            colors: [barColor],
            plotOptions: { bar: { horizontal: true, barHeight: '55%', borderRadius: 4 } },
            dataLabels: { enabled: true }
        };
        if (charts.dimension) {
            charts.dimension.updateOptions(barOpts, false, true);
        } else {
            charts.dimension = new ApexCharts(document.querySelector('#m7ChartDimension'), barOpts);
            charts.dimension.render();
        }
    }

    function buildFilterDescriptionText(f) {
        const parts = [];
        parts.push(f.year === 'ALL' ? 'Semua Tahun' : (f.year === 'LAST_3Y' ? '3 Tahun Akreditasi (' + accredStartYear + '–' + currentYear + ')' : 'Tahun ' + f.year));
        parts.push(f.unit === 'ALL' ? 'Semua Unit' : f.unit);
        parts.push(f.category === 'ALL' ? 'Semua Kategori Mitra' : f.category);
        parts.push(f.scope === 'ALL' ? 'Semua Tingkat' : f.scope);
        parts.push(f.type === 'ALL' ? 'Semua Jenis' : f.type);
        if (f.status !== 'ALL') {
            parts.push(f.status === 'ACTIVE_GROUP' ? 'Aktif Berlaku' : (f.status === 'INACTIVE_GROUP' ? 'Tidak Aktif' : 'Tahap Verifikasi/Draf'));
        }
        if (f.q !== '') parts.push('Kata Kunci: "' + f.q + '"');
        return parts.join(' | ');
    }

    function updatePrintMetadata(f) {
        const titles = {
            docs: 'Laporan Rekapitulasi Dokumen Kerja Sama UNIPAR',
            activities: 'Laporan Realisasi Kegiatan & Luaran Kerja Sama (Format LKPS / IKU 6)',
            summary: 'Laporan Rekapitulasi Agregat per Unit & Kategori Mitra'
        };
        document.getElementById('m7PrintDocTitle').textContent = titles[state.activeTab] || titles.docs;
        document.getElementById('m7PrintFilterSummary').textContent = buildFilterDescriptionText(f);

        const k = state.kpis;
        document.getElementById('m7PrintKpiSummary').textContent =
            k.totalDocs + ' Naskah (' + k.activeDocs + ' Aktif, ' + k.inactiveDocs + ' Tidak Aktif, ' + k.processDocs + ' Proses) | Utilisasi '
            + k.utilPct + '% | Kegiatan ' + k.doneActs + '/' + k.totalActs + ' Selesai | ' + k.verifiedOutputs + ' Luaran Sahih';

        updatePrintSignatures();
    }

    function updatePrintSignatures() {
        const grid = document.getElementById('m7PrintSignatureGrid');
        if (!grid) return;
        const mode = elSignatory ? elSignatory.value : 'BOTH';
        const todayStr = new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });

        const blockLeftRektor = '<div class="col-5">'
            + '<div class="mb-5">Mengetahui / Mengesahkan,<br><strong>Rektor Universitas Parna Raya</strong></div>'
            + '<div class="mt-4 pt-2 border-top border-dark d-inline-block" style="min-width: 220px;"><strong>( ..................................................... )</strong></div>'
            + '<div class="text-muted">NIDN / NIP: ....................................</div>'
            + '</div>';

        const blockBkui = '<div class="col-5 text-end">'
            + '<div class="mb-5">Manado, ' + escapeHtml(todayStr) + '<br><strong>Kepala Biro Kerja Sama &amp; Urusan Internasional (BKUI)</strong></div>'
            + '<div class="mt-4 pt-2 border-top border-dark d-inline-block" style="min-width: 220px;"><strong>( ..................................................... )</strong></div>'
            + '<div class="text-muted">NIP / NIDN: ....................................</div>'
            + '</div>';

        const singleBox = function(titleLine) {
            return '<div class="col-6"></div><div class="col-5 text-end">'
                + '<div class="mb-5">Manado, ' + escapeHtml(todayStr) + '<br><strong>' + titleLine + '</strong></div>'
                + '<div class="mt-4 pt-2 border-top border-dark d-inline-block" style="min-width: 220px;"><strong>( ..................................................... )</strong></div>'
                + '<div class="text-muted">NIDN / NIP: ....................................</div>'
                + '</div>';
        };

        if (mode === 'BOTH') grid.innerHTML = blockLeftRektor + blockBkui;
        else if (mode === 'BKUI') grid.innerHTML = singleBox('Kepala Biro Kerja Sama &amp; Urusan Internasional (BKUI)');
        else if (mode === 'REKTOR') grid.innerHTML = singleBox('Rektor Universitas Parna Raya');
        else grid.innerHTML = singleBox('Dekan / Ketua Unit Pengusul');
    }

    function buildExportPayloadForActiveTab() {
        const f = readActiveFilters();
        const filterDesc = buildFilterDescriptionText(f);

        if (state.activeTab === 'activities') {
            return {
                title: 'LAPORAN REALISASI KEGIATAN & LUARAN KERJA SAMA (IKU 6 / LKPS BAN-PT)',
                filenamePrefix: 'Laporan_Kegiatan_Luaran_SIMKERMA_UNIPAR',
                filterDesc,
                headers: ['No', 'Tahun Kegiatan', 'Lembaga Mitra', 'Kategori Mitra', 'Tingkat', 'Jenis Naskah', 'Nomor Naskah', 'Unit / PIC Pelaksana', 'Bentuk Kegiatan IKU 6', 'Judul Kegiatan', 'Target', 'Capaian Realisasi', 'Peserta / Sasaran', 'Jadwal Pelaksanaan', 'Status Pelaksanaan', 'Luaran Dihasilkan', 'Status Bukti Sahih'],
                rows: state.filteredActs.map(function(a, i) {
                    return [
                        i + 1, a.act_year, a.partner_name, a.category_group, a.scope_tier,
                        a.type_group, a.doc_number, a.pic_unit, a.activity_category, a.activity_name,
                        a.target_qty, a.realized_qty, a.parties_involved, a.schedule_text,
                        a.execution_label, a.outputs, a.evidence_summary
                    ];
                })
            };
        }

        if (state.activeTab === 'summary') {
            return {
                title: 'LAPORAN REKAPITULASI AGREGAT KERJA SAMA PER UNIT & KATEGORI MITRA',
                filenamePrefix: 'Laporan_Rekap_Unit_Mitra_SIMKERMA_UNIPAR',
                filterDesc,
                headers: ['No', 'Unit / Fakultas / Prodi', 'MoU', 'MoA', 'IA', 'Total Dokumen', 'Aktif Berlaku', 'Tidak Aktif', 'Tahap Proses', 'Kegiatan Selesai', 'Total Agenda', 'Luaran Sahih', 'Utilisasi Aktif (%)', 'Rata-Rata Skor Evaluasi Likert'],
                rows: state.unitMatrix.map(function(u, i) {
                    const util = u.active > 0 ? Math.round((u.activeWithAct / u.active) * 1000) / 10 : 0;
                    const avgEv = u.evalCnt > 0 ? (u.evalSum / u.evalCnt).toFixed(2) : '-';
                    return [
                        i + 1, u.unit, u.mou, u.moa, u.ia, u.total,
                        u.active, u.inactive, u.process, u.actDone, u.actTotal,
                        u.outputs, util + '%', avgEv
                    ];
                }),
                extraSection: {
                    title: 'B. Rekapitulasi Kerja Sama per Kategori Sektor Mitra & Cakupan',
                    headers: ['No', 'Kategori Sektor Mitra', 'Dalam Negeri', 'Internasional', 'Total Naskah', 'Aktif Berlaku', 'Tidak Aktif', 'Total Agenda', 'Luaran Sahih'],
                    rows: state.catMatrix.map(function(c, i) {
                        return [i + 1, c.category, c.dn, c.intl, c.total, c.active, c.inactive, c.actTotal, c.outputs];
                    })
                }
            };
        }

        return {
            title: 'LAPORAN REKAPITULASI DOKUMEN KERJA SAMA UNIVERSITAS PARNA RAYA',
            filenamePrefix: 'Laporan_Rekapitulasi_Dokumen_SIMKERMA_UNIPAR',
            filterDesc,
            headers: ['No', 'Tahun', 'Kode Sistem', 'Nomor Naskah', 'Jenis Naskah', 'Nama Mitra', 'Kategori Mitra', 'Tingkat Cakupan', 'Unit Pengusul', 'Judul Kerja Sama', 'Mulai Berlaku', 'Akhir Berlaku', 'Status Keaktifan', 'Kelompok Status', 'Siklus Adendum', 'Total Agenda', 'Kegiatan Selesai', 'Luaran Kegiatan', 'Skor Evaluasi Likert', 'Predikat Evaluasi', 'Rekomendasi Evaluasi'],
            rows: state.filteredDocs.map(function(d, i) {
                return [
                    i + 1, d.year, d.doc_id, d.doc_number, d.type_group, d.partner_name,
                    d.category_group, d.scope_tier, d.unit, d.title, d.start_date_text,
                    d.end_date_text, d.status_detail, d.status_group_label,
                    d.addendum_label || '-', d.act_total, d.act_done,
                    d.outputs_summary || '-', d.eval_score !== null ? Number(d.eval_score).toFixed(2) : '-',
                    d.eval_grade || '-', d.eval_recommendation || '-'
                ];
            })
        };
    }

    function triggerDownloadBlob(blob, filename) {
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function() { URL.revokeObjectURL(url); }, 1000);
    }

    function exportExcelXls() {
        const payload = buildExportPayloadForActiveTab();
        const k = state.kpis;
        const dateStamp = new Date().toISOString().slice(0, 10);
        const headHtml = payload.headers.map(h => '<th style="background-color:#1e293b;color:#ffffff;font-weight:bold;border:1px solid #475569;padding:6px;">' + escapeHtml(h) + '</th>').join('');
        const bodyHtml = payload.rows.length
            ? payload.rows.map(function(r) {
                return '<tr>' + r.map(function(cell) {
                    const isTextCode = typeof cell === 'string' && (cell.includes('/') || cell.includes('-') || cell.startsWith('0'));
                    const numStyle = isTextCode ? "mso-number-format:'\\@';" : '';
                    return '<td style="border:1px solid #cbd5e1;padding:5px;vertical-align:top;' + numStyle + '">' + escapeHtml(cell) + '</td>';
                }).join('') + '</tr>';
            }).join('')
            : '<tr><td colspan="' + payload.headers.length + '" style="text-align:center;padding:12px;">Tidak ada data sesuai filter aktif.</td></tr>';

        let extraHtml = '';
        if (payload.extraSection) {
            const ex = payload.extraSection;
            const exHead = ex.headers.map(h => '<th style="background-color:#0f766e;color:#ffffff;font-weight:bold;border:1px solid #115e59;padding:6px;">' + escapeHtml(h) + '</th>').join('');
            const exBody = ex.rows.length
                ? ex.rows.map(function(r) {
                    return '<tr>' + r.map(cell => '<td style="border:1px solid #cbd5e1;padding:5px;vertical-align:top;">' + escapeHtml(cell) + '</td>').join('') + '</tr>';
                }).join('')
                : '<tr><td colspan="' + ex.headers.length + '" style="text-align:center;padding:10px;">Tidak ada data.</td></tr>';
            extraHtml = '<br><table>'
                + '<tr><td colspan="' + ex.headers.length + '" style="font-size:11pt;font-weight:bold;">' + escapeHtml(ex.title) + '</td></tr>'
                + '<thead><tr>' + exHead + '</tr></thead>'
                + '<tbody>' + exBody + '</tbody>'
                + '</table>';
        }

        const html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">'
            + '<head><meta charset="UTF-8"><style>table{border-collapse:collapse;font-family:Calibri,Arial,sans-serif;font-size:10pt;}</style></head>'
            + '<body>'
            + '<table>'
            + '<tr><td colspan="' + payload.headers.length + '" style="font-size:13pt;font-weight:bold;">UNIVERSITAS PARNA RAYA (UNIPAR) &mdash; SIM-KERMA</td></tr>'
            + '<tr><td colspan="' + payload.headers.length + '" style="font-size:11pt;font-weight:bold;">' + escapeHtml(payload.title) + '</td></tr>'
            + '<tr><td colspan="' + payload.headers.length + '">Kriteria Filter: ' + escapeHtml(payload.filterDesc) + '</td></tr>'
            + '<tr><td colspan="' + payload.headers.length + '">Ringkasan Terfilter: Total ' + k.totalDocs + ' Dokumen (' + k.activeDocs + ' Aktif, ' + k.inactiveDocs + ' Tidak Aktif, ' + k.processDocs + ' Proses) | Utilisasi ' + k.utilPct + '% | Kegiatan ' + k.doneActs + '/' + k.totalActs + ' Selesai | Tanggal Unduh: ' + escapeHtml(new Date().toLocaleString('id-ID')) + ' WITA</td></tr>'
            + '<tr><td colspan="' + payload.headers.length + '"></td></tr>'
            + '<thead><tr>' + headHtml + '</tr></thead>'
            + '<tbody>' + bodyHtml + '</tbody>'
            + '</table>' + extraHtml + '</body></html>';

        const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel;charset=utf-8' });
        triggerDownloadBlob(blob, payload.filenamePrefix + '_' + dateStamp + '.xls');
    }

    function exportCleanCsv() {
        const payload = buildExportPayloadForActiveTab();
        const dateStamp = new Date().toISOString().slice(0, 10);
        const lines = [payload.headers.map(csvCell).join(',')];
        payload.rows.forEach(function(r) {
            lines.push(r.map(csvCell).join(','));
        });
        if (payload.extraSection) {
            lines.push('');
            lines.push(csvCell(payload.extraSection.title));
            lines.push(payload.extraSection.headers.map(csvCell).join(','));
            payload.extraSection.rows.forEach(function(r) {
                lines.push(r.map(csvCell).join(','));
            });
        }
        const blob = new Blob(['\ufeff', lines.join('\r\n')], { type: 'text/csv;charset=utf-8' });
        triggerDownloadBlob(blob, payload.filenamePrefix + '_' + dateStamp + '.csv');
    }

    // Event Listeners Filter Global
    [elYear, elUnit, elCat, elScope, elType, elStatus].forEach(function(el) {
        if (el) el.addEventListener('change', filterData);
    });
    if (elSearch) elSearch.addEventListener('input', filterData);

    if (elReset) {
        elReset.addEventListener('click', function() {
            if (elYear) elYear.value = 'ALL';
            if (elUnit) elUnit.value = 'ALL';
            if (elCat) elCat.value = 'ALL';
            if (elScope) elScope.value = 'ALL';
            if (elType) elType.value = 'ALL';
            if (elStatus) elStatus.value = 'ALL';
            if (elSearch) elSearch.value = '';
            filterData();
        });
    }

    // Toggle Grafik Analitik
    if (elToggleCharts && elChartsSec) {
        elToggleCharts.addEventListener('click', function() {
            state.chartsVisible = !state.chartsVisible;
            if (state.chartsVisible) {
                elChartsSec.classList.remove('d-none');
                elToggleCharts.innerHTML = '<i class="bi bi-pie-chart me-1"></i> Sembunyikan Grafik';
                setTimeout(renderAllCharts, 80);
            } else {
                elChartsSec.classList.add('d-none');
                elToggleCharts.innerHTML = '<i class="bi bi-pie-chart-fill me-1"></i> Tampilkan Grafik';
            }
        });
    }

    // Toggle Chart 3 Mode (Unit vs IKU 6)
    document.querySelectorAll('.m7-bar-mode').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.m7-bar-mode').forEach(function(b) {
                b.classList.remove('active', 'btn-dark');
                b.classList.add('btn-outline-secondary');
            });
            btn.classList.add('active', 'btn-dark');
            btn.classList.remove('btn-outline-secondary');
            state.barMode = btn.getAttribute('data-mode') || 'unit';
            renderAllCharts();
        });
    });

    // Sub-Tab Switching Sync (Export & Print PrintHeader follow active tab)
    document.querySelectorAll('#menu7ReportTabs button[data-bs-toggle="tab"]').forEach(function(tabBtn) {
        tabBtn.addEventListener('shown.bs.tab', function() {
            state.activeTab = tabBtn.getAttribute('data-tab-key') || 'docs';
            updatePrintMetadata(readActiveFilters());
        });
    });

    if (elSignatory) {
        elSignatory.addEventListener('change', updatePrintSignatures);
    }

    const btnXls = document.getElementById('btnExportExcelM7');
    const btnCsv = document.getElementById('btnExportCSVM7');
    const btnPrint = document.getElementById('btnPrintReportM7');
    if (btnXls) btnXls.addEventListener('click', exportExcelXls);
    if (btnCsv) btnCsv.addEventListener('click', exportCleanCsv);
    if (btnPrint) {
        btnPrint.addEventListener('click', function() {
            updatePrintMetadata(readActiveFilters());
            window.print();
        });
    }

    // Pre-apply query parameters jika datang dari tautan menu lain
    const urlParams = new URLSearchParams(window.location.search);
    const paramMap = [
        ['year', elYear], ['unit', elUnit], ['category', elCat],
        ['scope', elScope], ['type', elType], ['status', elStatus]
    ];
    paramMap.forEach(function(pair) {
        const val = urlParams.get(pair[0]);
        if (val && pair[1]) {
            const exists = Array.from(pair[1].options).some(opt => opt.value === val);
            if (exists) pair[1].value = val;
        }
    });
    if (urlParams.get('q') && elSearch) elSearch.value = urlParams.get('q');

    const reqTab = urlParams.get('tab');
    if (reqTab) {
        const targetTabBtn = document.querySelector('#menu7ReportTabs button[data-tab-key="' + reqTab + '"]');
        if (targetTabBtn && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
            new bootstrap.Tab(targetTabBtn).show();
            state.activeTab = reqTab;
        }
    }

    // Initial Render (KPI, Tables, 3 ApexCharts, & Print Headers)
    filterData();
});

window._m7EvGalleryState = { evidences: [], filter: 'ALL' };

function escapeM7EvHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function(m) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
    });
}

function renderMenu7EvidenceItems() {
    var st = window._m7EvGalleryState;
    var wrap = document.getElementById('m7EvGalleryItemsWrap');
    if (!wrap) return;

    var counts = { ALL: st.evidences.length, LAPORAN: 0, FOTO: 0, SERTIFIKAT: 0, PUBLIKASI: 0, LAINNYA: 0 };
    st.evidences.forEach(function(item) {
        if (Object.prototype.hasOwnProperty.call(counts, item.category)) {
            counts[item.category]++;
        }
    });
    Object.keys(counts).forEach(function(k) {
        var el = document.getElementById('m7EvCnt' + k);
        if (el) el.textContent = String(counts[k]);
    });

    var filtered = st.evidences.filter(function(item) {
        return st.filter === 'ALL' || item.category === st.filter;
    });

    if (filtered.length === 0) {
        wrap.innerHTML = '<div class="text-center py-4 border rounded-3 text-muted bg-white"><i class="bi bi-folder2-open fs-3 d-block mb-1"></i>Belum ada berkas bukti pada kategori ini.</div>';
        return;
    }

    var catBadgeCls = function(c) {
        if (c === 'LAPORAN') return 'bg-danger-subtle text-danger border border-danger-subtle';
        if (c === 'FOTO') return 'bg-success-subtle text-success border border-success-subtle';
        if (c === 'SERTIFIKAT') return 'bg-primary-subtle text-primary border border-primary-subtle';
        if (c === 'PUBLIKASI') return 'bg-info-subtle text-info-emphasis border border-info-subtle';
        return 'bg-secondary-subtle text-secondary border border-secondary-subtle';
    };

    wrap.innerHTML = filtered.map(function(item) {
        var thumbHtml = item.is_image
            ? '<a href="' + escapeM7EvHtml(item.url) + '" target="_blank" class="flex-shrink-0"><img src="' + escapeM7EvHtml(item.url) + '" alt="' + escapeM7EvHtml(item.name) + '" style="width:46px;height:46px;object-fit:cover;border-radius:7px;border:1px solid #cbd5e1;"></a>'
            : '<div class="d-flex align-items-center justify-content-center flex-shrink-0 border rounded-3 bg-light" style="width:46px;height:46px;"><i class="bi ' + (item.ext === 'pdf' ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-text-fill text-primary') + ' fs-5"></i></div>';

        return '<div class="d-flex align-items-center justify-content-between gap-2 p-2 px-3 border rounded-3 bg-white">'
            + '<div class="d-flex align-items-center gap-2 min-w-0">'
            + thumbHtml
            + '<div class="min-w-0">'
            + '<div class="fw-semibold text-dark text-truncate" style="font-size:0.81rem;" title="' + escapeM7EvHtml(item.name) + '">' + escapeM7EvHtml(item.name) + '</div>'
            + '<div class="d-flex flex-wrap align-items-center gap-1 mt-1" style="font-size:0.72rem;">'
            + '<span class="badge ' + catBadgeCls(item.category) + ' py-0 px-2">' + escapeM7EvHtml(item.category_label) + '</span>'
            + '<span class="text-muted">' + escapeM7EvHtml(item.size_label) + '</span>'
            + '<span class="text-muted">&bull; ' + escapeM7EvHtml(item.uploaded_at) + '</span>'
            + '</div></div></div>'
            + '<a href="' + escapeM7EvHtml(item.url) + '" target="_blank" class="btn btn-light border btn-sm py-1 px-2 fw-semibold flex-shrink-0" style="font-size:0.74rem;"><i class="bi bi-box-arrow-up-right me-1"></i>Buka</a>'
            + '</div>';
    }).join('');
}

window.openMenu7EvidenceModal = function(actId) {
    var ds = window.__MENU7_DATASET || {};
    var acts = Array.isArray(ds.activities) ? ds.activities : [];
    var act = acts.find(function(item) { return Number(item.id) === Number(actId); });
    if (!act) return;

    window._m7EvGalleryState.evidences = Array.isArray(act.evidences) ? act.evidences : [];
    window._m7EvGalleryState.filter = 'ALL';

    document.getElementById('modalMenu7EvidenceGalleryLabel').textContent = 'Bukti Sahih: ' + (act.activity_name || 'Kegiatan');
    document.getElementById('m7EvGalleryContext').textContent = '[' + (act.doc_id || '-') + '] ' + (act.partner_name || '') + ' • ' + window._m7EvGalleryState.evidences.length + ' berkas terarsip';
    document.getElementById('m7EvGalleryTotalBadge').textContent = window._m7EvGalleryState.evidences.length + ' Berkas';

    document.querySelectorAll('#m7EvGalleryFilterBar [data-m7-ev-cat]').forEach(function(b) {
        b.classList.toggle('active', b.getAttribute('data-m7-ev-cat') === 'ALL');
    });

    renderMenu7EvidenceItems();

    var modalEl = document.getElementById('modalMenu7EvidenceGallery');
    if (modalEl && window.bootstrap && bootstrap.Modal) {
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }
};

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#m7EvGalleryFilterBar [data-m7-ev-cat]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#m7EvGalleryFilterBar [data-m7-ev-cat]').forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            window._m7EvGalleryState.filter = this.getAttribute('data-m7-ev-cat') || 'ALL';
            renderMenu7EvidenceItems();
        });
    });
});
</script>
@endpush
