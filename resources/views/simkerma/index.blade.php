@extends('layouts.app')

@section('content')

    <!-- Flash Notification -->
    @if (session('flash'))
        <div class="alert alert-{{ session('flash')['type'] }} alert-dismissible fade show mb-4 shadow-sm" data-auto-dismiss="3500" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-{{ session('flash')['type'] === 'success' ? 'check-circle-fill' : (session('flash')['type'] === 'danger' ? 'exclamation-octagon-fill' : 'info-circle-fill') }} me-2 fs-5"></i>
                <div><strong>Konfirmasi Sistem:</strong> {!! session('flash')['msg'] !!}</div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Validation Error Notification -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-4 shadow-sm" role="alert">
            <div class="d-flex align-items-start gap-2">
                <i class="bi bi-exclamation-octagon-fill fs-5 mt-1"></i>
                <div>
                    <strong>Validasi Gagal:</strong>
                    @if ($errors->count() === 1)
                        {{ $errors->first() }}
                    @else
                        <ul class="mb-0 ps-3 mt-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- ===================================================================================== --}}
    {{-- 1. DASHBOARD KERJA SAMA (WF-01 • PUSAT KENDALI HARIAN KEMITRAAN)                      --}}
    {{-- ===================================================================================== --}}
    @if ($activeMenu === 1)
        @include('simkerma.partials.menu1-dashboard')

    {{-- ===================================================================================== --}}
    {{-- 2. PENGELOLAAN DATA MITRA (MASTER DATA & DIREKTORI RESMI SINKRON PENUH DENGAN MYSQL)   --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 2)
        @php
            $canManageMenu2 = in_array($activeRole, ['MASTER', 'ADMIN'], true);
            $canVerifyPartner = $canManageMenu2;
            $canDeletePartner = $canManageMenu2;
            $partnerPayloads = [];

            // Ringkasan cepat jumlah mitra per sektor resmi & profil belum lengkap untuk strip filter Menu 2
            $partnerSectorChipCounts = $partners
                ->groupBy(fn($p) => \App\Models\Partner::normalizeCategoryGroup($p->category))
                ->map(fn($g) => $g->count())
                ->sortDesc();
            $incompletePartnerCount = $partners->filter(fn($p) => ($p->completeness_info['percent'] ?? 0) < 85)->count();

            $compactPartnerCategory = function (?string $rawCat): array {
                $cat = trim((string) $rawCat);
                $lower = mb_strtolower($cat);
                return match (true) {
                    str_contains($lower, 'luar negeri') => ['short' => 'PT Luar Negeri', 'sub' => 'Internasional'],
                    str_contains($lower, 'perguruan tinggi') => ['short' => 'PT Dalam Negeri', 'sub' => 'Dalam Negeri'],
                    str_contains($lower, 'pemerintah') || str_contains($lower, 'pemda') => ['short' => 'Instansi Pemerintah', 'sub' => 'Pemerintah / Daerah'],
                    str_contains($lower, 'bumn') || str_contains($lower, 'bumd') => ['short' => 'BUMN / BUMD', 'sub' => 'BUMN / BUMD'],
                    str_contains($lower, 'dudi') || str_contains($lower, 'swasta') || str_contains($lower, 'industri') => ['short' => 'Industri / Swasta', 'sub' => 'DUDI / Swasta'],
                    str_contains($lower, 'rumah sakit') || str_contains($lower, 'kesehatan') || str_contains($lower, 'puskesmas') => ['short' => 'Fasilitas Kesehatan', 'sub' => 'Rumah Sakit / Klinik'],
                    str_contains($lower, 'sekolah') || str_contains($lower, 'madrasah') => ['short' => 'Sekolah / Madrasah', 'sub' => 'Pendidikan Dasar/Menengah'],
                    str_contains($lower, 'penelitian') || str_contains($lower, 'riset') => ['short' => 'Lembaga Riset', 'sub' => 'Penelitian / Riset'],
                    str_contains($lower, 'profesi') || str_contains($lower, 'asosiasi') => ['short' => 'Organisasi Profesi', 'sub' => 'Asosiasi'],
                    $cat !== '' => ['short' => \Illuminate\Support\Str::limit($cat, 20), 'sub' => $cat],
                    default => ['short' => 'Belum Ditentukan', 'sub' => 'Kategori Belum Diisi'],
                };
            };
        @endphp
        <div class="card card-wireframe shadow-sm border mb-4">
            <!-- 1. STRIP RINGKASAN SEKTOR CEPAT & KONSOL FILTER BERLABEL -->
            <div class="px-3 py-2 bg-white border-bottom d-flex flex-wrap align-items-center gap-1.5" id="partnerQuickChipsBar">
                <span class="text-muted fw-semibold me-1" style="font-size: 0.72rem;"><i class="bi bi-funnel me-1"></i>Sektor Cepat:</span>
                <button type="button" class="partner-sector-chip active" data-chip-type="ALL">
                    <span>Semua</span>
                    <span class="partner-chip-count">{{ $partners->count() }}</span>
                </button>
                @foreach ($partnerSectorChipCounts as $secName => $secCnt)
                    <button type="button" class="partner-sector-chip" data-chip-type="CAT" data-chip-value="{{ $secName }}" title="Tampilkan mitra sektor {{ $secName }}">
                        <span>{{ $secName }}</span>
                        <span class="partner-chip-count">{{ $secCnt }}</span>
                    </button>
                @endforeach
                @if ($incompletePartnerCount > 0)
                    <button type="button" class="partner-sector-chip" data-chip-type="INCOMPLETE" data-chip-value="COMP_INCOMPLETE" title="Mitra yang profil/kontaknya masih perlu dilengkapi (&lt; 85%)">
                        <i class="bi bi-exclamation-circle text-warning"></i>
                        <span>Perlu Dilengkapi</span>
                        <span class="partner-chip-count">{{ $incompletePartnerCount }}</span>
                    </button>
                @endif
            </div>
            <div class="card-header partner-filter-bar py-3">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold mb-1 text-secondary small">Jenis / Kategori Mitra (Resmi)</label>
                        <select id="partnerCategoryFilter" class="form-select form-select-sm" onchange="filterPartnersTable()">
                            <option value="">Semua Jenis Mitra</option>
                            @foreach (\App\Models\Partner::FILTER_CATEGORY_GROUPS as $grp)
                                <option value="{{ $grp }}">{{ $grp }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold mb-1 text-secondary small">Status Kemitraan &amp; Verifikasi</label>
                        <select id="partnerStatusFilter" class="form-select form-select-sm" onchange="filterPartnersTable()">
                            <option value="">Semua Status</option>
                            <optgroup label="Status Naskah Kemitraan">
                                <option value="Aktif Sah">Aktif / Sah (Naskah Berlaku)</option>
                                <option value="Dalam Proses">Dalam Proses Persetujuan</option>
                                <option value="Peringatan Masa">Peringatan Masa</option>
                                <option value="Mitra Terdaftar">Terdaftar (Belum Ada Naskah)</option>
                            </optgroup>
                            <optgroup label="Status Verifikasi &amp; Kelengkapan Data">
                                <option value="VER_Terverifikasi Sah">Terverifikasi Sah</option>
                                <option value="VER_Belum Diverifikasi">Belum Diverifikasi</option>
                                <option value="VER_Perlu Pembaruan">Perlu Pembaruan</option>
                                <option value="COMP_INCOMPLETE">Profil Perlu Dilengkapi (&lt; 85%)</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold mb-1 text-secondary small">Pencarian Mitra, PIC &amp; Kota</label>
                        <div class="input-group input-group-sm">
                            <input type="text" id="partnerSearchInput" class="form-control" placeholder="Cari mitra, PIC, kota... (Tekan /)" oninput="filterPartnersTable()">
                            <button type="button" class="btn btn-outline-secondary" onclick="resetPartnerFilters()" title="Bersihkan Pencarian" aria-label="Bersihkan Pencarian">
                                <i class="bi bi-x-circle"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. TOOLBAR AKSI RINGKAS (FLUSH) -->
            <div class="partner-toolbar px-3 py-2 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if ($canManageMenu2)
                        <button type="button" class="btn btn-primary btn-sm fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#createPartnerModal">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Mitra
                        </button>
                    @endif
                    <button type="button" id="btnPartnerExportExcel" class="btn btn-success btn-sm fw-semibold shadow-sm text-white" onclick="exportFilteredPartnersToExcel()" title="Ekspor Data Mitra Terfilter ke Excel">
                        <i class="bi bi-file-earmark-excel me-1"></i> Excel
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold shadow-2xs gap-1" onclick="resetPartnerFilters()" title="Reset seluruh filter, pencarian &amp; pengurutan">
                        <i class="bi bi-arrow-counterclockwise"></i><span>Reset Filter</span>
                        <span class="badge bg-primary text-white d-none" id="partnerActiveFilterBadge" style="font-size: 0.72rem; padding: 2px 5px;">0</span>
                    </button>
                </div>
                <div class="d-flex flex-wrap align-items-center justify-content-md-end gap-2">
                    <span class="badge bg-light text-dark border px-3 py-1.5 fw-semibold" style="font-size: 0.75rem;">
                        Total: <span id="partnerVisibleCount" class="fw-bold text-primary">{{ $partners->count() }}</span> Mitra Terdaftar
                    </span>
                </div>
            </div>

            <!-- 3. TABEL PENGELOLAAN DATA MITRA (FLUSH LANGSUNG DI CARD + ERGONOMIS TANPA GARIS KISI VERTIKAL) -->
            <div class="table-responsive">
                <table class="w-100 table table-striped table-hover align-middle mb-0" id="partnerTable">
                    <colgroup>
                        <col style="width: 3.5%;">
                        <col style="width: 22%;">
                        <col style="width: 17.5%;">
                        <col style="width: 14%;">
                        <col style="width: 12%;">
                        <col style="width: 8%;">
                        <col style="width: 11.5%;">
                        <col style="width: 11.5%;">
                    </colgroup>
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th class="partner-sortable sort-active" data-sort-key="name" data-sort-dir="asc" tabindex="0" role="button" title="Klik untuk mengurutkan Nama Mitra (A-Z / Z-A)">Mitra, Domisili &amp; PIC <i class="bi bi-sort-up partner-sort-icon"></i></th>
                            <th class="partner-sortable" data-sort-key="completeness" tabindex="0" role="button" title="Klik untuk mengurutkan Jenis &amp; Kelengkapan Profil">Jenis Mitra <i class="bi bi-arrow-down-up partner-sort-icon"></i></th>
                            <th>Unit Terkait</th>
                            <th>Lingkup Kerma</th>
                            <th class="partner-sortable" data-sort-key="docs" tabindex="0" role="button" title="Klik untuk mengurutkan Jumlah Naskah">Naskah <i class="bi bi-arrow-down-up partner-sort-icon"></i></th>
                            <th class="partner-sortable" data-sort-key="status" tabindex="0" role="button" title="Klik untuk mengurutkan Status Kemitraan">Status <i class="bi bi-arrow-down-up partner-sort-icon"></i></th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($partners as $partner)
                            @php
                                $pDocs = $partner->documents;
                                $firstDoc = $pDocs->first();
                                $hasActive = $pDocs->where('status', 'ACTIVE')->isNotEmpty();
                                $hasWarning = $pDocs->where('status', 'WARNING')->isNotEmpty();
                                $types = $pDocs->pluck('doc_type')->filter()->unique()->values();
                                $units = $pDocs->pluck('unit')->filter()->unique()->values();
                                $docScopes = $pDocs->pluck('scope')->filter(fn($s) => trim((string)$s) !== '')->unique()->values();
                                $scopeSummary = $docScopes->isNotEmpty()
                                    ? $docScopes->join(', ')
                                    : ($partner->profile_desc ?: 'Belum ada rincian lingkup kerja sama');

                                $stLabel = $hasActive ? 'Aktif Sah' : ($hasWarning ? 'Peringatan Masa' : ($pDocs->isNotEmpty() ? 'Dalam Proses' : 'Mitra Terdaftar'));
                                $catGroup = \App\Models\Partner::normalizeCategoryGroup($partner->category);
                                $catMeta = $partner->category_badge_meta;
                                $comp = $partner->completeness_info;
                                $compBadgeClass = $comp['percent'] >= 85 ? 'badge-comp-neutral' : $comp['badge_class'];
                                $verStatus = $partner->status_verification ?: 'Belum Diverifikasi';
                                $verBadgeClass = match($verStatus) {
                                    'Terverifikasi Sah' => 'badge-soft-success border-success-subtle',
                                    'Perlu Pembaruan' => 'badge-soft-warning border-warning-subtle',
                                    default => 'badge-soft-secondary border-secondary-subtle',
                                };

                                $partnerSearchIndex = strtolower(trim(implode(' ', [
                                    $partner->name,
                                    $partner->category,
                                    $catGroup,
                                    $partner->city,
                                    $partner->address,
                                    $partner->phone,
                                    $partner->email,
                                    $partner->pic_name,
                                    $partner->pic_title,
                                    $partner->pic_contact,
                                    $scopeSummary,
                                    $units->join(' '),
                                    $pDocs->pluck('doc_number')->join(' '),
                                ])));

                                $partnerPayloads[$partner->id] = [
                                    'id' => $partner->id,
                                    'name' => $partner->name,
                                    'category' => $partner->category,
                                    'scope_coverage' => $partner->scope_coverage ?: 'Dalam Negeri (Nasional/Lokal)',
                                    'city' => $partner->city,
                                    'address' => $partner->address,
                                    'phone' => $partner->phone,
                                    'email' => $partner->email,
                                    'pic_name' => $partner->pic_name,
                                    'pic_title' => $partner->pic_title,
                                    'pic_contact' => $partner->pic_contact,
                                    'profile_desc' => $partner->profile_desc,
                                    'status_verification' => $verStatus,
                                    'completeness' => $comp,
                                    'units' => $units->all(),
                                    'types' => $types->all(),
                                    'st_label' => $stLabel,
                                    'has_active' => $hasActive,
                                    'has_warning' => $hasWarning,
                                    'new_doc_url' => route('simkerma.index', ['menu' => 4, 'view' => 'new', 'partner_name' => $partner->name]),
                                    'docs' => $pDocs->map(function($d) {
                                        return [
                                            'doc_id' => $d->doc_id,
                                            'doc_number' => $d->doc_number,
                                            'reg_id' => $d->reg_id,
                                            'doc_type' => $d->doc_type,
                                            'scope' => $d->scope,
                                            'unit' => $d->unit,
                                            'validity' => $d->validity,
                                            'date_signed' => $d->date_signed ? \Carbon\Carbon::parse($d->date_signed)->format('d M Y') : null,
                                            'status' => $d->status,
                                            'url' => route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $d->doc_id]),
                                        ];
                                    })->values()->all(),
                                ];
                            @endphp
                            @php
                                $statusRank = $hasActive ? 4 : ($hasWarning ? 3 : ($pDocs->isNotEmpty() ? 2 : 1));
                            @endphp
                            <tr class="partner-row"
                                data-category="{{ $partner->category }}"
                                data-category-group="{{ $catGroup }}"
                                data-status="{{ $stLabel }}"
                                data-verification="{{ $verStatus }}"
                                data-complete="{{ $comp['percent'] >= 85 ? '1' : '0' }}"
                                data-sort-name="{{ strtolower(trim((string)$partner->name)) }}"
                                data-sort-completeness="{{ $comp['percent'] }}"
                                data-sort-docs="{{ $pDocs->count() }}"
                                data-sort-status="{{ $statusRank }}"
                                data-search="{{ $partnerSearchIndex }}"
                                data-export-name="{{ $partner->name }}"
                                data-export-city="{{ $partner->city ?: '-' }}"
                                data-export-scope-coverage="{{ $partner->scope_coverage === 'Internasional' ? 'Internasional' : 'Nasional/Lokal' }}"
                                data-export-pic-name="{{ $partner->pic_name ?: '-' }}"
                                data-export-pic-contact="{{ $partner->pic_contact ?: '-' }}"
                                data-export-category="{{ $partner->category ?: 'Belum Ditentukan' }}"
                                data-export-verification="{{ $verStatus }}"
                                data-export-completeness="{{ $comp['percent'] }}%"
                                data-export-units="{{ $units->isNotEmpty() ? $units->join(', ') : '-' }}"
                                data-export-doc-scope="{{ $scopeSummary }}"
                                data-export-doc-count="{{ $pDocs->count() }}"
                                data-export-doc-types="{{ $types->isNotEmpty() ? $types->join(', ') : '-' }}"
                                data-export-status="{{ $stLabel }}">
                                <!-- 1. No. -->
                                <td class="text-center text-muted fw-semibold partner-row-num" style="font-size: 0.78rem;">{{ $loop->iteration }}</td>

                                <!-- 2. Mitra, Domisili & PIC -->
                                <td>
                                    <div class="fw-bold text-dark" style="font-size: 0.85rem; line-height: 1.35;">{{ $partner->name }}</div>
                                    <div class="text-muted mt-1" style="font-size: 0.75rem; line-height: 1.35;">
                                        <i class="bi bi-geo-alt text-secondary me-1"></i>{{ $partner->city ?: 'Kota belum diisi' }}
                                        @if ($partner->scope_coverage === 'Internasional')
                                            <span class="badge badge-scope-intl ms-1" style="font-size: 0.72rem;"><i class="bi bi-globe2 me-1"></i>Internasional</span>
                                        @else
                                            <span class="text-muted">&bull; Nasional/Lokal</span>
                                        @endif
                                    </div>
                                    <div class="text-muted mt-0.5" style="font-size: 0.75rem; line-height: 1.35; overflow-wrap: anywhere;" title="PIC: {{ $partner->pic_name ?: '-' }} {{ $partner->pic_contact ? '(' . $partner->pic_contact . ')' : '' }}">
                                        <i class="bi bi-person-badge text-primary me-1"></i>
                                        @if ($partner->pic_name)
                                            <span class="text-dark fw-medium">{{ $partner->pic_name }}</span>
                                            @if ($partner->pic_contact)
                                                <span>&bull; {{ $partner->pic_contact }}</span>
                                            @endif
                                        @else
                                            <span class="fst-italic">PIC belum dilengkapi</span>
                                        @endif
                                    </div>
                                </td>

                                <!-- 3. Jenis Mitra (Pil 1 Baris Ringkas + Bar Kelengkapan Kompak, Rata Tengah) -->
                                <td class="text-center">
                                    @php
                                        $catLabelMeta = $compactPartnerCategory($partner->category);
                                        $compPct = (int) ($comp['percent'] ?? 0);
                                        $compBarColor = $compPct >= 85 ? '#16a34a' : ($compPct >= 50 ? '#d97706' : '#dc2626');
                                        $verShortLabel = match ($verStatus) {
                                            'Terverifikasi Sah' => 'Terverifikasi',
                                            'Perlu Pembaruan' => 'Perlu Update',
                                            default => 'Belum Verif',
                                        };
                                        $verTextCls = match ($verStatus) {
                                            'Terverifikasi Sah' => 'text-success',
                                            'Perlu Pembaruan' => 'text-warning-emphasis',
                                            default => 'text-muted',
                                        };
                                        $compTooltip = 'Kategori Resmi: ' . ($partner->category ?: 'Belum Ditentukan')
                                            . ' | Status: ' . $verStatus
                                            . ' | Kelengkapan Data Profil: ' . $comp['filled'] . ' dari ' . $comp['total'] . ' isian (' . $compPct . '%)'
                                            . (!empty($comp['missing']) ? ' — Belum lengkap: ' . implode(', ', $comp['missing']) : ' — Semua 6 data profil lengkap');
                                    @endphp
                                    <div class="partner-type-wrap" title="{{ $compTooltip }}">
                                        <span class="partner-type-pill {{ $catMeta['class'] }}">
                                            <i class="bi {{ $catMeta['icon'] }} flex-shrink-0"></i>
                                            <span class="text-truncate">{{ $catLabelMeta['short'] }}</span>
                                        </span>
                                        <div class="partner-comp-line">
                                            <div class="partner-comp-track">
                                                <div style="width: {{ max($compPct, 5) }}%; height: 100%; background-color: {{ $compBarColor }};"></div>
                                            </div>
                                            <span class="fw-bold text-dark">Data {{ $compPct }}%</span>
                                        </div>
                                        <div class="{{ $verTextCls }} fw-semibold" style="font-size: 0.69rem; line-height: 1.15;">{{ $verShortLabel }}</div>
                                    </div>
                                </td>

                                <!-- 4. Unit Terkait -->
                                <td>
                                    @if ($units->isNotEmpty())
                                        @if ($units->count() > 2)
                                            <div class="text-dark fw-semibold" style="font-size: 0.75rem; line-height: 1.35;" title="{{ $units->join(', ') }}">
                                                {{ $units->take(2)->join(', ') }}
                                                <span class="badge bg-light text-secondary border font-monospace" style="font-size: 0.72rem;">+{{ $units->count() - 2 }}</span>
                                            </div>
                                        @else
                                            <div class="text-dark fw-semibold" style="font-size: 0.75rem; line-height: 1.35;">{{ $units->join(', ') }}</div>
                                        @endif
                                        <div class="text-muted mt-0.5" style="font-size: 0.72rem; line-height: 1.3; overflow-wrap: break-word;" title="{{ $firstDoc->doc_number ?: $firstDoc->doc_id }}">
                                            Dok: <span class="font-monospace text-primary">{!! str_replace('/', '/<wbr>', e($firstDoc->doc_number ?: $firstDoc->doc_id)) !!}</span>
                                        </div>
                                    @else
                                        <div class="text-muted fst-italic" style="font-size: 0.75rem;">Belum ada naskah</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Siap diajukan di Menu 04</div>
                                    @endif
                                </td>

                                <!-- 5. Lingkup Kerma -->
                                <td>
                                    <div class="text-secondary" style="font-size: 0.75rem; line-height: 1.4;" title="{{ $scopeSummary }}">
                                        {{ Str::limit($scopeSummary, 60) }}
                                    </div>
                                </td>

                                <!-- 6. Naskah Kerma -->
                                <td class="text-center">
                                    @if ($pDocs->isNotEmpty())
                                        <span class="badge badge-naskah-soft rounded-pill" style="font-size: 0.72rem;"><i class="bi bi-file-earmark-text me-1"></i>{{ $pDocs->count() }} Naskah</span>
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                            {{ $types->join(', ') }}
                                        </div>
                                    @else
                                        <span class="badge bg-light text-muted border" style="font-size: 0.72rem;">0 Naskah</span>
                                    @endif
                                </td>

                                <!-- 7. Status Kemitraan -->
                                <td class="text-center">
                                    @if ($hasActive)
                                        <span class="badge badge-soft-success border border-success-subtle py-1 px-1.5 d-inline-block text-nowrap fw-semibold" style="font-size: 0.72rem;"><i class="bi bi-check-circle-fill me-1"></i>Aktif / Sah</span>
                                    @elseif ($hasWarning)
                                        <span class="badge badge-soft-warning border border-warning-subtle py-1 px-1.5 d-inline-block text-nowrap fw-semibold" style="font-size: 0.72rem;"><i class="bi bi-exclamation-triangle-fill me-1"></i>Peringatan</span>
                                    @elseif ($pDocs->isNotEmpty())
                                        <span class="badge badge-soft-primary border border-primary-subtle py-1 px-1.5 d-inline-block text-nowrap fw-semibold" style="font-size: 0.72rem;"><i class="bi bi-hourglass-split me-1"></i>Dalam Proses</span>
                                    @else
                                        <span class="badge badge-soft-secondary border border-secondary-subtle py-1 px-1.5 d-inline-block text-nowrap fw-semibold" style="font-size: 0.72rem;"><i class="bi bi-journal-check me-1"></i>Terdaftar</span>
                                    @endif
                                </td>

                                <!-- 8. Aksi -->
                                <td class="text-center">
                                    <div class="d-inline-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <button type="button" class="btn btn-partner-profile btn-sm px-2 fw-semibold partner-action-btn gap-1 js-open-partner-profile" data-partner-id="{{ $partner->id }}" style="font-size: 0.75rem;" title="Lihat Profil &amp; Riwayat Dokumen">
                                            <i class="bi bi-eye"></i><span>Profil</span>
                                        </button>
                                        <div class="dropdown">
                                            <button class="btn btn-outline-secondary btn-sm px-1.5 shadow-2xs partner-action-btn" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" style="font-size: 0.75rem;" title="Opsi Tindakan Lainnya" aria-label="Opsi tindakan untuk {{ $partner->name }}">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 small py-1" style="font-size: 0.78rem; min-width: 175px;">
                                                @if ($canManageMenu2)
                                                    <li>
                                                        <button type="button" class="dropdown-item py-1.5 px-3 text-dark d-flex align-items-center gap-2 js-open-partner-edit" data-partner-id="{{ $partner->id }}">
                                                            <i class="bi bi-pencil-square text-warning"></i> Edit Data Mitra
                                                        </button>
                                                    </li>
                                                @endif
                                                @if ($firstDoc)
                                                    <li>
                                                        <a class="dropdown-item py-1.5 px-3 text-primary d-flex align-items-center gap-2" href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $firstDoc->doc_id]) }}">
                                                            <i class="bi bi-box-arrow-up-right"></i> Dokumen Menu 04
                                                        </a>
                                                    </li>
                                                @else
                                                    <li>
                                                        <a class="dropdown-item py-1.5 px-3 text-success d-flex align-items-center gap-2" href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new', 'partner_name' => $partner->name]) }}">
                                                            <i class="bi bi-plus-lg"></i> Ajukan Naskah Baru
                                                        </a>
                                                    </li>
                                                @endif
                                                @if ($canDeletePartner)
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li>
                                                        <form method="POST" action="{{ route('simkerma.delete-partner') }}" class="m-0" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data mitra \'{{ addslashes($partner->name) }}\' dari master data?');">
                                                            @csrf
                                                            <input type="hidden" name="id" value="{{ $partner->id }}">
                                                            <button type="submit" class="dropdown-item py-1.5 px-3 text-danger d-flex align-items-center gap-2">
                                                                <i class="bi bi-trash"></i> Hapus Mitra
                                                            </button>
                                                        </form>
                                                    </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr id="emptyPartnerRow">
                                <td colspan="8" class="text-center py-4 text-muted">Belum ada data mitra terdaftar.</td>
                            </tr>
                        @endforelse
                        <!-- BARIS EMPTY STATE KETIKA PENCARIAN / FILTER TIDAK COCOK -->
                        <tr id="noPartnerMatchRow" style="display: none;">
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="bi bi-search fs-3 d-block mb-1 text-secondary"></i>
                                <div>Tidak ada data mitra yang cocok dengan filter atau kata kunci pencarian.</div>
                                <div class="mt-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm py-1 px-3" onclick="resetPartnerFilters()">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Pencarian
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 4. CARD FOOTER DENGAN KONTROL PAGINATION (KONSISTEN MENU 3) -->
            <div class="card-footer bg-white py-2 px-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span>Menampilkan <strong id="partnerFooterVisibleCount" class="text-dark">{{ $partners->count() }}</strong> mitra</span>
                    <span class="text-secondary">&bull;</span>
                    <div class="d-flex align-items-center gap-1">
                        <span>Tampilkan:</span>
                        <select id="partnerPerPage" class="form-select form-select-sm py-0 px-2" style="width: auto; height: 30px; font-size: 0.76rem;">
                            <option value="15" selected>15</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="ALL">Semua</option>
                        </select>
                        <span>baris</span>
                    </div>
                </div>
                <div id="partnerPaginationWrapper" class="d-flex align-items-center gap-1"></div>
            </div>
        </div>

        {{-- MODAL INPUT MANDIRI DATA MITRA BARU --}}
        <div class="modal fade" id="createPartnerModal" tabindex="-1" aria-labelledby="createPartnerModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <form method="POST" action="{{ route('simkerma.store-partner') }}" id="createPartnerForm" class="d-flex flex-column overflow-hidden h-100">
                        @csrf
                        <div class="modal-header py-3" style="background-color: #0a2140; color: #ffffff;">
                            <div class="d-flex align-items-center gap-2">
                                <div class="p-2 bg-white rounded" style="color: #0a2140;"><i class="bi bi-building-add fs-4"></i></div>
                                <div>
                                    <h6 class="modal-title fw-bold mb-0" id="createPartnerModalLabel" style="color: #ffffff;">Tambah Data Mitra Baru</h6>
                                    <small style="color: #dbeafe;">Pendaftaran Master Data Mitra Kemitraan UNIPAR</small>
                                </div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body p-4 small">
                            @if ($errors->any() && session('open_create_partner_modal'))
                                <div class="alert alert-danger py-2 px-3 mb-3 small">
                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
                                </div>
                            @endif

                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label fw-bold text-dark">Kategori Mitra <span class="text-danger">*</span></label>
                                    <select name="category" id="modal_partner_category" class="form-select form-select-sm" required>
                                        @php $selectedCreateCat = old('category', 'Perguruan Tinggi Dalam Negeri'); @endphp
                                        @foreach (\App\Models\Partner::OFFICIAL_CATEGORIES as $catVal => $catLabel)
                                            <option value="{{ $catVal }}" {{ $selectedCreateCat === $catVal ? 'selected' : '' }}>{{ $catLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label fw-bold text-dark">Nama Lembaga / Instansi Mitra <span class="text-danger">*</span></label>
                                    <div class="hybrid-partner-combobox position-relative" data-combobox-mode="create">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white border-end-0">
                                                <i class="partner-input-icon bi bi-mortarboard-fill text-primary"></i>
                                            </span>
                                            <input type="text" name="name" id="modal_partner_name" class="form-control form-control-sm border-start-0 smart-partner-input"
                                                   value="{{ old('name') }}"
                                                   placeholder="Ketik nama kampus (contoh: Sam Ratulangi, ITB, Parna Raya)..."
                                                   autocomplete="off" required>
                                            <button class="btn btn-outline-secondary btn-clear-partner d-none" type="button" title="Hapus / Reset Pilihan"><i class="bi bi-x-lg"></i></button>
                                        </div>
                                        <!-- Floating Dropdown Suggestions -->
                                        <div class="partner-dropdown-menu shadow-lg bg-white border rounded mt-1 d-none position-absolute w-100" style="z-index: 1060; max-height: 220px; overflow-y: auto;"></div>
                                        <!-- Verified Info Banner -->
                                        <div class="partner-verified-info small mt-1 d-none"></div>
                                        <!-- Helper Tools -->
                                        <div class="d-flex flex-wrap justify-content-between align-items-center mt-1" style="font-size: 0.72rem;">
                                            <small class="partner-mode-desc text-muted"><i class="bi bi-database-check text-success me-1"></i>Direktori PDDikti (4.650+ PT)</small>
                                            <a href="javascript:void(0)" class="text-decoration-none text-primary btn-toggle-manual"><i class="bi bi-pencil-square me-1"></i>Ketik Manual</a>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Cakupan Wilayah</label>
                                    @php $selectedCreateScope = old('scope_coverage', 'Dalam Negeri (Nasional/Lokal)'); @endphp
                                    <select name="scope_coverage" id="modal_partner_scope" class="form-select form-select-sm">
                                        <option value="Dalam Negeri (Nasional/Lokal)" {{ $selectedCreateScope === 'Dalam Negeri (Nasional/Lokal)' ? 'selected' : '' }}>Dalam Negeri (Nasional/Lokal)</option>
                                        <option value="Internasional" {{ $selectedCreateScope === 'Internasional' ? 'selected' : '' }}>Internasional</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Kota / Domisili Kantor</label>
                                    <input type="text" name="city" class="form-control form-control-sm" value="{{ old('city') }}" placeholder="Contoh: Kota Manado / Minahasa Utara">
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Alamat Lengkap Kantor</label>
                                    <textarea name="address" class="form-control form-control-sm" rows="2" placeholder="Contoh: Kawasan Bisnis Megamas Blok 2C No. 15, Jl. Piere Tendean, Kota Manado">{{ old('address') }}</textarea>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Nomor Telepon Kantor Resmi</label>
                                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}" placeholder="Contoh: (0431) 882-9901">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Email Resmi Kemitraan</label>
                                    <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}" placeholder="Contoh: kemitraan@mitra.co.id">
                                </div>

                                <div class="col-12 pt-2 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <h6 class="fw-bold text-primary mb-0" style="font-size: 0.85rem;"><i class="bi bi-person-lines-fill me-1"></i> Data Penanggung Jawab (PIC Mitra)</h6>
                                    <span class="text-muted" style="font-size: 0.72rem;">Kota, Alamat, Telepon, Email, Nama &amp; Kontak PIC menentukan kelengkapan 100%</span>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">Nama PIC Mitra</label>
                                    <input type="text" name="pic_name" class="form-control form-control-sm" value="{{ old('pic_name') }}" placeholder="Contoh: Ir. Dave Kaligis, M.T.">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">Jabatan PIC</label>
                                    <input type="text" name="pic_title" class="form-control form-control-sm" value="{{ old('pic_title') }}" placeholder="Contoh: Manajer Kerja Sama">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">No. WhatsApp / HP PIC</label>
                                    <input type="text" name="pic_contact" class="form-control form-control-sm" value="{{ old('pic_contact') }}" placeholder="Contoh: 0812-4411-9988">
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Deskripsi Profil Lembaga Mitra</label>
                                    <textarea name="profile_desc" class="form-control form-control-sm" rows="2" placeholder="Ringkasan bidang usaha atau fokus kemitraan lembaga...">{{ old('profile_desc') }}</textarea>
                                </div>
                                @if ($canVerifyPartner)
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark">Status Verifikasi Data Mitra</label>
                                        @php $selectedCreateVer = old('status_verification', 'Belum Diverifikasi'); @endphp
                                        <select name="status_verification" class="form-select form-select-sm">
                                            @foreach (\App\Models\Partner::VERIFICATION_STATUSES as $vStat)
                                                <option value="{{ $vStat }}" {{ $selectedCreateVer === $vStat ? 'selected' : '' }}>{{ $vStat }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm fw-semibold shadow-sm">
                                <i class="bi bi-check-circle-fill me-1"></i> Simpan Data Mitra Baru
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- MODAL DINAMIS TUNGGAL MENU 2 (EDIT & PROFIL RIWAYAT MITRA) --}}
        <script id="partnerModalPayloads" type="application/json">@json($partnerPayloads)</script>

        <!-- SHARED MODAL EDIT DATA MITRA -->
        <div class="modal fade" id="sharedPartnerEditModal" tabindex="-1" aria-labelledby="sharedPartnerEditLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <form method="POST" action="{{ route('simkerma.update-partner') }}" class="d-flex flex-column overflow-hidden h-100">
                        @csrf
                        <input type="hidden" name="id" id="spe_id" value="">
                        <div class="modal-header bg-warning py-3 text-dark">
                            <div class="d-flex align-items-center gap-2">
                                <div class="p-2 bg-dark rounded text-warning"><i class="bi bi-pencil-square fs-4"></i></div>
                                <div>
                                    <h6 class="modal-title fw-bold mb-0" id="sharedPartnerEditLabel">Edit Data Mitra</h6>
                                    <small style="color: #343a40;">Sinkronisasi Master Data Mitra ke Seluruh Naskah di SIMKERMA</small>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>

                        <div class="modal-body p-4 small">
                            <div class="alert alert-warning py-2 px-3 mb-3 d-flex align-items-center gap-2" style="font-size: 0.78rem;">
                                <i class="bi bi-exclamation-triangle-fill fs-5 text-dark"></i>
                                <div>
                                    <strong>Integritas Sinkronisasi Otomatis:</strong> Pembaruan nama atau kategori mitra akan disinkronkan ke seluruh dokumen di Menu 1, Menu 3, Menu 4, Menu 5, dan Audit Trail.
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-7">
                                    <label class="form-label fw-bold text-dark">Nama Lembaga / Instansi Mitra <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="spe_name" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-bold text-dark">Kategori Mitra <span class="text-danger">*</span></label>
                                    <select name="category" id="spe_category" class="form-select form-select-sm" required>
                                        @foreach (\App\Models\Partner::OFFICIAL_CATEGORIES as $catVal => $catLabel)
                                            <option value="{{ $catVal }}">{{ $catLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Cakupan Wilayah</label>
                                    <select name="scope_coverage" id="spe_scope_coverage" class="form-select form-select-sm">
                                        <option value="Dalam Negeri (Nasional/Lokal)">Dalam Negeri (Nasional/Lokal)</option>
                                        <option value="Internasional">Internasional</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Kota / Domisili Kantor</label>
                                    <input type="text" name="city" id="spe_city" class="form-control form-control-sm">
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Alamat Lengkap Kantor</label>
                                    <textarea name="address" id="spe_address" class="form-control form-control-sm" rows="2"></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Nomor Telepon Kantor Resmi</label>
                                    <input type="text" name="phone" id="spe_phone" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Email Resmi Kemitraan</label>
                                    <input type="email" name="email" id="spe_email" class="form-control form-control-sm">
                                </div>

                                <div class="col-12 pt-2 border-top">
                                    <h6 class="fw-bold text-primary mb-2" style="font-size: 0.85rem;"><i class="bi bi-person-lines-fill me-1"></i> Data Penanggung Jawab (PIC Mitra)</h6>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">Nama PIC Mitra</label>
                                    <input type="text" name="pic_name" id="spe_pic_name" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">Jabatan PIC</label>
                                    <input type="text" name="pic_title" id="spe_pic_title" class="form-control form-control-sm">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">No. WhatsApp / HP PIC</label>
                                    <input type="text" name="pic_contact" id="spe_pic_contact" class="form-control form-control-sm">
                                </div>

                                <div class="col-md-8">
                                    <label class="form-label fw-bold text-dark">Deskripsi Profil Lembaga Mitra</label>
                                    <textarea name="profile_desc" id="spe_profile_desc" class="form-control form-control-sm" rows="2"></textarea>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">Status Verifikasi Profil</label>
                                    @if ($canVerifyPartner)
                                        <select name="status_verification" id="spe_status_verification" class="form-select form-select-sm">
                                            @foreach (\App\Models\Partner::VERIFICATION_STATUSES as $vStat)
                                                <option value="{{ $vStat }}">{{ $vStat }}</option>
                                            @endforeach
                                        </select>
                                    @else
                                        <input type="text" id="spe_status_verification_ro" class="form-control form-control-sm bg-light" readonly>
                                        <div class="text-muted mt-1" style="font-size: 0.68rem;">Verifikasi dikelola oleh Role LEGAL / ADMIN / MASTER.</div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-warning btn-sm fw-semibold shadow-sm text-dark">
                                <i class="bi bi-save-fill me-1"></i> Perbarui &amp; Sinkronkan Data Mitra
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- SHARED MODAL DETAIL PROFIL & RIWAYAT MITRA -->
        <div class="modal fade" id="sharedPartnerProfileModal" tabindex="-1" aria-labelledby="sharedPartnerProfileLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header bg-dark text-white py-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="p-2 bg-light rounded text-dark"><i class="bi bi-building fs-4"></i></div>
                            <div>
                                <h6 class="modal-title fw-bold mb-0" id="sharedPartnerProfileLabel">-</h6>
                                <small class="text-white-50" id="spp_subtitle">-</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4" id="spp_body">
                        <!-- Diisi dinamis oleh JS -->
                    </div>

                    <div class="modal-footer bg-light py-2 px-3 d-flex justify-content-between">
                        <div class="d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-warning btn-sm fw-semibold text-dark" id="spp_btn_edit">
                                <i class="bi bi-pencil-square me-1"></i> Edit Data Mitra
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()">
                                <i class="bi bi-printer me-1"></i> Cetak Profil Mitra
                            </button>
                            <a href="#" id="spp_btn_new_doc" class="btn btn-outline-primary btn-sm">
                                <i class="bi bi-plus-circle me-1"></i> Ajukan Naskah Baru
                            </a>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            let partnerPayloads = {};
            try {
                const raw = document.getElementById('partnerModalPayloads');
                if (raw && raw.textContent) partnerPayloads = JSON.parse(raw.textContent);
            } catch (e) {}

            function escapePartnerHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getPartnerModal(el) {
                if (!el || typeof bootstrap === 'undefined') return null;
                return bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
            }

            window.openPartnerEditModal = function(partnerId) {
                const p = partnerPayloads[String(partnerId)];
                const modalEl = document.getElementById('sharedPartnerEditModal');
                if (!p || !modalEl) return;

                document.getElementById('sharedPartnerEditLabel').innerText = 'Edit Data Mitra: ' + (p.name || '-');
                document.getElementById('spe_id').value = p.id || '';
                document.getElementById('spe_name').value = p.name || '';

                const catSel = document.getElementById('spe_category');
                if (catSel) {
                    const targetCat = p.category || '';
                    let found = Array.from(catSel.options).some(opt => opt.value === targetCat);
                    if (!found && targetCat) {
                        const legacyOpt = document.createElement('option');
                        legacyOpt.value = targetCat;
                        legacyOpt.text = targetCat + ' (Data Eksisting)';
                        catSel.appendChild(legacyOpt);
                    }
                    catSel.value = targetCat;
                }

                const scopeSel = document.getElementById('spe_scope_coverage');
                if (scopeSel) scopeSel.value = p.scope_coverage || 'Dalam Negeri (Nasional/Lokal)';

                document.getElementById('spe_city').value = p.city || '';
                document.getElementById('spe_address').value = p.address || '';
                document.getElementById('spe_phone').value = p.phone || '';
                document.getElementById('spe_email').value = p.email || '';
                document.getElementById('spe_pic_name').value = p.pic_name || '';
                document.getElementById('spe_pic_title').value = p.pic_title || '';
                document.getElementById('spe_pic_contact').value = p.pic_contact || '';
                document.getElementById('spe_profile_desc').value = p.profile_desc || '';

                const verSel = document.getElementById('spe_status_verification');
                if (verSel) verSel.value = p.status_verification || 'Belum Diverifikasi';
                const verRo = document.getElementById('spe_status_verification_ro');
                if (verRo) verRo.value = p.status_verification || 'Belum Diverifikasi';

                const inst = getPartnerModal(modalEl);
                if (inst) inst.show();
            };

            window.openPartnerProfileModal = function(partnerId) {
                const p = partnerPayloads[String(partnerId)];
                const modalEl = document.getElementById('sharedPartnerProfileModal');
                if (!p || !modalEl) return;

                document.getElementById('sharedPartnerProfileLabel').innerText = p.name || '-';
                document.getElementById('spp_subtitle').innerText = (p.category || '-') + ' \u2022 ' + (p.scope_coverage || '-');
                document.getElementById('spp_btn_new_doc').href = p.new_doc_url || '#';
                document.getElementById('spp_btn_edit').onclick = function() {
                    switchPartnerModal('sharedPartnerProfileModal', 'sharedPartnerEditModal', function() {
                        window.openPartnerEditModal(partnerId);
                    });
                };

                const comp = p.completeness || { filled: 0, total: 6, percent: 0, label: 'Perlu Dilengkapi', missing: [] };
                const verBadgeCls = p.status_verification === 'Terverifikasi Sah'
                    ? 'badge-soft-success border-success-subtle'
                    : (p.status_verification === 'Perlu Pembaruan' ? 'badge-soft-warning border-warning-subtle' : 'badge-soft-secondary border-secondary-subtle');
                const statusBadgeHtml = p.has_active
                    ? '<span class="badge bg-success"><i class="bi bi-check-circle-fill me-1"></i>Terverifikasi Sah &amp; Berjalan</span>'
                    : (p.has_warning
                        ? '<span class="badge bg-warning text-dark"><i class="bi bi-exclamation-triangle-fill me-1"></i>Masa Berlaku Mendekati Ambang Batas</span>'
                        : (p.docs && p.docs.length > 0
                            ? '<span class="badge bg-info text-white"><i class="bi bi-hourglass-split me-1"></i>Dalam Proses Persetujuan</span>'
                            : '<span class="badge bg-secondary"><i class="bi bi-journal-check me-1"></i>Mitra Terdaftar di Sistem</span>'));

                const missingNote = (comp.missing && comp.missing.length > 0)
                    ? `<div class="text-danger mt-1" style="font-size: 0.7rem;"><i class="bi bi-exclamation-circle me-1"></i>Belum lengkap: ${escapePartnerHtml(comp.missing.join(', '))}</div>`
                    : `<div class="text-success mt-1" style="font-size: 0.7rem;"><i class="bi bi-check-circle me-1"></i>Seluruh field identitas, kontak &amp; PIC telah terisi lengkap.</div>`;

                const docBadgeMap = {
                    'DRAFT': 'badge-soft-secondary border border-secondary-subtle',
                    'REVIEW': 'badge-soft-info border border-info-subtle',
                    'VERIFIED': 'badge-soft-primary border border-primary-subtle',
                    'ACTIVE': 'badge-soft-success border border-success-subtle',
                    'WARNING': 'badge-soft-warning border border-warning-subtle',
                    'EXPIRED': 'badge-soft-danger border border-danger-subtle',
                    'CANCELLED': 'bg-dark text-white'
                };
                const docRowsHtml = (p.docs && p.docs.length > 0)
                    ? p.docs.map(function(d) {
                        const bCls = docBadgeMap[d.status] || 'bg-secondary text-white';
                        return `
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark">${escapePartnerHtml(d.doc_number || 'Dalam Proses')}</div>
                                    <span class="badge bg-light text-muted border font-monospace" style="font-size: 0.65rem;">${escapePartnerHtml(d.reg_id)}</span>
                                </td>
                                <td><span class="badge bg-dark" style="font-size: 0.68rem;">${escapePartnerHtml(d.doc_type)}</span></td>
                                <td>
                                    <div class="text-secondary" style="max-width: 220px;">${escapePartnerHtml((d.scope || '-').slice(0, 80))}</div>
                                    <div class="text-muted" style="font-size: 0.68rem;">Unit: ${escapePartnerHtml(d.unit || '-')}</div>
                                </td>
                                <td>
                                    <div>${escapePartnerHtml(d.validity || 'Belum Ditetapkan')}</div>
                                    ${d.date_signed ? `<small class="text-muted" style="font-size: 0.68rem;">TTD: ${escapePartnerHtml(d.date_signed)}</small>` : ''}
                                </td>
                                <td class="text-center"><span class="badge ${bCls} py-1 px-2 fw-bold" style="font-size: 0.7rem;">${escapePartnerHtml(d.status)}</span></td>
                                <td class="text-end">
                                    <a href="${escapePartnerHtml(d.url)}" class="btn btn-outline-dark btn-sm py-0 px-2" style="font-size: 0.68rem;" title="Lihat Detail Dokumen"><i class="bi bi-eye me-1"></i>Detail</a>
                                </td>
                            </tr>
                        `;
                    }).join('')
                    : '<tr><td colspan="6" class="text-center py-3 text-muted">Belum ada naskah kerja sama yang tercatat untuk mitra ini.</td></tr>';

                document.getElementById('spp_body').innerHTML = `
                    <div class="card bg-light border mb-3">
                        <div class="card-header bg-white py-2 px-3 fw-bold small text-primary d-flex flex-wrap justify-content-between align-items-center gap-1">
                            <span><i class="bi bi-info-circle-fill me-1"></i> Identitas &amp; Profil Lembaga Mitra</span>
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge border ${escapePartnerHtml(comp.badge_class || 'badge-soft-secondary')}" style="font-size: 0.65rem;">Kelengkapan: ${comp.filled}/${comp.total} (${comp.percent}%)</span>
                                <span class="badge border ${verBadgeCls}" style="font-size: 0.65rem;">${escapePartnerHtml(p.status_verification)}</span>
                            </div>
                        </div>
                        <div class="card-body p-3 small">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="text-muted fw-bold" style="font-size: 0.72rem;">NAMA INSTANSI RESMI:</div>
                                    <div class="fw-bold text-dark fs-6">${escapePartnerHtml(p.name)}</div>
                                    <div class="mt-2 text-muted fw-bold" style="font-size: 0.72rem;">JENIS &amp; KATEGORI MITRA:</div>
                                    <div><span class="badge bg-light text-dark border">${escapePartnerHtml(p.category || '-')}</span> &bull; ${escapePartnerHtml(p.scope_coverage)}</div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="text-muted fw-bold" style="font-size: 0.72rem;">ALAMAT LENGKAP KANTOR:</div>
                                    <div class="text-dark">${escapePartnerHtml(p.address || (p.city ? ('Kota/Kab: ' + p.city) : 'Belum dilengkapi'))}</div>
                                    <div class="mt-2 text-muted fw-bold" style="font-size: 0.72rem;">KONTAK RESMI PERUSAHAAN / INSTANSI:</div>
                                    <div>
                                        <i class="bi bi-telephone-fill text-primary me-1"></i> ${escapePartnerHtml(p.phone || 'Belum diisi')}<br>
                                        <i class="bi bi-envelope-fill text-danger me-1"></i> ${p.email ? `<a href="mailto:${escapePartnerHtml(p.email)}" class="text-decoration-none">${escapePartnerHtml(p.email)}</a>` : 'Belum diisi'}
                                    </div>
                                </div>
                                <div class="col-12 pt-1 border-top">
                                    <div class="text-muted fw-bold" style="font-size: 0.72rem;">PROFIL &amp; BIDANG OPERASIONAL MITRA:</div>
                                    <div class="text-secondary mt-1">${escapePartnerHtml(p.profile_desc || 'Belum ada deskripsi profil mitra.')}</div>
                                    ${missingNote}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card bg-light border mb-3">
                        <div class="card-header bg-white py-2 px-3 fw-bold small text-dark d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-person-badge-fill text-primary me-1"></i> Penanggung Jawab (PIC Mitra) &amp; Relasi Kampus</span>
                            <span class="badge bg-primary text-white" style="font-size: 0.65rem;">PIC MITRA</span>
                        </div>
                        <div class="card-body p-3 small">
                            <div class="row g-2">
                                <div class="col-sm-6">
                                    <div class="p-2 bg-white rounded border">
                                        <div class="text-muted fw-bold" style="font-size: 0.7rem;">PENANGGUNG JAWAB DARI PIHAK MITRA:</div>
                                        <div class="fw-bold text-dark fs-6 mt-1">${escapePartnerHtml(p.pic_name || 'Belum diisi')}</div>
                                        <div class="text-muted">${escapePartnerHtml(p.pic_title || '-')}</div>
                                        <div class="mt-2">
                                            <span class="badge badge-soft-success border border-success-subtle">
                                                <i class="bi bi-whatsapp me-1"></i> Kontak PIC: ${escapePartnerHtml(p.pic_contact || 'Belum diisi')}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="p-2 bg-white rounded border">
                                        <div class="text-muted fw-bold" style="font-size: 0.7rem;">UNIT PENGUSUL DI UNIPAR:</div>
                                        <div class="fw-bold text-primary mt-1">${(p.units && p.units.length > 0) ? escapePartnerHtml(p.units.join(', ')) : 'Belum Ada Naskah Diajukan'}</div>
                                        <div class="text-muted mt-2" style="font-size: 0.7rem;">Status Kemitraan:</div>
                                        <div>${statusBadgeHtml}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card border mb-0">
                        <div class="card-header bg-white py-2 px-3 fw-bold small text-dark d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-clock-history text-primary me-1"></i> Riwayat Kerja Sama (${p.docs ? p.docs.length : 0} Naskah)</span>
                            <span class="badge bg-dark rounded-pill">${(p.types && p.types.length > 0) ? escapePartnerHtml(p.types.join(', ')) : '0 Dokumen'}</span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0 small" style="font-size: 0.75rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th>No. Registrasi &amp; Surat</th>
                                        <th>Jenis</th>
                                        <th>Ruang Lingkup Kegiatan</th>
                                        <th>Masa Berlaku</th>
                                        <th class="text-center">Status Dokumen</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>${docRowsHtml}</tbody>
                            </table>
                        </div>
                    </div>
                `;

                const inst = getPartnerModal(modalEl);
                if (inst) inst.show();
            };

            const partnerTbody = document.querySelector('#partnerTable tbody');
            const partnerRows = Array.from(document.querySelectorAll('#partnerTable tbody tr.partner-row'));
            const sortableHeaders = document.querySelectorAll('#partnerTable thead th.partner-sortable');
            const noMatchRow = document.getElementById('noPartnerMatchRow');
            const visibleBadge = document.getElementById('partnerVisibleCount');
            const footerVisibleEl = document.getElementById('partnerFooterVisibleCount');
            const perPageSelect = document.getElementById('partnerPerPage');
            const paginationWrapper = document.getElementById('partnerPaginationWrapper');
            const partnerExcelBtn = document.getElementById('btnPartnerExportExcel');
            const partnerActiveFilterBadge = document.getElementById('partnerActiveFilterBadge');

            const PARTNER_STATE_KEY = 'simkerma_partner_state_v1';
            let partnerPage = 1;
            let partnerSortKey = 'name';
            let partnerSortDir = 'asc';

            partnerRows.forEach((r, idx) => r.dataset.origIdx = String(idx));

            function savePartnerState() {
                try {
                    sessionStorage.setItem(PARTNER_STATE_KEY, JSON.stringify({
                        q: document.getElementById('partnerSearchInput')?.value || '',
                        cat: document.getElementById('partnerCategoryFilter')?.value || '',
                        status: document.getElementById('partnerStatusFilter')?.value || '',
                        perPage: perPageSelect ? perPageSelect.value : '15',
                        sortKey: partnerSortKey,
                        sortDir: partnerSortDir,
                        page: partnerPage
                    }));
                } catch (e) {}
            }

            function restorePartnerState() {
                try {
                    const raw = sessionStorage.getItem(PARTNER_STATE_KEY);
                    if (!raw) return;
                    const st = JSON.parse(raw);
                    if (!st || typeof st !== 'object') return;
                    const sEl = document.getElementById('partnerSearchInput');
                    const cEl = document.getElementById('partnerCategoryFilter');
                    const stEl = document.getElementById('partnerStatusFilter');
                    if (sEl && typeof st.q === 'string') sEl.value = st.q;
                    if (cEl && typeof st.cat === 'string') cEl.value = st.cat;
                    if (stEl && typeof st.status === 'string') stEl.value = st.status;
                    if (perPageSelect && st.perPage) perPageSelect.value = st.perPage;
                    if (st.sortKey) partnerSortKey = st.sortKey;
                    if (st.sortDir) partnerSortDir = st.sortDir;
                    if (st.page && Number.isInteger(st.page) && st.page >= 1) partnerPage = st.page;
                } catch (e) {}
            }

            function updatePartnerSortUI() {
                sortableHeaders.forEach(function(th) {
                    const key = th.getAttribute('data-sort-key');
                    const icon = th.querySelector('.partner-sort-icon');
                    th.classList.remove('sort-active');
                    if (icon) icon.className = 'bi partner-sort-icon bi-arrow-down-up';
                    if (key === partnerSortKey) {
                        th.classList.add('sort-active');
                        th.setAttribute('data-sort-dir', partnerSortDir);
                        if (icon) {
                            icon.className = 'bi partner-sort-icon ' + (partnerSortDir === 'desc' ? 'bi-sort-down' : 'bi-sort-up');
                        }
                    } else {
                        th.removeAttribute('data-sort-dir');
                    }
                });
            }

            function renderPartnerPagination(totalPages) {
                if (!paginationWrapper) return;
                if (totalPages <= 1) {
                    paginationWrapper.innerHTML = '';
                    return;
                }
                let html = `<button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 ${partnerPage === 1 ? 'disabled opacity-50' : ''}" data-page="${partnerPage - 1}" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></button>`;
                for (let p = 1; p <= totalPages; p++) {
                    if (p === 1 || p === totalPages || (p >= partnerPage - 1 && p <= partnerPage + 1)) {
                        html += `<button type="button" class="btn btn-sm ${p === partnerPage ? 'btn-primary' : 'btn-outline-secondary'} py-1 px-2 fw-semibold" data-page="${p}" aria-label="Halaman ${p}">${p}</button>`;
                    } else if (p === partnerPage - 2 || p === partnerPage + 2) {
                        html += `<span class="px-1 text-muted">&hellip;</span>`;
                    }
                }
                html += `<button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 ${partnerPage === totalPages ? 'disabled opacity-50' : ''}" data-page="${partnerPage + 1}" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></button>`;
                paginationWrapper.innerHTML = html;

                paginationWrapper.querySelectorAll('button[data-page]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const target = parseInt(this.getAttribute('data-page'), 10);
                        if (!isNaN(target) && target >= 1 && target <= totalPages) {
                            partnerPage = target;
                            window.renderPartnersTable(false);
                        }
                    });
                });
            }

            let lastMatchedPartners = partnerRows;

            window.renderPartnersTable = function(resetPage = false) {
                if (resetPage) partnerPage = 1;

                const query = (document.getElementById('partnerSearchInput')?.value || '').toLowerCase().trim();
                const categoryFilter = (document.getElementById('partnerCategoryFilter')?.value || '').toLowerCase().trim();
                const statusFilter = (document.getElementById('partnerStatusFilter')?.value || '').trim();

                const matched = partnerRows.filter(function(row) {
                    const searchText = (row.getAttribute('data-search') || row.innerText).toLowerCase();
                    const rowCatGroup = (row.getAttribute('data-category-group') || '').toLowerCase().trim();
                    const rowStatus = (row.getAttribute('data-status') || '').trim();
                    const rowVer = (row.getAttribute('data-verification') || '').trim();
                    const rowComplete = row.getAttribute('data-complete') === '1';

                    const matchesQuery = !query || searchText.includes(query);
                    const matchesCat = !categoryFilter || rowCatGroup === categoryFilter;

                    let matchesStatus = true;
                    if (statusFilter) {
                        if (statusFilter.startsWith('VER_')) {
                            matchesStatus = (rowVer === statusFilter.slice(4));
                        } else if (statusFilter === 'COMP_INCOMPLETE') {
                            matchesStatus = !rowComplete;
                        } else {
                            matchesStatus = (rowStatus === statusFilter);
                        }
                    }

                    return matchesQuery && matchesCat && matchesStatus;
                });

                matched.sort(function(a, b) {
                    let cmp = 0;
                    if (partnerSortKey === 'name') {
                        const na = a.dataset.sortName || '';
                        const nb = b.dataset.sortName || '';
                        cmp = partnerSortDir === 'desc' ? nb.localeCompare(na, 'id') : na.localeCompare(nb, 'id');
                    } else if (partnerSortKey === 'completeness') {
                        const ca = parseInt(a.dataset.sortCompleteness || '0', 10);
                        const cb = parseInt(b.dataset.sortCompleteness || '0', 10);
                        cmp = partnerSortDir === 'desc' ? (cb - ca) : (ca - cb);
                    } else if (partnerSortKey === 'docs') {
                        const da = parseInt(a.dataset.sortDocs || '0', 10);
                        const db = parseInt(b.dataset.sortDocs || '0', 10);
                        cmp = partnerSortDir === 'desc' ? (db - da) : (da - db);
                    } else if (partnerSortKey === 'status') {
                        const sa = parseInt(a.dataset.sortStatus || '0', 10);
                        const sb = parseInt(b.dataset.sortStatus || '0', 10);
                        cmp = partnerSortDir === 'desc' ? (sb - sa) : (sa - sb);
                    }
                    return cmp !== 0 ? cmp : parseInt(a.dataset.origIdx, 10) - parseInt(b.dataset.origIdx, 10);
                });

                lastMatchedPartners = matched;
                const activeFilterCount = (query ? 1 : 0) + (categoryFilter ? 1 : 0) + (statusFilter ? 1 : 0);
                if (partnerActiveFilterBadge) {
                    if (activeFilterCount > 0) {
                        partnerActiveFilterBadge.textContent = String(activeFilterCount);
                        partnerActiveFilterBadge.classList.remove('d-none');
                    } else {
                        partnerActiveFilterBadge.classList.add('d-none');
                    }
                }
                const totalMatched = matched.length;
                if (visibleBadge) visibleBadge.textContent = totalMatched;
                if (footerVisibleEl) footerVisibleEl.textContent = totalMatched;
                if (partnerExcelBtn) {
                    const isEmpty = (totalMatched === 0);
                    partnerExcelBtn.disabled = isEmpty;
                    partnerExcelBtn.classList.toggle('opacity-50', isEmpty);
                    partnerExcelBtn.title = isEmpty
                        ? 'Tidak ada data mitra terfilter untuk diekspor'
                        : 'Ekspor Data Mitra Terfilter ke Excel';
                }

                if (totalMatched === 0) {
                    partnerRows.forEach(r => r.style.display = 'none');
                    if (noMatchRow) noMatchRow.style.display = '';
                    if (paginationWrapper) paginationWrapper.innerHTML = '';
                    savePartnerState();
                    return;
                }

                if (noMatchRow) noMatchRow.style.display = 'none';

                if (partnerTbody) {
                    matched.forEach(r => partnerTbody.appendChild(r));
                    if (noMatchRow) partnerTbody.appendChild(noMatchRow);
                }

                const perPageVal = perPageSelect ? perPageSelect.value : '15';
                const perPage = (perPageVal === 'ALL') ? totalMatched : parseInt(perPageVal, 10);
                const totalPages = Math.ceil(totalMatched / perPage) || 1;
                if (partnerPage > totalPages) partnerPage = totalPages;

                const startIdx = (partnerPage - 1) * perPage;
                const endIdx = startIdx + perPage;

                partnerRows.forEach(r => r.style.display = 'none');
                matched.forEach(function(row, idx) {
                    const visible = (idx >= startIdx && idx < endIdx);
                    row.style.display = visible ? '' : 'none';
                    const numCell = row.querySelector('.partner-row-num');
                    if (numCell) numCell.textContent = String(idx + 1);
                });

                renderPartnerPagination(totalPages);
                if (typeof window.syncPartnerQuickChips === 'function') {
                    window.syncPartnerQuickChips();
                }
                savePartnerState();
            };

            const quickChipBtns = Array.from(document.querySelectorAll('#partnerQuickChipsBar .partner-sector-chip'));
            window.syncPartnerQuickChips = function() {
                if (!quickChipBtns.length) return;
                const qVal = (document.getElementById('partnerSearchInput')?.value || '').trim();
                const catVal = (document.getElementById('partnerCategoryFilter')?.value || '').trim();
                const stVal = (document.getElementById('partnerStatusFilter')?.value || '').trim();

                quickChipBtns.forEach(function(btn) {
                    const tp = btn.getAttribute('data-chip-type');
                    const val = btn.getAttribute('data-chip-value') || '';
                    let isAct = false;
                    if (tp === 'ALL') {
                        isAct = !qVal && !catVal && !stVal;
                    } else if (tp === 'CAT') {
                        isAct = (catVal.toLowerCase() === val.toLowerCase());
                    } else if (tp === 'INCOMPLETE') {
                        isAct = (stVal === 'COMP_INCOMPLETE');
                    }
                    btn.classList.toggle('active', isAct);
                });
            };

            quickChipBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const tp = btn.getAttribute('data-chip-type');
                    const val = btn.getAttribute('data-chip-value') || '';
                    const cEl = document.getElementById('partnerCategoryFilter');
                    const stEl = document.getElementById('partnerStatusFilter');
                    const sEl = document.getElementById('partnerSearchInput');

                    if (tp === 'ALL') {
                        if (sEl) sEl.value = '';
                        if (cEl) cEl.value = '';
                        if (stEl) stEl.value = '';
                    } else if (tp === 'CAT') {
                        if (cEl) cEl.value = (cEl.value.toLowerCase() === val.toLowerCase()) ? '' : val;
                        if (stEl && stEl.value === 'COMP_INCOMPLETE') stEl.value = '';
                    } else if (tp === 'INCOMPLETE') {
                        if (stEl) stEl.value = (stEl.value === 'COMP_INCOMPLETE') ? '' : 'COMP_INCOMPLETE';
                    }
                    window.renderPartnersTable(true);
                });
            });

            window.filterPartnersTable = function() {
                window.renderPartnersTable(true);
            };

            window.resetPartnerFilters = function() {
                const searchInput = document.getElementById('partnerSearchInput');
                const catFilter = document.getElementById('partnerCategoryFilter');
                const statFilter = document.getElementById('partnerStatusFilter');

                if (searchInput) searchInput.value = '';
                if (catFilter) catFilter.value = '';
                if (statFilter) statFilter.value = '';
                partnerSortKey = 'name';
                partnerSortDir = 'asc';
                partnerPage = 1;
                updatePartnerSortUI();
                try { sessionStorage.removeItem(PARTNER_STATE_KEY); } catch (e) {}
                window.renderPartnersTable(true);
            };

            window.exportFilteredPartnersToExcel = function() {
                if (!lastMatchedPartners || !lastMatchedPartners.length) return;
                const headers = [
                    'No.',
                    'Nama Mitra',
                    'Kota / Domisili',
                    'Cakupan Wilayah',
                    'Nama PIC',
                    'Kontak PIC',
                    'Kategori Resmi',
                    'Status Verifikasi',
                    'Kelengkapan Data',
                    'Unit Terkait UNIPAR',
                    'Lingkup Kerja Sama',
                    'Jumlah Naskah',
                    'Jenis Dokumen',
                    'Status Kemitraan'
                ];
                const rows = lastMatchedPartners.map(function(row, idx) {
                    const ds = row.dataset;
                    return [
                        idx + 1,
                        ds.exportName || '-',
                        ds.exportCity || '-',
                        ds.exportScopeCoverage || '-',
                        ds.exportPicName || '-',
                        ds.exportPicContact || '-',
                        ds.exportCategory || '-',
                        ds.exportVerification || '-',
                        ds.exportCompleteness || '-',
                        ds.exportUnits || '-',
                        ds.exportDocScope || '-',
                        ds.exportDocCount || '0',
                        ds.exportDocTypes || '-',
                        ds.exportStatus || '-'
                    ];
                });

                const today = new Date().toISOString().slice(0, 10);
                const filterParts = [];
                if (searchInput && searchInput.value.trim()) filterParts.push('Kata kunci: "' + searchInput.value.trim() + '"');
                if (catFilter && catFilter.value) filterParts.push('Kategori: ' + catFilter.value);
                if (verFilter && verFilter.value) filterParts.push('Verifikasi: ' + verFilter.value);
                if (scopeFilter && scopeFilter.value) filterParts.push('Lingkup: ' + scopeFilter.value);

                window.SimkermaXlsxExporter.exportWorkbook({
                    filename: `Data_Master_Mitra_${today}.xlsx`,
                    name: 'Master Mitra',
                    title: 'DAFTAR DATA MASTER MITRA KERJA SAMA (DIREKTORI INSTANSI)',
                    subtitle: filterParts.length ? ('Filter: ' + filterParts.join(' • ')) : 'Filter: Semua Mitra Terdaftar',
                    headers: headers,
                    rows: rows,
                    forceTextCols: [5, 12]
                });
            };

            sortableHeaders.forEach(function(th) {
                function triggerPartnerSort() {
                    const key = th.getAttribute('data-sort-key');
                    if (partnerSortKey === key) {
                        partnerSortDir = (partnerSortDir === 'desc') ? 'asc' : 'desc';
                    } else {
                        partnerSortKey = key;
                        partnerSortDir = (key === 'name') ? 'asc' : 'desc';
                    }
                    updatePartnerSortUI();
                    window.renderPartnersTable(true);
                }
                th.addEventListener('click', triggerPartnerSort);
                th.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        triggerPartnerSort();
                    }
                });
            });

            if (perPageSelect) {
                perPageSelect.addEventListener('change', function() {
                    window.renderPartnersTable(true);
                });
            }

            if (partnerTbody) {
                partnerTbody.addEventListener('click', function(e) {
                    const profBtn = e.target.closest('.js-open-partner-profile');
                    if (profBtn) {
                        window.openPartnerProfileModal(profBtn.getAttribute('data-partner-id'));
                        return;
                    }
                    const editBtn = e.target.closest('.js-open-partner-edit');
                    if (editBtn) {
                        window.openPartnerEditModal(editBtn.getAttribute('data-partner-id'));
                    }
                });
            }

            restorePartnerState();
            const partnerUrlParams = new URLSearchParams(window.location.search);
            const urlPartnerQuery = partnerUrlParams.get('partner_q');
            const urlPartnerCat = partnerUrlParams.get('partner_cat');
            const urlPartnerStatus = partnerUrlParams.get('partner_status');
            const urlEditPartnerId = partnerUrlParams.get('edit_partner');
            const urlOpenCreate = partnerUrlParams.get('open_create');
            const hasPartnerDeepFilter = Boolean(urlPartnerQuery || urlPartnerCat || urlPartnerStatus);
            if (hasPartnerDeepFilter) {
                const sEl = document.getElementById('partnerSearchInput');
                const cEl = document.getElementById('partnerCategoryFilter');
                const stEl = document.getElementById('partnerStatusFilter');
                if (sEl) sEl.value = urlPartnerQuery || '';
                if (cEl) cEl.value = urlPartnerCat || '';
                if (stEl) stEl.value = urlPartnerStatus || '';
                partnerPage = 1;
            }
            updatePartnerSortUI();
            window.renderPartnersTable(hasPartnerDeepFilter);
            if (urlEditPartnerId && typeof window.openPartnerEditModal === 'function') {
                setTimeout(function() {
                    window.openPartnerEditModal(urlEditPartnerId);
                }, 120);
            } else if (urlOpenCreate === '1') {
                setTimeout(function() {
                    const createEl = document.getElementById('createPartnerModal');
                    if (createEl && window.bootstrap && bootstrap.Modal) {
                        (bootstrap.Modal.getInstance(createEl) || new bootstrap.Modal(createEl)).show();
                    }
                }, 120);
            }
            if ((hasPartnerDeepFilter || urlEditPartnerId || urlOpenCreate) && window.history && typeof window.history.replaceState === 'function') {
                ['partner_q', 'partner_cat', 'partner_status', 'edit_partner', 'open_create'].forEach(function(k) {
                    partnerUrlParams.delete(k);
                });
                const nextQs = partnerUrlParams.toString();
                window.history.replaceState({}, '', window.location.pathname + (nextQs ? ('?' + nextQs) : ''));
            }

            // Pintasan keyboard '/' untuk langsung fokus ke kotak pencarian mitra
            document.addEventListener('keydown', function(e) {
                if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
                const tag = (document.activeElement?.tagName || '').toUpperCase();
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || document.activeElement?.isContentEditable) return;
                const searchEl = document.getElementById('partnerSearchInput');
                if (searchEl && searchEl.offsetParent !== null) {
                    e.preventDefault();
                    searchEl.focus();
                    searchEl.select();
                }
            });
        });

        function switchPartnerModal(closeModalId, openModalId, onReady) {
            const closeEl = document.getElementById(closeModalId);
            const openEl = document.getElementById(openModalId);
            if (!closeEl || !openEl) return;

            const closeInst = bootstrap.Modal.getInstance(closeEl);
            if (closeInst) {
                const handler = function() {
                    closeEl.removeEventListener('hidden.bs.modal', handler);
                    if (typeof onReady === 'function') onReady();
                    else (bootstrap.Modal.getInstance(openEl) || new bootstrap.Modal(openEl)).show();
                };
                closeEl.addEventListener('hidden.bs.modal', handler);
                closeInst.hide();
            } else {
                if (typeof onReady === 'function') onReady();
                else (bootstrap.Modal.getInstance(openEl) || new bootstrap.Modal(openEl)).show();
            }
        }
        </script>
        @endpush

    {{-- ===================================================================================== --}}
    {{-- 3. PENGELOLAAN DOKUMEN KERJA SAMA (REPOSITORI ARSIP DINAMIS DARI MYSQL)               --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 3)
        @if ($isViewingDetail && $currentDoc)
            @include('simkerma.partials.document-detail', ['detailOriginMenu' => 3])
        @else
        @php
            $mouCount = $documents->filter(fn($d) => stripos($d->doc_type, 'MoU') !== false)->count();
            $moaCount = $documents->filter(fn($d) => stripos($d->doc_type, 'MoA') !== false)->count();
            $iaCount = $documents->filter(fn($d) => stripos($d->doc_type, 'IA') !== false)->count();
            $legacyCount = $documents->filter(fn($d) => $d->is_legacy || stripos($d->track, 'Lampau') !== false || stripos($d->track, 'legacy') !== false)->count();

            $repoUnits = $documents->pluck('unit')->filter(fn($v) => trim((string)$v) !== '')->unique()->sort()->values();
            $repoCategories = $documents->pluck('partner_category')->filter(fn($v) => trim((string)$v) !== '')->unique()->sort()->values();
            $repoYears = $documents->map(function($d) {
                $dt = $d->date_signed ?: ($d->date_approved ?: $d->created_at);
                return $dt ? $dt->format('Y') : null;
            })->filter()->unique()->sortDesc()->values();

            $resolvePublicDocFile = function (?string $relPath): ?array {
                if (empty($relPath)) return null;
                $p1 = public_path($relPath);
                if (file_exists($p1) && is_file($p1)) {
                    $b = @filesize($p1) ?: 0;
                    return [
                        'url' => asset($relPath),
                        'name' => basename($relPath),
                        'size_bytes' => $b,
                        'size_text' => $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024, 0) . ' KB',
                    ];
                }
                $p2 = public_path('uploads/documents/' . $relPath);
                if (file_exists($p2) && is_file($p2)) {
                    $b = @filesize($p2) ?: 0;
                    return [
                        'url' => asset('uploads/documents/' . $relPath),
                        'name' => basename($relPath),
                        'size_bytes' => $b,
                        'size_text' => $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024, 0) . ' KB',
                    ];
                }
                return null;
            };

            $repoStatsSigned = 0;
            $repoStatsDraftOnly = 0;
            $repoStatsProposal = 0;
            $repoStatsReport = 0;
            $repoStatsNoMain = 0;
            $repoPayloads = [];
            $repoDocIdMap = [];
        @endphp

        <div class="card card-wireframe shadow-sm border mb-4">
            <!-- KONSOL FILTER & TAB KATEGORI DOKUMEN -->
            <div class="repo-filter-bar">
                <div class="d-flex flex-wrap align-items-end justify-content-between gap-2">
                    <!-- Tab Kategori Dokumen (Menempel ke Border Bawah + Scroll Horizontal Mobile) -->
                    <ul class="nav nav-tabs small fw-semibold flex-nowrap" id="repoTabs" style="white-space: nowrap; max-width: 100%;">
                        <li class="nav-item">
                            <button class="nav-link active repo-tab-btn" data-type="ALL">
                                Semua ({{ $documents->count() }})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link repo-tab-btn" data-type="MoU">
                                <span class="repo-type-dot" style="background-color: #5156be;"></span>MoU ({{ $mouCount }})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link repo-tab-btn" data-type="MoA">
                                <span class="repo-type-dot" style="background-color: #0d9488;"></span>PKS / MoA ({{ $moaCount }})
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link repo-tab-btn" data-type="IA">
                                <span class="repo-type-dot" style="background-color: #7e22ce;"></span>IA ({{ $iaCount }})
                            </button>
                        </li>
                    </ul>

                    <!-- Pencarian & Tombol Kontrol Lanjutan (Tinggi Seragam 31px) -->
                    <div class="repo-controls d-flex align-items-center gap-2 flex-wrap">
                        <div class="input-group input-group-sm repo-search-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="bi bi-search"></i>
                            </span>
                            <input type="text" id="repoSearchInput" class="form-control border-start-0 border-end-0" placeholder="Cari nomor, mitra, berkas... (Tekan /)" autocomplete="off">
                            <button class="btn btn-outline-secondary border-start-0 d-none" type="button" id="btnRepoClearSearch" title="Hapus Pencarian" aria-label="Hapus Pencarian">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-repo-xs d-inline-flex align-items-center gap-1 bg-white" id="btnToggleRepoAdvancedFilter" style="height: 31px;" title="Filter Lanjutan (Unit, Kategori, Tahun, Kelengkapan Berkas, Status)">
                            <i class="bi bi-funnel"></i><span>Filter</span>
                            <span class="badge bg-primary text-white d-none" id="repoActiveFilterBadge" style="font-size: 0.72rem; padding: 2px 5px;">0</span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-repo-xs d-inline-flex align-items-center gap-1 bg-white d-none" id="btnRepoResetInline" onclick="resetRepoFilters()" style="height: 31px;" title="Reset Semua Filter">
                            <i class="bi bi-arrow-counterclockwise"></i><span>Reset</span>
                        </button>
                        <button type="button" class="btn btn-success btn-sm btn-repo-xs d-inline-flex align-items-center gap-1 text-white" id="btnRepoExportExcel" onclick="exportFilteredRepoToExcel()" style="height: 31px;" title="Ekspor Data Terfilter ke Excel">
                            <i class="bi bi-file-earmark-excel"></i><span>Excel</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- PANEL FILTER LANJUTAN (COLLAPSIBLE) -->
            <div class="px-3 py-2 bg-white border-bottom" id="repoAdvancedFilterPanel">
                <div class="row g-2 align-items-end">
                    <div class="col-6 col-md-3">
                        <label class="form-label mb-1 text-muted fw-semibold" style="font-size: 0.72rem;">Unit / Fakultas Pengusul</label>
                        <select id="repoUnitFilter" class="form-select form-select-sm" style="font-size: 0.78rem;">
                            <option value="ALL">Semua Unit / Fakultas</option>
                            @foreach ($repoUnits as $uName)
                                <option value="{{ strtolower(trim($uName)) }}">{{ $uName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label mb-1 text-muted fw-semibold" style="font-size: 0.72rem;">Kategori Mitra</label>
                        <select id="repoCategoryFilter" class="form-select form-select-sm" style="font-size: 0.78rem;">
                            <option value="ALL">Semua Kategori</option>
                            @foreach ($repoCategories as $catName)
                                <option value="{{ strtolower(trim($catName)) }}">{{ $catName }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label mb-1 text-muted fw-semibold" style="font-size: 0.72rem;">Tahun TTD</label>
                        <select id="repoYearFilter" class="form-select form-select-sm" style="font-size: 0.78rem;">
                            <option value="ALL">Semua Tahun</option>
                            @foreach ($repoYears as $yr)
                                <option value="{{ $yr }}">{{ $yr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-md-2">
                        <label class="form-label mb-1 text-muted fw-semibold" style="font-size: 0.72rem;">Kelengkapan Berkas</label>
                        <select id="repoFileFilter" class="form-select form-select-sm" style="font-size: 0.78rem;">
                            <option value="ALL">Semua Berkas</option>
                            <option value="HAS_SIGNED">Naskah Sah (PDF Signed)</option>
                            <option value="DRAFT_ONLY">Baru Naskah Draf</option>
                            <option value="HAS_FILE">Semua Naskah Utama (Draf / Sah)</option>
                            <option value="NO_MAIN_FILE">Belum Ada Naskah Utama</option>
                            <option value="HAS_PROPOSAL">Ada Proposal / Rencana</option>
                            <option value="HAS_SUPPORTING">Ada Dokumen Pendukung</option>
                            <option value="HAS_REPORT">Ada Laporan Pelaksanaan</option>
                            <option value="NO_FILE">Kosong Total (Tanpa Berkas)</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <label class="form-label mb-1 text-muted fw-semibold" style="font-size: 0.72rem;">Status Dokumen</label>
                        <select id="repoStatusFilter" class="form-select form-select-sm" style="font-size: 0.78rem;" title="Filter berdasarkan status dokumen">
                            <option value="ALL">Semua Status</option>
                            <option value="ACTIVE">Aktif (ACTIVE)</option>
                            <option value="WARNING">Peringatan</option>
                            <option value="EXPIRED">Kedaluwarsa</option>
                            <option value="VERIFIED">Terverifikasi</option>
                            <option value="REVIEW">Telaah</option>
                            <option value="DRAFT">Draf</option>
                            <option value="CANCELLED">Dibatalkan</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- ISI UTAMA CARD (TERINSPIRASI BINGKAI CARD-BODY & TABEL KLASIK MENU 4) -->
            <div class="card-body">
                <!-- RINGKASAN CEPAT KELENGKAPAN ARSIP & BADGE TOTAL ALA MENU 4 -->
                <div class="mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2 small" id="repoCompletenessStrip">
                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <span class="text-muted fw-semibold me-1" style="font-size: 0.75rem;">Ringkasan Arsip:</span>
                        <button type="button" class="btn btn-sm repo-kpi-chip border btn-repo-xs d-inline-flex align-items-center gap-1 js-quick-file-filter" data-file-filter="HAS_SIGNED" title="Filter dokumen yang sudah memiliki Naskah Sah PDF">
                            <span class="badge badge-soft-success py-0.5 px-1.5" id="kpiSignedCount" style="font-size: 0.72rem;">0</span>
                            <span>Naskah Sah</span>
                        </button>
                        <button type="button" class="btn btn-sm repo-kpi-chip border btn-repo-xs d-inline-flex align-items-center gap-1 js-quick-file-filter" data-file-filter="DRAFT_ONLY" title="Filter dokumen yang baru memiliki berkas draf">
                            <span class="badge badge-soft-primary py-0.5 px-1.5" id="kpiDraftCount" style="font-size: 0.72rem;">0</span>
                            <span>Baru Draf</span>
                        </button>
                        <button type="button" class="btn btn-sm repo-kpi-chip border btn-repo-xs d-inline-flex align-items-center gap-1 js-quick-file-filter" data-file-filter="HAS_PROPOSAL" title="Filter dokumen yang memiliki Proposal atau Rencana Kegiatan">
                            <span class="badge badge-soft-info py-0.5 px-1.5" id="kpiProposalCount" style="font-size: 0.72rem;">0</span>
                            <span>Ada Proposal/TOR</span>
                        </button>
                        <button type="button" class="btn btn-sm repo-kpi-chip border btn-repo-xs d-inline-flex align-items-center gap-1 js-quick-file-filter" data-file-filter="HAS_REPORT" title="Filter dokumen yang memiliki Laporan Pelaksanaan">
                            <span class="badge badge-soft-success py-0.5 px-1.5" id="kpiReportCount" style="font-size: 0.72rem;">0</span>
                            <span>Ada Laporan</span>
                        </button>
                        <button type="button" class="btn btn-sm repo-kpi-chip border btn-repo-xs d-inline-flex align-items-center gap-1 js-quick-file-filter" data-file-filter="NO_MAIN_FILE" title="Filter dokumen yang belum memiliki naskah utama (PDF/DOCX)">
                            <span class="badge badge-soft-warning py-0.5 px-1.5" id="kpiNoMainCount" style="font-size: 0.72rem;">0</span>
                            <span>Tanpa Naskah Utama</span>
                        </button>
                    </div>
                    <div>
                        <span class="badge bg-light text-dark border px-3 py-2 fw-semibold">
                            Total: <span id="repoVisibleCountTop" class="fw-bold text-primary">{{ $documents->count() }}</span> Dokumen
                        </span>
                    </div>
                </div>

                <!-- TABEL REPOSITORI DOKUMEN DINAMIS -->
                <div class="table-responsive" style="border: 0;">
                    <table class="w-100 table table-bordered table-striped table-hover table-sm align-middle mb-0" id="repoTable">
                        <colgroup>
                            <col style="width: 17%;">
                            <col style="width: 26%;">
                            <col style="width: 14%;">
                            <col style="width: 15%;">
                            <col style="width: 16%;">
                            <col style="width: 12%;">
                        </colgroup>
                        <thead class="table-light">
                        <tr>
                            <th class="repo-sortable" data-sort-key="doc_number" tabindex="0" role="button" title="Klik untuk mengurutkan berdasarkan Nomor Dokumen">Nomor &amp; Jenis <i class="bi bi-arrow-down-up repo-sort-icon"></i></th>
                            <th class="repo-sortable" data-sort-key="title" tabindex="0" role="button" title="Klik untuk mengurutkan berdasarkan Judul Kerja Sama (A-Z / Z-A)">Judul Kerja Sama &amp; Mitra <i class="bi bi-arrow-down-up repo-sort-icon"></i></th>
                            <th class="repo-sortable sort-active" data-sort-key="date" data-sort-dir="desc" tabindex="0" role="button" title="Klik untuk mengurutkan Tanggal TTD (Terbaru / Terlama)">TTD &amp; Durasi <i class="bi bi-sort-down repo-sort-icon"></i></th>
                            <th>Penandatangan</th>
                            <th class="repo-sortable" data-sort-key="audit" tabindex="0" role="button" title="Klik untuk mengurutkan berdasarkan Jumlah Riwayat">Berkas &amp; Audit <i class="bi bi-arrow-down-up repo-sort-icon"></i></th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($documents as $doc)
                            @php
                                $statusMeta = match($doc->status) {
                                    'DRAFT' => ['Draf', 'badge-soft-secondary'],
                                    'REVIEW' => ['Telaah', 'badge-soft-info'],
                                    'VERIFIED' => ['Terverifikasi', 'badge-soft-primary'],
                                    'ACTIVE' => ['Aktif', 'badge-soft-success'],
                                    'WARNING' => ['Peringatan', 'badge-soft-warning text-dark'],
                                    'EXPIRED' => ['Kedaluwarsa', 'badge-soft-danger'],
                                    'CANCELLED' => ['Dibatalkan', 'bg-dark text-white'],
                                    default => [$doc->status, 'badge-soft-secondary']
                                };
                                $statusLabel = $statusMeta[0];
                                $statusBadgeClass = $statusMeta[1];

                                $docTypeMeta = $doc->doc_type_badge_meta;
                                $docTypeBadgeClass = $docTypeMeta['class'];
                                $docTypeIcon = $docTypeMeta['icon'];
                                $docTypeTooltip = $docTypeMeta['tooltip'];

                                // Verifikasi fisik berkas utama (signed_file -> draft_file -> docx_path)
                                $signedInfo = $resolvePublicDocFile($doc->signed_file);
                                $draftInfo = $resolvePublicDocFile($doc->draft_file);
                                $docxInfo = $resolvePublicDocFile($doc->docx_path);

                                $primaryFileInfo = $signedInfo ?: ($draftInfo ?: $docxInfo);
                                $hasRealFile = ($primaryFileInfo !== null);
                                $hasSignedFile = ($signedInfo !== null);

                                if ($signedInfo) {
                                    $primaryFileShort = 'PDF Sah';
                                    $primaryFileIcon = 'bi-file-earmark-pdf-fill text-success';
                                    $repoStatsSigned++;
                                } elseif ($draftInfo) {
                                    $primaryFileShort = 'Draf PDF';
                                    $primaryFileIcon = 'bi-file-earmark-pdf-fill text-danger';
                                    $repoStatsDraftOnly++;
                                } elseif ($docxInfo) {
                                    $primaryFileShort = 'Draf DOCX';
                                    $primaryFileIcon = 'bi-file-earmark-word-fill text-primary';
                                    $repoStatsDraftOnly++;
                                } else {
                                    $primaryFileShort = '-';
                                    $primaryFileIcon = 'bi-file-earmark';
                                    $repoStatsNoMain++;
                                }

                                // Normalisasi Penandatangan Pihak I (hindari duplikasi jabatan seperti "Rektor Universitas Parna Raya" + "Rektor")
                                $signer1 = trim((string)($doc->first_party_signer ?: 'Rektor UNIPAR'));
                                $pos1 = trim((string)($doc->first_party_position ?: ''));
                                $showPos1 = ($pos1 !== '' && stripos($signer1, $pos1) === false);

                                $signer2 = trim((string)($doc->second_party_signer ?: ('Pimpinan ' . $doc->partner_name)));
                                $isLegacyDoc = ($doc->is_legacy || stripos((string)$doc->track, 'Lampau') !== false || stripos((string)$doc->track, 'legacy') !== false);
                                $docDateRef = $doc->date_signed ?: ($doc->date_approved ?: $doc->created_at);
                                $docYearAttr = $docDateRef ? $docDateRef->format('Y') : '';
                                $docSortTs = $docDateRef ? $docDateRef->timestamp : 0;
                                $docEndTs = $doc->end_date ? $doc->end_date->timestamp : 9999999999;

                                // Hitung kelengkapan lampiran multi-berkas (Proposal, Rencana, Pendukung, Laporan)
                                $extraActReports = $doc->activities->filter(fn($a) => !empty($a->evidence_file) && !$doc->attachments->contains('file_path', $a->evidence_file));
                                $totalAttachments = $doc->attachments->count() + $extraActReports->count();
                                $hasProposal = $doc->attachments->whereIn('category', ['PROPOSAL', 'RENCANA_KEGIATAN'])->isNotEmpty();
                                $hasSupporting = $doc->attachments->where('category', 'DOKUMEN_PENDUKUNG')->isNotEmpty();
                                $hasReport = ($doc->attachments->where('category', 'LAPORAN_PELAKSANAAN')->isNotEmpty() || $extraActReports->isNotEmpty());

                                if ($hasProposal) $repoStatsProposal++;
                                if ($hasReport) $repoStatsReport++;

                                $docNumDisplay = (!empty($doc->doc_number) && $doc->doc_number !== '-') ? $doc->doc_number : '-';
                                $partnerNumDisplay = (!empty($doc->partner_doc_number) && $doc->partner_doc_number !== '-') ? $doc->partner_doc_number : '-';
                                $dateDisplay = $doc->date_signed ? $doc->date_signed->translatedFormat('d M Y') : ($doc->date_approved ? $doc->date_approved->translatedFormat('d M Y') : 'Draf Formal');
                                $validityDisplay = $doc->validity ?: '1 Tahun';
                                $endDateDisplay = $doc->end_date ? $doc->end_date->translatedFormat('d M Y') : '-';

                                // Teks indeks pencarian gabungan (mencakup doc_id, reg_id, nomor, judul, mitra, penandatangan, dan nama lampiran)
                                $attachmentNamesStr = $doc->attachments->map(fn($a) => trim(($a->title ?: '') . ' ' . ($a->original_name ?: '') . ' ' . ($a->category_label ?: '')))->implode(' ');
                                $extraActStr = $extraActReports->map(fn($e) => trim(($e->activity_name ?: '') . ' ' . basename((string)$e->evidence_file)))->implode(' ');
                                $searchIndex = strtolower(trim(implode(' ', [
                                    $doc->doc_id,
                                    $doc->reg_id,
                                    $doc->doc_number,
                                    $doc->partner_doc_number,
                                    $doc->doc_type,
                                    $doc->title,
                                    $doc->scope,
                                    $doc->partner_name,
                                    $doc->partner_category,
                                    $doc->unit,
                                    $signer1,
                                    $pos1,
                                    $signer2,
                                    $doc->second_party_position,
                                    $attachmentNamesStr,
                                    $extraActStr,
                                ])));

                                // Susun payload JSON ringan untuk modal dinamis bersama
                                $isInReviewOrSignLockSrm = in_array($doc->status, ['REVIEW', 'VERIFIED', 'LEGAL_REVIEW', 'APPROVED'], true);
                                $canManageSrmFiles = !$isInReviewOrSignLockSrm && (
                                    in_array($activeRole, ['MASTER', 'ADMIN'], true)
                                    || ($activeRole === 'UNIT' && $doc->status === 'DRAFT' && (!auth()->check() || $doc->belongsToUnitUser(auth()->user())))
                                );
                                $repoDocIdMap[$doc->doc_id] = $doc->id;
                                $repoPayloads[$doc->id] = [
                                    'id' => $doc->id,
                                    'doc_id' => $doc->doc_id,
                                    'status' => $doc->status,
                                    'can_manage_files' => $canManageSrmFiles,
                                    'is_review_sign_lock' => $isInReviewOrSignLockSrm,
                                    'doc_type' => $doc->doc_type,
                                    'doc_number' => $docNumDisplay !== '-' ? $docNumDisplay : $doc->doc_id,
                                    'partner_name' => $doc->partner_name,
                                    'detail_url' => route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]),
                                    'draft_file' => $draftInfo,
                                    'docx_file' => $docxInfo,
                                    'signed_file' => $signedInfo,
                                    'attachments' => $doc->attachments->map(function($att) {
                                        $fileFull = $att->file_path ? public_path($att->file_path) : null;
                                        $exists = ($fileFull && file_exists($fileFull) && is_file($fileFull));
                                        return [
                                            'id' => $att->id,
                                            'category' => $att->category,
                                            'category_label' => $att->category_label,
                                            'title' => $att->title ?: $att->original_name,
                                            'original_name' => $att->original_name,
                                            'size_text' => $att->file_size ? ($att->file_size >= 1048576 ? round($att->file_size / 1048576, 1) . ' MB' : round($att->file_size / 1024, 0) . ' KB') : null,
                                            'uploaded_by' => $att->uploaded_by,
                                            'url' => $exists ? asset($att->file_path) : null,
                                        ];
                                    })->values(),
                                    'extra_reports' => $extraActReports->map(function($eAct) {
                                        $eExists = file_exists(public_path($eAct->evidence_file)) && is_file(public_path($eAct->evidence_file));
                                        return [
                                            'activity_name' => $eAct->activity_name,
                                            'file_name' => basename($eAct->evidence_file),
                                            'execution_status' => $eAct->execution_status,
                                            'url' => $eExists ? asset($eAct->evidence_file) : null,
                                        ];
                                    })->values(),
                                    'audit_trails' => $doc->auditTrails->sortByDesc('id')->map(function($rTrail) {
                                        return [
                                            'timestamp_wita' => $rTrail->timestamp_wita,
                                            'actor' => $rTrail->actor,
                                            'role' => $rTrail->role,
                                            'event' => $rTrail->event,
                                            'from_status' => $rTrail->from_status,
                                            'to_status' => $rTrail->to_status,
                                            'notes' => $rTrail->notes,
                                        ];
                                    })->values(),
                                ];
                            @endphp
                            <tr class="repo-row"
                                data-id="{{ $doc->id }}"
                                data-doc-id="{{ $doc->doc_id }}"
                                data-type="{{ $doc->doc_type }}"
                                data-status="{{ $doc->status }}"
                                data-legacy="{{ $doc->is_legacy ? '1' : '0' }}"
                                data-track="{{ $doc->track }}"
                                data-unit="{{ strtolower(trim((string)$doc->unit)) }}"
                                data-category="{{ strtolower(trim((string)$doc->partner_category)) }}"
                                data-year="{{ $docYearAttr }}"
                                data-has-file="{{ $hasRealFile ? '1' : '0' }}"
                                data-has-signed="{{ $hasSignedFile ? '1' : '0' }}"
                                data-has-proposal="{{ $hasProposal ? '1' : '0' }}"
                                data-has-supporting="{{ $hasSupporting ? '1' : '0' }}"
                                data-has-report="{{ $hasReport ? '1' : '0' }}"
                                data-sort-date="{{ $docSortTs }}"
                                data-end-date="{{ $docEndTs }}"
                                data-doc-number="{{ strtolower(trim((string)$doc->doc_number)) }}"
                                data-audit-count="{{ $doc->auditTrails->count() }}"
                                data-title="{{ strtolower(trim((string)($doc->title ?: $doc->scope))) }}"
                                data-search="{{ $searchIndex }}"
                                data-export-doc-num="{{ $docNumDisplay }}"
                                data-export-partner-num="{{ $partnerNumDisplay }}"
                                data-export-type="{{ $doc->doc_type }}"
                                data-export-status="{{ $statusLabel }} ({{ $doc->status }})"
                                data-export-title="{{ $doc->title ?: $doc->scope }}"
                                data-export-partner="{{ $doc->partner_name }}"
                                data-export-category="{{ $doc->partner_category }}"
                                data-export-unit="{{ $doc->unit ?: '-' }}"
                                data-export-date="{{ $dateDisplay }}"
                                data-export-validity="{{ $validityDisplay }}"
                                data-export-end-date="{{ $endDateDisplay }}"
                                data-export-signer1="{{ $signer1 }}{{ $showPos1 ? ' (' . $pos1 . ')' : '' }}"
                                data-export-signer2="{{ $signer2 }}"
                                data-export-main-file="{{ $hasRealFile ? ($primaryFileShort . ' (' . $primaryFileInfo['size_text'] . ')') : 'Belum ada' }}"
                                data-export-attachments="{{ $totalAttachments }}"
                                data-export-audit="{{ $doc->auditTrails->count() }}">
                                <td>
                                    <div style="font-size: 0.75rem; line-height: 1.35;">
                                        <span class="text-muted">I:</span>
                                        <strong class="text-dark">{{ $docNumDisplay }}</strong>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 0.72rem; line-height: 1.35;">
                                        <span>II:</span>
                                        <span class="{{ $partnerNumDisplay !== '-' ? 'text-dark fw-medium' : 'text-muted' }}">{{ $partnerNumDisplay }}</span>
                                    </div>
                                    <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                                        <span class="badge {{ $docTypeBadgeClass }} badge-repo-compact d-inline-flex align-items-center gap-1" title="{{ $docTypeTooltip }}">
                                            <i class="bi {{ $docTypeIcon }}" style="font-size: 0.72rem;"></i>{{ $doc->doc_type }}
                                        </span>
                                        <span class="badge {{ $statusBadgeClass }} badge-repo-compact" title="Status Dokumen: {{ $statusLabel }}">{{ $statusLabel }}</span>
                                        @if ($doc->addendum_badge_label)
                                            <span class="badge badge-repo-compact" style="background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe;" title="Siklus Adendum / Pembaruan Kontrak">{{ $doc->addendum_badge_label }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]) }}" class="repo-doc-title fw-semibold text-dark text-decoration-none d-block mb-1" style="line-height: 1.35; font-size: 0.82rem;" title="Klik untuk membuka detail dokumen: {{ $doc->title ?: $doc->scope }}">
                                        {{ Str::limit($doc->title ?: $doc->scope, 110) }}
                                    </a>
                                    <div class="text-muted repo-partner-wrap" style="font-size: 0.75rem;" title="{{ $doc->partner_name }}">
                                        <i class="bi bi-building me-1 text-secondary"></i><strong class="text-dark">{{ $doc->partner_name }}</strong>
                                    </div>
                                    <div class="text-muted mt-0.5" style="font-size: 0.72rem; line-height: 1.35;" title="{{ $doc->partner_category }}{{ $doc->unit ? ' • ' . $doc->unit : '' }}">
                                        <span>{{ $doc->partner_category }}</span>
                                        @if ($doc->unit)
                                            <span>&bull; {{ $doc->unit }}</span>
                                        @endif
                                    </div>
                                    @if (!empty($doc->parent_mou) && trim((string)$doc->parent_mou) !== '-')
                                        <div class="text-primary text-truncate mt-0.5" style="font-size: 0.72rem;" title="Dokumen Induk / Payung: {{ $doc->parent_mou }}">
                                            <i class="bi bi-arrow-return-right me-1"></i>Induk: {{ $doc->parent_mou }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="text-dark fw-medium" style="font-size: 0.75rem;">
                                        {{ $dateDisplay }}
                                    </div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $validityDisplay }}</div>
                                    @if ($doc->end_date)
                                        <div class="text-muted" style="font-size: 0.72rem;" title="Berakhir pada {{ $doc->end_date->translatedFormat('d F Y') }}">
                                            s.d. {{ $endDateDisplay }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div style="font-size: 0.75rem; line-height: 1.35;">
                                        <span class="text-muted">UNIPAR:</span>
                                        <span class="text-dark fw-semibold">{{ $signer1 }}</span>
                                    </div>
                                    @if ($showPos1)
                                        <div class="text-muted" style="font-size: 0.72rem; line-height: 1.3;">{{ $pos1 }}</div>
                                    @endif
                                    <div class="mt-1 pt-1 border-top" style="font-size: 0.75rem; line-height: 1.35;">
                                        <span class="text-muted">Mitra:</span>
                                        <span class="text-dark">{{ $signer2 }}</span>
                                    </div>
                                </td>
                                <td class="text-center">
                                    @if ($hasRealFile)
                                        <div class="d-inline-flex align-items-center justify-content-center gap-1 text-nowrap">
                                            <a href="{{ $primaryFileInfo['url'] }}" target="_blank" class="repo-file-link d-inline-flex align-items-center text-dark fw-semibold text-decoration-none" style="font-size: 0.75rem;" title="Pratinjau / Buka: {{ $primaryFileInfo['name'] }}">
                                                <i class="bi {{ $primaryFileIcon }} me-1"></i>
                                                <span>{{ $primaryFileShort }} ({{ $primaryFileInfo['size_text'] }})</span>
                                            </a>
                                            <a href="{{ $primaryFileInfo['url'] }}" download class="text-primary ps-1 d-inline-flex align-items-center justify-content-center" style="font-size: 0.78rem; min-width: 24px; min-height: 24px;" title="Unduh {{ $primaryFileInfo['name'] }}" aria-label="Unduh {{ $primaryFileInfo['name'] }}">
                                                <i class="bi bi-download"></i>
                                            </a>
                                        </div>
                                    @else
                                        <div>
                                            <button type="button" class="badge badge-soft-warning text-warning-emphasis border border-warning-subtle repo-inline-pill js-open-repo-attachments" data-doc-id="{{ $doc->id }}" title="Belum ada naskah utama, klik untuk unggah">
                                                <i class="bi bi-cloud-upload"></i><span>Belum ada naskah</span>
                                            </button>
                                        </div>
                                    @endif
                                    <div class="mt-1 d-flex justify-content-center align-items-center gap-1.5 flex-wrap">
                                        <button type="button" class="badge {{ $totalAttachments > 0 ? 'badge-soft-primary border border-primary-subtle' : 'bg-light text-muted border' }} text-decoration-none repo-inline-pill js-open-repo-attachments" data-doc-id="{{ $doc->id }}" title="Lihat &amp; Kelola Proposal, TOR, Dokumen Pendukung &amp; Laporan">
                                            <i class="bi bi-paperclip"></i><span>{{ $totalAttachments > 0 ? $totalAttachments . ' Lampiran' : '+ Lampiran' }}</span>
                                        </button>
                                        <button type="button" class="btn btn-light border text-muted text-decoration-none repo-inline-pill js-open-repo-audit" data-doc-id="{{ $doc->id }}" title="Lihat Riwayat Perubahan Dokumen">
                                            <i class="bi bi-clock-history text-primary"></i><span>{{ $doc->auditTrails->count() }} Riwayat</span>
                                        </button>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">
                                        <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]) }}" class="btn btn-partner-profile btn-repo-xs repo-action-btn fw-semibold gap-1" title="Buka Detail Dokumen &amp; Berkas" aria-label="Buka Detail Dokumen {{ $docNumDisplay !== '-' ? $docNumDisplay : $doc->doc_id }}">
                                            <i class="bi bi-folder2-open"></i><span>Detail</span>
                                        </a>
                                        <a href="{{ route('simkerma.verify', ['reg_id' => $doc->reg_id]) }}" target="_blank" class="btn btn-outline-secondary btn-repo-xs repo-action-btn repo-action-icon text-primary bg-white" title="Lembar Verifikasi Publik" aria-label="Lembar Verifikasi Publik {{ $docNumDisplay !== '-' ? $docNumDisplay : $doc->doc_id }}">
                                            <i class="bi bi-shield-check"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada dokumen kemitraan terdaftar.</td>
                            </tr>
                        @endforelse

                        <!-- Baris Fallback Saat Hasil Filter / Pencarian Kosong -->
                        <tr id="noRepoMatchRow" class="d-none">
                            <td colspan="6" class="text-center py-5 text-muted">
                                <div class="py-3">
                                    <i class="bi bi-search text-secondary display-6 mb-2 d-block"></i>
                                    <h6 class="fw-bold text-dark mb-1">Tidak Ada Dokumen yang Cocok</h6>
                                    <p class="small text-muted mb-3">Tidak ditemukan naskah kerja sama dengan kata kunci atau filter status yang dipilih.</p>
                                    <button type="button" class="btn btn-outline-primary btn-sm px-3" onclick="resetRepoFilters()">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Semua Filter
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                </div>
            </div>

            <!-- CARD FOOTER DENGAN KONTROL PAGINATION -->
            <div class="card-footer bg-white py-2 px-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 small text-muted">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span>Menampilkan <strong id="repoVisibleCount" class="text-dark">{{ $documents->count() }}</strong> naskah</span>
                    <span class="text-secondary">&bull;</span>
                    <div class="d-flex align-items-center gap-1">
                        <span>Tampilkan:</span>
                        <select id="repoPerPage" class="form-select form-select-sm py-0 px-2" style="width: auto; height: 30px; font-size: 0.76rem;">
                            <option value="15">15</option>
                            <option value="25" selected>25</option>
                            <option value="50">50</option>
                            <option value="ALL">Semua</option>
                        </select>
                        <span>baris</span>
                    </div>
                </div>
                <div id="repoPaginationWrapper" class="d-flex align-items-center gap-1">
                    <!-- Tombol Pagination di-populate via JavaScript -->
                </div>
            </div>
        </div>

        {{-- ================================================================================= --}}
        {{-- MODAL TUNGGAL DINAMIS REPOSITORI MENU 3 (SKALABEL & STATEFUL)                      --}}
        {{-- ================================================================================= --}}
        <script id="repoModalPayloads" type="application/json">@json(['byId' => $repoPayloads, 'byDocId' => $repoDocIdMap])</script>

        <!-- Modal 1: Repositori Berkas & Lampiran Dokumen (Shared) -->
        <div class="modal fade" id="sharedRepoAttachmentsModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header py-2.5 px-3 bg-light border-bottom">
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0">
                                <i class="bi bi-paperclip text-primary me-1"></i> Berkas &amp; Lampiran Dokumen
                            </h6>
                            <div class="text-muted mt-1" style="font-size: 0.72rem;" id="srmAttSubtitle">
                                <span class="badge badge-soft-primary border border-primary-subtle" id="srmAttType">-</span>
                                <span id="srmAttMeta">-</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-3 small">
                        <!-- Bagian A: Naskah Resmi (Draf & Final Bertandatangan) -->
                        <div class="mb-3">
                            <div class="fw-bold text-dark mb-2 d-flex align-items-center gap-1.5" style="font-size: 0.78rem;">
                                <i class="bi bi-file-earmark-text text-primary"></i>
                                <span>Naskah Utama (<span id="srmMainType">-</span>)</span>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <div class="p-2 border rounded bg-light h-100 d-flex align-items-center justify-content-between gap-2" id="srmDraftBox">
                                        <!-- Diisi dinamis oleh JS -->
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-2 border rounded bg-light h-100 d-flex align-items-center justify-content-between gap-2" id="srmSignedBox">
                                        <!-- Diisi dinamis oleh JS -->
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bagian B: Proposal, Rencana Kegiatan, Dokumen Pendukung & Laporan Pelaksanaan -->
                        <div class="mb-3">
                            <div class="fw-bold text-dark mb-2 d-flex align-items-center justify-content-between" style="font-size: 0.78rem;">
                                <span><i class="bi bi-folder2-open text-primary me-1"></i> Proposal, Rencana Kegiatan, Dokumen Pendukung &amp; Laporan</span>
                                <span class="badge bg-light text-dark border" id="srmAttCountBadge">0 Berkas</span>
                            </div>
                            <div id="srmAttTableContainer">
                                <!-- Diisi dinamis oleh JS -->
                            </div>
                        </div>

                        <!-- Bagian C: Form Unggah Cepat -->
                        <div class="alert alert-warning border-warning-subtle py-2 px-3 small mb-0 d-none" id="srmLockedNotice">
                            <i class="bi bi-lock-fill me-1"></i>
                            <span id="srmLockedNoticeText">Pengunggahan dan penghapusan berkas dikunci selama dokumen berada pada tahap Pemeriksaan / Siap Tanda Tangan.</span>
                        </div>
                        <div class="p-3 border rounded bg-light" id="srmUploadSection">
                            <div class="fw-bold text-dark mb-2" style="font-size: 0.78rem;">
                                <i class="bi bi-cloud-arrow-up text-primary me-1"></i> Unggah Berkas / Lampiran Baru
                            </div>
                            <form method="POST" action="{{ route('simkerma.upload-document-file') }}" enctype="multipart/form-data" id="srmUploadForm">
                                @csrf
                                <input type="hidden" name="doc_id" id="srmUploadDocId" value="">
                                <input type="hidden" name="redirect_menu" value="3">
                                <div class="row g-2 align-items-end">
                                    <div class="col-md-4">
                                        <label class="form-label text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Jenis Berkas</label>
                                        <select name="file_type" id="srmUploadFileType" class="form-select form-select-sm" required>
                                            <option value="proposal">Proposal Kerja Sama</option>
                                            <option value="rencana_kegiatan">Rencana Kegiatan / TOR</option>
                                            <option value="dokumen_pendukung">Dokumen Pendukung (Notula/Surat/dll)</option>
                                            <option value="laporan_pelaksanaan">Laporan Pelaksanaan Kegiatan</option>
                                            <option value="draft">Naskah Draf Pengusul (PDF/DOCX)</option>
                                            <option value="signed">Naskah Sah Bertandatangan (PDF)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4" id="srmTitleFieldWrap">
                                        <label class="form-label text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Nama / Keterangan (Opsional)</label>
                                        <input type="text" name="attachment_title" id="srmUploadTitle" class="form-control form-control-sm" placeholder="Contoh: Proposal MBKM / Notula Rapat">
                                    </div>
                                    <div class="col-md-4 d-none" id="srmMainNoteWrap">
                                        <div class="p-2 rounded border bg-white text-muted" style="font-size: 0.7rem; line-height: 1.3;">
                                            <i class="bi bi-info-circle text-primary me-1"></i>Berkas akan memperbarui <strong>Naskah Utama</strong> dokumen ini.
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label text-muted fw-semibold mb-1" style="font-size: 0.72rem;">Pilih File (Maks. 15 MB)</label>
                                        <div class="input-group input-group-sm">
                                            <input type="file" name="file" id="srmUploadFileInput" class="form-control form-control-sm" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                            <button type="submit" id="srmUploadSubmitBtn" class="btn btn-primary fw-semibold px-2.5" title="Unggah Berkas Sekarang" aria-label="Unggah Berkas Sekarang">
                                                <i class="bi bi-upload"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="modal-footer py-2 px-3 bg-light border-top">
                        <a href="#" id="srmAttDetailLink" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-folder2-open me-1"></i> Buka Halaman Detail
                        </a>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal 2: Riwayat Perubahan & Jejak Audit Dokumen (Shared) -->
        <div class="modal fade" id="sharedRepoAuditModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header py-2.5 px-3 bg-light border-bottom">
                        <div>
                            <h6 class="modal-title fw-bold text-dark mb-0">
                                <i class="bi bi-clock-history text-primary me-1"></i> Riwayat Perubahan Dokumen (<span id="srmAuditCount">0</span> Rekaman)
                            </h6>
                            <div class="text-muted mt-1" style="font-size: 0.72rem;" id="srmAuditSubtitle">-</div>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-3 small" id="srmAuditBody">
                        <!-- Diisi dinamis oleh JS -->
                    </div>
                    <div class="modal-footer py-2 px-3 bg-light border-top">
                        <a href="#" id="srmAuditDetailLink" class="btn btn-outline-primary btn-sm">
                            <i class="bi bi-folder2-open me-1"></i> Buka Halaman Detail
                        </a>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        @push('scripts')
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const REPO_STATE_KEY = 'simkerma_repo_state_v1';
            const tabs = document.querySelectorAll('.repo-tab-btn');
            const tbody = document.querySelector('#repoTable tbody');
            const rows = Array.from(document.querySelectorAll('.repo-row'));
            const search = document.getElementById('repoSearchInput');
            const clearSearchBtn = document.getElementById('btnRepoClearSearch');
            const statusFilter = document.getElementById('repoStatusFilter');
            const unitFilter = document.getElementById('repoUnitFilter');
            const categoryFilter = document.getElementById('repoCategoryFilter');
            const yearFilter = document.getElementById('repoYearFilter');
            const fileFilter = document.getElementById('repoFileFilter');
            const quickFileButtons = document.querySelectorAll('.js-quick-file-filter');
            const sortableHeaders = document.querySelectorAll('#repoTable thead th.repo-sortable');
            const advPanel = document.getElementById('repoAdvancedFilterPanel');
            const toggleAdvBtn = document.getElementById('btnToggleRepoAdvancedFilter');
            const activeBadge = document.getElementById('repoActiveFilterBadge');
            const resetInlineBtn = document.getElementById('btnRepoResetInline');
            const noMatchRow = document.getElementById('noRepoMatchRow');
            const visibleCountEl = document.getElementById('repoVisibleCount');
            const visibleCountTopEl = document.getElementById('repoVisibleCountTop');
            const perPageSelect = document.getElementById('repoPerPage');
            const paginationWrapper = document.getElementById('repoPaginationWrapper');
            const exportExcelBtn = document.getElementById('btnRepoExportExcel');

            // Payload Modal & CSRF Token
            let payloadsData = { byId: {}, byDocId: {} };
            try {
                const payloadRaw = document.getElementById('repoModalPayloads');
                if (payloadRaw && payloadRaw.textContent) {
                    payloadsData = JSON.parse(payloadRaw.textContent);
                }
            } catch (e) {}
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const deleteAttachmentUrl = @json(route('simkerma.delete-attachment'));

            let currentPage = 1;
            let currentSortKey = 'date';
            let currentSortDir = 'desc';

            // Hitung & tampilkan Ringkasan Arsip KPI Strip
            function updateCompletenessStrip() {
                let cSigned = 0, cDraft = 0, cProposal = 0, cReport = 0, cNoMain = 0;
                rows.forEach(function(r) {
                    const hasFile = r.dataset.hasFile === '1';
                    const hasSigned = r.dataset.hasSigned === '1';
                    if (hasSigned) cSigned++;
                    else if (hasFile) cDraft++;
                    else cNoMain++;
                    if (r.dataset.hasProposal === '1') cProposal++;
                    if (r.dataset.hasReport === '1') cReport++;
                });
                const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.innerText = String(v); };
                setVal('kpiSignedCount', cSigned);
                setVal('kpiDraftCount', cDraft);
                setVal('kpiProposalCount', cProposal);
                setVal('kpiReportCount', cReport);
                setVal('kpiNoMainCount', cNoMain);
            }
            updateCompletenessStrip();

            // Simpan urutan awal server untuk fallback stabil
            rows.forEach((r, idx) => r.dataset.origIdx = String(idx));

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            function getBsModal(el) {
                if (!el || typeof bootstrap === 'undefined') return null;
                return bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
            }

            function saveRepoState() {
                try {
                    const activeTab = document.querySelector('.repo-tab-btn.active');
                    const state = {
                        tab: activeTab ? activeTab.getAttribute('data-type') : 'ALL',
                        q: search ? search.value : '',
                        status: statusFilter ? statusFilter.value : 'ALL',
                        unit: unitFilter ? unitFilter.value : 'ALL',
                        category: categoryFilter ? categoryFilter.value : 'ALL',
                        year: yearFilter ? yearFilter.value : 'ALL',
                        file: fileFilter ? fileFilter.value : 'ALL',
                        perPage: perPageSelect ? perPageSelect.value : '25',
                        sortKey: currentSortKey,
                        sortDir: currentSortDir,
                        page: currentPage
                    };
                    sessionStorage.setItem(REPO_STATE_KEY, JSON.stringify(state));
                } catch (e) {}
            }

            function restoreRepoState() {
                try {
                    const urlObj = new URL(window.location.href);
                    const pStatus = urlObj.searchParams.get('filter_status');
                    const pCat = urlObj.searchParams.get('filter_category');
                    const pUnit = urlObj.searchParams.get('filter_unit');
                    const pType = urlObj.searchParams.get('filter_type');
                    const pReset = urlObj.searchParams.get('reset_filters');

                    if (pStatus || pCat || pUnit || pType || pReset) {
                        tabs.forEach(b => b.classList.toggle('active', b.getAttribute('data-type') === (pType || 'ALL')));
                        if (search) search.value = '';
                        if (statusFilter) statusFilter.value = pStatus || 'ALL';
                        if (categoryFilter) categoryFilter.value = pCat || 'ALL';
                        if (unitFilter) unitFilter.value = pUnit || 'ALL';
                        if (yearFilter) yearFilter.value = 'ALL';
                        if (fileFilter) fileFilter.value = 'ALL';
                        currentPage = 1;

                        const hasAdvUrl = !!(pStatus || pCat || pUnit);
                        if (hasAdvUrl && advPanel && toggleAdvBtn) {
                            advPanel.classList.remove('d-none');
                            toggleAdvBtn.classList.add('active');
                        }
                        ['filter_status', 'filter_category', 'filter_unit', 'filter_type', 'reset_filters'].forEach(k => urlObj.searchParams.delete(k));
                        window.history.replaceState({}, document.title, urlObj.pathname + urlObj.search);
                        return;
                    }

                    const raw = sessionStorage.getItem(REPO_STATE_KEY);
                    if (!raw) return;
                    const state = JSON.parse(raw);
                    if (!state || typeof state !== 'object') return;

                    if (state.tab) {
                        tabs.forEach(b => b.classList.toggle('active', b.getAttribute('data-type') === state.tab));
                    }
                    if (search && typeof state.q === 'string') search.value = state.q;
                    if (statusFilter && state.status) statusFilter.value = state.status;
                    if (unitFilter && state.unit) unitFilter.value = state.unit;
                    if (categoryFilter && state.category) categoryFilter.value = state.category;
                    if (yearFilter && state.year) yearFilter.value = state.year;
                    if (fileFilter && state.file) fileFilter.value = state.file;
                    if (perPageSelect && state.perPage) perPageSelect.value = state.perPage;
                    if (state.sortKey) currentSortKey = state.sortKey;
                    if (state.sortDir) currentSortDir = state.sortDir;
                    if (state.page && Number.isInteger(state.page) && state.page >= 1) currentPage = state.page;

                    // Buka panel filter lanjutan otomatis jika ada filter lanjutan aktif
                    const hasAdv = (unitFilter && unitFilter.value !== 'ALL')
                        || (categoryFilter && categoryFilter.value !== 'ALL')
                        || (yearFilter && yearFilter.value !== 'ALL')
                        || (fileFilter && fileFilter.value !== 'ALL')
                        || (statusFilter && statusFilter.value !== 'ALL');
                    if (hasAdv && advPanel && toggleAdvBtn) {
                        advPanel.classList.remove('d-none');
                        toggleAdvBtn.classList.add('active');
                    }
                } catch (e) {}
            }

            function updateSortHeadersUI() {
                sortableHeaders.forEach(function(th) {
                    const key = th.getAttribute('data-sort-key');
                    const icon = th.querySelector('.repo-sort-icon');
                    th.classList.remove('sort-active');
                    if (icon) {
                        icon.className = 'bi repo-sort-icon bi-arrow-down-up';
                    }
                    if (key === currentSortKey) {
                        th.classList.add('sort-active');
                        th.setAttribute('data-sort-dir', currentSortDir);
                        if (icon) {
                            icon.className = 'bi repo-sort-icon ' + (currentSortDir === 'desc' ? 'bi-sort-down' : 'bi-sort-up');
                        }
                    } else {
                        th.removeAttribute('data-sort-dir');
                    }
                });
            }

            function getFilteredAndSortedRows() {
                const activeTab = document.querySelector('.repo-tab-btn.active');
                const t = activeTab ? activeTab.getAttribute('data-type') : 'ALL';
                const s = statusFilter ? statusFilter.value : 'ALL';
                const u = unitFilter ? unitFilter.value : 'ALL';
                const c = categoryFilter ? categoryFilter.value : 'ALL';
                const y = yearFilter ? yearFilter.value : 'ALL';
                const f = fileFilter ? fileFilter.value : 'ALL';
                const q = search ? search.value.toLowerCase().trim() : '';

                const matched = rows.filter(function(row) {
                    const rowType = row.getAttribute('data-type') || '';
                    const rowStatus = row.getAttribute('data-status') || '';
                    const rowUnit = row.getAttribute('data-unit') || '';
                    const rowCat = row.getAttribute('data-category') || '';
                    const rowYear = row.getAttribute('data-year') || '';
                    const rowHasFile = row.getAttribute('data-has-file') === '1';
                    const rowHasSigned = row.getAttribute('data-has-signed') === '1';
                    const rowHasProposal = row.getAttribute('data-has-proposal') === '1';
                    const rowHasSupporting = row.getAttribute('data-has-supporting') === '1';
                    const rowHasReport = row.getAttribute('data-has-report') === '1';
                    const isLegacy = row.getAttribute('data-legacy') === '1'
                        || (row.getAttribute('data-track') || '').toLowerCase().includes('lampau')
                        || (row.getAttribute('data-track') || '').toLowerCase().includes('legacy');

                    let matchType = false;
                    if (t === 'ALL') {
                        matchType = true;
                    } else if (t === 'Legacy') {
                        matchType = isLegacy;
                    } else {
                        matchType = rowType.includes(t);
                    }

                    const matchStatus = (s === 'ALL') || (rowStatus === s);
                    const matchUnit = (u === 'ALL') || (rowUnit === u);
                    const matchCategory = (c === 'ALL') || (rowCat === c);
                    const matchYear = (y === 'ALL') || (rowYear === y);
                    const matchFile = (f === 'ALL')
                        || (f === 'HAS_SIGNED' && rowHasSigned)
                        || (f === 'DRAFT_ONLY' && rowHasFile && !rowHasSigned)
                        || (f === 'HAS_FILE' && rowHasFile)
                        || (f === 'NO_MAIN_FILE' && !rowHasFile)
                        || (f === 'HAS_PROPOSAL' && rowHasProposal)
                        || (f === 'HAS_SUPPORTING' && rowHasSupporting)
                        || (f === 'HAS_REPORT' && rowHasReport)
                        || (f === 'NO_FILE' && !rowHasFile && !rowHasProposal && !rowHasSupporting && !rowHasReport);

                    const searchText = row.getAttribute('data-search') || row.innerText.toLowerCase();
                    const matchSearch = (!q || searchText.includes(q));

                    return matchType && matchStatus && matchUnit && matchCategory && matchYear && matchFile && matchSearch;
                });

                matched.sort(function(a, b) {
                    let cmp = 0;
                    if (currentSortKey === 'date') {
                        const va = parseInt(a.dataset.sortDate || '0', 10);
                        const vb = parseInt(b.dataset.sortDate || '0', 10);
                        cmp = currentSortDir === 'desc' ? (vb - va) : (va - vb);
                    } else if (currentSortKey === 'title') {
                        const ta = a.dataset.title || '';
                        const tb = b.dataset.title || '';
                        cmp = currentSortDir === 'desc' ? tb.localeCompare(ta, 'id') : ta.localeCompare(tb, 'id');
                    } else if (currentSortKey === 'doc_number') {
                        const na = a.dataset.docNumber || '';
                        const nb = b.dataset.docNumber || '';
                        cmp = currentSortDir === 'desc' ? nb.localeCompare(na, 'id') : na.localeCompare(nb, 'id');
                    } else if (currentSortKey === 'audit') {
                        const aa = parseInt(a.dataset.auditCount || '0', 10);
                        const ab = parseInt(b.dataset.auditCount || '0', 10);
                        cmp = currentSortDir === 'desc' ? (ab - aa) : (aa - ab);
                    }
                    return cmp !== 0 ? cmp : parseInt(a.dataset.origIdx, 10) - parseInt(b.dataset.origIdx, 10);
                });

                return matched;
            }

            function updateFilterIndicators() {
                const activeTab = document.querySelector('.repo-tab-btn.active');
                const t = activeTab ? activeTab.getAttribute('data-type') : 'ALL';
                const s = statusFilter ? statusFilter.value : 'ALL';
                const u = unitFilter ? unitFilter.value : 'ALL';
                const c = categoryFilter ? categoryFilter.value : 'ALL';
                const y = yearFilter ? yearFilter.value : 'ALL';
                const f = fileFilter ? fileFilter.value : 'ALL';
                const q = search ? search.value.trim() : '';

                const quickChipFilters = new Set(['HAS_SIGNED', 'DRAFT_ONLY', 'HAS_PROPOSAL', 'HAS_REPORT', 'NO_MAIN_FILE']);
                const isAdvFileFilter = (f !== 'ALL') && (!quickChipFilters.has(f) || (advPanel && !advPanel.classList.contains('d-none')));

                let advCount = 0;
                if (u !== 'ALL') advCount++;
                if (c !== 'ALL') advCount++;
                if (y !== 'ALL') advCount++;
                if (isAdvFileFilter) advCount++;
                if (s !== 'ALL') advCount++;

                if (activeBadge && toggleAdvBtn) {
                    if (advCount > 0) {
                        activeBadge.innerText = advCount;
                        activeBadge.classList.remove('d-none');
                        toggleAdvBtn.classList.add('border-primary', 'text-primary');
                    } else {
                        activeBadge.classList.add('d-none');
                        toggleAdvBtn.classList.remove('border-primary', 'text-primary');
                    }
                }

                // Sinkronkan highlight chip Ringkasan Arsip
                quickFileButtons.forEach(function(btn) {
                    const targetFilter = btn.getAttribute('data-file-filter');
                    const isMatch = (f === targetFilter);
                    btn.classList.toggle('active', isMatch);
                });

                const hasAnyFilter = (t !== 'ALL' || q.length > 0 || advCount > 0 || f !== 'ALL');
                if (resetInlineBtn) {
                    resetInlineBtn.classList.toggle('d-none', !hasAnyFilter);
                }
            }

            function renderRepo() {
                updateFilterIndicators();
                const repoTableEl = document.getElementById('repoTable');
                const activeTabType = document.querySelector('.repo-tab-btn.active')?.getAttribute('data-type') || 'ALL';
                if (repoTableEl) {
                    repoTableEl.classList.toggle('hide-legacy-badges', activeTabType === 'Legacy');
                }
                const matched = getFilteredAndSortedRows();
                const totalMatched = matched.length;

                if (clearSearchBtn) {
                    clearSearchBtn.classList.toggle('d-none', !(search && search.value.trim().length > 0));
                }

                if (visibleCountEl) {
                    visibleCountEl.innerText = totalMatched;
                }
                if (visibleCountTopEl) {
                    visibleCountTopEl.innerText = totalMatched;
                }

                if (exportExcelBtn) {
                    const isEmpty = (totalMatched === 0);
                    exportExcelBtn.disabled = isEmpty;
                    exportExcelBtn.classList.toggle('opacity-50', isEmpty);
                    exportExcelBtn.title = isEmpty
                        ? 'Tidak ada data terfilter untuk diekspor'
                        : 'Ekspor Data Terfilter ke Excel';
                }

                if (totalMatched === 0) {
                    rows.forEach(r => r.style.display = 'none');
                    if (noMatchRow) noMatchRow.classList.remove('d-none');
                    if (paginationWrapper) paginationWrapper.innerHTML = '';
                    saveRepoState();
                    return;
                }

                if (noMatchRow) noMatchRow.classList.add('d-none');

                if (tbody) {
                    matched.forEach(r => tbody.appendChild(r));
                    if (noMatchRow) tbody.appendChild(noMatchRow);
                }

                const perPageVal = perPageSelect ? perPageSelect.value : '25';
                const perPage = (perPageVal === 'ALL') ? totalMatched : parseInt(perPageVal, 10);
                const totalPages = Math.ceil(totalMatched / perPage) || 1;

                if (currentPage > totalPages) {
                    currentPage = totalPages;
                }

                const startIndex = (currentPage - 1) * perPage;
                const endIndex = startIndex + perPage;

                rows.forEach(r => r.style.display = 'none');

                matched.forEach(function(row, idx) {
                    row.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
                });

                renderPagination(totalPages);
                saveRepoState();
            }

            function renderPagination(totalPages) {
                if (!paginationWrapper) return;
                if (totalPages <= 1) {
                    paginationWrapper.innerHTML = '';
                    return;
                }

                let html = '';
                html += `<button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 ${currentPage === 1 ? 'disabled opacity-50' : ''}" data-page="${currentPage - 1}" aria-label="Halaman sebelumnya"><i class="bi bi-chevron-left"></i></button>`;

                for (let p = 1; p <= totalPages; p++) {
                    if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                        html += `<button type="button" class="btn btn-sm ${p === currentPage ? 'btn-primary' : 'btn-outline-secondary'} py-1 px-2 fw-semibold" data-page="${p}" aria-label="Halaman ${p}">${p}</button>`;
                    } else if (p === currentPage - 2 || p === currentPage + 2) {
                        html += `<span class="px-1 text-muted">&hellip;</span>`;
                    }
                }

                html += `<button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 ${currentPage === totalPages ? 'disabled opacity-50' : ''}" data-page="${currentPage + 1}" aria-label="Halaman berikutnya"><i class="bi bi-chevron-right"></i></button>`;

                paginationWrapper.innerHTML = html;

                paginationWrapper.querySelectorAll('button[data-page]').forEach(function(btn) {
                    btn.addEventListener('click', function() {
                        const targetPage = parseInt(this.getAttribute('data-page'), 10);
                        if (!isNaN(targetPage) && targetPage >= 1 && targetPage <= totalPages) {
                            currentPage = targetPage;
                            renderRepo();
                        }
                    });
                });
            }

            // Buka Modal Berkas & Lampiran Dinamis
            function openAttachmentsModal(docNumericId) {
                const doc = payloadsData.byId[String(docNumericId)];
                const modalEl = document.getElementById('sharedRepoAttachmentsModal');
                if (!doc || !modalEl) return;

                document.getElementById('srmAttType').innerText = doc.doc_type || '-';
                document.getElementById('srmAttMeta').innerText = ' ' + (doc.doc_number || doc.doc_id) + ' \u2022 ' + (doc.partner_name || '-');
                document.getElementById('srmMainType').innerText = doc.doc_type || '-';
                document.getElementById('srmAttDetailLink').href = doc.detail_url || '#';
                document.getElementById('srmUploadDocId').value = doc.doc_id || '';

                // Reset input unggah & atur status kunci
                const uploadSection = document.getElementById('srmUploadSection');
                const lockedNotice = document.getElementById('srmLockedNotice');
                const lockedNoticeText = document.getElementById('srmLockedNoticeText');
                const canManageSrm = !!doc.can_manage_files;
                if (uploadSection) uploadSection.classList.toggle('d-none', !canManageSrm);
                if (lockedNotice) {
                    lockedNotice.classList.toggle('d-none', canManageSrm);
                    if (!canManageSrm && lockedNoticeText) {
                        lockedNoticeText.textContent = doc.is_review_sign_lock
                            ? 'Pengunggahan dan penghapusan berkas dikunci selama dokumen berada pada tahap Pemeriksaan / Siap Tanda Tangan. Gunakan tombol "Kembalikan ke Draf" jika perlu revisi.'
                            : 'Hanya Unit Pengusul pemilik naskah (saat berstatus Draf Usulan) atau Administrator yang dapat mengunggah maupun menghapus lampiran.';
                    }
                }
                const fileInput = document.getElementById('srmUploadFileInput');
                const titleInput = document.getElementById('srmUploadTitle');
                const submitBtn = document.getElementById('srmUploadSubmitBtn');
                if (fileInput) fileInput.value = '';
                if (titleInput) titleInput.value = '';
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-upload"></i>';
                }

                // Render Card Draf (PDF / DOCX)
                const draftBox = document.getElementById('srmDraftBox');
                const draftFiles = [];
                if (doc.draft_file) draftFiles.push({ label: 'PDF', ...doc.draft_file });
                if (doc.docx_file) draftFiles.push({ label: 'DOCX', ...doc.docx_file });

                if (draftFiles.length > 0) {
                    const names = draftFiles.map(f => escapeHtml(f.name) + ' (' + escapeHtml(f.size_text) + ')').join(' | ');
                    const btns = draftFiles.map(f =>
                        `<a href="${escapeHtml(f.url)}" target="_blank" class="btn btn-outline-secondary btn-sm py-0.5 px-2" title="Lihat ${escapeHtml(f.label)}" aria-label="Lihat Naskah Draf ${escapeHtml(f.label)}"><i class="bi bi-eye"></i></a>` +
                        `<a href="${escapeHtml(f.url)}" download class="btn btn-secondary btn-sm py-0.5 px-2" title="Unduh ${escapeHtml(f.label)}" aria-label="Unduh Naskah Draf ${escapeHtml(f.label)}"><i class="bi bi-download"></i></a>`
                    ).join('');
                    draftBox.innerHTML = `
                        <div class="text-truncate me-2">
                            <div class="fw-semibold text-dark">Naskah Draf Pengusul</div>
                            <div class="text-muted text-truncate" style="font-size: 0.68rem;" title="${names}">${names}</div>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">${btns}</div>
                    `;
                } else {
                    draftBox.innerHTML = `
                        <div class="text-truncate me-2">
                            <div class="fw-semibold text-dark">Naskah Draf Pengusul</div>
                            <div class="text-muted" style="font-size: 0.68rem;">Belum diunggah</div>
                        </div>
                        <span class="badge badge-soft-secondary border border-secondary-subtle">Kosong</span>
                    `;
                }

                // Render Card Naskah Sah
                const signedBox = document.getElementById('srmSignedBox');
                if (doc.signed_file) {
                    signedBox.innerHTML = `
                        <div class="text-truncate me-2">
                            <div class="fw-semibold text-dark">Naskah Sah Bertandatangan</div>
                            <div class="text-muted text-truncate" style="font-size: 0.68rem;" title="${escapeHtml(doc.signed_file.name)}">${escapeHtml(doc.signed_file.name)} (${escapeHtml(doc.signed_file.size_text)})</div>
                        </div>
                        <div class="d-flex gap-1 flex-shrink-0">
                            <a href="${escapeHtml(doc.signed_file.url)}" target="_blank" class="btn btn-outline-success btn-sm py-0.5 px-2" title="Lihat Naskah Sah" aria-label="Lihat Naskah Sah"><i class="bi bi-eye"></i></a>
                            <a href="${escapeHtml(doc.signed_file.url)}" download class="btn btn-success btn-sm py-0.5 px-2" title="Unduh Naskah Sah" aria-label="Unduh Naskah Sah"><i class="bi bi-download"></i></a>
                        </div>
                    `;
                } else {
                    signedBox.innerHTML = `
                        <div class="text-truncate me-2">
                            <div class="fw-semibold text-dark">Naskah Sah Bertandatangan</div>
                            <div class="text-muted" style="font-size: 0.68rem;">Belum diunggah</div>
                        </div>
                        <span class="badge badge-soft-warning text-warning-emphasis border border-warning-subtle">Menunggu</span>
                    `;
                }

                // Render Tabel Lampiran Multi-Kategori
                const attList = Array.isArray(doc.attachments) ? doc.attachments : [];
                const repList = Array.isArray(doc.extra_reports) ? doc.extra_reports : [];
                const totalItems = attList.length + repList.length;
                document.getElementById('srmAttCountBadge').innerText = totalItems + ' Berkas';

                const container = document.getElementById('srmAttTableContainer');
                if (totalItems === 0) {
                    container.innerHTML = `
                        <div class="p-3 border rounded bg-light text-center text-muted">
                            Belum ada berkas proposal, rencana kegiatan, dokumen pendukung, atau laporan pelaksanaan.
                        </div>
                    `;
                } else {
                    const catBadgeMap = {
                        'PROPOSAL': 'badge-soft-info text-info-emphasis border-info-subtle',
                        'RENCANA_KEGIATAN': 'badge-soft-primary border-primary-subtle',
                        'LAPORAN_PELAKSANAAN': 'badge-soft-success border-success-subtle'
                    };
                    let rowsHtml = '';
                    attList.forEach(function(att) {
                        const bCls = catBadgeMap[att.category] || 'badge-soft-secondary border-secondary-subtle';
                        const metaParts = [escapeHtml(att.original_name)];
                        if (att.size_text) metaParts.push(escapeHtml(att.size_text));
                        if (att.uploaded_by) metaParts.push('oleh ' + escapeHtml(att.uploaded_by));
                        const actionLinks = att.url
                            ? `<a href="${escapeHtml(att.url)}" target="_blank" class="btn btn-light border btn-sm py-0.5 px-1.5" title="Lihat" aria-label="Lihat ${escapeHtml(att.title)}"><i class="bi bi-eye"></i></a>
                               <a href="${escapeHtml(att.url)}" download class="btn btn-light border btn-sm py-0.5 px-1.5" title="Unduh" aria-label="Unduh ${escapeHtml(att.title)}"><i class="bi bi-download"></i></a>`
                            : `<span class="text-muted fst-italic me-1" style="font-size: 0.68rem;">Hilang</span>`;

                        const deleteFormHtml = doc.can_manage_files
                            ? `<form method="POST" action="${escapeHtml(deleteAttachmentUrl)}" class="d-inline m-0">
                                   <input type="hidden" name="_token" value="${escapeHtml(csrfToken)}">
                                   <input type="hidden" name="attachment_id" value="${escapeHtml(att.id)}">
                                   <input type="hidden" name="redirect_menu" value="3">
                                   <button type="button" class="btn btn-light border btn-sm py-0.5 px-1.5 text-danger js-confirm-delete-att" data-armed="0" title="Hapus lampiran" aria-label="Hapus lampiran ${escapeHtml(att.title)}"><i class="bi bi-trash3"></i></button>
                               </form>`
                            : '';

                        rowsHtml += `
                            <tr>
                                <td class="py-1 px-2"><span class="badge border ${bCls}" style="font-size: 0.68rem;">${escapeHtml(att.category_label)}</span></td>
                                <td class="py-1 px-2">
                                    <div class="fw-semibold text-dark">${escapeHtml(att.title)}</div>
                                    <div class="text-muted" style="font-size: 0.68rem;">${metaParts.join(' &bull; ')}</div>
                                </td>
                                <td class="py-1 px-2 text-center text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        ${actionLinks}
                                        ${deleteFormHtml}
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                    repList.forEach(function(eAct) {
                        const actionLinks = eAct.url
                            ? `<a href="${escapeHtml(eAct.url)}" target="_blank" class="btn btn-light border btn-sm py-0.5 px-1.5" title="Lihat" aria-label="Lihat Laporan ${escapeHtml(eAct.activity_name)}"><i class="bi bi-eye"></i></a>
                               <a href="${escapeHtml(eAct.url)}" download class="btn btn-light border btn-sm py-0.5 px-1.5" title="Unduh" aria-label="Unduh Laporan ${escapeHtml(eAct.activity_name)}"><i class="bi bi-download"></i></a>`
                            : `<span class="text-muted fst-italic" style="font-size: 0.68rem;">Arsip Teks</span>`;
                        rowsHtml += `
                            <tr>
                                <td class="py-1 px-2"><span class="badge border badge-soft-success border-success-subtle" style="font-size: 0.65rem;">Laporan Pelaksanaan</span></td>
                                <td class="py-1 px-2">
                                    <div class="fw-semibold text-dark">${escapeHtml(eAct.activity_name)}</div>
                                    <div class="text-muted" style="font-size: 0.66rem;">${escapeHtml(eAct.file_name)} (${escapeHtml(eAct.execution_status)})</div>
                                </td>
                                <td class="py-1 px-2 text-center text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">${actionLinks}</div>
                                </td>
                            </tr>
                        `;
                    });

                    container.innerHTML = `
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.74rem;">
                                <thead class="table-light">
                                    <tr>
                                        <th class="py-1 px-2">Kategori</th>
                                        <th class="py-1 px-2">Nama / Judul Berkas</th>
                                        <th class="py-1 px-2 text-center" style="width: 120px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>${rowsHtml}</tbody>
                            </table>
                        </div>
                    `;
                }

                syncUploadTitleField();
                const inst = getBsModal(modalEl);
                if (inst) inst.show();
            }

            // Buka Modal Riwayat Perubahan & Audit Dinamis
            function openAuditModal(docNumericId) {
                const doc = payloadsData.byId[String(docNumericId)];
                const modalEl = document.getElementById('sharedRepoAuditModal');
                if (!doc || !modalEl) return;

                const trails = Array.isArray(doc.audit_trails) ? doc.audit_trails : [];
                document.getElementById('srmAuditCount').innerText = String(trails.length);
                document.getElementById('srmAuditSubtitle').innerText = (doc.doc_number || doc.doc_id) + ' \u2022 ' + (doc.partner_name || '-');
                document.getElementById('srmAuditDetailLink').href = doc.detail_url || '#';

                const bodyEl = document.getElementById('srmAuditBody');
                if (trails.length === 0) {
                    bodyEl.innerHTML = '<div class="text-center py-4 text-muted">Belum ada rekaman riwayat perubahan dokumen.</div>';
                } else {
                    const trHtml = trails.map(function(t) {
                        return `
                            <tr>
                                <td class="py-1.5 px-2 font-monospace text-nowrap">${escapeHtml(t.timestamp_wita)}</td>
                                <td class="py-1.5 px-2">
                                    <div class="fw-semibold text-dark">${escapeHtml(t.actor)}</div>
                                    <span class="badge badge-soft-secondary border border-secondary-subtle mt-1" style="font-size: 0.64rem;">${escapeHtml(t.role)}</span>
                                </td>
                                <td class="py-1.5 px-2 text-nowrap">
                                    <span class="badge bg-primary text-white font-monospace d-block mb-1" style="font-size: 0.64rem;">${escapeHtml(t.event)}</span>
                                    <span class="text-muted" style="font-size: 0.68rem;">${escapeHtml(t.from_status)} &rarr; <strong>${escapeHtml(t.to_status)}</strong></span>
                                </td>
                                <td class="py-1.5 px-2 text-muted">${escapeHtml(t.notes)}</td>
                            </tr>
                        `;
                    }).join('');
                    bodyEl.innerHTML = `
                        <div class="table-responsive border rounded">
                            <table class="table table-sm table-striped table-audit-modal align-middle mb-0" style="font-size: 0.74rem;">
                                <thead>
                                    <tr>
                                        <th class="py-1.5 px-2">Waktu (WITA)</th>
                                        <th class="py-1.5 px-2">Aktor &amp; Peran</th>
                                        <th class="py-1.5 px-2">Peristiwa &amp; Status</th>
                                        <th class="py-1.5 px-2">Catatan / Detail Perubahan</th>
                                    </tr>
                                </thead>
                                <tbody>${trHtml}</tbody>
                            </table>
                        </div>
                    `;
                }

                const inst = getBsModal(modalEl);
                if (inst) inst.show();
            }

            // Sinkronisasi input judul lampiran vs naskah utama pada modal unggah
            const uploadTypeSelect = document.getElementById('srmUploadFileType');
            const titleWrap = document.getElementById('srmTitleFieldWrap');
            const mainNoteWrap = document.getElementById('srmMainNoteWrap');
            function syncUploadTitleField() {
                if (!uploadTypeSelect || !titleWrap || !mainNoteWrap) return;
                const val = uploadTypeSelect.value;
                const isMainFile = (val === 'draft' || val === 'signed');
                titleWrap.classList.toggle('d-none', isMainFile);
                mainNoteWrap.classList.toggle('d-none', !isMainFile);
            }
            if (uploadTypeSelect) {
                uploadTypeSelect.addEventListener('change', syncUploadTitleField);
            }

            // Loading state tombol unggah agar tidak double submit
            const uploadForm = document.getElementById('srmUploadForm');
            if (uploadForm) {
                uploadForm.addEventListener('submit', function() {
                    const submitBtn = document.getElementById('srmUploadSubmitBtn');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
                    }
                });
            }

            // Event delegation untuk tombol modal pada baris tabel
            if (tbody) {
                tbody.addEventListener('click', function(e) {
                    const attBtn = e.target.closest('.js-open-repo-attachments');
                    if (attBtn) {
                        openAttachmentsModal(attBtn.getAttribute('data-doc-id'));
                        return;
                    }
                    const audBtn = e.target.closest('.js-open-repo-audit');
                    if (audBtn) {
                        openAuditModal(audBtn.getAttribute('data-doc-id'));
                    }
                });
            }

            // Chip Ringkasan Arsip (Filter Cepat)
            quickFileButtons.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    if (!fileFilter) return;
                    const target = this.getAttribute('data-file-filter');
                    fileFilter.value = (fileFilter.value === target) ? 'ALL' : target;
                    currentPage = 1;
                    renderRepo();
                });
            });

            // Toggle Filter Lanjutan
            if (toggleAdvBtn && advPanel) {
                toggleAdvBtn.addEventListener('click', function() {
                    advPanel.classList.toggle('d-none');
                    this.classList.toggle('active');
                });
            }

            // Tab click
            tabs.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    tabs.forEach(b => b.classList.remove('active'));
                    this.classList.add('active');
                    currentPage = 1;
                    renderRepo();
                });
            });

            // Search input
            if (search) {
                search.addEventListener('input', function() {
                    currentPage = 1;
                    renderRepo();
                });
            }

            // Clear search
            if (clearSearchBtn && search) {
                clearSearchBtn.addEventListener('click', function() {
                    search.value = '';
                    currentPage = 1;
                    renderRepo();
                    search.focus();
                });
            }

            // Click & keyboard (Enter/Space) pada header tabel untuk mengurutkan
            sortableHeaders.forEach(function(th) {
                function triggerHeaderSort() {
                    const key = th.getAttribute('data-sort-key');
                    if (currentSortKey === key) {
                        currentSortDir = (currentSortDir === 'desc') ? 'asc' : 'desc';
                    } else {
                        currentSortKey = key;
                        currentSortDir = (key === 'date' || key === 'audit') ? 'desc' : 'asc';
                    }
                    updateSortHeadersUI();
                    currentPage = 1;
                    renderRepo();
                }
                th.addEventListener('click', triggerHeaderSort);
                th.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        triggerHeaderSort();
                    }
                });
            });

            // Konfirmasi dua langkah inline untuk hapus lampiran (tanpa alert browser native)
            const srmAttContainer = document.getElementById('srmAttTableContainer');
            if (srmAttContainer) {
                srmAttContainer.addEventListener('click', function(e) {
                    const delBtn = e.target.closest('.js-confirm-delete-att');
                    if (!delBtn) return;
                    if (delBtn.getAttribute('data-armed') === '1') {
                        delBtn.disabled = true;
                        delBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>';
                        delBtn.closest('form')?.submit();
                        return;
                    }
                    delBtn.setAttribute('data-armed', '1');
                    delBtn.classList.remove('btn-light', 'text-danger');
                    delBtn.classList.add('btn-danger', 'text-white');
                    delBtn.innerHTML = 'Yakin?';
                    delBtn.setAttribute('title', 'Klik sekali lagi untuk menghapus permanen');
                    setTimeout(function() {
                        if (!document.body.contains(delBtn) || delBtn.disabled) return;
                        delBtn.setAttribute('data-armed', '0');
                        delBtn.classList.remove('btn-danger', 'text-white');
                        delBtn.classList.add('btn-light', 'text-danger');
                        delBtn.innerHTML = '<i class="bi bi-trash3"></i>';
                        delBtn.setAttribute('title', 'Hapus lampiran');
                    }, 3500);
                });
            }

            // Bind change events for all select filters
            [statusFilter, unitFilter, categoryFilter, yearFilter, fileFilter, perPageSelect].forEach(function(el) {
                if (el) {
                    el.addEventListener('change', function() {
                        currentPage = 1;
                        renderRepo();
                    });
                }
            });

            // Global reset function
            window.resetRepoFilters = function() {
                if (search) search.value = '';
                if (statusFilter) statusFilter.value = 'ALL';
                if (unitFilter) unitFilter.value = 'ALL';
                if (categoryFilter) categoryFilter.value = 'ALL';
                if (yearFilter) yearFilter.value = 'ALL';
                if (fileFilter) fileFilter.value = 'ALL';
                currentSortKey = 'date';
                currentSortDir = 'desc';
                updateSortHeadersUI();
                tabs.forEach(b => b.classList.remove('active'));
                const allTab = document.querySelector('.repo-tab-btn[data-type="ALL"]');
                if (allTab) allTab.classList.add('active');
                currentPage = 1;
                try { sessionStorage.removeItem(REPO_STATE_KEY); } catch (e) {}
                renderRepo();
            };

            // Ekspor baris terfilter ke Excel (.xlsx terformat rapi tanpa HTML badge)
            window.exportFilteredRepoToExcel = function() {
                const matched = getFilteredAndSortedRows();
                if (!matched.length) return;

                const headers = [
                    'No.',
                    'No. Naskah UNIPAR',
                    'No. Naskah Mitra',
                    'Jenis Dokumen',
                    'Status',
                    'Judul Kerja Sama',
                    'Mitra',
                    'Kategori Mitra',
                    'Unit Pengusul',
                    'Tanggal TTD / Penetapan',
                    'Masa Berlaku',
                    'Tanggal Berakhir',
                    'Penandatangan UNIPAR',
                    'Penandatangan Mitra',
                    'Naskah Utama',
                    'Jumlah Lampiran',
                    'Jumlah Riwayat Audit'
                ];

                const rows = matched.map(function(row, idx) {
                    const ds = row.dataset;
                    return [
                        idx + 1,
                        ds.exportDocNum || '-',
                        ds.exportPartnerNum || '-',
                        ds.exportType || '-',
                        ds.exportStatus || '-',
                        ds.exportTitle || '-',
                        ds.exportPartner || '-',
                        ds.exportCategory || '-',
                        ds.exportUnit || '-',
                        ds.exportDate || '-',
                        ds.exportValidity || '-',
                        ds.exportEndDate || '-',
                        ds.exportSigner1 || '-',
                        ds.exportSigner2 || '-',
                        ds.exportMainFile || 'Belum ada',
                        ds.exportAttachments || '0',
                        ds.exportAudit || '0'
                    ];
                });

                const today = new Date().toISOString().slice(0, 10);
                window.SimkermaXlsxExporter.exportWorkbook({
                    filename: `Repositori_Dokumen_Kerja_Sama_${today}.xlsx`,
                    name: 'Repositori Dokumen',
                    title: 'REPOSITORI DOKUMEN KERJA SAMA (MoU, MoA/PKS, IA)',
                    subtitle: 'Tab: ' + (typeof activeTypeTab !== 'undefined' && activeTypeTab ? activeTypeTab : 'Semua Jenis'),
                    headers: headers,
                    rows: rows,
                    forceTextCols: [1, 2, 9, 11]
                });
            };

            // Pulihkan state filter/tab/halaman & inisialisasi tabel
            restoreRepoState();
            updateSortHeadersUI();
            renderRepo();

            // Pintasan keyboard '/' untuk fokus langsung ke pencarian repositori
            document.addEventListener('keydown', function(e) {
                if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
                const tag = (document.activeElement?.tagName || '').toUpperCase();
                if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || document.activeElement?.isContentEditable) return;
                if (search && search.offsetParent !== null) {
                    e.preventDefault();
                    search.focus();
                    search.select();
                }
            });

            // Buka modal berkas otomatis pasca redirect unggah/hapus
            try {
                const urlObj = new URL(window.location.href);
                const openDocParam = urlObj.searchParams.get('open_attachments');
                if (openDocParam && payloadsData.byDocId && payloadsData.byDocId[openDocParam]) {
                    openAttachmentsModal(payloadsData.byDocId[openDocParam]);
                    urlObj.searchParams.delete('open_attachments');
                    window.history.replaceState({}, document.title, urlObj.pathname + urlObj.search);
                }
            } catch (e) {}
        });
        </script>
        @endpush
        @endif

    {{-- ===================================================================================== --}}
    {{-- 4. PENGAJUAN DAN PERSETUJUAN KERJA SAMA (SISTEM RESMI AKTIF & REAL FSM ENGINE)        --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 4)
        @php
            $stepperList = [
                'DRAFT' => ['1. DRAFT', 'bg-secondary text-white'],
                'REVIEW' => ['2. REVIEW', 'bg-info text-dark'],
                'VERIFIED' => ['3. VERIFIED', 'bg-primary text-white'],
                'ACTIVE' => ['4. ACTIVE', 'bg-success text-white'],
                'WARNING' => ['5. WARNING', 'bg-warning text-dark'],
                'EXPIRED' => ['6. EXPIRED', 'bg-danger text-white'],
                'CANCELLED' => ['7. CANCELLED', 'bg-dark text-white']
            ];
            $curSub4 = $activeSubMenu4 ?? 'tindak_lanjut';
            $canCreateM4 = $canCreateSubmission4 ?? in_array($activeRole, ['UNIT', 'ADMIN', 'MASTER'], true);
        @endphp

        <!-- SUB-MENU HEADER MENU 4 (PENGAJUAN | TINDAK LANJUT | KERJA SAMA) -->
        <div class="card border shadow-2xs mb-3 bg-white">
            <div class="card-body py-2.5 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="nav nav-pills gap-1.5" role="navigation" aria-label="Sub-menu Pengajuan dan Persetujuan">
                    @if ($canCreateM4)
                        <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'pengajuan']) }}"
                           class="nav-link btn-sm py-1.5 px-3 fw-semibold d-inline-flex align-items-center gap-1.5 {{ $curSub4 === 'pengajuan' ? 'active' : 'border text-dark bg-light-subtle' }}">
                            <i class="bi bi-file-earmark-plus"></i>
                            <span>Pengajuan</span>
                        </a>
                    @endif
                    <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'tindak_lanjut']) }}"
                       class="nav-link btn-sm py-1.5 px-3 fw-semibold d-inline-flex align-items-center gap-1.5 {{ $curSub4 === 'tindak_lanjut' ? 'active' : 'border text-dark bg-light-subtle' }}">
                        <i class="bi bi-inbox-fill"></i>
                        <span>Tindak Lanjut</span>
                        @if (($menu4FollowUpCount ?? 0) > 0)
                            <span class="badge rounded-pill {{ $curSub4 === 'tindak_lanjut' ? 'bg-white text-primary' : 'bg-warning text-dark' }}">{{ $menu4FollowUpCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'kerja_sama']) }}"
                       class="nav-link btn-sm py-1.5 px-3 fw-semibold d-inline-flex align-items-center gap-1.5 {{ $curSub4 === 'kerja_sama' ? 'active' : 'border text-dark bg-light-subtle' }}">
                        <i class="bi bi-collection-fill"></i>
                        <span>Kerja Sama</span>
                        <span class="badge rounded-pill {{ $curSub4 === 'kerja_sama' ? 'bg-white text-primary' : 'bg-light text-secondary border' }}">{{ ($menu4CooperationDocs ?? collect())->count() }}</span>
                    </a>
                </div>
                <div class="small text-muted">
                    <i class="bi bi-person-badge text-primary me-1"></i>Peran: <strong class="text-dark">{{ \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole) }}</strong>
                </div>
            </div>
        </div>

        {{-- ===================================================================================== --}}
        {{-- 1. FORMULIR PENGAJUAN DOKUMEN BARU (MoU / MoA / IA DENGAN DOKUMEN INDUK)              --}}
        {{-- ===================================================================================== --}}
        @if ($isCreatingNew)

            <div class="card card-wireframe mb-4 shadow-sm border">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="bi bi-file-earmark-plus text-primary me-2"></i> Pengajuan Dokumen Kerja Sama Baru
                        </h5>
                        <div class="small text-muted">
                            Pengajuan naskah kerja sama kemitraan institusi (<strong>MoU</strong>, <strong>MoA / PKS</strong>, atau <strong>IA</strong>) diterbitkan dengan status awal <strong>DRAFT</strong> untuk penelaahan internal naskah. Naskah turunan (MoA / IA) wajib merujuk pada dokumen induk yang telah terdaftar.
                        </div>
                    </div>
                    <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'tindak_lanjut']) }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Tindak Lanjut
                    </a>
                </div>
                <div class="card-body p-4">

                    <form method="POST" action="{{ route('simkerma.store-jalur1') }}" enctype="multipart/form-data" class="form-kerma-submission">
                        @csrf

                        <!-- =================================================================== -->
                        <!-- SECTION 1: KLASIFIKASI & INFORMASI DOKUMEN KERJA SAMA                -->
                        <!-- =================================================================== -->
                        <div class="card border mb-4 shadow-sm" style="border-radius: 8px;">
                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center gap-2">
                                <span class="badge bg-primary text-white rounded-pill px-2 py-1"><i class="bi bi-file-earmark-text"></i> Bagian 1</span>
                                <h6 class="mb-0 fw-bold text-dark fs-6">Klasifikasi &amp; Informasi Dokumen Kerja Sama</h6>
                            </div>
                            <div class="card-body p-3 p-md-4">
                                <!-- JENIS DOKUMEN -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Jenis Dokumen Kerja Sama : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <select name="doc_type" id="inputDocType" class="form-select" required onchange="toggleParentField()">
                                            <option value="MoU" selected>MoU (Nota Kesepahaman / Tingkat Institusi/Rektorat)</option>
                                            <option value="MoA / PKS">MoA / PKS (Perjanjian Kerja Sama / Tingkat Fakultas/UPPS)</option>
                                            <option value="IA">IA (Implementation Arrangement / Tingkat Program Studi/Unit)</option>
                                        </select>
                                        <div class="form-text text-muted">
                                            Pilih jenis naskah kerja sama yang diajukan. Untuk <strong>MoA / PKS</strong> dan <strong>IA</strong>, sistem mewajibkan pemilihan Dokumen Induk (MoU / MoA payung).
                                        </div>
                                    </div>
                                </div>

                                <!-- DOKUMEN INDUK (KONDISIONAL: JIKA MOA / IA) -->
                                <div class="row mb-3 align-items-center" id="parentDocRow" style="display: none;">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Dokumen Induk Rujukan : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <select name="parent_mou" id="inputParentMou" class="form-select" onchange="autoFillFromParent()">
                                            <option value="">-- Pilih Dokumen Induk (MoU / MoA yang Aktif Berlaku) --</option>
                                            @foreach ($registeredMous as $rMou)
                                                @php $rMouRef = (!empty($rMou->doc_number) && $rMou->doc_number !== '-') ? $rMou->doc_number : $rMou->doc_id; @endphp
                                                <option value="{{ $rMouRef }}" 
                                                        data-partner="{{ $rMou->partner_name }}"
                                                        data-category="{{ $rMou->partner_category }}"
                                                        data-scope="{{ $rMou->scope }}"
                                                        data-unit="{{ $rMou->unit }}">
                                                    [{{ $rMou->doc_type }}] {{ $rMouRef }} &bull; {{ $rMou->partner_name }} ({{ Str::limit($rMou->title, 45) }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="form-text text-muted">
                                            <i class="bi bi-info-circle me-1"></i> Wajib untuk MoA/PKS dan IA sesuai tata kelola IKU 6. Data mitra akan otomatis diselaraskan dengan dokumen induk terpilih.
                                        </div>
                                    </div>
                                </div>

                                <!-- JUDUL / TOPIK KERJA SAMA -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark" id="labelDocTitle">
                                        Judul / Topik Kerja Sama : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="title" class="form-control" placeholder="Contoh: Kerja Sama Penyelenggaraan Tridharma Perguruan Tinggi..." required>
                                    </div>
                                </div>

                                <!-- NOMOR NASKAH PIHAK 1 (INTERNAL UNIPAR) & NOMOR NASKAH PIHAK 2 (MITRA) -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Nomor Naskah UNIPAR :
                                        <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="doc_number" class="form-control font-monospace" placeholder="Kosongkan jika belum ada (otomatis diisi '-')">
                                        <div class="form-text text-muted">
                                            Nomor naskah resmi UNIPAR. Jika dikosongkan / belum diterbitkan, otomatis akan dicatat sebagai <code>-</code>.
                                        </div>
                                    </div>
                                </div>

                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Nomor Naskah Mitra :
                                        <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="partner_doc_number" class="form-control font-monospace" placeholder="Kosongkan jika belum ada (otomatis diisi '-')">
                                        <div class="form-text text-muted">
                                            Nomor naskah resmi dari pihak mitra luar / instansi mitra. Jika belum ada, otomatis akan dicatat sebagai <code>-</code>.
                                        </div>
                                    </div>
                                </div>

                                <!-- DESKRIPSI / URGENSI KERJA SAMA -->
                                <div class="row mb-0 align-items-start">
                                    <label class="col-md-3 col-form-label fw-bold text-dark pt-1">
                                        Deskripsi / Urgensi Kerja Sama :
                                    </label>
                                    <div class="col-md-9">
                                        <textarea name="description" class="form-control" rows="3" placeholder="Uraikan ringkasan substansi, pokok-pokok kesepakatan, tujuan, atau urgensi pelaksanaan kerja sama ini..."></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- =================================================================== -->
                        <!-- SECTION 2: IDENTITAS INTERNAL UNIPAR                                -->
                        <!-- =================================================================== -->
                        <div class="card border mb-4 shadow-sm" style="border-radius: 8px;">
                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center gap-2">
                                <span class="badge bg-primary text-white rounded-pill px-2 py-1"><i class="bi bi-building"></i> Bagian 2</span>
                                <h6 class="mb-0 fw-bold text-dark fs-6">Identitas Internal UNIPAR</h6>
                            </div>
                            <div class="card-body p-3 p-md-4">
                                <!-- UNIT PENGUSUL -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Unit Pengusul : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <select name="unit" class="form-select" required>
                                            @if (isset($campusUnits) && $campusUnits->isNotEmpty())
                                                @foreach ($campusUnits as $cu)
                                                    <option value="{{ $cu->name }}">{{ $cu->name }}</option>
                                                @endforeach
                                            @else
                                                <option>Biro Kerja Sama &amp; Urusan Internasional (BKUI)</option>
                                                <option>Program Studi Teknik Informatika</option>
                                                <option>Program Studi Sistem Informasi</option>
                                                <option>Program Studi Sistem Komputer</option>
                                                <option>Program Studi Bisnis Digital</option>
                                                <option>Program Studi Kewirausahaan</option>
                                                <option>Program Studi Hukum Bisnis</option>
                                                <option>Fakultas Ilmu Komputer</option>
                                                <option>Fakultas Ekonomi dan Bisnis</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>

                                <!-- PENANDATANGAN UNIPAR -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Penandatangan UNIPAR :
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="first_party_signer" class="form-control" placeholder="Nama lengkap &amp; gelar pejabat penandatangan dari UNIPAR">
                                    </div>
                                </div>

                                <!-- JABATAN PENANDATANGAN UNIPAR -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Jabatan Penandatangan :
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="first_party_position" class="form-control" placeholder="Contoh: Rektor, Dekan Fakultas Ilmu Komputer, Ketua LPPM">
                                    </div>
                                </div>

                                <!-- PIC UNIPAR -->
                                <div class="row mb-0 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        PIC / Narahubung UNIPAR :
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="pic_first_party" class="form-control" placeholder="Nama &amp; kontak narahubung pelaksanaan dari internal kampus">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- =================================================================== -->
                        <!-- SECTION 3: IDENTITAS MITRA KERJA SAMA                               -->
                        <!-- =================================================================== -->
                        <div class="card border mb-4 shadow-sm" style="border-radius: 8px;">
                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center gap-2">
                                <span class="badge bg-primary text-white rounded-pill px-2 py-1"><i class="bi bi-people"></i> Bagian 3</span>
                                <h6 class="mb-0 fw-bold text-dark fs-6">Identitas Mitra Kerja Sama</h6>
                            </div>
                            <div class="card-body p-3 p-md-4">
                                <!-- KATEGORI MITRA -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Kategori / Sektor Mitra : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <select name="category" id="category_jalur1" class="form-select" required>
                                            <option value="Perguruan Tinggi" selected>Perguruan Tinggi</option>
                                            <option value="DUDI / Swasta">DUDI / Swasta</option>
                                            <option value="BUMN">BUMN</option>
                                            <option value="Instansi Pemerintah">Instansi Pemerintah</option>
                                            <option value="Lembaga Keagamaan / Komunitas">Lembaga Keagamaan / Komunitas</option>
                                            <option value="Kesehatan">Kesehatan</option>
                                            <option value="Lainnya">Lainnya</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- NAMA MITRA -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Nama Mitra : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <div class="hybrid-partner-combobox position-relative">
                                            <div class="input-group">
                                                <span class="input-group-text bg-white border-end-0">
                                                    <i class="partner-input-icon bi bi-mortarboard-fill text-primary fs-5"></i>
                                                </span>
                                                <input type="text" name="partner_name" id="partner_name_jalur1" class="form-control border-start-0 smart-partner-input" 
                                                       placeholder="Ketik nama kampus (contoh: Sam Ratulangi, ITB, Parna Raya)..." 
                                                       value="{{ request('partner_name') }}"
                                                       list="partnerDatalist"
                                                       autocomplete="off" required>
                                                <button class="btn btn-outline-secondary btn-clear-partner d-none" type="button" title="Hapus / Reset Pilihan"><i class="bi bi-x-lg"></i></button>
                                                <button class="btn btn-primary btn-sm px-3 fw-bold btn-open-quick-add" type="button" title="Tambah Mitra Baru ke Master Data">
                                                    <i class="bi bi-plus-lg me-1"></i> Tambah Mitra
                                                </button>
                                            </div>
                                            <datalist id="partnerDatalist">
                                                @foreach ($partners as $p)
                                                    <option value="{{ $p->name }}">{{ $p->category }} &bull; {{ $p->city ?: 'Manado' }}</option>
                                                @endforeach
                                            </datalist>
                                            <!-- Floating Dropdown Suggestions -->
                                            <div class="partner-dropdown-menu shadow-lg bg-white border rounded mt-1 d-none position-absolute w-100" style="z-index: 1050; max-height: 280px; overflow-y: auto;"></div>
                                            <!-- Verified Info Banner -->
                                            <div class="partner-verified-info small mt-1.5 d-none"></div>
                                            <!-- Helper Tools -->
                                            <div class="d-flex flex-wrap justify-content-between align-items-center mt-1">
                                                <small class="partner-mode-desc text-muted"><i class="bi bi-database-check text-success me-1"></i>Direktori Resmi PDDikti Kemendikbudristek (4.650+ PT)</small>
                                                <a href="javascript:void(0)" class="small text-decoration-none text-primary btn-toggle-manual"><i class="bi bi-pencil-square me-1"></i>Ketik Manual / Luar Negeri</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- PENANDATANGAN MITRA -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Penandatangan Mitra :
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="second_party_signer" class="form-control" placeholder="Nama lengkap &amp; gelar pejabat penandatangan dari pihak Mitra">
                                    </div>
                                </div>

                                <!-- JABATAN PENANDATANGAN MITRA -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Jabatan Penandatangan :
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="second_party_position" class="form-control" placeholder="Contoh: Direktur Utama, Rektor, Kepala Dinas, General Manager">
                                    </div>
                                </div>

                                <!-- PIC MITRA -->
                                <div class="row mb-0 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        PIC / Narahubung Mitra :
                                    </label>
                                    <div class="col-md-9">
                                        <input type="text" name="pic_second_party" class="form-control" placeholder="Nama &amp; kontak narahubung dari pihak mitra">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- =================================================================== -->
                        <!-- SECTION 4: RUANG LINGKUP TRIDHARMA & NILAI KERJA SAMA                -->
                        <!-- =================================================================== -->
                        <div class="card border mb-4 shadow-sm" style="border-radius: 8px;">
                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center gap-2">
                                <span class="badge bg-primary text-white rounded-pill px-2 py-1"><i class="bi bi-diagram-3"></i> Bagian 4</span>
                                <h6 class="mb-0 fw-bold text-dark fs-6">Ruang Lingkup Kegiatan &amp; Nilai Kerja Sama</h6>
                            </div>
                            <div class="card-body p-3 p-md-4">
                                <!-- RUANG LINGKUP TRIDHARMA / MBKM -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Ruang Lingkup Kemitraan : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <div class="d-flex flex-wrap gap-3 p-2.5 bg-light rounded border">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="scope[]" value="Pendidikan" id="new_scope1" checked>
                                                <label class="form-check-label fw-medium text-dark" for="new_scope1">Pendidikan / Pengajaran</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="scope[]" value="Penelitian" id="new_scope2" checked>
                                                <label class="form-check-label fw-medium text-dark" for="new_scope2">Penelitian &amp; Publikasi</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="scope[]" value="Pengabdian kepada Masyarakat" id="new_scope3" checked>
                                                <label class="form-check-label fw-medium text-dark" for="new_scope3">Pengabdian kepada Masyarakat (PkM)</label>
                                            </div>
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="scope[]" value="Pengembangan SDM" id="new_scope4" checked>
                                                <label class="form-check-label fw-medium text-dark" for="new_scope4">Pengembangan SDM &amp; MBKM</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- NILAI REALISASI KERJA SAMA (OPSIONAL) -->
                                <div class="row mb-0 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Perkiraan Nilai Kerja Sama :
                                        <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                                    </label>
                                    <div class="col-md-9">
                                        <div class="input-group">
                                            <span class="input-group-text bg-light text-muted">Rp</span>
                                            <input type="text" name="nominal_value" class="form-control" placeholder="Contoh: 50.000.000 (Kosongkan jika non-finansial)">
                                        </div>
                                        <div class="form-text text-muted">Diisi jika naskah kerja sama memiliki komitmen pendanaan kegiatan atau hibah.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- =================================================================== -->
                        <!-- SECTION 5: PERIODE MASA BERLAKU & BERKAS NASKAH                     -->
                        <!-- =================================================================== -->
                        <div class="card border mb-4 shadow-sm" style="border-radius: 8px;">
                            <div class="card-header bg-light py-2 px-3 border-bottom d-flex align-items-center gap-2">
                                <span class="badge bg-primary text-white rounded-pill px-2 py-1"><i class="bi bi-clock-history"></i> Bagian 5</span>
                                <h6 class="mb-0 fw-bold text-dark fs-6">Periode Masa Berlaku &amp; Berkas Naskah</h6>
                            </div>
                            <div class="card-body p-3 p-md-4">
                                <!-- TANGGAL MULAI BERLAKU -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Tanggal Mulai Berlaku :
                                        <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                                    </label>
                                    <div class="col-md-9">
                                        <input type="date" name="start_date" id="inputStartDate" class="form-control" onchange="calculateEndDate()">
                                        <div class="form-text text-muted">Opsional pada tahap draf awal; wajib ditetapkan saat transisi pengesahan/ACTIVE.</div>
                                    </div>
                                </div>

                                <!-- MASA BERLAKU TAHUN -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Masa Berlaku (Tahun) :
                                        <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                                    </label>
                                    <div class="col-md-9">
                                        <div class="input-group">
                                            <input type="number" min="1" max="10" name="validity_years" id="inputValidityYears" class="form-control" oninput="calculateEndDate()">
                                            <span class="input-group-text bg-light text-muted">Tahun</span>
                                        </div>
                                        <input type="hidden" name="validity" id="inputValidity">
                                        <div class="form-text text-muted">Masa berlaku standar naskah MoU/MoA perguruan tinggi berkisar antara 1 hingga 5 tahun.</div>
                                    </div>
                                </div>

                                <!-- TANGGAL BERAKHIR -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Tanggal Berakhir :
                                    </label>
                                    <div class="col-md-9">
                                        <input type="date" name="end_date" id="inputEndDate" class="form-control bg-light" readonly>
                                        <div class="form-text text-muted">
                                            <i class="bi bi-calculator me-1"></i> Terkalkulasi otomatis (read-only): <em>Tanggal Mulai</em> + <em>Masa Berlaku (Tahun)</em>.
                                        </div>
                                    </div>
                                </div>

                                <!-- UPLOAD DRAF NASKAH (PDF / DOCX) -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark" id="labelUploadDraft">
                                        Upload Draf Naskah (PDF / Word .docx) : <span class="text-danger">*</span>
                                    </label>
                                    <div class="col-md-9">
                                        <input type="file" name="draft_file" class="form-control" accept=".pdf,.docx" required>
                                        <div class="form-text text-muted">Format berkas: <strong>PDF (.pdf)</strong> atau <strong>Word (.docx)</strong>. Berkas draf awal untuk ditelaah oleh Tim Legal &amp; Pimpinan.</div>
                                    </div>
                                </div>

                                <!-- UPLOAD PROPOSAL & RENCANA KEGIATAN (OPSIONAL) -->
                                <div class="row mb-3 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Proposal / Rencana Kegiatan :
                                        <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                                    </label>
                                    <div class="col-md-9">
                                        <div class="row g-2">
                                            <div class="col-sm-6">
                                                <input type="file" name="proposal_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx">
                                                <div class="form-text text-muted" style="font-size: 0.72rem;">Berkas Proposal Kerja Sama (PDF/Word)</div>
                                            </div>
                                            <div class="col-sm-6">
                                                <input type="file" name="rencana_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                                <div class="form-text text-muted" style="font-size: 0.72rem;">Rencana Kegiatan / TOR (PDF/Word/Excel)</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- UPLOAD DOKUMEN PENDUKUNG (MULTI-FILE OPSIONAL) -->
                                <div class="row mb-0 align-items-center">
                                    <label class="col-md-3 col-form-label fw-bold text-dark">
                                        Dokumen Pendukung :
                                        <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                                    </label>
                                    <div class="col-md-9">
                                        <input type="file" name="supporting_files[]" class="form-control form-control-sm" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                        <div class="form-text text-muted">Notula pembahasan, surat tugas, profil/legalitas mitra, dll. (Dapat memilih lebih dari satu file sekaligus).</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TOMBOL AKSI SIMPAN -->
                        <div class="row pt-2">
                            <div class="col-12 d-flex flex-wrap justify-content-end gap-2">
                                <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'tindak_lanjut']) }}" class="btn btn-outline-secondary px-4 py-2">
                                    <i class="bi bi-x-circle me-1"></i> Batal
                                </a>
                                <button type="submit" name="submit_action" value="draft" class="btn btn-outline-primary fw-bold px-4 py-2" id="btnSaveDraftSubmission">
                                    <i class="bi bi-save me-1"></i> Simpan Sebagai Draf
                                </button>
                                <button type="submit" name="submit_action" value="submit_review" class="btn btn-primary fw-bold px-4 py-2 shadow-sm" id="btnSubmitSubmission">
                                    <i class="bi bi-send-check me-1"></i> Simpan &amp; Ajukan ke Pemeriksaan
                                </button>
                            </div>
                        </div>
                    </form>                </div>
            </div>

            <script>
            function toggleParentField() {
                const docType = document.getElementById('inputDocType').value;
                const parentRow = document.getElementById('parentDocRow');
                const parentSelect = document.getElementById('inputParentMou');
                const btnDraft = document.getElementById('btnSaveDraftSubmission');
                const btnSubmit = document.getElementById('btnSubmitSubmission');
                const labelTitle = document.getElementById('labelDocTitle');
                const labelDraft = document.getElementById('labelUploadDraft');

                if (docType === 'MoU') {
                    parentRow.style.display = 'none';
                    parentSelect.removeAttribute('required');
                    parentSelect.value = '';
                    if (btnDraft) btnDraft.innerHTML = '<i class="bi bi-save me-1"></i> Simpan Sebagai Draf MoU';
                    if (btnSubmit) btnSubmit.innerHTML = '<i class="bi bi-send-check me-1"></i> Simpan &amp; Ajukan MoU ke Pemeriksaan';
                    if (labelTitle) labelTitle.innerHTML = 'Judul / Topik Kerja Sama MoU : <span class="text-danger">*</span>';
                    if (labelDraft) labelDraft.innerHTML = 'Upload Draf Naskah MoU (PDF / Word .docx) : <span class="text-danger">*</span>';
                } else {
                    parentRow.style.display = 'flex';
                    parentSelect.setAttribute('required', 'required');
                    if (btnDraft) btnDraft.innerHTML = '<i class="bi bi-save me-1"></i> Simpan Sebagai Draf ' + docType;
                    if (btnSubmit) btnSubmit.innerHTML = '<i class="bi bi-send-check me-1"></i> Simpan &amp; Ajukan ' + docType + ' ke Pemeriksaan';
                    if (labelTitle) labelTitle.innerHTML = 'Judul / Topik ' + docType + ' : <span class="text-danger">*</span>';
                    if (labelDraft) labelDraft.innerHTML = 'Upload Draf Naskah ' + docType + ' (PDF / Word .docx) : <span class="text-danger">*</span>';
                }
            }

            function autoFillFromParent() {
                const parentSelect = document.getElementById('inputParentMou');
                if (!parentSelect) return;
                const selectedOpt = parentSelect.options[parentSelect.selectedIndex];
                if (!selectedOpt || !selectedOpt.value) return;

                const partnerName = selectedOpt.getAttribute('data-partner');
                const category = selectedOpt.getAttribute('data-category');

                if (partnerName) {
                    const partnerInput = document.getElementById('partner_name_jalur1');
                    if (partnerInput && !partnerInput.value) {
                        partnerInput.value = partnerName;
                    }
                }
                if (category) {
                    const catSelect = document.getElementById('category_jalur1');
                    if (catSelect) {
                        for (let i = 0; i < catSelect.options.length; i++) {
                            if (catSelect.options[i].value === category) {
                                catSelect.selectedIndex = i;
                                break;
                            }
                        }
                    }
                }
            }

            function calculateEndDate() {
                const startEl = document.getElementById('inputStartDate');
                const yearsEl = document.getElementById('inputValidityYears');
                const endEl = document.getElementById('inputEndDate');
                const validityEl = document.getElementById('inputValidity');

                if (!startEl || !yearsEl || !endEl) return;

                const years = parseInt(yearsEl.value, 10);
                if (validityEl) {
                    validityEl.value = (years && !isNaN(years)) ? (years + ' Tahun') : '';
                }

                if (!startEl.value || isNaN(years) || years <= 0) {
                    endEl.value = '';
                    return;
                }

                const startDate = new Date(startEl.value);
                if (isNaN(startDate.getTime())) {
                    endEl.value = '';
                    return;
                }

                const endDate = new Date(startDate);
                endDate.setFullYear(endDate.getFullYear() + years);
                const yyyy = endDate.getFullYear();
                const mm = String(endDate.getMonth() + 1).padStart(2, '0');
                const dd = String(endDate.getDate()).padStart(2, '0');
                endEl.value = `${yyyy}-${mm}-${dd}`;
            }
            document.addEventListener('DOMContentLoaded', function() {
                toggleParentField();
                if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
                    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
                    tooltipTriggerList.map(function (tooltipTriggerEl) {
                        return new bootstrap.Tooltip(tooltipTriggerEl);
                    });
                }
            });
            </script>

        {{-- ===================================================================================== --}}
        {{-- 2. FORMULIR PENGAJUAN DOKUMEN TURUNAN (MoA / IA) MENURUT INDUK MOU                    --}}
        {{-- ===================================================================================== --}}
        @elseif ($isCreatingDerive)

            <div class="card card-wireframe mb-4 shadow-sm border">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="bi bi-diagram-3-fill text-primary me-2"></i> Formulir Dokumen Turunan ({{ $prefillDeriveType }})
                        </h5>
                        <div class="small text-muted">
                            Menurunkan naskah turunan pelaksanaan dari dokumen induk <strong>{{ $prefillParentDocNumber ?: $prefillParentId }}</strong> bersama mitra <strong>{{ $prefillPartnerName }}</strong>.
                        </div>
                    </div>
                    <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $prefillParentId]) }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Dokumen Induk
                    </a>
                </div>
                <div class="card-body p-4">

                    <form method="POST" action="{{ route('simkerma.store-jalur1') }}" enctype="multipart/form-data" class="form-kerma-submission">
                        @csrf
                        <input type="hidden" name="parent_mou" value="{{ $prefillParentDocNumber ?: $prefillParentId }}">

                        <!-- DOKUMEN INDUK INFORMASI -->
                        <div class="alert alert-info py-2 px-3 small mb-4 d-flex align-items-center gap-2 border shadow-sm">
                            <i class="bi bi-link-45deg fs-4 text-primary"></i>
                            <div>
                                <strong>Menginduk ke Naskah Resmi:</strong> Dokumen turunan ini akan terikat secara hukum pada MoU Induk <strong>{{ $prefillParentDocNumber ?: $prefillParentId }}</strong> bersama mitra <strong>{{ $prefillPartnerName }}</strong>.
                            </div>
                        </div>

                        <!-- 1. JUDUL / NAMA KERJA SAMA TURUNAN -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Judul Naskah Turunan : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="title" class="form-control" placeholder="Contoh: Perjanjian Kerja Sama Penyelenggaraan Program Magang Industri MBKM..." required>
                            </div>
                        </div>

                        <!-- 2. JENIS DOKUMEN TURUNAN -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Jenis Dokumen Turunan : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <select name="doc_type" class="form-select" required>
                                    <option value="MoA / PKS" {{ stripos($prefillDeriveType, 'MoA') !== false ? 'selected' : '' }}>MoA / PKS (Perjanjian Kerja Sama &mdash; Tingkat Fakultas)</option>
                                    <option value="IA" {{ stripos($prefillDeriveType, 'IA') !== false ? 'selected' : '' }}>IA (Implementation Arrangement &mdash; Tingkat Prodi/Lab)</option>
                                </select>
                            </div>
                        </div>

                        <!-- 3. IDENTITAS UNIT PELAKSANA -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Unit Pelaksana (Pihak I) : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <select name="unit" class="form-select" required>
                                    @if (isset($campusUnits) && $campusUnits->isNotEmpty())
                                        @foreach ($campusUnits as $cu)
                                            <option value="{{ $cu->name }}">{{ $cu->name }}</option>
                                        @endforeach
                                    @else
                                        <option>Biro Kerja Sama &amp; Urusan Internasional (BKUI)</option>
                                        <option>Program Studi Teknik Informatika</option>
                                        <option>Program Studi Sistem Informasi</option>
                                        <option>Program Studi Sistem Komputer</option>
                                        <option>Program Studi Bisnis Digital</option>
                                        <option>Program Studi Kewirausahaan</option>
                                        <option>Program Studi Hukum Bisnis</option>
                                        <option>Fakultas Ilmu Komputer</option>
                                        <option>Fakultas Ekonomi dan Bisnis</option>
                                    @endif
                                </select>
                            </div>
                        </div>

                        <!-- 4. MITRA (PREFILLED DARI INDUK) -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Nama Mitra : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="partner_name" class="form-control bg-light" value="{{ $prefillPartnerName }}" required>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Kategori Mitra :
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="category" class="form-control bg-light" value="{{ $prefillCategory }}">
                            </div>
                        </div>

                        <!-- 4b. PEJABAT PENANDATANGAN & PIC TURUNAN (DEKAN / KAPRODI & MITRA) -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Penandatangan &amp; Jabatan UNIPAR :
                            </label>
                            <div class="col-md-9">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <input type="text" name="first_party_signer" class="form-control form-control-sm" placeholder="Nama lengkap &amp; gelar pejabat UNIPAR">
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="text" name="first_party_position" class="form-control form-control-sm" placeholder="Contoh: Dekan Fakultas / Kaprodi / Kepala Unit">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Penandatangan &amp; Jabatan Mitra :
                            </label>
                            <div class="col-md-9">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <input type="text" name="second_party_signer" class="form-control form-control-sm" placeholder="Nama lengkap &amp; gelar pejabat Mitra">
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="text" name="second_party_position" class="form-control form-control-sm" placeholder="Contoh: Direktur / Manager / Kepala Bagian">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                PIC / Narahubung Kedua Pihak :
                            </label>
                            <div class="col-md-9">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <input type="text" name="pic_first_party" class="form-control form-control-sm" placeholder="PIC Internal UNIPAR (Nama &amp; Kontak)">
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="text" name="pic_second_party" class="form-control form-control-sm" placeholder="PIC Pihak Mitra (Nama &amp; Kontak)">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. RUANG LINGKUP SPESIFIK -->
                        <div class="row mb-3 align-items-start">
                            <label class="col-md-3 col-form-label fw-bold text-dark pt-1">
                                Ruang Lingkup Spesifik : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <textarea name="scope" class="form-control" rows="3" placeholder="Rincian bentuk kegiatan pelaksanaan kerja sama..." required></textarea>
                            </div>
                        </div>

                        <!-- 6. NOMINAL / NILAI DANA -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Nilai Anggaran / Dana (Jika Ada) :
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="nominal_value" class="form-control" placeholder="Contoh: Rp 50.000.000 / Non-finansial (In-kind)">
                            </div>
                        </div>

                        <!-- 7. UPLOAD DRAFT PDF / DOCX -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Upload Draf Dokumen (PDF / Word .docx) : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <input type="file" name="draft_file" class="form-control" accept=".pdf,.docx" required>
                            </div>
                        </div>

                        <!-- 7b. PROPOSAL, RENCANA KEGIATAN & DOKUMEN PENDUKUNG (OPSIONAL) -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Proposal &amp; Pendukung :
                                <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                            </label>
                            <div class="col-md-9">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <input type="file" name="proposal_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx">
                                        <div class="text-muted mt-0.5" style="font-size: 0.7rem;">Proposal / Rencana Kegiatan (PDF/Word)</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="file" name="supporting_files[]" class="form-control form-control-sm" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                        <div class="text-muted mt-0.5" style="font-size: 0.7rem;">Dokumen Pendukung (Multi-file)</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 8. TANGGAL & DURASI -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Periode Berlaku :
                            </label>
                            <div class="col-md-9">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <input type="date" name="start_date" class="form-control" value="{{ date('Y-m-d') }}">
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="date" name="end_date" class="form-control" value="{{ date('Y-m-d', strtotime('+1 year')) }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TOMBOL AKSI -->
                        <div class="row pt-2">
                            <div class="col-md-9 offset-md-3 d-flex flex-wrap gap-2">
                                <button type="submit" name="submit_action" value="draft" class="btn btn-outline-primary fw-bold px-4 py-2">
                                    <i class="bi bi-save me-1"></i> Simpan Sebagai Draf
                                </button>
                                <button type="submit" name="submit_action" value="submit_review" class="btn btn-primary fw-bold px-4 py-2 shadow-sm">
                                    <i class="bi bi-send-check me-1"></i> Simpan &amp; Ajukan ke Pemeriksaan
                                </button>
                                <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $prefillParentId]) }}" class="btn btn-outline-secondary px-3 py-2">Batal</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        {{-- ===================================================================================== --}}
        {{-- 3. FORMULIR PENCATATAN KERJA SAMA LAMPAU (LEGACY / PRA-SISTEM)                        --}}
        {{-- ===================================================================================== --}}
        @elseif ($isCreatingLegacy)

            <div class="card card-wireframe mb-4 shadow-sm border">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                    <div>
                        <h5 class="card-title mb-0 fw-bold text-dark">
                            <i class="bi bi-clock-history text-dark me-2"></i> Pencatatan Dokumen Kerja Sama Lampau (Arsip Pra-Sistem)
                        </h5>
                        <div class="small text-muted">
                            Pencatatan naskah kerja sama fisik (MoU / MoA / IA) yang telah ditandatangani sebelum implementasi SIM-KERMA. Status ditentukan otomatis (<strong>ACTIVE</strong> jika masa berlaku masih aktif, atau <strong>EXPIRED</strong> jika telah berakhir). Dokumen dapat sewaktu-waktu diperpanjang / direaktivasi kembali ke status <strong>DRAFT</strong>.
                        </div>
                    </div>
                    <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'tindak_lanjut']) }}" class="btn btn-outline-secondary btn-sm fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Tindak Lanjut
                    </a>
                </div>
                <div class="card-body p-4">

                    <form method="POST" action="{{ route('simkerma.store-legacy') }}" enctype="multipart/form-data" class="form-kerma-submission">
                        @csrf

                        <!-- 1. JENIS DOKUMEN -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Jenis Dokumen Kerja Sama : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <select name="doc_type" id="legacy_doc_type" class="form-select" required onchange="toggleLegacyParentField()">
                                    <option value="MoU">MoU (Nota Kesepahaman / Tingkat Institusi/Rektorat)</option>
                                    <option value="MoA / PKS">MoA / PKS (Perjanjian Kerja Sama / Tingkat Fakultas/UPPS)</option>
                                    <option value="IA">IA (Implementation Arrangement / Tingkat Program Studi/Unit)</option>
                                </select>
                            </div>
                        </div>

                        <!-- 2. JUDUL / TOPIK KERJA SAMA -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Judul / Topik Kerja Sama : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <input type="text" name="title" class="form-control" required>
                            </div>
                        </div>

                        <!-- 3. NOMOR NASKAH PIHAK I & PIHAK II -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Nomor Naskah Pihak I : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-4">
                                <input type="text" name="doc_number" class="form-control font-monospace" required>
                                <div class="text-muted" style="font-size: 0.72rem;">Nomor resmi yang tercantum pada naskah fisik institusi.</div>
                            </div>
                            <label class="col-md-2 col-form-label fw-bold text-dark text-md-end">
                                Nomor Naskah Pihak II :
                            </label>
                            <div class="col-md-3">
                                <input type="text" name="partner_doc_number" class="form-control font-monospace">
                                <div class="text-muted" style="font-size: 0.72rem;">Opsional jika ada penomoran dari pihak mitra.</div>
                            </div>
                        </div>

                        <!-- 4. DOKUMEN INDUK MOU (JIKA MOA/IA) -->
                        <div class="row mb-3 align-items-center" id="legacy_parent_row" style="display: none;">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Dokumen Induk MoU :
                            </label>
                            <div class="col-md-9">
                                <select name="parent_mou" class="form-select">
                                    <option value="-">-- Tidak Menginduk / Dokumen Mandiri (-) --</option>
                                    @foreach ($registeredMous as $rMou)
                                        <option value="{{ $rMou->doc_number ?: $rMou->doc_id }}">{{ $rMou->doc_number ?: $rMou->doc_id }} - {{ $rMou->partner_name }} ({{ $rMou->title }})</option>
                                    @endforeach
                                </select>
                                <div class="text-muted" style="font-size: 0.72rem;">Pilih dokumen payung MoU jika naskah ini merupakan MoA atau IA turunan.</div>
                            </div>
                        </div>

                        <!-- 5. UNIT PENGUSUL / PELAKSANA & KATEGORI MITRA -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Unit Pengusul / Pelaksana : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-4">
                                <select name="unit" class="form-select" required>
                                    @if (isset($campusUnits) && $campusUnits->isNotEmpty())
                                        @foreach ($campusUnits as $cu)
                                            <option value="{{ $cu->name }}">{{ $cu->name }}</option>
                                        @endforeach
                                    @else
                                        <option>Biro Kerja Sama &amp; Urusan Internasional (BKUI)</option>
                                        <option>Program Studi Teknik Informatika</option>
                                        <option>Program Studi Sistem Informasi</option>
                                        <option>Program Studi Sistem Komputer</option>
                                        <option>Program Studi Bisnis Digital</option>
                                        <option>Program Studi Kewirausahaan</option>
                                        <option>Program Studi Hukum Bisnis</option>
                                        <option>Fakultas Ilmu Komputer</option>
                                        <option>Fakultas Ekonomi dan Bisnis</option>
                                    @endif
                                </select>
                            </div>
                            <label class="col-md-2 col-form-label fw-bold text-dark text-md-end">
                                Kategori Mitra : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-3">
                                <select name="category" id="category_legacy" class="form-select" required>
                                    <option value="Perguruan Tinggi Dalam Negeri" selected>Perguruan Tinggi Dalam Negeri</option>
                                    <option value="Perguruan Tinggi Luar Negeri">Perguruan Tinggi Luar Negeri</option>
                                    <option value="DUDI / Swasta">DUDI / Swasta</option>
                                    <option value="Instansi Pemerintah">Instansi Pemerintah</option>
                                    <option value="BUMN / BUMD">BUMN / BUMD</option>
                                    <option value="Organisasi Non-Profit / NGO">Organisasi Non-Profit / NGO</option>
                                </select>
                            </div>
                        </div>

                        <!-- 6. NAMA MITRA -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Nama Lembaga Mitra : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <div class="hybrid-partner-combobox position-relative">
                                    <div class="input-group">
                                        <span class="input-group-text bg-white border-end-0">
                                            <i class="partner-input-icon bi bi-mortarboard-fill text-primary fs-5"></i>
                                        </span>
                                        <input type="text" name="partner_name" id="partner_name_legacy" class="form-control border-start-0 smart-partner-input" 
                                               placeholder="Ketik nama kampus (contoh: Sam Ratulangi, ITB, Parna Raya)..." 
                                               list="partnerDatalistLegacy"
                                               autocomplete="off" required>
                                        <button class="btn btn-outline-secondary btn-clear-partner d-none" type="button" title="Hapus / Reset Pilihan"><i class="bi bi-x-lg"></i></button>
                                        <button class="btn btn-primary btn-sm px-3 fw-bold btn-open-quick-add" type="button" title="Tambah Mitra Baru ke Master Data">
                                            <i class="bi bi-plus-lg me-1"></i> Tambah Mitra
                                        </button>
                                    </div>
                                    <datalist id="partnerDatalistLegacy">
                                        @foreach ($partners as $p)
                                            <option value="{{ $p->name }}">{{ $p->category }} &bull; {{ $p->city ?: 'Manado' }}</option>
                                        @endforeach
                                    </datalist>
                                    <!-- Floating Dropdown Suggestions -->
                                    <div class="partner-dropdown-menu shadow-lg bg-white border rounded mt-1 d-none position-absolute w-100" style="z-index: 1050; max-height: 280px; overflow-y: auto;"></div>
                                    <!-- Verified Info Banner -->
                                    <div class="partner-verified-info small mt-1.5 d-none"></div>
                                    <!-- Helper Tools -->
                                    <div class="d-flex flex-wrap justify-content-between align-items-center mt-1">
                                        <small class="partner-mode-desc text-muted"><i class="bi bi-database-check text-success me-1"></i>Direktori Resmi PDDikti Kemendikbudristek (4.650+ PT)</small>
                                        <a href="javascript:void(0)" class="small text-decoration-none text-primary btn-toggle-manual"><i class="bi bi-pencil-square me-1"></i>Ketik Manual / Luar Negeri</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 7. PENANDATANGAN PIHAK I & PIHAK II -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Penandatangan UNIPAR : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-4">
                                <input type="text" name="first_party_signer" class="form-control" placeholder="Nama & gelar" required>
                            </div>
                            <label class="col-md-2 col-form-label fw-bold text-dark text-md-end">
                                Jabatan :
                            </label>
                            <div class="col-md-3">
                                <input type="text" name="first_party_position" class="form-control" placeholder="Contoh: Rektor">
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Penandatangan Mitra : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-4">
                                <input type="text" name="second_party_signer" class="form-control" placeholder="Nama & gelar" required>
                            </div>
                            <label class="col-md-2 col-form-label fw-bold text-dark text-md-end">
                                Jabatan :
                            </label>
                            <div class="col-md-3">
                                <input type="text" name="second_party_position" class="form-control" placeholder="Contoh: Direktur Utama">
                            </div>
                        </div>

                        <!-- 8. TANGGAL MULAI, MASA BERLAKU, & TANGGAL BERAKHIR OTOMATIS -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Periode Masa Berlaku : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <div class="row g-2 align-items-center">
                                    <div class="col-sm-4">
                                        <label class="text-muted small mb-1">Tanggal Mulai / Penandatanganan:</label>
                                        <input type="date" name="start_date" id="legacy_start_date" class="form-control" value="{{ date('Y-m-d', strtotime('-2 years')) }}" required onchange="calculateLegacyEndDate()">
                                    </div>
                                    <div class="col-sm-3">
                                        <label class="text-muted small mb-1">Masa Berlaku (Tahun):</label>
                                        <input type="number" name="validity_years" id="legacy_validity_years" class="form-control" value="3" min="1" max="25" required onchange="calculateLegacyEndDate()" onkeyup="calculateLegacyEndDate()">
                                    </div>
                                    <div class="col-sm-5">
                                        <label class="text-muted small mb-1">Tanggal Berakhir (Otomatis):</label>
                                        <input type="date" name="end_date" id="legacy_end_date" class="form-control bg-light" readonly>
                                    </div>
                                </div>
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <span id="legacy_status_badge" class="badge bg-success px-2.5 py-1.5 shadow-sm">
                                        <i class="bi bi-check-circle-fill me-1"></i> ACTIVE (Berlaku Sah)
                                    </span>
                                    <span id="legacy_status_text" class="text-success small fw-medium">
                                        Status awal otomatis dihitung dari tanggal berakhir naskah.
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- 9. RUANG LINGKUP TRIDHARMA -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Ruang Lingkup Kemitraan :
                            </label>
                            <div class="col-md-9">
                                <div class="d-flex flex-wrap gap-3 p-2 bg-light rounded border">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="scope[]" value="Pendidikan" id="leg_scope1" checked>
                                        <label class="form-check-label" for="leg_scope1">Pendidikan</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="scope[]" value="Penelitian" id="leg_scope2" checked>
                                        <label class="form-check-label" for="leg_scope2">Penelitian</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="scope[]" value="Pengabdian kepada Masyarakat" id="leg_scope3" checked>
                                        <label class="form-check-label" for="leg_scope3">Pengabdian kepada Masyarakat</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="scope[]" value="Pengembangan SDM" id="leg_scope4" checked>
                                        <label class="form-check-label" for="leg_scope4">Pengembangan SDM</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 10. UPLOAD SCAN NASKAH ASLI (PDF) -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Scan Naskah Asli (PDF) : <span class="text-danger">*</span>
                            </label>
                            <div class="col-md-9">
                                <input type="file" name="signed_file" class="form-control" accept=".pdf" required>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    Unggah berkas scan naskah asli bertandatangan fisik (format PDF) untuk diarsipkan dalam repositori digital institusi.
                                </div>
                            </div>
                        </div>

                        <!-- 10b. PROPOSAL, RENCANA KEGIATAN & DOKUMEN PENDUKUNG (OPSIONAL) -->
                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Proposal / Rencana Kegiatan :
                                <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                            </label>
                            <div class="col-md-9">
                                <div class="row g-2">
                                    <div class="col-sm-6">
                                        <input type="file" name="proposal_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx">
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Berkas Proposal Kerja Sama (PDF/Word)</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <input type="file" name="rencana_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx">
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Rencana Kegiatan / TOR (PDF/Word/Excel)</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3 align-items-center">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Dokumen Pendukung :
                                <span class="badge bg-light text-secondary border fw-normal ms-1">Opsional</span>
                            </label>
                            <div class="col-md-9">
                                <input type="file" name="supporting_files[]" class="form-control form-control-sm" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                    Notula rapat, surat tugas, legalitas mitra, dll. (Dapat memilih beberapa file sekaligus).
                                </div>
                            </div>
                        </div>

                        <!-- 11. RINGKASAN DESKRIPSI -->
                        <div class="row mb-3">
                            <label class="col-md-3 col-form-label fw-bold text-dark">
                                Ringkasan / Catatan Naskah :
                            </label>
                            <div class="col-md-9">
                                <textarea name="description" class="form-control" rows="3"></textarea>
                            </div>
                        </div>

                        <!-- TOMBOL AKSI -->
                        <div class="row pt-2">
                            <div class="col-md-9 offset-md-3">
                                <button type="submit" class="btn btn-dark fw-bold px-4 py-2 shadow-sm">
                                    <i class="bi bi-clock-history me-1"></i> Simpan Arsip Kerja Sama Lampau
                                </button>
                                <a href="{{ route('simkerma.index', ['menu' => 4]) }}" class="btn btn-outline-secondary ms-2 px-3 py-2">Batal</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <script>
            function toggleLegacyParentField() {
                const docType = document.getElementById('legacy_doc_type').value;
                const parentRow = document.getElementById('legacy_parent_row');
                if (docType === 'MoU') {
                    parentRow.style.display = 'none';
                } else {
                    parentRow.style.display = 'flex';
                }
            }

            function calculateLegacyEndDate() {
                const startVal = document.getElementById('legacy_start_date').value;
                const yearsInput = document.getElementById('legacy_validity_years');
                const years = parseInt(yearsInput.value, 10);
                const endEl = document.getElementById('legacy_end_date');
                const badgeEl = document.getElementById('legacy_status_badge');
                const textEl = document.getElementById('legacy_status_text');

                if (!startVal || isNaN(years) || years < 1) return;

                const parts = startVal.split('-');
                if (parts.length !== 3) return;

                const startYear = parseInt(parts[0], 10);
                const startMonth = parseInt(parts[1], 10);
                const startDay = parseInt(parts[2], 10);

                const endYear = startYear + years;
                const endStr = `${endYear}-${String(startMonth).padStart(2, '0')}-${String(startDay).padStart(2, '0')}`;
                endEl.value = endStr;

                // Cek status terhadap tanggal hari ini
                const today = new Date();
                const todayStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

                if (endStr >= todayStr) {
                    badgeEl.className = 'badge bg-success px-2.5 py-1.5 shadow-sm';
                    badgeEl.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> ACTIVE (Berlaku Sah)';
                    textEl.innerHTML = 'Dokumen masih dalam periode masa berlaku sah.';
                    textEl.className = 'text-success small fw-medium';
                } else {
                    badgeEl.className = 'badge bg-danger px-2.5 py-1.5 shadow-sm';
                    badgeEl.innerHTML = '<i class="bi bi-clock-history me-1"></i> EXPIRED (Kedaluwarsa)';
                    textEl.innerHTML = 'Masa berlaku dokumen telah lampau. Dokumen dapat langsung diperpanjang / direaktivasi ke DRAFT.';
                    textEl.className = 'text-danger small fw-medium';
                }
            }

            document.addEventListener('DOMContentLoaded', function() {
                calculateLegacyEndDate();
            });
            </script>

        {{-- Detail Dokumen Kerja Sama dikonsolidasikan tunggal di Menu 3 --}}
@else

            {{-- ================================================================================= --}}
            {{-- VERSI 2.0: TABEL LENGKAP SEMUA PENGAJUAN KERJA SAMA DENGAN DEDICATED QR CODE CELL --}}
            {{-- Menggantikan Dropdown Menu Sesuai Permintaan Jordan (Rinci, Menurun ke Bawah)      --}}
            {{-- ================================================================================= --}}

            @php
                $displayDocsM4 = $menu4SubDocuments ?? $documents;
                $cntAllM4 = $displayDocsM4->count();
                $cntProcessM4 = $displayDocsM4->whereIn('status', ['DRAFT', 'REVIEW', 'LEGAL_REVIEW', 'VERIFIED', 'APPROVED'])->count();
                $cntRenewM4 = $displayDocsM4->whereIn('status', ['WARNING', 'WARNING_EXPIRY', 'EXPIRED'])->count();
                $cntActiveM4 = $displayDocsM4->where('status', 'ACTIVE')->count();

                // Pin sementara dokumen target Adendum ke baris paling atas (No. 1) tanpa mengubah urutan permanen DB
                $pinnedFocusDocId = trim((string) (
                    request()->query('open_modal')
                    ?: request()->query('pin_doc')
                    ?: (request()->query('intent') === 'renew' ? request()->query('doc') : '')
                ));
                $pinnedDocModel = $pinnedFocusDocId !== '' ? $displayDocsM4->firstWhere('doc_id', $pinnedFocusDocId) : null;
                $tableDocuments = $pinnedDocModel
                    ? $displayDocsM4->reject(fn($d) => $d->id === $pinnedDocModel->id)->prepend($pinnedDocModel)->values()
                    : $displayDocsM4;

                $followUpRoleNote = match($activeRole) {
                    'UNIT' => 'Menampilkan berkas milik unit Anda yang berstatus Draf, Perlu Revisi, Akan Berakhir/Kedaluwarsa, atau Dibatalkan untuk segera ditindaklanjuti.',
                    'LEGAL' => 'Menampilkan seluruh usulan kerja sama yang menunggu pemeriksaan kelengkapan dan kejelasan oleh Tim Legal.',
                    'LEADER' => 'Menampilkan naskah yang menunggu penandatanganan/pengesahan Pimpinan (Siap Tanda Tangan) serta pemeriksaan.',
                    default => 'Menampilkan seluruh antrean pengajuan yang sedang berjalan maupun kerja sama yang membutuhkan perpanjangan.',
                };
            @endphp

            <!-- HEADER TABEL & FILTER PENCARIAN -->
            <div class="card">
                <!-- TAB ANTREAN CEPAT PENGAJUAN / KONTEKS TINDAK LANJUT -->
                <div class="card-header bg-white border-bottom pb-2 pt-3">
                    @if ($curSub4 === 'tindak_lanjut')
                        <div class="alert alert-light border py-2 px-3 mb-3 small d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: #f8fafc;">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-inbox-fill text-primary fs-6"></i>
                                <div>
                                    <strong class="text-dark">Antrean Tindak Lanjut ({{ \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole) }}):</strong>
                                    <span class="text-muted">{{ $followUpRoleNote }}</span>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="nav nav-pills gap-1" id="menu4QueueTabs" role="tablist">
                                <button type="button" class="nav-link active btn-sm py-1 px-3 fw-semibold" data-queue="all" onclick="setQueueTab('all', this)">
                                    Semua Diajukan &amp; Aktif <span class="badge bg-white text-primary ms-1">{{ $cntAllM4 }}</span>
                                </button>
                                <button type="button" class="nav-link btn-sm py-1 px-3 fw-semibold border" data-queue="process" onclick="setQueueTab('process', this)">
                                    Dalam Proses <span class="badge {{ $cntProcessM4 > 0 ? 'bg-primary text-white' : 'bg-light text-secondary' }} ms-1">{{ $cntProcessM4 }}</span>
                                </button>
                                <button type="button" class="nav-link btn-sm py-1 px-3 fw-semibold border" data-queue="renew" onclick="setQueueTab('renew', this)">
                                    Butuh Perpanjangan <span class="badge {{ $cntRenewM4 > 0 ? 'bg-warning text-dark' : 'bg-light text-secondary' }} ms-1">{{ $cntRenewM4 }}</span>
                                </button>
                                <button type="button" class="nav-link btn-sm py-1 px-3 fw-semibold border" data-queue="active" onclick="setQueueTab('active', this)">
                                    Aktif Berlaku <span class="badge bg-success-subtle text-success ms-1">{{ $cntActiveM4 }}</span>
                                </button>
                            </div>
                            <span class="small text-muted d-none d-lg-inline">
                                <i class="bi bi-info-circle me-1 text-primary"></i> Gabungan seluruh usulan yang telah diajukan &amp; berstatus aktif.
                            </span>
                        </div>
                    @endif

                    <!-- 1. FILTER DOKUMEN -->
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Jenis Kerja Sama</label>
                            <select class="form-select form-select-sm" id="tableTypeFilter" onchange="filterDocumentsTable()">
                                <option value="">Semua Jenis Kerja Sama</option>
                                <option value="MoU">MoU (Kesepahaman)</option>
                                <option value="MoA">MoA / PKS (Perjanjian Kerjasama)</option>
                                <option value="IA">IA (Implementation Arrangement)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Unit Pelaksana</label>
                            <select class="form-select form-select-sm" id="tableUnitFilter" onchange="filterDocumentsTable()">
                                <option value="">Semua Unit Pelaksana</option>
                                @foreach ($displayDocsM4->pluck('unit')->filter()->unique()->sort() as $uName)
                                    <option value="{{ $uName }}">{{ $uName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Tahapan Dokumen</label>
                            <select class="form-select form-select-sm" id="tableStatusFilter" onchange="filterDocumentsTable()">
                                <option value="">Semua Tahapan</option>
                                <option value="DRAFT">1. Draf Usulan (DRAFT)</option>
                                <option value="REVIEW">2. Pemeriksaan Legal (REVIEW)</option>
                                <option value="VERIFIED">3. Siap Tanda Tangan (VERIFIED)</option>
                                <option value="ACTIVE">4. Aktif Berlaku (ACTIVE)</option>
                                <option value="WARNING">5. Akan Berakhir H-90 (WARNING)</option>
                                <option value="EXPIRED">6. Kedaluwarsa (EXPIRED)</option>
                                <option value="CANCELLED">7. Dibatalkan (CANCELLED)</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold mb-1">Pencarian Teks</label>
                            <div class="input-group input-group-sm">
                                <input type="text" id="tableFilterInput" class="form-control form-control-sm" placeholder="Cari nomor, mitra, judul..." onkeyup="filterDocumentsTable()">
                                <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()" title="Reset Filter">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. TOOLBAR AKSI & TABEL DOKUMEN -->
                <div class="card-body">
                    @if ($pinnedDocModel)
                        <div class="alert alert-primary border border-primary-subtle d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 small" id="m4PinnedBanner">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-pin-angle-fill text-primary fs-6"></i>
                                <div>
                                    Menampilkan dokumen <strong class="text-dark">{{ $pinnedDocModel->doc_id }} &bull; {{ $pinnedDocModel->partner_name }}</strong> di baris paling atas (No. 1) untuk memudahkan proses Adendum.
                                </div>
                            </div>
                            <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => $curSub4]) }}" class="btn btn-outline-primary btn-sm fw-semibold py-0.5 px-2.5 bg-white" id="btnResetPinnedOrderM4">
                                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Urutan Normal
                            </a>
                        </div>
                    @endif

                    <div class="mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            @if ($canCreateM4)
                                <a href="{{ route('simkerma.index', ['menu' => 4, 'sub' => 'pengajuan']) }}" class="btn btn-primary waves-effect waves-light" id="tambahBtn">
                                    <i class="bi bi-plus-lg me-1"></i> Pengajuan Baru
                                </a>
                            @endif
                            @if ($curSub4 === 'kerja_sama' && in_array($activeRole, ['MASTER', 'ADMIN'], true))
                                <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'legacy']) }}" class="btn btn-secondary waves-effect waves-light">
                                    <i class="bi bi-clock-history me-1"></i> Kerja Sama Lampau
                                </a>
                            @endif
                            <button type="button" class="btn btn-success waves-effect waves-light" id="export" onclick="exportTableToExcel('documentsTable', 'Data_Kerja_Sama')">
                                <i class="bi bi-file-earmark-excel me-1"></i> Excel
                            </button>
                            <button type="button" class="btn btn-info waves-effect waves-light text-white" onclick="reloadMenu4Table()">
                                <i class="bi bi-arrow-clockwise me-1"></i> Reload
                            </button>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark border px-3 py-2 fw-semibold">
                                Total: <span id="visibleDocCount" class="fw-bold text-primary">{{ $displayDocsM4->count() }}</span> Dokumen
                            </span>
                        </div>
                    </div>

                    <!-- TABEL KERMA LAMA FORMAT (6 KOLOM PERSIS) -->
                    <div class="table-responsive" style="border: 0">
                        <table id="documentsTable" class="w-100 table table-bordered table-striped table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center py-1 px-2" style="width: 50px; font-size: 0.82rem; line-height: 1.2;">No.</th>
                                    <th class="text-center py-1 px-2" style="font-size: 0.82rem; line-height: 1.2;">Judul</th>
                                    <th class="text-center py-1 px-2" style="font-size: 0.82rem; line-height: 1.2;">Unit Pelaksana</th>
                                    <th class="text-center py-1 px-2" style="font-size: 0.82rem; line-height: 1.2;">Masa Berlaku</th>
                                    <th class="text-center py-1 px-2" style="width: 140px; font-size: 0.82rem; line-height: 1.2;">Status</th>
                                    <th class="text-center py-1 px-2" style="width: 130px; font-size: 0.82rem; line-height: 1.2;">Action</th>
                                </tr>
                            </thead>
                            <tbody id="documentsTableBody">
                                @forelse ($tableDocuments as $doc)
                                    @php
                                        $isPinnedM4Row = $pinnedDocModel && $doc->id === $pinnedDocModel->id;
                                        $stMeta = match($doc->status) {
                                            'DRAFT' => ['bg-secondary text-white', 'Draf Usulan'],
                                            'REVIEW', 'LEGAL_REVIEW' => ['bg-info text-dark', 'Pemeriksaan Legal'],
                                            'VERIFIED', 'APPROVED' => ['bg-primary text-white', 'Siap Tanda Tangan'],
                                            'ACTIVE' => ['bg-success text-white', 'Aktif Berlaku'],
                                            'WARNING', 'WARNING_EXPIRY' => ['bg-warning text-dark', 'Akan Berakhir'],
                                            'EXPIRED' => ['bg-danger text-white', 'Kedaluwarsa'],
                                            'CANCELLED' => ['bg-dark text-white', 'Dibatalkan'],
                                            default => ['bg-secondary text-white', $doc->status]
                                        };
                                        $stBadge = $stMeta[0];
                                        $stLabelId = $stMeta[1];

                                        $docTypeMetaM4 = $doc->doc_type_badge_meta;
                                        $docAvailEvents = $fullFsmMatrix[$doc->status] ?? [];

                                        $pdfUrl = null;
                                        $pdfTitle = '';
                                        $rawFile = $doc->signed_file ?: $doc->draft_file;
                                        if (!empty($rawFile)) {
                                            $fPath = str_starts_with($rawFile, 'uploads/') ? $rawFile : 'uploads/documents/' . $rawFile;
                                            if (file_exists(public_path($fPath))) {
                                                $pdfUrl = asset($fPath);
                                                $pdfTitle = 'Unduh Berkas ' . $doc->doc_type;
                                            }
                                        }
                                    @endphp
                                    <tr class="doc-row {{ $isPinnedM4Row ? 'm4-pinned-row' : '' }}" @if($isPinnedM4Row) style="background-color: #eef0fb; box-shadow: inset 4px 0 0 #5156be;" @endif data-doc-id="{{ $doc->doc_id }}" data-status="{{ $doc->status }}" data-type="{{ $doc->doc_type }}" data-unit="{{ $doc->unit }}" data-legacy="{{ $doc->is_legacy ? '1' : '0' }}" data-track="{{ $doc->track }}" data-export-docnum="{{ (!empty($doc->doc_number) && $doc->doc_number !== '-') ? $doc->doc_number : '-' }}" data-export-partnernum="{{ (!empty($doc->partner_doc_number) && $doc->partner_doc_number !== '-') ? $doc->partner_doc_number : '-' }}" data-export-title="{{ $doc->title ?: $doc->partner_name }}" data-export-type="{{ $doc->doc_type }}" data-export-unit="{{ $doc->unit }}" data-export-partner="{{ $doc->partner_name }}" data-export-category="{{ $doc->partner_category ?: '-' }}" data-export-start="{{ $doc->start_date ? $doc->start_date->format('Y-m-d') : ($doc->date_signed ? $doc->date_signed->format('Y-m-d') : '-') }}" data-export-end="{{ $doc->end_date ? $doc->end_date->format('Y-m-d') : '-' }}" data-export-validity="{{ $doc->validity ?: '-' }}" data-export-status="{{ $stLabelId }}">
                                        <!-- 1. No. -->
                                        <td class="text-center">
                                            {{ $loop->iteration }}
                                            @if ($isPinnedM4Row)
                                                <span class="badge d-block mt-1" style="background-color: #5156be; color: #fff; font-size: 0.64rem;">Fokus</span>
                                            @endif
                                        </td>

                                        <!-- 2. Judul -->
                                        <td>
                                            <div class="small text-muted mb-1 d-flex flex-wrap align-items-center gap-2">
                                                <span><strong>No. Pihak I:</strong> {{ (!empty($doc->doc_number) && $doc->doc_number !== '-') ? $doc->doc_number : '-' }}</span>
                                                <span class="text-secondary"><span class="text-muted">|</span> <strong>No. Pihak II:</strong> {{ (!empty($doc->partner_doc_number) && $doc->partner_doc_number !== '-') ? $doc->partner_doc_number : '-' }}</span>
                                            </div>
                                            <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]) }}" class="doc-title-link fw-bold text-dark d-block mb-1" title="Klik untuk melihat Detail Dokumen: {{ $doc->title ?: $doc->partner_name }}">
                                                {{ $doc->title ?: $doc->partner_name }} <i class="bi bi-box-arrow-up-right text-muted ms-1" style="font-size: 0.72rem;"></i>
                                            </a>
                                            <div class="d-flex flex-wrap gap-1 mb-1">
                                                <span class="badge {{ $docTypeMetaM4['class'] }} d-inline-flex align-items-center gap-1 fw-semibold" style="font-size: 0.72rem;" title="{{ $docTypeMetaM4['tooltip'] }}">
                                                    <i class="bi {{ $docTypeMetaM4['icon'] }}" style="font-size: 0.72rem;"></i>{{ $doc->doc_type }}
                                                </span>
                                                @if (!$doc->is_legacy && !empty($doc->track) && stripos($doc->track, 'lampau') === false && stripos($doc->track, 'legacy') === false)
                                                    <span class="badge bg-light text-dark border">{{ $doc->track }}</span>
                                                @endif
                                            </div>
                                            @if (!empty($doc->parent_mou) && $doc->parent_mou !== '-')
                                                <div class="small text-primary">
                                                    <i class="bi bi-link-45deg me-1"></i>Induk: {{ $doc->parent_mou }}
                                                </div>
                                            @endif
                                        </td>

                                        <!-- 3. Unit Pelaksana -->
                                        <td>
                                            <div>
                                                <strong>Unit:</strong> {{ $doc->unit }}<br>
                                                <strong>Mitra:</strong> {{ $doc->partner_name }}
                                                @if (!empty($doc->partner_category))
                                                    <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.65rem;">{{ $doc->partner_category }}</span>
                                                @endif
                                            </div>
                                        </td>

                                        <!-- 4. Masa Berlaku -->
                                        <td>
                                            @if (!empty($doc->start_date) && !empty($doc->end_date))
                                                <div class="fw-medium text-dark">{{ $doc->start_date->format('d/m/Y') }} s/d {{ $doc->end_date->format('d/m/Y') }}</div>
                                            @elseif (!empty($doc->date_signed))
                                                <div class="text-muted small">TTD: {{ $doc->date_signed->format('d/m/Y') }}</div>
                                            @else
                                                <div class="text-muted small">{{ $doc->validity ?: '1 Tahun' }}</div>
                                            @endif
                                            <div class="mt-1">
                                                <span class="badge bg-light text-dark border" style="font-size: 0.7rem;">
                                                    <i class="bi bi-calendar3 me-1"></i>{{ $doc->validity ?: '1 Tahun' }}
                                                </span>
                                            </div>
                                        </td>

                                        <!-- 5. Status -->
                                        <td class="text-center">
                                            <span class="badge {{ $stBadge }} py-1 px-2 d-inline-block fw-bold" style="font-size: 0.74rem;" title="Status Dokumen: {{ $stLabelId }}">
                                                {{ $stLabelId }}
                                            </span>
                                            @php
                                                $m4LatestAudit = $doc->auditTrails ? $doc->auditTrails->sortByDesc('id')->first() : null;
                                                $m4NeedsRevision = ($doc->status === 'DRAFT' && $m4LatestAudit && $m4LatestAudit->event === 'RETURN_TO_DRAFT');
                                            @endphp
                                            @if ($m4NeedsRevision)
                                                <div class="mt-1">
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-0.5 px-2" style="font-size: 0.68rem;" title="Dikembalikan pemeriksa untuk direvisi">
                                                        <i class="bi bi-exclamation-circle me-1"></i>Perlu Revisi
                                                    </span>
                                                </div>
                                            @endif
                                            @if ($doc->addendum_badge_label)
                                                <div class="mt-1">
                                                    <span class="badge py-0.5 px-2" style="font-size: 0.68rem; background-color: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe;" title="Siklus Adendum / Pembaruan Kontrak">
                                                        <i class="bi bi-arrow-repeat me-1"></i>{{ $doc->addendum_badge_label }}
                                                    </span>
                                                </div>
                                            @endif
                                        </td>

                                        <!-- 6. Action -->
                                        <td class="text-center align-middle">
                                            <div class="d-inline-flex align-items-center justify-content-center gap-1 flex-nowrap">
                                                @php
                                                    $isAdminM4 = in_array($activeRole, ['MASTER', 'ADMIN'], true);
                                                    $isUnitOwnerM4 = ($activeRole !== 'UNIT') || !auth()->check() || $doc->belongsToUnitUser(auth()->user());
                                                    $canActM4 = $isAdminM4;
                                                    if (!$canActM4 && $isUnitOwnerM4) {
                                                        foreach ($docAvailEvents as $evMetaM4) {
                                                            if (in_array($activeRole, $evMetaM4['roles'] ?? [], true)) {
                                                                $canActM4 = true;
                                                                break;
                                                            }
                                                        }
                                                    }
                                                    $canDeleteRowM4 = $isAdminM4 || ($activeRole === 'UNIT' && $isUnitOwnerM4 && $doc->status === 'DRAFT' && !$doc->isInAddendumCycle());
                                                @endphp
                                                @if ($canActM4)
                                                    @if (in_array($doc->status, ['DRAFT', 'REVIEW', 'LEGAL_REVIEW', 'VERIFIED', 'APPROVED', 'WARNING', 'WARNING_EXPIRY', 'EXPIRED']))
                                                        <button type="button" 
                                                                class="btn btn-sm btn-primary fw-semibold px-2.5 py-1 d-inline-flex align-items-center justify-content-center gap-1 shadow-sm text-nowrap" 
                                                                style="height: 31px; border-radius: 4px; font-size: 0.76rem;" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#fsmModal_{{ $doc->id }}" 
                                                                data-bs-placement="top" 
                                                                title="Proses alur status dokumen sesuai peran">
                                                            <i class="bi bi-sliders"></i>
                                                            <span>{{ (!$isAdminM4 && $doc->status === 'DRAFT') ? ($m4NeedsRevision ? 'Revisi' : 'Ajukan') : 'Proses' }}</span>
                                                        </button>
                                                    @else
                                                        <button type="button" 
                                                                class="btn btn-sm btn-outline-primary fw-semibold px-2.5 py-1 d-inline-flex align-items-center justify-content-center gap-1 shadow-2xs text-nowrap" 
                                                                style="height: 31px; border-radius: 4px; font-size: 0.76rem;" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#fsmModal_{{ $doc->id }}" 
                                                                data-bs-placement="top" 
                                                                title="Kelola status &amp; perpanjangan">
                                                            <i class="bi bi-sliders"></i>
                                                            <span>Status</span>
                                                        </button>
                                                    @endif
                                                @else
                                                    @php
                                                        $disabledProcessHint = ($activeRole === 'UNIT' && !$isUnitOwnerM4)
                                                            ? 'Tidak dapat diproses: Naskah milik unit ' . ($doc->unit ?: 'lain') . ' / wewenang unit pengusul atau Administrator'
                                                            : 'Tidak dapat diproses oleh peran Anda pada tahap ' . $stLabelId . ' (klik judul dokumen untuk melihat detail)';
                                                    @endphp
                                                    <span class="d-inline-block" style="cursor: not-allowed;" title="{{ $disabledProcessHint }}">
                                                        <button type="button"
                                                                class="btn btn-sm btn-secondary opacity-50 fw-semibold px-2.5 py-1 d-inline-flex align-items-center justify-content-center gap-1 text-nowrap"
                                                                style="height: 31px; border-radius: 4px; font-size: 0.76rem; pointer-events: none;"
                                                                disabled
                                                                aria-disabled="true">
                                                            <i class="bi bi-sliders"></i>
                                                            <span>Proses</span>
                                                        </button>
                                                    </span>
                                                @endif

                                                @if ($canDeleteRowM4)
                                                    <form method="POST" action="{{ route('simkerma.delete-draft') }}" class="d-inline m-0 p-0" onsubmit="return confirm('KONFIRMASI PENGHAPUSAN DOKUMEN:\n\nApakah Anda yakin ingin menghapus dokumen {{ $doc->doc_id }} [{{ $stLabelId }}] ({{ addslashes($doc->partner_name) }}) secara permanen?\n\nPERHATIAN: Dokumen yang dihapus tidak dapat dipulihkan kembali.')">
                                                        @csrf
                                                        <input type="hidden" name="doc_id" value="{{ $doc->doc_id }}">
                                                        <button type="submit" 
                                                                class="btn btn-sm btn-danger p-0 d-inline-flex align-items-center justify-content-center shadow-sm" 
                                                                style="width: 31px; height: 31px; border-radius: 4px;" 
                                                                data-bs-toggle="tooltip" 
                                                                data-bs-placement="top" 
                                                                title="{{ $doc->status === 'DRAFT' ? 'Hapus Draf Dokumen' : 'Hapus Dokumen (Administrator)' }}">
                                                            <i class="bi bi-trash-fill fs-6"></i>
                                                        </button>
                                                    </form>
                                                @else
                                                    <button type="button" 
                                                            class="btn btn-sm btn-light border p-0 d-inline-flex align-items-center justify-content-center text-muted disabled opacity-50" 
                                                            style="width: 31px; height: 31px; border-radius: 4px; cursor: not-allowed;" 
                                                            title="Hanya dapat dihapus saat berstatus Draf Usulan atau oleh Administrator" 
                                                            disabled>
                                                        <i class="bi bi-trash fs-6"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>

                                <!-- MODAL KONSOL TRANSISI STATUS UNTUK DOKUMEN INI -->
                                @include('simkerma.partials.fsm_modal', ['doc' => $doc, 'activeRole' => $activeRole, 'fullFsmMatrix' => $fullFsmMatrix ?? []])

                            @empty
                                <tr id="tableEmptyRow">
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        @if ($curSub4 === 'tindak_lanjut')
                                            <i class="bi bi-check2-circle fs-1 d-block mb-2 text-success"></i>
                                            <strong class="text-dark">Tidak Ada Berkas yang Perlu Ditindaklanjuti</strong>
                                            <div class="small mt-1">
                                                @if ($canCreateM4)
                                                    Semua tugas Anda sudah beres. Klik <strong>Pengajuan</strong> untuk membuat usulan baru atau lihat <strong>Kerja Sama</strong> untuk memantau seluruh dokumen.
                                                @else
                                                    Semua usulan pada peran Anda sudah diproses. Anda dapat memantau seluruh kerja sama pada sub-menu <strong>Kerja Sama</strong>.
                                                @endif
                                            </div>
                                        @else
                                            <i class="bi bi-folder2-open fs-1 d-block mb-2 text-secondary"></i>
                                            <strong class="text-dark">Belum Ada Kerja Sama yang Diajukan atau Aktif</strong>
                                            <div class="small mt-1">Usulan yang telah dikirim ke pemeriksaan serta kerja sama yang aktif akan muncul di sini.</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforelse

                            <!-- Empty State saat Filter / Pencarian tidak menghasilkan kecocokan -->
                            <tr id="noDocMatchRow" class="d-none">
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <div class="py-3">
                                        <i class="bi bi-search text-secondary display-6 mb-2 d-block"></i>
                                        <h6 class="fw-bold text-dark mb-1">Tidak Ada Dokumen yang Cocok</h6>
                                        <p class="small text-muted mb-3">Tidak ditemukan pengajuan dokumen kerja sama dengan kriteria filter atau kata kunci pencarian yang dipilih.</p>
                                        <button type="button" class="btn btn-outline-primary btn-sm px-3" onclick="resetFilters()">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Semua Filter
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        @endif

        {{-- SCRIPT FILTER PENCARIAN SISI KLIEN --}}
        @if (!$isCreatingNew && !$isCreatingDerive && !$isCreatingLegacy)
        @push('scripts')
        <script>
        let activeQueueGroupM4 = 'all';

        function setQueueTab(group, btnEl) {
            activeQueueGroupM4 = group || 'all';
            document.querySelectorAll('#menu4QueueTabs .nav-link').forEach(function(b) {
                const isAct = (b === btnEl);
                b.classList.toggle('active', isAct);
                b.classList.toggle('border', !isAct);
            });
            filterDocumentsTable();
        }

        // Fitur Filter & Pencarian Tabel Sisi Klien
        function filterDocumentsTable() {
            const query = (document.getElementById('tableFilterInput')?.value || '').toLowerCase().trim();
            const statusFilter = (document.getElementById('tableStatusFilter')?.value || '').trim();
            const typeFilter = (document.getElementById('tableTypeFilter')?.value || '').toLowerCase().trim();
            const unitFilter = (document.getElementById('tableUnitFilter')?.value || '').toLowerCase().trim();
            const rows = document.querySelectorAll('#documentsTableBody tr.doc-row');

            let visibleCount = 0;
            rows.forEach(function(row) {
                const text = row.innerText.toLowerCase();
                const rowStatus = (row.getAttribute('data-status') || '').trim();
                const rowType = (row.getAttribute('data-type') || '').toLowerCase().trim();
                const rowUnit = (row.getAttribute('data-unit') || '').toLowerCase().trim();
                const isLegacy = row.getAttribute('data-legacy') === '1' || (row.getAttribute('data-track') || '').toLowerCase().includes('lampau') || (row.getAttribute('data-track') || '').toLowerCase().includes('legacy');

                let matchesQueue = true;
                if (activeQueueGroupM4 === 'process') {
                    matchesQueue = ['DRAFT', 'REVIEW', 'LEGAL_REVIEW', 'VERIFIED', 'APPROVED'].includes(rowStatus);
                } else if (activeQueueGroupM4 === 'renew') {
                    matchesQueue = ['WARNING', 'WARNING_EXPIRY', 'EXPIRED'].includes(rowStatus);
                } else if (activeQueueGroupM4 === 'active') {
                    matchesQueue = (rowStatus === 'ACTIVE');
                }

                const matchesQuery = !query || text.includes(query);
                let matchesStatus = !statusFilter || rowStatus === statusFilter;
                if (!matchesStatus && statusFilter) {
                    if (statusFilter === 'REVIEW' && (rowStatus === 'LEGAL_REVIEW' || rowStatus === 'REVIEW')) matchesStatus = true;
                    if (statusFilter === 'VERIFIED' && (rowStatus === 'APPROVED' || rowStatus === 'VERIFIED')) matchesStatus = true;
                    if (statusFilter === 'WARNING' && (rowStatus === 'WARNING_EXPIRY' || rowStatus === 'WARNING')) matchesStatus = true;
                }
                let matchesType = false;
                if (!typeFilter) {
                    matchesType = true;
                } else if (typeFilter === 'legacy') {
                    matchesType = isLegacy;
                } else {
                    matchesType = rowType.includes(typeFilter);
                }
                const matchesUnit = !unitFilter || rowUnit.includes(unitFilter);

                if (matchesQueue && matchesQuery && matchesStatus && matchesType && matchesUnit) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            const countEl = document.getElementById('visibleDocCount');
            if (countEl) {
                countEl.innerText = visibleCount;
            }

            const noMatchRow = document.getElementById('noDocMatchRow');
            if (noMatchRow) {
                if (visibleCount === 0 && rows.length > 0) {
                    noMatchRow.classList.remove('d-none');
                } else {
                    noMatchRow.classList.add('d-none');
                }
            }
        }

        function resetFilters() {
            if (document.getElementById('tableFilterInput')) document.getElementById('tableFilterInput').value = '';
            if (document.getElementById('tableStatusFilter')) document.getElementById('tableStatusFilter').value = '';
            if (document.getElementById('tableTypeFilter')) document.getElementById('tableTypeFilter').value = '';
            if (document.getElementById('tableUnitFilter')) document.getElementById('tableUnitFilter').value = '';
            const allTab = document.querySelector('#menu4QueueTabs .nav-link[data-queue="all"]');
            if (allTab) {
                setQueueTab('all', allTab);
            } else {
                activeQueueGroupM4 = 'all';
                filterDocumentsTable();
            }
        }

        function reloadMenu4Table() {
            const p = new URLSearchParams(window.location.search);
            if (p.has('open_modal') || p.has('pin_doc') || p.get('intent') === 'renew') {
                window.location.href = '{{ route('simkerma.index', ['menu' => 4]) }}';
                return;
            }
            resetFilters();
        }

        function exportTableToExcel(tableID, filename = ''){
            const tableEl = document.getElementById(tableID);
            if (!tableEl) return;

            const visibleRows = Array.from(tableEl.querySelectorAll('tbody tr.doc-row'))
                .filter(row => row.style.display !== 'none');

            if (!visibleRows.length) {
                alert('Tidak ada baris data yang ditampilkan untuk diekspor.');
                return;
            }

            const headers = [
                'No.',
                'Kode Sistem',
                'No. Naskah Pihak I (UNIPAR)',
                'No. Naskah Pihak II (Mitra)',
                'Judul Kerja Sama',
                'Jenis',
                'Unit Pelaksana',
                'Instansi Mitra',
                'Kategori Mitra',
                'Tanggal Mulai / TTD',
                'Tanggal Berakhir',
                'Masa Berlaku',
                'Status Dokumen'
            ];

            const rows = visibleRows.map(function(row, idx) {
                const ds = row.dataset;
                return [
                    idx + 1,
                    ds.docId || '-',
                    ds.exportDocnum || '-',
                    ds.exportPartnernum || '-',
                    ds.exportTitle || '-',
                    ds.exportType || '-',
                    ds.exportUnit || '-',
                    ds.exportPartner || '-',
                    ds.exportCategory || '-',
                    ds.exportStart || '-',
                    ds.exportEnd || '-',
                    ds.exportValidity || '-',
                    ds.exportStatus || '-'
                ];
            });

            const today = new Date().toISOString().slice(0, 10);
            const base = (filename ? filename : 'Data_Pengajuan_Kerja_Sama').replace(/\.xls[x]?$/i, '');
            const queueNames = { all: 'Semua Dokumen', process: 'Dalam Proses Pengajuan', renew: 'Butuh Perpanjangan', active: 'Aktif Berlaku' };

            window.SimkermaXlsxExporter.exportWorkbook({
                filename: `${base}_${today}.xlsx`,
                name: 'Pengajuan & Status FSM',
                title: 'DAFTAR PENGAJUAN, PERSETUJUAN & STATUS KERJA SAMA',
                subtitle: 'Antrean: ' + (queueNames[activeQueueGroupM4] || 'Semua Dokumen'),
                headers: headers,
                rows: rows,
                forceTextCols: [1, 2, 3, 9, 10]
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            const params = new URLSearchParams(window.location.search);
            const openModalDocId = params.get('open_modal');
            const intent = params.get('intent');
            if (!openModalDocId) return;

            const targetRow = Array.from(document.querySelectorAll('#documentsTable tr.doc-row'))
                .find(row => row.getAttribute('data-doc-id') === openModalDocId);
            const modalTrigger = targetRow ? targetRow.querySelector('button[data-bs-target^="#fsmModal_"]') : null;
            if (modalTrigger) {
                modalTrigger.click();
                if (intent === 'renew') {
                    const targetSel = modalTrigger.getAttribute('data-bs-target') || '';
                    const numericId = targetSel.replace('#fsmModal_', '');
                    const renewCol = document.getElementById('renewCollapse_' + numericId);
                    const notesBox = document.getElementById('fsmReturnNotesBox_' + numericId);
                    if (notesBox) {
                        notesBox.classList.remove('d-none');
                    }
                    if (renewCol) {
                        if (window.bootstrap && bootstrap.Collapse) {
                            (bootstrap.Collapse.getInstance(renewCol) || new bootstrap.Collapse(renewCol, { toggle: false })).show();
                        } else {
                            renewCol.classList.add('show');
                        }
                    }
                }
            }
        });
        </script>
        @endpush
        @endif

    {{-- ===================================================================================== --}}
    {{-- 5. PEMANTAUAN PELAKSANAAN KERJA SAMA (WF-05 • KONTRAK AKTIF & REALISASI IKU 6)       --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 5)
        @php
            $canManageMenu5 = in_array($activeRole, ['MASTER', 'ADMIN'], true);
            $isActiveDocCov = fn($d): bool => $d && (in_array($d->status, ['ACTIVE', 'WARNING'], true) || (method_exists($d, 'hasActiveParentCoverage') && $d->hasActiveParentCoverage()));
            $activeCovDocs = $documents->filter($isActiveDocCov);
            $totalActiveDocs = $activeCovDocs->count();
            $coveredActiveDocsCount = $activeCovDocs->filter(fn($d) => $d->activities->isNotEmpty())->count();
            $uncoveredActiveDocs = $activeCovDocs->filter(fn($d) => $d->activities->isEmpty())->values();
            $utilizationPct = $totalActiveDocs > 0 ? (int) round(($coveredActiveDocsCount / $totalActiveDocs) * 100) : 0;

            $totalActivities = $activities->count();
            $runningActivities = $activities->where('execution_status', 'SEDANG_BERJALAN')->count();
            $completedActivities = $activities->where('execution_status', 'SELESAI')->count();
            $pendingActivities = $activities->where('execution_status', 'BELUM_DIMULAI')->count();
            $delayedActivities = $activities->where('execution_status', 'TERTUNDA')->count();

            $actOnActiveDocCount = $activities->filter(fn($a) => $isActiveDocCov($a->document))->count();
            $actOnExpiredDocCount = $activities->filter(fn($a) => $a->document && !$isActiveDocCov($a->document))->count();
            $actNeedsDataCount = $activities->filter(function ($a) {
                $catEmpty = trim((string) $a->activity_category) === '';
                $tgtEmpty = trim((string) $a->target_qty) === '' || trim((string) $a->target_qty) === '-';
                $outEmpty = trim((string) $a->outputs) === '' || trim((string) $a->outputs) === '-';
                return $catEmpty || $tgtEmpty || $outEmpty;
            })->count();
            $actNoEvidenceCount = $activities->filter(fn($a) => count($a->allEvidencesList()) === 0)->count();

            $uncoveredTypeCounts = [
                'MoU' => $uncoveredActiveDocs->filter(fn($d) => str_starts_with(strtoupper((string)$d->doc_type), 'MOU') || str_contains(strtoupper((string)$d->doc_type), 'KEPAHAMAN'))->count(),
                'MoA' => $uncoveredActiveDocs->filter(fn($d) => str_starts_with(strtoupper((string)$d->doc_type), 'MOA') || str_contains(strtoupper((string)$d->doc_type), 'PERJANJIAN KERJA SAMA'))->count(),
                'IA' => $uncoveredActiveDocs->filter(fn($d) => !str_starts_with(strtoupper((string)$d->doc_type), 'MOU') && !str_contains(strtoupper((string)$d->doc_type), 'KEPAHAMAN') && !str_starts_with(strtoupper((string)$d->doc_type), 'MOA') && !str_contains(strtoupper((string)$d->doc_type), 'PERJANJIAN KERJA SAMA'))->count(),
            ];
            $uncoveredUnits = $uncoveredActiveDocs->pluck('unit')->filter(fn($u) => trim((string)$u) !== '')->unique()->sort()->values();

            $resolveDocTypeClass = function (?string $docType): string {
                $dt = strtoupper(trim((string) $docType));
                if (str_starts_with($dt, 'MOU') || str_contains($dt, 'KEPAHAMAN')) return 'badge-doc-mou';
                if (str_starts_with($dt, 'MOA') || str_contains($dt, 'PERJANJIAN KERJA SAMA')) return 'badge-doc-moa';
                return 'badge-doc-ia';
            };
            $resolveDocTypeGroup = function (?string $docType): string {
                $dt = strtoupper(trim((string) $docType));
                if (str_starts_with($dt, 'MOU') || str_contains($dt, 'KEPAHAMAN')) return 'MoU';
                if (str_starts_with($dt, 'MOA') || str_contains($dt, 'PERJANJIAN KERJA SAMA')) return 'MoA';
                return 'IA';
            };
            $wrapDocNumber = function (?string $raw): string {
                return str_replace('/', '/<wbr>', e($raw ?: '-'));
            };

            $modalPriorityDocs = $documents->filter($isActiveDocCov);
            $modalPrepDocs = $documents->filter(fn($d) => !$isActiveDocCov($d) && $d->status !== 'CANCELLED');
        @endphp

        <!-- HERO UTILIZATION STRIP: KETERLAKSANAAN KONTRAK AKTIF -->
        <div class="card act-hero-strip shadow-sm mb-3">
            <div class="card-body py-3 px-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold" style="font-size: 0.72rem;">IKU 6 &amp; Sinkron Menu 03</span>
                        <span class="text-dark fw-semibold" style="font-size: 0.84rem;">
                            Keterlaksanaan Kontrak Aktif:
                            <strong class="text-primary" style="font-variant-numeric: tabular-nums;">{{ $coveredActiveDocsCount }} dari {{ $totalActiveDocs }} Naskah</strong>
                            sudah terealisasi (<strong class="{{ $utilizationPct >= 50 ? 'text-success' : 'text-dark' }}" style="font-variant-numeric: tabular-nums;">{{ $utilizationPct }}%</strong>)
                        </span>
                    </div>
                    @if ($uncoveredActiveDocs->isNotEmpty())
                        <button type="button" class="btn btn-light border btn-sm py-1 px-2 fw-semibold text-dark" style="font-size: 0.75rem;" onclick="document.getElementById('tab-uncovered-btn')?.click();">
                            <i class="bi bi-exclamation-circle text-warning-emphasis me-1"></i> {{ $uncoveredActiveDocs->count() }} Naskah Belum Terealisasi &rarr;
                        </button>
                    @else
                        <span class="act-dot-pill is-running">
                            <span class="act-dot"></span> 100% Naskah Aktif Terealisasi
                        </span>
                    @endif
                </div>
                <div class="act-progress-track">
                    <div style="width: {{ max($utilizationPct, 2) }}%; height: 100%; border-radius: 999px; background: {{ $utilizationPct >= 50 ? '#10b981' : '#5156be' }}; transition: width 0.3s ease;"></div>
                </div>
            </div>
        </div>

        <!-- 5 KARTU METRIK INTERAKTIF DENGAN ZERO-STATE RESTRAINT -->
        <div class="row g-2 mb-3 row-cols-2 row-cols-md-3 row-cols-xl-5" id="menu5KpiFilterRow">
            <div class="col">
                <button type="button" class="act-kpi-card active" data-kpi-filter="ALL" aria-pressed="true" title="Tampilkan seluruh kegiatan ({{ $totalActivities }})">
                    <span class="act-kpi-icon" style="background-color: #eef2ff; color: #4338ca;">
                        <i class="bi bi-list-task"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="act-kpi-label d-block">Total Kegiatan</span>
                        <span class="act-kpi-value d-block">{{ $totalActivities }}</span>
                        <span class="act-kpi-sub d-block">Seluruh agenda tercatat</span>
                    </span>
                </button>
            </div>
            <div class="col">
                <button type="button" class="act-kpi-card {{ $runningActivities === 0 ? 'is-zero' : '' }}" data-kpi-filter="SEDANG_BERJALAN" title="Saring kegiatan Sedang Berjalan">
                    <span class="act-kpi-icon" style="background-color: #ecfdf5; color: #059669;">
                        <i class="bi bi-play-fill"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="act-kpi-label d-block">Berjalan</span>
                        <span class="act-kpi-value d-block">{{ $runningActivities }}</span>
                        <span class="act-kpi-sub d-block">{{ $runningActivities > 0 ? 'Aktif berlangsung' : 'Tidak ada agenda aktif' }}</span>
                    </span>
                </button>
            </div>
            <div class="col">
                <button type="button" class="act-kpi-card {{ $pendingActivities === 0 ? 'is-zero' : '' }}" data-kpi-filter="BELUM_DIMULAI" title="Saring kegiatan Belum Dimulai">
                    <span class="act-kpi-icon" style="background-color: #fffbeb; color: #d97706;">
                        <i class="bi bi-clock"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="act-kpi-label d-block">Belum Dimulai</span>
                        <span class="act-kpi-value d-block">{{ $pendingActivities }}</span>
                        <span class="act-kpi-sub d-block">{{ $pendingActivities > 0 ? 'Menunggu pelaksanaan' : 'Semua sudah terjadwal' }}</span>
                    </span>
                </button>
            </div>
            <div class="col">
                <button type="button" class="act-kpi-card {{ $completedActivities === 0 ? 'is-zero' : '' }}" data-kpi-filter="SELESAI" title="Saring kegiatan Selesai">
                    <span class="act-kpi-icon" style="background-color: #eef2ff; color: #4f46e5;">
                        <i class="bi bi-check-lg"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="act-kpi-label d-block">Selesai</span>
                        <span class="act-kpi-value d-block">{{ $completedActivities }}</span>
                        <span class="act-kpi-sub d-block">Terlaksana &amp; terarsip</span>
                    </span>
                </button>
            </div>
            <div class="col">
                <button type="button" class="act-kpi-card {{ $delayedActivities === 0 ? 'is-zero' : '' }}" data-kpi-filter="TERTUNDA" title="Saring kegiatan Tertunda">
                    <span class="act-kpi-icon" style="background-color: #fef2f2; color: #dc2626;">
                        <i class="bi bi-pause-fill"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="act-kpi-label d-block">Tertunda</span>
                        <span class="act-kpi-value d-block">{{ $delayedActivities }}</span>
                        <span class="act-kpi-sub d-block">{{ $delayedActivities > 0 ? 'Perlu tindak lanjut' : 'Nihil keterlambatan' }}</span>
                    </span>
                </button>
            </div>
        </div>

        <div class="card card-wireframe shadow-sm border mb-4" style="border-radius: 12px !important;">
            <!-- HEADER GABUNGAN SUB-TAB & AKSI UTAMA (TANPA DUPLIKASI JUDUL) -->
            <div class="act-shell-header d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-2" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
                <ul class="nav act-nav-tabs" id="menu5SubTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-activities-btn" data-bs-toggle="tab" data-bs-target="#tab-activities-pane" type="button" role="tab">
                            <i class="bi bi-list-check me-1"></i> Daftar Pelaksanaan Kegiatan
                            <span class="badge bg-primary text-white ms-1" style="font-size: 0.72rem;">{{ $totalActivities }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-uncovered-btn" data-bs-toggle="tab" data-bs-target="#tab-uncovered-pane" type="button" role="tab">
                            <i class="bi bi-exclamation-triangle me-1 text-warning-emphasis"></i> Naskah Belum Ada Kegiatan
                            <span class="badge {{ $uncoveredActiveDocs->isNotEmpty() ? 'bg-warning text-dark' : 'bg-secondary text-white' }} ms-1" style="font-size: 0.72rem;">{{ $uncoveredActiveDocs->count() }}</span>
                        </button>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-2 flex-shrink-0 flex-wrap flex-sm-nowrap">
                    <a href="{{ route('simkerma.index', ['menu' => 3]) }}" class="btn btn-outline-secondary btn-sm fw-semibold text-nowrap">
                        <i class="bi bi-folder2-open me-1"></i> Arsip Menu 03
                    </a>
                    @if ($canManageMenu5)
                        <button type="button" class="btn btn-primary btn-sm fw-semibold shadow-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modalCreateActivity">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Kegiatan
                        </button>
                    @endif
                </div>
            </div>

            <div class="tab-content" id="menu5SubTabsContent">
                <!-- SUB-TAB 1: DAFTAR PELAKSANAAN KEGIATAN -->
                <div class="tab-pane fade show active" id="tab-activities-pane" role="tabpanel">
                    <!-- Strip Chip Filter Cepat & Pencarian -->
                    <div class="act-toolbar-strip d-flex flex-column gap-2">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-1" id="activityQuickChipsBar">
                                <span class="text-muted fw-semibold me-1" style="font-size: 0.74rem;"><i class="bi bi-funnel me-1"></i>Filter:</span>
                                <button type="button" class="partner-sector-chip active" data-act-chip="ALL" aria-pressed="true">
                                    <span>Semua</span>
                                    <span class="partner-chip-count">{{ $totalActivities }}</span>
                                </button>
                                <button type="button" class="partner-sector-chip" data-act-chip="ACTIVE_DOC" aria-pressed="false" title="Kegiatan pada naskah berstatus Aktif, Peringatan H-90, atau Siklus Adendum Aktif">
                                    <span class="act-dot" style="background-color: #10b981;"></span>
                                    <span>Naskah Aktif</span>
                                    <span class="partner-chip-count">{{ $actOnActiveDocCount }}</span>
                                </button>
                                <button type="button" class="partner-sector-chip" data-act-chip="EXPIRED_DOC" aria-pressed="false" title="Kegiatan pada naskah Kedaluwarsa atau Tahap Pengajuan/Review">
                                    <span class="act-dot" style="background-color: #94a3b8;"></span>
                                    <span>Non-Aktif / Proses</span>
                                    <span class="partner-chip-count">{{ $actOnExpiredDocCount }}</span>
                                </button>
                                @if ($actNeedsDataCount > 0)
                                    <button type="button" class="partner-sector-chip" data-act-chip="NEEDS_DATA" title="Kegiatan yang belum mengisi Kategori IKU 6, Target, atau Luaran">
                                        <span class="act-dot" style="background-color: #f59e0b;"></span>
                                        <span>Perlu Lengkapi Data</span>
                                        <span class="partner-chip-count">{{ $actNeedsDataCount }}</span>
                                    </button>
                                @endif
                                @if ($actNoEvidenceCount > 0)
                                    <button type="button" class="partner-sector-chip" data-act-chip="NO_EVIDENCE" title="Kegiatan yang belum memiliki laporan atau foto bukti">
                                        <span class="act-dot" style="background-color: #ef4444;"></span>
                                        <span>Belum Ada Bukti</span>
                                        <span class="partner-chip-count">{{ $actNoEvidenceCount }}</span>
                                    </button>
                                @endif
                            </div>
                            <span class="text-muted fw-medium" style="font-size: 0.76rem; font-variant-numeric: tabular-nums;">
                                Terlihat <strong id="activityVisibleCount" class="text-dark">{{ $totalActivities }}</strong> dari {{ $totalActivities }} kegiatan
                            </span>
                        </div>

                        <div class="row g-2 align-items-center">
                            <div class="col-md-4 col-lg-3">
                                <select id="activityCategoryFilter" class="form-select form-select-sm">
                                    <option value="ALL">Semua Bentuk IKU 6</option>
                                    @foreach (\App\Models\Activity::IKU6_CATEGORIES as $catOpt)
                                        <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 col-lg-7">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                    <input type="text" id="activitySearchInput" class="form-control border-start-0 border-end-0" placeholder="Cari kegiatan, mitra, unit PJ, nomor naskah, atau luaran...">
                                    <button type="button" class="btn btn-outline-secondary bg-white border-start-0 d-none" id="activitySearchClearBtn" title="Hapus Kata Kunci">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-2 col-lg-2 text-md-end">
                                <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold" id="activityResetAllBtn">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Reset Filter
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive act-table-wrap">
                        <table class="table align-middle mb-0" id="activityTable">
                            <colgroup>
                                <col style="width: 40px;">
                                <col style="width: 26%;">
                                <col style="width: 20%;">
                                <col style="width: 22.5%;">
                                <col style="width: 12.5%;">
                                <col>
                            </colgroup>
                            <thead>
                                <tr>
                                    <th class="text-center">No.</th>
                                    <th>Kegiatan &amp; Naskah Rujukan</th>
                                    <th>Mitra, Unit PJ &amp; Jadwal</th>
                                    <th>Target, Realisasi &amp; Luaran</th>
                                    <th class="text-center">Bukti</th>
                                    <th class="text-center">Status &amp; Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($activities as $act)
                                    @php
                                        $doc = $act->document;
                                        $docStatusLabel = \App\Services\FSMWorkflowEngineService::getStatusLabel($doc->status ?? null);
                                        $docIsActive = $isActiveDocCov($doc);
                                        $docIsAddendumCov = $doc && method_exists($doc, 'isInAddendumCycle') && $doc->isInAddendumCycle() && $docIsActive;
                                        $docDotClass = match (true) {
                                            $doc && $doc->status === 'ACTIVE' => 'is-doc-active',
                                            $doc && ($doc->status === 'WARNING' || $docIsAddendumCov) => 'is-doc-warning',
                                            default => 'is-doc-expired',
                                        };
                                        $actDotClass = match($act->execution_status) {
                                            'SEDANG_BERJALAN' => 'is-running',
                                            'BELUM_DIMULAI' => 'is-pending',
                                            'TERTUNDA', 'TERKENDALA' => 'is-delayed',
                                            default => 'is-done',
                                        };
                                        $stMeta = $act->status_meta;
                                        $evList = $act->allEvidencesList();
                                        $evCount = count($evList);
                                        $hasEv = $act->hasValidEvidenceFile();
                                        $hasPh = $act->hasValidPhotoFile();
                                        $hasAnyEvidence = $evCount > 0 || $hasEv || $hasPh;
                                        $picUnitDisplay = $act->pic_unit ?: ($doc->unit ?? '-');
                                        $hasTarget = trim((string) $act->target_qty) !== '' && trim((string) $act->target_qty) !== '-';
                                        $hasRealized = trim((string) $act->realized_qty) !== '' && trim((string) $act->realized_qty) !== '-';
                                        $hasOutputs = trim((string) $act->outputs) !== '' && trim((string) $act->outputs) !== '-';
                                        $hasBudget = trim((string) $act->budget_info) !== '' && trim((string) $act->budget_info) !== '-';
                                        $hasParties = trim((string) $act->parties_involved) !== '' && trim((string) $act->parties_involved) !== '-';
                                        $hasCat = trim((string) $act->activity_category) !== '';
                                        $needsData = !$hasCat || !$hasTarget || !$hasOutputs;
                                        $actSearchText = mb_strtolower(implode(' ', array_filter([
                                            $act->activity_name,
                                            $act->activity_category,
                                            $doc->doc_id ?? '',
                                            $doc->doc_number ?? '',
                                            $doc->doc_type ?? '',
                                            $doc->partner_name ?? '',
                                            $picUnitDisplay,
                                            $act->target_qty,
                                            $act->realized_qty,
                                            $act->outputs,
                                            $act->parties_involved,
                                            $act->notes,
                                            $stMeta['label'] ?? '',
                                            $docStatusLabel,
                                        ])));

                                        $actPayload = [
                                            'id' => $act->id,
                                            'doc_context' => $doc ? ('[' . $doc->doc_id . '] ' . $doc->partner_name . ' (' . $doc->doc_type . ')') : '-',
                                            'activity_name' => $act->activity_name,
                                            'activity_category' => $act->activity_category,
                                            'pic_unit' => $picUnitDisplay,
                                            'execution_status' => $act->execution_status,
                                            'schedule_start_input' => \App\Models\Activity::toDateInputValue($act->schedule_start),
                                            'schedule_end_input' => \App\Models\Activity::toDateInputValue($act->schedule_end),
                                            'target_qty' => $act->target_qty,
                                            'realized_qty' => $act->realized_qty,
                                            'parties_involved' => $act->parties_involved,
                                            'outputs' => $act->outputs,
                                            'budget_info' => $act->budget_info,
                                            'notes' => $act->notes,
                                            'has_evidence' => $hasEv,
                                            'evidence_name' => $hasEv ? basename((string)$act->evidence_file) : '',
                                            'has_photo' => $hasPh,
                                            'photo_name' => $hasPh ? basename((string)$act->evidence_photos) : '',
                                            'evidences' => $evList,
                                            'evidence_count' => $evCount,
                                        ];
                                    @endphp
                                    <tr class="activity-row"
                                        data-status="{{ $act->execution_status }}"
                                        data-category="{{ $act->activity_category ?: '' }}"
                                        data-doc-active="{{ $docIsActive ? '1' : '0' }}"
                                        data-needs-data="{{ $needsData ? '1' : '0' }}"
                                        data-has-evidence="{{ $hasAnyEvidence ? '1' : '0' }}"
                                        data-search="{{ $actSearchText }}">
                                        <!-- 1. NOMOR -->
                                        <td class="text-center fw-semibold text-muted act-row-no" style="font-variant-numeric: tabular-nums;">{{ $loop->iteration }}</td>

                                        <!-- 2. KEGIATAN & NASKAH RUJUKAN (TANPA GARIS PUTUS-PUTUS) -->
                                        <td>
                                            <div class="act-title" title="{{ $act->activity_name }}">{{ $act->activity_name }}</div>
                                            @if ($hasCat)
                                                <div class="mb-1">
                                                    <span class="act-micro-pill bg-info-subtle text-info-emphasis border border-info-subtle">
                                                        <i class="bi bi-tag"></i>{{ $act->activity_category }}
                                                    </span>
                                                </div>
                                            @endif
                                            @if ($doc)
                                                <div class="act-doc-ref">
                                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                                        <span class="badge {{ $resolveDocTypeClass($doc->doc_type) }} px-2 py-1" style="font-size: 0.72rem;">{{ $doc->doc_type }}</span>
                                                        <span class="act-doc-num">{!! $wrapDocNumber($doc->doc_number ?: $doc->doc_id) !!}</span>
                                                        <span class="act-dot-pill {{ $docDotClass }}" style="font-size: 0.72rem; padding: 2px 8px;">
                                                            <span class="act-dot"></span>{{ $docStatusLabel }}
                                                        </span>
                                                    </div>
                                                    <div class="d-flex flex-wrap align-items-center gap-3 mt-1">
                                                        <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id, 'tab' => 'act']) }}" class="text-decoration-none fw-medium text-primary" style="font-size: 0.76rem;">
                                                            <i class="bi bi-file-earmark-text me-1"></i>Detail Naskah
                                                        </a>
                                                        @php
                                                            $canRenewM5 = in_array($activeRole, ['MASTER', 'ADMIN'], true)
                                                                || ($activeRole === 'UNIT' && (!auth()->check() || $doc->belongsToUnitUser(auth()->user())));
                                                        @endphp
                                                        @if ($doc->status === 'WARNING' && $canRenewM5)
                                                            <a href="{{ route('simkerma.index', ['menu' => 4, 'open_modal' => $doc->doc_id, 'intent' => 'renew', 'doc' => $doc->doc_id]) }}" class="text-warning-emphasis fw-semibold text-decoration-underline" style="font-size: 0.75rem;">
                                                                Perpanjang
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif
                                        </td>

                                        <!-- 3. MITRA, UNIT PJ & JADWAL (HANYA MITRA YANG TEBAL) -->
                                        <td>
                                            <div class="act-partner">{{ $doc->partner_name ?? '-' }}</div>
                                            <div class="act-meta mt-1">
                                                <i class="bi bi-building text-muted me-1"></i>{{ $picUnitDisplay }}
                                            </div>
                                            <div class="act-meta mt-1" style="font-variant-numeric: tabular-nums; color: #64748b;">
                                                <i class="bi bi-calendar-event text-primary me-1"></i>{{ \App\Models\Activity::formatScheduleDate($act->schedule_start) }}
                                                @if ($act->schedule_end)
                                                    <span>&ndash; {{ \App\Models\Activity::formatScheduleDate($act->schedule_end) }}</span>
                                                @endif
                                            </div>
                                            @if ($act->isOverdue())
                                                <span class="act-dot-pill is-delayed mt-1" style="font-size: 0.72rem;">
                                                    <span class="act-dot"></span>Melewati Jadwal
                                                </span>
                                            @endif
                                        </td>

                                        <!-- 4. TARGET, REALISASI, LUARAN & PESERTA (URUTAN LOGIS + QUIET CUE) -->
                                        <td>
                                            @if ($hasTarget || $hasRealized)
                                                <div class="act-meta mb-1" style="font-variant-numeric: tabular-nums;">
                                                    <span class="text-muted">Target:</span> <strong class="text-dark">{{ $hasTarget ? $act->target_qty : 'Belum diisi' }}</strong>
                                                    <span class="text-muted mx-1">&middot;</span>
                                                    <span class="text-muted">Realisasi:</span> <strong class="text-success">{{ $hasRealized ? $act->realized_qty : 'Belum diisi' }}</strong>
                                                </div>
                                            @endif

                                            @if ($hasOutputs)
                                                <div class="act-meta text-dark fw-medium mb-1">
                                                    <i class="bi bi-award text-primary me-1"></i>{{ $act->outputs }}
                                                </div>
                                            @endif

                                            @if ($hasBudget)
                                                <div class="act-meta mb-1" style="color: #64748b;">
                                                    <i class="bi bi-cash-coin me-1"></i>{{ $act->budget_info }}
                                                </div>
                                            @endif

                                            @if ($needsData)
                                                <div class="mb-1">
                                                    @if ($canManageMenu5)
                                                        <button type="button" class="act-quiet-cue" data-activity='@json($actPayload)' onclick="openEditActivityModal(this)" title="Klik untuk melengkapi Bentuk IKU 6, Target, Realisasi, atau Luaran">
                                                            <span class="act-dot" style="background-color: #f59e0b;"></span>
                                                            <span>{{ !$hasCat ? 'IKU 6 & target' : 'Target/luaran' }} kosong &mdash; <span class="act-cue-action">Lengkapi</span></span>
                                                        </button>
                                                    @else
                                                        <span class="act-meta" style="color: #64748b;">
                                                            <span class="act-dot me-1" style="background-color: #94a3b8;"></span>Data IKU 6 &amp; target belum dilengkapi
                                                        </span>
                                                    @endif
                                                </div>
                                            @endif

                                            @if ($hasParties)
                                                <div class="act-meta" style="color: #64748b;" title="{{ $act->parties_involved }}">
                                                    <i class="bi bi-people me-1"></i>{{ Str::limit($act->parties_involved, 68) }}
                                                </div>
                                            @endif

                                            @if (!empty($act->notes))
                                                <div class="act-meta fst-italic mt-1" style="color: #64748b;" title="{{ $act->notes }}">
                                                    {{ Str::limit($act->notes, 60) }}
                                                </div>
                                            @endif
                                        </td>

                                        <!-- 5. BUKTI PELAKSANAAN MULTI-FILE MINIMALIS -->
                                        <td class="text-center">
                                            @if ($evCount > 0)
                                                @php
                                                    $primaryEv = $evList[0];
                                                    $shortCatLabel = match($primaryEv['category'] ?? '') {
                                                        'LAPORAN' => 'Laporan',
                                                        'FOTO' => 'Foto',
                                                        'SERTIFIKAT' => 'Sertifikat',
                                                        'PUBLIKASI' => 'Publikasi',
                                                        default => 'Berkas',
                                                    };
                                                    $primaryIcon = ($primaryEv['ext'] ?? '') === 'pdf'
                                                        ? 'bi-file-earmark-pdf-fill text-danger'
                                                        : (!empty($primaryEv['is_image']) ? 'bi-image-fill text-success' : 'bi-file-earmark-text-fill text-primary');
                                                @endphp
                                                <div class="d-inline-flex flex-column align-items-stretch gap-1">
                                                    <a href="{{ $primaryEv['url'] }}" target="_blank" class="act-file-chip" title="{{ $primaryEv['category_label'] }}: {{ $primaryEv['name'] }}">
                                                        <i class="bi {{ $primaryIcon }}"></i>
                                                        <span>{{ $shortCatLabel }}</span>
                                                    </a>
                                                    @if ($evCount > 1)
                                                        <button type="button" class="act-file-chip justify-content-center fw-semibold text-primary" data-activity='@json($actPayload)' onclick="openActivityEvidenceModal(this)" title="Lihat &amp; kelola semua {{ $evCount }} berkas bukti">
                                                            <i class="bi bi-collection-fill"></i>
                                                            <span>+{{ $evCount - 1 }} ({{ $evCount }} File)</span>
                                                        </button>
                                                    @elseif ($canManageMenu5)
                                                        <button type="button" class="act-file-chip justify-content-center text-primary" data-activity='@json($actPayload)' onclick="openActivityEvidenceModal(this)" title="Buka galeri atau tambah banyak berkas bukti">
                                                            <i class="bi bi-folder2-open"></i>
                                                            <span>+ Kelola (1)</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @else
                                                @if ($canManageMenu5)
                                                    <button type="button" class="act-quiet-cue justify-content-center" data-activity='@json($actPayload)' onclick="openActivityEvidenceModal(this)" title="Klik untuk mengunggah satu atau banyak berkas bukti">
                                                        <i class="bi bi-upload text-primary"></i>
                                                        <span class="act-cue-action">Unggah Bukti</span>
                                                    </button>
                                                @else
                                                    <span class="act-meta" style="color: #64748b;">Belum ada bukti</span>
                                                @endif
                                            @endif
                                        </td>

                                        <!-- 6. STATUS LINEAR DOT PILL & AKSI SOFT + GHOST -->
                                        <td class="text-center">
                                            <div class="mb-2">
                                                <span class="act-dot-pill {{ $actDotClass }}">
                                                    <span class="act-dot"></span>{{ $stMeta['label'] }}
                                                </span>
                                            </div>
                                            <div class="d-inline-flex flex-wrap justify-content-center align-items-center gap-1">
                                                @if ($canManageMenu5)
                                                    <button type="button" class="act-btn-soft-edit" title="Update Progres, Status &amp; Bukti" data-activity='@json($actPayload)' onclick="openEditActivityModal(this)">
                                                        <i class="bi bi-pencil-square"></i>Update
                                                    </button>
                                                @endif
                                                @if ($doc)
                                                    <a href="{{ route('simkerma.verify', ['reg_id' => $doc->reg_id]) }}" target="_blank" class="act-btn-ghost" title="Lembar Verifikasi Publik">
                                                        <i class="bi bi-shield-check"></i>
                                                    </a>
                                                @endif
                                                @if ($canManageMenu5 && in_array($activeRole, ['MASTER', 'ADMIN', 'UNIT'], true))
                                                    <form method="POST" action="{{ route('simkerma.delete-activity') }}" class="d-inline m-0" onsubmit="return confirm('Hapus catatan kegiatan \'{{ addslashes($act->activity_name) }}\'?');">
                                                        @csrf
                                                        <input type="hidden" name="activity_id" value="{{ $act->id }}">
                                                        <button type="submit" class="act-btn-ghost is-danger" title="Hapus Kegiatan">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="bi bi-folder-x fs-2 d-block mb-2"></i>
                                            Belum ada catatan pelaksanaan kegiatan. Klik tombol <strong>Tambah Kegiatan</strong> untuk merekam realisasi dari dokumen kerja sama.
                                        </td>
                                    </tr>
                                @endforelse
                                <tr id="activityEmptySearchRow" class="d-none">
                                    <td colspan="6" class="text-center py-4 text-muted">
                                        <i class="bi bi-search d-block fs-4 mb-1"></i>
                                        Tidak ada kegiatan yang sesuai dengan filter atau kata kunci pencarian.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- PAGINATION FOOTER SUB-TAB 1 -->
                    <div class="px-3 py-2 bg-white border-top d-flex flex-column flex-md-row justify-content-between align-items-center gap-2" id="activityPaginationBar">
                        <div class="text-muted" style="font-size: 0.78rem; font-variant-numeric: tabular-nums;" id="activityPaginationInfo">Menampilkan seluruh kegiatan</div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 text-muted" style="font-size: 0.78rem;">
                                <span>Tampilkan</span>
                                <select id="activityPerPage" class="form-select form-select-sm" style="width: auto;">
                                    <option value="10" selected>10</option>
                                    <option value="25">25</option>
                                    <option value="50">50</option>
                                </select>
                                <span>baris</span>
                            </div>
                            <div class="d-flex align-items-center gap-1" id="activityPaginationWrapper"></div>
                        </div>
                    </div>
                </div>

                <!-- SUB-TAB 2: DOKUMEN AKTIF BELUM ADA KEGIATAN -->
                <div class="tab-pane fade" id="tab-uncovered-pane" role="tabpanel">
                    <div class="p-3">
                        @if ($uncoveredActiveDocs->isNotEmpty())
                            <div class="act-callout-strip mb-3 d-flex align-items-start gap-2">
                                <i class="bi bi-info-circle-fill text-warning-emphasis fs-6 mt-1 flex-shrink-0"></i>
                                <div>
                                    Naskah kerja sama berstatus <strong>Aktif / Peringatan</strong> di bawah ini belum memiliki catatan kegiatan nyata (<em>Sleeping Agreement</em>). Catat agenda pelaksanaan agar masuk ke perhitungan IKU 6.
                                </div>
                            </div>

                            <!-- Toolbar Filter & Search Sub-Tab 2 -->
                            <div class="bg-light border rounded p-2 mb-3 d-flex flex-column gap-2">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-1" id="uncoveredTypeChipsBar">
                                        <span class="text-muted fw-semibold me-1" style="font-size: 0.74rem;"><i class="bi bi-layers me-1"></i>Jenis Naskah:</span>
                                        <button type="button" class="partner-sector-chip active" data-uncov-type="ALL">
                                            <span>Semua</span>
                                            <span class="partner-chip-count">{{ $uncoveredActiveDocs->count() }}</span>
                                        </button>
                                        <button type="button" class="partner-sector-chip" data-uncov-type="MoU">
                                            <span>MoU</span>
                                            <span class="partner-chip-count">{{ $uncoveredTypeCounts['MoU'] }}</span>
                                        </button>
                                        <button type="button" class="partner-sector-chip" data-uncov-type="MoA">
                                            <span>MoA / PKS</span>
                                            <span class="partner-chip-count">{{ $uncoveredTypeCounts['MoA'] }}</span>
                                        </button>
                                        <button type="button" class="partner-sector-chip" data-uncov-type="IA">
                                            <span>IA / SK</span>
                                            <span class="partner-chip-count">{{ $uncoveredTypeCounts['IA'] }}</span>
                                        </button>
                                    </div>
                                    <span class="text-muted fw-medium" style="font-size: 0.76rem; font-variant-numeric: tabular-nums;">
                                        Ditemukan <strong id="uncoveredVisibleCount" class="text-dark">{{ $uncoveredActiveDocs->count() }}</strong> naskah
                                    </span>
                                </div>
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-4">
                                        <select id="uncoveredUnitFilter" class="form-select form-select-sm">
                                            <option value="ALL">Semua Unit Penanggung Jawab</option>
                                            @foreach ($uncoveredUnits as $uName)
                                                <option value="{{ strtolower($uName) }}">{{ $uName }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                            <input type="text" id="uncoveredSearchInput" class="form-control border-start-0" placeholder="Cari nomor naskah, judul kerja sama, atau nama mitra...">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-outline-secondary btn-sm w-100 fw-semibold" id="uncoveredResetBtn">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive act-table-wrap border rounded">
                                <table class="table align-middle mb-0" id="uncoveredDocsTable">
                                    <colgroup>
                                        <col style="width: 40px;">
                                        <col style="width: 18.5%;">
                                        <col style="width: 34.5%;">
                                        <col style="width: 19.5%;">
                                        <col style="width: 12%;">
                                        <col>
                                    </colgroup>
                                    <thead>
                                        <tr>
                                            <th class="text-center">No.</th>
                                            <th>No. &amp; Jenis Naskah</th>
                                            <th>Judul Kerja Sama &amp; Mitra</th>
                                            <th>Unit Penanggung Jawab</th>
                                            <th>Masa Berlaku</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($uncoveredActiveDocs as $uDoc)
                                            @php
                                                $uTypeGroup = $resolveDocTypeGroup($uDoc->doc_type);
                                                $uSearchText = mb_strtolower(implode(' ', array_filter([
                                                    $uDoc->doc_id,
                                                    $uDoc->doc_number,
                                                    $uDoc->doc_type,
                                                    $uDoc->title,
                                                    $uDoc->scope,
                                                    $uDoc->partner_name,
                                                    $uDoc->unit,
                                                    $uDoc->validity,
                                                ])));
                                            @endphp
                                            <tr class="uncovered-doc-row"
                                                data-type-group="{{ $uTypeGroup }}"
                                                data-unit="{{ strtolower(trim((string) $uDoc->unit)) }}"
                                                data-search="{{ $uSearchText }}">
                                                <td class="text-center text-muted fw-semibold uncov-row-no" style="font-variant-numeric: tabular-nums;">{{ $loop->iteration }}</td>
                                                <td>
                                                    <span class="badge {{ $resolveDocTypeClass($uDoc->doc_type) }} px-2 py-1" style="font-size: 0.72rem;">{{ $uDoc->doc_type }}</span>
                                                    <div class="act-doc-num mt-1">{!! $wrapDocNumber($uDoc->doc_number ?: $uDoc->doc_id) !!}</div>
                                                </td>
                                                <td>
                                                    <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $uDoc->doc_id]) }}" class="act-title text-decoration-none d-block">
                                                        {{ $uDoc->title ?: Str::limit($uDoc->scope, 70) }}
                                                    </a>
                                                    <div class="act-meta">{{ $uDoc->partner_name }}</div>
                                                </td>
                                                <td class="act-meta">{{ $uDoc->unit }}</td>
                                                <td>
                                                    <div class="fw-medium text-dark" style="font-size: 0.78rem; font-variant-numeric: tabular-nums;">{{ $uDoc->validity ?: '-' }}</div>
                                                    @if ($uDoc->end_date)
                                                        <div class="act-meta" style="font-size: 0.73rem; font-variant-numeric: tabular-nums;">s.d. {{ $uDoc->end_date->format('d M Y') }}</div>
                                                    @endif
                                                </td>
                                                <td class="text-center">
                                                    @if ($canManageMenu5)
                                                        <button type="button" class="act-btn-soft-edit" onclick="openCreateActivityForDoc('{{ $uDoc->doc_id }}')">
                                                            <i class="bi bi-plus-lg"></i> Catat
                                                        </button>
                                                    @else
                                                        <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $uDoc->doc_id]) }}" class="act-btn-ghost" title="Lihat Detail Naskah">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                        <tr id="uncoveredEmptyRow" class="d-none">
                                            <td colspan="6" class="text-center py-4 text-muted">
                                                <i class="bi bi-search d-block fs-4 mb-1"></i>
                                                Tidak ada naskah aktif tanpa kegiatan yang cocok dengan pencarian Anda.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- PAGINATION SUB-TAB 2 -->
                            <div class="px-3 py-2 bg-light border border-top-0 rounded-bottom d-flex flex-column flex-md-row justify-content-between align-items-center gap-2" id="uncoveredPaginationBar">
                                <div class="small text-muted" id="uncoveredPaginationInfo">Menampilkan seluruh naskah</div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-2 small text-muted">
                                        <span>Tampilkan</span>
                                        <select id="uncoveredPerPage" class="form-select form-select-sm" style="width: auto;">
                                            <option value="10" selected>10</option>
                                            <option value="25">25</option>
                                            <option value="50">50</option>
                                        </select>
                                        <span>baris</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-1" id="uncoveredPaginationWrapper"></div>
                                </div>
                            </div>
                        @else
                            <div class="text-center py-4 bg-light rounded border">
                                <i class="bi bi-check2-circle text-success fs-2 d-block mb-1"></i>
                                <div class="fw-bold text-dark">Seluruh Naskah Aktif Sudah Memiliki Catatan Kegiatan</div>
                                <div class="text-muted small">Tidak ada MoU/MoA/IA aktif yang belum memiliki agenda pelaksanaan.</div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL INTERAKTIF: CATAT REALISASI KEGIATAN BARU (SMART AUTO-PREVIEW) -->
        <div class="modal fade" id="modalCreateActivity" tabindex="-1" aria-labelledby="modalCreateActivityLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                <div class="modal-content border-0 shadow-lg">
                    <form action="{{ route('simkerma.store-activity') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column overflow-hidden flex-grow-1" style="min-height: 0;">
                        @csrf
                        <div class="modal-header bg-dark text-white py-3">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-calendar-plus text-warning fs-5"></i>
                                <div>
                                    <h6 class="modal-title text-white fw-bold mb-0 text-uppercase" id="modalCreateActivityLabel">Pencatatan Realisasi Pelaksanaan Kerja Sama</h6>
                                    <div class="small text-white-50" style="font-size: 0.72rem;">Catat kegiatan pelaksanaan riil beserta bukti laporan &amp; luaran IKU 6</div>
                                </div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4">
                            <div class="row g-3 small">
                                <div class="col-12">
                                    <div class="act-modal-section">1. Dokumen Rujukan &amp; Identitas Kegiatan</div>
                                </div>
                                <!-- Pilih Dokumen Rujukan + Pencarian Cepat -->
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Pilih Dokumen Rujukan Kerja Sama <span class="text-danger">*</span></label>
                                    <div class="input-group input-group-sm mb-2">
                                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                        <input type="text" id="createActDocSearch" class="form-control border-start-0" placeholder="Ketik nama mitra, nomor naskah, atau unit untuk menyaring daftar dokumen di bawah...">
                                    </div>
                                    <select name="document_id" id="createActDocSelect" class="form-select form-select-sm" onchange="onCreateActDocChange(this)" required>
                                        <option value="">-- Pilih Dokumen Rujukan Resmi --</option>
                                        @if ($modalPriorityDocs->isNotEmpty())
                                            <optgroup label="Dokumen Aktif &amp; Peringatan H-90 (Siap Dilaksanakan)">
                                                @foreach ($modalPriorityDocs as $d)
                                                    <option value="{{ $d->id }}"
                                                            data-doc-id="{{ $d->doc_id }}"
                                                            data-partner="{{ $d->partner_name }}"
                                                            data-unit="{{ $d->unit }}"
                                                            data-type="{{ $d->doc_type }}"
                                                            data-validity="{{ $d->validity ?: '-' }}"
                                                            data-scope="{{ $d->scope ?: $d->description ?: '-' }}">
                                                        [{{ $d->doc_id }}] {{ $d->partner_name }} &bull; {{ $d->doc_type }} ({{ \App\Services\FSMWorkflowEngineService::getStatusLabel($d->status) }}) - No: {{ $d->doc_number ?: 'Dalam Proses' }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                        @if ($modalPrepDocs->isNotEmpty())
                                            <optgroup label="Tahap Persiapan / Lainnya">
                                                @foreach ($modalPrepDocs as $d)
                                                    <option value="{{ $d->id }}"
                                                            data-doc-id="{{ $d->doc_id }}"
                                                            data-partner="{{ $d->partner_name }}"
                                                            data-unit="{{ $d->unit }}"
                                                            data-type="{{ $d->doc_type }}"
                                                            data-validity="{{ $d->validity ?: '-' }}"
                                                            data-scope="{{ $d->scope ?: $d->description ?: '-' }}">
                                                        [{{ $d->doc_id }}] {{ $d->partner_name }} &bull; {{ $d->doc_type }} ({{ \App\Services\FSMWorkflowEngineService::getStatusLabel($d->status) }})
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    </select>
                                    <div id="createActDocPreviewCard" class="d-none mt-2 p-2 rounded border bg-light" style="font-size: 0.75rem;">
                                        <div class="fw-bold text-primary mb-1" id="prevDocHeader"></div>
                                        <div class="text-secondary" id="prevDocScope"></div>
                                    </div>
                                </div>

                                <!-- Nama Kegiatan & Status -->
                                <div class="col-md-8">
                                    <label class="form-label fw-bold text-dark">Nama Kegiatan Pelaksanaan <span class="text-danger">*</span></label>
                                    <input type="text" name="activity_name" class="form-control form-control-sm" required placeholder="Contoh: Magang Industri AI Semester Ganjil Batch 1">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold text-dark">Status Pelaksanaan <span class="text-danger">*</span></label>
                                    <select name="execution_status" class="form-select form-select-sm" required>
                                        <option value="SEDANG_BERJALAN" selected>Sedang Berjalan</option>
                                        <option value="SELESAI">Selesai / Terarsip</option>
                                        <option value="BELUM_DIMULAI">Belum Dimulai</option>
                                        <option value="TERTUNDA">Tertunda</option>
                                    </select>
                                </div>

                                <!-- Bentuk Kegiatan IKU 6 & Unit PJ -->
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Bentuk Kegiatan (IKU 6)</label>
                                    <select name="activity_category" class="form-select form-select-sm">
                                        <option value="">-- Pilih Bentuk Kegiatan --</option>
                                        @foreach (\App\Models\Activity::IKU6_CATEGORIES as $catOpt)
                                            <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Unit / PIC Pelaksana Lapangan</label>
                                    <input type="text" name="pic_unit" id="createActPicUnit" class="form-control form-control-sm" placeholder="Otomatis terisi dari Unit dokumen rujukan">
                                </div>

                                <div class="col-12">
                                    <div class="act-modal-section">2. Jadwal, Target &amp; Capaian Lapangan</div>
                                </div>
                                <!-- Jadwal Mulai & Selesai -->
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Jadwal Mulai</label>
                                    <input type="date" name="schedule_start" class="form-control form-control-sm" value="{{ now()->format('Y-m-d') }}">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Jadwal Selesai</label>
                                    <input type="date" name="schedule_end" class="form-control form-control-sm">
                                </div>

                                <!-- Target & Realisasi -->
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Target Kuantitatif</label>
                                    <input type="text" name="target_qty" class="form-control form-control-sm" placeholder="Contoh: 20 Mahasiswa">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Realisasi Lapangan</label>
                                    <input type="text" name="realized_qty" class="form-control form-control-sm" placeholder="Contoh: 18 Mahasiswa (90%)">
                                </div>

                                <div class="col-12">
                                    <div class="act-modal-section">3. Pihak Terlibat, Luaran IKU 6 &amp; Bukti Pelaksanaan</div>
                                </div>
                                <!-- Pihak Terlibat -->
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Pihak / Peserta Terlibat</label>
                                    <textarea name="parties_involved" class="form-control form-control-sm" rows="2" placeholder="Sebutkan mahasiswa, dosen pembina, dan mentor/staf mitra yang terlibat langsung"></textarea>
                                </div>

                                <!-- Luaran IKU 6 + Quick-Fill Chips -->
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark d-flex flex-wrap justify-content-between align-items-center gap-1">
                                        <span>Luaran &amp; Manfaat Riil (IKU 6)</span>
                                        <span class="d-flex flex-wrap gap-1 fw-normal">
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.68rem;" onclick="appendCreateOutput('Laporan Pelaksanaan &amp; Sertifikat Peserta')">+ Laporan &amp; Sertifikat</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.68rem;" onclick="appendCreateOutput('Dokumen Penyelarasan Kurikulum &amp; RPS')">+ Kurikulum / RPS</button>
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.68rem;" onclick="appendCreateOutput('Publikasi Riset / Prototype Bersama')">+ Riset / Prototype</button>
                                        </span>
                                    </label>
                                    <textarea name="outputs" id="createActOutputs" class="form-control form-control-sm" rows="2" placeholder="Contoh: Laporan Magang, 2 Sertifikat Kompetensi, 1 Prototype Sistem Informasi"></textarea>
                                </div>

                                <!-- Anggaran -->
                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Anggaran / Kontribusi Mitra</label>
                                    <input type="text" name="budget_info" class="form-control form-control-sm" placeholder="Contoh: Uang Saku Mitra Rp 45.000.000 (atau '-' jika non-dana)">
                                </div>

                                <!-- Bukti Berkas -->
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Unggah Laporan Pelaksanaan (PDF/Word)</label>
                                    <input type="file" name="evidence_file_upload" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                    <div class="text-muted mt-1" style="font-size: 0.68rem;">Otomatis tersimpan ke Lampiran Detail Menu 03</div>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold text-dark">Unggah Dokumentasi / Sertifikat (Bisa Multi-File)</label>
                                    <input type="file" name="evidence_photos_upload[]" class="form-control form-control-sm" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.zip">
                                    <div class="text-muted mt-1" style="font-size: 0.68rem;">Dapat memilih lebih dari 1 berkas sekaligus</div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label fw-bold text-dark">Catatan Tambahan</label>
                                    <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Catatan evaluasi atau kendala pelaksanaan (opsional)"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2 px-4 border-top">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                                <i class="bi bi-save me-1"></i> Simpan Catatan Kegiatan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @include('simkerma.partials.activity_edit_modal', ['redirectToDetail' => false])
        @include('simkerma.partials.activity_evidence_modal', ['redirectToDetail' => false])

        @push('scripts')
        <script>
        function onCreateActDocChange(sel) {
            var opt = sel.options[sel.selectedIndex];
            var card = document.getElementById('createActDocPreviewCard');
            var picInput = document.getElementById('createActPicUnit');
            if (!opt || !opt.value) {
                if (card) card.classList.add('d-none');
                return;
            }
            var partner = opt.getAttribute('data-partner') || '';
            var unit = opt.getAttribute('data-unit') || '';
            var docType = opt.getAttribute('data-type') || '';
            var validity = opt.getAttribute('data-validity') || '';
            var scope = opt.getAttribute('data-scope') || '';
            if (picInput && (!picInput.value.trim() || picInput.dataset.autoFilled === '1')) {
                picInput.value = unit;
                picInput.dataset.autoFilled = '1';
            }
            if (card) {
                document.getElementById('prevDocHeader').textContent = docType + ' • ' + partner + ' (Berlaku: ' + validity + ')';
                document.getElementById('prevDocScope').textContent = 'Ruang Lingkup: ' + scope;
                card.classList.remove('d-none');
            }
        }

        function appendCreateOutput(text) {
            var el = document.getElementById('createActOutputs');
            if (!el) return;
            var cur = el.value.trim();
            el.value = cur ? (cur + '; ' + text) : text;
        }

        function openCreateActivityForDoc(docId) {
            var docSearchEl = document.getElementById('createActDocSearch');
            if (docSearchEl) {
                docSearchEl.value = '';
                docSearchEl.dispatchEvent(new Event('input'));
            }
            var sel = document.getElementById('createActDocSelect');
            if (sel) {
                var targetOpt = Array.from(sel.options).find(o => o.getAttribute('data-doc-id') === docId || o.value === docId);
                if (targetOpt) {
                    sel.value = targetOpt.value;
                    var picInput = document.getElementById('createActPicUnit');
                    if (picInput) picInput.value = targetOpt.getAttribute('data-unit') || '';
                    onCreateActDocChange(sel);
                }
            }
            var modalEl = document.getElementById('modalCreateActivity');
            if (modalEl && window.bootstrap && bootstrap.Modal) {
                (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            // 1. Pencarian cepat dropdown dokumen di modal Tambah Kegiatan
            var picInputInit = document.getElementById('createActPicUnit');
            if (picInputInit) {
                picInputInit.addEventListener('input', function() {
                    this.dataset.autoFilled = '0';
                });
            }
            var docSearchInput = document.getElementById('createActDocSearch');
            var docSelectEl = document.getElementById('createActDocSelect');
            if (docSearchInput && docSelectEl) {
                docSearchInput.addEventListener('input', function() {
                    var q = this.value.toLowerCase().trim();
                    Array.from(docSelectEl.querySelectorAll('option')).forEach(function(opt) {
                        if (!opt.value) {
                            opt.hidden = false;
                            return;
                        }
                        var hay = ((opt.textContent || '') + ' ' + (opt.getAttribute('data-unit') || '')).toLowerCase();
                        opt.hidden = q !== '' && !hay.includes(q);
                    });
                });
            }

            // Helper render tombol pagination standar
            function buildPaginationButtons(wrapper, currentPage, totalPages, onPageSelect) {
                if (!wrapper) return;
                wrapper.innerHTML = '';
                if (totalPages <= 1) return;

                function addBtn(label, targetPage, isActive, isDisabled) {
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-sm ' + (isActive ? 'btn-primary fw-bold' : 'btn-outline-secondary');
                    btn.textContent = label;
                    if (isDisabled) btn.disabled = true;
                    btn.addEventListener('click', function() {
                        if (!isDisabled) onPageSelect(targetPage);
                    });
                    wrapper.appendChild(btn);
                }

                addBtn('‹', Math.max(1, currentPage - 1), false, currentPage <= 1);
                for (var p = 1; p <= totalPages; p++) {
                    if (totalPages <= 7 || p === 1 || p === totalPages || Math.abs(p - currentPage) <= 1) {
                        addBtn(String(p), p, p === currentPage, false);
                    } else if (Math.abs(p - currentPage) === 2) {
                        var dots = document.createElement('span');
                        dots.className = 'px-1 text-muted small';
                        dots.textContent = '…';
                        wrapper.appendChild(dots);
                    }
                }
                addBtn('›', Math.min(totalPages, currentPage + 1), false, currentPage >= totalPages);
            }

            // 2. Sub-Tab 1: Filter KPI Interaktif + Chip Filter + Pencarian + Pagination
            var kpiCards = document.querySelectorAll('#menu5KpiFilterRow .act-kpi-card');
            var quickChips = document.querySelectorAll('#activityQuickChipsBar [data-act-chip]');
            var rows = Array.from(document.querySelectorAll('#activityTable tbody tr.activity-row'));
            var searchInput = document.getElementById('activitySearchInput');
            var searchClearBtn = document.getElementById('activitySearchClearBtn');
            var catFilter = document.getElementById('activityCategoryFilter');
            var resetAllBtn = document.getElementById('activityResetAllBtn');
            var emptyRow = document.getElementById('activityEmptySearchRow');
            var visibleCountEl = document.getElementById('activityVisibleCount');
            var perPageEl = document.getElementById('activityPerPage');
            var pagWrapper = document.getElementById('activityPaginationWrapper');
            var pagInfo = document.getElementById('activityPaginationInfo');

            var selectedKpiStatus = 'ALL';
            var selectedChip = 'ALL';
            var actPage = 1;

            function renderActivities() {
                var selectedCat = catFilter ? catFilter.value : 'ALL';
                var query = searchInput ? searchInput.value.toLowerCase().trim() : '';
                if (searchClearBtn) searchClearBtn.classList.toggle('d-none', query === '');

                var matched = rows.filter(function(row) {
                    var rowStatus = row.getAttribute('data-status') || '';
                    var rowCat = row.getAttribute('data-category') || '';
                    var docActive = row.getAttribute('data-doc-active') === '1';
                    var needsData = row.getAttribute('data-needs-data') === '1';
                    var hasEvidence = row.getAttribute('data-has-evidence') === '1';
                    var text = (row.getAttribute('data-search') || row.innerText || '').toLowerCase();

                    var okKpi = (selectedKpiStatus === 'ALL' || rowStatus === selectedKpiStatus);
                    var okChip = true;
                    if (selectedChip === 'ACTIVE_DOC') okChip = docActive;
                    else if (selectedChip === 'EXPIRED_DOC') okChip = !docActive;
                    else if (selectedChip === 'NEEDS_DATA') okChip = needsData;
                    else if (selectedChip === 'NO_EVIDENCE') okChip = !hasEvidence;

                    var okCat = (selectedCat === 'ALL' || rowCat === selectedCat);
                    var okQuery = (!query || text.includes(query));
                    return okKpi && okChip && okCat && okQuery;
                });

                var perPage = perPageEl ? parseInt(perPageEl.value || '10', 10) : 10;
                var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
                if (actPage > totalPages) actPage = totalPages;
                var startIdx = (actPage - 1) * perPage;
                var endIdx = startIdx + perPage;

                rows.forEach(function(r) { r.style.display = 'none'; r.classList.remove('is-zebra'); });
                var visIdx = 0;
                matched.forEach(function(r, idx) {
                    if (idx >= startIdx && idx < endIdx) {
                        r.style.display = '';
                        if (visIdx % 2 === 1) r.classList.add('is-zebra');
                        visIdx++;
                        var noCell = r.querySelector('.act-row-no');
                        if (noCell) noCell.textContent = String(idx + 1);
                    }
                });

                if (visibleCountEl) visibleCountEl.textContent = String(matched.length);
                if (emptyRow) emptyRow.classList.toggle('d-none', matched.length > 0 || rows.length === 0);

                if (pagInfo) {
                    if (matched.length === 0) {
                        pagInfo.textContent = 'Menampilkan 0 kegiatan';
                    } else {
                        var shownEnd = Math.min(endIdx, matched.length);
                        pagInfo.textContent = 'Menampilkan ' + (startIdx + 1) + '–' + shownEnd + ' dari ' + matched.length + ' kegiatan';
                    }
                }
                buildPaginationButtons(pagWrapper, actPage, totalPages, function(p) {
                    actPage = p;
                    renderActivities();
                });
            }

            kpiCards.forEach(function(card) {
                card.addEventListener('click', function() {
                    kpiCards.forEach(function(c) { c.classList.remove('active'); c.setAttribute('aria-pressed', 'false'); });
                    this.classList.add('active');
                    this.setAttribute('aria-pressed', 'true');
                    selectedKpiStatus = this.getAttribute('data-kpi-filter') || 'ALL';
                    actPage = 1;
                    renderActivities();
                });
            });

            quickChips.forEach(function(chip) {
                chip.addEventListener('click', function() {
                    quickChips.forEach(function(c) { c.classList.remove('active'); c.setAttribute('aria-pressed', 'false'); });
                    this.classList.add('active');
                    this.setAttribute('aria-pressed', 'true');
                    selectedChip = this.getAttribute('data-act-chip') || 'ALL';
                    actPage = 1;
                    renderActivities();
                });
            });

            if (catFilter) catFilter.addEventListener('change', function() { actPage = 1; renderActivities(); });
            if (searchInput) searchInput.addEventListener('input', function() { actPage = 1; renderActivities(); });
            if (searchClearBtn && searchInput) {
                searchClearBtn.addEventListener('click', function() {
                    searchInput.value = '';
                    actPage = 1;
                    renderActivities();
                    searchInput.focus();
                });
            }
            if (perPageEl) perPageEl.addEventListener('change', function() { actPage = 1; renderActivities(); });
            if (resetAllBtn) {
                resetAllBtn.addEventListener('click', function() {
                    selectedKpiStatus = 'ALL';
                    selectedChip = 'ALL';
                    kpiCards.forEach(function(c) { c.classList.toggle('active', c.getAttribute('data-kpi-filter') === 'ALL'); });
                    quickChips.forEach(function(c) { c.classList.toggle('active', c.getAttribute('data-act-chip') === 'ALL'); });
                    if (catFilter) catFilter.value = 'ALL';
                    if (searchInput) searchInput.value = '';
                    actPage = 1;
                    renderActivities();
                });
            }
            renderActivities();

            // 3. Sub-Tab 2: Filter Jenis Naskah, Unit, Pencarian & Pagination
            var uncovRows = Array.from(document.querySelectorAll('#uncoveredDocsTable tbody tr.uncovered-doc-row'));
            if (uncovRows.length > 0) {
                var uncovChips = document.querySelectorAll('#uncoveredTypeChipsBar [data-uncov-type]');
                var uncovUnitSel = document.getElementById('uncoveredUnitFilter');
                var uncovSearch = document.getElementById('uncoveredSearchInput');
                var uncovReset = document.getElementById('uncoveredResetBtn');
                var uncovEmpty = document.getElementById('uncoveredEmptyRow');
                var uncovCountEl = document.getElementById('uncoveredVisibleCount');
                var uncovPerPageEl = document.getElementById('uncoveredPerPage');
                var uncovPagWrapper = document.getElementById('uncoveredPaginationWrapper');
                var uncovPagInfo = document.getElementById('uncoveredPaginationInfo');

                var selectedUncovType = 'ALL';
                var uncovPage = 1;

                function renderUncoveredDocs() {
                    var selectedUnit = uncovUnitSel ? uncovUnitSel.value : 'ALL';
                    var q = uncovSearch ? uncovSearch.value.toLowerCase().trim() : '';

                    var matched = uncovRows.filter(function(r) {
                        var tg = r.getAttribute('data-type-group') || '';
                        var unitVal = r.getAttribute('data-unit') || '';
                        var text = (r.getAttribute('data-search') || r.innerText || '').toLowerCase();
                        var okType = (selectedUncovType === 'ALL' || tg === selectedUncovType);
                        var okUnit = (selectedUnit === 'ALL' || unitVal === selectedUnit);
                        var okQ = (!q || text.includes(q));
                        return okType && okUnit && okQ;
                    });

                    var perPage = uncovPerPageEl ? parseInt(uncovPerPageEl.value || '10', 10) : 10;
                    var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
                    if (uncovPage > totalPages) uncovPage = totalPages;
                    var startIdx = (uncovPage - 1) * perPage;
                    var endIdx = startIdx + perPage;

                    uncovRows.forEach(function(r) { r.style.display = 'none'; r.classList.remove('is-zebra'); });
                    var uncovVisIdx = 0;
                    matched.forEach(function(r, idx) {
                        if (idx >= startIdx && idx < endIdx) {
                            r.style.display = '';
                            if (uncovVisIdx % 2 === 1) r.classList.add('is-zebra');
                            uncovVisIdx++;
                            var noCell = r.querySelector('.uncov-row-no');
                            if (noCell) noCell.textContent = String(idx + 1);
                        }
                    });

                    if (uncovCountEl) uncovCountEl.textContent = String(matched.length);
                    if (uncovEmpty) uncovEmpty.classList.toggle('d-none', matched.length > 0);
                    if (uncovPagInfo) {
                        if (matched.length === 0) {
                            uncovPagInfo.textContent = 'Menampilkan 0 naskah';
                        } else {
                            var shownEnd = Math.min(endIdx, matched.length);
                            uncovPagInfo.textContent = 'Menampilkan ' + (startIdx + 1) + '–' + shownEnd + ' dari ' + matched.length + ' naskah aktif';
                        }
                    }
                    buildPaginationButtons(uncovPagWrapper, uncovPage, totalPages, function(p) {
                        uncovPage = p;
                        renderUncoveredDocs();
                    });
                }

                uncovChips.forEach(function(c) {
                    c.addEventListener('click', function() {
                        uncovChips.forEach(function(x) { x.classList.remove('active'); });
                        this.classList.add('active');
                        selectedUncovType = this.getAttribute('data-uncov-type') || 'ALL';
                        uncovPage = 1;
                        renderUncoveredDocs();
                    });
                });
                if (uncovUnitSel) uncovUnitSel.addEventListener('change', function() { uncovPage = 1; renderUncoveredDocs(); });
                if (uncovSearch) uncovSearch.addEventListener('input', function() { uncovPage = 1; renderUncoveredDocs(); });
                if (uncovPerPageEl) uncovPerPageEl.addEventListener('change', function() { uncovPage = 1; renderUncoveredDocs(); });
                if (uncovReset) {
                    uncovReset.addEventListener('click', function() {
                        selectedUncovType = 'ALL';
                        uncovChips.forEach(function(x) { x.classList.toggle('active', x.getAttribute('data-uncov-type') === 'ALL'); });
                        if (uncovUnitSel) uncovUnitSel.value = 'ALL';
                        if (uncovSearch) uncovSearch.value = '';
                        uncovPage = 1;
                        renderUncoveredDocs();
                    });
                }
                renderUncoveredDocs();
            }

            const urlParams = new URLSearchParams(window.location.search);
            const createForDocId = urlParams.get('create_for');
            if (createForDocId) {
                openCreateActivityForDoc(createForDocId);
            }
        });
        </script>
        @endpush

    {{-- ===================================================================================== --}}
    {{-- 6. MONITORING MASA BERLAKU DAN EVALUASI (WF-06 • PPEPP & LIKERT 5 POIN)                --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 6)
        @php
            $canManageMenu6 = in_array($activeRole, \App\Models\DocumentEvaluation::EVALUATOR_ROLES, true);
            $todayDate = now()->startOfDay();
            $warningOnlyDocs = $documents->where('status', 'WARNING')->values();
            $expiredOnlyDocs = $documents->where('status', 'EXPIRED')->values();
            $earlyWatchDocs = $documents->filter(function ($d) use ($todayDate) {
                if ($d->status !== 'ACTIVE' || empty($d->end_date)) {
                    return false;
                }
                $diffDays = $todayDate->diffInDays($d->end_date->copy()->startOfDay(), false);
                return $diffDays >= 91 && $diffDays <= 180;
            })->values();

            $triageDocs = $warningOnlyDocs->concat($expiredOnlyDocs)->concat($earlyWatchDocs)->values();

            // Helper: hitung kegiatan milik dokumen sendiri + kegiatan dari dokumen turunan (MoA/IA) untuk induk MoU
            $getChildDocs = function ($d) use ($documents) {
                return $documents->filter(function ($child) use ($d) {
                    if ($child->id === $d->id || $child->status === 'CANCELLED') {
                        return false;
                    }
                    $pm = trim((string) $child->parent_mou);
                    if ($pm === '' || $pm === '-') {
                        return false;
                    }
                    return $pm === $d->doc_id || (!empty($d->doc_number) && $d->doc_number !== '-' && $pm === $d->doc_number);
                });
            };

            $getActivitySummary = function ($d) use ($getChildDocs) {
                $children = $getChildDocs($d);
                $directActs = $d->activities;
                $childActs = $children->flatMap(fn($c) => $c->activities);
                $allActs = $directActs->concat($childActs);

                return [
                    'direct_count' => $directActs->count(),
                    'child_count' => $children->count(),
                    'child_act_count' => $childActs->count(),
                    'effective_count' => $allActs->count(),
                    'done_count' => $allActs->where('execution_status', 'SELESAI')->count(),
                    'running_count' => $allActs->where('execution_status', 'SEDANG_BERJALAN')->count(),
                    'evidence_count' => $allActs->filter(fn($a) => $a->hasValidEvidenceFile() || $a->hasValidPhotoFile())->count(),
                ];
            };

            // Naskah sah (ACTIVE / WARNING) yang benar-benar belum memiliki kegiatan baik langsung maupun lewat turunannya (MoA/IA)
            $noActivityDocs = $documents->filter(function ($d) use ($getActivitySummary) {
                if (!in_array($d->status, ['ACTIVE', 'WARNING'], true)) {
                    return false;
                }
                return $getActivitySummary($d)['effective_count'] === 0;
            })->values();

            $allEvaluations = \App\Models\DocumentEvaluation::with('document')->orderBy('id', 'desc')->get();
            $urgentDocIds = $triageDocs->pluck('id')->merge($noActivityDocs->pluck('id'))->unique();
            $evaluatedUrgentCount = $urgentDocIds->filter(fn($id) => $allEvaluations->contains('document_id', $id))->count();
            $triagePct = $urgentDocIds->count() > 0 ? (int) round(($evaluatedUrgentCount / $urgentDocIds->count()) * 100) : 100;

            // Hanya dokumen yang pernah sah/berjalan (ACTIVE, WARNING, EXPIRED) yang boleh masuk evaluasi kinerja
            $eligibleEvalStatuses = ['ACTIVE', 'WARNING', 'EXPIRED'];
            $evalPriorityDocs = $documents->filter(function ($d) use ($urgentDocIds, $eligibleEvalStatuses) {
                return in_array($d->status, $eligibleEvalStatuses, true) && $urgentDocIds->contains($d->id);
            })->values();
            $evalOtherDocs = $documents->filter(function ($d) use ($urgentDocIds, $eligibleEvalStatuses) {
                return in_array($d->status, $eligibleEvalStatuses, true) && !$urgentDocIds->contains($d->id);
            })->values();

            $periodOptions = \App\Models\DocumentEvaluation::evaluationPeriodOptions();

            $buildEvalPayload = function ($d) use ($todayDate, $getActivitySummary) {
                $endTxt = $d->end_date ? $d->end_date->translatedFormat('d M Y') : '-';
                $daysLeft = $d->end_date ? $todayDate->diffInDays($d->end_date->copy()->startOfDay(), false) : null;
                $sum = $getActivitySummary($d);
                $latestEv = $d->evaluations->first();

                if ($sum['effective_count'] === 0) {
                    $hint = 'Belum ada kegiatan di Menu 05 (termasuk turunan MoA/IA). Pertimbangkan skor Realisasi rendah (1–2) & Pembinaan/Penghentian.';
                } elseif ($sum['done_count'] > 0 && $sum['evidence_count'] > 0) {
                    $hint = "Sudah ada {$sum['done_count']} agenda selesai & {$sum['evidence_count']} bukti dukung. Nilai sesuai capaian target.";
                } else {
                    $hint = "Terdapat {$sum['effective_count']} agenda tercatat ({$sum['running_count']} berjalan). Periksa kelengkapan bukti laporan.";
                }

                return [
                    'id' => $d->id,
                    'doc_id' => $d->doc_id,
                    'partner' => $d->partner_name,
                    'type' => $d->doc_type,
                    'status_label' => \App\Services\FSMWorkflowEngineService::getStatusLabel($d->status),
                    'end_date_text' => $endTxt,
                    'days_left' => $daysLeft,
                    'direct_act' => $sum['direct_count'],
                    'child_act' => $sum['child_act_count'],
                    'total_act' => $sum['effective_count'],
                    'done_act' => $sum['done_count'],
                    'evidence_cnt' => $sum['evidence_count'],
                    'child_cnt' => $sum['child_count'],
                    'latest_eval' => $latestEv ? (number_format($latestEv->average_score, 2) . '/5 (' . $latestEv->grade_label . ')') : 'Belum Pernah Dievaluasi',
                    'hint' => $hint,
                ];
            };
        @endphp

        <style>
            .m6-kpi-card {
                border-color: #e2e8f0 !important;
                border-radius: 10px;
                transition: box-shadow 0.18s ease, transform 0.18s ease;
            }
            .m6-kpi-card:hover {
                box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06) !important;
            }
            .m6-kpi-label {
                font-size: 0.82rem;
                color: #475569;
                font-weight: 500;
                line-height: 1.3;
            }
            .m6-panel-card {
                border-color: #e2e8f0 !important;
                border-radius: 10px;
                display: flex;
                flex-direction: column;
            }
            .m6-panel-subtitle {
                font-size: 0.8rem;
                color: #475569;
                display: block;
                margin-top: 2px;
            }
            .m6-scroll-area {
                flex: 1 1 auto;
                max-height: 760px;
                overflow-y: auto;
                padding-right: 4px;
            }
            .m6-scroll-area::-webkit-scrollbar {
                width: 6px;
            }
            .m6-scroll-area::-webkit-scrollbar-thumb {
                background: #cbd5e1;
                border-radius: 99px;
            }
            .m6-triage-card {
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-left: 4px solid #64748b;
                border-radius: 8px;
                transition: border-color 0.15s ease, box-shadow 0.15s ease;
            }
            .m6-triage-card:hover {
                border-color: #cbd5e1;
                box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
            }
            .m6-triage-card.m6-accent-expired {
                border-left-color: #dc2626;
            }
            .m6-triage-card.m6-accent-warning {
                border-left-color: #d97706;
            }
            .m6-triage-card.m6-accent-early {
                border-left-color: #0284c7;
            }
            .m6-triage-title {
                font-size: 0.95rem;
                font-weight: 600;
                color: #0f172a;
                line-height: 1.35;
            }
            .m6-triage-meta {
                font-size: 0.78rem;
                color: #475569;
                line-height: 1.45;
            }
            .m6-chip {
                font-size: 0.75rem;
                font-weight: 500;
                padding: 0.28em 0.6em;
                border-radius: 6px;
            }
            .m6-btn-action {
                font-size: 0.78rem;
                font-weight: 600;
                padding: 0.34rem 0.72rem;
                border-radius: 6px;
            }
            .m6-form-wrap .form-label {
                font-size: 0.82rem;
                color: #1e293b;
                margin-bottom: 4px;
            }
            .m6-section-box {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 8px;
                padding: 14px 16px;
            }
            .m6-rec-option {
                cursor: pointer;
                font-size: 0.8rem;
                line-height: 1.35;
                border: 1px solid #cbd5e1;
                border-radius: 8px;
                background: #ffffff;
                transition: border-color 0.15s ease, background-color 0.15s ease;
            }
            .m6-rec-option:hover {
                border-color: #5156be;
                background: #f8faff;
            }
            #evalHistoryTable th {
                font-size: 0.78rem;
                color: #334155;
                white-space: nowrap;
            }
            #evalHistoryTable td {
                font-size: 0.82rem;
                color: #1e293b;
            }
            @media print {
                .vertical-menu, #page-topbar, .page-title-box, .m6-no-print {
                    display: none !important;
                }
                .main-content {
                    margin-left: 0 !important;
                    padding: 0 !important;
                }
                .card {
                    border: 1px solid #cbd5e1 !important;
                    box-shadow: none !important;
                }
            }
        </style>

        <!-- 4 KARTU KPI SCORECARD PENGAWASAN & EVALUASI -->
        <div class="row g-3 mb-4 row-cols-2 row-cols-xl-4 m6-no-print">
            <div class="col">
                <div class="card border shadow-sm p-3 bg-white h-100 m6-kpi-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fef3c7; color: #b45309;">
                            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                        </div>
                        <div>
                            <div class="m6-kpi-label">Segera Berakhir (H-90)</div>
                            <h3 class="mb-0 fw-bold text-dark">{{ $warningOnlyDocs->count() }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border shadow-sm p-3 bg-white h-100 m6-kpi-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #fee2e2; color: #dc2626;">
                            <i class="bi bi-x-octagon-fill fs-4"></i>
                        </div>
                        <div>
                            <div class="m6-kpi-label">Telah Kedaluwarsa</div>
                            <h3 class="mb-0 fw-bold text-dark">{{ $expiredOnlyDocs->count() }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border shadow-sm p-3 bg-white h-100 m6-kpi-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #ffedd5; color: #c2410c;">
                            <i class="bi bi-calendar-x-fill fs-4"></i>
                        </div>
                        <div>
                            <div class="m6-kpi-label">Aktif Tanpa Realisasi</div>
                            <h3 class="mb-0 fw-bold text-dark">{{ $noActivityDocs->count() }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border shadow-sm p-3 bg-white h-100 m6-kpi-card">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 48px; height: 48px; background-color: #dbeafe; color: #1d4ed8;">
                            <i class="bi bi-clipboard2-check-fill fs-4"></i>
                        </div>
                        <div>
                            <div class="m6-kpi-label">Cakupan Evaluasi ({{ $triagePct }}%)</div>
                            <h3 class="mb-0 fw-bold text-dark">{{ $allEvaluations->count() }} <span class="fs-6 fw-normal text-muted">Catatan</span></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4 m6-no-print">
            <!-- KOLOM KIRI: PENGAWASAN MASA BERLAKU & SLEEPING AGREEMENTS -->
            <div class="col-lg-6">
                <div class="card card-wireframe h-100 shadow-sm border m6-panel-card">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="card-title mb-0 fw-bold text-uppercase">Pengawasan Tenggat &amp; Keaktifan</h6>
                            <span class="m6-panel-subtitle">Identifikasi Naskah Kedaluwarsa, H-90, H-180, &amp; Tanpa Realisasi</span>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle m6-chip">
                            <i class="bi bi-clock-history me-1"></i>SPMI PPEPP
                        </span>
                    </div>

                    <!-- SUB-TAB KIRI -->
                    <div class="bg-light border-bottom px-3 pt-2">
                        <ul class="nav nav-tabs border-bottom-0" id="menu6LeftTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active fw-semibold" id="m6-tab-expiry-btn" data-bs-toggle="tab" data-bs-target="#m6-tab-expiry-pane" type="button" role="tab" style="font-size: 0.82rem;">
                                    <i class="bi bi-alarm me-1"></i>Pengawasan Masa Berlaku
                                    <span class="badge bg-dark text-white ms-1">{{ $triageDocs->count() }}</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link fw-semibold" id="m6-tab-noact-btn" data-bs-toggle="tab" data-bs-target="#m6-tab-noact-pane" type="button" role="tab" style="font-size: 0.82rem;">
                                    <i class="bi bi-exclamation-circle text-danger me-1"></i>Aktif 0 Kegiatan
                                    <span class="badge {{ $noActivityDocs->isNotEmpty() ? 'bg-danger text-white' : 'bg-secondary text-white' }} ms-1">{{ $noActivityDocs->count() }}</span>
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="card-body tab-content d-flex flex-column flex-grow-1">
                        <!-- PANE 1: PENGAWASAN MASA BERLAKU -->
                        <div class="tab-pane show active flex-column flex-grow-1" id="m6-tab-expiry-pane" role="tabpanel" style="display: flex;">
                            <div class="d-flex flex-wrap gap-1.5 mb-3">
                                <button type="button" class="btn btn-dark btn-sm py-1 px-2.5 m6-expiry-filter active" data-triage="ALL" style="font-size: 0.78rem;">Semua ({{ $triageDocs->count() }})</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2.5 m6-expiry-filter" data-triage="WARNING" style="font-size: 0.78rem;">H-90 ({{ $warningOnlyDocs->count() }})</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2.5 m6-expiry-filter" data-triage="EXPIRED" style="font-size: 0.78rem;">Kedaluwarsa ({{ $expiredOnlyDocs->count() }})</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2.5 m6-expiry-filter" data-triage="EARLY" style="font-size: 0.78rem;">Pantauan H-180 ({{ $earlyWatchDocs->count() }})</button>
                            </div>

                            <div class="m6-scroll-area">
                                @forelse ($triageDocs as $wDoc)
                                    @php
                                        $triageCat = $wDoc->status === 'ACTIVE' ? 'EARLY' : $wDoc->status;
                                        $accentClass = match ($triageCat) {
                                            'EXPIRED' => 'm6-accent-expired',
                                            'WARNING' => 'm6-accent-warning',
                                            default => 'm6-accent-early',
                                        };
                                        $daysLeft = $wDoc->end_date ? $todayDate->diffInDays($wDoc->end_date->copy()->startOfDay(), false) : null;
                                        $countdownBadge = match (true) {
                                            $daysLeft === null => ['bg-light text-secondary border', 'Akhir Belum Diset'],
                                            $daysLeft < 0 => ['bg-danger text-white', 'Lewat ' . abs($daysLeft) . ' Hari'],
                                            $daysLeft <= 30 => ['bg-danger-subtle text-danger border border-danger-subtle', 'Sisa ' . $daysLeft . ' Hari'],
                                            $daysLeft <= 90 => ['bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'Sisa ' . $daysLeft . ' Hari'],
                                            default => ['bg-info-subtle text-info-emphasis border border-info-subtle', 'Sisa ' . $daysLeft . ' Hari'],
                                        };
                                        $latestEvCard = $wDoc->evaluations->first();
                                        $isTerminatedDecision = $latestEvCard && str_contains((string) $latestEvCard->recommendation, 'Penghentian');
                                        $lastReminderAudit = $wDoc->auditTrails->firstWhere('event', 'SEND_REMINDER');
                                        $actSummaryCard = $getActivitySummary($wDoc);
                                        $partnerModel = $wDoc->partner;
                                        $reminderData = [
                                            'id' => $wDoc->id,
                                            'doc_id' => $wDoc->doc_id,
                                            'partner' => $wDoc->partner_name,
                                            'partner_id' => $partnerModel->id ?? null,
                                            'end_date' => $wDoc->end_date ? $wDoc->end_date->translatedFormat('d M Y') : '-',
                                            'pic_name' => $partnerModel->pic_name ?? ($wDoc->pic_second_party ?: '-'),
                                            'pic_email' => trim((string) ($partnerModel->email ?? '')),
                                            'pic_wa' => trim((string) ($partnerModel->pic_contact ?? '')),
                                            'office_phone' => trim((string) ($partnerModel->phone ?? '')),
                                        ];
                                    @endphp
                                    <div class="m6-triage-card {{ $accentClass }} {{ $isTerminatedDecision ? 'opacity-75' : '' }} p-3 mb-2.5" data-triage="{{ $triageCat }}">
                                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                            <div class="m6-triage-title">
                                                {{ $wDoc->partner_name }}
                                                <span class="badge bg-light text-dark border ms-1 align-middle m6-chip">{{ $wDoc->doc_type }}</span>
                                                @if ($isTerminatedDecision)
                                                    <span class="badge bg-dark text-white ms-1 align-middle m6-chip">Tidak Diperpanjang</span>
                                                @endif
                                            </div>
                                            <span class="badge {{ $countdownBadge[0] }} m6-chip text-nowrap">{{ $countdownBadge[1] }}</span>
                                        </div>
                                        <div class="m6-triage-meta">
                                            <strong>No. UNIPAR:</strong> <span class="font-monospace">{{ $wDoc->doc_number ?: $wDoc->doc_id }}</span>
                                            &bull; <strong>Berakhir:</strong> {{ $wDoc->end_date ? $wDoc->end_date->translatedFormat('d M Y') : 'Belum Ditetapkan' }}
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-1.5 mt-2">
                                            <span class="badge bg-light text-dark border m6-chip">
                                                Realisasi Menu 05: {{ $actSummaryCard['effective_count'] }} Kegiatan
                                                @if ($actSummaryCard['child_act_count'] > 0 && $actSummaryCard['direct_count'] === 0)
                                                    (via Turunan MoA/IA)
                                                @endif
                                            </span>
                                            @if ($latestEvCard)
                                                <span class="badge {{ $latestEvCard->grade_badge_class }} m6-chip">
                                                    Evaluasi: {{ number_format($latestEvCard->average_score, 2) }}/5 ({{ $latestEvCard->grade_label }})
                                                </span>
                                            @else
                                                <span class="badge bg-white text-secondary border m6-chip">Belum Dievaluasi</span>
                                            @endif
                                            @if ($lastReminderAudit)
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle m6-chip">
                                                    <i class="bi bi-bell-fill me-1"></i>Diingatkan: {{ $lastReminderAudit->created_at?->format('d M Y') }}
                                                </span>
                                            @endif
                                        </div>
                                        @php
                                            $canRenewWDocM6 = in_array($activeRole, ['MASTER', 'ADMIN'], true)
                                                || ($activeRole === 'UNIT' && (!auth()->check() || $wDoc->belongsToUnitUser(auth()->user())));
                                        @endphp
                                        <div class="mt-2.5 d-flex flex-wrap gap-2">
                                            @if ($canManageMenu6)
                                                <button type="button" class="btn btn-primary btn-sm m6-btn-action" onclick="selectDocForEvaluation('{{ $wDoc->id }}')">
                                                    <i class="bi bi-clipboard2-pulse me-1"></i>Evaluasi
                                                </button>
                                                @if (!$isTerminatedDecision && $canRenewWDocM6)
                                                    <a href="{{ route('simkerma.index', ['menu' => 4, 'open_modal' => $wDoc->doc_id, 'intent' => 'renew', 'doc' => $wDoc->doc_id]) }}" class="btn btn-outline-dark btn-sm m6-btn-action">
                                                        <i class="bi bi-arrow-repeat me-1"></i>Ajukan Adendum
                                                    </a>
                                                @elseif ($isTerminatedDecision)
                                                    <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $wDoc->doc_id]) }}" class="btn btn-outline-secondary btn-sm m6-btn-action">
                                                        <i class="bi bi-file-text me-1"></i>Lihat Arsip
                                                    </a>
                                                @endif
                                                <button type="button" class="btn btn-outline-secondary btn-sm m6-btn-action" data-reminder='@json($reminderData)' onclick="openReminderModal(this)">
                                                    <i class="bi bi-envelope-exclamation me-1"></i>Kirim Pengingat
                                                </button>
                                            @else
                                                <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $wDoc->doc_id]) }}" class="btn btn-outline-primary btn-sm m6-btn-action">
                                                    <i class="bi bi-eye me-1"></i>Detail Naskah
                                                </a>
                                                @if (!$isTerminatedDecision && $canRenewWDocM6)
                                                    <a href="{{ route('simkerma.index', ['menu' => 4, 'open_modal' => $wDoc->doc_id, 'intent' => 'renew', 'doc' => $wDoc->doc_id]) }}" class="btn btn-outline-dark btn-sm m6-btn-action">
                                                        <i class="bi bi-arrow-repeat me-1"></i>Ajukan Perpanjangan
                                                    </a>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <div class="alert alert-success border mb-0" style="font-size: 0.84rem;">
                                        <i class="bi bi-check-circle me-1"></i> Seluruh naskah berada di zona aman (&gt; 180 hari sebelum kedaluwarsa).
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        <!-- PANE 2: KERJA SAMA AKTIF TANPA REALISASI -->
                        <div class="tab-pane flex-column flex-grow-1" id="m6-tab-noact-pane" role="tabpanel">
                            @if ($noActivityDocs->isNotEmpty())
                                <div class="input-group input-group-sm mb-2.5">
                                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                    <input type="text" id="searchNoActivityInput" class="form-control border-start-0" placeholder="Cari mitra atau unit dari {{ $noActivityDocs->count() }} naskah 0 kegiatan...">
                                </div>
                                <div class="m6-scroll-area border rounded">
                                    <ul class="list-group list-group-flush" id="noActivityList">
                                        @foreach ($noActivityDocs as $nad)
                                            <li class="list-group-item p-3 no-act-item">
                                                <div class="d-flex justify-content-between align-items-start gap-2">
                                                    <div>
                                                        <strong class="text-dark" style="font-size: 0.9rem;">{{ $nad->partner_name }}</strong>
                                                        <span class="badge bg-light text-dark border ms-1 m6-chip">{{ $nad->doc_type }}</span>
                                                        <div class="m6-triage-meta mt-0.5">
                                                            {{ $nad->unit }} &bull; Berakhir: {{ $nad->end_date ? $nad->end_date->format('d M Y') : ($nad->validity ?: '-') }}
                                                        </div>
                                                    </div>
                                                    <div class="d-flex gap-1.5 flex-shrink-0">
                                                        <a href="{{ route('simkerma.index', ['menu' => 5, 'create_for' => $nad->doc_id]) }}" class="btn btn-outline-primary btn-sm m6-btn-action">
                                                            + Catat Realisasi
                                                        </a>
                                                        @if ($canManageMenu6)
                                                            <button type="button" class="btn btn-light border btn-sm py-1 px-2" style="font-size: 0.8rem;" onclick="selectDocForEvaluation('{{ $nad->id }}')" title="Evaluasi naskah ini">
                                                                <i class="bi bi-clipboard2-pulse"></i>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @else
                                <div class="alert alert-success border mb-0" style="font-size: 0.84rem;">
                                    <i class="bi bi-check2-all me-1"></i> Seluruh dokumen kerja sama aktif (langsung maupun lewat MoA/IA turunannya) telah memiliki catatan realisasi kegiatan.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- KOLOM KANAN: FORMULIR EVALUASI SKALA LIKERT 5 POIN + KEPUASAN MITRA + AUTO-PERFORMANCE FACT CARD -->
            <div class="col-lg-6">
                <div class="card card-wireframe h-100 shadow-sm border m6-panel-card" id="evalFormCard">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="card-title mb-0 fw-bold text-uppercase">Evaluasi Kinerja &amp; Rekomendasi (Likert 1–5)</h6>
                            <span class="m6-panel-subtitle">Penilaian Berbasis Bukti Pelaksanaan, Kepuasan Mitra &amp; Siklus SPMI</span>
                        </div>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle m6-chip"><i class="bi bi-stars me-1"></i>MONEV TERPADU</span>
                    </div>
                    <div class="card-body m6-form-wrap">
                        @if ($canManageMenu6)
                            <form action="{{ route('simkerma.store-evaluation') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <div class="row g-2.5 mb-3">
                                    <div class="col-sm-8">
                                        <label class="form-label fw-bold">Pilih Dokumen yang Dievaluasi: <span class="text-danger">*</span></label>
                                        <select name="document_id" id="evalDocSelect" class="form-select form-select-sm" onchange="onEvalDocChange(this)" required>
                                            <option value="" disabled selected>-- Pilih Dokumen Kemitraan UNIPAR --</option>
                                            @if ($evalPriorityDocs->isNotEmpty())
                                                <optgroup label="Prioritas Evaluasi (Warning / Kedaluwarsa / 0 Kegiatan)">
                                                    @foreach ($evalPriorityDocs as $doc)
                                                        @php $pData = $buildEvalPayload($doc); @endphp
                                                        <option value="{{ $doc->id }}" data-doc-id="{{ $doc->doc_id }}" data-eval='@json($pData)'>
                                                            [{{ $doc->doc_id }}] {{ $doc->partner_name }} ({{ $doc->doc_type }} &bull; {{ $pData['status_label'] }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                            @if ($evalOtherDocs->isNotEmpty())
                                                <optgroup label="Kerja Sama Aktif Lainnya">
                                                    @foreach ($evalOtherDocs as $doc)
                                                        @php $pData = $buildEvalPayload($doc); @endphp
                                                        <option value="{{ $doc->id }}" data-doc-id="{{ $doc->doc_id }}" data-eval='@json($pData)'>
                                                            [{{ $doc->doc_id }}] {{ $doc->partner_name }} ({{ $doc->doc_type }} &bull; {{ $pData['status_label'] }})
                                                        </option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        </select>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold">Periode Evaluasi:</label>
                                        <select name="evaluation_period" class="form-select form-select-sm">
                                            @foreach ($periodOptions as $perOpt)
                                                <option value="{{ $perOpt }}">{{ $perOpt }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <!-- AUTO-PERFORMANCE FACT CARD -->
                                <div id="evalFactCard" class="d-none mb-3 p-3 rounded border bg-light" style="font-size: 0.8rem;">
                                    <div class="d-flex justify-content-between align-items-center mb-1.5 gap-2">
                                        <strong class="text-primary" id="evalFactTitle" style="font-size: 0.86rem;"></strong>
                                        <span class="badge bg-white text-dark border m6-chip" id="evalFactEnd"></span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 text-secondary mb-1.5">
                                        <span id="evalFactActs"></span>
                                        <span>&bull;</span>
                                        <span id="evalFactChild"></span>
                                        <span>&bull;</span>
                                        <span id="evalFactPrev"></span>
                                    </div>
                                    <div class="text-dark fw-medium bg-white border rounded px-2.5 py-1.5 mt-1" id="evalFactHint" style="font-size: 0.78rem; line-height: 1.4;"></div>
                                </div>

                                <!-- 3 DIMENSI SKALA LIKERT 1-5 (TANPA BIAS DEFAULT) -->
                                <div class="m6-section-box mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2.5 flex-wrap gap-2">
                                        <span class="fw-bold text-dark" style="font-size: 0.84rem;">Instrumen Penilaian Internal (Skala Likert 1–5):</span>
                                        <span id="likertAvgBadge" class="badge bg-secondary text-white m6-chip">Belum Lengkap</span>
                                    </div>

                                    <div class="row g-2.5">
                                        <div class="col-12">
                                            <label class="form-label fw-semibold">1. Ketercapaian Kegiatan &amp; Target Lapangan <span class="text-danger">*</span></label>
                                            <select name="score_realization" id="scoreRealization" class="form-select form-select-sm likert-select" onchange="recalcLikertAvg()" required>
                                                <option value="" disabled selected>-- Pilih Skor Ketercapaian (1–5) --</option>
                                                <option value="5">5 - Sangat Baik (&gt; 90% Target Tercapai)</option>
                                                <option value="4">4 - Baik (70% - 90% Target Tercapai)</option>
                                                <option value="3">3 - Cukup (50% - 69% Target Tercapai)</option>
                                                <option value="2">2 - Kurang (&lt; 50% Target Tercapai)</option>
                                                <option value="1">1 - Sangat Kurang (0% / Belum Ada Realisasi)</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-semibold">2. Dampak Tridharma &amp; IKU 6 <span class="text-danger">*</span></label>
                                            <select name="score_benefit" id="scoreBenefit" class="form-select form-select-sm likert-select" onchange="recalcLikertAvg()" required>
                                                <option value="" disabled selected>-- Pilih Skor Manfaat --</option>
                                                <option value="5">5 - Sangat Berdampak</option>
                                                <option value="4">4 - Berdampak Baik</option>
                                                <option value="3">3 - Cukup Berdampak</option>
                                                <option value="2">2 - Kurang Berdampak</option>
                                                <option value="1">1 - Tidak Berdampak</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-semibold">3. Komitmen &amp; Komunikasi Mitra <span class="text-danger">*</span></label>
                                            <select name="score_partner" id="scorePartner" class="form-select form-select-sm likert-select" onchange="recalcLikertAvg()" required>
                                                <option value="" disabled selected>-- Pilih Skor Komitmen --</option>
                                                <option value="5">5 - Sangat Responsif</option>
                                                <option value="4">4 - Responsif / Kooperatif</option>
                                                <option value="3">3 - Cukup Kooperatif</option>
                                                <option value="2">2 - Kurang Responsif</option>
                                                <option value="1">1 - Tidak Aktif / Sulit Dihubungi</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <!-- SURVEI KEPUASAN MITRA & BUKTI FISIK MONEV (STANDAR AKREDITASI / SPMI) -->
                                <div class="border rounded p-3 bg-white mb-3">
                                    <div class="fw-bold text-dark mb-2" style="font-size: 0.83rem;">
                                        <i class="bi bi-chat-square-heart text-primary me-1"></i>Umpan Balik Kepuasan Mitra &amp; Bukti Monev <span class="text-muted fw-normal">(Opsional)</span>
                                    </div>
                                    <div class="row g-2.5">
                                        <div class="col-sm-5">
                                            <label class="form-label fw-semibold" style="font-size: 0.79rem;">Skor Survei Kepuasan Mitra:</label>
                                            <select name="partner_satisfaction_score" class="form-select form-select-sm">
                                                <option value="">-- Belum Ada Survei --</option>
                                                <option value="5">5 - Sangat Puas</option>
                                                <option value="4">4 - Puas</option>
                                                <option value="3">3 - Cukup Puas</option>
                                                <option value="2">2 - Kurang Puas</option>
                                                <option value="1">1 - Tidak Puas</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-7">
                                            <label class="form-label fw-semibold" style="font-size: 0.79rem;">Unggah Bukti Kuesioner / Berita Acara (PDF/JPG/PNG):</label>
                                            <input type="file" name="evidence_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                        </div>
                                        <div class="col-12">
                                            <input type="text" name="partner_feedback_notes" class="form-control form-control-sm" placeholder="Ringkasan masukan/testimoni dari pihak mitra terhadap pelayanan &amp; pelaksanaan...">
                                        </div>
                                    </div>
                                </div>

                                <div class="row g-2.5 mb-3">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold">Catatan Kendala Lapangan:</label>
                                        <textarea name="constraints_notes" class="form-control form-control-sm" rows="2" placeholder="Kendala komunikasi, biaya, jadwal, atau PIC..."></textarea>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold">Rencana Tindak Lanjut:</label>
                                        <textarea name="follow_up_plan" class="form-control form-control-sm" rows="2" placeholder="Langkah korektif atau jadwal rapat tindak lanjut..."></textarea>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Keputusan Rekomendasi Biro Kerja Sama: <span class="text-danger">*</span></label>
                                    <div class="row g-2 pt-0.5">
                                        @foreach (\App\Models\DocumentEvaluation::RECOMMENDATIONS as $rIdx => $recOpt)
                                            <div class="col-sm-6 d-flex">
                                                <label class="m6-rec-option p-2.5 d-flex align-items-center gap-2 w-100 h-100">
                                                    <input class="form-check-input mt-0 flex-shrink-0" type="radio" name="recommendation" value="{{ $recOpt }}" {{ $rIdx === 0 ? 'required' : '' }}>
                                                    <span class="fw-semibold text-dark">{{ $recOpt }}</span>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 fw-bold py-2.5" style="font-size: 0.86rem;">
                                    <i class="bi bi-save me-1"></i> Simpan Evaluasi Kinerja (Skala Likert)
                                </button>
                            </form>
                        @else
                            <div class="alert alert-info border mb-0" style="font-size: 0.84rem;">
                                <div class="d-flex align-items-start gap-2">
                                    <i class="bi bi-shield-lock-fill fs-5 text-primary mt-0.5"></i>
                                    <div>
                                        <strong class="d-block mb-1">Mode Tinjauan Khusus Unit Pengusul</strong>
                                        Penilaian rapor Skala Likert &amp; keputusan rekomendasi keberlanjutan kerja sama dicatat oleh <strong>Biro Kerja Sama / Admin</strong>, <strong>Tim Legal</strong>, atau <strong>Pimpinan Rektorat</strong> untuk menjaga objektivitas audit mutu internal (SPMI).
                                        <div class="mt-2">
                                            Silakan lengkapi catatan agenda kegiatan di <strong>Menu 05 (Pemantauan Kegiatan)</strong> atau ajukan perpanjangan dokumen melalui <strong>Menu 04</strong>, serta pantau hasil evaluasi Anda pada tabel riwayat di bawah ini.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL RIWAYAT EVALUASI LENGKAP & TOMBOL TINDAK LANJUT 1-KLIK -->
        <div class="card card-wireframe shadow-sm border mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div>
                    <h6 class="mb-0 fw-bold text-uppercase"><i class="bi bi-journal-check text-primary me-1"></i> Riwayat Evaluasi Kinerja &amp; Tindak Lanjut</h6>
                    <small class="text-muted">Dokumentasi resmi hasil evaluasi berkala untuk Audit Mutu Internal (AMI) &amp; Keputusan Rektorat</small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 m6-no-print">
                    <div class="input-group input-group-sm" style="max-width: 240px;">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="evalHistorySearch" class="form-control border-start-0" placeholder="Cari mitra, skor, periode...">
                    </div>
                    <button type="button" class="btn btn-success btn-sm fw-semibold py-1 px-2.5 text-white" onclick="exportEvaluationsToXlsx()" title="Unduh Rekap Monev (.xlsx Terformat)">
                        <i class="bi bi-file-earmark-excel-fill me-1"></i>Excel (.xlsx)
                    </button>
                    <a href="{{ route('simkerma.export-evaluations') }}" class="btn btn-outline-dark btn-sm fw-semibold py-1 px-2.5" title="Unduh Data Mentah CSV">
                        <i class="bi bi-filetype-csv me-1"></i>CSV
                    </a>
                    <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold py-1 px-2.5" onclick="window.print()" title="Cetak Rekap Monev">
                        <i class="bi bi-printer me-1"></i>Cetak Rekap
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small" id="evalHistoryTable">
                    <thead class="bg-light">
                        <tr>
                            <th>Dokumen, Mitra &amp; Periode</th>
                            <th>Skor Likert &amp; Kepuasan Mitra</th>
                            <th>Kendala &amp; Rencana Tindak Lanjut</th>
                            <th>Rekomendasi &amp; Penilai</th>
                            <th class="text-center m6-no-print">Aksi Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($allEvaluations as $ev)
                            @php
                                $evDoc = $ev->document;
                                $recMeta = $ev->recommendation_meta;
                                $psMeta = $ev->partner_satisfaction_meta;
                                $editPayload = [
                                    'id' => $ev->id,
                                    'doc_label' => ($evDoc->doc_id ?? '#' . $ev->document_id) . ' • ' . ($evDoc->partner_name ?? '-'),
                                    'evaluation_period' => $ev->evaluation_period ?: $periodOptions[0],
                                    'score_realization' => $ev->score_realization,
                                    'score_benefit' => $ev->score_benefit,
                                    'score_partner' => $ev->score_partner,
                                    'partner_satisfaction_score' => $ev->partner_satisfaction_score ?? '',
                                    'partner_feedback_notes' => $ev->partner_feedback_notes ?? '',
                                    'constraints_notes' => $ev->constraints_notes ?? '',
                                    'follow_up_plan' => $ev->follow_up_plan ?? '',
                                    'recommendation' => $ev->recommendation,
                                ];
                                $evExportRow = [
                                    'doc_id' => $evDoc->doc_id ?? ('#' . $ev->document_id),
                                    'doc_number' => $evDoc->doc_number ?: '-',
                                    'doc_type' => $evDoc->doc_type ?? '-',
                                    'partner' => $evDoc->partner_name ?? '-',
                                    'period' => $ev->evaluation_period ?: '-',
                                    'score_realization' => $ev->score_realization,
                                    'score_benefit' => $ev->score_benefit,
                                    'score_partner' => $ev->score_partner,
                                    'average_score' => $ev->average_score ?? round(($ev->score_realization + $ev->score_benefit + $ev->score_partner) / 3, 2),
                                    'grade' => $ev->score_grade ?? '-',
                                    'partner_satisfaction' => $ev->partner_satisfaction_score ?: '-',
                                    'constraints' => $ev->constraints_notes ?: '-',
                                    'follow_up' => $ev->follow_up_plan ?: '-',
                                    'recommendation' => $ev->recommendation ?: '-',
                                    'evaluator' => $ev->evaluator_name ?: '-',
                                    'evaluated_at' => $ev->created_at ? $ev->created_at->format('Y-m-d') : '-',
                                ];
                            @endphp
                            <tr class="eval-history-row" data-export='@json($evExportRow)'>
                                <td>
                                    @if ($evDoc)
                                        <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $evDoc->doc_id]) }}" class="fw-bold text-dark text-decoration-none">
                                            {{ $evDoc->partner_name }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $evDoc->doc_type }} &bull; <span class="font-monospace">{{ $evDoc->doc_number ?: $evDoc->doc_id }}</span>
                                        </div>
                                    @else
                                        <span class="text-muted">Dokumen #{{ $ev->document_id }}</span>
                                    @endif
                                    @if ($ev->evaluation_period)
                                        <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.68rem;">{{ $ev->evaluation_period }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $ev->grade_badge_class }} py-1 px-2 fw-bold">
                                        {{ number_format($ev->average_score, 2) }} / 5.00 &bull; {{ $ev->grade_label }}
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                        Realisasi: {{ $ev->score_realization }} &bull; Manfaat: {{ $ev->score_benefit }} &bull; Mitra: {{ $ev->score_partner }}
                                    </div>
                                    <div class="mt-1">
                                        <span class="badge {{ $psMeta['badge_class'] }}" style="font-size: 0.68rem;">
                                            <i class="bi bi-chat-heart me-1"></i>Survei Mitra: {{ $psMeta['label'] }}
                                        </span>
                                    </div>
                                </td>
                                <td style="max-width: 280px;">
                                    <div style="font-size: 0.74rem;"><strong>Kendala:</strong> {{ $ev->constraints_notes ?: 'Tidak ada kendala berarti' }}</div>
                                    @if ($ev->follow_up_plan)
                                        <div class="text-primary mt-0.5" style="font-size: 0.74rem;"><strong>Tindak Lanjut:</strong> {{ $ev->follow_up_plan }}</div>
                                    @endif
                                    @if ($ev->partner_feedback_notes)
                                        <div class="text-secondary mt-0.5" style="font-size: 0.72rem;"><strong>Masukan Mitra:</strong> {{ $ev->partner_feedback_notes }}</div>
                                    @endif
                                    @if ($ev->hasValidEvidenceFile())
                                        <div class="mt-1 m6-no-print">
                                            <a href="{{ asset($ev->evidence_file) }}" target="_blank" class="badge bg-info-subtle text-info-emphasis border border-info-subtle text-decoration-none">
                                                <i class="bi bi-paperclip me-1"></i>Lihat Bukti Monev
                                            </a>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $recMeta['badge_class'] }} py-1 px-2">
                                        <i class="bi {{ $recMeta['icon'] }} me-1"></i>{{ $ev->recommendation }}
                                    </span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                        {{ $ev->evaluator_name }} ({{ \App\Services\FSMWorkflowEngineService::getRoleLabel($ev->evaluator_role) }}) &bull; {{ $ev->created_at?->format('d M Y H:i') }}
                                    </div>
                                </td>
                                <td class="text-center text-nowrap m6-no-print">
                                    @if ($evDoc)
                                        @php
                                            $canRenewEvDocM6 = in_array($activeRole, ['MASTER', 'ADMIN'], true)
                                                || ($activeRole === 'UNIT' && (!auth()->check() || $evDoc->belongsToUnitUser(auth()->user())));
                                        @endphp
                                        @if ($recMeta['action'] === 'renew' && in_array($evDoc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true) && $canRenewEvDocM6)
                                            <a href="{{ route('simkerma.index', ['menu' => 4, 'open_modal' => $evDoc->doc_id, 'intent' => 'renew', 'doc' => $evDoc->doc_id]) }}" class="btn btn-dark btn-sm py-0.5 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                <i class="bi bi-arrow-repeat me-1"></i>Adendum
                                            </a>
                                        @elseif ($recMeta['action'] === 'activity')
                                            <a href="{{ route('simkerma.index', ['menu' => 5, 'create_for' => $evDoc->doc_id]) }}" class="btn btn-primary btn-sm py-0.5 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                <i class="bi bi-plus-lg me-1"></i>Catat Kegiatan
                                            </a>
                                        @else
                                            <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $evDoc->doc_id]) }}" class="btn btn-outline-primary btn-sm py-0.5 px-2" style="font-size: 0.72rem;">
                                                Detail Naskah
                                            </a>
                                        @endif
                                    @endif
                                    @if ($canManageMenu6)
                                        <button type="button" class="btn btn-outline-secondary btn-sm py-0.5 px-1.5" style="font-size: 0.72rem;" data-eval-edit='@json($editPayload)' onclick="openEditEvaluationModal(this)" title="Ubah Evaluasi">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endif
                                    @if (in_array($activeRole, ['MASTER', 'ADMIN'], true))
                                        <form method="POST" action="{{ route('simkerma.delete-evaluation') }}" class="d-inline" onsubmit="return confirm('Hapus catatan evaluasi ini?');">
                                            @csrf
                                            <input type="hidden" name="evaluation_id" value="{{ $ev->id }}">
                                            <button type="submit" class="btn btn-outline-danger btn-sm py-0.5 px-1.5" style="font-size: 0.72rem;" title="Hapus Evaluasi">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    <i class="bi bi-clipboard2-pulse fs-3 d-block mb-1"></i>
                                    Belum ada catatan evaluasi Skala Likert tersimpan. Gunakan formulir evaluasi di atas untuk mencatat hasil monitoring perdana.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL EDIT EVALUASI MONEV -->
        <div class="modal" id="modalEditEvaluation" tabindex="-1" aria-labelledby="modalEditEvalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow-lg">
                    <form action="{{ route('simkerma.update-evaluation') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="evaluation_id" id="editEvalIdInput">
                        <div class="modal-header bg-dark text-white py-3">
                            <div>
                                <h6 class="modal-title fw-bold mb-0" id="modalEditEvalLabel">Perbarui Catatan Evaluasi Kinerja</h6>
                                <div class="small text-white-50" id="editEvalDocSubtitle" style="font-size: 0.74rem;"></div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4 small">
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold">Periode Evaluasi:</label>
                                    <select name="evaluation_period" id="editEvalPeriod" class="form-select form-select-sm">
                                        @foreach ($periodOptions as $perOpt)
                                            <option value="{{ $perOpt }}">{{ $perOpt }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold">Skor Survei Kepuasan Mitra (Opsional):</label>
                                    <select name="partner_satisfaction_score" id="editEvalPartnerSatisfaction" class="form-select form-select-sm">
                                        <option value="">-- Belum Ada Survei --</option>
                                        <option value="5">5 - Sangat Puas</option>
                                        <option value="4">4 - Puas</option>
                                        <option value="3">3 - Cukup Puas</option>
                                        <option value="2">2 - Kurang Puas</option>
                                        <option value="1">1 - Tidak Puas</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">Realisasi Kegiatan (1–5):</label>
                                    <select name="score_realization" id="editEvalScoreReal" class="form-select form-select-sm" required>
                                        @foreach (\App\Models\DocumentEvaluation::LIKERT_LABELS as $k => $lbl)
                                            <option value="{{ $k }}">{{ $k }} - {{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">Dampak IKU 6 (1–5):</label>
                                    <select name="score_benefit" id="editEvalScoreBen" class="form-select form-select-sm" required>
                                        @foreach (\App\Models\DocumentEvaluation::LIKERT_LABELS as $k => $lbl)
                                            <option value="{{ $k }}">{{ $k }} - {{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label fw-semibold">Komitmen Mitra (1–5):</label>
                                    <select name="score_partner" id="editEvalScorePart" class="form-select form-select-sm" required>
                                        @foreach (\App\Models\DocumentEvaluation::LIKERT_LABELS as $k => $lbl)
                                            <option value="{{ $k }}">{{ $k }} - {{ $lbl }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold">Catatan Kendala Lapangan:</label>
                                    <textarea name="constraints_notes" id="editEvalConstraints" class="form-control form-control-sm" rows="2"></textarea>
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold">Rencana Tindak Lanjut:</label>
                                    <textarea name="follow_up_plan" id="editEvalFollowUp" class="form-control form-control-sm" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="row g-2 mb-3">
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold">Masukan / Umpan Balik Mitra:</label>
                                    <input type="text" name="partner_feedback_notes" id="editEvalPartnerFeedback" class="form-control form-control-sm">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-bold">Ganti Bukti Monev (PDF/Gambar, Opsional):</label>
                                    <input type="file" name="evidence_file" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                            </div>
                            <div>
                                <label class="form-label fw-bold">Keputusan Rekomendasi:</label>
                                <select name="recommendation" id="editEvalRecommendation" class="form-select form-select-sm" required>
                                    @foreach (\App\Models\DocumentEvaluation::RECOMMENDATIONS as $recOpt)
                                        <option value="{{ $recOpt }}">{{ $recOpt }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2 px-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                                <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Evaluasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL RESMI: CATAT & KIRIM PENGINGAT MASA BERLAKU KE UNIT / MITRA -->
        <div class="modal" id="modalSendReminder" tabindex="-1" aria-labelledby="modalSendReminderLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg">
                    <form action="{{ route('simkerma.send-reminder') }}" method="POST">
                        @csrf
                        <input type="hidden" name="document_id" id="reminderDocIdInput">
                        <div class="modal-header bg-dark text-white py-3">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-envelope-exclamation text-warning fs-5"></i>
                                <div>
                                    <h6 class="modal-title fw-bold mb-0" id="modalSendReminderLabel">Kirim Pengingat Resmi Kemitraan</h6>
                                    <div class="small text-white-50" id="reminderDocSubtitle" style="font-size: 0.74rem;"></div>
                                </div>
                            </div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body p-4 small">
                            <div class="alert alert-light border py-2 px-3 mb-3">
                                <div><strong>PIC Mitra (Master Menu 02):</strong> <span id="reminderPicName">-</span></div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mt-1.5" id="reminderDirectLinks"></div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold" for="reminderChannelSelect">Saluran Pengingat:</label>
                                <select name="reminder_channel" id="reminderChannelSelect" class="form-select form-select-sm">
                                    <option value="Notifikasi Sistem & Unit Pelaksana" data-base-label="Notifikasi Sistem & Unit Pelaksana">Notifikasi Sistem &amp; Unit Pelaksana</option>
                                    <option value="Email Resmi Mitra + Notifikasi Unit" data-base-label="Email Resmi Mitra + Notifikasi Unit">Email Resmi Mitra + Notifikasi Unit</option>
                                    <option value="WhatsApp / Kontak PIC Mitra + Notifikasi Unit" data-base-label="WhatsApp / Kontak PIC Mitra + Notifikasi Unit">WhatsApp / Kontak PIC Mitra + Notifikasi Unit</option>
                                </select>
                                <div class="form-text text-muted" id="reminderChannelHint" style="font-size: 0.72rem;"></div>
                            </div>
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-bold mb-0" for="reminderCustomMessage">Pesan Pengingat / Arahan Biro Kerja Sama:</label>
                                    <button type="button" id="btnCopyReminderMsg" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" onclick="copyReminderMessage()">
                                        <i class="bi bi-clipboard me-1"></i>Salin Pesan
                                    </button>
                                </div>
                                <textarea name="custom_message" id="reminderCustomMessage" class="form-control form-control-sm" rows="3" oninput="syncReminderExternalLinks()"></textarea>
                            </div>
                        </div>
                        <div class="modal-footer bg-light py-2 px-4">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                                <i class="bi bi-send-check me-1"></i> Catat &amp; Kirim Pengingat
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        @push('scripts')
        <script>
        var m6ActiveReminderMeta = null;

        function m6ShowModal(el) {
            if (!el || !window.bootstrap || !bootstrap.Modal) return;
            if (el.parentNode !== document.body) {
                document.body.appendChild(el);
            }
            (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
        }

        function recalcLikertAvg() {
            var v1 = document.getElementById('scoreRealization')?.value || '';
            var v2 = document.getElementById('scoreBenefit')?.value || '';
            var v3 = document.getElementById('scorePartner')?.value || '';
            var badge = document.getElementById('likertAvgBadge');
            if (!badge) return;
            if (!v1 || !v2 || !v3) {
                badge.className = 'badge bg-secondary text-white py-1 px-2';
                badge.textContent = 'Belum Lengkap';
                return;
            }
            var avgNum = (parseInt(v1, 10) + parseInt(v2, 10) + parseInt(v3, 10)) / 3;
            var avg = avgNum.toFixed(2);
            var grade = avgNum >= 4.2 ? 'Sangat Baik' : (avgNum >= 3.4 ? 'Baik' : (avgNum >= 2.6 ? 'Cukup' : (avgNum >= 1.8 ? 'Kurang' : 'Sangat Kurang')));
            var cls = avgNum >= 4.2 ? 'bg-success text-white' : (avgNum >= 3.4 ? 'bg-primary text-white' : (avgNum >= 2.6 ? 'bg-warning text-dark' : 'bg-danger text-white'));
            badge.className = 'badge py-1 px-2 ' + cls;
            badge.textContent = 'Rata-rata: ' + avg + ' / 5.00 (' + grade + ')';
        }

        function onEvalDocChange(sel) {
            var opt = sel.options[sel.selectedIndex];
            var card = document.getElementById('evalFactCard');
            if (!opt || !opt.value) {
                if (card) card.classList.add('d-none');
                return;
            }
            var raw = opt.getAttribute('data-eval');
            if (!raw || !card) return;
            var d = JSON.parse(raw);

            document.getElementById('evalFactTitle').textContent = d.type + ' • ' + d.partner + ' (' + d.status_label + ')';
            document.getElementById('evalFactEnd').textContent = d.days_left === null ? ('Berakhir: ' + d.end_date_text) : (d.days_left < 0 ? ('Lewat ' + Math.abs(d.days_left) + ' hari') : ('Sisa ' + d.days_left + ' hari'));
            document.getElementById('evalFactActs').textContent = 'Realisasi Menu 05: ' + d.total_act + ' Agenda (' + d.done_act + ' Selesai, ' + d.evidence_cnt + ' Bukti)';
            document.getElementById('evalFactChild').textContent = 'Turunan MoA/IA: ' + d.child_cnt + ' Naskah';
            document.getElementById('evalFactPrev').textContent = 'Evaluasi Terakhir: ' + d.latest_eval;
            document.getElementById('evalFactHint').textContent = 'Saran Indikator: ' + (d.hint || '-');
            card.classList.remove('d-none');
        }

        function selectDocForEvaluation(docIdOrNumeric) {
            var sel = document.getElementById('evalDocSelect');
            if (!sel) return;
            var targetOpt = Array.from(sel.options).find(o => o.value === String(docIdOrNumeric) || o.getAttribute('data-doc-id') === String(docIdOrNumeric));
            if (targetOpt) {
                sel.value = targetOpt.value;
                onEvalDocChange(sel);
            }
            var card = document.getElementById('evalFormCard');
            if (card) {
                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        function extractDialableDigits(rawPhone, forWhatsApp) {
            if (!rawPhone) return '';
            // Pisahkan nomor ekstensi (mis. "ext. 7187") agar tidak tergabung ke nomor telepon / WA.
            var mainPart = String(rawPhone).split(/\b(?:ext|eks|x)\.?\b/i)[0] || '';
            var digits = mainPart.replace(/[^0-9]/g, '');
            if (forWhatsApp && digits.startsWith('0')) {
                digits = '62' + digits.slice(1);
            }
            return digits;
        }

        function updateReminderChannelOptions(hasMail, hasWa) {
            var select = document.getElementById('reminderChannelSelect');
            var hint = document.getElementById('reminderChannelHint');
            if (!select) return;

            Array.from(select.options).forEach(function(opt) {
                var baseLabel = opt.getAttribute('data-base-label') || opt.textContent;
                if (opt.value.indexOf('Email') !== -1) {
                    opt.disabled = !hasMail;
                    opt.textContent = hasMail ? baseLabel : baseLabel + ' (Email belum tersedia)';
                } else if (opt.value.indexOf('WhatsApp') !== -1) {
                    opt.disabled = !hasWa;
                    opt.textContent = hasWa ? baseLabel : baseLabel + ' (No. WA/HP belum tersedia)';
                }
            });

            if (select.options[select.selectedIndex] && select.options[select.selectedIndex].disabled) {
                select.value = 'Notifikasi Sistem & Unit Pelaksana';
            }
            if (hint) {
                hint.textContent = (!hasMail || !hasWa)
                    ? 'Saluran tanpa kontak mitra dinonaktifkan otomatis. Anda tetap dapat mencatat & mengirim pengingat ke Unit internal.'
                    : 'Gunakan tombol pintasan di atas untuk mengirim pesan langsung ke Email / WhatsApp mitra, lalu simpan pencatatan audit.';
            }
        }

        function copyReminderMessage() {
            var ta = document.getElementById('reminderCustomMessage');
            var btn = document.getElementById('btnCopyReminderMsg');
            if (!ta) return;
            var text = ta.value || '';

            function markCopied() {
                if (!btn) return;
                btn.innerHTML = '<i class="bi bi-check2 me-1"></i>Tersalin!';
                btn.classList.remove('btn-outline-secondary');
                btn.classList.add('btn-success');
                setTimeout(function() {
                    btn.innerHTML = '<i class="bi bi-clipboard me-1"></i>Salin Pesan';
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-outline-secondary');
                }, 2000);
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(markCopied).catch(function() {
                    ta.select();
                    document.execCommand('copy');
                    markCopied();
                });
            } else {
                ta.select();
                document.execCommand('copy');
                markCopied();
            }
        }

        function syncReminderExternalLinks() {
            var linksWrap = document.getElementById('reminderDirectLinks');
            if (!linksWrap || !m6ActiveReminderMeta) return;
            var d = m6ActiveReminderMeta;
            var msgText = document.getElementById('reminderCustomMessage')?.value || '';
            linksWrap.innerHTML = '';

            var hasMail = Boolean(d.pic_email);
            var cleanWa = extractDialableDigits(d.pic_wa, true);
            var hasWa = cleanWa.length >= 9;
            var cleanOffice = extractDialableDigits(d.office_phone, false);
            var hasOfficePhone = cleanOffice.length >= 6 && String(d.office_phone || '') !== String(d.pic_wa || '');

            if (hasMail) {
                var aMail = document.createElement('a');
                aMail.href = 'mailto:' + encodeURIComponent(d.pic_email)
                    + '?subject=' + encodeURIComponent('Pengingat Kerja Sama UNIPAR - ' + d.doc_id)
                    + '&body=' + encodeURIComponent(msgText);
                aMail.className = 'btn btn-outline-primary btn-sm py-0.5 px-2';
                aMail.style.fontSize = '0.72rem';
                var mailIcon = document.createElement('i');
                mailIcon.className = 'bi bi-envelope me-1';
                aMail.appendChild(mailIcon);
                aMail.appendChild(document.createTextNode('Email: ' + d.pic_email));
                linksWrap.appendChild(aMail);
            }
            if (hasWa) {
                var aWa = document.createElement('a');
                aWa.href = 'https://wa.me/' + cleanWa + '?text=' + encodeURIComponent(msgText);
                aWa.target = '_blank';
                aWa.rel = 'noopener noreferrer';
                aWa.className = 'btn btn-outline-success btn-sm py-0.5 px-2';
                aWa.style.fontSize = '0.72rem';
                var waIcon = document.createElement('i');
                waIcon.className = 'bi bi-whatsapp me-1';
                aWa.appendChild(waIcon);
                aWa.appendChild(document.createTextNode('WhatsApp PIC: ' + d.pic_wa));
                linksWrap.appendChild(aWa);
            }
            if (hasOfficePhone) {
                var aTel = document.createElement('a');
                aTel.href = 'tel:' + cleanOffice;
                aTel.className = 'btn btn-outline-secondary btn-sm py-0.5 px-2';
                aTel.style.fontSize = '0.72rem';
                var telIcon = document.createElement('i');
                telIcon.className = 'bi bi-telephone me-1';
                aTel.appendChild(telIcon);
                aTel.appendChild(document.createTextNode('Telp. Kantor: ' + d.office_phone));
                linksWrap.appendChild(aTel);
            }

            if (!hasMail || !hasWa) {
                var missingParts = [];
                if (!hasMail) missingParts.push('Email');
                if (!hasWa) missingParts.push('No. WA/HP');
                var noteSpan = document.createElement('span');
                noteSpan.className = 'text-muted';
                noteSpan.style.fontSize = '0.72rem';
                noteSpan.textContent = missingParts.join(' & ') + ' PIC belum dilengkapi di Menu 02.';
                linksWrap.appendChild(noteSpan);

                var menu2Url = @json(route('simkerma.index', ['menu' => 2]))
                    + '&partner_q=' + encodeURIComponent(d.partner || '');
                if (d.partner_id) {
                    menu2Url += '&edit_partner=' + encodeURIComponent(d.partner_id);
                }
                var aEdit = document.createElement('a');
                aEdit.href = menu2Url;
                aEdit.className = 'btn btn-outline-warning btn-sm py-0.5 px-2 text-dark fw-semibold';
                aEdit.style.fontSize = '0.72rem';
                var editIcon = document.createElement('i');
                editIcon.className = 'bi bi-pencil-square me-1';
                aEdit.appendChild(editIcon);
                aEdit.appendChild(document.createTextNode('Lengkapi Kontak di Menu 02'));
                linksWrap.appendChild(aEdit);
            }

            updateReminderChannelOptions(hasMail, hasWa);
        }

        function openReminderModal(btn) {
            var raw = btn.getAttribute('data-reminder');
            if (!raw) return;
            var d = JSON.parse(raw);
            m6ActiveReminderMeta = d;
            document.getElementById('reminderDocIdInput').value = d.id || '';
            document.getElementById('reminderDocSubtitle').textContent = (d.doc_id || '') + ' • ' + (d.partner || '');
            document.getElementById('reminderPicName').textContent = d.pic_name || '-';
            document.getElementById('reminderCustomMessage').value = 'Yth. Unit Pengusul & Mitra ' + d.partner + ', naskah ' + d.doc_id + ' jatuh tempo pada ' + d.end_date + '. Mohon koordinasi perpanjangan/adendum atau laporan realisasi kegiatan.';
            var sel = document.getElementById('reminderChannelSelect');
            if (sel) sel.value = 'Notifikasi Sistem & Unit Pelaksana';
            syncReminderExternalLinks();
            m6ShowModal(document.getElementById('modalSendReminder'));
        }

        function openEditEvaluationModal(btn) {
            var raw = btn.getAttribute('data-eval-edit');
            if (!raw) return;
            var d = JSON.parse(raw);
            document.getElementById('editEvalIdInput').value = d.id || '';
            document.getElementById('editEvalDocSubtitle').textContent = d.doc_label || '';

            var periodSelect = document.getElementById('editEvalPeriod');
            if (periodSelect) {
                periodSelect.querySelectorAll('option[data-historical-period="1"]').forEach(function(opt) {
                    opt.remove();
                });
                var savedPeriod = (d.evaluation_period || '').trim();
                if (savedPeriod !== '') {
                    var hasOption = Array.from(periodSelect.options).some(function(opt) {
                        return opt.value === savedPeriod;
                    });
                    if (!hasOption) {
                        var histOpt = document.createElement('option');
                        histOpt.value = savedPeriod;
                        histOpt.textContent = savedPeriod + ' (Periode Tersimpan)';
                        histOpt.setAttribute('data-historical-period', '1');
                        periodSelect.insertBefore(histOpt, periodSelect.firstChild);
                    }
                    periodSelect.value = savedPeriod;
                } else if (periodSelect.options.length > 0) {
                    periodSelect.selectedIndex = 0;
                }
            }
            document.getElementById('editEvalScoreReal').value = d.score_realization || '3';
            document.getElementById('editEvalScoreBen').value = d.score_benefit || '3';
            document.getElementById('editEvalScorePart').value = d.score_partner || '3';
            document.getElementById('editEvalPartnerSatisfaction').value = d.partner_satisfaction_score || '';
            document.getElementById('editEvalPartnerFeedback').value = d.partner_feedback_notes || '';
            document.getElementById('editEvalConstraints').value = d.constraints_notes || '';
            document.getElementById('editEvalFollowUp').value = d.follow_up_plan || '';
            document.getElementById('editEvalRecommendation').value = d.recommendation || '';
            m6ShowModal(document.getElementById('modalEditEvaluation'));
        }

        document.addEventListener('DOMContentLoaded', function() {
            recalcLikertAvg();

            var expiryBtn = document.getElementById('m6-tab-expiry-btn');
            var noactBtn = document.getElementById('m6-tab-noact-btn');
            var expiryPane = document.getElementById('m6-tab-expiry-pane');
            var noactPane = document.getElementById('m6-tab-noact-pane');
            if (expiryBtn && noactBtn && expiryPane && noactPane) {
                expiryBtn.addEventListener('shown.bs.tab', function () {
                    expiryPane.style.display = 'flex';
                    noactPane.style.display = 'none';
                });
                noactBtn.addEventListener('shown.bs.tab', function () {
                    noactPane.style.display = 'flex';
                    expiryPane.style.display = 'none';
                });
            }

            document.querySelectorAll('.m6-expiry-filter').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.m6-expiry-filter').forEach(b => {
                        b.classList.remove('btn-dark', 'active');
                        b.classList.add('btn-outline-secondary');
                    });
                    this.classList.remove('btn-outline-secondary');
                    this.classList.add('btn-dark', 'active');
                    var f = this.getAttribute('data-triage');
                    document.querySelectorAll('.m6-triage-card').forEach(function(card) {
                        card.style.display = (f === 'ALL' || card.getAttribute('data-triage') === f) ? '' : 'none';
                    });
                });
            });

            var searchNoAct = document.getElementById('searchNoActivityInput');
            if (searchNoAct) {
                searchNoAct.addEventListener('input', function() {
                    var q = this.value.toLowerCase().trim();
                    document.querySelectorAll('.no-act-item').forEach(function(li) {
                        li.style.display = (!q || li.innerText.toLowerCase().includes(q)) ? '' : 'none';
                    });
                });
            }

            window.exportEvaluationsToXlsx = function() {
                const rows = Array.from(document.querySelectorAll('.eval-history-row'))
                    .filter(tr => tr.style.display !== 'none');
                if (!rows.length) {
                    alert('Belum ada data evaluasi kinerja (Monev) yang tercatat untuk diekspor.');
                    return;
                }
                const headers = [
                    'No.',
                    'Kode Dokumen',
                    'Nomor Naskah',
                    'Jenis',
                    'Instansi Mitra',
                    'Periode Evaluasi',
                    'Skor Realisasi (1-5)',
                    'Skor Manfaat (1-5)',
                    'Skor Mitra (1-5)',
                    'Rata-Rata Likert',
                    'Predikat Mutu',
                    'Kepuasan Mitra (1-5)',
                    'Kendala Pelaksanaan',
                    'Rencana Tindak Lanjut',
                    'Rekomendasi',
                    'Penilai',
                    'Tanggal Evaluasi'
                ];
                const dataRows = rows.map(function(tr, idx) {
                    let d = {};
                    try { d = JSON.parse(tr.getAttribute('data-export') || '{}'); } catch (e) {}
                    return [
                        idx + 1, d.doc_id || '-', d.doc_number || '-', d.doc_type || '-',
                        d.partner || '-', d.period || '-', d.score_realization ?? '-',
                        d.score_benefit ?? '-', d.score_partner ?? '-',
                        d.average_score !== undefined ? Number(d.average_score).toFixed(2) : '-',
                        d.grade || '-', d.partner_satisfaction ?? '-', d.constraints || '-',
                        d.follow_up || '-', d.recommendation || '-', d.evaluator || '-',
                        d.evaluated_at || '-'
                    ];
                });
                const today = new Date().toISOString().slice(0, 10);
                window.SimkermaXlsxExporter.exportWorkbook({
                    filename: `Rekap_Monev_SIMKERMA_UNIPAR_${today}.xlsx`,
                    name: 'Rekap Evaluasi Monev',
                    title: 'LAPORAN MONITORING & EVALUASI KINERJA KERJA SAMA (MONEV)',
                    subtitle: 'Sumber: Penilaian Likert & Audit Mutu Internal UNIPAR',
                    headers: headers,
                    rows: dataRows,
                    forceTextCols: [1, 2, 16]
                });
            };

            var searchEvalHist = document.getElementById('evalHistorySearch');
            if (searchEvalHist) {
                searchEvalHist.addEventListener('input', function() {
                    var q = this.value.toLowerCase().trim();
                    document.querySelectorAll('.eval-history-row').forEach(function(tr) {
                        tr.style.display = (!q || tr.innerText.toLowerCase().includes(q)) ? '' : 'none';
                    });
                });
            }

            var urlParams = new URLSearchParams(window.location.search);
            var evalTarget = urlParams.get('evaluate');
            if (evalTarget) {
                selectDocForEvaluation(evalTarget);
            }
        });
        </script>
        @endpush

    {{-- ===================================================================================== --}}
    {{-- 7. LAPORAN DAN ANALITIK (WF-07 • EXECUTIVE ANALYTICS, LKPS & IKU 6)                   --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 7)
        @include('simkerma.partials.menu7-laporan-analitik')

    {{-- ===================================================================================== --}}
    {{-- 8. PUSAT TEMPLATE NASKAH & PANDUAN SOP (WF-08)                                        --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 8)
        @include('simkerma.partials.menu8-templates-panduan')

    {{-- ===================================================================================== --}}
    {{-- 9. KONFIGURASI SISTEM, PENGGUNA & MASTER UNIT (WF-09)                                 --}}
    {{-- ===================================================================================== --}}
    @elseif ($activeMenu === 9)
        @include('simkerma.partials.menu9-konfigurasi-sistem')

    @endif

    {{-- MODAL TAMBAH MITRA BARU DARI FORM PENGAJUAN / DOKUMEN LAMPAU (TERSIMPAN KE MENU 02) --}}
    <div class="modal fade" id="quickAddPartnerModal" tabindex="-1" aria-labelledby="quickAddPartnerModalLabel" aria-hidden="true" style="z-index: 1070;">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <form id="quickAddPartnerForm" method="POST" action="{{ route('simkerma.store-partner') }}">
                    @csrf
                    <input type="hidden" name="is_ajax" value="1">
                    <div class="modal-header py-3" style="background-color: #0a2140; color: #ffffff;">
                        <div class="d-flex align-items-center gap-2">
                            <div class="p-2 bg-white rounded" style="color: #0a2140;"><i class="bi bi-building-add fs-4"></i></div>
                            <div>
                                <h6 class="modal-title fw-bold mb-0" id="quickAddPartnerModalLabel" style="color: #ffffff;">Tambah Mitra Baru ke Master Data</h6>
                                <small style="color: #dbeafe;">Mitra akan tersimpan di Master Data dan langsung terpilih di formulir ini</small>
                            </div>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body p-4 small">
                        <div id="quickAddAlert" class="alert alert-danger d-none py-2 px-3 mb-3 small"></div>

                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label fw-bold text-dark">Nama Lembaga / Instansi Mitra <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="quick_partner_name" class="form-control" placeholder="Contoh: PT Telekomunikasi Selular / Pemkot Manado" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold text-dark">Kategori Mitra <span class="text-danger">*</span></label>
                                <select name="category" id="quick_partner_category" class="form-select" required>
                                    @foreach (\App\Models\Partner::OFFICIAL_CATEGORIES as $catVal => $catLabel)
                                        <option value="{{ $catVal }}" {{ $catVal === 'DUDI / Swasta' ? 'selected' : '' }}>{{ $catLabel }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Cakupan Wilayah</label>
                                <select name="scope_coverage" id="quick_partner_scope" class="form-select">
                                    <option value="Dalam Negeri (Nasional/Lokal)" selected>Dalam Negeri (Nasional/Lokal)</option>
                                    <option value="Internasional">Internasional</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Kota / Domisili Kantor</label>
                                <input type="text" name="city" id="quick_partner_city" class="form-control" placeholder="Contoh: Kota Manado / Minahasa Utara">
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold text-dark">Alamat Lengkap Kantor</label>
                                <textarea name="address" id="quick_partner_address" class="form-control" rows="2" placeholder="Alamat kantor resmi instansi/perusahaan mitra..."></textarea>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Nama Narahubung / PIC</label>
                                <input type="text" name="pic_name" id="quick_partner_pic_name" class="form-control" placeholder="Nama staf/pejabat penghubung mitra">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Kontak / Telepon / WhatsApp PIC</label>
                                <input type="text" name="pic_contact" id="quick_partner_pic_contact" class="form-control" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer bg-light py-2 px-4 d-flex justify-content-between align-items-center">
                        <span class="text-muted small"><i class="bi bi-shield-check text-success me-1"></i>Otomatis Tersimpan ke Menu 02</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" id="btnSubmitQuickPartner" class="btn btn-primary btn-sm px-3 fw-bold">
                                <i class="bi bi-save me-1"></i> Simpan ke Master Data Mitra (Menu 02)
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
    <style>
        .hybrid-partner-combobox .partner-dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            z-index: 1060;
            background: #ffffff;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
            max-height: 280px;
            overflow-y: auto;
        }
        .hybrid-partner-combobox .partner-item {
            cursor: pointer;
            transition: background-color 0.15s ease-in-out;
            border-bottom: 1px solid #f1f3f5;
        }
        .hybrid-partner-combobox .partner-item:hover,
        .hybrid-partner-combobox .partner-item.active {
            background-color: #eef2ff !important;
            color: #1e3a8a !important;
        }
        .hybrid-partner-combobox .smart-partner-input:focus {
            box-shadow: none;
            border-color: #86b7fe;
        }
    </style>
    <script>
    (function() {
        let currentActiveCombobox = null;

        function initHybridSmartCombobox(container) {
            if (!container || container.dataset.comboboxInitialized) return;
            container.dataset.comboboxInitialized = 'true';

            if (!window.__registeredPartnerKeys) {
                window.__registeredPartnerKeys = new Set(@json($partners->pluck('name')->map(fn($n) => \App\Models\Partner::normalizeNameForMatch($n))->values()));
            }

            const input = container.querySelector('.smart-partner-input');
            const dropdown = container.querySelector('.partner-dropdown-menu');
            const clearBtn = container.querySelector('.btn-clear-partner');
            const quickAddBtn = container.querySelector('.btn-open-quick-add');
            const verifiedInfo = container.querySelector('.partner-verified-info');
            const toggleBtn = container.querySelector('.btn-toggle-manual');
            const modeBadge = container.querySelector('.partner-mode-desc');
            const form = container.closest('form');
            const categorySelect = form ? form.querySelector('[name="category"]') : null;
            const scopeSelect = form ? form.querySelector('[name="scope_coverage"]') : null;
            const iconEl = container.querySelector('.partner-input-icon');
            const isCreateMode = container.dataset.comboboxMode === 'create';

            let isManualMode = false;
            let debounceTimer = null;
            let activeIndex = -1;

            function isPtCategory() {
                if (!categorySelect) return true;
                const val = (categorySelect.value || '').toLowerCase();
                return val.includes('perguruan tinggi') && !val.includes('luar negeri');
            }

            function syncScopeWithCategory() {
                if (!categorySelect || !scopeSelect) return;
                const val = (categorySelect.value || '').toLowerCase();
                if (val.includes('luar negeri')) {
                    scopeSelect.value = 'Internasional';
                    scopeSelect.dataset.autoScope = '1';
                } else if (scopeSelect.dataset.autoScope === '1') {
                    scopeSelect.value = 'Dalam Negeri (Nasional/Lokal)';
                    delete scopeSelect.dataset.autoScope;
                }
            }

            function updateCategoryUI() {
                syncScopeWithCategory();
                if (isPtCategory()) {
                    if (iconEl) iconEl.className = 'partner-input-icon bi bi-mortarboard-fill text-primary fs-5';
                    if (!isManualMode) {
                        input.placeholder = 'Ketik nama kampus (contoh: Sam Ratulangi, ITB, Parna Raya)...';
                        if (modeBadge) modeBadge.innerHTML = '<i class="bi bi-database-check text-success me-1"></i>Direktori Resmi PDDikti (4.650+ PT)';
                        if (toggleBtn) {
                            toggleBtn.style.display = 'inline-block';
                            toggleBtn.innerHTML = '<i class="bi bi-pencil-square me-1"></i>Ketik Manual / Luar Negeri';
                        }
                    }
                } else {
                    if (iconEl) iconEl.className = 'partner-input-icon bi bi-building text-secondary fs-5';
                    if (isCreateMode) {
                        input.placeholder = 'Ketik nama resmi instansi/perusahaan mitra baru...';
                        if (modeBadge) modeBadge.innerHTML = '<i class="bi bi-shield-check text-primary me-1"></i>Pengecekan duplikat otomatis dari Master Data Mitra';
                    } else {
                        input.placeholder = 'Ketik nama mitra dari Master Data (contoh: PT Telkom, Pemkot Manado)...';
                        if (modeBadge) modeBadge.innerHTML = '<i class="bi bi-database-fill text-primary me-1"></i>Database Master Mitra UNIPAR &bull; Klik Tambah jika belum ada';
                    }
                    if (toggleBtn) toggleBtn.style.display = 'none';
                    closeDropdown();
                }
            }

            if (categorySelect) {
                categorySelect.addEventListener('change', function() {
                    isManualMode = false;
                    updateCategoryUI();
                });
            }

            function updateQuickAddBtnState(isRegistered) {
                if (!quickAddBtn) return;
                if (isRegistered) {
                    quickAddBtn.classList.remove('btn-primary');
                    quickAddBtn.classList.add('btn-outline-success');
                    quickAddBtn.innerHTML = '<i class="bi bi-patch-check-fill me-1"></i> Sudah Terdaftar';
                    quickAddBtn.title = 'Mitra ini sudah terdaftar di Master Data';
                    quickAddBtn.dataset.registeredState = '1';
                } else {
                    quickAddBtn.classList.remove('btn-outline-success');
                    quickAddBtn.classList.add('btn-primary');
                    quickAddBtn.innerHTML = '<i class="bi bi-plus-lg me-1"></i> Tambah Mitra';
                    quickAddBtn.title = 'Tambah Mitra Baru ke Master Data';
                    delete quickAddBtn.dataset.registeredState;
                }
            }

            // Quick add button handler (satu pintu, cegah tambah ulang jika sudah terdaftar)
            if (quickAddBtn) {
                quickAddBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    if (input.dataset.partnerMatched === '1' && input.dataset.partnerSource === 'DATABASE_MASTER') {
                        const existingName = input.value.trim();
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'info',
                                title: 'Mitra Sudah Terdaftar',
                                html: `Mitra <strong>${existingName.replace(/</g, '&lt;')}</strong> sudah terdaftar di Master Data.<br><small class="text-muted">Anda tidak perlu menambahkannya lagi dan dapat langsung melanjutkan pengisian dokumen.</small>`,
                                showCancelButton: true,
                                confirmButtonText: 'Lanjutkan Isi Formulir',
                                cancelButtonText: 'Ganti Mitra Lain'
                            }).then(res => {
                                if (res.dismiss === Swal.DismissReason.cancel && clearBtn) {
                                    clearBtn.click();
                                }
                            });
                        } else if (verifiedInfo) {
                            verifiedInfo.classList.remove('d-none');
                        }
                        return;
                    }

                    currentActiveCombobox = container;
                    openQuickAddModal(input.value.trim(), categorySelect ? categorySelect.value : '');
                });
            }

            function closeDropdown() {
                if (dropdown) {
                    dropdown.classList.add('d-none');
                    dropdown.innerHTML = '';
                }
                activeIndex = -1;
            }

            function openDropdown(items, queryStr) {
                if (!dropdown) return;
                const currentVal = input.value.trim();

                if (!items || items.length === 0) {
                    if (isCreateMode) {
                        if (currentVal.length < 2) {
                            closeDropdown();
                            return;
                        }
                        dropdown.innerHTML = `
                            <div class="p-2 px-3 text-center text-success small">
                                <i class="bi bi-check-circle me-1"></i>
                                "<strong>${currentVal.replace(/</g, '&lt;')}</strong>" belum terdaftar &mdash; siap disimpan sebagai mitra baru.
                            </div>
                        `;
                        dropdown.classList.remove('d-none');
                        return;
                    }

                    if (isPtCategory()) {
                        dropdown.innerHTML = `
                            <div class="p-3 text-center text-muted small">
                                <i class="bi bi-exclamation-circle text-warning fs-5 d-block mb-1"></i>
                                Nama kampus "<strong>${currentVal.replace(/</g, '&lt;')}</strong>" tidak ditemukan di direktori PDDikti.<br>
                                <div class="d-flex justify-content-center gap-2 mt-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-use-manual">
                                        <i class="bi bi-check2-circle me-1"></i>Gunakan Manual
                                    </button>
                                    <button type="button" class="btn btn-primary btn-sm btn-open-modal-empty">
                                        <i class="bi bi-plus-lg me-1"></i>Daftarkan Mitra Baru
                                    </button>
                                </div>
                            </div>
                        `;
                    } else {
                        dropdown.innerHTML = `
                            <div class="p-3 text-center text-muted small">
                                <i class="bi bi-building-dash text-secondary fs-5 d-block mb-1"></i>
                                Mitra "<strong>${currentVal.replace(/</g, '&lt;')}</strong>" belum ada di Master Data Mitra.<br>
                                <button type="button" class="btn btn-primary btn-sm mt-2 btn-open-modal-empty">
                                    <i class="bi bi-plus-lg me-1"></i>Daftarkan "${currentVal.replace(/</g, '&lt;')}" sebagai Mitra Baru
                                </button>
                            </div>
                        `;
                    }

                    const useManualBtn = dropdown.querySelector('.btn-use-manual');
                    if (useManualBtn) {
                        useManualBtn.addEventListener('click', function(e) {
                            e.preventDefault();
                            isManualMode = true;
                            closeDropdown();
                            if (verifiedInfo) {
                                verifiedInfo.innerHTML = `
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-pencil-fill text-secondary me-1"></i>Nama diinput manual (Non-Direktori)
                                    </span>
                                `;
                                verifiedInfo.classList.remove('d-none');
                            }
                            if (modeBadge) modeBadge.innerHTML = '<i class="bi bi-pencil text-warning me-1"></i>Mode Input Manual Aktif';
                            if (toggleBtn) toggleBtn.innerHTML = '<i class="bi bi-search me-1"></i>Kembali ke Pencarian PDDikti';
                        });
                    }

                    const openModalEmpty = dropdown.querySelector('.btn-open-modal-empty');
                    if (openModalEmpty) {
                        openModalEmpty.addEventListener('click', function(e) {
                            e.preventDefault();
                            currentActiveCombobox = container;
                            closeDropdown();
                            openQuickAddModal(currentVal, categorySelect ? categorySelect.value : '');
                        });
                    }

                    dropdown.classList.remove('d-none');
                    return;
                }

                let html = '<div class="list-group list-group-flush">';
                items.forEach((item, idx) => {
                    let badgeEl = '';
                    const isKnownMaster = item.is_registered || item.source === 'DATABASE_MASTER' || (window.__registeredPartnerKeys && window.__registeredPartnerKeys.has(normalizeMatchKey(item.nama)));
                    if (isKnownMaster) {
                        badgeEl = `<span class="badge bg-success text-white">Terdaftar</span>`;
                    } else {
                        badgeEl = item.kelompok === 'PTN' ? '<span class="badge bg-primary text-white">PTN</span>' : (item.kelompok === 'PTK' ? '<span class="badge bg-info text-dark">PTK</span>' : '<span class="badge bg-secondary text-white">PTS</span>');
                    }

                    html += `
                        <a href="javascript:void(0)" class="list-group-item list-group-item-action py-2 px-3 partner-item text-start text-decoration-none" data-index="${idx}" data-name="${item.nama.replace(/"/g, '&quot;')}" data-category="${(item.category || '').replace(/"/g, '&quot;')}" data-status-ver="${(item.status_verification || '').replace(/"/g, '&quot;')}" data-registered="${isKnownMaster ? '1' : '0'}" data-kode="${item.kode || ''}" data-kota="${item.kota || ''}" data-provinsi="${item.provinsi || ''}" data-kelompok="${item.kelompok || ''}" data-source="${isKnownMaster ? 'DATABASE_MASTER' : (item.source || 'PDDIKTI')}">
                            <div class="d-flex justify-content-between align-items-center mb-0.5">
                                <strong class="text-dark">${item.nama}</strong>
                                ${badgeEl}
                            </div>
                            <div class="small text-muted d-flex flex-wrap align-items-center gap-2">
                                <span><i class="bi bi-geo-alt me-0.5"></i>${item.kota ? item.kota + ', ' : ''}${item.provinsi}</span>
                                ${item.kode ? `<span class="badge bg-light text-secondary border font-monospace" style="font-size:0.65rem;">Kode: ${item.kode}</span>` : ''}
                            </div>
                        </a>
                    `;
                });
                html += '</div>';
                dropdown.innerHTML = html;
                dropdown.classList.remove('d-none');

                dropdown.querySelectorAll('.partner-item').forEach(el => {
                    el.addEventListener('click', function(e) {
                        e.preventDefault();
                        selectPartner({
                            nama: this.getAttribute('data-name'),
                            category: this.getAttribute('data-category'),
                            status_verification: this.getAttribute('data-status-ver'),
                            kode: this.getAttribute('data-kode'),
                            kota: this.getAttribute('data-kota'),
                            provinsi: this.getAttribute('data-provinsi'),
                            kelompok: this.getAttribute('data-kelompok'),
                            source: this.getAttribute('data-source')
                        });
                    });
                });
            }

            function normalizeMatchKey(str) {
                return String(str || '').toLowerCase().replace(/[.,]+/g, '').replace(/\s+/g, ' ').trim();
            }

            function syncCategorySelectValue(targetCategory) {
                if (!categorySelect || !targetCategory) return;
                const pCatLower = targetCategory.toLowerCase();
                for (let i = 0; i < categorySelect.options.length; i++) {
                    const oVal = categorySelect.options[i].value.toLowerCase();
                    if (oVal === pCatLower
                        || (pCatLower.includes('perguruan tinggi') && oVal.includes('perguruan tinggi'))
                        || (pCatLower.includes('pemerintah') && oVal.includes('pemerintah'))
                        || (pCatLower.includes('bumn') && oVal.includes('bumn'))
                        || ((pCatLower.includes('rumah sakit') || pCatLower.includes('kesehatan')) && oVal.includes('kesehatan'))
                        || (pCatLower.includes('dudi') && oVal.includes('dudi'))) {
                        categorySelect.selectedIndex = i;
                        break;
                    }
                }
            }

            function isRegisteredPartnerKey(nameStr) {
                return Boolean(window.__registeredPartnerKeys && window.__registeredPartnerKeys.has(normalizeMatchKey(nameStr)));
            }

            function selectPartner(pt) {
                const isKnownRegistered = Boolean(pt.is_registered || pt.source === 'DATABASE_MASTER' || isRegisteredPartnerKey(pt.nama));
                input.value = pt.nama;
                input.dataset.partnerMatched = '1';
                input.dataset.partnerSource = isKnownRegistered ? 'DATABASE_MASTER' : (pt.source || 'PDDIKTI');
                delete input.dataset.partnerConfirmed;
                updateQuickAddBtnState(isKnownRegistered);
                closeDropdown();
                if (clearBtn) clearBtn.classList.remove('d-none');

                if (pt.source === 'DATABASE_MASTER' && pt.category) {
                    syncCategorySelectValue(pt.category);
                }

                // Autofill city if field exists in the form
                if (form && pt.kota) {
                    const cityInput = form.querySelector('[name="city"]');
                    if (cityInput && !cityInput.value) {
                        cityInput.value = pt.kota;
                    }
                }

                if (verifiedInfo) {
                    if (pt.source === 'DATABASE_MASTER') {
                        const statusLabel = pt.status_verification || 'Belum Diverifikasi';
                        const statusBadge = statusLabel === 'Terverifikasi Sah' ? 'bg-success' : 'bg-secondary';
                        verifiedInfo.innerHTML = `
                            <div class="alert alert-success py-1 px-2 small mb-0 d-inline-flex align-items-center gap-2 border shadow-sm">
                                <i class="bi bi-patch-check-fill text-success fs-6"></i>
                                <div>
                                    <strong>${isCreateMode ? 'Sudah Terdaftar di Master Data:' : 'Terdaftar di Master Data Mitra:'}</strong>
                                    ${pt.kota ? `${pt.kota}, ` : ''}${pt.provinsi} &bull;
                                    Status: <span class="badge ${statusBadge}">${statusLabel}</span>
                                </div>
                            </div>
                        `;
                    } else {
                        verifiedInfo.innerHTML = `
                            <div class="alert alert-success py-1 px-2 small mb-0 d-inline-flex align-items-center gap-2 border shadow-sm">
                                <i class="bi bi-patch-check-fill text-success fs-6"></i>
                                <div>
                                    <strong>Terverifikasi PDDikti:</strong>
                                    ${pt.kode ? `Kode: <code class="text-dark fw-bold">${pt.kode}</code> &bull; ` : ''}
                                    ${pt.kota ? `${pt.kota}, ` : ''}${pt.provinsi} &bull;
                                    Status: <span class="badge bg-success">${pt.kelompok}</span>
                                </div>
                            </div>
                        `;
                    }
                    verifiedInfo.classList.remove('d-none');
                }
            }

            if (toggleBtn) {
                toggleBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    isManualMode = !isManualMode;
                    if (isManualMode) {
                        closeDropdown();
                        input.placeholder = 'Ketik bebas nama perguruan tinggi / lembaga...';
                        this.innerHTML = '<i class="bi bi-search me-1"></i>Kembali ke Pencarian PDDikti';
                        if (modeBadge) modeBadge.innerHTML = '<i class="bi bi-pencil text-warning me-1"></i>Mode Input Manual Aktif';
                        if (verifiedInfo) {
                            verifiedInfo.innerHTML = `
                                <span class="badge bg-light text-dark border">
                                    <i class="bi bi-pencil-fill text-secondary me-1"></i>Nama diinput manual (Non-Direktori)
                                </span>
                            `;
                            verifiedInfo.classList.remove('d-none');
                        }
                    } else {
                        updateCategoryUI();
                        if (verifiedInfo) verifiedInfo.classList.add('d-none');
                        if (input.value.trim().length >= 2) {
                            fetchPartners(input.value.trim());
                        }
                    }
                });
            }

            let lastCandidateItems = [];

            function fetchPartners(q) {
                let url = '';
                if (isPtCategory()) {
                    url = '/simkerma/api/universities?q=' + encodeURIComponent(q);
                } else {
                    const catVal = categorySelect ? categorySelect.value : '';
                    url = '/simkerma/api/partners?q=' + encodeURIComponent(q) + '&category=' + encodeURIComponent(catVal);
                }

                fetch(url)
                    .then(res => res.json())
                    .then(data => {
                        lastCandidateItems = Array.isArray(data) ? data : [];
                        openDropdown(data, q);
                    })
                    .catch(err => {
                        console.error('Err fetchPartners:', err);
                    });
            }

            input.addEventListener('input', function() {
                delete input.dataset.partnerConfirmed;
                const val = this.value.trim();
                if (val.length > 0 && isRegisteredPartnerKey(val)) {
                    input.dataset.partnerMatched = '1';
                    input.dataset.partnerSource = 'DATABASE_MASTER';
                    updateQuickAddBtnState(true);
                } else {
                    delete input.dataset.partnerMatched;
                    delete input.dataset.partnerSource;
                    updateQuickAddBtnState(false);
                }
                if (val.length > 0) {
                    if (clearBtn) clearBtn.classList.remove('d-none');
                } else {
                    if (clearBtn) clearBtn.classList.add('d-none');
                    if (verifiedInfo) verifiedInfo.classList.add('d-none');
                }

                if (isManualMode) {
                    closeDropdown();
                    return;
                }

                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => {
                    if (val.length >= 2) {
                        fetchPartners(val);
                    } else if (val.length === 0) {
                        fetchPartners('');
                    } else {
                        closeDropdown();
                    }
                }, 220);
            });

            input.addEventListener('focus', function() {
                if (!isManualMode) {
                    if (this.value.trim().length >= 2) {
                        fetchPartners(this.value.trim());
                    } else if (this.value.trim().length === 0) {
                        fetchPartners('');
                    }
                }
            });

            // Auto-resolve & anti-human-error notice saat keluar dari kolom tanpa klik dropdown
            input.addEventListener('blur', function() {
                if (isCreateMode || isManualMode) return;
                const typedVal = this.value.replace(/\s+/g, ' ').trim();
                if (typedVal.length < 2 || this.dataset.partnerMatched === '1') return;

                setTimeout(async () => {
                    if (document.activeElement === input || this.dataset.partnerMatched === '1') return;
                    const typedKey = normalizeMatchKey(typedVal);
                    try {
                        const res = await fetch('/simkerma/api/partners?q=' + encodeURIComponent(typedVal));
                        const masterMatches = await res.json();
                        const exact = Array.isArray(masterMatches)
                            ? masterMatches.find(m => normalizeMatchKey(m.nama) === typedKey)
                            : null;
                        if (exact) {
                            selectPartner(exact);
                            return;
                        }
                        if (isPtCategory()) {
                            const ptRes = await fetch('/simkerma/api/universities?q=' + encodeURIComponent(typedVal));
                            const ptMatches = await ptRes.json();
                            const exactPt = Array.isArray(ptMatches)
                                ? ptMatches.find(m => normalizeMatchKey(m.nama) === typedKey)
                                : null;
                            if (exactPt) {
                                selectPartner(exactPt);
                                return;
                            }
                        }
                        if (verifiedInfo) {
                            verifiedInfo.innerHTML = `
                                <div class="alert alert-warning py-1 px-2 small mb-0 d-inline-flex align-items-center gap-2 border">
                                    <i class="bi bi-exclamation-triangle-fill text-warning fs-6"></i>
                                    <div>
                                        Mitra belum dipilih dari daftar. Pilih mitra terdaftar atau klik <strong>Tambah Mitra</strong> agar tidak membuat entri kosong baru.
                                    </div>
                                </div>
                            `;
                            verifiedInfo.classList.remove('d-none');
                        }
                    } catch (e) {}
                }, 220);
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    input.value = '';
                    delete input.dataset.partnerMatched;
                    delete input.dataset.partnerSource;
                    delete input.dataset.partnerConfirmed;
                    updateQuickAddBtnState(false);
                    input.focus();
                    clearBtn.classList.add('d-none');
                    if (verifiedInfo) verifiedInfo.classList.add('d-none');
                    closeDropdown();
                    if (!isManualMode) {
                        fetchPartners('');
                    }
                });
            }

            document.addEventListener('click', function(e) {
                if (!container.contains(e.target)) {
                    closeDropdown();
                }
            });

            input.addEventListener('keydown', function(e) {
                if (!dropdown || dropdown.classList.contains('d-none')) return;
                const items = dropdown.querySelectorAll('.partner-item');
                if (!items || items.length === 0) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIndex = (activeIndex + 1) % items.length;
                    highlightItem(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIndex = (activeIndex - 1 + items.length) % items.length;
                    highlightItem(items);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (activeIndex >= 0 && activeIndex < items.length) {
                        items[activeIndex].click();
                    } else {
                        activeIndex = 0;
                        highlightItem(items);
                    }
                } else if (e.key === 'Escape') {
                    closeDropdown();
                }
            });

            // Cegah submit langsung tanpa sengaja bila ada mitra serupa belum dipilih
            if (form && !isCreateMode) {
                form.addEventListener('submit', async function(e) {
                    const typedVal = input.value.trim();
                    if (!typedVal || isManualMode || input.dataset.partnerMatched === '1' || input.dataset.partnerConfirmed === '1') {
                        return;
                    }
                    if (lastCandidateItems.length > 0 && typeof Swal !== 'undefined') {
                        e.preventDefault();
                        const topMatch = lastCandidateItems[0];
                        const result = await Swal.fire({
                            icon: 'warning',
                            title: 'Konfirmasi Nama Mitra',
                            html: `Anda belum memilih mitra dari daftar saran. Ditemukan mitra serupa:<br><strong>${topMatch.nama}</strong><br><small class="text-muted">Memilih dari daftar mencegah duplikat mitra kosong.</small>`,
                            showCancelButton: true,
                            showDenyButton: true,
                            confirmButtonText: `Gunakan "${topMatch.nama.slice(0, 28)}"`,
                            denyButtonText: 'Tetap Simpan Sesuai Ketikan',
                            cancelButtonText: 'Periksa Lagi'
                        });
                        if (result.isConfirmed) {
                            selectPartner(topMatch);
                            form.submit();
                        } else if (result.isDenied) {
                            input.dataset.partnerConfirmed = '1';
                            form.submit();
                        }
                    }
                });
            }

            function highlightItem(items) {
                items.forEach((item, idx) => {
                    if (idx === activeIndex) {
                        item.classList.add('active');
                        item.scrollIntoView({ block: 'nearest' });
                    } else {
                        item.classList.remove('active');
                    }
                });
            }

            // Initial UI check (juga deteksi mitra jika input sudah terisi sebelumnya)
            updateCategoryUI();
            if (!isCreateMode && input.value.trim().length > 0 && isRegisteredPartnerKey(input.value.trim())) {
                input.dataset.partnerMatched = '1';
                input.dataset.partnerSource = 'DATABASE_MASTER';
                updateQuickAddBtnState(true);
            }
        }

        // Robust Bootstrap 5.0 compatible modal helpers
        function getModalInstance(modalEl) {
            if (!modalEl) return null;
            try {
                if (window.bootstrap && bootstrap.Modal) {
                    if (typeof bootstrap.Modal.getInstance === 'function') {
                        const inst = bootstrap.Modal.getInstance(modalEl);
                        if (inst) return inst;
                    }
                    return new bootstrap.Modal(modalEl);
                }
            } catch (e) {
                console.warn('Bootstrap modal instance error:', e);
            }
            return null;
        }

        function showModalSafe(modalEl) {
            if (!modalEl) return;
            const inst = getModalInstance(modalEl);
            if (inst) {
                inst.show();
                return;
            }
            if (window.jQuery && typeof jQuery(modalEl).modal === 'function') {
                jQuery(modalEl).modal('show');
            }
        }

        function hideModalSafe(modalEl) {
            if (!modalEl) return;
            try {
                if (window.bootstrap && bootstrap.Modal) {
                    let inst = typeof bootstrap.Modal.getInstance === 'function' ? bootstrap.Modal.getInstance(modalEl) : null;
                    if (inst) {
                        inst.hide();
                    } else {
                        new bootstrap.Modal(modalEl).hide();
                    }
                }
            } catch (e) {}
            if (window.jQuery && typeof jQuery(modalEl).modal === 'function') {
                jQuery(modalEl).modal('hide');
            }
            setTimeout(() => {
                const anyOpen = document.querySelectorAll('.modal.show');
                if (anyOpen.length > 0) {
                    document.body.classList.add('modal-open');
                } else if (!modalEl.classList.contains('show')) {
                    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.removeProperty('padding-right');
                    document.body.style.removeProperty('overflow');
                }
            }, 300);
        }

        function resetAndPrepareQuickAddModal(modalEl, prefillName, prefillCategory) {
            if (!modalEl) return;
            const quickFormEl = modalEl.querySelector('#quickAddPartnerForm');
            if (quickFormEl) quickFormEl.reset();

            const nameInput = modalEl.querySelector('#quick_partner_name');
            const catSelect = modalEl.querySelector('#quick_partner_category');
            const scopeSelect = modalEl.querySelector('#quick_partner_scope');
            const alertBox = modalEl.querySelector('#quickAddAlert');
            if (alertBox) alertBox.classList.add('d-none');

            if (nameInput && prefillName) {
                nameInput.value = prefillName;
            }
            if (catSelect && prefillCategory) {
                const targetLower = prefillCategory.toLowerCase();
                for (let i = 0; i < catSelect.options.length; i++) {
                    const optVal = catSelect.options[i].value.toLowerCase();
                    const optText = catSelect.options[i].text.toLowerCase();
                    if (optVal === targetLower || optText.includes(targetLower) || targetLower.includes('pemerintah') && optVal.includes('pemerintah') || targetLower.includes('bumn') && optVal.includes('bumn') || targetLower.includes('kesehatan') && optVal.includes('kesehatan')) {
                        catSelect.selectedIndex = i;
                        break;
                    }
                }
            }
            if (catSelect && scopeSelect) {
                scopeSelect.value = catSelect.value.toLowerCase().includes('luar negeri')
                    ? 'Internasional'
                    : 'Dalam Negeri (Nasional/Lokal)';
            }
        }

        function openQuickAddModal(prefillName, prefillCategory) {
            const modalEl = document.getElementById('quickAddPartnerModal');
            if (!modalEl) return;
            resetAndPrepareQuickAddModal(modalEl, prefillName, prefillCategory);
            showModalSafe(modalEl);
        }

        // Listener saat Modal Quick Add dibuka (baik via data-bs-toggle maupun script)
        const quickModalEl = document.getElementById('quickAddPartnerModal');
        if (quickModalEl) {
            const qCat = quickModalEl.querySelector('#quick_partner_category');
            const qScope = quickModalEl.querySelector('#quick_partner_scope');
            if (qCat && qScope) {
                qCat.addEventListener('change', function() {
                    qScope.value = this.value.toLowerCase().includes('luar negeri')
                        ? 'Internasional'
                        : 'Dalam Negeri (Nasional/Lokal)';
                });
            }

            quickModalEl.addEventListener('show.bs.modal', function(e) {
                let trigger = e.relatedTarget;
                let container = null;
                if (trigger && typeof trigger.closest === 'function') {
                    container = trigger.closest('.hybrid-partner-combobox');
                }
                if (!container && currentActiveCombobox) {
                    container = currentActiveCombobox;
                }
                if (!container) {
                    container = document.querySelector('.hybrid-partner-combobox');
                }

                let pName = '';
                let pCat = '';
                if (container) {
                    currentActiveCombobox = container;
                    const input = container.querySelector('.smart-partner-input');
                    if (input && input.dataset.partnerMatched === '1' && input.dataset.partnerSource === 'DATABASE_MASTER') {
                        e.preventDefault();
                        return;
                    }
                    const form = container.closest('form');
                    const catSelect = form ? form.querySelector('[name="category"]') : null;
                    pName = input ? input.value.trim() : '';
                    pCat = catSelect ? catSelect.value : '';
                }
                resetAndPrepareQuickAddModal(quickModalEl, pName, pCat);
            });
        }

        // Fallback click hanya jika tombol berada di luar initHybridSmartCombobox
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn-open-quick-add');
            if (btn) {
                const container = btn.closest('.hybrid-partner-combobox');
                if (container && !container.dataset.comboboxInitialized) {
                    currentActiveCombobox = container;
                    const input = container.querySelector('.smart-partner-input');
                    const form = container.closest('form');
                    const catSelect = form ? form.querySelector('[name="category"]') : null;
                    openQuickAddModal(input ? input.value.trim() : '', catSelect ? catSelect.value : '');
                }
            }
        });

        // Quick add form AJAX submission
        const quickForm = document.getElementById('quickAddPartnerForm');
        if (quickForm) {
            quickForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const submitBtn = document.getElementById('btnSubmitQuickPartner');
                const alertBox = document.getElementById('quickAddAlert');
                if (alertBox) alertBox.classList.add('d-none');

                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan ke Menu 02...';
                }

                const formData = new FormData(this);

                fetch(this.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                })
                .then(async res => {
                    const data = await res.json().catch(() => null);
                    if (!res.ok) {
                        const errMsg = (data && data.message)
                            ? data.message
                            : (res.status === 419 ? 'Sesi halaman habis, silakan muat ulang halaman.' : `Gagal menyimpan (HTTP ${res.status}).`);
                        throw new Error(errMsg);
                    }
                    return data;
                })
                .then(data => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="bi bi-save me-1"></i> Simpan ke Master Data Mitra (Menu 02)';
                    }

                    if (data && data.success && data.partner) {
                        const partner = data.partner;
                        if (window.__registeredPartnerKeys && partner.name) {
                            window.__registeredPartnerKeys.add(String(partner.name).toLowerCase().replace(/[.,]+/g, '').replace(/\s+/g, ' ').trim());
                        }
                        // Close modal safely
                        const modalEl = document.getElementById('quickAddPartnerModal');
                        hideModalSafe(modalEl);

                        // Fill active combobox
                        const targetCombobox = currentActiveCombobox || document.querySelector('.hybrid-partner-combobox');
                        if (targetCombobox) {
                            const input = targetCombobox.querySelector('.smart-partner-input');
                            const verifiedInfo = targetCombobox.querySelector('.partner-verified-info');
                            const clearBtn = targetCombobox.querySelector('.btn-clear-partner');

                            if (input) {
                                input.value = partner.name;
                                input.dataset.partnerMatched = '1';
                                input.dataset.partnerSource = 'DATABASE_MASTER';
                                delete input.dataset.partnerConfirmed;
                            }
                            const quickBtn = targetCombobox.querySelector('.btn-open-quick-add');
                            if (quickBtn) {
                                quickBtn.classList.remove('btn-primary');
                                quickBtn.classList.add('btn-outline-success');
                                quickBtn.innerHTML = '<i class="bi bi-patch-check-fill me-1"></i> Sudah Terdaftar';
                                quickBtn.title = 'Mitra ini sudah terdaftar di Master Data';
                            }
                            if (clearBtn) clearBtn.classList.remove('d-none');

                            // Sync category & city back to parent form
                            const parentForm = targetCombobox.closest('form');
                            if (parentForm) {
                                const parentCat = parentForm.querySelector('[name="category"]');
                                if (parentCat && partner.category) {
                                    const pCatLower = partner.category.toLowerCase();
                                    for (let i = 0; i < parentCat.options.length; i++) {
                                        const oVal = parentCat.options[i].value.toLowerCase();
                                        if (oVal === pCatLower
                                            || (pCatLower.includes('perguruan tinggi') && oVal.includes('perguruan tinggi'))
                                            || (pCatLower.includes('pemerintah') && oVal.includes('pemerintah'))
                                            || (pCatLower.includes('bumn') && oVal.includes('bumn'))
                                            || ((pCatLower.includes('rumah sakit') || pCatLower.includes('kesehatan')) && oVal.includes('kesehatan'))
                                            || (pCatLower.includes('dudi') && oVal.includes('dudi'))) {
                                            parentCat.selectedIndex = i;
                                            break;
                                        }
                                    }
                                }
                                if (partner.city) {
                                    const cityInput = parentForm.querySelector('[name="city"]');
                                    if (cityInput && !cityInput.value) {
                                        cityInput.value = partner.city;
                                    }
                                }
                            }

                            // Update datalist if present
                            const datalist = targetCombobox.querySelector('datalist');
                            if (datalist) {
                                const opt = document.createElement('option');
                                opt.value = partner.name;
                                opt.textContent = `${partner.category} • ${partner.city || 'Kota Manado'}`;
                                datalist.prepend(opt);
                            }

                            if (verifiedInfo) {
                                const verStatusText = partner.status_verification || 'Belum Diverifikasi';
                                verifiedInfo.innerHTML = `
                                    <div class="alert alert-success py-1 px-2 small mb-0 d-inline-flex align-items-center gap-2 border shadow-sm">
                                        <i class="bi bi-patch-check-fill text-success fs-6"></i>
                                        <div>
                                            <strong>Tersimpan di Master Data Mitra:</strong>
                                            ${partner.category} &bull; ${partner.city || 'Kota Manado'} &bull; Status: ${verStatusText}
                                        </div>
                                    </div>
                                `;
                                verifiedInfo.classList.remove('d-none');
                            }
                        }

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: data.is_existing ? 'Mitra Ditemukan & Dipilih' : 'Mitra Baru Tersimpan!',
                                text: `Data mitra "${partner.name}" siap digunakan pada formulir.`,
                                timer: 2400,
                                showConfirmButton: false
                            });
                        }
                    } else {
                        if (alertBox) {
                            alertBox.innerText = (data && data.message) || 'Gagal menyimpan data mitra.';
                            alertBox.classList.remove('d-none');
                        }
                    }
                })
                .catch(err => {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="bi bi-save me-1"></i> Simpan ke Master Data Mitra (Menu 02)';
                    }
                    if (alertBox) {
                        alertBox.innerText = err.message || 'Terjadi kesalahan sistem saat menyimpan mitra ke database.';
                        alertBox.classList.remove('d-none');
                    }
                });
            });
        }

        function initAllComboboxes() {
            document.querySelectorAll('.hybrid-partner-combobox').forEach(initHybridSmartCombobox);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAllComboboxes);
        } else {
            initAllComboboxes();
        }

        // Re-check when any modal opens (e.g. createPartnerModal or editInfoModal)
        document.addEventListener('shown.bs.modal', function() {
            initAllComboboxes();
        });

        @if ($errors->any() && session('open_create_partner_modal'))
        document.addEventListener('DOMContentLoaded', function() {
            showModalSafe(document.getElementById('createPartnerModal'));
        });
        @endif
    })();
    </script>
    @endpush

@endsection
