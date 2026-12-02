            @php
                $detailOriginMenu = (int)($detailOriginMenu ?? ($activeMenu ?? 4));
                $detailMenuTitle = $detailOriginMenu === 3 ? 'Dokumen Kerja Sama' : 'Pengajuan & Persetujuan';
                $detailBackTitle = $detailOriginMenu === 3 ? 'Kembali ke Dokumen Kerja Sama' : 'Kembali ke Daftar Pengajuan';
                $docStatus = $currentDoc->status;
                // Skala tahap alur FSM sesuai mockup
                $stepRank = match($docStatus) {
                    'DRAFT' => 1,
                    'REVIEW' => 2,
                    'VERIFIED' => 3,
                    'ACTIVE', 'WARNING' => 4,
                    'EXPIRED' => 5,
                    'CANCELLED' => 0,
                    default => 1,
                };
                $availableEvents = $availEvents ?? ($currentDoc ? app(\App\Services\FSMWorkflowEngineService::class)->getAvailableEvents($currentDoc->status) : []);
                $mapStatusIndo = function (?string $st): string {
                    return match($st) {
                        'DRAFT' => 'Draf Usulan',
                        'REVIEW', 'LEGAL_REVIEW' => 'Pemeriksaan Legal',
                        'VERIFIED', 'APPROVED' => 'Siap Tanda Tangan',
                        'ACTIVE' => 'Aktif Berlaku',
                        'WARNING', 'WARNING_EXPIRY' => 'Akan Berakhir',
                        'EXPIRED' => 'Kedaluwarsa',
                        'CANCELLED' => 'Dibatalkan',
                        default => (string)$st,
                    };
                };
            @endphp

            <div class="detail-doc-shell">

                <!-- BREADCRUMBS -->
                <nav aria-label="breadcrumb" class="mb-2">
                    <ol class="breadcrumb mb-0 small" style="font-size: 0.78rem;">
                        <li class="breadcrumb-item"><a href="{{ route('simkerma.index', ['menu' => 1]) }}" class="text-decoration-none text-muted"><i class="bi bi-house me-1"></i></a></li>
                        <li class="breadcrumb-item"><a href="{{ route('simkerma.index', ['menu' => $detailOriginMenu]) }}" class="text-decoration-none text-muted">{{ $detailMenuTitle }}</a></li>
                        <li class="breadcrumb-item active text-dark fw-medium text-truncate" style="max-width: 480px;" aria-current="page" title="{{ $currentDoc->title ?: 'Detail Dokumen' }}">{{ $currentDoc->title ?: 'Detail Dokumen' }}</li>
                    </ol>
                </nav>

                <!-- HEADER BAR (TITLE & ACTION BUTTONS) -->
                <div class="d-flex justify-content-between align-items-center flex-wrap detail-page-bar">
                    <div class="d-flex align-items-center gap-2.5">
                        <a href="{{ route('simkerma.index', ['menu' => $detailOriginMenu]) }}" class="btn btn-outline-secondary btn-sm detail-back-btn shadow-2xs" title="{{ $detailBackTitle }}">
                            <i class="bi bi-arrow-left"></i>
                        </a>
                        <h5 class="mb-0 detail-page-heading">Detail Dokumen Kerja Sama</h5>
                    </div>

                    <div class="d-flex align-items-center flex-wrap gap-2">
                        @if ($detailOriginMenu === 3 && in_array($currentDoc->status, ['DRAFT', 'REVIEW', 'VERIFIED', 'WARNING', 'EXPIRED']))
                            <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'detail', 'doc' => $currentDoc->doc_id]) }}#alur-proses" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5 shadow-2xs d-flex align-items-center gap-1.5" style="font-size: 0.8rem;" title="Buka di Pengajuan & Persetujuan untuk memproses status dokumen">
                                <i class="bi bi-diagram-3"></i> Proses di Pengajuan
                            </a>
                        @endif

                        @php
                            $canDeriveChild = !in_array($currentDoc->status, ['CANCELLED', 'EXPIRED']);
                            $isParentUnverified = in_array($currentDoc->status, ['DRAFT', 'REVIEW']);
                        @endphp
                        <!-- Action Buttons Dinamis Berdasarkan Tingkat Dokumen (MoU / MoA / IA) -->
                        @if ($currentDoc->doc_type === 'MoU')
                            <!-- MoU: Dapat Menurunkan MoA (Fakultas) & IA (Prodi) -->
                            @if ($canDeriveChild)
                                <div class="dropdown">
                                    <button class="btn btn-primary btn-sm fw-semibold px-3 py-1.5 shadow-sm dropdown-toggle d-flex align-items-center gap-1.5" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem; background-color: #1e40af; border-color: #1e40af;">
                                        <i class="bi bi-plus-lg"></i> Tambah Dokumen Turunan
                                        @if ($isParentUnverified)
                                            <span class="badge bg-warning text-dark ms-1" style="font-size: 0.65rem;">Induk {{ $currentDoc->status }}</span>
                                        @endif
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 small py-1" style="min-width: 230px;">
                                        <li>
                                            <a class="dropdown-item py-2 px-3 d-flex align-items-center gap-2" href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => 'MoA / PKS']) }}">
                                                <i class="bi bi-file-earmark-text text-primary fs-6"></i>
                                                <div>
                                                    <div class="fw-bold">MoA / PKS</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">Tingkat Fakultas / Unit Kerja</div>
                                                </div>
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2 px-3 d-flex align-items-center gap-2" href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => 'IA']) }}">
                                                <i class="bi bi-file-earmark-check text-success fs-6"></i>
                                                <div>
                                                    <div class="fw-bold">IA (Implementation)</div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">Tingkat Prodi / Lab / Kegiatan</div>
                                                </div>
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            @else
                                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold px-3 py-1.5 d-flex align-items-center gap-1.5" disabled title="Dokumen induk berstatus {{ $mapStatusIndo($currentDoc->status) }}, tidak dapat membuat turunan baru">
                                    <i class="bi bi-lock"></i> Turunan Terkunci ({{ $mapStatusIndo($currentDoc->status) }})
                                </button>
                            @endif
                        @elseif ($currentDoc->doc_type === 'IA')
                            <!-- IA: Dokumen Ujung Tombak Operasional (Mencatat Realisasi IKU 6) -->
                            <button type="button" class="btn btn-success btn-sm fw-semibold px-3 py-1.5 shadow-sm d-flex align-items-center gap-1.5" style="font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#createActivityModal_{{ $currentDoc->id }}">
                                <i class="bi bi-calendar-plus"></i> Catat Pelaksanaan (IKU 6)
                            </button>
                        @else
                            <!-- MoA / PKS: Menurunkan IA (Implementation Arrangement) -->
                            @if ($canDeriveChild)
                                <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => 'IA']) }}" class="btn btn-sm fw-semibold px-3 py-1.5 shadow-sm d-flex align-items-center gap-1.5 text-white" style="font-size: 0.8rem; background-color: #0284c7; border-color: #0284c7;">
                                    <i class="bi bi-plus-lg"></i> Tambah IA (Implementation)
                                </a>
                            @else
                                <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold px-3 py-1.5 d-flex align-items-center gap-1.5" disabled title="Dokumen induk berstatus {{ $mapStatusIndo($currentDoc->status) }}, tidak dapat membuat IA baru">
                                    <i class="bi bi-lock"></i> IA Terkunci ({{ $mapStatusIndo($currentDoc->status) }})
                                </button>
                            @endif
                        @endif

                        <!-- Dropdown Opsi Lainnya (...) -->
                        <div class="dropdown">
                            <button class="btn btn-light border btn-sm px-2.5 py-1.5 shadow-2xs" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="border-color: #cbd5e1; height: 34px;" title="Opsi Lainnya">
                                <i class="bi bi-three-dots"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 small py-1">
                                <li><a class="dropdown-item py-1.5 px-3" href="{{ route('simkerma.verify', ['reg_id' => $currentDoc->reg_id]) }}" target="_blank"><i class="bi bi-box-arrow-up-right me-2 text-primary"></i> Buka Verifikasi Publik</a></li>
                                @if ($currentDoc->draft_file && file_exists(public_path($currentDoc->draft_file)))
                                    <li><a class="dropdown-item py-1.5 px-3" href="{{ asset($currentDoc->draft_file) }}" target="_blank"><i class="bi bi-file-earmark-pdf me-2 text-danger"></i> Buka Naskah Draf PDF</a></li>
                                @endif
                                @if ($currentDoc->signed_file && file_exists(public_path($currentDoc->signed_file)))
                                    <li><a class="dropdown-item py-1.5 px-3" href="{{ asset($currentDoc->signed_file) }}" target="_blank"><i class="bi bi-file-earmark-check me-2 text-success"></i> Buka Naskah Asli PDF</a></li>
                                @endif
                                @if ($currentDoc->status === 'DRAFT' || $activeRole === 'MASTER' || $activeRole === 'ADMIN')
                                    <li><hr class="dropdown-divider my-1"></li>
                                    <li>
                                        <form method="POST" action="{{ route('simkerma.delete-draft') }}" class="px-3 py-1" onsubmit="return confirm('KONFIRMASI PENGHAPUSAN DOKUMEN (Peran: {{ $activeRole }}):\n\nApakah Anda yakin ingin menghapus dokumen {{ $currentDoc->doc_id }} [Status: {{ $currentDoc->status }}] ({{ addslashes($currentDoc->partner_name) }}) secara permanen?\n\nPERHATIAN: Dokumen yang dihapus tidak dapat dipulihkan kembali.');">
                                            @csrf
                                            <input type="hidden" name="doc_id" value="{{ $currentDoc->doc_id }}">
                                            <button type="submit" class="btn btn-link p-0 text-danger text-decoration-none small text-start w-100 fw-semibold">
                                                <i class="bi bi-trash3 me-2"></i> {{ $currentDoc->status === 'DRAFT' ? 'Hapus Draf Ini' : 'Hapus Dokumen (Akses ' . $activeRole . ')' }}
                                            </button>
                                        </form>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- SUMMARY BANNER CARD -->
                <div class="card detail-card detail-summary-banner">
                    <div class="card-body">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <!-- Left Group: Icon + Title info -->
                            <div class="d-flex align-items-start align-items-md-center gap-3 flex-grow-1" style="min-width: 0;">
                                <div class="detail-doc-icon" style="background-color: {{ $currentDoc->doc_type === 'MoU' ? '#eff6ff' : ($currentDoc->doc_type === 'IA' ? '#ecfdf5' : '#f0f9ff') }}; border: 1px solid {{ $currentDoc->doc_type === 'MoU' ? '#dbeafe' : ($currentDoc->doc_type === 'IA' ? '#a7f3d0' : '#bae6fd') }};">
                                    <i class="bi {{ $currentDoc->doc_type === 'MoU' ? 'bi-file-earmark-text text-primary' : ($currentDoc->doc_type === 'IA' ? 'bi-file-earmark-check text-success' : 'bi-file-earmark-richtext text-info') }} fs-3"></i>
                                </div>
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                        <span class="badge rounded-pill text-white fw-bold px-2.5 py-0.5" style="background-color: {{ $currentDoc->doc_type === 'MoU' ? '#1e3a8a' : ($currentDoc->doc_type === 'IA' ? '#059669' : '#0284c7') }}; font-size: 0.72rem;">{{ $currentDoc->doc_type }}</span>
                                        <span class="text-muted fw-medium" style="font-size: 0.8rem;">{{ $currentDoc->doc_type === 'MoU' ? 'Memorandum of Understanding' : ($currentDoc->doc_type === 'IA' ? 'Implementation Arrangement' : 'Memorandum of Agreement') }}</span>
                                        @if ($currentDoc->is_legacy)
                                            <span class="badge rounded-pill bg-dark text-warning border border-warning px-2 py-0.5" style="font-size: 0.7rem;">
                                                <i class="bi bi-clock-history me-1"></i> Data Lampau
                                            </span>
                                        @endif
                                    </div>
                                    <h4 class="detail-doc-title" title="{{ $currentDoc->title ?: ($currentDoc->scope ?: ($currentDoc->doc_number ?: $currentDoc->doc_id)) }}">
                                        {{ $currentDoc->title ?: ($currentDoc->scope ?: ($currentDoc->doc_number ?: $currentDoc->doc_id)) }}
                                    </h4>
                                    <div class="detail-doc-parties d-flex align-items-center flex-wrap gap-1.5">
                                        <span class="fw-semibold text-primary">Universitas Parna Raya (UNIPAR)</span>
                                        <span class="text-muted">&times;</span>
                                        <span class="text-dark fw-semibold">{{ $currentDoc->partner_name }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Group: Status Badge + Reg Code + Audit Trail -->
                            <div class="d-flex flex-row flex-md-column align-items-center align-items-md-end justify-content-between gap-2 flex-shrink-0 pt-2 pt-md-0 border-top border-md-0" style="border-color: #f1f5f9 !important;">
                                <div>
                                    @if ($currentDoc->status === 'ACTIVE')
                                        <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;" title="Status Sistem: ACTIVE">
                                            <i class="bi bi-check-lg me-1"></i> Aktif Berlaku
                                        </span>
                                    @elseif ($currentDoc->status === 'DRAFT')
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;" title="Status Sistem: DRAFT">
                                            <i class="bi bi-pencil-square me-1"></i> Draf Usulan
                                        </span>
                                    @elseif ($currentDoc->status === 'REVIEW')
                                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;" title="Status Sistem: REVIEW">
                                            <i class="bi bi-clock-history me-1"></i> Pemeriksaan Legal
                                        </span>
                                    @elseif ($currentDoc->status === 'VERIFIED')
                                        <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;" title="Status Sistem: VERIFIED">
                                            <i class="bi bi-shield-check me-1"></i> Siap Tanda Tangan
                                        </span>
                                    @elseif ($currentDoc->status === 'WARNING')
                                        <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;" title="Status Sistem: WARNING">
                                            <i class="bi bi-exclamation-triangle me-1"></i> Akan Berakhir (H-90)
                                        </span>
                                    @elseif ($currentDoc->status === 'EXPIRED')
                                        <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;" title="Status Sistem: EXPIRED">
                                            <i class="bi bi-clock me-1"></i> Kedaluwarsa
                                        </span>
                                    @elseif ($currentDoc->status === 'CANCELLED')
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;" title="Status Sistem: CANCELLED">
                                            <i class="bi bi-x-circle me-1"></i> Dibatalkan
                                        </span>
                                    @else
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1.5 fw-bold" style="font-size: 0.82rem;">
                                            {{ $currentDoc->status }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-end">
                                    <div class="text-dark fw-semibold font-monospace" style="font-size: 0.78rem;">{{ $currentDoc->reg_id }}</div>
                                    <div class="text-muted mt-0.5" style="font-size: 0.74rem;">
                                        <i class="bi bi-calendar-event me-1"></i> Jejak Audit: {{ $currentDoc->auditTrails->count() }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- PARENT DOCUMENT RELATION BANNER (JIKA MERUPAKAN DOKUMEN TURUNAN MoA / IA) -->
                @if ($currentDoc->doc_type !== 'MoU' && $parentDoc)
                    <div class="alert py-2.5 px-3 rounded-3 mb-3 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 shadow-2xs" style="font-size: 0.84rem; background-color: #f0f9ff; border: 1px solid #bae6fd; color: #0c4a6e;">
                        <div class="d-flex align-items-center gap-2.5">
                            <i class="bi bi-diagram-2-fill fs-5" style="color: #0284c7;"></i>
                            <div>
                                <div class="fw-bold">Dokumen Induk (Rujukan Payung Hukum):</div>
                                <div>
                                    Naskah ini merupakan turunan operasional dari 
                                    <strong>[{{ $parentDoc->doc_type }}] {{ $parentDoc->title ?: $parentDoc->partner_name }}</strong> 
                                    (Nomor: <span class="font-monospace fw-semibold">{{ $parentDoc->doc_number ?: $parentDoc->doc_id }}</span>).
                                </div>
                            </div>
                        </div>
                        <a href="{{ route('simkerma.index', ['menu' => $detailOriginMenu, 'view' => 'detail', 'doc' => $parentDoc->doc_id]) }}" class="btn btn-sm fw-bold px-3 py-1.5 text-nowrap" style="border-color: #0284c7; color: #0c4a6e; background-color: #ffffff;">
                            <i class="bi bi-arrow-left-circle me-1"></i> Buka Naskah Induk
                        </a>
                    </div>
                @elseif ($currentDoc->doc_type !== 'MoU' && !empty($currentDoc->parent_mou) && $currentDoc->parent_mou !== '-')
                    <div class="alert alert-warning py-2.5 px-3 rounded-3 mb-3 d-flex align-items-center justify-content-between gap-2 shadow-2xs" style="font-size: 0.84rem;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-exclamation-circle text-warning-emphasis fs-5"></i>
                            <div>
                                <strong>Dokumen Induk (Rujukan):</strong> <span class="font-monospace fw-bold">{{ $currentDoc->parent_mou }}</span>
                                <span class="text-muted ms-1">(belum tertaut ke naskah induk di repositori)</span>
                            </div>
                        </div>
                    </div>
                @endif

                @php
                    $detailMainFileCount = (!empty($currentDoc->draft_file) ? 1 : 0) + (!empty($currentDoc->signed_file) ? 1 : 0) + (!empty($currentDoc->docx_path) ? 1 : 0);
                    $detailTabExtraReports = $currentDoc->activities->filter(fn($a) => !empty($a->evidence_file) && !$currentDoc->attachments->contains('file_path', $a->evidence_file));
                    $detailAllFilesCount = $detailMainFileCount + $currentDoc->attachments->count() + $detailTabExtraReports->count();
                @endphp

                <!-- NAV TABS (UNDERLINE TAB BAR MODERN & RESPONSIF) -->
                <ul class="nav nav-tabs detail-tabs" id="detailDocTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold" id="tab-info-btn" data-tab-key="info" data-bs-toggle="tab" data-bs-target="#tab-info-pane" type="button" role="tab">
                            <i class="bi bi-info-circle"></i> Informasi &amp; Alur
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-docs-btn" data-tab-key="docs" data-bs-toggle="tab" data-bs-target="#tab-docs-pane" type="button" role="tab">
                            <i class="bi bi-file-earmark-text"></i> Dokumen &amp; Lampiran <span class="badge bg-light text-dark border py-0 px-1.5">{{ $detailAllFilesCount }}</span>
                        </button>
                    </li>
                    @if ($currentDoc->doc_type !== 'IA')
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-deriv-btn" data-tab-key="deriv" data-bs-toggle="tab" data-bs-target="#tab-deriv-pane" type="button" role="tab">
                                <i class="bi bi-diagram-3"></i> Dokumen Turunan <span class="badge bg-light text-dark border py-0 px-1.5">{{ $childDocs->count() }}</span>
                            </button>
                        </li>
                    @endif
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-act-btn" data-tab-key="act" data-bs-toggle="tab" data-bs-target="#tab-act-pane" type="button" role="tab">
                            <i class="bi bi-list-task"></i> Pelaksanaan <span class="badge bg-light text-dark border py-0 px-1.5">{{ $currentDoc->activities->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-audit-btn" data-tab-key="audit" data-bs-toggle="tab" data-bs-target="#tab-audit-pane" type="button" role="tab">
                            <i class="bi bi-clock-history"></i> Riwayat &amp; Audit <span class="badge bg-light text-dark border py-0 px-1.5">{{ $currentDoc->auditTrails->count() }}</span>
                        </button>
                    </li>
                </ul>

                <!-- TAB PANES -->
                <div class="tab-content" id="detailDocTabContent">

                    <!-- TAB 1: INFORMASI & ALUR -->
                    <div class="tab-pane fade show active" id="tab-info-pane" role="tabpanel">
                        <div class="row g-3">

                            <!-- KOLOM KIRI -->
                            <div class="col-lg-7 col-xl-8">

                                <!-- KARTU 1: ALUR PROSES STATUS KERJA SAMA -->
                                @php
                                    // Lookup Jejak Audit untuk masing-masing fase alur
                                    $auditDraft = $currentDoc->auditTrails->firstWhere('event', 'CREATE_DRAFT') 
                                        ?? $currentDoc->auditTrails->sortBy('id')->first();
                                    $auditSubmit = $currentDoc->auditTrails->firstWhere('event', 'SUBMIT');
                                    $auditVerify = $currentDoc->auditTrails->firstWhere('event', 'VERIFY');
                                    $auditActive = $currentDoc->auditTrails->firstWhere('event', 'ACTIVATE');
                                    $auditWarning = $currentDoc->auditTrails->firstWhere('event', 'TRIGGER_WARNING');
                                    $auditExpire = $currentDoc->auditTrails->firstWhere('event', 'EXPIRE');

                                    // Cek apakah dokumen merupakan pengajuan lampau (legacy)
                                    $isLegacyDoc = (bool)(
                                        $currentDoc->is_legacy 
                                        || ($currentDoc->track && str_contains($currentDoc->track, 'Lampau'))
                                        || ($currentDoc->start_date && \Carbon\Carbon::parse($currentDoc->start_date)->year < \Carbon\Carbon::parse($currentDoc->created_at)->year)
                                    );

                                    $legacyBaseDate = $currentDoc->start_date 
                                        ? \Carbon\Carbon::parse($currentDoc->start_date)->format('d M Y')
                                        : ($currentDoc->date_signed 
                                            ? \Carbon\Carbon::parse($currentDoc->date_signed)->format('d M Y')
                                            : ($currentDoc->date_approved 
                                                ? \Carbon\Carbon::parse($currentDoc->date_approved)->format('d M Y') 
                                                : \Carbon\Carbon::parse($currentDoc->created_at)->format('d M Y')));

                                    // Tanggal masing-masing node alur proses (6 tahapan sejati; arsip lampau tidak menampakkan tahun seed 2026 sebelum tanggal mulai)
                                    if ($isLegacyDoc) {
                                        $hasPostStartRenew = $currentDoc->auditTrails->contains('event', 'RENEW');
                                        $startCutoff = $currentDoc->start_date ? \Carbon\Carbon::parse($currentDoc->start_date)->endOfDay() : null;
                                        $fmtLegacyDate = function ($audit) use ($hasPostStartRenew, $startCutoff): ?string {
                                            if (!$audit) return null;
                                            $dt = \Carbon\Carbon::parse($audit->created_at);
                                            if (!$hasPostStartRenew && $startCutoff && $dt->gt($startCutoff)) {
                                                return null;
                                            }
                                            return $dt->format('d M Y');
                                        };

                                        $dateNode1 = $fmtLegacyDate($auditDraft) ?: 'Arsip Lampau';

                                        $isNode2Done = in_array($docStatus, ['VERIFIED', 'ACTIVE', 'WARNING', 'EXPIRED']) || $auditVerify !== null;
                                        $isNode2Active = ($docStatus === 'REVIEW');
                                        $dateNode2 = $fmtLegacyDate($auditVerify) ?: ($isNode2Done ? 'Arsip Lampau' : ($isNode2Active ? 'Sedang Telaah' : '-'));

                                        $isNode3Done = in_array($docStatus, ['ACTIVE', 'WARNING', 'EXPIRED']) || $auditActive !== null;
                                        $isNode3Active = ($docStatus === 'VERIFIED');
                                        $dateNode3 = $fmtLegacyDate($auditActive) ?: ($isNode3Done ? 'Arsip Lampau' : ($isNode3Active ? 'Siap Diteken' : '-'));

                                        $isNode4Done = in_array($docStatus, ['WARNING', 'EXPIRED']);
                                        $isNode4Active = ($docStatus === 'ACTIVE');
                                        $dateNode4 = ($isNode4Active || $isNode4Done) ? $legacyBaseDate : '-';
                                    } else {
                                        $dateNode1 = $auditDraft ? \Carbon\Carbon::parse($auditDraft->created_at)->format('d M Y') : \Carbon\Carbon::parse($currentDoc->created_at)->format('d M Y');

                                        $isNode2Done = in_array($docStatus, ['VERIFIED', 'ACTIVE', 'WARNING', 'EXPIRED']) || $auditVerify !== null;
                                        $isNode2Active = ($docStatus === 'REVIEW');
                                        $dateNode2 = $auditVerify
                                            ? \Carbon\Carbon::parse($auditVerify->created_at)->format('d M Y')
                                            : ($isNode2Done ? ($currentDoc->date_approved ? \Carbon\Carbon::parse($currentDoc->date_approved)->format('d M Y') : 'Terverifikasi') : ($isNode2Active ? 'Sedang Telaah' : '-'));

                                        $isNode3Done = in_array($docStatus, ['ACTIVE', 'WARNING', 'EXPIRED']) || $auditActive !== null;
                                        $isNode3Active = ($docStatus === 'VERIFIED');
                                        $dateNode3 = $auditActive
                                            ? \Carbon\Carbon::parse($auditActive->created_at)->format('d M Y')
                                            : ($isNode3Done ? ($currentDoc->date_approved ? \Carbon\Carbon::parse($currentDoc->date_approved)->format('d M Y') : \Carbon\Carbon::parse($currentDoc->created_at)->format('d M Y')) : ($isNode3Active ? 'Siap Diteken' : '-'));

                                        $isNode4Done = in_array($docStatus, ['WARNING', 'EXPIRED']);
                                        $isNode4Active = ($docStatus === 'ACTIVE');
                                        $dateNode4 = ($isNode4Active || $isNode4Done)
                                            ? ($currentDoc->start_date ? \Carbon\Carbon::parse($currentDoc->start_date)->format('d M Y') : ($currentDoc->date_signed ? \Carbon\Carbon::parse($currentDoc->date_signed)->format('d M Y') : '-'))
                                            : '-';
                                    }

                                    $isNode5Active = ($docStatus === 'WARNING');
                                    $isNode5Done = ($docStatus === 'EXPIRED');
                                    $dateNode5 = ($isNode5Active || $isNode5Done)
                                        ? ($auditWarning ? \Carbon\Carbon::parse($auditWarning->created_at)->format('d M Y') : ($currentDoc->end_date ? \Carbon\Carbon::parse($currentDoc->end_date)->subDays(90)->format('d M Y') : 'H-90'))
                                        : '-';

                                    $isNode6Active = ($docStatus === 'EXPIRED');
                                    $dateNode6 = $isNode6Active
                                        ? ($auditExpire ? \Carbon\Carbon::parse($auditExpire->created_at)->format('d M Y') : ($currentDoc->end_date ? \Carbon\Carbon::parse($currentDoc->end_date)->format('d M Y') : '-'))
                                        : '-';

                                    // Lebar garis progres alur horizontal (6 tahapan sejati: 0%, 20%, 40%, 60%, 80%, 100%)
                                    $progressWidth = match($docStatus) {
                                        'DRAFT' => '0%',
                                        'REVIEW' => '20%',
                                        'VERIFIED' => '40%',
                                        'ACTIVE' => '60%',
                                        'WARNING' => '80%',
                                        'EXPIRED' => '100%',
                                        'CANCELLED' => '0%',
                                        default => '0%'
                                    };
                                    $progressColor = match($docStatus) {
                                        'EXPIRED' => '#ef4444',
                                        'WARNING' => '#f59e0b',
                                        default => '#22c55e'
                                    };

                                    // Cek otoritas aksi peran aktif untuk panduan "Tindakan Selanjutnya"
                                    $detailFsmRow = ($fullFsmMatrix ?? [])[$docStatus] ?? [];
                                    $canDetailEvent = function (string $ev) use ($activeRole, $detailFsmRow): bool {
                                        if (in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
                                            return !empty($detailFsmRow[$ev]);
                                        }
                                        return in_array($activeRole, $detailFsmRow[$ev]['roles'] ?? [], true);
                                    };

                                    $guidedCta = match($docStatus) {
                                        'DRAFT' => [
                                            'canAct' => $canDetailEvent('SUBMIT') || $canDetailEvent('CANCEL'),
                                            'btnLabel' => 'Ajukan ke Pemeriksaan',
                                            'btnIcon' => 'bi-send-fill',
                                            'btnClass' => 'btn-primary',
                                            'waitRole' => 'Unit Pengusul / Admin',
                                        ],
                                        'REVIEW' => [
                                            'canAct' => $canDetailEvent('VERIFY') || $canDetailEvent('RETURN_TO_DRAFT'),
                                            'btnLabel' => 'Proses Persetujuan / Revisi',
                                            'btnIcon' => 'bi-clipboard2-check-fill',
                                            'btnClass' => 'btn-primary',
                                            'waitRole' => 'Tim Legal / Pimpinan',
                                        ],
                                        'VERIFIED' => [
                                            'canAct' => $canDetailEvent('ACTIVATE') || $canDetailEvent('RETURN_TO_DRAFT'),
                                            'btnLabel' => 'Unggah Scan & Aktifkan',
                                            'btnIcon' => 'bi-patch-check-fill',
                                            'btnClass' => 'btn-success',
                                            'waitRole' => 'Pimpinan / Rektorat',
                                        ],
                                        'ACTIVE' => [
                                            'canAct' => $canDetailEvent('RENEW') || $canDetailEvent('TRIGGER_WARNING'),
                                            'btnLabel' => 'Kelola Status / Adendum',
                                            'btnIcon' => 'bi-sliders',
                                            'btnClass' => 'btn-outline-primary',
                                            'waitRole' => 'Admin / Pimpinan',
                                        ],
                                        'WARNING', 'EXPIRED' => [
                                            'canAct' => $canDetailEvent('RENEW'),
                                            'btnLabel' => 'Inisiasi Perpanjangan',
                                            'btnIcon' => 'bi-arrow-repeat',
                                            'btnClass' => 'btn-warning text-dark',
                                            'waitRole' => 'Unit Pengusul / Admin',
                                        ],
                                        default => [
                                            'canAct' => false,
                                            'btnLabel' => 'Riwayat Status',
                                            'btnIcon' => 'bi-diagram-3',
                                            'btnClass' => 'btn-outline-secondary',
                                            'waitRole' => '-',
                                        ],
                                    };

                                    // Konfigurasi Banner Keterangan Status Aktual (Non-Teknis)
                                    $alertConfig = match($docStatus) {
                                        'DRAFT' => [
                                            'bg' => '#eff6ff',
                                            'border' => '#bfdbfe',
                                            'color' => '#1e40af',
                                            'icon' => 'bi-info-circle-fill text-primary',
                                            'text' => 'Tahap 1 (Draf Usulan): Lengkapi data dan unggah draf naskah, lalu klik "Ajukan ke Pemeriksaan" untuk ditelaah Tim Legal.',
                                        ],
                                        'REVIEW' => [
                                            'bg' => '#eff6ff',
                                            'border' => '#bfdbfe',
                                            'color' => '#1e40af',
                                            'icon' => 'bi-hourglass-split text-primary',
                                            'text' => 'Tahap 2 (Pemeriksaan Legal): Naskah sedang ditelaah substansi dan hukumnya oleh LPPM / Tim Legal sebelum disetujui.',
                                        ],
                                        'VERIFIED' => [
                                            'bg' => '#f0fdf4',
                                            'border' => '#bbf7d0',
                                            'color' => '#166534',
                                            'icon' => 'bi-pen-fill text-success',
                                            'text' => 'Tahap 3 (Siap Tanda Tangan): Naskah telah lolos telaah dan siap dicetak, ditandatangani basah + meterai, lalu diunggah untuk aktivasi.',
                                        ],
                                        'ACTIVE' => [
                                            'bg' => '#f0fdf4',
                                            'border' => '#bbf7d0',
                                            'color' => '#166534',
                                            'icon' => 'bi-check-circle-fill text-success',
                                            'text' => 'Tahap 4 (Aktif Berlaku): Dokumen telah disahkan dan berlaku' . ($currentDoc->end_date ? ' hingga ' . \Carbon\Carbon::parse($currentDoc->end_date)->translatedFormat('d F Y') : '') . '.',
                                        ],
                                        'WARNING' => [
                                            'bg' => '#fffbeb',
                                            'border' => '#fde68a',
                                            'color' => '#92400e',
                                            'icon' => 'bi-exclamation-triangle-fill text-warning',
                                            'text' => 'Tahap 5 (Akan Berakhir H-90): Masa berlaku tinggal < 90 hari' . ($currentDoc->end_date ? ' (berakhir ' . \Carbon\Carbon::parse($currentDoc->end_date)->translatedFormat('d F Y') . ')' : '') . '. Segera inisiasi perpanjangan.',
                                        ],
                                        'EXPIRED' => [
                                            'bg' => '#fef2f2',
                                            'border' => '#fecaca',
                                            'color' => '#991b1b',
                                            'icon' => 'bi-x-circle-fill text-danger',
                                            'text' => 'Tahap 6 (Kedaluwarsa): Masa berlaku berakhir' . ($currentDoc->end_date ? ' pada ' . \Carbon\Carbon::parse($currentDoc->end_date)->translatedFormat('d F Y') : '') . '. Anda dapat mengajukan perpanjangan agar menjadi draf baru.',
                                        ],
                                        'CANCELLED' => [
                                            'bg' => '#fef2f2',
                                            'border' => '#fecaca',
                                            'color' => '#991b1b',
                                            'icon' => 'bi-slash-circle-fill text-danger',
                                            'text' => 'Pengajuan dokumen kerja sama ini telah dibatalkan secara permanen.',
                                        ],
                                        default => [
                                            'bg' => '#f8fafc',
                                            'border' => '#e2e8f0',
                                            'color' => '#475569',
                                            'icon' => 'bi-info-circle text-secondary',
                                            'text' => 'Status alur dokumen saat ini: ' . $docStatus,
                                        ]
                                    };
                                @endphp

                                <div class="card detail-card" id="alur-proses">
                                    @php
                                        $stageNumLabel = match($docStatus) {
                                            'DRAFT' => 'Tahap 1 dari 6 &bull; Draf Usulan',
                                            'REVIEW' => 'Tahap 2 dari 6 &bull; Pemeriksaan',
                                            'VERIFIED' => 'Tahap 3 dari 6 &bull; Siap TTD',
                                            'ACTIVE' => 'Tahap 4 dari 6 &bull; Aktif Berlaku',
                                            'WARNING' => 'Tahap 5 dari 6 &bull; Peringatan H-90',
                                            'EXPIRED' => 'Tahap 6 dari 6 &bull; Kedaluwarsa',
                                            'CANCELLED' => 'Dibatalkan',
                                            default => $docStatus,
                                        };
                                    @endphp
                                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="detail-card-title">
                                            <i class="bi bi-layers text-primary"></i> Alur Proses
                                        </div>
                                        <span class="badge bg-light text-secondary border px-2.5 py-1 fw-semibold" style="font-size: 0.74rem;">
                                            {!! $stageNumLabel !!}
                                        </span>
                                    </div>
                                    <div class="card-body">
                                        <!-- HORIZONTAL STEPPER 6 TAHAPAN SEJATI SIMETRIS -->
                                        <div class="detail-stepper-scroll">
                                            <div class="detail-stepper-track">
                                                <!-- Connecting line background & active line -->
                                                <div class="detail-stepper-line">
                                                    <div style="width: {{ $progressWidth }}; height: 100%; background-color: {{ $progressColor }}; transition: width 0.3s ease;"></div>
                                                </div>

                                                <div class="detail-stepper-grid">
                                                <!-- Node 1: Draf Usulan (DRAFT / CANCELLED) -->
                                                <div class="detail-step-node">
                                                    @if ($docStatus === 'CANCELLED')
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #ef4444;">
                                                            <i class="bi bi-x-lg"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-semibold text-danger">Dibatalkan</div>
                                                    @elseif ($docStatus === 'DRAFT')
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #3b82f6; border: 2px solid #bfdbfe; box-shadow: 0 0 0 3px #dbeafe;">
                                                            <i class="bi bi-pencil-fill"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-bold text-primary">Draf Usulan</div>
                                                    @else
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #22c55e;">
                                                            <i class="bi bi-check"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-semibold text-dark">Draf Usulan</div>
                                                    @endif
                                                    <div class="detail-step-date">{{ $dateNode1 }}</div>
                                                </div>

                                                <!-- Node 2: Pemeriksaan (REVIEW) -->
                                                <div class="detail-step-node">
                                                    @if ($isNode2Done)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #22c55e;">
                                                            <i class="bi bi-check"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-semibold text-dark">Pemeriksaan</div>
                                                        <div class="detail-step-date">{{ $dateNode2 }}</div>
                                                    @elseif ($isNode2Active)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #3b82f6; border: 2px solid #bfdbfe; box-shadow: 0 0 0 3px #dbeafe;">
                                                            <i class="bi bi-hourglass-split"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-bold text-primary">Pemeriksaan</div>
                                                        <div class="detail-step-date text-primary fw-medium">{{ $dateNode2 }}</div>
                                                    @else
                                                        <div class="detail-step-circle bg-white border shadow-2xs" style="border-color: #cbd5e1 !important; color: #94a3b8 !important;">
                                                            <i class="bi bi-circle"></i>
                                                        </div>
                                                        <div class="detail-step-label text-muted">Pemeriksaan</div>
                                                        <div class="detail-step-date">-</div>
                                                    @endif
                                                </div>

                                                <!-- Node 3: Siap Tanda Tangan (VERIFIED) -->
                                                <div class="detail-step-node">
                                                    @if ($isNode3Done)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #22c55e;">
                                                            <i class="bi bi-check"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-semibold text-dark">Siap TTD</div>
                                                        <div class="detail-step-date">{{ $dateNode3 }}</div>
                                                    @elseif ($isNode3Active)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #3b82f6; border: 2px solid #bfdbfe; box-shadow: 0 0 0 3px #dbeafe;">
                                                            <i class="bi bi-pen-fill"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-bold text-primary">Siap TTD</div>
                                                        <div class="detail-step-date text-primary fw-medium">{{ $dateNode3 }}</div>
                                                    @else
                                                        <div class="detail-step-circle bg-white border shadow-2xs" style="border-color: #cbd5e1 !important; color: #94a3b8 !important;">
                                                            <i class="bi bi-circle"></i>
                                                        </div>
                                                        <div class="detail-step-label text-muted">Siap TTD</div>
                                                        <div class="detail-step-date">-</div>
                                                    @endif
                                                </div>

                                                <!-- Node 4: Aktif Berlaku (ACTIVE) -->
                                                <div class="detail-step-node">
                                                    @if ($isNode4Active)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #22c55e; border: 2px solid #bbf7d0; box-shadow: 0 0 0 3px #dcfce7;">
                                                            <i class="bi bi-check"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-bold text-success">Aktif Berlaku</div>
                                                        <div class="detail-step-date text-success fw-medium">{{ $dateNode4 }}</div>
                                                    @elseif ($isNode4Done)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #22c55e;">
                                                            <i class="bi bi-check"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-semibold text-dark">Aktif Berlaku</div>
                                                        <div class="detail-step-date">{{ $dateNode4 }}</div>
                                                    @else
                                                        <div class="detail-step-circle bg-white border shadow-2xs" style="border-color: #cbd5e1 !important; color: #94a3b8 !important;">
                                                            <i class="bi bi-circle"></i>
                                                        </div>
                                                        <div class="detail-step-label text-muted">Aktif Berlaku</div>
                                                        <div class="detail-step-date">-</div>
                                                    @endif
                                                </div>

                                                <!-- Node 5: Peringatan H-90 (WARNING) -->
                                                <div class="detail-step-node">
                                                    @if ($isNode5Active)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #d97706; border: 2px solid #fde68a; box-shadow: 0 0 0 3px #fef3c7;">
                                                            <i class="bi bi-bell-fill"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-bold detail-step-warning-text">Peringatan</div>
                                                        <div class="detail-step-date detail-step-warning-text fw-medium">{{ $dateNode5 }}</div>
                                                    @elseif ($isNode5Done)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #d97706;">
                                                            <i class="bi bi-bell"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-semibold text-dark">Peringatan</div>
                                                        <div class="detail-step-date">{{ $dateNode5 }}</div>
                                                    @else
                                                        <div class="detail-step-circle bg-white border shadow-2xs" style="border-color: #cbd5e1 !important; color: #94a3b8 !important;">
                                                            <i class="bi bi-bell"></i>
                                                        </div>
                                                        <div class="detail-step-label text-muted">Peringatan</div>
                                                        <div class="detail-step-date">-</div>
                                                    @endif
                                                </div>

                                                <!-- Node 6: Kedaluwarsa (EXPIRED) -->
                                                <div class="detail-step-node">
                                                    @if ($isNode6Active)
                                                        <div class="detail-step-circle text-white shadow-2xs" style="background-color: #ef4444; border: 2px solid #fecaca; box-shadow: 0 0 0 3px #fee2e2;">
                                                            <i class="bi bi-clock-history"></i>
                                                        </div>
                                                        <div class="detail-step-label fw-bold text-danger">Kedaluwarsa</div>
                                                        <div class="detail-step-date text-danger fw-medium">{{ $dateNode6 }}</div>
                                                    @else
                                                        <div class="detail-step-circle bg-white border shadow-2xs" style="border-color: #cbd5e1 !important; color: #94a3b8 !important;">
                                                            <i class="bi bi-circle"></i>
                                                        </div>
                                                        <div class="detail-step-label text-muted">Kedaluwarsa</div>
                                                        <div class="detail-step-date">-</div>
                                                    @endif
                                                </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Keterangan Status & Panduan -->
                                        <div class="alert d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 py-2.5 px-3 mb-0 rounded-2" style="font-size: 0.84rem; line-height: 1.5; background-color: {{ $alertConfig['bg'] }}; border-color: {{ $alertConfig['border'] }}; color: {{ $alertConfig['color'] }};">
                                            <div class="d-flex align-items-center">
                                                <i class="bi {{ $alertConfig['icon'] }} me-2 fs-5 flex-shrink-0"></i>
                                                <span class="detail-kv-measure">{{ $alertConfig['text'] }}</span>
                                            </div>
                                            @if ($detailOriginMenu === 3 && $docStatus !== 'CANCELLED')
                                                <div class="flex-shrink-0">
                                                    <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'detail', 'doc' => $currentDoc->doc_id]) }}#alur-proses" class="btn btn-outline-primary btn-sm fw-semibold px-3 py-1.5 shadow-2xs text-nowrap">
                                                        Proses di Menu Pengajuan <i class="bi bi-arrow-right ms-1"></i>
                                                    </a>
                                                </div>
                                            @elseif ($detailOriginMenu !== 3 && $docStatus !== 'CANCELLED' && !$guidedCta['canAct'])
                                                <div class="flex-shrink-0">
                                                    <span class="badge bg-white text-secondary border px-2.5 py-1.5 fw-semibold text-nowrap" title="Peran aktif ({{ $activeRole }}) hanya dapat memantau tahap ini">
                                                        <i class="bi bi-hourglass-split me-1"></i> Menunggu: {{ $guidedCta['waitRole'] }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- PANEL AKSI TRANSISI LANGSUNG (INLINE) KHUSUS MENU 4 --}}
                                        @if ($detailOriginMenu !== 3 && $docStatus !== 'CANCELLED' && $guidedCta['canAct'])
                                            <div class="border rounded-2 p-3 mt-3 bg-light" style="border-color: #e2e8f0 !important;">
                                                <form method="POST" action="{{ route('simkerma.transition') }}" enctype="multipart/form-data">
                                                    @csrf
                                                    <input type="hidden" name="doc_id" value="{{ $currentDoc->doc_id }}">
                                                    <input type="hidden" name="actor_role" value="{{ $activeRole }}">
                                                    <input type="hidden" name="actor_name" value="{{ auth()->check() ? auth()->user()->name : 'Pejabat UNIPAR' }}">
                                                    <input type="hidden" name="redirect_view" value="detail">

                                                    @if ($docStatus === 'DRAFT')
                                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                                            <div class="fw-bold text-dark" style="font-size: 0.85rem;">
                                                                <i class="bi bi-send-check text-primary me-1"></i> Ajukan Draf ke Pemeriksaan Legal
                                                            </div>
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">Stempel QR Otomatis</span>
                                                        </div>
                                                        <p class="text-muted mb-2.5" style="font-size: 0.76rem;">
                                                            Saat diajukan, sistem otomatis membubuhkan stempel QR verifikasi UNIPAR di pojok kanan bawah halaman terakhir draf PDF.
                                                        </p>
                                                        <div class="row g-2 mb-2">
                                                            <div class="col-sm-4">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.76rem;">Ukuran Kertas PDF:</label>
                                                                <select name="paper_size" class="form-select form-select-sm bg-white">
                                                                    <option value="A4" {{ ($currentDoc->paper_size ?: 'A4') === 'A4' ? 'selected' : '' }}>A4 (210 &times; 297 mm)</option>
                                                                    <option value="F4" {{ $currentDoc->paper_size === 'F4' ? 'selected' : '' }}>F4 / Folio (215 &times; 330 mm)</option>
                                                                </select>
                                                            </div>
                                                            <div class="col-sm-8">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.76rem;">Perbarui / Unggah File Draf (PDF, Opsional):</label>
                                                                <input type="file" name="draft_file" class="form-control form-control-sm bg-white" accept=".pdf">
                                                            </div>
                                                        </div>
                                                        <div class="mb-2.5">
                                                            <input type="text" name="notes" class="form-control form-control-sm bg-white" maxlength="500" placeholder="Catatan pengajuan ke Tim Legal / Pimpinan (opsional)...">
                                                        </div>
                                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                                                            <div>
                                                                @if ($canDetailEvent('CANCEL'))
                                                                    <button type="submit" name="event" value="CANCEL" class="btn btn-outline-danger btn-sm fw-semibold" onclick="return confirm('Batalkan pengajuan dokumen {{ $currentDoc->doc_id }} secara permanen?\n\nStatus akan menjadi Dibatalkan dan tidak dapat diajukan kembali.')">
                                                                        <i class="bi bi-slash-circle me-1"></i> Batalkan Pengajuan
                                                                    </button>
                                                                @endif
                                                            </div>
                                                            @if ($canDetailEvent('SUBMIT'))
                                                                <button type="submit" name="event" value="SUBMIT" class="btn btn-primary btn-sm fw-semibold px-3 shadow-2xs">
                                                                    <i class="bi bi-send-fill me-1"></i> Ajukan ke Pemeriksaan
                                                                </button>
                                                            @endif
                                                        </div>

                                                    @elseif ($docStatus === 'REVIEW')
                                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                                            <div class="fw-bold text-dark" style="font-size: 0.85rem;">
                                                                <i class="bi bi-clipboard2-check text-primary me-1"></i> Tindakan Pemeriksaan Mutu &amp; Hukum
                                                            </div>
                                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.68rem;">Persetujuan Draf</span>
                                                        </div>
                                                        <div class="mb-2">
                                                            <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.76rem;">Nomor Naskah Resmi UNIPAR (Pihak I):</label>
                                                            <input type="text" name="doc_number" class="form-control form-control-sm bg-white font-monospace" value="{{ (!empty($currentDoc->doc_number) && $currentDoc->doc_number !== '-') ? $currentDoc->doc_number : '' }}" placeholder="Contoh: 045/UNIPAR/MoA/XII/2026 (kosongkan jika tetap menggunakan nomor draf)">
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-3 mb-2 small" style="font-size: 0.76rem;">
                                                            <label class="form-check-label d-inline-flex align-items-center gap-1.5">
                                                                <input class="form-check-input mt-0" type="checkbox" name="substance_tridharma" value="1" checked> Sesuai Tridharma/MBKM
                                                            </label>
                                                            <label class="form-check-label d-inline-flex align-items-center gap-1.5">
                                                                <input class="form-check-input mt-0" type="checkbox" name="legal_fairness" value="1" checked> Klausul Hukum Berimbang
                                                            </label>
                                                            <label class="form-check-label d-inline-flex align-items-center gap-1.5">
                                                                <input class="form-check-input mt-0" type="checkbox" name="iku6_benefit" value="1" checked> Mendukung IKU 6
                                                            </label>
                                                        </div>
                                                        <div class="mb-2.5">
                                                            <textarea name="notes" rows="2" maxlength="500" class="form-control form-control-sm bg-white" placeholder="Tuliskan catatan persetujuan atau alasan perbaikan jika dikembalikan ke pengusul..."></textarea>
                                                        </div>
                                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                                                            <div>
                                                                @if ($canDetailEvent('RETURN_TO_DRAFT'))
                                                                    <button type="submit" name="event" value="RETURN_TO_DRAFT" class="btn btn-outline-warning text-dark btn-sm fw-semibold" onclick="return confirm('Kembalikan dokumen {{ $currentDoc->doc_id }} ke Draf Usulan untuk perbaikan?')">
                                                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan ke Draf
                                                                    </button>
                                                                @endif
                                                            </div>
                                                            @if ($canDetailEvent('VERIFY'))
                                                                <button type="submit" name="event" value="VERIFY" class="btn btn-primary btn-sm fw-semibold px-3 shadow-2xs">
                                                                    <i class="bi bi-patch-check-fill me-1"></i> Setujui &amp; Siapkan Tanda Tangan
                                                                </button>
                                                            @endif
                                                        </div>

                                                    @elseif ($docStatus === 'VERIFIED')
                                                        @php
                                                            $inlineCalcEnd = !empty($currentDoc->end_date)
                                                                ? \Carbon\Carbon::parse($currentDoc->end_date)->format('Y-m-d')
                                                                : \Carbon\Carbon::parse($currentDoc->start_date ?: now())->addYears(
                                                                    preg_match('/(\d+)/', (string)($currentDoc->validity ?: '3'), $ivm) ? (int)$ivm[1] : 3
                                                                )->format('Y-m-d');
                                                        @endphp
                                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                                            <div class="fw-bold text-dark" style="font-size: 0.85rem;">
                                                                <i class="bi bi-pen-fill text-success me-1"></i> Pengesahan Naskah Fisik &amp; Aktivasi
                                                            </div>
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.68rem;">Finalisasi Sah</span>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-3 mb-2 small" style="font-size: 0.76rem;">
                                                            <label class="form-check-label d-inline-flex align-items-center gap-1.5">
                                                                <input class="form-check-input mt-0" type="checkbox" name="physical_signed" value="1" checked required> Sudah TTD Basah Para Pihak
                                                            </label>
                                                            <label class="form-check-label d-inline-flex align-items-center gap-1.5">
                                                                <input class="form-check-input mt-0" type="checkbox" name="physical_stamp_meterai" value="1" checked required> Meterai Rp10.000 &amp; Stempel Sah
                                                            </label>
                                                        </div>
                                                        <div class="row g-2 mb-2">
                                                            <div class="col-sm-6">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Nomor Pihak I (UNIPAR):</label>
                                                                <input type="text" name="doc_number" class="form-control form-control-sm bg-white font-monospace" value="{{ $currentDoc->doc_number }}">
                                                            </div>
                                                            <div class="col-sm-6">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Nomor Pihak II (Mitra): <span class="text-danger">*</span></label>
                                                                <input type="text" name="partner_doc_number" class="form-control form-control-sm bg-white font-monospace" value="{{ $currentDoc->partner_doc_number }}" placeholder="Nomor resmi mitra atau '-'" required>
                                                            </div>
                                                        </div>
                                                        <div class="row g-2 mb-2">
                                                            <div class="col-sm-4">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Tanggal Mulai: <span class="text-danger">*</span></label>
                                                                <input type="date" name="start_date" id="inline_start_date_{{ $currentDoc->id }}" class="form-control form-control-sm bg-white" value="{{ $currentDoc->start_date ? \Carbon\Carbon::parse($currentDoc->start_date)->format('Y-m-d') : date('Y-m-d') }}" onchange="calcInlineEndDate_{{ $currentDoc->id }}()" required>
                                                            </div>
                                                            <div class="col-sm-4">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Masa Berlaku: <span class="text-danger">*</span></label>
                                                                <input type="text" name="validity" id="inline_validity_{{ $currentDoc->id }}" class="form-control form-control-sm bg-white" value="{{ $currentDoc->validity ?: '3 Tahun' }}" placeholder="Contoh: 3 Tahun" oninput="calcInlineEndDate_{{ $currentDoc->id }}()" required>
                                                            </div>
                                                            <div class="col-sm-4">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Tanggal Berakhir:</label>
                                                                <input type="date" name="end_date" id="inline_end_date_{{ $currentDoc->id }}" class="form-control form-control-sm bg-white" value="{{ $inlineCalcEnd }}">
                                                            </div>
                                                        </div>
                                                        <div class="row g-2 mb-2">
                                                            <div class="col-sm-5">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Tanggal Tanda Tangan:</label>
                                                                <input type="date" name="date_signed" class="form-control form-control-sm bg-white" value="{{ $currentDoc->date_signed ? $currentDoc->date_signed->format('Y-m-d') : date('Y-m-d') }}">
                                                            </div>
                                                            <div class="col-sm-7">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Unggah Scan TTD &amp; Meterai (PDF):</label>
                                                                <input type="file" name="signed_scan_file" class="form-control form-control-sm bg-white" accept=".pdf">
                                                            </div>
                                                        </div>
                                                        <div class="mb-2.5">
                                                            <input type="text" name="notes" class="form-control form-control-sm bg-white" maxlength="500" placeholder="Catatan pengesahan dokumen (opsional)...">
                                                        </div>
                                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-1">
                                                            <div>
                                                                @if ($canDetailEvent('RETURN_TO_DRAFT'))
                                                                    <button type="submit" name="event" value="RETURN_TO_DRAFT" formnovalidate class="btn btn-outline-warning text-dark btn-sm fw-semibold" onclick="return confirm('Kembalikan dokumen {{ $currentDoc->doc_id }} ke Draf Usulan?')">
                                                                        <i class="bi bi-arrow-counterclockwise me-1"></i> Kembalikan ke Draf
                                                                    </button>
                                                                @endif
                                                            </div>
                                                            @if ($canDetailEvent('ACTIVATE'))
                                                                <button type="submit" name="event" value="ACTIVATE" class="btn btn-success btn-sm fw-semibold px-3 shadow-2xs">
                                                                    <i class="bi bi-check-circle-fill me-1"></i> Sahkan &amp; Aktifkan
                                                                </button>
                                                            @endif
                                                        </div>

                                                    @elseif ($docStatus === 'ACTIVE')
                                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                                            <div class="small text-secondary fw-medium">
                                                                <i class="bi bi-sliders text-primary me-1"></i> Kelola Masa Berlaku &amp; Adendum:
                                                            </div>
                                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                                @if ($canDetailEvent('RENEW'))
                                                                    <button type="button" class="btn btn-warning text-dark btn-sm fw-semibold px-3" data-bs-toggle="collapse" data-bs-target="#inlineRenewBox_{{ $currentDoc->id }}">
                                                                        <i class="bi bi-arrow-repeat me-1"></i> Perpanjang / Adendum ke Draf
                                                                    </button>
                                                                @endif
                                                                @if ($canDetailEvent('TRIGGER_WARNING'))
                                                                    <button type="submit" name="event" value="TRIGGER_WARNING" class="btn btn-outline-warning text-dark btn-sm fw-semibold" onclick="return confirm('Tandai dokumen {{ $currentDoc->doc_id }} memasuki masa Peringatan H-90?')">
                                                                        <i class="bi bi-bell me-1"></i> Tandai Peringatan H-90
                                                                    </button>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        @if ($canDetailEvent('RENEW'))
                                                            <div class="collapse mt-3 pt-2.5 border-top" id="inlineRenewBox_{{ $currentDoc->id }}">
                                                                <p class="text-muted mb-2" style="font-size: 0.75rem;">
                                                                    Menginisiasi perpanjangan / adendum akan mengembalikan dokumen ke tahap <strong>Draf Usulan</strong> untuk penyusunan klausul baru.
                                                                </p>
                                                                <div class="row g-2 mb-2">
                                                                    <div class="col-sm-6">
                                                                        <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Usulan Masa Berlaku Baru:</label>
                                                                        <input type="text" name="new_validity" class="form-control form-control-sm bg-white" value="{{ $currentDoc->validity ? $currentDoc->validity . ' (Perpanjangan)' : '3 Tahun Perpanjangan' }}">
                                                                    </div>
                                                                    <div class="col-sm-6">
                                                                        <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Unggah Draf Baru (PDF/DOCX, Opsional):</label>
                                                                        <input type="file" name="draft_file" class="form-control form-control-sm bg-white" accept=".pdf,.docx">
                                                                    </div>
                                                                </div>
                                                                <div class="d-flex flex-wrap gap-2 align-items-center">
                                                                    <input type="text" name="notes" class="form-control form-control-sm bg-white flex-grow-1" style="min-width: 200px;" maxlength="500" placeholder="Alasan perpanjangan / adendum...">
                                                                    <button type="submit" name="event" value="RENEW" class="btn btn-warning text-dark btn-sm fw-bold px-3 text-nowrap">
                                                                        <i class="bi bi-check-lg me-1"></i> Mulai Proses Perpanjangan
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        @endif

                                                    @elseif ($docStatus === 'WARNING' || $docStatus === 'EXPIRED')
                                                        <div class="fw-bold text-dark mb-1.5" style="font-size: 0.85rem;">
                                                            <i class="bi bi-arrow-repeat text-warning-emphasis me-1"></i> Perpanjang / Reaktivasi Naskah ke Draf
                                                        </div>
                                                        <p class="text-muted mb-2" style="font-size: 0.75rem;">
                                                            Dokumen akan dikembalikan ke tahap <strong>Draf Usulan</strong> untuk penelaahan ulang dan pengesahan periode baru.
                                                        </p>
                                                        <div class="row g-2 mb-2">
                                                            <div class="col-sm-6">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Usulan Masa Berlaku Baru:</label>
                                                                <input type="text" name="new_validity" class="form-control form-control-sm bg-white" value="{{ $currentDoc->validity ? $currentDoc->validity . ' (Diperpanjang)' : '3 Tahun Perpanjangan' }}">
                                                            </div>
                                                            <div class="col-sm-6">
                                                                <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Unggah Draf Baru (PDF/DOCX, Opsional):</label>
                                                                <input type="file" name="draft_file" class="form-control form-control-sm bg-white" accept=".pdf,.docx">
                                                            </div>
                                                        </div>
                                                        <div class="d-flex flex-wrap gap-2 align-items-center">
                                                            <input type="text" name="notes" class="form-control form-control-sm bg-white flex-grow-1" style="min-width: 200px;" maxlength="500" placeholder="Catatan perpanjangan / reaktivasi (opsional)...">
                                                            <button type="submit" name="event" value="RENEW" class="btn btn-warning text-dark btn-sm fw-bold px-3 text-nowrap shadow-2xs">
                                                                <i class="bi bi-arrow-repeat me-1"></i> Inisiasi Perpanjangan ke Draf
                                                            </button>
                                                        </div>
                                                    @endif
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- KARTU 2: INFORMASI UMUM -->
                                @php
                                    $isFrozenUi = in_array($currentDoc->status, ['VERIFIED', 'ACTIVE']) && !in_array($activeRole, ['MASTER', 'ADMIN']);
                                    $canEditDocUi = !in_array($currentDoc->status, ['CANCELLED', 'EXPIRED']) || in_array($activeRole, ['MASTER', 'ADMIN']);
                                @endphp
                                <div class="card detail-card mb-0">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <div class="detail-card-title">
                                            <i class="bi bi-info-circle text-primary"></i> Informasi Umum
                                            @if ($isFrozenUi)
                                                <span class="badge badge-soft-warning text-warning-emphasis border border-warning-subtle" style="font-size: 0.68rem;" title="Identitas legal dikunci pada tahap {{ $currentDoc->status }}">
                                                    <i class="bi bi-lock-fill me-0.5"></i>Naskah Terkunci
                                                </span>
                                            @endif
                                        </div>
                                        @if ($canEditDocUi)
                                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2.5 fw-semibold d-flex align-items-center gap-1" style="font-size: 0.78rem; min-height: 32px; border-color: #cbd5e1;" data-bs-toggle="modal" data-bs-target="#editInfoModal_{{ $currentDoc->id }}">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                        @endif
                                    </div>
                                    <div class="card-body">
                                        <div class="detail-kv-list">
                                            <div class="detail-kv-group-title">Identitas &amp; Penomoran</div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Jenis Dokumen</div>
                                                <div class="detail-kv-value">
                                                    <span class="badge rounded-pill fw-bold px-2.5 py-0.5" style="background-color: {{ $currentDoc->doc_type === 'MoU' ? '#1e3a8a' : ($currentDoc->doc_type === 'IA' ? '#059669' : '#0284c7') }}; font-size: 0.75rem; color: #fff;">{{ $currentDoc->doc_type }}</span>
                                                    <span class="text-secondary ms-1" style="font-size: 0.82rem;">({{ $currentDoc->doc_type === 'MoU' ? 'Memorandum of Understanding / Nota Kesepahaman' : ($currentDoc->doc_type === 'IA' ? 'Implementation Arrangement / Perjanjian Pelaksanaan' : 'Memorandum of Agreement / Perjanjian Kerja Sama') }})</span>
                                                </div>
                                            </div>

                                            @if ($currentDoc->doc_type !== 'MoU')
                                                <div class="detail-kv-row">
                                                    <div class="detail-kv-label">Dokumen Induk</div>
                                                    <div class="detail-kv-value">
                                                        @if ($parentDoc)
                                                            <a href="{{ route('simkerma.index', ['menu' => $detailOriginMenu, 'view' => 'detail', 'doc' => $parentDoc->doc_id]) }}" class="text-primary text-decoration-none fw-semibold">
                                                                <i class="bi bi-link-45deg me-0.5"></i>[{{ $parentDoc->doc_type }}] {{ $parentDoc->title ?: $parentDoc->partner_name }} <span class="font-monospace text-muted fw-normal">({{ $parentDoc->doc_number ?: $parentDoc->doc_id }})</span>
                                                            </a>
                                                        @elseif (!empty($currentDoc->parent_mou) && $currentDoc->parent_mou !== '-')
                                                            <span class="font-monospace text-dark">{{ $currentDoc->parent_mou }}</span>
                                                        @else
                                                            <span class="text-secondary fst-italic">{{ $currentDoc->doc_type === 'IA' ? 'IA Mandiri (tanpa dokumen induk)' : 'MoA Mandiri (tanpa MoU induk)' }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Nomor Naskah UNIPAR</div>
                                                <div class="detail-kv-value font-monospace">{{ (!empty($currentDoc->doc_number) && $currentDoc->doc_number !== '-') ? $currentDoc->doc_number : '-' }}</div>
                                            </div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Nomor Naskah Mitra</div>
                                                <div class="detail-kv-value font-monospace">{{ (!empty($currentDoc->partner_doc_number) && $currentDoc->partner_doc_number !== '-') ? $currentDoc->partner_doc_number : '-' }}</div>
                                            </div>

                                            <div class="detail-kv-group-title">Para Pihak &amp; Penandatangan</div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Mitra Kerja Sama</div>
                                                <div class="detail-kv-value">
                                                    <strong>{{ $currentDoc->partner_name }}</strong>
                                                    @if (!empty($currentDoc->partner_category))
                                                        <span class="badge bg-light text-secondary border ms-1" style="font-size: 0.75rem;">{{ $currentDoc->partner_category }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Unit Pengusul</div>
                                                <div class="detail-kv-value">{{ $currentDoc->unit }}</div>
                                            </div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Penandatangan UNIPAR</div>
                                                <div class="detail-kv-value">
                                                    {{ $currentDoc->first_party_signer ?: '-' }}
                                                    @if (!empty($currentDoc->first_party_position))
                                                        <span class="text-muted">({{ $currentDoc->first_party_position }})</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Penandatangan Mitra</div>
                                                <div class="detail-kv-value">
                                                    {{ $currentDoc->second_party_signer ?: '-' }}
                                                    @if (!empty($currentDoc->second_party_position))
                                                        <span class="text-muted">({{ $currentDoc->second_party_position }})</span>
                                                    @endif
                                                </div>
                                            </div>

                                            @if (!empty($currentDoc->pic_first_party) || !empty($currentDoc->pic_second_party))
                                                <div class="detail-kv-row">
                                                    <div class="detail-kv-label">PIC / Narahubung</div>
                                                    <div class="detail-kv-value">
                                                        <span>UNIPAR: {{ $currentDoc->pic_first_party ?: '-' }}</span>
                                                        <span class="text-muted mx-1.5">&bull;</span>
                                                        <span>Mitra: {{ $currentDoc->pic_second_party ?: '-' }}</span>
                                                    </div>
                                                </div>
                                            @endif

                                            <div class="detail-kv-group-title">Lingkup &amp; Masa Berlaku</div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Ruang Lingkup</div>
                                                <div class="detail-kv-value detail-kv-measure">{{ $currentDoc->scope ?: $currentDoc->title }}</div>
                                            </div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Masa Berlaku</div>
                                                <div class="detail-kv-value">
                                                    @if (!empty($currentDoc->start_date) && !empty($currentDoc->end_date))
                                                        {{ \Carbon\Carbon::parse($currentDoc->start_date)->translatedFormat('d F Y') }} &ndash; {{ \Carbon\Carbon::parse($currentDoc->end_date)->translatedFormat('d F Y') }}
                                                        @if (!empty($currentDoc->validity))
                                                            <span class="text-secondary fw-normal">({{ $currentDoc->validity }})</span>
                                                        @endif
                                                    @else
                                                        <span class="text-muted fst-italic">{{ $currentDoc->validity ? $currentDoc->validity . ' (Tanggal Belum Ditetapkan)' : 'Belum Ditetapkan (Fase Draf)' }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="detail-kv-row">
                                                <div class="detail-kv-label">Peringatan</div>
                                                <div class="detail-kv-value">
                                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2.5 py-1 fw-semibold" style="font-size: 0.75rem;">
                                                        <i class="bi bi-bell-fill me-1"></i> H-90 Hari (3 Bulan sebelum berakhir)
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <!-- KOLOM KANAN (STICKY DESKTOP) -->
                            <div class="col-lg-5 col-xl-4">
                                <div class="detail-sticky-col">

                                <!-- KARTU 1: DOKUMEN & LAMPIRAN (BERKAS FISIK RIIL & TERVERIFIKASI) -->
                                @php
                                    $draftExists = false;
                                    $draftSizeText = '-';
                                    $draftPath = null;
                                    if (!empty($currentDoc->draft_file)) {
                                        $p1 = public_path($currentDoc->draft_file);
                                        $p2 = public_path('uploads/documents/' . $currentDoc->draft_file);
                                        if (file_exists($p1) && is_file($p1)) {
                                            $draftExists = true;
                                            $draftPath = asset($currentDoc->draft_file);
                                            $b = filesize($p1);
                                            $draftSizeText = $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024, 0) . ' KB';
                                        } elseif (file_exists($p2) && is_file($p2)) {
                                            $draftExists = true;
                                            $draftPath = asset('uploads/documents/' . $currentDoc->draft_file);
                                            $b = filesize($p2);
                                            $draftSizeText = $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : round($b / 1024, 0) . ' KB';
                                        }
                                    }

                                    $signedExists = false;
                                    $signedSizeText = '-';
                                    $signedPath = null;
                                    if (!empty($currentDoc->signed_file)) {
                                        $sp1 = public_path($currentDoc->signed_file);
                                        $sp2 = public_path('uploads/documents/' . $currentDoc->signed_file);
                                        if (file_exists($sp1) && is_file($sp1)) {
                                            $signedExists = true;
                                            $signedPath = asset($currentDoc->signed_file);
                                            $sb = filesize($sp1);
                                            $signedSizeText = $sb >= 1048576 ? round($sb / 1048576, 1) . ' MB' : round($sb / 1024, 0) . ' KB';
                                        } elseif (file_exists($sp2) && is_file($sp2)) {
                                            $signedExists = true;
                                            $signedPath = asset('uploads/documents/' . $currentDoc->signed_file);
                                            $sb = filesize($sp2);
                                            $signedSizeText = $sb >= 1048576 ? round($sb / 1048576, 1) . ' MB' : round($sb / 1024, 0) . ' KB';
                                        }
                                    }

                                    $docxExists = false;
                                    $docxSizeText = '-';
                                    $docxPath = null;
                                    if (!empty($currentDoc->docx_path)) {
                                        $dp1 = public_path($currentDoc->docx_path);
                                        $dp2 = public_path('uploads/documents/' . $currentDoc->docx_path);
                                        if (file_exists($dp1) && is_file($dp1)) {
                                            $docxExists = true;
                                            $docxPath = asset($currentDoc->docx_path);
                                            $db = filesize($dp1);
                                            $docxSizeText = $db >= 1048576 ? round($db / 1048576, 1) . ' MB' : round($db / 1024, 0) . ' KB';
                                        } elseif (file_exists($dp2) && is_file($dp2)) {
                                            $docxExists = true;
                                            $docxPath = asset('uploads/documents/' . $currentDoc->docx_path);
                                            $db = filesize($dp2);
                                            $docxSizeText = $db >= 1048576 ? round($db / 1048576, 1) . ' MB' : round($db / 1024, 0) . ' KB';
                                        }
                                    }
                                @endphp

                                <div class="detail-card mb-3">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <div class="detail-card-title">
                                            <i class="bi bi-paperclip text-primary"></i> Dokumen &amp; Lampiran
                                        </div>
                                        @if ($currentDoc->status !== 'CANCELLED')
                                            <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2 fw-bold" style="font-size: 0.78rem;" data-bs-toggle="modal" data-bs-target="#uploadDocModal_{{ $currentDoc->id }}" title="Unggah Berkas Baru">
                                                <i class="bi bi-cloud-arrow-up me-1"></i>Unggah
                                            </button>
                                        @endif
                                    </div>
                                    <div class="card-body">
                                        <!-- 1. Draf Naskah PDF -->
                                        <div class="detail-file-item">
                                            <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                                <div class="detail-file-icon" style="background-color: {{ $draftExists ? '#fee2e2' : '#f1f5f9' }}; color: {{ $draftExists ? '#dc2626' : '#94a3b8' }};">
                                                    <i class="bi bi-file-earmark-pdf-fill"></i>
                                                </div>
                                                <div class="text-truncate">
                                                    <div class="detail-file-name text-truncate">Draf Naskah ({{ $currentDoc->doc_type }} PDF)</div>
                                                    <div class="detail-file-meta text-truncate" title="{{ $draftExists ? basename($currentDoc->draft_file) : 'Belum ada berkas draf fisik' }}">
                                                        @if ($draftExists)
                                                            {{ basename($currentDoc->draft_file) }} &bull; {{ $draftSizeText }}
                                                        @else
                                                            <span class="badge bg-secondary-subtle text-secondary border py-0 px-1.5">Belum ada berkas fisik</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                @if ($draftExists)
                                                    <a href="{{ $draftPath }}" target="_blank" class="btn btn-light border btn-sm py-1 px-2 shadow-2xs" title="Lihat Draf Naskah">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="{{ $draftPath }}" download class="btn btn-light border btn-sm py-1 px-2 shadow-2xs" title="Unduh Draf Naskah">
                                                        <i class="bi bi-download"></i>
                                                    </a>
                                                @else
                                                    <button type="button" class="btn btn-light border btn-sm py-1 px-2 disabled text-muted opacity-50" title="Berkas draf belum diunggah">
                                                        <i class="bi bi-dash"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- 2. Naskah Final Bertandatangan -->
                                        <div class="detail-file-item">
                                            <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                                <div class="detail-file-icon" style="background-color: {{ $signedExists ? '#dcfce7' : '#f1f5f9' }}; color: {{ $signedExists ? '#16a34a' : '#94a3b8' }};">
                                                    <i class="bi bi-patch-check-fill"></i>
                                                </div>
                                                <div class="text-truncate">
                                                    <div class="detail-file-name text-truncate">Naskah Final Bertandatangan (PDF)</div>
                                                    <div class="detail-file-meta text-truncate" title="{{ $signedExists ? basename($currentDoc->signed_file) : 'Naskah Sah PDF Belum Diunggah' }}">
                                                        @if ($signedExists)
                                                            @if ($currentDoc->status === 'EXPIRED')
                                                                <span class="text-danger fw-semibold"><i class="bi bi-clock-history me-1"></i>Arsip Sah (Kedaluwarsa)</span> &bull; {{ $signedSizeText }} &bull; {{ basename($currentDoc->signed_file) }}
                                                            @elseif ($currentDoc->status === 'CANCELLED')
                                                                <span class="text-secondary fw-semibold"><i class="bi bi-slash-circle me-1"></i>Arsip (Dibatalkan)</span> &bull; {{ $signedSizeText }} &bull; {{ basename($currentDoc->signed_file) }}
                                                            @else
                                                                <span class="text-success fw-semibold"><i class="bi bi-check2-circle me-1"></i>Sah &amp; Berlaku</span> &bull; {{ $signedSizeText }} &bull; {{ basename($currentDoc->signed_file) }}
                                                            @endif
                                                        @else
                                                            <span class="badge bg-warning-subtle text-warning-emphasis border py-0 px-1.5"><i class="bi bi-clock me-1"></i>Belum disahkan ({{ $mapStatusIndo($currentDoc->status) }})</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                @if ($signedExists)
                                                    <a href="{{ $signedPath }}" target="_blank" class="btn btn-light border btn-sm py-1 px-2 shadow-2xs" title="Lihat Naskah Sah">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="{{ $signedPath }}" download class="btn btn-light border btn-sm py-1 px-2 shadow-2xs" title="Unduh Naskah Sah">
                                                        <i class="bi bi-download"></i>
                                                    </a>
                                                @else
                                                    <button type="button" class="btn btn-light border btn-sm py-1 px-2 disabled text-muted opacity-50" title="Naskah sah belum diunggah">
                                                        <i class="bi bi-dash"></i>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- 3. Berkas Naskah DOCX / Template Baku -->
                                        <div class="detail-file-item">
                                            <div class="d-flex align-items-center gap-2 text-truncate me-2">
                                                <div class="detail-file-icon" style="background-color: #e0f2fe; color: #0284c7;">
                                                    <i class="bi bi-file-earmark-word-fill"></i>
                                                </div>
                                                <div class="text-truncate">
                                                    @if ($docxExists)
                                                        <div class="detail-file-name text-truncate">Naskah Editable (.docx)</div>
                                                        <div class="detail-file-meta text-truncate" title="{{ basename($currentDoc->docx_path) }}">{{ $docxSizeText }} &bull; {{ basename($currentDoc->docx_path) }}</div>
                                                    @else
                                                        <div class="detail-file-name text-truncate">Template Baku Naskah (.docx)</div>
                                                        <div class="detail-file-meta">Template Acuan Resmi LPPM / Kerja Sama</div>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                @php $wordFile = $docxExists ? $docxPath : asset('templates/Template_MoU_UNIPAR.docx'); @endphp
                                                <a href="{{ $wordFile }}" target="_blank" class="btn btn-light border btn-sm py-1 px-2 shadow-2xs" title="Buka">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="{{ $wordFile }}" download class="btn btn-light border btn-sm py-1 px-2 shadow-2xs" title="Unduh Berkas Word">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                        </div>

                                        <!-- 4. Ringkasan Multi-Lampiran (Proposal, TOR, Pendukung, Laporan) -->
                                        @php
                                            $sideExtraCount = $currentDoc->attachments->count() + $detailTabExtraReports->count();
                                        @endphp
                                        <div class="detail-file-item mb-0 bg-white">
                                            <div class="text-truncate me-2" style="font-size: 0.82rem;">
                                                <i class="bi bi-folder2-open text-primary me-1"></i>
                                                <span class="fw-semibold text-dark">Proposal, TOR, Pendukung &amp; Laporan:</span>
                                                <span class="badge {{ $sideExtraCount > 0 ? 'badge-soft-primary border border-primary-subtle' : 'badge-soft-secondary border' }} ms-1" style="font-size: 0.75rem;">{{ $sideExtraCount }} Berkas</span>
                                            </div>
                                            <button type="button" class="btn btn-link p-0 text-primary fw-semibold text-decoration-none text-nowrap" style="font-size: 0.78rem;" onclick="document.getElementById('tab-docs-btn')?.click();">
                                                Lihat Semua &rarr;
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- KARTU 2: AKTIVITAS TERAKHIR -->
                                <div class="detail-card mb-0">
                                    <div class="card-header d-flex justify-content-between align-items-center">
                                        <div class="detail-card-title">
                                            <i class="bi bi-clock-history text-primary"></i> Aktivitas Terakhir
                                        </div>
                                        @if ($currentDoc->auditTrails->isNotEmpty())
                                            <button type="button" class="btn btn-link p-0 text-primary text-decoration-none fw-semibold" style="font-size: 0.76rem;" onclick="document.getElementById('tab-audit-btn')?.click();">
                                                Detail Audit ({{ $currentDoc->auditTrails->count() }}) &rarr;
                                            </button>
                                        @endif
                                    </div>
                                    <div class="card-body">
                                        @php
                                            $recentTrails = $currentDoc->auditTrails->sortByDesc('id')->take(5);
                                        @endphp

                                        @if ($recentTrails->isNotEmpty())
                                            <div class="detail-timeline">
                                                @foreach ($recentTrails as $rIdx => $rTrail)
                                                    @php
                                                        $dotColor = match($rTrail->event) {
                                                            'ACTIVATE', 'VERIFY' => '#22c55e',
                                                            'SUBMIT' => '#3b82f6',
                                                            'RETURN_TO_DRAFT', 'TRIGGER_WARNING', 'DELETE_ATTACHMENT' => '#d97706',
                                                            'CANCEL', 'EXPIRE' => '#ef4444',
                                                            default => '#3b82f6'
                                                        };
                                                        $dotIcon = match($rTrail->event) {
                                                            'ACTIVATE' => 'bi-check',
                                                            'VERIFY' => 'bi-shield-check',
                                                            'SUBMIT' => 'bi-send',
                                                            'RETURN_TO_DRAFT' => 'bi-arrow-return-left',
                                                            'UPLOAD_FILE' => 'bi-cloud-upload',
                                                            'RECORD_ACTIVITY' => 'bi-calendar-check',
                                                            'UPDATE_INFO' => 'bi-pencil',
                                                            default => 'bi-circle'
                                                        };
                                                    @endphp
                                                    <div class="detail-timeline-item">
                                                        <div class="detail-timeline-dot" style="background-color: {{ $dotColor }};">
                                                            <i class="bi {{ $dotIcon }}"></i>
                                                        </div>
                                                        <div class="detail-timeline-note" title="{{ $rTrail->notes ?: $rTrail->event }}">{{ $rTrail->notes ?: $rTrail->event }}</div>
                                                        <div class="detail-timeline-meta">oleh {{ $rTrail->actor }} ({{ $rTrail->role }}) &bull; {{ $rTrail->timestamp_wita }}</div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-center py-3 text-muted small">
                                                <i class="bi bi-clock-history d-block fs-5 mb-1"></i>
                                                Belum ada rekaman aktivitas audit pada dokumen ini.
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                </div>

                            </div>

                            <!-- KARTU 3: DOKUMEN TURUNAN (FULL WIDTH UNTUK KESEIMBANGAN KOLOM) -->
                            <div class="col-12">
                                <div class="card detail-card mb-0">
                                    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div class="detail-card-title">
                                            <i class="bi bi-layers text-primary"></i> Dokumen Turunan
                                            <span class="badge rounded-pill fw-semibold px-2.5 py-0.5" style="background-color: #e0e7ff; color: #3730a3; font-size: 0.75rem;">
                                                {{ $childDocs->count() }} Dokumen
                                            </span>
                                        </div>
                                        @if ($currentDoc->doc_type !== 'IA' && $canDeriveChild)
                                            <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => $currentDoc->doc_type === 'MoU' ? 'MoA / PKS' : 'IA']) }}" class="btn btn-outline-primary btn-sm py-1 px-2.5 fw-semibold" style="font-size: 0.78rem; min-height: 32px; display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="bi bi-plus-lg"></i> Tambah {{ $currentDoc->doc_type === 'MoU' ? 'MoA / IA' : 'IA' }}
                                            </a>
                                        @endif
                                    </div>
                                    <div class="card-body p-0">
                                        @if ($currentDoc->doc_type === 'IA')
                                            <div class="p-4 text-center text-muted">
                                                <i class="bi bi-shield-check text-success fs-4 d-block mb-1"></i>
                                                <div class="fw-semibold text-dark" style="font-size: 0.88rem;">Naskah IA merupakan Dokumen Tingkat Operasional Terakhir</div>
                                                <div style="font-size: 0.82rem;">Tidak menerbitkan turunan hukum lagi. Seluruh realisasi kegiatan dicatat langsung pada <strong>Tab Pelaksanaan (IKU 6)</strong>.</div>
                                            </div>
                                        @else
                                            <div class="table-responsive border-0 shadow-none mb-0">
                                                <table class="table detail-data-table table-hover align-middle mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th class="text-center" style="width: 48px;">No.</th>
                                                            <th>Judul dan Nomor Dokumen</th>
                                                            <th class="text-center" style="width: 110px;">Jenis</th>
                                                            <th>Unit Pelaksana</th>
                                                            <th class="text-center" style="width: 145px;">Status</th>
                                                            <th class="text-center" style="width: 96px;">Aksi</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($childDocs as $cIdx => $cDoc)
                                                            <tr>
                                                                <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                                                <td>
                                                                    <div class="fw-bold text-dark">{{ $cDoc->title ?: 'Dokumen Turunan' }}</div>
                                                                    <small class="text-secondary font-monospace" style="font-size: 0.76rem;">{{ $cDoc->doc_number ?: $cDoc->doc_id }}</small>
                                                                </td>
                                                                <td class="text-center">
                                                                    @if (stripos($cDoc->doc_type, 'MoA') !== false)
                                                                        <span class="badge rounded-pill fw-semibold px-2.5 py-1" style="background-color: #e0f2fe; color: #0c4a6e; font-size: 0.75rem;">MoA / PKS</span>
                                                                    @else
                                                                        <span class="badge rounded-pill fw-semibold px-2.5 py-1" style="background-color: #dcfce7; color: #116944; font-size: 0.75rem;">IA</span>
                                                                    @endif
                                                                </td>
                                                                <td class="text-secondary">{{ $cDoc->unit }}</td>
                                                                <td class="text-center">
                                                                    <span class="badge {{ $stepperList[$cDoc->status][1] ?? 'bg-secondary text-white' }} rounded-pill px-2.5 py-1" style="font-size: 0.75rem;" title="Status Sistem: {{ $cDoc->status }}">
                                                                        {{ $mapStatusIndo($cDoc->status) }}
                                                                    </span>
                                                                </td>
                                                                <td class="text-center text-nowrap">
                                                                    <a href="{{ route('simkerma.index', ['menu' => $detailOriginMenu, 'view' => 'detail', 'doc' => $cDoc->doc_id]) }}" class="btn btn-light border btn-sm shadow-2xs d-inline-flex align-items-center justify-content-center" style="min-width: 32px; min-height: 32px;" title="Lihat Detail">
                                                                        <i class="bi bi-eye"></i>
                                                                    </a>
                                                                    <div class="dropdown d-inline-block">
                                                                        <button class="btn btn-light border btn-sm shadow-2xs dropdown-toggle dropdown-toggle-no-caret d-inline-flex align-items-center justify-content-center" style="min-width: 32px; min-height: 32px;" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Opsi Lainnya">
                                                                            <i class="bi bi-three-dots"></i>
                                                                        </button>
                                                                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 small py-1">
                                                                            <li><a class="dropdown-item py-1.5 px-3" href="{{ route('simkerma.index', ['menu' => $detailOriginMenu, 'view' => 'detail', 'doc' => $cDoc->doc_id]) }}"><i class="bi bi-eye me-1.5"></i> Detail Dokumen</a></li>
                                                                            <li><a class="dropdown-item py-1.5 px-3" href="{{ route('simkerma.verify', ['reg_id' => $cDoc->reg_id]) }}" target="_blank"><i class="bi bi-qr-code-scan me-1.5"></i> Verifikasi QR</a></li>
                                                                        </ul>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="6" class="text-center text-secondary py-3">
                                                                    Belum ada dokumen turunan terdaftar.
                                                                    @if ($canDeriveChild)
                                                                        <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => $currentDoc->doc_type === 'MoU' ? 'MoA / PKS' : 'IA']) }}" class="fw-semibold text-primary text-decoration-none ms-1">Tambah sekarang &rarr;</a>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- TAB 2: DOKUMEN & LAMPIRAN DETAIL -->
                    <div class="tab-pane fade" id="tab-docs-pane" role="tabpanel">
                        <div class="detail-card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="detail-card-title"><i class="bi bi-files text-primary"></i> Manajemen Berkas &amp; Pratinjau Naskah {{ $currentDoc->doc_type }}</div>
                                    <div class="text-muted mt-1" style="font-size: 0.78rem;">Unggah atau periksa draf pengajuan serta naskah asli bertandatangan basah/elektronik</div>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold py-1.5 px-3" style="font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#uploadDocModal_{{ $currentDoc->id }}">
                                    <i class="bi bi-upload me-1"></i> Unggah Berkas Baru
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <!-- Kolom 1: Draf Naskah Pengusul -->
                                    <div class="col-lg-6">
                                        @php
                                            $tabDraftPdfOk = $currentDoc->draft_file && file_exists(public_path($currentDoc->draft_file));
                                            $tabDraftDocxOk = $currentDoc->docx_path && file_exists(public_path($currentDoc->docx_path));
                                        @endphp
                                        <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <h6 class="fw-bold text-dark mb-0" style="font-size: 0.88rem;"><i class="bi bi-file-earmark-pdf text-danger me-1"></i>Naskah Draf Pengusul</h6>
                                                    @if ($tabDraftPdfOk || $tabDraftDocxOk)
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.74rem;">Tersedia</span>
                                                    @else
                                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1" style="font-size: 0.74rem;">Belum Diunggah</span>
                                                    @endif
                                                </div>
                                                @if ($tabDraftPdfOk)
                                                    <div class="detail-pdf-frame mb-2">
                                                        <iframe src="{{ asset($currentDoc->draft_file) }}" title="Preview Draf {{ $currentDoc->doc_type }}"></iframe>
                                                    </div>
                                                @elseif ($tabDraftDocxOk)
                                                    <div class="text-muted py-5 text-center small border rounded-3 bg-white mb-2">
                                                        <i class="bi bi-file-earmark-word-fill text-primary fs-2 d-block mb-1"></i>
                                                        <strong class="text-dark d-block">{{ basename($currentDoc->docx_path) }}</strong>
                                                        <small class="text-muted">Berkas Word (.docx) tersedia untuk diunduh.</small>
                                                    </div>
                                                @else
                                                    <div class="text-muted py-5 text-center small border rounded-3 bg-white mb-2">
                                                        <i class="bi bi-file-earmark-x text-secondary fs-3 d-block mb-1"></i>
                                                        Berkas naskah draf belum diunggah.
                                                    </div>
                                                @endif
                                            </div>
                                            @if ($tabDraftPdfOk || $tabDraftDocxOk)
                                                <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                                                    @if ($tabDraftPdfOk)
                                                        <a href="{{ asset($currentDoc->draft_file) }}" target="_blank" class="btn btn-outline-secondary btn-sm py-1 px-2.5" style="font-size: 0.78rem;"><i class="bi bi-box-arrow-up-right me-1"></i>Buka Tab Baru</a>
                                                        <a href="{{ asset($currentDoc->draft_file) }}" download class="btn btn-secondary btn-sm py-1 px-2.5" style="font-size: 0.78rem;"><i class="bi bi-download me-1"></i>Unduh PDF</a>
                                                    @endif
                                                    @if ($tabDraftDocxOk)
                                                        <a href="{{ asset($currentDoc->docx_path) }}" download class="btn btn-outline-primary btn-sm py-1 px-2.5" style="font-size: 0.78rem;"><i class="bi bi-file-earmark-word me-1"></i>Unduh DOCX</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Kolom 2: Naskah Final Bertandatangan Resmi -->
                                    <div class="col-lg-6">
                                        <div class="p-3 border rounded-3 bg-light h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <h6 class="fw-bold text-dark mb-0" style="font-size: 0.88rem;"><i class="bi bi-file-earmark-check text-success me-1"></i>Naskah Final Bertandatangan</h6>
                                                    @if ($currentDoc->signed_file && file_exists(public_path($currentDoc->signed_file)))
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.74rem;">Sah &amp; Bertandatangan</span>
                                                    @else
                                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1" style="font-size: 0.74rem;">Menunggu Naskah Final</span>
                                                    @endif
                                                </div>
                                                @if ($currentDoc->signed_file && file_exists(public_path($currentDoc->signed_file)))
                                                    <div class="detail-pdf-frame mb-2">
                                                        <iframe src="{{ asset($currentDoc->signed_file) }}" title="Preview Naskah Final {{ $currentDoc->doc_type }}"></iframe>
                                                    </div>
                                                @else
                                                    <div class="text-muted py-5 text-center small border rounded-3 bg-white mb-2">
                                                        <i class="bi bi-patch-exclamation detail-step-warning-text fs-3 d-block mb-1"></i>
                                                        Naskah bertandatangan belum diunggah.<br><small class="text-muted">Diunggah saat verifikasi final atau aktivasi naskah resmi.</small>
                                                    </div>
                                                @endif
                                            </div>
                                            @if ($currentDoc->signed_file && file_exists(public_path($currentDoc->signed_file)))
                                                <div class="d-flex gap-2 pt-2 border-top">
                                                    <a href="{{ asset($currentDoc->signed_file) }}" target="_blank" class="btn btn-outline-success btn-sm py-1 px-2.5" style="font-size: 0.78rem;"><i class="bi bi-box-arrow-up-right me-1"></i>Buka Tab Baru</a>
                                                    <a href="{{ asset($currentDoc->signed_file) }}" download class="btn btn-success btn-sm py-1 px-2.5" style="font-size: 0.78rem;"><i class="bi bi-download me-1"></i>Unduh PDF</a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Bagian Bawah Tab 2: Proposal, Rencana Kegiatan, Dokumen Pendukung & Laporan Pelaksanaan -->
                                @php
                                    $detailExtraReports = $currentDoc->activities->filter(fn($a) => !empty($a->evidence_file) && !$currentDoc->attachments->contains('file_path', $a->evidence_file));
                                @endphp
                                <div class="mt-3 pt-3 border-top">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.88rem;">
                                            <i class="bi bi-paperclip text-primary me-1"></i> Proposal, Rencana Kegiatan, Dokumen Pendukung &amp; Laporan Pelaksanaan
                                        </h6>
                                        <span class="badge bg-light text-dark border py-1 px-2" style="font-size: 0.75rem;">{{ $currentDoc->attachments->count() + $detailExtraReports->count() }} Berkas</span>
                                    </div>
                                    @if ($currentDoc->attachments->isNotEmpty() || $detailExtraReports->isNotEmpty())
                                        <div class="table-responsive border rounded-3">
                                            <table class="detail-data-table table-hover align-middle mb-0">
                                                <thead>
                                                    <tr>
                                                        <th style="width: 185px;">Kategori</th>
                                                        <th>Judul &amp; Nama Berkas</th>
                                                        <th class="text-center" style="width: 145px;">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($currentDoc->attachments as $att)
                                                        @php
                                                            $attBadge = match($att->category) {
                                                                'PROPOSAL' => 'bg-info-subtle text-info-emphasis border-info-subtle',
                                                                'RENCANA_KEGIATAN' => 'bg-primary-subtle text-primary border-primary-subtle',
                                                                'LAPORAN_PELAKSANAAN' => 'bg-success-subtle text-success border-success-subtle',
                                                                default => 'bg-secondary-subtle text-secondary border-secondary-subtle',
                                                            };
                                                        @endphp
                                                        <tr>
                                                            <td><span class="badge border {{ $attBadge }} py-1 px-2" style="font-size: 0.74rem;">{{ $att->category_label }}</span></td>
                                                            <td>
                                                                <div class="fw-bold text-dark" style="font-size: 0.84rem;">{{ $att->title ?: $att->original_name }}</div>
                                                                <div class="text-muted" style="font-size: 0.75rem;">
                                                                    {{ $att->original_name }}
                                                                    @if ($att->file_size)
                                                                        &bull; {{ $att->file_size >= 1048576 ? round($att->file_size / 1048576, 1) . ' MB' : round($att->file_size / 1024, 0) . ' KB' }}
                                                                    @endif
                                                                    @if ($att->uploaded_by)
                                                                        &bull; oleh {{ $att->uploaded_by }}
                                                                    @endif
                                                                </div>
                                                            </td>
                                                            <td class="text-center text-nowrap">
                                                                <a href="{{ asset($att->file_path) }}" target="_blank" class="btn btn-outline-secondary btn-sm py-1 px-2" title="Lihat"><i class="bi bi-eye"></i></a>
                                                                <a href="{{ asset($att->file_path) }}" download class="btn btn-secondary btn-sm py-1 px-2" title="Unduh"><i class="bi bi-download"></i></a>
                                                                <form method="POST" action="{{ route('simkerma.delete-attachment') }}" class="d-inline" onsubmit="return confirm('Hapus berkas lampiran ini?');">
                                                                    @csrf
                                                                    <input type="hidden" name="attachment_id" value="{{ $att->id }}">
                                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2" title="Hapus"><i class="bi bi-trash3"></i></button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    @foreach ($detailExtraReports as $dRep)
                                                        @php $dRepExists = file_exists(public_path($dRep->evidence_file)) && is_file(public_path($dRep->evidence_file)); @endphp
                                                        <tr>
                                                            <td><span class="badge border bg-success-subtle text-success border-success-subtle py-1 px-2" style="font-size: 0.74rem;">Laporan Pelaksanaan</span></td>
                                                            <td>
                                                                <div class="fw-bold text-dark" style="font-size: 0.84rem;">{{ $dRep->activity_name }}</div>
                                                                <div class="text-muted" style="font-size: 0.75rem;">{{ basename($dRep->evidence_file) }} &bull; Status: {{ $dRep->execution_status }}</div>
                                                            </td>
                                                            <td class="text-center text-nowrap">
                                                                @if ($dRepExists)
                                                                    <a href="{{ asset($dRep->evidence_file) }}" target="_blank" class="btn btn-outline-success btn-sm py-1 px-2" title="Lihat"><i class="bi bi-eye"></i></a>
                                                                    <a href="{{ asset($dRep->evidence_file) }}" download class="btn btn-success btn-sm py-1 px-2" title="Unduh"><i class="bi bi-download"></i></a>
                                                                @else
                                                                    <span class="text-muted fst-italic" style="font-size: 0.75rem;">Arsip Nama Berkas</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <div class="text-muted text-center py-3 border rounded-3 bg-light small">
                                            Belum ada lampiran proposal, rencana kegiatan, dokumen pendukung, atau laporan pelaksanaan. Klik tombol <strong>Unggah Berkas Baru</strong> di atas untuk menambahkan.
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: DOKUMEN TURUNAN DETAIL -->
                    <div class="tab-pane fade" id="tab-deriv-pane" role="tabpanel">
                        <div class="detail-card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="detail-card-title">Daftar Dokumen Turunan {{ $currentDoc->doc_type === 'MoU' ? '(MoA & IA)' : ($currentDoc->doc_type === 'IA' ? '(Pelaksanaan Operasional)' : '(IA)') }}</div>
                                    <div class="text-muted mt-1" style="font-size: 0.78rem;">Naskah turunan pelaksanaan yang berinduk secara hukum ke dokumen {{ $currentDoc->doc_type }} ini</div>
                                </div>
                                @if ($currentDoc->doc_type === 'MoU')
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => 'MoA / PKS']) }}" class="btn btn-primary btn-sm fw-semibold py-1.5 px-3" style="font-size: 0.8rem;">
                                            <i class="bi bi-plus-lg me-1"></i> + Tambah MoA / PKS
                                        </a>
                                        <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => 'IA']) }}" class="btn btn-success btn-sm fw-semibold py-1.5 px-3" style="font-size: 0.8rem;">
                                            <i class="bi bi-plus-lg me-1"></i> + Tambah IA
                                        </a>
                                    </div>
                                @elseif ($currentDoc->doc_type !== 'IA')
                                    <div class="d-flex gap-2">
                                        <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new_derive', 'parent_id' => $currentDoc->doc_id, 'derive_type' => 'IA']) }}" class="btn btn-success btn-sm fw-semibold py-1.5 px-3" style="font-size: 0.8rem;">
                                            <i class="bi bi-plus-lg me-1"></i> + Tambah IA (Implementation)
                                        </a>
                                    </div>
                                @endif
                            </div>
                            <div class="card-body">
                                @if ($currentDoc->doc_type === 'IA')
                                    <div class="text-center py-4 bg-light rounded-3 border">
                                        <i class="bi bi-shield-check text-success fs-2 mb-2 d-inline-block"></i>
                                        <h6 class="fw-bold text-dark mb-1">Dokumen Tingkat Operasional Terakhir (Implementation Arrangement)</h6>
                                        <p class="text-muted mx-auto mb-3" style="max-width: 580px; font-size: 0.84rem;">
                                            Sesuai regulasi tata kelola kerja sama perguruan tinggi, dokumen <strong>Implementation Arrangement (IA)</strong> berada di tingkat Program Studi/Laboratorium dan tidak memiliki naskah turunan hukum lebih lanjut. Seluruh implementasi riil dicatat sebagai <strong>Catatan Pelaksanaan Kegiatan (IKU 6)</strong> pada tab di samping.
                                        </p>
                                        <button type="button" class="btn btn-primary btn-sm fw-semibold px-3 py-1.5" onclick="document.getElementById('tab-act-btn').click();">
                                            <i class="bi bi-list-task me-1"></i> Lihat Tab Pelaksanaan Kegiatan
                                        </button>
                                    </div>
                                @elseif ($childDocs->isNotEmpty())
                                    <div class="table-responsive border rounded-3">
                                        <table class="detail-data-table table-hover align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="text-center" style="width: 48px;">No.</th>
                                                    <th class="text-center" style="width: 105px;">Jenis</th>
                                                    <th>Judul dan Nomor Dokumen</th>
                                                    <th>Unit Pelaksana</th>
                                                    <th>Mitra</th>
                                                    <th class="text-center" style="width: 125px;">Status</th>
                                                    <th class="text-center" style="width: 88px;">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($childDocs as $cIdx => $cDoc)
                                                    <tr>
                                                        <td class="text-center text-muted">{{ $cIdx + 1 }}</td>
                                                        <td class="text-center">
                                                            @if (stripos($cDoc->doc_type, 'MoA') !== false)
                                                                <span class="badge rounded-pill fw-semibold px-2 py-1" style="background-color: #e0f2fe; color: #0284c7; font-size: 0.74rem;">MoA / PKS</span>
                                                            @else
                                                                <span class="badge rounded-pill fw-semibold px-2 py-1" style="background-color: #dcfce7; color: #16a34a; font-size: 0.74rem;">IA</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="fw-bold text-dark">{{ $cDoc->title ?: 'Dokumen Turunan' }}</div>
                                                            <div class="text-muted font-monospace" style="font-size: 0.75rem;">{{ $cDoc->doc_number ?: $cDoc->doc_id }}</div>
                                                        </td>
                                                        <td class="text-secondary">{{ $cDoc->unit }}</td>
                                                        <td class="text-dark">{{ $cDoc->partner_name }}</td>
                                                        <td class="text-center">
                                                            <span class="badge {{ $stepperList[$cDoc->status][1] ?? 'bg-secondary' }} px-2 py-1" style="font-size: 0.74rem;">
                                                                {{ $cDoc->status }}
                                                            </span>
                                                        </td>
                                                        <td class="text-center">
                                                            <a href="{{ route('simkerma.index', ['menu' => $detailOriginMenu, 'view' => 'detail', 'doc' => $cDoc->doc_id]) }}" class="btn btn-outline-primary btn-sm py-1 px-2" style="font-size: 0.78rem;">
                                                                Detail
                                                            </a>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center py-4 bg-light rounded-3 border">
                                        <i class="bi bi-diagram-3 text-muted fs-3"></i>
                                        <div class="fw-semibold text-dark mt-1">Belum Ada Dokumen Turunan Terdaftar</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">Gunakan tombol di atas untuk menambahkan perjanjian kerja sama turunan ({{ $currentDoc->doc_type === 'MoU' ? 'MoA / IA' : 'IA' }})</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: PELAKSANAAN KEGIATAN -->
                    <div class="tab-pane fade" id="tab-act-pane" role="tabpanel">
                        <div class="detail-card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="detail-card-title"><i class="bi bi-calendar2-check text-primary"></i> Catatan Pelaksanaan Kerja Sama (IKU 6)</div>
                                    <div class="text-muted mt-1" style="font-size: 0.78rem;">Kegiatan riil operasional yang mengimplementasikan naskah {{ $currentDoc->doc_type }} ini</div>
                                </div>
                                <button type="button" class="btn btn-primary btn-sm fw-semibold py-1.5 px-3" style="font-size: 0.8rem;" data-bs-toggle="modal" data-bs-target="#createActivityModal_{{ $currentDoc->id }}">
                                    <i class="bi bi-plus-lg me-1"></i> Catat Kegiatan Baru
                                </button>
                            </div>
                            <div class="card-body">
                                @if ($currentDoc->activities->isNotEmpty())
                                    <div class="table-responsive border rounded-3">
                                        <table class="detail-data-table table-hover align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th class="text-center" style="width: 48px;">No.</th>
                                                    <th>Nama Kegiatan Pelaksanaan</th>
                                                    <th style="width: 145px;">Jadwal</th>
                                                    <th style="width: 160px;">Target &amp; Realisasi</th>
                                                    <th>Pihak Terlibat &amp; Luaran (IKU 6)</th>
                                                    <th class="text-center" style="width: 125px;">Bukti &amp; Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($currentDoc->activities as $actIdx => $act)
                                                    <tr>
                                                        <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                                        <td>
                                                            <div class="fw-bold text-dark">{{ $act->activity_name }}</div>
                                                            @if ($act->budget_info && $act->budget_info !== '-')
                                                                <div class="text-muted mt-1" style="font-size: 0.75rem;"><i class="bi bi-cash-coin me-1"></i>{{ $act->budget_info }}</div>
                                                            @endif
                                                            @if ($act->notes)
                                                                <div class="text-muted mt-1" style="font-size: 0.75rem;">{{ $act->notes }}</div>
                                                            @endif
                                                        </td>
                                                        <td class="text-nowrap">
                                                            <div>{{ $act->schedule_start ?: '-' }}</div>
                                                            @if ($act->schedule_end)
                                                                <div class="text-muted" style="font-size: 0.75rem;">s/d {{ $act->schedule_end }}</div>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="text-muted" style="font-size: 0.78rem;">Target: <strong class="text-dark">{{ $act->target_qty ?: '-' }}</strong></div>
                                                            <div class="text-muted" style="font-size: 0.78rem;">Realisasi: <strong class="text-success">{{ $act->realized_qty ?: '-' }}</strong></div>
                                                        </td>
                                                        <td>
                                                            <div class="text-secondary" style="font-size: 0.78rem;">{{ $act->parties_involved ?: '-' }}</div>
                                                            <div class="text-dark fw-medium mt-1" style="font-size: 0.78rem;"><i class="bi bi-award text-primary me-1"></i>{{ $act->outputs ?: '-' }}</div>
                                                        </td>
                                                        <td class="text-center">
                                                            @php
                                                                $actBadge = match($act->execution_status) {
                                                                    'SELESAI' => 'bg-success-subtle text-success border border-success-subtle',
                                                                    'SEDANG_BERJALAN' => 'bg-primary-subtle text-primary border border-primary-subtle',
                                                                    'BELUM_DIMULAI' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                                                                    'TERTUNDA', 'TERKENDALA' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                                                    'DIBATALKAN' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                                                    default => 'bg-secondary-subtle text-secondary border border-secondary-subtle'
                                                                };
                                                                $actEvOk = !empty($act->evidence_file) && file_exists(public_path($act->evidence_file)) && is_file(public_path($act->evidence_file));
                                                                $actPhOk = !empty($act->evidence_photos) && file_exists(public_path($act->evidence_photos)) && is_file(public_path($act->evidence_photos));
                                                            @endphp
                                                            <span class="badge {{ $actBadge }} px-2 py-1 d-inline-block mb-1" style="font-size: 0.72rem;">{{ $act->execution_status }}</span>
                                                            @if ($actEvOk || $actPhOk)
                                                                <div class="d-flex justify-content-center gap-1 mt-1">
                                                                    @if ($actEvOk)
                                                                        <a href="{{ asset($act->evidence_file) }}" target="_blank" class="btn btn-light border btn-sm py-1 px-2" title="Buka Laporan Pelaksanaan"><i class="bi bi-file-earmark-text text-primary"></i></a>
                                                                    @endif
                                                                    @if ($actPhOk)
                                                                        <a href="{{ asset($act->evidence_photos) }}" target="_blank" class="btn btn-light border btn-sm py-1 px-2" title="Buka Dokumentasi / Sertifikat"><i class="bi bi-image text-success"></i></a>
                                                                    @endif
                                                                </div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center py-4 bg-light rounded-3 border">
                                        <i class="bi bi-calendar-x text-muted fs-3"></i>
                                        <div class="fw-semibold text-dark mt-1">Belum Ada Catatan Pelaksanaan</div>
                                        <div class="text-muted" style="font-size: 0.78rem;">Klik tombol "Catat Kegiatan Baru" untuk merekam implementasi Tri Dharma perguruan tinggi yang merujuk pada naskah ini.</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- TAB 5: RIWAYAT & AUDIT DETAIL -->
                    <div class="tab-pane fade" id="tab-audit-pane" role="tabpanel">
                        <div class="detail-card mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="detail-card-title"><i class="bi bi-shield-lock text-primary"></i> Jejak Audit Relasional FSM (Immutable Audit Trail)</div>
                                    <div class="text-muted mt-1" style="font-size: 0.78rem;">Catatan mutlak setiap transisi status dan aksi pejabat berwenang di Universitas Parna Raya (UNIPAR)</div>
                                </div>
                                <span class="badge bg-light text-dark border font-monospace py-1 px-2.5" style="font-size: 0.78rem;">
                                    Total: {{ $currentDoc->auditTrails->count() }} Rekaman
                                </span>
                            </div>
                            <div class="card-body">
                                @if ($currentDoc->auditTrails->isNotEmpty())
                                    <div class="table-responsive border rounded-3">
                                        <table class="detail-data-table table-striped align-middle mb-0">
                                            <thead class="detail-thead-dark">
                                                <tr>
                                                    <th class="text-center" style="width: 48px;">#</th>
                                                    <th style="width: 165px;">Waktu (WITA)</th>
                                                    <th style="width: 195px;">Aktor &amp; Peran</th>
                                                    <th style="width: 225px;">Event &amp; Transisi Status</th>
                                                    <th>Catatan Verifikasi / Disposisi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($currentDoc->auditTrails->sortByDesc('id') as $aIdx => $trail)
                                                    <tr>
                                                        <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                                        <td class="font-monospace text-nowrap" style="font-size: 0.78rem;">{{ $trail->timestamp_wita }}</td>
                                                        <td>
                                                            <div class="fw-bold text-dark">{{ $trail->actor }}</div>
                                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle py-0 px-1.5 mt-1" style="font-size: 0.72rem;">{{ $trail->role }}</span>
                                                        </td>
                                                        <td>
                                                            <div class="mb-1">
                                                                <span class="badge bg-primary text-white font-monospace py-1 px-2" style="font-size: 0.72rem;">{{ $trail->event }}</span>
                                                            </div>
                                                            <div class="d-flex align-items-center gap-1 flex-wrap" style="font-size: 0.72rem;">
                                                                <span class="badge bg-light text-dark border">{{ $trail->from_status }}</span>
                                                                <i class="bi bi-arrow-right text-muted"></i>
                                                                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $trail->to_status }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="text-secondary">{{ $trail->notes ?: '-' }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center py-4 bg-light rounded-3 border">
                                        <i class="bi bi-clock-history text-muted fs-3"></i>
                                        <div class="fw-semibold text-dark mt-1">Belum Ada Rekaman Jejak Audit</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            <!-- ===================================================================================== -->
            <!-- MODAL EDIT INFORMASI UMUM DOKUMEN (SESUAI FIELD PENGAJUAN AWAL)                      -->
            <!-- ===================================================================================== -->
            @php
                $unitOptions = [
                    'Biro Kerja Sama & Urusan Internasional (BKUI)',
                    'Program Studi Teknik Informatika',
                    'Program Studi Sistem Informasi',
                    'Program Studi Sistem Komputer',
                    'Program Studi Bisnis Digital',
                    'Program Studi Kewirausahaan',
                    'Program Studi Hukum Bisnis',
                    'Fakultas Ilmu Komputer',
                    'Fakultas Ekonomi dan Bisnis',
                    'LPPM',
                    'Biro Administrasi Akademik & Kemahasiswaan',
                    'Rektorat'
                ];

                $categoryOptions = [
                    'Perguruan Tinggi',
                    'Perguruan Tinggi Dalam Negeri',
                    'Perguruan Tinggi Luar Negeri',
                    'DUDI / Swasta',
                    'BUMN',
                    'BUMN / BUMD',
                    'Instansi Pemerintah',
                    'Lembaga Keagamaan / Komunitas',
                    'Organisasi Non-Profit / NGO',
                    'Kesehatan',
                    'Lainnya'
                ];

                preg_match('/(\d+)/', (string)($currentDoc->validity ?? ''), $vMatch);
                $currentValYears = isset($vMatch[1]) ? (int)$vMatch[1] : '';
            @endphp
            <div class="modal fade" id="editInfoModal_{{ $currentDoc->id }}" tabindex="-1" aria-labelledby="editInfoModalLabel_{{ $currentDoc->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header py-2.5 px-3 bg-light border-bottom">
                            <div>
                                <h6 class="modal-title fw-bold text-dark mb-0" id="editInfoModalLabel_{{ $currentDoc->id }}">
                                    <i class="bi bi-pencil-square text-primary me-1.5"></i> Edit Informasi Kerja Sama
                                </h6>
                                <div class="text-muted small" style="font-size: 0.72rem;">
                                    Sesuaikan data dokumen {{ $currentDoc->doc_number && $currentDoc->doc_number !== '-' ? $currentDoc->doc_number : $currentDoc->doc_id }} agar tetap sinkron dengan draf pengajuan.
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" action="{{ route('simkerma.update-document') }}" class="d-flex flex-column overflow-hidden flex-grow-1" style="min-height: 0;">
                            @csrf
                            <input type="hidden" name="doc_id" value="{{ $currentDoc->doc_id }}">
                            <div class="modal-body p-3.5 small">
                                @if ($isFrozenUi)
                                    <div class="alert alert-warning py-2 px-3 small mb-3 d-flex align-items-start gap-2 border-warning-subtle">
                                        <i class="bi bi-lock-fill text-warning-emphasis fs-5 mt-0.5"></i>
                                        <div>
                                            <strong>Proteksi Freeze Text Aktif ({{ $currentDoc->status }}):</strong>
                                            Identitas legal (Jenis Dokumen, Nomor Naskah, dan Nama Mitra) dikunci oleh sistem untuk peran <code>{{ $activeRole }}</code>. Hubungi <strong>ADMIN / MASTER</strong> jika perlu mengubah substansi legal.
                                        </div>
                                    </div>
                                @endif

                                <!-- 0. JENIS DOKUMEN & INDUK DOKUMEN -->
                                <div class="row g-2 mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                            Jenis Dokumen Kerja Sama : <span class="text-danger">*</span>
                                        </label>
                                        <select name="doc_type" id="edit_doc_type_{{ $currentDoc->id }}" class="form-select form-select-sm {{ $isFrozenUi ? 'bg-light' : '' }}" {{ $isFrozenUi ? 'disabled' : 'required' }} onchange="toggleEditParent_{{ $currentDoc->id }}()">
                                            <option value="MoU" {{ $currentDoc->doc_type === 'MoU' ? 'selected' : '' }}>MoU (Memorandum of Understanding / Universitas)</option>
                                            <option value="MoA / PKS" {{ stripos($currentDoc->doc_type, 'MoA') !== false ? 'selected' : '' }}>MoA / PKS (Perjanjian Kerja Sama / Fakultas)</option>
                                            <option value="IA" {{ $currentDoc->doc_type === 'IA' ? 'selected' : '' }}>IA (Implementation Arrangement / Prodi)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6" id="edit_parent_box_{{ $currentDoc->id }}" style="{{ $currentDoc->doc_type === 'MoU' ? 'display: none;' : '' }}">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                            Dokumen Induk (Rujukan Payung Hukum) :
                                        </label>
                                        <select name="parent_mou" class="form-select form-select-sm">
                                            <option value="">-- Naskah Mandiri / Tanpa Induk --</option>
                                            @foreach ($registeredMous as $rm)
                                                @if ($rm->id !== $currentDoc->id)
                                                    <option value="{{ $rm->doc_number ?: $rm->doc_id }}" {{ ($currentDoc->parent_mou === ($rm->doc_number ?: $rm->doc_id) || $currentDoc->parent_mou === $rm->doc_id || $currentDoc->parent_mou === $rm->doc_number) ? 'selected' : '' }}>
                                                        [{{ $rm->doc_type }}] {{ $rm->partner_name }} - No: {{ $rm->doc_number ?: $rm->doc_id }}
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <!-- 1. JUDUL / TOPIK KERJA SAMA -->
                                <div class="mb-3">
                                    <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                        Judul / Topik Kerja Sama : <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" name="title" class="form-control" value="{{ $currentDoc->title }}" required>
                                </div>

                                <!-- 2. IDENTITAS PIHAK PERTAMA (UNIPAR) -->
                                <div class="p-3 bg-light rounded-3 border mb-3">
                                    <div class="fw-bold text-dark mb-2 pb-1 border-bottom d-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                                        <i class="bi bi-building text-primary"></i> IDENTITAS PIHAK PERTAMA (UNIPAR)
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Unit Pengusul : <span class="text-danger">*</span>
                                            </label>
                                            <select name="unit" class="form-select form-select-sm" required>
                                                @foreach ($unitOptions as $u)
                                                    <option value="{{ $u }}" {{ $currentDoc->unit === $u ? 'selected' : '' }}>{{ $u }}</option>
                                                @endforeach
                                                @if (!in_array($currentDoc->unit, $unitOptions) && !empty($currentDoc->unit))
                                                    <option value="{{ $currentDoc->unit }}" selected>{{ $currentDoc->unit }}</option>
                                                @endif
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Penandatangan UNIPAR :
                                            </label>
                                            <input type="text" name="first_party_signer" class="form-control form-control-sm" value="{{ $currentDoc->first_party_signer }}" placeholder="Nama lengkap & gelar penandatangan UNIPAR">
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Jabatan Penandatangan :
                                            </label>
                                            <input type="text" name="first_party_position" class="form-control form-control-sm" value="{{ $currentDoc->first_party_position }}" placeholder="Contoh: Rektor, Dekan Fakultas Ilmu Komputer">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                PIC / Narahubung UNIPAR :
                                            </label>
                                            <input type="text" name="pic_first_party" class="form-control form-control-sm" value="{{ $currentDoc->pic_first_party }}" placeholder="Nama narahubung UNIPAR">
                                        </div>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Nomor Naskah UNIPAR : <span class="badge bg-white text-secondary border fw-normal">Opsional</span>
                                                @if ($isFrozenUi)
                                                    <i class="bi bi-lock-fill text-warning ms-1" title="Dibekukan (Freeze Text)"></i>
                                                @endif
                                            </label>
                                            <input type="text" name="doc_number" class="form-control form-control-sm font-monospace {{ $isFrozenUi ? 'bg-light' : '' }}" value="{{ (!empty($currentDoc->doc_number) && $currentDoc->doc_number !== '-') ? $currentDoc->doc_number : '' }}" placeholder="-" {{ $isFrozenUi ? 'readonly' : '' }}>
                                            <div class="text-muted" style="font-size: 0.68rem;">Kosongkan jika belum ada (dicatat sebagai '-')</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3. IDENTITAS PIHAK KEDUA (MITRA) -->
                                <div class="p-3 bg-light rounded-3 border mb-3">
                                    <div class="fw-bold text-dark mb-2 pb-1 border-bottom d-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                                        <i class="bi bi-briefcase text-primary"></i> IDENTITAS PIHAK KEDUA (MITRA)
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Kategori / Sektor Mitra : <span class="text-danger">*</span>
                                            </label>
                                            <select name="category" id="edit_category_{{ $currentDoc->id }}" class="form-select form-select-sm" required>
                                                @foreach ($categoryOptions as $cat)
                                                    <option value="{{ $cat }}" {{ ($currentDoc->partner_category === $cat) ? 'selected' : '' }}>{{ $cat }}</option>
                                                @endforeach
                                                @if (!in_array($currentDoc->partner_category, $categoryOptions) && !empty($currentDoc->partner_category))
                                                    <option value="{{ $currentDoc->partner_category }}" selected>{{ $currentDoc->partner_category }}</option>
                                                @endif
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-12">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Nama Lembaga Mitra : <span class="text-danger">*</span>
                                                @if ($isFrozenUi)
                                                    <i class="bi bi-lock-fill text-warning ms-1" title="Dibekukan (Freeze Text)"></i>
                                                @endif
                                            </label>
                                            <div class="{{ $isFrozenUi ? '' : 'hybrid-partner-combobox' }} position-relative">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text bg-white border-end-0">
                                                        <i class="partner-input-icon bi bi-mortarboard-fill text-primary fs-5"></i>
                                                    </span>
                                                    <input type="text" name="partner_name" id="edit_partner_name_{{ $currentDoc->id }}" class="form-control border-start-0 {{ $isFrozenUi ? 'bg-light' : 'smart-partner-input' }}" 
                                                           placeholder="Ketik nama kampus (contoh: Sam Ratulangi, ITB, Parna Raya)..." 
                                                           value="{{ $currentDoc->partner_name }}"
                                                           list="editPartnerDatalist_{{ $currentDoc->id }}"
                                                           autocomplete="off" {{ $isFrozenUi ? 'readonly' : 'required' }}>
                                                    @if (!$isFrozenUi)
                                                        <button class="btn btn-outline-secondary btn-clear-partner {{ empty($currentDoc->partner_name) ? 'd-none' : '' }}" type="button" title="Hapus / Reset Pilihan"><i class="bi bi-x-lg"></i></button>
                                                        <button class="btn btn-primary btn-sm px-3 fw-bold btn-open-quick-add" type="button" title="Tambah Mitra Baru ke Master Data">
                                                            <i class="bi bi-plus-lg me-1"></i> Tambah Mitra
                                                        </button>
                                                    @endif
                                                </div>
                                                <datalist id="editPartnerDatalist_{{ $currentDoc->id }}">
                                                    @foreach ($partners as $p)
                                                        <option value="{{ $p->name }}">{{ $p->category }} &bull; {{ $p->city ?: 'Manado' }}</option>
                                                    @endforeach
                                                </datalist>
                                                <!-- Floating Dropdown Suggestions -->
                                                <div class="partner-dropdown-menu shadow-lg bg-white border rounded mt-1 d-none position-absolute w-100" style="z-index: 1060; max-height: 280px; overflow-y: auto;"></div>
                                                <!-- Verified Info Banner -->
                                                <div class="partner-verified-info small mt-1.5 {{ empty($currentDoc->partner_name) ? 'd-none' : '' }}">
                                                    @if (!empty($currentDoc->partner_name))
                                                        <div class="alert alert-success py-1 px-2.5 small mb-0 d-inline-flex align-items-center gap-2 border shadow-sm" style="font-size: 0.72rem;">
                                                            <i class="bi bi-patch-check-fill text-success fs-6"></i>
                                                            <div>
                                                                <strong>Mitra Terpilih:</strong> {{ $currentDoc->partner_name }}
                                                                @if (!empty($currentDoc->partner_category))
                                                                    &bull; {{ $currentDoc->partner_category }}
                                                                @endif
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                                <!-- Helper Tools -->
                                                <div class="d-flex flex-wrap justify-content-between align-items-center mt-1">
                                                    <small class="partner-mode-desc text-muted"><i class="bi bi-database-check text-success me-1"></i>Direktori Resmi PDDikti Kemendikbudristek (4.650+ PT)</small>
                                                    <a href="javascript:void(0)" class="small text-decoration-none text-primary btn-toggle-manual"><i class="bi bi-pencil-square me-1"></i>Ketik Manual / Luar Negeri</a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Penandatangan Mitra :
                                            </label>
                                            <input type="text" name="second_party_signer" class="form-control form-control-sm" value="{{ $currentDoc->second_party_signer }}" placeholder="Nama lengkap & gelar penandatangan Mitra">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Jabatan Penandatangan :
                                            </label>
                                            <input type="text" name="second_party_position" class="form-control form-control-sm" value="{{ $currentDoc->second_party_position }}" placeholder="Contoh: Direktur Utama, Rektor, Kepala Dinas">
                                        </div>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                PIC / Narahubung Mitra :
                                            </label>
                                            <input type="text" name="pic_second_party" class="form-control form-control-sm" value="{{ $currentDoc->pic_second_party }}" placeholder="Nama narahubung Mitra">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Nomor Naskah Mitra : <span class="badge bg-white text-secondary border fw-normal">Opsional</span>
                                                @if ($isFrozenUi)
                                                    <i class="bi bi-lock-fill text-warning ms-1" title="Dibekukan (Freeze Text)"></i>
                                                @endif
                                            </label>
                                            <input type="text" name="partner_doc_number" class="form-control form-control-sm font-monospace {{ $isFrozenUi ? 'bg-light' : '' }}" value="{{ (!empty($currentDoc->partner_doc_number) && $currentDoc->partner_doc_number !== '-') ? $currentDoc->partner_doc_number : '' }}" placeholder="-" {{ $isFrozenUi ? 'readonly' : '' }}>
                                            <div class="text-muted" style="font-size: 0.68rem;">Kosongkan jika belum ada (dicatat sebagai '-')</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 4. PERIODE BERLAKU -->
                                <div class="p-3 bg-light rounded-3 border mb-3">
                                    <div class="fw-bold text-dark mb-2 pb-1 border-bottom d-flex align-items-center gap-1.5" style="font-size: 0.82rem;">
                                        <i class="bi bi-calendar3 text-primary"></i> PERIODE BERLAKU DOKUMEN
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Tanggal Mulai Berlaku :
                                            </label>
                                            <input type="date" name="start_date" id="editStartDate_{{ $currentDoc->id }}" class="form-control form-control-sm" value="{{ $currentDoc->start_date ? \Carbon\Carbon::parse($currentDoc->start_date)->format('Y-m-d') : '' }}" onchange="calcEditEndDate_{{ $currentDoc->id }}()">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Masa Berlaku (Tahun) :
                                            </label>
                                            <div class="input-group input-group-sm">
                                                <input type="number" min="1" max="10" name="validity_years" id="editValidityYears_{{ $currentDoc->id }}" class="form-control" value="{{ $currentValYears }}" oninput="calcEditEndDate_{{ $currentDoc->id }}()">
                                                <span class="input-group-text bg-white text-muted">Tahun</span>
                                            </div>
                                            <input type="hidden" name="validity" id="editValidity_{{ $currentDoc->id }}" value="{{ $currentDoc->validity }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label text-muted fw-semibold mb-0.5" style="font-size: 0.76rem;">
                                                Tanggal Berakhir :
                                            </label>
                                            <input type="date" name="end_date" id="editEndDate_{{ $currentDoc->id }}" class="form-control form-control-sm bg-white" value="{{ $currentDoc->end_date ? \Carbon\Carbon::parse($currentDoc->end_date)->format('Y-m-d') : '' }}">
                                        </div>
                                    </div>
                                </div>

                                <!-- 5. RUANG LINGKUP & DESKRIPSI -->
                                <div class="mb-2">
                                    <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                        Ruang Lingkup Kegiatan :
                                    </label>
                                    <textarea name="scope" class="form-control form-control-sm" rows="2" placeholder="Bidang/kegiatan Tridharma...">{{ $currentDoc->scope }}</textarea>
                                </div>

                                <div class="mb-2">
                                    <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                        Deskripsi / Urgensi Kerja Sama :
                                    </label>
                                    <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Catatan atau deskripsi kerja sama...">{{ $currentDoc->description }}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer py-2 px-3 bg-light border-top">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm fw-semibold"><i class="bi bi-check-lg me-1"></i> Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script>
            function calcEditEndDate_{{ $currentDoc->id }}() {
                const startEl = document.getElementById('editStartDate_{{ $currentDoc->id }}');
                const yearsEl = document.getElementById('editValidityYears_{{ $currentDoc->id }}');
                const endEl = document.getElementById('editEndDate_{{ $currentDoc->id }}');
                const validityEl = document.getElementById('editValidity_{{ $currentDoc->id }}');

                if (!startEl || !yearsEl || !endEl) return;

                const years = parseInt(yearsEl.value, 10);
                if (validityEl) {
                    validityEl.value = (years && !isNaN(years)) ? (years + ' Tahun') : '';
                }

                if (!startEl.value || isNaN(years) || years <= 0) {
                    return;
                }

                const startDate = new Date(startEl.value);
                if (isNaN(startDate.getTime())) {
                    return;
                }

                const endDate = new Date(startDate);
                endDate.setFullYear(endDate.getFullYear() + years);
                const yyyy = endDate.getFullYear();
                const mm = String(endDate.getMonth() + 1).padStart(2, '0');
                const dd = String(endDate.getDate()).padStart(2, '0');
                endEl.value = `${yyyy}-${mm}-${dd}`;
            }

            function toggleEditParent_{{ $currentDoc->id }}() {
                const docTypeEl = document.getElementById('edit_doc_type_{{ $currentDoc->id }}');
                const parentBoxEl = document.getElementById('edit_parent_box_{{ $currentDoc->id }}');
                if (!docTypeEl || !parentBoxEl) return;
                if (docTypeEl.value === 'MoU') {
                    parentBoxEl.style.display = 'none';
                } else {
                    parentBoxEl.style.display = 'block';
                }
            }
            </script>

            <!-- ===================================================================================== -->
            <!-- MODAL UNGGAH BERKAS DOKUMEN                                                           -->
            <!-- ===================================================================================== -->
            <div class="modal fade" id="uploadDocModal_{{ $currentDoc->id }}" tabindex="-1" aria-labelledby="uploadDocModalLabel_{{ $currentDoc->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header py-2 px-3 bg-light border-bottom">
                            <h6 class="modal-title fw-bold text-dark" id="uploadDocModalLabel_{{ $currentDoc->id }}"><i class="bi bi-cloud-arrow-up text-primary me-1.5"></i> Unggah Berkas Naskah</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form method="POST" action="{{ route('simkerma.upload-document-file') }}" enctype="multipart/form-data" id="detailUploadForm_{{ $currentDoc->id }}">
                            @csrf
                            <input type="hidden" name="doc_id" value="{{ $currentDoc->doc_id }}">
                            <div class="modal-body p-3 small">
                                <div class="mb-2">
                                    <label class="form-label text-muted fw-semibold mb-0.5">Jenis Berkas</label>
                                    <select name="file_type" id="detailUploadFileType_{{ $currentDoc->id }}" class="form-select form-select-sm" required onchange="syncDetailUploadField_{{ $currentDoc->id }}()">
                                        <option value="draft">Naskah Draf Pengusul (PDF/DOCX)</option>
                                        <option value="signed">Naskah Asli Bertandatangan Basah &amp; Bermeterai (PDF)</option>
                                        <option value="proposal">Proposal Kerja Sama (PDF/Word)</option>
                                        <option value="rencana_kegiatan">Rencana Kegiatan / TOR (PDF/Word/Excel)</option>
                                        <option value="dokumen_pendukung">Dokumen Pendukung (Notula/Surat Tugas/Legalitas)</option>
                                    </select>
                                </div>
                                <div class="mb-2 d-none" id="detailUploadTitleWrap_{{ $currentDoc->id }}">
                                    <label class="form-label text-muted fw-semibold mb-0.5">Judul / Keterangan Berkas (Opsional)</label>
                                    <input type="text" name="attachment_title" class="form-control form-control-sm" placeholder="Contoh: Proposal Kerja Sama 2026 / Notula Rapat">
                                </div>
                                <div class="mb-2 p-2 rounded border bg-light text-muted" id="detailUploadMainNote_{{ $currentDoc->id }}" style="font-size: 0.72rem;">
                                    <i class="bi bi-info-circle text-primary me-1"></i>Berkas akan memperbarui <strong>Naskah Utama</strong> dokumen ini.
                                </div>
                                <div class="mb-2">
                                    <label class="form-label text-muted fw-semibold mb-0.5">Pilih Berkas (Maks. 15 MB)</label>
                                    <input type="file" name="file" class="form-control form-control-sm" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                </div>
                            </div>
                            <div class="modal-footer py-2 px-3 bg-light border-top">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" id="detailUploadSubmitBtn_{{ $currentDoc->id }}" class="btn btn-primary btn-sm fw-semibold"><i class="bi bi-upload me-1"></i> Unggah Berkas</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- ===================================================================================== -->
            <!-- MODAL CATAT KEGIATAN PELAKSANAAN DARI DETAIL DOKUMEN (TAB 4)                         -->
            <!-- ===================================================================================== -->
            <div class="modal fade" id="createActivityModal_{{ $currentDoc->id }}" tabindex="-1" aria-labelledby="createActivityModalLabel_{{ $currentDoc->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow-lg">
                        <form action="{{ route('simkerma.store-activity') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="document_id" value="{{ $currentDoc->id }}">
                            <input type="hidden" name="redirect_to_detail" value="1">
                            <div class="modal-header bg-dark text-white py-3">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar-plus text-warning fs-5"></i>
                                    <div>
                                        <h6 class="modal-title fw-bold mb-0 text-uppercase" id="createActivityModalLabel_{{ $currentDoc->id }}">Pencatatan Realisasi Pelaksanaan Kerja Sama</h6>
                                        <div class="small text-white-50" style="font-size: 0.72rem;">Merujuk pada dokumen: [{{ $currentDoc->doc_type }}] {{ $currentDoc->partner_name }} ({{ $currentDoc->doc_number ?: $currentDoc->doc_id }})</div>
                                    </div>
                                </div>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body p-4">
                                <div class="alert alert-info py-2 px-3 small border mb-3">
                                    <i class="bi bi-info-circle-fill me-1"></i> <strong>Realisasi IKU 6:</strong> Kegiatan ini akan langsung tercatat dan berelasi kuat dengan naskah <strong>{{ $currentDoc->doc_number ?: $currentDoc->doc_id }}</strong> ({{ $currentDoc->partner_name }}).
                                </div>

                                <div class="row g-3 small">
                                    <!-- Nama Kegiatan -->
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark">Nama Kegiatan Pelaksanaan <span class="text-danger">*</span></label>
                                        <input type="text" name="activity_name" class="form-control form-control-sm" required placeholder="Contoh: Magang Industri MBKM Semester Genap / Workshop Kurikulum">
                                    </div>

                                    <!-- Jadwal Mulai & Selesai -->
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark">Jadwal Mulai</label>
                                        <input type="text" name="schedule_start" class="form-control form-control-sm" placeholder="Contoh: 01 Feb 2026" value="{{ now()->format('d M Y') }}">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark">Jadwal Selesai</label>
                                        <input type="text" name="schedule_end" class="form-control form-control-sm" placeholder="Contoh: 31 Jul 2026">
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

                                    <!-- Pihak Terlibat -->
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark">Pihak / Peserta Terlibat</label>
                                        <textarea name="parties_involved" class="form-control form-control-sm" rows="2" placeholder="Sebutkan mahasiswa, dosen pembina, dan mentor/staf mitra yang terlibat langsung">{{ $currentDoc->unit }} &amp; {{ $currentDoc->partner_name }}</textarea>
                                    </div>

                                    <!-- Luaran IKU 6 -->
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark">Luaran &amp; Manfaat Riil (IKU 6)</label>
                                        <textarea name="outputs" class="form-control form-control-sm" rows="2" placeholder="Contoh: Laporan Magang, 2 Sertifikat Kompetensi, 1 Modul Ajar"></textarea>
                                    </div>

                                    <!-- Anggaran & Status Pelaksanaan -->
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark">Anggaran / Biaya Pelaksanaan</label>
                                        <input type="text" name="budget_info" class="form-control form-control-sm" placeholder="Contoh: Rp 15.000.000 (Mandiri / Hibah Mitra)">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark">Status Pelaksanaan <span class="text-danger">*</span></label>
                                        <select name="execution_status" class="form-select form-select-sm" required>
                                            <option value="SEDANG_BERJALAN" selected>Sedang Berjalan</option>
                                            <option value="SELESAI">Selesai / Terarsip</option>
                                            <option value="BELUM_DIMULAI">Belum Dimulai</option>
                                            <option value="TERTUNDA">Tertunda</option>
                                        </select>
                                    </div>

                                    <!-- Unggah Bukti Pelaksanaan (Sinkron Menu 03) -->
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark">Unggah Laporan Pelaksanaan (PDF/Word)</label>
                                        <input type="file" name="evidence_file_upload" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                                        <div class="text-muted mt-0.5" style="font-size: 0.68rem;">Otomatis tersimpan ke Repositori Menu 03</div>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark">Unggah Dokumentasi / Sertifikat (Opsional)</label>
                                        <input type="file" name="evidence_photos_upload" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.pdf,.zip">
                                    </div>

                                    <!-- Catatan -->
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark">Catatan Tambahan</label>
                                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Catatan atau evaluasi singkat pelaksanaan kegiatan..."></textarea>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer py-2.5 px-4 bg-light border-top">
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm fw-semibold"><i class="bi bi-check-lg me-1"></i> Simpan Catatan Kegiatan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            @push('scripts')
            <script>
            function calcInlineEndDate_{{ $currentDoc->id }}() {
                var s = document.getElementById('inline_start_date_{{ $currentDoc->id }}')?.value;
                var v = document.getElementById('inline_validity_{{ $currentDoc->id }}')?.value || '';
                if (!s) return;
                var match = v.match(/\d+/);
                var years = match ? parseInt(match[0], 10) : 1;
                var parts = s.split('-');
                if (parts.length === 3) {
                    var y = parseInt(parts[0], 10) + years;
                    var endEl = document.getElementById('inline_end_date_{{ $currentDoc->id }}');
                    if (endEl) endEl.value = y + '-' + parts[1] + '-' + parts[2];
                }
            }

            function syncDetailUploadField_{{ $currentDoc->id }}() {
                const sel = document.getElementById('detailUploadFileType_{{ $currentDoc->id }}');
                const titleWrap = document.getElementById('detailUploadTitleWrap_{{ $currentDoc->id }}');
                const mainNote = document.getElementById('detailUploadMainNote_{{ $currentDoc->id }}');
                if (!sel || !titleWrap || !mainNote) return;
                const isMain = (sel.value === 'draft' || sel.value === 'signed');
                titleWrap.classList.toggle('d-none', isMain);
                mainNote.classList.toggle('d-none', !isMain);
            }

            document.addEventListener('DOMContentLoaded', function() {
                syncDetailUploadField_{{ $currentDoc->id }}();

                const uploadForm = document.getElementById('detailUploadForm_{{ $currentDoc->id }}');
                if (uploadForm) {
                    uploadForm.addEventListener('submit', function() {
                        const btn = document.getElementById('detailUploadSubmitBtn_{{ $currentDoc->id }}');
                        if (btn) {
                            btn.disabled = true;
                            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mengunggah...';
                        }
                    });
                }

                // Persistensi Tab Aktif di Halaman Detail Dokumen (Query ?tab=... & sessionStorage)
                const tabKeyStorage = 'simkerma_detail_tab_' + @json($currentDoc->doc_id);
                const tabButtons = document.querySelectorAll('#detailDocTabs button[data-tab-key]');

                function activateDetailTab(key) {
                    if (!key) return;
                    const targetBtn = document.querySelector(`#detailDocTabs button[data-tab-key="${key}"]`);
                    if (targetBtn && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                        const tabInst = bootstrap.Tab.getInstance(targetBtn) || new bootstrap.Tab(targetBtn);
                        tabInst.show();
                    }
                }

                tabButtons.forEach(function(btn) {
                    btn.addEventListener('shown.bs.tab', function() {
                        const key = this.getAttribute('data-tab-key');
                        if (key) {
                            try { sessionStorage.setItem(tabKeyStorage, key); } catch (e) {}
                        }
                        // Sinkronkan styling bold/muted pada nav-link tab
                        tabButtons.forEach(function(b) {
                            const active = (b === btn);
                            b.classList.toggle('fw-bold', active);
                            b.classList.toggle('fw-medium', !active);
                            b.classList.toggle('text-muted', !active);
                        });
                    });
                });

                try {
                    const urlObj = new URL(window.location.href);
                    const queryTab = urlObj.searchParams.get('tab');
                    if (queryTab) {
                        activateDetailTab(queryTab);
                        sessionStorage.setItem(tabKeyStorage, queryTab);
                        urlObj.searchParams.delete('tab');
                        window.history.replaceState({}, document.title, urlObj.pathname + urlObj.search);
                    } else {
                        const savedTab = sessionStorage.getItem(tabKeyStorage);
                        if (savedTab) {
                            activateDetailTab(savedTab);
                        }
                    }
                } catch (e) {}
            });
            </script>
            @endpush
