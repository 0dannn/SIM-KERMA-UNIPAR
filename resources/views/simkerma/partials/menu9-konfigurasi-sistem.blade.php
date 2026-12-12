@php
    $isMenu9Admin = in_array($activeRole, ['MASTER', 'ADMIN'], true);
    $usersList = $menu9Users ?? collect();
    $unitsList = $menu9Units ?? collect();
    $auditsList = $globalAudits ?? collect();
    $sysConf = $systemSettings ?? \App\Models\SystemSetting::getAllKeyed();
    $activeTabM9 = request()->query('tab', 'users');
    if (!in_array($activeTabM9, ['users', 'units', 'settings', 'audit'], true)) {
        $activeTabM9 = 'users';
    }
    $docCountByUnit = $documents->groupBy('unit')->map->count();
@endphp

<!-- 4 KARTU RINGKASAN MENU 9 -->
<div class="row g-3 mb-4 row-cols-2 row-cols-xl-4">
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #eef2ff; color: #4338ca;">
                    <i class="bi bi-people-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Akun Internal</div>
                    <h4 class="mb-0 fw-bold text-dark">{{ $usersList->count() }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #ecfdf5; color: #059669;">
                    <i class="bi bi-diagram-3-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Master Unit Aktif</div>
                    <h4 class="mb-0 fw-bold text-dark">{{ $unitsList->where('is_active', true)->count() }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #fffbeb; color: #b45309;">
                    <i class="bi bi-bell-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Ambang Warning</div>
                    <h4 class="mb-0 fw-bold text-dark">H-{{ $sysConf['warning_days_threshold'] ?? 90 }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #f3e8ff; color: #6b21a8;">
                    <i class="bi bi-shield-check fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Rekam Jejak Audit</div>
                    <h4 class="mb-0 fw-bold text-dark">{{ \App\Models\AuditTrail::count() }}</h4>
                </div>
            </div>
        </div>
    </div>
</div>

@if (!$isMenu9Admin)
    <div class="alert alert-warning border small mb-3">
        <i class="bi bi-shield-lock-fill me-1"></i>
        <strong>Mode Baca Saja:</strong> Peran aktif Anda ({{ \App\Services\FSMWorkflowEngineService::getRoleLabel($activeRole) }}) hanya dapat meninjau konfigurasi &amp; audit. Perubahan pengguna, unit, dan pengaturan sistem khusus Administrator/BKUI.
    </div>
@endif

<div class="card card-wireframe shadow-sm border mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-uppercase text-dark">
                <i class="bi bi-gear-wide-connected text-primary me-1"></i> Konfigurasi Sistem, Pengguna &amp; Tata Kelola Internal
            </h6>
            <small class="text-muted">Kelola akun internal RBAC, Master Unit/Prodi terpadu, parameter institusi, dan log audit global</small>
        </div>
    </div>

    <div class="bg-light border-bottom px-3 pt-2">
        <ul class="nav nav-tabs border-bottom-0" id="menu9Tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTabM9 === 'users' ? 'active' : '' }} fw-semibold small" id="m9-tab-users-btn" data-bs-toggle="tab" data-bs-target="#m9-tab-users-pane" type="button" role="tab">
                    <i class="bi bi-person-badge me-1"></i> Pengguna &amp; Peran
                    <span class="badge bg-primary text-white ms-1">{{ $usersList->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTabM9 === 'units' ? 'active' : '' }} fw-semibold small" id="m9-tab-units-btn" data-bs-toggle="tab" data-bs-target="#m9-tab-units-pane" type="button" role="tab">
                    <i class="bi bi-building me-1"></i> Master Unit &amp; Prodi
                    <span class="badge bg-secondary text-white ms-1">{{ $unitsList->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTabM9 === 'settings' ? 'active' : '' }} fw-semibold small" id="m9-tab-settings-btn" data-bs-toggle="tab" data-bs-target="#m9-tab-settings-pane" type="button" role="tab">
                    <i class="bi bi-sliders me-1"></i> Pengaturan Sistem
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTabM9 === 'audit' ? 'active' : '' }} fw-semibold small" id="m9-tab-audit-btn" data-bs-toggle="tab" data-bs-target="#m9-tab-audit-pane" type="button" role="tab">
                    <i class="bi bi-clock-history me-1"></i> Log Audit Global
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <!-- SUB-TAB 1: PENGGUNA & PERAN (RBAC) -->
        <div class="tab-pane fade {{ $activeTabM9 === 'users' ? 'show active' : '' }}" id="m9-tab-users-pane" role="tabpanel">
            <div class="p-3 border-bottom bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-muted">Daftar akun pejabat &amp; staf internal kampus pengakses SIM-KERMA UNIPAR.</span>
                @if ($isMenu9Admin)
                    <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCreateUserM9">
                        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna Internal
                    </button>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-wireframe table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama &amp; Email</th>
                            <th>Peran Sistem (RBAC)</th>
                            <th>Unit / Fakultas / Prodi</th>
                            <th>Telepon / Kontak</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($usersList as $u)
                            @php
                                $roleBadge = match ($u->role) {
                                    'ADMIN', 'MASTER' => 'bg-primary text-white',
                                    'LEADER' => 'bg-dark text-white',
                                    'LEGAL' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                                    default => 'bg-success-subtle text-success border border-success-subtle',
                                };
                                $uPayload = [
                                    'id' => $u->id,
                                    'name' => $u->name,
                                    'email' => $u->email,
                                    'role' => $u->role,
                                    'unit' => $u->unit,
                                    'phone' => $u->phone,
                                ];
                            @endphp
                            <tr>
                                <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="fw-bold text-dark">{{ $u->name }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $u->email }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $roleBadge }}">{{ $u->role }}</span>
                                    <div class="text-muted mt-1" style="font-size: 0.7rem;">{{ \App\Services\FSMWorkflowEngineService::getRoleLabel($u->role) }}</div>
                                </td>
                                <td>{{ $u->unit ?: '-' }}</td>
                                <td>{{ $u->phone ?: '-' }}</td>
                                <td class="text-center text-nowrap">
                                    @if ($isMenu9Admin)
                                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" data-user='@json($uPayload)' onclick="openEditUserModalM9(this)">
                                            <i class="bi bi-pencil-square me-1"></i>Edit
                                        </button>
                                        @if (!auth()->check() || (int) auth()->id() !== (int) $u->id)
                                            <form method="POST" action="{{ route('simkerma.users.delete') }}" class="d-inline m-0" onsubmit="return confirm('Hapus akun pengguna \'{{ addslashes($u->name) }}\'?');">
                                                @csrf
                                                <input type="hidden" name="user_id" value="{{ $u->id }}">
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Hapus Akun">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">Belum ada data pengguna internal.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SUB-TAB 2: MASTER UNIT & PRODI -->
        <div class="tab-pane fade {{ $activeTabM9 === 'units' ? 'show active' : '' }}" id="m9-tab-units-pane" role="tabpanel">
            <div class="p-3 border-bottom bg-light">
                @if ($isMenu9Admin)
                    <form action="{{ route('simkerma.units.store') }}" method="POST" class="row g-2 align-items-end small">
                        @csrf
                        <div class="col-md-2">
                            <label class="form-label fw-bold mb-1">Kode Singkat:</label>
                            <input type="text" name="code" class="form-control form-control-sm" placeholder="Mis. TIF / FEB">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-bold mb-1">Nama Resmi Unit / Fakultas / Prodi: <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control form-control-sm" required placeholder="Contoh: Program Studi Akuntansi">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold mb-1">Tingkatan:</label>
                            <select name="level" class="form-select form-select-sm" required>
                                @foreach (\App\Models\CampusUnit::UNIT_LEVELS as $lvl)
                                    <option value="{{ $lvl }}">{{ $lvl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Unit
                            </button>
                        </div>
                    </form>
                @else
                    <div class="small text-muted">Daftar standar Unit Pengusul &amp; Prodi UNIPAR yang digunakan di seluruh formulir pengajuan kerja sama.</div>
                @endif
            </div>

            <div class="table-responsive">
                <table class="table table-wireframe table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode</th>
                            <th>Nama Resmi Unit / Fakultas / Prodi</th>
                            <th>Tingkatan</th>
                            <th class="text-center">Dokumen Terhubung</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($unitsList as $un)
                            @php $uDocCount = $docCountByUnit[$un->name] ?? 0; @endphp
                            <tr>
                                <td class="text-center text-muted">{{ $loop->iteration }}</td>
                                <td><span class="badge bg-light text-dark border font-monospace">{{ $un->code ?: '-' }}</span></td>
                                <td class="fw-semibold text-dark">{{ $un->name }}</td>
                                <td>{{ $un->level }}</td>
                                <td class="text-center"><span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $uDocCount }} Naskah</span></td>
                                <td class="text-center">
                                    @if ($un->is_active)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    @if ($isMenu9Admin)
                                        <form method="POST" action="{{ route('simkerma.units.toggle') }}" class="d-inline m-0">
                                            @csrf
                                            <input type="hidden" name="unit_id" value="{{ $un->id }}">
                                            <button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-2">
                                                {{ $un->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                        @if ($uDocCount === 0)
                                            <form method="POST" action="{{ route('simkerma.units.delete') }}" class="d-inline m-0" onsubmit="return confirm('Hapus unit \'{{ addslashes($un->name) }}\'?');">
                                                @csrf
                                                <input type="hidden" name="unit_id" value="{{ $un->id }}">
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="Hapus Unit">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- SUB-TAB 3: PENGATURAN PARAMETER SISTEM -->
        <div class="tab-pane fade {{ $activeTabM9 === 'settings' ? 'show active' : '' }} p-3 p-md-4" id="m9-tab-settings-pane" role="tabpanel">
            <form action="{{ route('simkerma.settings.save') }}" method="POST" class="small" style="max-width: 780px;">
                @csrf
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Nama Resmi Institusi:</label>
                        <input type="text" name="institution_name" class="form-control form-control-sm" value="{{ $sysConf['institution_name'] ?? 'Universitas Parna Raya (UNIPAR)' }}" {{ $isMenu9Admin ? '' : 'readonly' }} required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Nama Biro Pengelola Kerja Sama:</label>
                        <input type="text" name="bureau_name" class="form-control form-control-sm" value="{{ $sysConf['bureau_name'] ?? 'Biro Kerja Sama & Urusan Internasional (BKUI)' }}" {{ $isMenu9Admin ? '' : 'readonly' }} required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Email Resmi Kerja Sama Kampus:</label>
                        <input type="email" name="bureau_email" class="form-control form-control-sm" value="{{ $sysConf['bureau_email'] ?? 'kerjasama@unipar.ac.id' }}" {{ $isMenu9Admin ? '' : 'readonly' }} required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Kode Awalan ID Dokumen Sistem:</label>
                        <input type="text" name="doc_number_prefix" class="form-control form-control-sm" value="{{ $sysConf['doc_number_prefix'] ?? 'UNIPAR' }}" {{ $isMenu9Admin ? '' : 'readonly' }} required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Ambang Default Peringatan Berakhir (Hari / H-N):</label>
                        <input type="number" min="7" max="365" name="warning_days_threshold" class="form-control form-control-sm" value="{{ $sysConf['warning_days_threshold'] ?? '90' }}" {{ $isMenu9Admin ? '' : 'readonly' }} required>
                        <div class="text-muted mt-1" style="font-size: 0.72rem;">Contoh: 90 berarti dokumen berstatus WARNING mulai H-90 sebelum berakhir.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Pejabat Pengesah Default Cetak PDF (Menu 07):</label>
                        <select name="default_print_signatory" class="form-select form-select-sm" {{ $isMenu9Admin ? '' : 'disabled' }}>
                            @php $curSig = $sysConf['default_print_signatory'] ?? 'BOTH'; @endphp
                            <option value="BOTH" {{ $curSig === 'BOTH' ? 'selected' : '' }}>Kepala BKUI &amp; Rektor UNIPAR</option>
                            <option value="BKUI" {{ $curSig === 'BKUI' ? 'selected' : '' }}>Kepala BKUI Saja</option>
                            <option value="REKTOR" {{ $curSig === 'REKTOR' ? 'selected' : '' }}>Rektor UNIPAR</option>
                            <option value="UNIT" {{ $curSig === 'UNIT' ? 'selected' : '' }}>Dekan / Ketua Unit</option>
                        </select>
                    </div>
                </div>
                @if ($isMenu9Admin)
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-sm fw-bold px-4">
                            <i class="bi bi-save me-1"></i> Simpan Konfigurasi Sistem
                        </button>
                    </div>
                @endif
            </form>
        </div>

        <!-- SUB-TAB 4: LOG AUDIT AKTIVITAS GLOBAL -->
        <div class="tab-pane fade {{ $activeTabM9 === 'audit' ? 'show active' : '' }}" id="m9-tab-audit-pane" role="tabpanel">
            <div class="p-3 bg-light border-bottom d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                <span class="small text-muted">Menampilkan 250 aktivitas jejak audit terbaru lintas dokumen untuk pengawasan Admin &amp; Audit Mutu Internal (AMI).</span>
                <div class="input-group input-group-sm" style="max-width: 280px;">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="m9AuditSearchInput" class="form-control border-start-0" placeholder="Cari aktor, peristiwa, dokumen...">
                </div>
            </div>
            <div class="table-responsive" style="max-height: 540px;">
                <table class="table table-wireframe table-hover align-middle mb-0 small" id="m9AuditTable">
                    <thead>
                        <tr>
                            <th>Waktu (WITA)</th>
                            <th>Dokumen Terkait</th>
                            <th>Peristiwa</th>
                            <th>Aktor &amp; Peran</th>
                            <th>Catatan Kronologis</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($auditsList as $aud)
                            @php $aDoc = $aud->document; @endphp
                            <tr class="m9-audit-row">
                                <td class="text-nowrap text-muted" style="font-size: 0.73rem;">{{ $aud->timestamp_wita ?: ($aud->created_at?->format('Y-m-d H:i') . ' WITA') }}</td>
                                <td>
                                    @if ($aDoc)
                                        <a href="{{ route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $aDoc->doc_id]) }}" class="fw-bold text-primary text-decoration-none">
                                            {{ $aDoc->doc_id }}
                                        </a>
                                        <div class="text-muted" style="font-size: 0.71rem;">{{ $aDoc->partner_name }}</div>
                                    @else
                                        <span class="text-muted">Dokumen #{{ $aud->document_id }}</span>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark border">{{ \App\Services\FSMWorkflowEngineService::getEventLabel($aud->event) }}</span></td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $aud->actor }}</div>
                                    <span class="badge bg-secondary-subtle text-secondary border" style="font-size: 0.66rem;">{{ $aud->role }}</span>
                                </td>
                                <td style="max-width: 340px;">{{ $aud->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Belum ada catatan audit tersimpan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if ($isMenu9Admin)
<!-- MODAL TAMBAH PENGGUNA BARU -->
<div class="modal fade" id="modalCreateUserM9" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('simkerma.users.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-dark text-white py-3">
                    <h6 class="modal-title text-white fw-bold mb-0"><i class="bi bi-person-plus text-warning me-1"></i> Tambah Pengguna Internal</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="mb-2">
                        <label class="form-label fw-bold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Email Resmi Kampus <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control form-control-sm" required placeholder="nama@unipar.ac.id">
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold">Peran RBAC <span class="text-danger">*</span></label>
                            <select name="role" class="form-select form-select-sm" required>
                                <option value="UNIT">UNIT (Unit Pengusul / Prodi)</option>
                                <option value="LEGAL">LEGAL (Tim Telaah Hukum)</option>
                                <option value="LEADER">LEADER (Pimpinan / Rektorat)</option>
                                <option value="ADMIN">ADMIN (Admin / BKUI)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">No. HP / WhatsApp</label>
                            <input type="text" name="phone" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Unit / Fakultas / Prodi</label>
                        <select name="unit" class="form-select form-select-sm">
                            <option value="">-- Pilih Unit --</option>
                            @foreach (($campusUnits ?? collect()) as $cu)
                                <option value="{{ $cu->name }}">{{ $cu->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-bold">Kata Sandi Awal <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold"><i class="bi bi-save me-1"></i> Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL EDIT PENGGUNA -->
<div class="modal fade" id="modalEditUserM9" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('simkerma.users.update') }}" method="POST">
                @csrf
                <input type="hidden" name="user_id" id="editUserIdM9">
                <div class="modal-header bg-primary text-white py-3">
                    <h6 class="modal-title text-white fw-bold mb-0"><i class="bi bi-pencil-square me-1"></i> Perbarui Data Pengguna Internal</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="mb-2">
                        <label class="form-label fw-bold">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editUserNameM9" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Email Resmi <span class="text-danger">*</span></label>
                        <input type="email" name="email" id="editUserEmailM9" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-bold">Peran RBAC <span class="text-danger">*</span></label>
                            <select name="role" id="editUserRoleM9" class="form-select form-select-sm" required>
                                <option value="UNIT">UNIT (Unit Pengusul / Prodi)</option>
                                <option value="LEGAL">LEGAL (Tim Telaah Hukum)</option>
                                <option value="LEADER">LEADER (Pimpinan / Rektorat)</option>
                                <option value="ADMIN">ADMIN (Admin / BKUI)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">No. HP / WhatsApp</label>
                            <input type="text" name="phone" id="editUserPhoneM9" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold">Unit / Fakultas / Prodi</label>
                        <select name="unit" id="editUserUnitM9" class="form-select form-select-sm">
                            <option value="">-- Pilih Unit --</option>
                            @foreach (($campusUnits ?? collect()) as $cu)
                                <option value="{{ $cu->name }}">{{ $cu->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label fw-bold">Kata Sandi Baru (Opsional)</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="6" placeholder="Kosongkan jika tidak ingin mengganti password">
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold"><i class="bi bi-check-circle me-1"></i> Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
function openEditUserModalM9(btn) {
    const raw = btn.getAttribute('data-user');
    if (!raw) return;
    const u = JSON.parse(raw);
    document.getElementById('editUserIdM9').value = u.id || '';
    document.getElementById('editUserNameM9').value = u.name || '';
    document.getElementById('editUserEmailM9').value = u.email || '';
    document.getElementById('editUserRoleM9').value = u.role || 'UNIT';
    document.getElementById('editUserPhoneM9').value = u.phone || '';
    const unitSel = document.getElementById('editUserUnitM9');
    if (unitSel) {
        if (u.unit && !Array.from(unitSel.options).some(o => o.value === u.unit)) {
            const opt = document.createElement('option');
            opt.value = u.unit;
            opt.textContent = u.unit;
            unitSel.appendChild(opt);
        }
        unitSel.value = u.unit || '';
    }
    const modalEl = document.getElementById('modalEditUserM9');
    if (modalEl && window.bootstrap && bootstrap.Modal) {
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const auditSearch = document.getElementById('m9AuditSearchInput');
    if (auditSearch) {
        auditSearch.addEventListener('input', function() {
            const q = this.value.toLowerCase().trim();
            document.querySelectorAll('#m9AuditTable tbody tr.m9-audit-row').forEach(function(tr) {
                tr.style.display = (!q || tr.innerText.toLowerCase().includes(q)) ? '' : 'none';
            });
        });
    }
});
</script>
@endpush
