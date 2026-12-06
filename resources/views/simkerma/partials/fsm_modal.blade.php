@php
    // Lookup berkas dokumen naskah (PDF/DOCX)
    $pdfDocUrl = null;
    $rawFile = $doc->signed_file ?: $doc->draft_file;
    if (!empty($rawFile)) {
        $fPath = str_starts_with($rawFile, 'uploads/') ? $rawFile : 'uploads/documents/' . $rawFile;
        if (file_exists(public_path($fPath))) {
            $pdfDocUrl = asset($fPath);
        }
    }

    $docxDocUrl = null;
    if (!empty($doc->docx_path)) {
        $dxPath = str_starts_with($doc->docx_path, 'uploads/') ? $doc->docx_path : $doc->docx_path;
        if (file_exists(public_path($dxPath))) {
            $docxDocUrl = asset($dxPath);
        }
    }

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
    $canFsmEvent = function (string $ev) use ($activeRole, $fsmMatrixRow): bool {
        if (in_array($activeRole, ['MASTER', 'ADMIN'], true)) {
            return true;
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

    $canDelete = (($doc->status === 'DRAFT' && !($doc->isInAddendumCycle())) || $activeRole === 'MASTER' || $activeRole === 'ADMIN');
    $isInAddendumCycle = method_exists($doc, 'isInAddendumCycle') && $doc->isInAddendumCycle();
    $addendumSnap = $isInAddendumCycle ? ($doc->active_snapshot ?? []) : [];
    $prevStatusAddendumLabel = \App\Services\FSMWorkflowEngineService::getStatusLabel($addendumSnap['previous_status'] ?? 'ACTIVE');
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
                        <p class="text-white-50 mb-0 d-flex align-items-center flex-wrap gap-2 mt-0.5" style="font-size: 0.8rem;">
                            <span class="badge bg-white text-dark fw-bold px-1.5 py-0.5" style="font-size: 0.7rem;">{{ $doc->doc_type }}</span>
                            @if ($doc->addendum_badge_label)
                                <span class="badge fw-bold px-2 py-0.5" style="font-size: 0.7rem; background-color: #fde68a; color: #78350f;">
                                    <i class="bi bi-arrow-repeat me-1"></i>{{ $doc->addendum_badge_label }}
                                </span>
                            @endif
                            <span class="font-monospace">{{ $doc->doc_number ?: 'No. Reg: ' . $doc->reg_id }}</span>
                            <span>&bull;</span>
                            <span class="text-white">{{ $doc->partner_name }}</span>
                        </p>
                    </div>
                </div>
                <button type="button" class="fsm-close-btn" data-bs-dismiss="modal" aria-label="Tutup detail pengajuan">
                    <i class="bi bi-x-lg fs-5"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-3 p-md-4">

                <!-- 1. 6-Stage Horizontal Workflow Stepper Sesuai FSM-UI.html -->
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
                                        <span class="mt-2 px-2.5 py-0.5 rounded text-white fw-bold" style="background-color: #DC2626; font-size: 0.72rem;">Dibatalkan</span>
                                    @elseif ($sIdx === $activeIdx)
                                        <!-- Tahap Aktif -->
                                        @if ($isWarningStatus)
                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-dark shadow-sm" style="width: 32px; height: 32px; background-color: #f59e0b; font-size: 0.85rem;">
                                                <i class="bi bi-bell-fill"></i>
                                            </div>
                                            <span class="mt-2 px-2.5 py-0.5 rounded text-dark fw-bold shadow-2xs" style="background-color: #fbbf24; font-size: 0.72rem;">Peringatan (H-90)</span>
                                        @else
                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white shadow-sm" style="width: 32px; height: 32px; background-color: #5156be; font-size: 0.85rem;">
                                                <i class="bi {{ $stg['icon'] }}"></i>
                                            </div>
                                            <span class="mt-2 px-3 py-0.5 rounded text-white fw-bold shadow-2xs" style="background-color: #5156be; font-size: 0.72rem;">{{ $stg['label'] }}</span>
                                        @endif
                                    @elseif ($sIdx < $activeIdx)
                                        <!-- Tahap Selesai Dilalui -->
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white" style="width: 24px; height: 24px; margin-top: 4px; background-color: #5156be; font-size: 0.75rem;">
                                            <i class="bi bi-check-lg"></i>
                                        </div>
                                        <span class="mt-2 fw-semibold" style="color: #5156be; font-size: 0.72rem;">{{ $stg['label'] }}</span>
                                    @else
                                        <!-- Tahap Belum Aktif -->
                                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-white border" style="width: 24px; height: 24px; margin-top: 4px; border-color: #E2E4EC !important; border-width: 2px !important;"></div>
                                        <span class="mt-2" style="color: #5E6472; font-size: 0.72rem;">{{ $stg['label'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </nav>

                <!-- 2. Ringkasan Singkat Konteks Dokumen (Hemat Ruang agar Tombol Aksi Langsung Terlihat) -->
                <div class="border rounded p-2.5 mb-3 bg-light" style="border-color: #E2E4EC !important;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-column gap-0.5" style="min-width: 0; flex: 1 1 320px;">
                            <div class="d-flex flex-wrap align-items-center gap-2 small text-muted" style="font-size: 0.74rem;">
                                <span class="font-monospace fw-semibold text-dark">{{ $doc->reg_id }}</span>
                                <span>&bull;</span>
                                <span><strong>Unit:</strong> {{ $doc->unit }}</span>
                                <span>&bull;</span>
                                <span><strong>Masa:</strong> {{ $doc->validity ?: 'Belum Ditetapkan' }}</span>
                                @if (!empty($doc->start_date) && !empty($doc->end_date))
                                    <span>({{ $doc->start_date->format('d M Y') }} &ndash; {{ $doc->end_date->format('d M Y') }})</span>
                                @endif
                            </div>
                            <div class="small text-secondary text-truncate" style="font-size: 0.75rem;" title="{{ $doc->scope ?: ($doc->description ?: '') }}">
                                <strong>Ruang Lingkup:</strong> {{ $doc->scope ?: ($doc->description ?: 'Pendidikan, Penelitian, Pengabdian kepada Masyarakat, dan Pengembangan SDM.') }}
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1 flex-shrink-0">
                            @if ($pdfDocUrl)
                                <a href="{{ $pdfDocUrl }}" target="_blank" class="btn btn-sm btn-outline-danger py-1 px-2 d-inline-flex align-items-center gap-1 fw-semibold" style="font-size: 0.75rem;">
                                    <i class="bi bi-file-earmark-pdf-fill"></i> Naskah PDF
                                </a>
                            @else
                                <span class="badge bg-white text-muted border py-1.5 px-2 fw-normal" style="font-size: 0.72rem;">PDF Belum Ada</span>
                            @endif
                            @if ($docxDocUrl)
                                <a href="{{ $docxDocUrl }}" download class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                    <i class="bi bi-file-earmark-word-fill"></i> .docx
                                </a>
                            @endif
                            <button type="button" class="btn btn-sm btn-light border py-1 px-2 text-secondary" style="font-size: 0.73rem;" data-bs-toggle="collapse" data-bs-target="#fsmMetaMore_{{ $doc->id }}">
                                Detail Pihak <i class="bi bi-chevron-down"></i>
                            </button>
                            <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]) }}" class="btn btn-sm btn-outline-primary py-1 px-2 d-inline-flex align-items-center gap-1 fw-semibold" style="font-size: 0.75rem;" title="Buka halaman Detail Dokumen lengkap">
                                <i class="bi bi-eye"></i> Detail Lengkap
                            </a>
                        </div>
                    </div>
                    <div class="collapse mt-2 pt-2 border-top" id="fsmMetaMore_{{ $doc->id }}" style="font-size: 0.74rem;">
                        <div class="row g-2">
                            <div class="col-sm-6">
                                <div><span class="text-muted">Penandatangan UNIPAR:</span> <strong>{{ $doc->first_party_signer ?: 'Rektor Universitas Parna Raya' }}</strong></div>
                                <div><span class="text-muted">No. Pihak I:</span> <span class="font-monospace">{{ $doc->doc_number ?: '-' }}</span></div>
                            </div>
                            <div class="col-sm-6">
                                <div><span class="text-muted">Penandatangan Mitra:</span> <strong>{{ $doc->second_party_signer ?: ($doc->pic_second_party ?: 'Pimpinan Mitra') }}</strong></div>
                                <div><span class="text-muted">No. Pihak II:</span> <span class="font-monospace">{{ $doc->partner_doc_number ?: '-' }}</span></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Transisi Status FSM -->
                <form method="POST" action="{{ route('simkerma.transition') }}" id="fsmForm_{{ $doc->id }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="doc_id" value="{{ $doc->doc_id }}">
                    <input type="hidden" name="actor_role" value="{{ $activeRole }}">
                    <input type="hidden" name="actor_name" value="{{ auth()->check() ? auth()->user()->name : 'Pejabat UNIPAR' }}">
                    <input type="hidden" name="enforce_addendum_reason" value="1">
                    @if (request()->query('view') === 'detail')
                        <input type="hidden" name="redirect_view" value="detail">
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
                                    <i class="bi bi-layers-half me-1"></i> {{ $doc->addendum_badge_label }} &mdash; Perbandingan Kontrak Induk vs. Usulan
                                </span>
                                <span class="badge bg-white text-primary border" style="font-size: 0.68rem;">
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
                                        <div class="text-primary fw-bold mb-0.5" style="font-size: 0.68rem; text-transform: uppercase;">Usulan Adendum Baru</div>
                                        <div><strong>Durasi Usulan:</strong> {{ $addendumSnap['proposed_validity'] ?: ($doc->validity ?: '-') }}@if ($propEndStr) <span class="text-muted">(s.d. {{ $propEndStr }})</span>@endif</div>
                                        <div class="text-secondary"><strong>Alasan:</strong> {{ $addendumSnap['addendum_reason'] ?: '-' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($isWarningStatus)
                        <div class="alert alert-warning py-2 px-3 small mb-3 d-flex align-items-center gap-2 border-warning-subtle">
                            <i class="bi bi-exclamation-triangle-fill fs-5 text-warning-emphasis"></i>
                            <div>
                                <strong>Peringatan Dini Masa Berlaku (WARNING H-90):</strong> Masa berlaku dokumen mendekati akhir. Segera inisiasi perpanjangan atau adendum ke status <strong>DRAFT</strong>.
                            </div>
                        </div>
                    @endif

                    <!-- FORM KHUSUS STATUS DRAFT (Persiapan Pengajuan & Stempel QR Code Otomatis) -->
                    @if ($doc->status === 'DRAFT')
                        @if ($canFsmEvent('SUBMIT'))
                        <div class="fsm-card-elevated mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-send-check-fill fs-6"></i>
                                    <span>Persiapan Pengajuan ke Pemeriksaan Legal</span>
                                </div>
                                <span class="badge" style="background-color: #5156be; font-size: 0.65rem;">Stempel QR Otomatis</span>
                            </div>
                            <div class="card-body">
                                <div class="text-muted mb-2" style="font-size: 0.74rem;">
                                    Saat naskah diajukan, sistem otomatis membubuhkan <strong>stempel QR Code verifikasi</strong> pada pojok kanan bawah halaman terakhir draf PDF.
                                </div>
                                <div class="row g-2">
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Ukuran Kertas Stempel:</label>
                                        <select name="paper_size" class="form-select form-select-sm bg-white">
                                            <option value="A4" {{ ($doc->paper_size ?: 'A4') === 'A4' ? 'selected' : '' }}>A4 (210 &times; 297 mm)</option>
                                            <option value="F4" {{ $doc->paper_size === 'F4' ? 'selected' : '' }}>F4 / Folio (215 &times; 330 mm)</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-8">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Unggah / Perbarui Draf Naskah (PDF, Opsional):</label>
                                        <input type="file" name="draft_file" class="form-control form-control-sm" accept=".pdf">
                                    </div>
                                </div>
                            </div>
                        </div>
                        @else
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <div>
                                <strong>Draf Usulan:</strong> Pengajuan naskah ke meja pemeriksaan dilakukan oleh <strong>Unit Pengusul</strong> atau <strong>Admin</strong>.
                            </div>
                        </div>
                        @endif
                    @endif

                    <!-- FORM KHUSUS STATUS REVIEW (Checklist Telaah Substansi & Mutu Hukum) -->
                    @if ($doc->status === 'REVIEW')
                        @if ($canFsmEvent('VERIFY') || $canFsmEvent('RETURN_TO_DRAFT'))
                        <div class="fsm-card-elevated mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-clipboard2-check-fill fs-6"></i>
                                    <span>Penelaahan Mutu &amp; Persetujuan Pimpinan / Tim Legal</span>
                                </div>
                                <span class="badge" style="background-color: #5156be; font-size: 0.65rem;">Evaluasi Mutu &amp; IKU 6</span>
                            </div>
                            <div class="card-body">
                                <div class="text-muted mb-2" style="font-size: 0.74rem;">
                                    Pimpinan Rektorat &amp; Tim Legal menelaah kepatuhan Tridharma, keadilan klausul hukum, proyeksi capaian IKU 6, serta mengonfirmasi Nomor Naskah resmi UNIPAR sebelum naskah dibekukan untuk penandatanganan fisik.
                                </div>

                                <!-- ALOKASI / KONFIRMASI NOMOR NASKAH RESMI UNIPAR -->
                                <div class="mb-3 p-2.5 rounded border bg-light">
                                    <label class="form-label fw-bold text-dark mb-1 d-flex justify-content-between align-items-center" style="font-size: 0.75rem;">
                                        <span><i class="bi bi-hash text-primary me-1"></i> Nomor Naskah Resmi UNIPAR (Pihak I):</span>
                                        <span class="badge bg-white text-secondary border fw-normal">Diterbitkan Tata Usaha / Rektorat</span>
                                    </label>
                                    <input type="text" name="doc_number" class="form-control form-control-sm font-monospace bg-white" 
                                           value="{{ (!empty($doc->doc_number) && $doc->doc_number !== '-') ? $doc->doc_number : '' }}" 
                                           placeholder="Contoh: 045/UNIPAR/MoA/X/2026 (Kosongkan jika tetap menggunakan nomor draf)">
                                    <div class="text-muted mt-1" style="font-size: 0.68rem;">
                                        Nomor naskah resmi ini akan dicetak pada lembar fisik sebelum proses penandatanganan basah oleh Pimpinan.
                                    </div>
                                </div>

                                <div class="list-group list-group-flush border rounded mb-2">
                                    <label class="list-group-item d-flex align-items-start gap-2 py-2 px-3 bg-light-subtle">
                                        <input class="form-check-input flex-shrink-0 mt-1" type="checkbox" name="substance_tridharma" value="1" checked>
                                        <div>
                                            <strong class="d-block text-dark" style="font-size: 0.75rem;">1. Kesesuaian Substansi Tridharma &amp; Kurikulum MBKM</strong>
                                            <span class="text-muted" style="font-size: 0.68rem;">Muatan kegiatan selaras dengan kurikulum prodi (Pendidikan/Magang, Riset Dosen, atau Pengabdian PKM).</span>
                                        </div>
                                    </label>
                                    <label class="list-group-item d-flex align-items-start gap-2 py-2 px-3 bg-light-subtle">
                                        <input class="form-check-input flex-shrink-0 mt-1" type="checkbox" name="legal_fairness" value="1" checked>
                                        <div>
                                            <strong class="d-block text-dark" style="font-size: 0.75rem;">2. Keadilan Klausul Hukum &amp; Hak Kewajiban Berimbang</strong>
                                            <span class="text-muted" style="font-size: 0.68rem;">Hak mahasiswa dan dosen terlindungi, kepemilikan HAKI jelas, serta tidak membebani anggaran sepihak.</span>
                                        </div>
                                    </label>
                                    <label class="list-group-item d-flex align-items-start gap-2 py-2 px-3 bg-light-subtle">
                                        <input class="form-check-input flex-shrink-0 mt-1" type="checkbox" name="iku6_benefit" value="1" checked>
                                        <div>
                                            <strong class="d-block text-dark" style="font-size: 0.75rem;">3. Kontribusi Manfaat Nyata Capaian IKU 6 Perguruan Tinggi</strong>
                                            <span class="text-muted" style="font-size: 0.68rem;">Mendukung rekognisi SKS, praktisi mengajar, sertifikat kompetensi mahasiswa, atau publikasi.</span>
                                        </div>
                                    </label>
                                </div>
                                <small class="text-muted d-block" style="font-size: 0.7rem;">
                                    <i class="bi bi-info-circle text-primary me-1"></i> Persetujuan draf akan mengunci data pokok perjanjian. Penandatanganan fisik dilakukan pada tahap <strong>Siap Tanda Tangan</strong>.
                                </small>
                            </div>
                        </div>
                        @else
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <div>
                                <strong>Menunggu Penelaahan &amp; Persetujuan:</strong> Peran aktif Anda (<strong>{{ \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole) }}</strong>) hanya dapat memantau status. Persetujuan atau pengembalian pada tahap <strong>Pemeriksaan Legal</strong> dilakukan oleh <strong>Pimpinan Rektorat</strong> atau <strong>Tim Legal</strong>.
                            </div>
                        </div>
                        @endif
                    @endif

                    <!-- FORM KHUSUS STATUS VERIFIED (Pengesahan Fisik: Nomor Mitra, Tanggal Mulai, Scan PDF Asli) -->
                    @if ($doc->status === 'VERIFIED')
                        @if ($canFsmEvent('ACTIVATE'))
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
                        <div class="fsm-card-elevated mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-pen-fill fs-6"></i>
                                    <span>Pengesahan Naskah Fisik &amp; Aktivasi (Pimpinan Rektorat)</span>
                                </div>
                                <span class="badge" style="background-color: #5156be; font-size: 0.65rem;">Pengesahan Naskah Sah</span>
                            </div>
                            <div class="card-body">
                                <div class="text-muted mb-2" style="font-size: 0.74rem;">
                                    Setelah naskah ditandatangani basah oleh Rektor dan mitra serta dibubuhi meterai fisik Rp10.000, lengkapi nomor naskah Pihak II (Mitra) dan unggah berkas scan untuk aktivasi.
                                </div>

                                <!-- CHECKLIST KEPATUHAN PENGESAHAN FISIK -->
                                <div class="mb-3">
                                    <div class="fw-bold text-dark mb-1 d-flex align-items-center gap-1" style="font-size: 0.75rem;">
                                        <i class="bi bi-shield-check text-primary"></i> Checklist Kepatuhan Berkas Fisik:
                                    </div>
                                    <div class="list-group list-group-flush border rounded">
                                        <label class="list-group-item d-flex align-items-start gap-2 py-2 px-3 bg-light-subtle">
                                            <input class="form-check-input flex-shrink-0 mt-0.5" type="checkbox" name="physical_signed" value="1" checked required>
                                            <div>
                                                <strong class="d-block text-dark" style="font-size: 0.74rem;">1. Penandatanganan Basah Kedua Belah Pihak</strong>
                                                <span class="text-muted" style="font-size: 0.68rem;">Naskah fisik telah ditandatangani asli oleh pejabat berwenang dari UNIPAR dan pihak Mitra.</span>
                                            </div>
                                        </label>
                                        <label class="list-group-item d-flex align-items-start gap-2 py-2 px-3 bg-light-subtle">
                                            <input class="form-check-input flex-shrink-0 mt-0.5" type="checkbox" name="physical_stamp_meterai" value="1" checked required>
                                            <div>
                                                <strong class="d-block text-dark" style="font-size: 0.74rem;">2. Pembubuhan Meterai Sah (Rp10.000) &amp; Cap Stempel Resmi</strong>
                                                <span class="text-muted" style="font-size: 0.68rem;">Naskah telah dibubuhi meterai fisik/e-Meterai dan cap stempel basah resmi dari kedua lembaga.</span>
                                            </div>
                                        </label>
                                    </div>
                                </div>

                                <div class="row g-2 mb-2">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Nomor Naskah Pihak I (UNIPAR):</label>
                                        <input type="text" name="doc_number" class="form-control form-control-sm bg-white font-monospace" value="{{ $doc->doc_number }}">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Nomor Naskah Pihak II (Mitra): <span class="text-danger">*</span></label>
                                        <input type="text" name="partner_doc_number" class="form-control form-control-sm bg-white font-monospace" value="{{ $doc->partner_doc_number }}" placeholder="Nomor resmi dari mitra" required>
                                        <div class="text-muted mt-0.5" style="font-size: 0.68rem;">Ketik '-' jika instansi mitra tidak menerbitkan nomor naskah internal.</div>
                                    </div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-calendar-event text-primary me-1"></i> Tanggal Mulai: <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" name="start_date" id="modal_start_date_{{ $doc->id }}" class="form-control form-control-sm bg-white" value="{{ $doc->start_date ? \Carbon\Carbon::parse($doc->start_date)->format('Y-m-d') : date('Y-m-d') }}" onchange="calcModalEndDate_{{ $doc->id }}()" required>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-hourglass-split text-primary me-1"></i> Masa Berlaku: <span class="text-danger">*</span>
                                        </label>
                                        <input type="text" name="validity" id="modal_validity_{{ $doc->id }}" class="form-control form-control-sm bg-white" value="{{ $doc->validity ?: '3 Tahun' }}" placeholder="Contoh: 3 Tahun" oninput="calcModalEndDate_{{ $doc->id }}()" required>
                                    </div>
                                    <div class="col-sm-4">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-calendar-check text-success me-1"></i> Tanggal Berakhir:
                                        </label>
                                        <input type="date" name="end_date" id="modal_end_date_{{ $doc->id }}" class="form-control form-control-sm bg-light" value="{{ $calcEndDate }}" title="Terhitung otomatis berdasarkan tanggal mulai dan masa berlaku">
                                    </div>
                                </div>
                                <div class="row g-2 mb-2">
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-calendar-check text-primary me-1"></i> Tanggal Penandatanganan Fisik:
                                        </label>
                                        <input type="date" name="date_signed" class="form-control form-control-sm bg-white" value="{{ $doc->date_signed ? $doc->date_signed->format('Y-m-d') : date('Y-m-d') }}">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">
                                            <i class="bi bi-file-earmark-check text-success me-1"></i> Unggah Scan TTD Basah &amp; Meterai (PDF):
                                        </label>
                                        <input type="file" name="signed_scan_file" class="form-control form-control-sm" accept=".pdf">
                                        <div class="text-muted mt-0.5" style="font-size: 0.68rem;">Disarankan mengunggah PDF scan sah agar arsip digital naskah tersedia lengkap.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <script>
                            function calcModalEndDate_{{ $doc->id }}() {
                                var s = document.getElementById('modal_start_date_{{ $doc->id }}').value;
                                var v = document.getElementById('modal_validity_{{ $doc->id }}').value;
                                if (!s) return;
                                var matchYr = v.match(/(\d+)\s*tahun/i) || v.match(/\b(\d{1,2})\b/);
                                var years = matchYr ? parseInt(matchYr[1], 10) : 1;
                                if (years < 1 || years >= 100) years = 1;
                                var parts = s.split('-');
                                if (parts.length === 3) {
                                    var y = parseInt(parts[0], 10) + years;
                                    var endVal = y + '-' + parts[1] + '-' + parts[2];
                                    var endEl = document.getElementById('modal_end_date_{{ $doc->id }}');
                                    if (endEl) endEl.value = endVal;
                                }
                            }
                        </script>
                        @else
                        <div class="alert alert-info py-2 px-3 small mb-3 d-flex align-items-center gap-2">
                            <i class="bi bi-shield-lock text-primary fs-5"></i>
                            <div>
                                <strong>Menunggu Pengesahan Fisik:</strong> Peran aktif Anda (<strong>{{ \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole) }}</strong>) hanya dapat memantau status. Pengesahan naskah pada tahap <strong>Siap Tanda Tangan</strong> dilakukan oleh <strong>Pimpinan Rektorat</strong>.
                            </div>
                        </div>
                        @endif
                    @endif

                    <!-- FORM KHUSUS STATUS ACTIVE / WARNING / EXPIRED (Perpanjangan / Adendum Terstruktur) -->
                    @if (in_array($doc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true) && $canFsmEvent('RENEW'))
                        @php
                            $isRenewExpandedByDefault = in_array($doc->status, ['WARNING', 'EXPIRED'], true);
                            $baseEndRef = ($doc->end_date && $doc->end_date->isFuture()) ? $doc->end_date : now();
                        @endphp
                        <div class="fsm-card-elevated mb-3">
                            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-arrow-repeat fs-6"></i>
                                    <span>Inisiasi Naskah Perpanjangan / Adendum</span>
                                </div>
                                @if ($doc->status === 'ACTIVE')
                                    <button type="button" class="btn btn-sm btn-outline-primary py-0.5 px-2.5 fw-semibold" style="font-size: 0.74rem;" data-bs-toggle="collapse" data-bs-target="#renewCollapse_{{ $doc->id }}" aria-expanded="false">
                                        <i class="bi bi-sliders me-1"></i> Isi Form Adendum
                                    </button>
                                @else
                                    <span class="badge bg-warning text-dark border">Kembali ke Draf Usulan</span>
                                @endif
                            </div>
                            <div class="collapse {{ $isRenewExpandedByDefault ? 'show' : '' }}" id="renewCollapse_{{ $doc->id }}" data-base-end="{{ $baseEndRef->format('Y-m-d') }}">
                                <div class="card-body">
                                    <div class="alert alert-light border py-1.5 px-2.5 small mb-2.5" style="font-size: 0.74rem;">
                                        <i class="bi bi-shield-check text-success me-1"></i>
                                        Kontrak induk yang masih berlaku <strong>tetap terlindungi secara hukum</strong> selama proses Adendum berlangsung, dan dapat dibatalkan kapan saja untuk kembali ke status aktif semula.
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Jenis Adendum: <span class="text-danger">*</span></label>
                                            <select name="addendum_type" class="form-select form-select-sm bg-white">
                                                <option value="Perpanjangan Masa Berlaku">Perpanjangan Masa Berlaku</option>
                                                <option value="Perubahan Klausul / Ruang Lingkup">Perubahan Klausul / Ruang Lingkup</option>
                                                <option value="Perpanjangan & Perubahan Klausul">Perpanjangan &amp; Perubahan Klausul</option>
                                            </select>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Usulan Masa Berlaku Baru:</label>
                                            <select name="addendum_duration" id="addendumDurationSelect_{{ $doc->id }}" class="form-select form-select-sm bg-white" onchange="updateAddendumDurationPreview_{{ $doc->id }}(this)">
                                                @if ($doc->status === 'ACTIVE')
                                                    <option value="keep">Tetap (Sesuai Naskah Aktif Saat Ini)</option>
                                                @endif
                                                <option value="1">1 Tahun Tambahan</option>
                                                <option value="2">2 Tahun Tambahan</option>
                                                <option value="3" {{ $doc->status !== 'ACTIVE' ? 'selected' : '' }}>3 Tahun Tambahan</option>
                                                <option value="5">5 Tahun Tambahan</option>
                                                <option value="custom_date">Pilih Tanggal Berakhir Khusus...</option>
                                            </select>
                                            <div id="addendumEndPreview_{{ $doc->id }}" class="text-primary mt-1" style="font-size: 0.7rem;"></div>
                                        </div>
                                    </div>
                                    <div class="row g-2 mb-1">
                                        <div class="col-sm-6 d-none" id="customEndDateCol_{{ $doc->id }}">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Tanggal Berakhir Usulan Baru:</label>
                                            <input type="date" name="proposed_end_date" id="customEndDateInput_{{ $doc->id }}" class="form-control form-control-sm bg-white" min="{{ date('Y-m-d') }}">
                                        </div>
                                        <div class="col-sm-6 flex-grow-1">
                                            <label class="form-label fw-bold text-dark mb-1" style="font-size: 0.75rem;">Unggah Draf Adendum (PDF / DOCX, Opsional):</label>
                                            <input type="file" name="draft_file" class="form-control form-control-sm" accept=".pdf,.docx">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <script>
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
                                        if (prev) prev.textContent = baseEnd ? 'Tetap berlaku hingga ' + baseEnd : 'Masa berlaku tidak diubah.';
                                    } else if (baseEnd && prev) {
                                        var p = baseEnd.split('-');
                                        if (p.length === 3) {
                                            prev.textContent = 'Proyeksi berakhir baru: ' + (parseInt(p[0], 10) + parseInt(sel.value, 10)) + '-' + p[1] + '-' + p[2];
                                        }
                                    }
                                }
                            }
                            (function () {
                                var sEl = document.getElementById('addendumDurationSelect_{{ $doc->id }}');
                                if (sEl) updateAddendumDurationPreview_{{ $doc->id }}(sEl);
                            })();
                        </script>
                    @endif

                    <!-- 5. Disposition / Notes Input Card Sesuai FSM-UI.html -->
                    @if ($hasAnyTransitionAuth)
                    <div class="fsm-card-elevated mb-3">
                        <div class="card-header">
                            <i class="bi bi-chat-left-text fs-6"></i>
                            <label for="catatan-disposisi-{{ $doc->id }}" class="mb-0">
                                Catatan / Disposisi {{ in_array($doc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true) ? '(Wajib untuk Adendum)' : '' }}
                            </label>
                        </div>
                        <div class="card-body p-3">
                            <div class="position-relative">
                                <textarea id="catatan-disposisi-{{ $doc->id }}" name="notes" rows="3" maxlength="500" placeholder="{{ in_array($doc->status, ['ACTIVE', 'WARNING', 'EXPIRED'], true) ? 'Tuliskan alasan perpanjangan atau poin klausul yang diubah pada Adendum (min. 5 karakter)...' : 'Tuliskan catatan, arahan, atau alasan...' }}" class="form-control" style="border-color: #E2E4EC; font-size: 0.85rem; resize: none;" oninput="var c = document.getElementById('char-counter-{{ $doc->id }}'); if (c) c.textContent = this.value.length + ' / 500'; this.classList.remove('is-invalid');"></textarea>
                                <span id="char-counter-{{ $doc->id }}" class="position-absolute text-muted" style="bottom: 8px; right: 12px; font-size: 0.7rem; font-family: monospace;">0 / 500</span>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- 6. Riwayat Jejak Audit (Collapsible) -->
                    <div class="mb-3">
                        <button class="btn btn-sm btn-link p-0 text-decoration-none fw-semibold d-flex align-items-center gap-1 text-muted" type="button" data-bs-toggle="collapse" data-bs-target="#auditCollapse_{{ $doc->id }}" aria-expanded="false" style="font-size: 0.78rem;">
                            <i class="bi bi-clock-history"></i>
                            <span>Riwayat Perubahan Dokumen ({{ $doc->auditTrails->count() }} Catatan)</span>
                            <i class="bi bi-chevron-down" style="font-size: 0.65rem;"></i>
                        </button>
                        <div class="collapse mt-2" id="auditCollapse_{{ $doc->id }}">
                            <div class="border rounded p-2 bg-light small" style="max-height: 140px; overflow-y: auto; font-size: 0.74rem;">
                                @forelse ($doc->auditTrails->sortByDesc('id') as $audit)
                                    <div class="border-bottom pb-1 mb-1">
                                        <div class="d-flex justify-content-between text-muted" style="font-size: 0.68rem;">
                                            <span class="fw-bold text-dark">{{ $audit->actor }} ({{ \App\Services\FSMWorkflowEngineService::getRoleLabel($audit->role) }})</span>
                                            <span>{{ $audit->timestamp_wita }}</span>
                                        </div>
                                        <div class="text-dark">
                                            <span class="badge bg-secondary" style="font-size: 0.6rem;">{{ \App\Services\FSMWorkflowEngineService::getEventLabel($audit->event) }}</span>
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

                    <!-- 7. Footer Action Bar (Sesuai FSM-UI.html & Terproteksi RBAC) -->
                    <div class="pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="small text-muted">
                            <i class="bi bi-person-badge text-primary me-1"></i>Peran Aktif: <strong class="text-dark">{{ \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole) }}</strong>
                            @if (!$hasAnyTransitionAuth && $doc->status !== 'CANCELLED')
                                <span class="ms-1 text-warning-emphasis">(Hanya Pantau)</span>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-end gap-2">
                            <!-- Tombol Hapus Draft / Dokumen (Destructive Button di Footer) -->
                            @if ($canDelete)
                                <button type="button" class="fsm-btn-destructive" onclick="if (confirm('KONFIRMASI PENGHAPUSAN DOKUMEN:\n\nApakah Anda yakin ingin menghapus naskah {{ $doc->doc_id }} ({{ addslashes($doc->partner_name) }}) secara permanen?\n\nPERHATIAN: Tindakan ini tidak dapat dibatalkan.')) { document.getElementById('deleteForm_{{ $doc->id }}').submit(); }">
                                    <i class="bi bi-trash fs-6"></i>
                                    <span>{{ $doc->status === 'DRAFT' ? 'Hapus Draf' : 'Hapus Dokumen' }}</span>
                                </button>
                            @endif

                            <!-- Tombol Safe Exit Siklus Adendum / Batalkan Pengajuan -->
                            @if ($isInAddendumCycle && $hasAnyTransitionAuth)
                                <button type="button" class="btn btn-outline-warning text-dark fw-semibold d-inline-flex align-items-center gap-1" style="border-radius: 8px; padding: 10px 14px;" onclick="if (confirm('BATALKAN SIKLUS ADENDUM:\n\nProses adendum untuk {{ $doc->doc_id }} akan dibatalkan dan dokumen dipulihkan utuh ke status {{ $prevStatusAddendumLabel }}. Lanjutkan?')) { var f = document.getElementById('cancelAddendumForm_{{ $doc->id }}'); var n = document.getElementById('catatan-disposisi-{{ $doc->id }}'); if (f && n) f.querySelector('[name=notes]').value = n.value; f.submit(); }">
                                    <i class="bi bi-arrow-counterclockwise fs-6"></i>
                                    <span>Batalkan Adendum (Pulihkan ke {{ $prevStatusAddendumLabel }})</span>
                                </button>
                            @elseif ($doc->status === 'DRAFT' && $canFsmEvent('CANCEL'))
                                <button type="submit" name="event" value="CANCEL" class="fsm-btn-secondary" onclick="return confirm('KONFIRMASI PEMBATALAN PENGAJUAN:\n\nDokumen {{ $doc->doc_id }} akan berstatus DIBATALKAN (CANCELLED) secara permanen di arsip dan tidak dapat diajukan kembali. Lanjutkan?')">
                                    <i class="bi bi-slash-circle fs-6"></i>
                                    <span>Batalkan Pengajuan</span>
                                </button>
                            @endif

                            <!-- Tombol Kembalikan (Secondary Button) -->
                            @if (in_array($doc->status, ['REVIEW', 'VERIFIED']) && $canFsmEvent('RETURN_TO_DRAFT'))
                                <button type="submit" name="event" value="RETURN_TO_DRAFT" class="fsm-btn-secondary" onclick="return confirm('KONFIRMASI PENGEMBALIAN KE DRAF:\n\nApakah Anda yakin ingin mengembalikan naskah {{ $doc->doc_id }} ke status Draf Usulan?')">
                                    <i class="bi bi-arrow-counterclockwise fs-6"></i>
                                    <span>Kembalikan ke Draf</span>
                                </button>
                            @elseif ($doc->status !== 'DRAFT')
                                <button type="button" class="fsm-btn-secondary" data-bs-dismiss="modal">
                                    <i class="bi bi-x-lg fs-6"></i>
                                    <span>Tutup</span>
                                </button>
                            @endif

                            <!-- Tombol Aksi Utama (Primary Button Sesuai Status & RBAC) -->
                            @if ($doc->status === 'DRAFT' && $canFsmEvent('SUBMIT'))
                                <button type="submit" name="event" value="SUBMIT" class="fsm-btn-primary shadow-sm">
                                    <i class="bi bi-send fs-6"></i>
                                    <span>Ajukan ke Pemeriksaan</span>
                                </button>
                            @elseif ($doc->status === 'REVIEW' && $canFsmEvent('VERIFY'))
                                <button type="submit" name="event" value="VERIFY" class="fsm-btn-primary shadow-sm">
                                    <i class="bi bi-patch-check-fill fs-6"></i>
                                    <span>Setujui &amp; Siapkan Tanda Tangan</span>
                                </button>
                            @elseif ($doc->status === 'VERIFIED' && $canFsmEvent('ACTIVATE'))
                                <button type="submit" name="event" value="ACTIVATE" class="fsm-btn-primary shadow-sm">
                                    <i class="bi bi-check-circle-fill fs-6"></i>
                                    <span>Sahkan &amp; Aktifkan</span>
                                </button>
                            @elseif (($doc->status === 'WARNING' || $doc->status === 'EXPIRED') && $canFsmEvent('RENEW'))
                                @if ($doc->status === 'WARNING' && $canFsmEvent('EXPIRE'))
                                    <button type="submit" name="event" value="EXPIRE" class="btn btn-outline-danger fw-semibold d-inline-flex align-items-center gap-1" style="border-radius: 8px; padding: 10px 14px;" onclick="return confirm('Tandai dokumen {{ $doc->doc_id }} sebagai Kedaluwarsa?')">
                                        <i class="bi bi-clock-history"></i>
                                        <span>Tandai Kedaluwarsa</span>
                                    </button>
                                @endif
                                <button type="submit" name="event" value="RENEW" class="fsm-btn-primary shadow-sm" onclick="return validateAddendumSubmit_{{ $doc->id }}(false);">
                                    <i class="bi bi-arrow-repeat fs-6"></i>
                                    <span>Inisiasi Perpanjangan</span>
                                </button>
                            @elseif ($doc->status === 'ACTIVE')
                                @if (!empty($fullFsmMatrix['ACTIVE']['TRIGGER_WARNING']) && $canFsmEvent('TRIGGER_WARNING'))
                                    <button type="submit" name="event" value="TRIGGER_WARNING" class="btn btn-outline-warning text-dark fw-semibold d-inline-flex align-items-center gap-1" style="border-radius: 8px; padding: 10px 14px;">
                                        <i class="bi bi-bell"></i>
                                        <span>Tandai Peringatan H-90</span>
                                    </button>
                                @endif
                                @if ($canFsmEvent('RENEW'))
                                    <button type="submit" name="event" value="RENEW" class="fsm-btn-primary shadow-sm" onclick="return validateAddendumSubmit_{{ $doc->id }}(true);">
                                        <i class="bi bi-arrow-repeat fs-6"></i>
                                        <span>Ajukan Adendum</span>
                                    </button>
                                @endif
                            @endif
                        </div>
                    </div>
                </form>

                <script>
                    function validateAddendumSubmit_{{ $doc->id }}(requireOpenCollapse) {
                        var colEl = document.getElementById('renewCollapse_{{ $doc->id }}');
                        if (requireOpenCollapse && colEl && !colEl.classList.contains('show')) {
                            if (window.bootstrap && bootstrap.Collapse) {
                                bootstrap.Collapse.getOrCreateInstance(colEl).show();
                            } else {
                                colEl.classList.add('show');
                            }
                            colEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            return false;
                        }
                        var noteEl = document.getElementById('catatan-disposisi-{{ $doc->id }}');
                        if (noteEl && noteEl.value.trim().length < 5) {
                            noteEl.classList.add('is-invalid');
                            noteEl.focus();
                            alert('Tuliskan alasan atau poin perubahan Adendum minimal 5 karakter pada kolom Catatan / Disposisi terlebih dahulu.');
                            return false;
                        }
                        return true;
                    }
                </script>

                <!-- Form Tersembunyi untuk Safe Exit Pembatalan Adendum -->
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

                <!-- Form Tersembunyi untuk Hapus Draft / Dokumen (Tanpa Form Bersarang) -->
                @if ($canDelete)
                    <form method="POST" action="{{ route('simkerma.delete-draft') }}" id="deleteForm_{{ $doc->id }}" class="d-none">
                        @csrf
                        <input type="hidden" name="doc_id" value="{{ $doc->doc_id }}">
                    </form>
                @endif

            </div>
        </div>
    </div>
</div>
