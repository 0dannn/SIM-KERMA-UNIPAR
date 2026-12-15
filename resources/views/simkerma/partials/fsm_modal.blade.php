@php
    // Lookup berkas dokumen naskah (PDF/DOCX)
    $pdfDocUrl = null;
    $hasSignedDocUrl = false;
    $rawFile = $doc->signed_file ?: $doc->draft_file;
    if (!empty($rawFile)) {
        $fPath = str_starts_with($rawFile, 'uploads/') ? $rawFile : 'uploads/documents/' . $rawFile;
        if (file_exists(public_path($fPath))) {
            $pdfDocUrl = asset($fPath);
            $hasSignedDocUrl = !empty($doc->signed_file) && ($rawFile === $doc->signed_file);
        }
    }

    $docxDocUrl = null;
    if (!empty($doc->docx_path)) {
        $dxPath = str_starts_with($doc->docx_path, 'uploads/') ? $doc->docx_path : 'uploads/documents/' . $doc->docx_path;
        if (file_exists(public_path($dxPath))) {
            $docxDocUrl = asset($dxPath);
        }
    }

    $modalAttachments = ($doc->attachments ?? collect())->filter(fn($a) => !empty($a->file_path))->values();
    $isReviewStage = ($doc->status === 'REVIEW');

    // 6 Tahapan Workflow Sejati (Selaras 1:1 dengan Stepper Halaman Detail)
    $wfStages = [
        0 => ['key' => 'DRAFT', 'label' => 'Draf Usulan', 'icon' => 'bi-pencil-fill'],
        1 => ['key' => 'REVIEW', 'label' => 'Pemeriksaan', 'icon' => 'bi-hourglass-split'],
        2 => ['key' => 'VERIFIED', 'label' => 'Siap TTD', 'icon' => 'bi-pen-fill'],
        3 => ['key' => 'ACTIVE', 'label' => 'Aktif', 'icon' => 'bi-check-lg'],
        4 => ['key' => 'WARNING', 'label' => 'Peringatan', 'icon' => 'bi-bell-fill'],
        5 => ['key' => 'EXPIRED', 'label' => 'Kedaluwarsa', 'icon' => 'bi-clock-history'],
    ];

    $curStatus = $doc->status;
    $activeIdx = match($curStatus) {
        'DRAFT' => 0,
        'REVIEW' => 1,
        'VERIFIED' => 2,
        'ACTIVE' => 3,
        'WARNING' => 4,
        'EXPIRED' => 5,
        'CANCELLED' => -1,
        default => 0
    };

    $isWarningStatus = ($curStatus === 'WARNING');
    $fsmMatrixRow = $fullFsmMatrix[$curStatus] ?? [];
    $isUnitOwnerM4 = ($activeRole !== 'UNIT') || !auth()->check() || $doc->belongsToUnitUser(auth()->user());
    $canFsmEvent = function (string $ev) use ($activeRole, $fsmMatrixRow, $isUnitOwnerM4): bool {
        if (in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return true;
        }
        if ($activeRole === 'UNIT' && !$isUnitOwnerM4) {
            return false;
        }
        $allowed = $fsmMatrixRow[$ev]['roles'] ?? [];
        return in_array($activeRole, $allowed, true);
    };
    $hasAnyTransitionAuth = false;
    foreach (array_keys($fsmMatrixRow) as $evKey) {
        if ($canFsmEvent($evKey)) {
            $hasAnyTransitionAuth = true;
            break;
        }
    }

    $isInAddendumCycle = method_exists($doc, 'isInAddendumCycle') && $doc->isInAddendumCycle();
    $canDelete = (($activeRole === 'UNIT' && $isUnitOwnerM4 && $doc->status === 'DRAFT' && !$isInAddendumCycle) || $activeRole === 'MASTER' || $activeRole === 'ADMIN');
    $addendumSnap = $isInAddendumCycle ? ($doc->active_snapshot ?? []) : [];
    $prevStatusAddendumLabel = \App\Services\FSMWorkflowEngineService::getStatusLabel($addendumSnap['previous_status'] ?? 'ACTIVE');

    $latestAudit = $doc->auditTrails ? $doc->auditTrails->sortByDesc('id')->first() : null;
    $isRevisionReturnedDraft = ($doc->status === 'DRAFT' && $latestAudit && $latestAudit->event === 'RETURN_TO_DRAFT');

    $hasPhysicalDraftPdf = false;
    if (!empty($doc->draft_file)) {
        $dp = str_starts_with($doc->draft_file, 'uploads/') ? $doc->draft_file : 'uploads/documents/' . $doc->draft_file;
        $hasPhysicalDraftPdf = file_exists(public_path($dp));
    }
    $hasPhysicalSignedPdf = false;
    if (!empty($doc->signed_file)) {
        $sp = str_starts_with($doc->signed_file, 'uploads/') ? $doc->signed_file : 'uploads/documents/' . $doc->signed_file;
        $hasPhysicalSignedPdf = file_exists(public_path($sp));
    }

    $expectedSignerLabel = match(true) {
        $doc->doc_type === 'MoU' => 'Rektor / Pimpinan Institusi',
        $doc->doc_type === 'IA' => 'Kaprodi / Pimpinan Unit Pelaksana',
        default => 'Dekan / Pimpinan Fakultas',
    };
@endphp

<!-- MODAL FSM WORKFLOW ENGINE (UI/FSM-UI.html) UNTUK DOKUMEN: {{ $doc->doc_id }} -->
<div class="modal fade" id="fsmModal_{{ $doc->id }}" tabindex="-1" aria-labelledby="fsmModalLabel_{{ $doc->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable fsm-modal-dialog">
        <div class="modal-content fsm-modal-content border-0 shadow-lg">

            <!-- Modal Header (Deep Royal Violet) -->
            <div class="fsm-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="fsm-header-icon shadow-sm">
                        <i class="bi bi-file-earmark-text fs-5"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-white mb-0" id="fsmModalLabel_{{ $doc->id }}" style="font-size: 1.15rem; letter-spacing: -0.2px;">
                            {{ $doc->title ?: ($doc->scope ?: 'Detail Pengajuan Kerja Sama') }}
                        </h5>
                        <p class="fsm-header-subtitle mb-0 d-flex align-items-center flex-wrap gap-2 mt-1">
                            <span class="badge bg-white text-dark fw-bold px-2 py-0.5" style="font-size: 0.74rem;">{{ $doc->doc_type }}</span>
                            @if ($doc->addendum_badge_label)
                                <span class="badge fw-bold px-2 py-0.5" style="font-size: 0.74rem; background-color: #fde68a; color: #78350f;">
                                    <i class="bi bi-arrow-repeat me-1"></i>{{ $doc->addendum_badge_label }}
                                </span>
                            @endif
                            <span class="font-monospace">{{ $doc->doc_number ?: 'No. Reg: ' . $doc->reg_id }}</span>
                            <span>&bull;</span>
                            <span class="text-white fw-medium">{{ $doc->partner_name }}</span>
                        </p>
                    </div>
                </div>
                <button type="button" class="fsm-close-btn" data-bs-dismiss="modal" aria-label="Tutup detail pengajuan">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>

            <!-- Form Transisi Status FSM membungkus modal-body (scrollable) + modal-footer (sticky) -->
            <form method="POST" action="{{ route('simkerma.transition') }}" id="fsmForm_{{ $doc->id }}" enctype="multipart/form-data" class="d-flex flex-column flex-grow-1 overflow-hidden" style="min-height: 0;">

            <!-- Modal Body -->
            <div class="modal-body p-3 p-md-4">
                @csrf
                <input type="hidden" name="doc_id" value="{{ $doc->doc_id }}">
                <input type="hidden" name="actor_role" value="{{ $activeRole }}">
                <input type="hidden" name="actor_name" value="{{ auth()->check() ? auth()->user()->name : 'Pejabat UNIPAR' }}">
                <input type="hidden" name="enforce_addendum_reason" value="1">
                <input type="hidden" name="sub" value="{{ $activeSubMenu4 ?? 'tindak_lanjut' }}">
                @if (request()->query('view') === 'detail')
                    <input type="hidden" name="redirect_view" value="detail">
                @endif

                <!-- 1. 6-Stage Horizontal Workflow Stepper -->
                <nav aria-label="Tahapan pengajuan kerja sama" class="w-100 pt-1 pb-3 mb-2">
                    <div class="position-relative">
                        <div class="d-none d-sm-block position-absolute" style="top: 16px; left: 45px; right: 45px; height: 2px; background-color: #E2E4EC; z-index: 1;" aria-hidden="true"></div>
                        <ol class="list-unstyled row g-0 text-center position-relative mb-0" style="z-index: 2;">
                            @foreach ($wfStages as $sIdx => $stg)
                                <li class="col-4 col-sm-2 d-flex flex-column align-items-center position-relative mb-2 mb-sm-0">
                                    @if ($activeIdx === -1 && $sIdx === 0)
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm" style="width: 32px; height: 32px; background-color: #DC2626; font-size: 0.85rem;">
                                            <i class="bi bi-x-lg"></i>
                                        </div>
                                        <span class="mt-2 px-2.5 py-0.5 rounded text-white fw-bold" style="background-color: #DC2626; font-size: 0.75rem;">Dibatalkan</span>
                                    @elseif ($activeIdx === -1)
                                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-light border opacity-50" style="width: 24px; height: 24px; margin-top: 4px; border-color: #E2E4EC !important; border-width: 2px !important;"></div>
                                        <span class="mt-2 opacity-50 text-decoration-line-through" style="color: #64748b; font-size: 0.75rem;">{{ $stg['label'] }}</span>
                                    @elseif ($sIdx === $activeIdx)
                                        <!-- Tahap Aktif -->
                                        @if ($isWarningStatus)
                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-dark shadow-sm" style="width: 32px; height: 32px; background-color: #f59e0b; font-size: 0.85rem;">
                                                <i class="bi bi-bell-fill"></i>
                                            </div>
                                            <span class="mt-2 px-2.5 py-0.5 rounded text-dark fw-bold shadow-2xs" style="background-color: #fbbf24; font-size: 0.75rem;">Peringatan (H-90)</span>
                                        @else
                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm" style="width: 32px; height: 32px; background-color: #5156be; font-size: 0.85rem;">
                                                <i class="bi {{ $stg['icon'] }}"></i>
                                            </div>
                                            <span class="mt-2 px-2.5 py-0.5 rounded text-white fw-bold shadow-2xs" style="background-color: #5156be; font-size: 0.75rem;">{{ $stg['label'] }}</span>
                                        @endif
                                    @elseif ($sIdx < $activeIdx)
                                        <!-- Tahap Selesai Dilalui -->
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 24px; height: 24px; margin-top: 4px; background-color: #5156be; font-size: 0.75rem;">
                                            <i class="bi bi-check-lg"></i>
                                        </div>
                                        <span class="mt-2 fw-semibold" style="color: #5156be; font-size: 0.76rem;">{{ $stg['label'] }}</span>
                                    @else
                                        <!-- Tahap Belum Aktif -->
                                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-white border" style="width: 24px; height: 24px; margin-top: 4px; border-color: #E2E4EC !important; border-width: 2px !important;"></div>
                                        <span class="mt-2" style="color: #5E6472; font-size: 0.76rem;">{{ $stg['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </nav>

                <!-- 2. Ringkasan Ringkas & Panel Data & Lampiran (Seragam & Bebas Duplikasi di Semua Alur) -->
                @php
                    $totalModalFilesCount = ($pdfDocUrl ? 1 : 0) + ($docxDocUrl ? 1 : 0) + $modalAttachments->count();
                @endphp
                <div class="fsm-summary-box mb-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div style="min-width: 0; flex: 1 1 280px;">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-0" style="font-size: 0.82rem; color: #475569;">
                                <span class="font-monospace fw-semibold text-dark">{{ $doc->reg_id }}</span>
                                <span class="text-muted">&bull;</span>
                                <span>{{ $doc->unit ?: '-' }}</span>
                                @if ($totalModalFilesCount === 0)
                                    <span class="text-muted">&bull;</span>
                                    <span class="text-muted">Belum ada berkas</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-1.5 flex-shrink-0">
                            <button type="button"
                                    class="fsm-btn-toggle-outline d-inline-flex align-items-center gap-1.5"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#fsmMetaMore_{{ $doc->id }}"
                                    aria-expanded="{{ $isReviewStage ? 'true' : 'false' }}">
                                <span>Data &amp; Lampiran</span>
                                @if ($totalModalFilesCount > 0)
                                    <span class="badge rounded-pill text-primary bg-primary-subtle" style="font-size: 0.72rem;">{{ $totalModalFilesCount }}</span>
                                @endif
                                <i class="bi bi-chevron-down" style="font-size: 0.72rem;"></i>
                            </button>
                            <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]) }}"
                               class="btn btn-sm btn-link text-decoration-none py-1 px-2 fw-semibold"
                               style="font-size: 0.8rem; color: #5156be;"
                               title="Buka halaman Detail Dokumen lengkap">
                                Detail <i class="bi bi-arrow-up-right"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Rincian Lengkap Pengajuan & Berkas Lampiran (Otomatis Terbuka Saat Tahap Pemeriksaan) -->
                    <div class="collapse {{ $isReviewStage ? 'show' : '' }} mt-3 pt-3 border-top" id="fsmMetaMore_{{ $doc->id }}" style="border-color: #e2e8f0 !important;">
                        <!-- Blok 1: Klasifikasi, Substansi & Masa Berlaku -->
                        <div class="bg-white rounded-3 border p-3 mb-2.5" style="border-color: #e2e8f0 !important;">
                            <div class="fw-semibold mb-2" style="font-size: 0.74rem; letter-spacing: 0.4px; text-transform: uppercase; color: #64748b;">
                                Klasifikasi, Substansi &amp; Masa Berlaku
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Jenis Naskah</span>
                                        <span class="fsm-kv-value fw-semibold">{{ $doc->doc_type ?: '-' }}</span>
                                    </div>
                                    @if ($doc->doc_type !== 'MoU')
                                        <div class="fsm-kv-item">
                                            <span class="fsm-kv-label">Dokumen Induk</span>
                                            <span class="fsm-kv-value {{ (!empty($doc->parent_mou) && $doc->parent_mou !== '-') ? 'font-monospace' : 'text-muted fw-normal' }}">
                                                {{ (!empty($doc->parent_mou) && $doc->parent_mou !== '-') ? $doc->parent_mou : '-' }}
                                            </span>
                                        </div>
                                    @endif
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Judul Kerja Sama</span>
                                        <span class="fsm-kv-value">{{ $doc->title ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Ruang Lingkup</span>
                                        <span class="fsm-kv-value fw-normal">{{ $doc->scope ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Deskripsi / Urgensi</span>
                                        <span class="fsm-kv-value fw-normal">{{ $doc->description ?: '-' }}</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">No. Naskah UNIPAR (Pihak I)</span>
                                        <span class="fsm-kv-value font-monospace">{{ (!empty($doc->doc_number) && $doc->doc_number !== '-') ? $doc->doc_number : '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">No. Naskah Mitra (Pihak II)</span>
                                        <span class="fsm-kv-value font-monospace">{{ (!empty($doc->partner_doc_number) && $doc->partner_doc_number !== '-') ? $doc->partner_doc_number : '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Tanggal Mulai Berlaku</span>
                                        <span class="fsm-kv-value">{{ $doc->start_date ? \Carbon\Carbon::parse($doc->start_date)->translatedFormat('d M Y') : 'Belum ditetapkan' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Masa Berlaku</span>
                                        <span class="fsm-kv-value">{{ $doc->validity ?: 'Belum ditetapkan' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Tanggal Berakhir</span>
                                        <span class="fsm-kv-value">{{ $doc->end_date ? \Carbon\Carbon::parse($doc->end_date)->translatedFormat('d M Y') : 'Belum ditetapkan' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Perkiraan Nilai Kontrak</span>
                                        <span class="fsm-kv-value">{{ !empty($doc->nominal_value) ? $doc->nominal_value : 'Non-finansial / -' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Blok 2: Identitas Para Pihak (UNIPAR & Mitra) -->
                        <div class="row g-2.5 mb-2.5">
                            <!-- Kolom Kiri: Pihak I (UNIPAR) -->
                            <div class="col-md-6">
                                <div class="bg-white rounded-3 border p-3 h-100" style="border-color: #e2e8f0 !important;">
                                    <div class="fw-semibold mb-1.5" style="font-size: 0.74rem; letter-spacing: 0.4px; text-transform: uppercase; color: #64748b;">
                                        Pihak I &bull; Internal UNIPAR
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Unit Pengusul</span>
                                        <span class="fsm-kv-value">{{ $doc->unit ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Penandatangan</span>
                                        <span class="fsm-kv-value fw-semibold">{{ $doc->first_party_signer ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Jabatan</span>
                                        <span class="fsm-kv-value fw-normal">{{ $doc->first_party_position ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">PIC UNIPAR</span>
                                        <span class="fsm-kv-value fw-normal">{{ $doc->pic_first_party ?: '-' }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Kanan: Pihak II (Mitra) -->
                            <div class="col-md-6">
                                <div class="bg-white rounded-3 border p-3 h-100" style="border-color: #e2e8f0 !important;">
                                    <div class="fw-semibold mb-1.5" style="font-size: 0.74rem; letter-spacing: 0.4px; text-transform: uppercase; color: #64748b;">
                                        Pihak II &bull; Mitra Kerja Sama
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Nama Mitra</span>
                                        <span class="fsm-kv-value">{{ $doc->partner_name ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Kategori Mitra</span>
                                        <span class="fsm-kv-value fw-normal">{{ $doc->partner_category ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Penandatangan</span>
                                        <span class="fsm-kv-value fw-semibold">{{ $doc->second_party_signer ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">Jabatan</span>
                                        <span class="fsm-kv-value fw-normal">{{ $doc->second_party_position ?: '-' }}</span>
                                    </div>
                                    <div class="fsm-kv-item">
                                        <span class="fsm-kv-label">PIC Mitra</span>
                                        <span class="fsm-kv-value fw-normal">{{ $doc->pic_second_party ?: '-' }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Blok 3: Berkas Naskah & Lampiran Pendukung -->
                        <div>
                            <div class="fw-semibold mb-1.5" style="font-size: 0.74rem; letter-spacing: 0.4px; text-transform: uppercase; color: #64748b;">
                                Berkas Naskah &amp; Lampiran Pengusul
                            </div>
                            <div class="d-flex flex-column gap-1.5">
                                @if ($pdfDocUrl)
                                    <div class="bg-white rounded-2 border px-3 py-2 d-flex align-items-center justify-content-between gap-2" style="border-color: #e2e8f0 !important; font-size: 0.8rem;">
                                        <div class="d-flex align-items-center gap-2 text-truncate">
                                            <i class="bi bi-file-earmark-pdf-fill text-danger flex-shrink-0"></i>
                                            <span class="badge bg-light text-secondary border fw-normal flex-shrink-0" style="font-size: 0.72rem;">{{ $hasSignedDocUrl ? 'Naskah Sah' : 'Draf Naskah (PDF)' }}</span>
                                            <span class="text-dark fw-medium text-truncate">{{ basename($rawFile) }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <a href="{{ $pdfDocUrl }}" target="_blank" class="btn btn-sm btn-light border py-0.5 px-2 text-dark" style="font-size: 0.75rem;">Buka</a>
                                            <a href="{{ $pdfDocUrl }}" download class="btn btn-sm btn-light border py-0.5 px-2 text-secondary" style="font-size: 0.75rem;" title="Unduh"><i class="bi bi-download"></i></a>
                                        </div>
                                    </div>
                                @endif
                                @if ($docxDocUrl)
                                    <div class="bg-white rounded-2 border px-3 py-2 d-flex align-items-center justify-content-between gap-2" style="border-color: #e2e8f0 !important; font-size: 0.8rem;">
                                        <div class="d-flex align-items-center gap-2 text-truncate">
                                            <i class="bi bi-file-earmark-word-fill text-primary flex-shrink-0"></i>
                                            <span class="badge bg-light text-secondary border fw-normal flex-shrink-0" style="font-size: 0.72rem;">Draf Naskah (Word)</span>
                                            <span class="text-dark fw-medium text-truncate">{{ basename($doc->docx_path) }}</span>
                                        </div>
                                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                            <a href="{{ $docxDocUrl }}" download class="btn btn-sm btn-light border py-0.5 px-2 text-dark" style="font-size: 0.75rem;"><i class="bi bi-download me-1"></i>Unduh</a>
                                        </div>
                                    </div>
                                @endif

                                @foreach ($modalAttachments as $att)
                                    @php
                                        $attPath = str_starts_with($att->file_path, 'uploads/') ? $att->file_path : 'uploads/documents/' . $att->file_path;
                                        $attExists = file_exists(public_path($attPath));
                                        $attSizeText = $att->file_size
                                            ? ($att->file_size >= 1048576 ? round($att->file_size / 1048576, 1) . ' MB' : round($att->file_size / 1024, 0) . ' KB')
                                            : null;
                                    @endphp
                                    <div class="bg-white rounded-2 border px-3 py-2 d-flex align-items-center justify-content-between gap-2" style="border-color: #e2e8f0 !important; font-size: 0.8rem;">
                                        <div class="d-flex align-items-center gap-2 text-truncate">
                                            <i class="bi bi-paperclip text-primary flex-shrink-0"></i>
                                            <span class="badge bg-light text-secondary border fw-normal flex-shrink-0" style="font-size: 0.72rem;">{{ $att->category_label }}</span>
                                            <span class="text-dark fw-medium text-truncate" title="{{ $att->title ?: $att->original_name }}">{{ $att->title ?: $att->original_name }}</span>
                                            @if ($attSizeText)
                                                <span class="text-muted flex-shrink-0" style="font-size: 0.74rem;">&bull; {{ $attSizeText }}</span>
                                            @endif
                                        </div>
                                        @if ($attExists)
                                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                                <a href="{{ asset($attPath) }}" target="_blank" class="btn btn-sm btn-light border py-0.5 px-2 text-dark" style="font-size: 0.75rem;">Buka</a>
                                                <a href="{{ asset($attPath) }}" download class="btn btn-sm btn-light border py-0.5 px-2 text-secondary" style="font-size: 0.75rem;" title="Unduh"><i class="bi bi-download"></i></a>
                                            </div>
                                        @else
                                            <span class="text-muted flex-shrink-0" style="font-size: 0.74rem;">Berkas tidak ditemukan</span>
                                        @endif
                                    </div>
                                @endforeach

                                @if (!$pdfDocUrl && !$docxDocUrl && $modalAttachments->isEmpty())
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        Belum ada berkas draf atau lampiran dari pengusul.
                                    </div>
                                @elseif ($modalAttachments->isEmpty())
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        Proposal, TOR, atau dokumen pendukung lain tidak dilampirkan.
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                    @if ($doc->status === 'CANCELLED')
                        <div class="alert alert-danger border-danger-subtle py-2.5 px-3 small mb-3 d-flex align-items-start gap-2" style="font-size: 0.82rem;">
                            <i class="bi bi-x-octagon-fill fs-5 text-danger flex-shrink-0 mt-0.5"></i>
                            <div>
                                <div class="fw-bold text-dark">Pengajuan Dibatalkan Permanen</div>
                                <div class="text-secondary mt-0.5">
                                    Dokumen kerja sama ini telah dibatalkan sehingga alur persetujuan dihentikan.
                                    @if ($latestAudit && $latestAudit->event === 'CANCEL')
                                        <div class="mt-1 text-dark">
                                            <strong>Alasan ({{ $latestAudit->timestamp_wita }}):</strong> {{ $latestAudit->notes }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($isInAddendumCycle)
                        @php
                            $oldStartStr = !empty($addendumSnap['old_start_date']) ? \Carbon\Carbon::parse($addendumSnap['old_start_date'])->translatedFormat('d M Y') : '-';
                            $oldEndStr = !empty($addendumSnap['old_end_date']) ? \Carbon\Carbon::parse($addendumSnap['old_end_date'])->translatedFormat('d M Y') : '-';
                            $propEndStr = !empty($addendumSnap['proposed_end_date']) ? \Carbon\Carbon::parse($addendumSnap['proposed_end_date'])->translatedFormat('d M Y') : null;
                        @endphp
                        <div class="border rounded-3 p-2.5 mb-3" style="background-color: #eef2ff; border-color: #c7d2fe !important;">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1.5">
                                <span class="fw-bold" style="color: #312e81; font-size: 0.82rem;">
                                    <i class="bi bi-layers-half me-1"></i> Perbandingan Kontrak Induk vs. Usulan
                                </span>
                                <span class="badge bg-white text-primary border" style="font-size: 0.72rem;">
                                    {{ $addendumSnap['addendum_type'] ?? 'Adendum Naskah' }}
                                </span>
                            </div>
                            <div class="row g-2" style="font-size: 0.74rem;">
                                <div class="col-sm-6">
                                    <div class="bg-white rounded p-2 border h-100">
                                        <div class="text-muted fw-bold mb-0.5" style="font-size: 0.68rem; text-transform: uppercase;">Ketentuan Aktif Sebelumnya</div>
                                        <div><strong>No. UNIPAR:</strong> <span class="font-monospace">{{ $addendumSnap['old_doc_number'] ?: '-' }}</span></div>
                                        <div><strong>Berlaku:</strong> {{ $oldStartStr }} s.d. {{ $oldEndStr }} ({{ $addendumSnap['old_validity'] ?: '-' }})</div>
                                        <div class="text-success mt-0.5" style="font-size: 0.68rem;"><i class="bi bi-shield-check me-1"></i>Tetap sah berlaku hingga {{ $oldEndStr }}</div>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="bg-white rounded p-2 border h-100">
                                        <div class="text-primary fw-bold mb-0.5" style="font-size: 0.72rem; text-transform: uppercase;">Usulan Adendum Baru</div>
                                        <div><strong>Durasi Usulan:</strong> {{ $addendumSnap['proposed_validity'] ?: ($doc->validity ?: '-') }}@if ($propEndStr) <span class="text-muted">(s.d. {{ $propEndStr }})</span>@endif</div>
                                        @if (!empty($addendumSnap['addendum_aspects']) && is_array($addendumSnap['addendum_aspects']))
                                            <div class="mt-0.5"><strong>Aspek Diubah:</strong> {{ implode(', ', $addendumSnap['addendum_aspects']) }}</div>
                                        @endif
                                        <div class="text-secondary mt-0.5"><strong>Alasan:</strong> {{ $addendumSnap['addendum_reason'] ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($isWarningStatus)
                        <div class="alert alert-warning py-2 px-3 small mb-3 d-flex align-items-center gap-2 border-warning-subtle" style="font-size: 0.82rem;">
                            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning-emphasis"></i>
                            <div>
                                Masa berlaku dokumen kurang dari 90 hari. Segera inisiasi perpanjangan atau adendum di bawah ini.
                            </div>
                        </div>
                    @endif

                    <!-- FORM KHUSUS STATUS DRAFT (Persiapan Pengajuan ke Pemeriksaan Legal) -->
                    @if ($doc->status === 'DRAFT')
                        @if ($isRevisionReturnedDraft)
                        <div class="alert alert-warning border-warning mb-3 py-2.5 px-3 small">
                            <div class="d-flex align-items-start gap-2">
                                <i class="bi bi-exclamation-triangle-fill text-warning-emphasis fs-5 flex-shrink-0 mt-0.5"></i>
                                <div class="w-100">
                                    <div class="fw-bold text-dark">
                                        Perlu Revisi &mdash; Dikembalikan oleh {{ $latestAudit->actor }} ({{ \App\Services\FSMWorkflowEngineService::getRoleLabel($latestAudit->role) }})
                                    </div>
                                    <div class="text-muted mb-1" style="font-size: 0.72rem;">Waktu pengembalian: {{ $latestAudit->timestamp_wita }}</div>
                                    <div class="bg-white border rounded p-2 text-dark mb-2" style="font-size: 0.78rem;">
                                        <strong>Catatan Pemeriksa:</strong> {{ $latestAudit->notes }}
                                    </div>
                                    @if ($canFsmEvent('SUBMIT'))
                                        <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]) }}" class="btn btn-sm btn-outline-dark py-0.5 px-2 fw-semibold" style="font-size: 0.74rem;">
                                            <i class="bi bi-pencil-square me-1"></i>Edit Data / Lampiran di Detail Dokumen
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @endif

                        @if ($canFsmEvent('SUBMIT'))
                        <div class="fsm-card-elevated mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-send-check-fill fs-6"></i>
                                    <span>Persiapan Pengajuan ke Pemeriksaan</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="text-muted mb-2.5" style="font-size: 0.8rem;">
                                    Berkas draf akan diteruskan kepada Tim Legal dan Pimpinan untuk ditelaah.
                                </div>
                                @if ($hasPhysicalDraftPdf || $docxDocUrl)
                                    <div class="alert alert-success py-1.5 px-2.5 mb-2.5 small d-flex align-items-center gap-2" style="font-size: 0.78rem;">
                                        <i class="bi bi-file-earmark-check-fill"></i>
                                        <span>Draf saat ini: <strong>{{ basename($doc->draft_file ?: $doc->docx_path) }}</strong> (kosongkan bila tidak diganti).</span>
                                    </div>
                                @endif
                                <div class="row g-2">
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                            {{ ($hasPhysicalDraftPdf || $docxDocUrl) ? 'Perbarui Draf Naskah (PDF / DOCX, Opsional):' : 'Unggah Draf Naskah (PDF / DOCX, Opsional):' }}
                                        </label>
                                        <input type="file" name="draft_file" class="form-control form-control-sm" accept=".pdf,.docx">
                                    </div>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2" style="font-size: 0.82rem;">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <div>
                                <strong>Menunggu Pengajuan:</strong> Naskah hanya dapat diajukan oleh <strong>Unit Pengusul</strong> atau <strong>Administrator</strong>.
                            </div>
                        </div>
                        @endif
                    @endif

                    <!-- TAHAP REVIEW (Pemeriksa langsung memeriksa Rincian Lengkap & Lampiran di atas; peran non-berwenang melihat info pantau) -->
                    @if ($doc->status === 'REVIEW' && !$canFsmEvent('VERIFY') && !$canFsmEvent('RETURN_TO_DRAFT'))
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2" style="font-size: 0.82rem;">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <div>
                                <strong>Menunggu Pemeriksaan:</strong> Pemeriksaan kelengkapan pada tahap ini dilakukan oleh <strong>Tim Legal</strong>, <strong>Pimpinan</strong>, atau <strong>Administrator</strong>.
                            </div>
                        </div>
                    @endif

                    <!-- FORM KHUSUS STATUS VERIFIED (Pengesahan Fisik: Nomor Mitra, Tanggal Mulai, Scan PDF Asli) -->
                    @if ($doc->status === 'VERIFIED')
                        @if ($canFsmEvent('ACTIVATE') || $canFsmEvent('RETURN_TO_DRAFT'))
                        @php
                            $calcEndDate = null;
                            if (!empty($addendumSnap['proposed_end_date'])) {
                                $calcEndDate = \Carbon\Carbon::parse($addendumSnap['proposed_end_date'])->format('Y-m-d');
                            } elseif (!empty($doc->end_date)) {
                                $calcEndDate = \Carbon\Carbon::parse($doc->end_date)->format('Y-m-d');
                            } else {
                                $stDate = $doc->start_date ? \Carbon\Carbon::parse($doc->start_date)->format('Y-m-d') : now()->format('Y-m-d');
                                $calcEndDate = \App\Services\FSMWorkflowEngineService::calculateEndDateFromValidity($stDate, (string)($doc->validity ?: '3 Tahun'));
                            }
                        @endphp
                        @if ($canFsmEvent('ACTIVATE'))
                        <div class="fsm-card-elevated mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-pen-fill fs-6"></i>
                                    <span>Pengesahan Naskah Fisik &amp; Aktivasi ({{ $expectedSignerLabel }})</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="text-muted mb-2.5" style="font-size: 0.8rem; line-height: 1.55;">
                                    Unduh draf pada panel <strong>Data &amp; Lampiran</strong> bila belum dicetak. Setelah ditandatangani {{ $expectedSignerLabel }} serta pihak Mitra, lengkapi data pengesahan berikut.
                                </div>

                                <!-- CHECKLIST KEPATUHAN PENGESAHAN FISIK -->
                                <div class="mb-3">
                                    <div class="fw-bold text-dark mb-1.5 d-flex align-items-center gap-1" style="font-size: 0.8rem;">
                                        <i class="bi bi-shield-check text-primary"></i> Checklist Kepatuhan Berkas Fisik (Wajib dicentang saat pengesahan):
                                    </div>
                                    <div class="list-group list-group-flush border rounded">
                                        <label class="list-group-item d-flex align-items-start gap-2 py-2.5 px-3 bg-light-subtle">
                                            <input class="form-check-input flex-shrink-0 mt-0.5 fsm-activate-check-{{ $doc->id }}" type="checkbox" name="physical_signed" value="1">
                                            <div>
                                                <strong class="d-block text-dark" style="font-size: 0.8rem;">1. Penandatanganan Basah Kedua Belah Pihak</strong>
                                                <span class="text-muted" style="font-size: 0.76rem;">Naskah fisik telah ditandatangani asli oleh pejabat berwenang dari UNIPAR dan pihak Mitra.</span>
                                            </div>
                                        </label>
                                        <label class="list-group-item d-flex align-items-start gap-2 py-2.5 px-3 bg-light-subtle">
                                            <input class="form-check-input flex-shrink-0 mt-0.5 fsm-activate-check-{{ $doc->id }}" type="checkbox" name="physical_stamp_meterai" value="1">
                                            <div>
                                                @if ($doc->doc_type === 'IA')
                                                    <strong class="d-block text-dark" style="font-size: 0.8rem;">2. Stempel Resmi Lembaga / Ketentuan Pengesahan Unit</strong>
                                                    <span class="text-muted" style="font-size: 0.76rem;">Naskah telah dibubuhi cap stempel resmi (serta meterai apabila dipersyaratkan dalam perjanjian).</span>
                                                @else
                                                    <strong class="d-block text-dark" style="font-size: 0.8rem;">2. Pembubuhan Meterai Sah (Rp10.000) &amp; Cap Stempel Resmi</strong>
                                                    <span class="text-muted" style="font-size: 0.76rem;">Naskah telah dibubuhi meterai fisik/e-Meterai dan cap stempel basah resmi dari kedua lembaga.</span>
                                                @endif
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <div class="row g-2.5 mb-2.5">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">Nomor Naskah Pihak I (UNIPAR):</label>
                                        <input type="text" name="doc_number" class="form-control form-control-sm bg-white font-monospace" value="{{ (!empty($doc->doc_number) && $doc->doc_number !== '-') ? $doc->doc_number : '' }}" placeholder="Contoh: 045/UNIPAR/MoA/XII/2026">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">Nomor Naskah Pihak II (Mitra): <span class="text-danger">*</span></label>
                                        <input type="text" name="partner_doc_number" id="modal_partner_docnum_{{ $doc->id }}" class="form-control form-control-sm bg-white font-monospace" value="{{ $doc->partner_doc_number }}" placeholder="Nomor resmi dari mitra">
                                        <div class="text-muted mt-1" style="font-size: 0.76rem;">Ketik '-' jika instansi mitra tidak menerbitkan nomor naskah internal.</div>
                                    </div>
                                </div>
                                <div class="row g-2.5 mb-2.5">
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                            <i class="bi bi-calendar-check text-primary me-1"></i> Tanggal TTD Fisik:
                                        </label>
                                        <input type="date" name="date_signed" class="form-control form-control-sm bg-white" value="{{ $doc->date_signed ? $doc->date_signed->format('Y-m-d') : date('Y-m-d') }}">
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                            <i class="bi bi-calendar-event text-primary me-1"></i> Tanggal Mulai: <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" name="start_date" id="modal_start_date_{{ $doc->id }}" class="form-control form-control-sm bg-white" value="{{ $doc->start_date ? \Carbon\Carbon::parse($doc->start_date)->format('Y-m-d') : date('Y-m-d') }}">
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                            <i class="bi bi-calendar-range text-success me-1"></i> Tanggal Berakhir: <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" name="end_date" id="modal_end_date_{{ $doc->id }}" class="form-control form-control-sm bg-white" value="{{ $calcEndDate }}">
                                        <div class="d-flex flex-wrap gap-1 mt-1.5">
                                            <button type="button" class="btn btn-light border py-0.5 px-2 text-muted fw-medium" style="font-size: 0.72rem;" onclick="setModalEndYears_{{ $doc->id }}(1)">+1 Thn</button>
                                            <button type="button" class="btn btn-light border py-0.5 px-2 text-muted fw-medium" style="font-size: 0.72rem;" onclick="setModalEndYears_{{ $doc->id }}(2)">+2 Thn</button>
                                            <button type="button" class="btn btn-light border py-0.5 px-2 text-muted fw-medium" style="font-size: 0.72rem;" onclick="setModalEndYears_{{ $doc->id }}(3)">+3 Thn</button>
                                            <button type="button" class="btn btn-light border py-0.5 px-2 text-muted fw-medium" style="font-size: 0.72rem;" onclick="setModalEndYears_{{ $doc->id }}(5)">+5 Thn</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="row g-2 mb-1">
                                    <div class="col-12">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">
                                            <i class="bi bi-file-earmark-check text-success me-1"></i> Unggah Scan TTD Basah &amp; Meterai (PDF, Maks. 15 MB):
                                            @if (!$hasPhysicalSignedPdf)
                                                <span class="text-danger">*</span>
                                            @endif
                                        </label>
                                        <input type="file" name="signed_scan_file" id="modal_signed_scan_{{ $doc->id }}" class="form-control form-control-sm" accept=".pdf">
                                        @if ($hasPhysicalSignedPdf)
                                            <div class="text-success mt-1 fw-semibold" style="font-size: 0.76rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i>Scan sah sudah tersimpan ({{ basename($doc->signed_file) }}). Unggah baru bila ingin mengganti.
                                            </div>
                                        @else
                                            <div class="text-muted mt-1" style="font-size: 0.76rem;">Masa berlaku dihitung otomatis dari Tanggal Mulai dan Tanggal Berakhir.</div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        <script>
                            function setModalEndYears_{{ $doc->id }}(years) {
                                var sEl = document.getElementById('modal_start_date_{{ $doc->id }}');
                                var eEl = document.getElementById('modal_end_date_{{ $doc->id }}');
                                if (!sEl || !eEl) return;
                                var s = sEl.value;
                                if (!s) return;
                                var parts = s.split('-');
                                if (parts.length === 3) {
                                    var targetY = parseInt(parts[0], 10) + years;
                                    var targetM = parseInt(parts[1], 10);
                                    var targetD = parseInt(parts[2], 10);
                                    var maxD = new Date(targetY, targetM, 0).getDate();
                                    var safeD = Math.min(targetD, maxD);
                                    eEl.value = targetY + '-' + String(targetM).padStart(2, '0') + '-' + String(safeD).padStart(2, '0');
                                }
                            }
                        </script>
                        @else
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill text-primary fs-5"></i>
                            <div>
                                <strong>Tahap Siap Tanda Tangan:</strong> Pengesahan aktif dilakukan oleh <strong>Pimpinan</strong> atau <strong>Administrator</strong> setelah TTD basah &amp; scan PDF tersedia. Sebagai <strong>Tim Legal</strong>, Anda tetap dapat mengembalikan naskah ke draf bila ditemukan kendala sebelum ditandatangani.
                            </div>
                        </div>
                        @endif
                        @else
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2" style="font-size: 0.82rem;">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <div>
                                <strong>Menunggu Pengesahan Fisik:</strong> Pengesahan aktif pada tahap ini dilakukan oleh <strong>Pimpinan</strong> atau <strong>Administrator</strong>.
                            </div>
                        </div>
                        @endif
                    @endif

                    <!-- FORM KHUSUS STATUS ACTIVE / WARNING / EXPIRED (Perpanjangan / Adendum Terstruktur) -->
                    @if (in_array($doc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true) && $canFsmEvent('RENEW'))
                        @php
                            $isRenewExpandedByDefault = in_array($doc->status, ['WARNING', 'EXPIRED'], true);
                            $baseEndRef = ($doc->end_date && $doc->end_date->isFuture()) ? $doc->end_date : now();
                            $m5ActCountAd = $doc->activities ? $doc->activities->count() : 0;
                            $m6EvalAd = $doc->evaluations ? $doc->evaluations->sortByDesc('id')->first() : null;
                            $m6EvalGradeAd = $m6EvalAd ? \App\Models\DocumentEvaluation::resolveGradeMeta((float)$m6EvalAd->average_score)['label'] : null;
                            $activeChildDocsAd = (isset($documents) && $doc->doc_type === 'MoU')
                                ? $documents->filter(fn($cd) => $cd->id !== $doc->id
                                    && in_array($cd->status, ['ACTIVE', 'WARNING'], true)
                                    && !empty($cd->parent_mou)
                                    && $cd->parent_mou !== '-'
                                    && ($cd->parent_mou === $doc->doc_number || $cd->parent_mou === $doc->doc_id))->count()
                                : 0;
                            $addendumAspectOptions = [
                                'Masa Berlaku',
                                'Ruang Lingkup / Kegiatan',
                                'Pejabat Penandatangan / PIC',
                                'Nilai / Pendanaan',
                                'Pasal / Ketentuan Lainnya',
                            ];
                        @endphp
                        <div class="fsm-card-elevated mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-arrow-repeat fs-6"></i>
                                    <span>Inisiasi Naskah Perpanjangan / Adendum</span>
                                </div>
                                @if ($doc->status === 'ACTIVE')
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0.5 px-2.5 fw-semibold" style="font-size: 0.76rem;" data-bs-toggle="collapse" data-bs-target="#renewCollapse_{{ $doc->id }}" aria-expanded="false">
                                        <i class="bi bi-sliders me-1"></i> Isi Form Adendum
                                    </button>
                                @endif
                            </div>
                            <div class="collapse {{ $isRenewExpandedByDefault ? 'show' : '' }}" id="renewCollapse_{{ $doc->id }}" data-base-end="{{ $baseEndRef->format('Y-m-d') }}">
                                <div class="card-body">
                                    <!-- Rekam Jejak Realisasi & Evaluasi Otomatis (Menu 5 & Menu 6 + Turunan Aktif) -->
                                    <div class="d-flex flex-wrap align-items-center gap-2 p-2.5 rounded-2 border bg-light-subtle mb-2.5" style="font-size: 0.78rem;">
                                        <span class="badge {{ $m5ActCountAd > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-white text-muted border' }} py-1 px-2">
                                            <i class="bi bi-calendar2-check me-1"></i>Realisasi: {{ $m5ActCountAd }} Kegiatan
                                        </span>
                                        <span class="badge {{ $m6EvalAd ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-white text-muted border' }} py-1 px-2">
                                            <i class="bi bi-clipboard2-pulse me-1"></i>Evaluasi: {{ $m6EvalAd ? $m6EvalGradeAd . ' (' . number_format((float)$m6EvalAd->average_score, 1) . '/5)' : 'Belum Dievaluasi' }}
                                        </span>
                                        @if ($activeChildDocsAd > 0)
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle py-1 px-2">
                                                <i class="bi bi-diagram-2 me-1"></i>{{ $activeChildDocsAd }} MoA/IA Aktif Terkait
                                            </span>
                                        @endif
                                    </div>

                                    <div class="alert alert-light border py-2 px-2.5 small mb-2.5" style="font-size: 0.78rem;">
                                        <i class="bi bi-shield-check text-success me-1"></i>
                                        Kontrak aktif tetap <strong>sah terlindungi</strong> selama adendum diproses. Setelah diajukan ke <strong>Draf Usulan</strong>, detail data atau berkas masih dapat diperbarui di Detail Dokumen.
                                    </div>

                                    <div class="row g-2.5 mb-2.5">
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">Jenis Adendum: <span class="text-danger">*</span></label>
                                            <select name="addendum_type" id="addendumTypeSelect_{{ $doc->id }}" class="form-select form-select-sm bg-white" onchange="syncAddendumTypeAndDuration_{{ $doc->id }}(false)">
                                                <option value="Perpanjangan Masa Berlaku">Perpanjangan Masa Berlaku</option>
                                                <option value="Perubahan Klausul / Ruang Lingkup">Perubahan Klausul / Ruang Lingkup</option>
                                                <option value="Perpanjangan & Perubahan Klausul">Perpanjangan &amp; Perubahan Klausul</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">Usulan Masa Berlaku Baru:</label>
                                            <select name="addendum_duration" id="addendumDurationSelect_{{ $doc->id }}" class="form-select form-select-sm bg-white" onchange="updateAddendumDurationPreview_{{ $doc->id }}(this)">
                                                @if ($doc->status === 'ACTIVE')
                                                    <option value="keep" id="addendumKeepOption_{{ $doc->id }}">Tetap (Sesuai Naskah Aktif Saat Ini)</option>
                                                @endif
                                                <option value="1" {{ $doc->status === 'ACTIVE' ? 'selected' : '' }}>1 Tahun Tambahan</option>
                                                <option value="2">2 Tahun Tambahan</option>
                                                <option value="3" {{ $doc->status !== 'ACTIVE' ? 'selected' : '' }}>3 Tahun Tambahan</option>
                                                <option value="5">5 Tahun Tambahan</option>
                                                <option value="custom_date">Pilih Tanggal Berakhir Khusus...</option>
                                            </select>
                                            <div id="addendumEndPreview_{{ $doc->id }}" class="text-primary mt-1 fw-medium" style="font-size: 0.76rem;"></div>
                                        </div>
                                    </div>

                                    <!-- Aspek / Bagian yang Diubah -->
                                    <div class="mb-2.5">
                                        <label class="form-label fw-bold text-dark mb-1 d-block" style="font-size: 0.8rem;">Aspek / Bagian yang Diubah:</label>
                                        <div class="d-flex flex-wrap gap-1.5" id="addendumAspectsGroup_{{ $doc->id }}">
                                            @foreach ($addendumAspectOptions as $aspIdx => $aspLabel)
                                                <label class="border rounded-2 px-2.5 py-1 bg-white d-inline-flex align-items-center gap-1.5" style="font-size: 0.76rem; cursor: pointer;">
                                                    <input type="checkbox" name="addendum_aspects[]" value="{{ $aspLabel }}" class="form-check-input mt-0 fsm-addendum-aspect-{{ $doc->id }}" data-aspect="{{ $aspLabel }}" {{ $aspIdx === 0 ? 'checked' : '' }}>
                                                    <span>{{ $aspLabel }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="row g-2 mb-1">
                                        <div class="col-sm-6 d-none" id="customEndDateCol_{{ $doc->id }}">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">Tanggal Berakhir Usulan Baru: <span class="text-danger">*</span></label>
                                            <input type="date" name="proposed_end_date" id="customEndDateInput_{{ $doc->id }}" class="form-control form-control-sm bg-white" min="{{ date('Y-m-d') }}">
                                        </div>
                                        <div class="col-sm-6 flex-grow-1">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.8rem;">Unggah Draf Adendum (PDF / DOCX, Maks. 15 MB, Opsional):</label>
                                            <input type="file" name="draft_file" class="form-control form-control-sm" accept=".pdf,.docx">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <script>
                            function formatIndoDateYmd_{{ $doc->id }}(ymd) {
                                var p = (ymd || '').split('-');
                                if (p.length !== 3) return ymd;
                                var months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                                var mIdx = parseInt(p[1], 10) - 1;
                                return parseInt(p[2], 10) + ' ' + (months[mIdx] || p[1]) + ' ' + p[0];
                            }
                            function syncAddendumTypeAndDuration_{{ $doc->id }}(isInit) {
                                var typeEl = document.getElementById('addendumTypeSelect_{{ $doc->id }}');
                                var durEl = document.getElementById('addendumDurationSelect_{{ $doc->id }}');
                                var keepOpt = document.getElementById('addendumKeepOption_{{ $doc->id }}');
                                if (!typeEl || !durEl) return;
                                var tVal = typeEl.value;
                                var needsExtension = (tVal === 'Perpanjangan Masa Berlaku' || tVal === 'Perpanjangan & Perubahan Klausul');

                                if (keepOpt) {
                                    keepOpt.disabled = needsExtension;
                                    keepOpt.hidden = needsExtension;
                                }
                                if (needsExtension && durEl.value === 'keep') {
                                    durEl.value = '1';
                                } else if (!needsExtension && !isInit && keepOpt) {
                                    durEl.value = 'keep';
                                }

                                if (!isInit) {
                                    var cbDur = document.querySelector('.fsm-addendum-aspect-{{ $doc->id }}[data-aspect="Masa Berlaku"]');
                                    var cbScope = document.querySelector('.fsm-addendum-aspect-{{ $doc->id }}[data-aspect="Ruang Lingkup / Kegiatan"]');
                                    if (cbDur) cbDur.checked = needsExtension;
                                    if (cbScope) cbScope.checked = (tVal === 'Perubahan Klausul / Ruang Lingkup' || tVal === 'Perpanjangan & Perubahan Klausul');
                                }

                                updateAddendumDurationPreview_{{ $doc->id }}(durEl);
                            }
                            function updateAddendumDurationPreview_{{ $doc->id }}(sel) {
                                var col = document.getElementById('customEndDateCol_{{ $doc->id }}');
                                var customInput = document.getElementById('customEndDateInput_{{ $doc->id }}');
                                var prev = document.getElementById('addendumEndPreview_{{ $doc->id }}');
                                var wrap = document.getElementById('renewCollapse_{{ $doc->id }}');
                                var baseEnd = wrap ? wrap.getAttribute('data-base-end') : '';
                                if (sel.value === 'custom_date') {
                                    if (col) col.classList.remove('d-none');
                                    if (prev) prev.textContent = 'Tentukan tanggal berakhir spesifik di bawah.';
                                } else {
                                    if (col) col.classList.add('d-none');
                                    if (customInput) customInput.value = '';
                                    if (sel.value === 'keep') {
                                        if (prev) prev.textContent = baseEnd ? 'Tetap berlaku hingga ' + formatIndoDateYmd_{{ $doc->id }}(baseEnd) : 'Masa berlaku tidak diubah.';
                                    } else if (baseEnd && prev) {
                                        var p = baseEnd.split('-');
                                        if (p.length === 3) {
                                            var ty = parseInt(p[0], 10) + parseInt(sel.value, 10);
                                            var tm = parseInt(p[1], 10);
                                            var td = Math.min(parseInt(p[2], 10), new Date(ty, tm, 0).getDate());
                                            var newYmd = ty + '-' + String(tm).padStart(2, '0') + '-' + String(td).padStart(2, '0');
                                            prev.textContent = 'Proyeksi berakhir baru: ' + formatIndoDateYmd_{{ $doc->id }}(newYmd);
                                        }
                                    }
                                }
                            }
                            (function () {
                                syncAddendumTypeAndDuration_{{ $doc->id }}(true);
                            })();
                        </script>
                    @elseif (in_array($doc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true))
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <div>
                                <strong>Akses Adendum &amp; Reaktivasi Dibatasi:</strong> Naskah ini diusulkan oleh unit <strong>{{ $doc->unit ?: '-' }}</strong>. Pengajuan adendum atau reaktivasi hanya dapat dilakukan oleh <strong>Unit Pengusul terkait</strong> atau <strong>Administrator</strong>.
                            </div>
                        </div>
                    @endif

                    <!-- 5. Catatan / Disposisi (Tersembunyi pada Pemeriksaan, Siap TTD, serta Aktif sebelum Form Adendum dibuka) -->
                    @if ($hasAnyTransitionAuth)
                    @php
                        $hideNotesInitially = in_array($doc->status, ['REVIEW', 'VERIFIED'], true);
                        $isActiveRenewIntent = ($doc->status === 'ACTIVE' && request()->query('intent') === 'renew' && request()->query('doc') === $doc->doc_id);
                        $hideActiveRenewNotesInitially = ($doc->status === 'ACTIVE' && !$isActiveRenewIntent);
                        $hideNotesWrapper = $hideNotesInitially || $hideActiveRenewNotesInitially;
                    @endphp
                    <div id="fsmReturnNotesBox_{{ $doc->id }}" class="{{ $hideNotesWrapper ? 'd-none' : '' }}">
                        <div class="fsm-card-elevated mb-3" @if($hideNotesInitially) style="border-color: #f59e0b !important;" @endif>
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-chat-left-text fs-6"></i>
                                    <label for="catatan-disposisi-{{ $doc->id }}" class="mb-0">
                                        @if ($hideNotesInitially)
                                            Alasan Pengembalian ke Draf <span class="text-danger">*</span>
                                        @elseif (in_array($doc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true))
                                            Catatan / Alasan Adendum <span class="text-danger">*</span>
                                        @else
                                            Catatan / Disposisi (Opsional)
                                        @endif
                                    </label>
                                </div>
                                @if ($hideNotesInitially)
                                    <button type="button" class="btn btn-sm btn-link text-muted p-0 text-decoration-none" style="font-size: 0.78rem;" onclick="var b = document.getElementById('fsmReturnNotesBox_{{ $doc->id }}'); var t = document.getElementById('catatan-disposisi-{{ $doc->id }}'); if (b) b.classList.add('d-none'); if (t) { t.classList.remove('is-invalid'); }">
                                        <i class="bi bi-x-lg me-0.5"></i>Batal
                                    </button>
                                @endif
                            </div>
                            <div class="card-body p-3">
                                @if ($hideNotesInitially)
                                    <div class="text-muted mb-2" style="font-size: 0.78rem;">
                                        Isi alasan revisi minimal 10 karakter, lalu klik <strong>Kembalikan ke Draf</strong> kembali untuk mengirim ke Unit Pengusul.
                                    </div>
                                @endif
                                <div class="position-relative">
                                    <textarea id="catatan-disposisi-{{ $doc->id }}" name="notes" rows="3" maxlength="500" placeholder="{{ in_array($doc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true) ? 'Tuliskan alasan perpanjangan atau poin klausul yang diubah pada Adendum...' : ($hideNotesInitially ? 'Tuliskan bagian pasal, data, atau lampiran yang perlu diperbaiki...' : 'Tuliskan catatan pengajuan atau arahan (opsional)...') }}" class="form-control" style="border-color: #E2E4EC; font-size: 0.85rem; resize: none;" oninput="var c = document.getElementById('char-counter-{{ $doc->id }}'); if (c) c.textContent = this.value.length + ' / 500'; this.classList.remove('is-invalid');"></textarea>
                                    <span id="char-counter-{{ $doc->id }}" class="position-absolute text-muted" style="bottom: 8px; right: 12px; font-size: 0.74rem; font-family: monospace;">0 / 500</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- 6. Riwayat Jejak Audit (Collapsible) -->
                    <div class="mb-2">
                        <button class="btn btn-sm btn-link p-0 text-decoration-none fw-semibold d-flex align-items-center gap-1.5 text-muted" type="button" data-bs-toggle="collapse" data-bs-target="#auditCollapse_{{ $doc->id }}" aria-expanded="false" style="font-size: 0.8rem;">
                            <i class="bi bi-clock-history"></i>
                            <span>Riwayat Perubahan Dokumen ({{ $doc->auditTrails->count() }} Catatan)</span>
                            <i class="bi bi-chevron-down" style="font-size: 0.72rem;"></i>
                        </button>
                        <div class="collapse mt-2" id="auditCollapse_{{ $doc->id }}">
                            <div class="border rounded p-2.5 bg-light small" style="max-height: 150px; overflow-y: auto; font-size: 0.78rem;">
                                @forelse ($doc->auditTrails->sortByDesc('id') as $audit)
                                    <div class="border-bottom pb-1.5 mb-1.5">
                                        <div class="d-flex justify-content-between text-muted" style="font-size: 0.74rem;">
                                            <span class="fw-bold text-dark">{{ $audit->actor }} ({{ \App\Services\FSMWorkflowEngineService::getRoleLabel($audit->role) }})</span>
                                            <span>{{ $audit->timestamp_wita }}</span>
                                        </div>
                                        <div class="text-dark mt-0.5">
                                            <span class="badge bg-secondary" style="font-size: 0.68rem;">{{ \App\Services\FSMWorkflowEngineService::getEventLabel($audit->event) }}</span>
                                            <span class="text-muted">{{ \App\Services\FSMWorkflowEngineService::getStatusLabel($audit->from_status) }} &rarr; {{ \App\Services\FSMWorkflowEngineService::getStatusLabel($audit->to_status) }}:</span>
                                            {{ $audit->notes }}
                                        </div>
                                    </div>
                                @empty
                                    <div class="text-muted text-center py-1">Belum ada riwayat perubahan dokumen.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                <script>
                    (function () {
                        var colEl = document.getElementById('renewCollapse_{{ $doc->id }}');
                        var notesBox = document.getElementById('fsmReturnNotesBox_{{ $doc->id }}');
                        if (colEl && notesBox) {
                            colEl.addEventListener('shown.bs.collapse', function () {
                                notesBox.classList.remove('d-none');
                            });
                            @if ($doc->status === 'ACTIVE')
                            colEl.addEventListener('hidden.bs.collapse', function () {
                                notesBox.classList.add('d-none');
                            });
                            @endif
                        }
                    })();

                    function validateAddendumSubmit_{{ $doc->id }}(requireOpenCollapse) {
                        var colEl = document.getElementById('renewCollapse_{{ $doc->id }}');
                        var notesBox = document.getElementById('fsmReturnNotesBox_{{ $doc->id }}');
                        if (requireOpenCollapse && colEl && !colEl.classList.contains('show')) {
                            if (window.bootstrap && bootstrap.Collapse) {
                                bootstrap.Collapse.getOrCreateInstance(colEl).show();
                            } else {
                                colEl.classList.add('show');
                            }
                            if (notesBox) notesBox.classList.remove('d-none');
                            colEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            return false;
                        }
                        if (notesBox) notesBox.classList.remove('d-none');
                        var typeEl = document.getElementById('addendumTypeSelect_{{ $doc->id }}');
                        var durEl = document.getElementById('addendumDurationSelect_{{ $doc->id }}');
                        var customEl = document.getElementById('customEndDateInput_{{ $doc->id }}');
                        if (typeEl && durEl && (typeEl.value === 'Perpanjangan Masa Berlaku' || typeEl.value === 'Perpanjangan & Perubahan Klausul') && durEl.value === 'keep') {
                            durEl.focus();
                            alert('Jenis "' + typeEl.value + '" memerlukan tambahan durasi atau tanggal berakhir baru (tidak dapat memilih "Tetap").');
                            return false;
                        }
                        if (durEl && durEl.value === 'custom_date' && customEl && !customEl.value) {
                            customEl.focus();
                            alert('Pilih tanggal berakhir usulan baru terlebih dahulu.');
                            return false;
                        }
                        var noteEl = document.getElementById('catatan-disposisi-{{ $doc->id }}');
                        if (noteEl && noteEl.value.trim().length < 5) {
                            noteEl.classList.add('is-invalid');
                            noteEl.focus();
                            alert('Tuliskan alasan atau poin perubahan Adendum minimal 5 karakter pada kolom Catatan / Alasan Adendum terlebih dahulu.');
                            return false;
                        }
                        return true;
                    }

                    function validateReturnDraft_{{ $doc->id }}() {
                        var box = document.getElementById('fsmReturnNotesBox_{{ $doc->id }}');
                        var noteEl = document.getElementById('catatan-disposisi-{{ $doc->id }}');
                        if (box && box.classList.contains('d-none')) {
                            box.classList.remove('d-none');
                            box.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            if (noteEl) {
                                noteEl.focus();
                            }
                            return false;
                        }
                        if (noteEl && noteEl.value.trim().length < 10) {
                            noteEl.classList.add('is-invalid');
                            noteEl.focus();
                            alert('Wajib menuliskan alasan pengembalian / poin revisi (minimal 10 karakter) agar Unit Pengusul mengetahui bagian yang harus diperbaiki.');
                            return false;
                        }
                        return confirm('KONFIRMASI PENGEMBALIAN KE DRAF:\n\nDokumen {{ $doc->doc_id }} akan dikembalikan ke Unit Pengusul beserta catatan revisi Anda. Lanjutkan?');
                    }

                    function validateActivate_{{ $doc->id }}(hasExistingSignedFile) {
                        var checks = document.querySelectorAll('.fsm-activate-check-{{ $doc->id }}');
                        for (var i = 0; i < checks.length; i++) {
                            if (!checks[i].checked) {
                                checks[i].focus();
                                alert('Silakan pastikan dan centang kedua butir Checklist Kepatuhan Berkas Fisik (TTD Basah & Meterai) sebelum mengaktifkan naskah.');
                                return false;
                            }
                        }
                        var pNum = document.getElementById('modal_partner_docnum_{{ $doc->id }}');
                        if (pNum && pNum.value.trim() === '') {
                            pNum.focus();
                            alert('Nomor Naskah Pihak II (Mitra) wajib diisi (ketik "-" jika mitra tidak menerbitkan nomor).');
                            return false;
                        }
                        var sDate = document.getElementById('modal_start_date_{{ $doc->id }}');
                        if (sDate && sDate.value.trim() === '') {
                            sDate.focus();
                            alert('Tanggal Mulai berlaku dokumen wajib diisi.');
                            return false;
                        }
                        var eDate = document.getElementById('modal_end_date_{{ $doc->id }}');
                        if (eDate && eDate.value.trim() === '') {
                            eDate.focus();
                            alert('Tanggal Berakhir berlaku dokumen wajib diisi.');
                            return false;
                        }
                        if (sDate && eDate && eDate.value < sDate.value) {
                            eDate.focus();
                            alert('Tanggal Berakhir tidak boleh lebih awal dari Tanggal Mulai.');
                            return false;
                        }
                        var scanEl = document.getElementById('modal_signed_scan_{{ $doc->id }}');
                        if (!hasExistingSignedFile && scanEl && (!scanEl.files || scanEl.files.length === 0)) {
                            scanEl.focus();
                            alert('Wajib mengunggah scan PDF naskah asli yang telah ditandatangani basah dan bermeterai sebelum mengaktifkan dokumen.');
                            return false;
                        }
                        return true;
                    }
                </script>
            </div>

            <!-- 7. Sticky Modal Footer (Terproteksi RBAC & Ukuran Tombol Seragam) -->
            <div class="modal-footer fsm-footer">
                <div class="text-muted" style="font-size: 0.8rem;">
                    <i class="bi bi-person-badge text-primary me-1"></i>Peran Aktif: <strong class="text-dark">{{ \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole) }}</strong>
                    @if (!$hasAnyTransitionAuth && $doc->status !== 'CANCELLED')
                        <span class="ms-1 text-warning-emphasis">(Hanya Pantau)</span>
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                    <!-- Tombol Hapus Draft / Dokumen (Destructive Button di Footer) -->
                    @if ($canDelete)
                        <button type="button" class="fsm-btn-destructive" onclick="if (confirm('KONFIRMASI PENGHAPUSAN DOKUMEN:\n\nApakah Anda yakin ingin menghapus naskah {{ $doc->doc_id }} ({{ addslashes($doc->partner_name) }}) secara permanen?\n\nPERHATIAN: Tindakan ini tidak dapat dibatalkan.')) { document.getElementById('deleteForm_{{ $doc->id }}').submit(); }">
                            <i class="bi bi-trash"></i>
                            <span>{{ $doc->status === 'DRAFT' ? 'Hapus Draf' : 'Hapus Dokumen' }}</span>
                        </button>
                    @endif

                    <!-- Tombol Safe Exit Siklus Adendum / Batalkan Pengajuan -->
                    @if ($isInAddendumCycle && $hasAnyTransitionAuth)
                        <button type="button" class="fsm-btn-warning-outline" onclick="if (confirm('BATALKAN SIKLUS ADENDUM:\n\nProses adendum untuk {{ $doc->doc_id }} akan dibatalkan dan dokumen dipulihkan utuh ke status {{ $prevStatusAddendumLabel }}. Lanjutkan?')) { var f = document.getElementById('cancelAddendumForm_{{ $doc->id }}'); var n = document.getElementById('catatan-disposisi-{{ $doc->id }}'); if (f && n) f.querySelector('[name=notes]').value = n.value; f.submit(); }">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Batalkan Adendum (Pulihkan ke {{ $prevStatusAddendumLabel }})</span>
                        </button>
                    @elseif ($doc->status === 'DRAFT' && $canFsmEvent('CANCEL'))
                        <button type="submit" name="event" value="CANCEL" class="fsm-btn-secondary" onclick="return confirm('KONFIRMASI PEMBATALAN PENGAJUAN:\n\nDokumen {{ $doc->doc_id }} akan berstatus DIBATALKAN (CANCELLED) secara permanen di arsip dan tidak dapat diajukan kembali. Lanjutkan?')">
                            <i class="bi bi-slash-circle"></i>
                            <span>Batalkan Pengajuan</span>
                        </button>
                    @endif

                    <!-- Tombol Kembalikan / Tutup -->
                    @if (in_array($doc->status, ['REVIEW', 'VERIFIED']) && $canFsmEvent('RETURN_TO_DRAFT'))
                        <button type="submit" name="event" value="RETURN_TO_DRAFT" class="fsm-btn-secondary" onclick="return validateReturnDraft_{{ $doc->id }}();">
                            <i class="bi bi-arrow-counterclockwise"></i>
                            <span>Kembalikan ke Draf</span>
                        </button>
                    @elseif ($doc->status !== 'DRAFT')
                        <button type="button" class="fsm-btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-lg"></i>
                            <span>Tutup</span>
                        </button>
                    @endif

                    <!-- Tombol Aksi Utama (Primary Button Sesuai Status & RBAC) -->
                    @if ($doc->status === 'DRAFT' && $canFsmEvent('SUBMIT'))
                        <button type="submit" name="event" value="SUBMIT" class="fsm-btn-primary shadow-sm">
                            <i class="bi bi-send"></i>
                            <span>Ajukan ke Pemeriksaan</span>
                        </button>
                    @elseif ($doc->status === 'REVIEW' && $canFsmEvent('VERIFY'))
                        <button type="submit" name="event" value="VERIFY" class="fsm-btn-primary shadow-sm">
                            <i class="bi bi-patch-check-fill"></i>
                            <span>Setujui &amp; Siapkan Tanda Tangan</span>
                        </button>
                    @elseif ($doc->status === 'VERIFIED' && $canFsmEvent('ACTIVATE'))
                        <button type="submit" name="event" value="ACTIVATE" class="fsm-btn-primary shadow-sm" onclick="return validateActivate_{{ $doc->id }}({{ $hasPhysicalSignedPdf ? 'true' : 'false' }});">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Sahkan &amp; Aktifkan</span>
                        </button>
                    @elseif (($doc->status === 'WARNING' || $doc->status === 'EXPIRED') && $canFsmEvent('RENEW'))
                        @if ($doc->status === 'WARNING' && $canFsmEvent('EXPIRE'))
                            <button type="submit" name="event" value="EXPIRE" class="fsm-btn-danger-outline" onclick="return confirm('Tandai dokumen {{ $doc->doc_id }} sebagai Kedaluwarsa?')">
                                <i class="bi bi-clock-history"></i>
                                <span>Tandai Kedaluwarsa</span>
                            </button>
                        @endif
                        <button type="submit" name="event" value="RENEW" class="fsm-btn-primary shadow-sm" onclick="return validateAddendumSubmit_{{ $doc->id }}(false);">
                            <i class="bi bi-arrow-repeat"></i>
                            <span>Inisiasi Perpanjangan</span>
                        </button>
                    @elseif ($doc->status === 'ACTIVE')
                        @if (!empty($fullFsmMatrix['ACTIVE']['TRIGGER_WARNING']) && $canFsmEvent('TRIGGER_WARNING'))
                            <button type="submit" name="event" value="TRIGGER_WARNING" class="fsm-btn-warning-outline">
                                <i class="bi bi-bell"></i>
                                <span>Tandai Peringatan H-90</span>
                            </button>
                        @endif
                        @if ($canFsmEvent('RENEW'))
                            <button type="submit" name="event" value="RENEW" class="fsm-btn-primary shadow-sm" onclick="return validateAddendumSubmit_{{ $doc->id }}(true);">
                                <i class="bi bi-arrow-repeat"></i>
                                <span>Ajukan Adendum</span>
                            </button>
                        @endif
                    @endif
                </div>
            </div>
            </form>

            <!-- Form Tersembunyi untuk Safe Exit Pembatalan Adendum & Hapus Dokumen (Di luar #fsmForm_) -->
            @if ($isInAddendumCycle && $hasAnyTransitionAuth)
                <form method="POST" action="{{ route('simkerma.cancel-addendum') }}" id="cancelAddendumForm_{{ $doc->id }}" class="d-none">
                    @csrf
                    <input type="hidden" name="doc_id" value="{{ $doc->doc_id }}">
                    <input type="hidden" name="notes" value="">
                    @if (request()->query('view') === 'detail')
                        <input type="hidden" name="redirect_view" value="detail">
                    @endif
                </form>
            @endif

            @if ($canDelete)
                <form method="POST" action="{{ route('simkerma.delete-draft') }}" id="deleteForm_{{ $doc->id }}" class="d-none">
                    @csrf
                    <input type="hidden" name="doc_id" value="{{ $doc->doc_id }}">
                </form>
            @endif

        </div>
    </div>
</div>
