@php
    $canUploadTemplates = in_array($activeRole, ['MASTER', 'ADMIN'], true);
    $canDeleteTemplates = in_array($activeRole, ['MASTER', 'ADMIN'], true);
    $tplCollection = $templates ?? collect();
    $totalDownloads = (int) $tplCollection->sum('download_count');
@endphp

<!-- HEADER RINGKASAN MENU 8 -->
<div class="row g-3 mb-4 row-cols-2 row-cols-xl-4">
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #eef2ff; color: #4338ca;">
                    <i class="bi bi-file-earmark-word-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Template Tersedia</div>
                    <h4 class="mb-0 fw-bold text-dark">{{ $tplCollection->count() }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #ecfdf5; color: #059669;">
                    <i class="bi bi-cloud-arrow-down-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Total Unduhan</div>
                    <h4 class="mb-0 fw-bold text-dark">{{ $totalDownloads }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #e0f2fe; color: #0369a1;">
                    <i class="bi bi-globe2 fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Naskah Internasional</div>
                    <h4 class="mb-0 fw-bold text-dark">{{ $tplCollection->where('scope_tier', 'Internasional')->count() }}</h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card border shadow-sm p-3 bg-white h-100 mb-0">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 44px; height: 44px; background-color: #fef3c7; color: #b45309;">
                    <i class="bi bi-signpost-split-fill fs-5"></i>
                </div>
                <div>
                    <div class="text-muted small fw-medium" style="font-size: 0.75rem;">Tahap Alur Resmi</div>
                    <h4 class="mb-0 fw-bold text-dark">4 Langkah</h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KARTU UTAMA: BANK TEMPLATE RESMI & PANDUAN SOP -->
<div class="card card-wireframe shadow-sm border mb-4">
    <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
        <div>
            <h6 class="mb-0 fw-bold text-uppercase text-dark">
                <i class="bi bi-file-earmark-richtext text-primary me-1"></i> Pusat Template Naskah &amp; Panduan SOP Kerja Sama
            </h6>
            <small class="text-muted">Unduh format baku MoU, MoA/PKS, IA, dan Adendum resmi {{ $systemSettings['institution_name'] ?? 'UNIPAR' }} sebelum mengusulkan di Menu 04</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('simkerma.index', ['menu' => 4, 'view' => 'new']) }}" class="btn btn-outline-primary btn-sm fw-semibold">
                <i class="bi bi-send-plus me-1"></i> Ajukan Kerja Sama (Menu 04)
            </a>
            @if ($canUploadTemplates)
                <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalUploadTemplate">
                    <i class="bi bi-upload me-1"></i> Unggah Template Baru
                </button>
            @endif
        </div>
    </div>

    <div class="bg-light border-bottom px-3 pt-2">
        <ul class="nav nav-tabs border-bottom-0" id="menu8Tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active fw-semibold small" id="m8-tab-tpl-btn" data-bs-toggle="tab" data-bs-target="#m8-tab-tpl-pane" type="button" role="tab">
                    <i class="bi bi-folder2-open me-1"></i> Bank Template Resmi
                    <span class="badge bg-primary text-white ms-1">{{ $tplCollection->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link fw-semibold small" id="m8-tab-sop-btn" data-bs-toggle="tab" data-bs-target="#m8-tab-sop-pane" type="button" role="tab">
                    <i class="bi bi-journal-bookmark-fill me-1"></i> Panduan Alur &amp; Hierarki Naskah (SOP)
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <!-- TAB 1: BANK TEMPLATE NASKAH -->
        <div class="tab-pane fade show active p-3 p-md-4" id="m8-tab-tpl-pane" role="tabpanel">
            <div class="row g-2 align-items-center mb-3">
                <div class="col-md-7 d-flex flex-wrap gap-1" id="m8TypeFilterBar">
                    <button type="button" class="btn btn-dark btn-sm py-1 px-2 m8-type-btn active" data-type="ALL" style="font-size: 0.75rem;">Semua ({{ $tplCollection->count() }})</button>
                    @foreach (\App\Models\DocumentTemplate::TEMPLATE_TYPES as $tp)
                        @php $tpCnt = $tplCollection->where('doc_type', $tp)->count(); @endphp
                        @if ($tpCnt > 0)
                            <button type="button" class="btn btn-outline-secondary btn-sm py-1 px-2 m8-type-btn" data-type="{{ $tp }}" style="font-size: 0.75rem;">{{ $tp }} ({{ $tpCnt }})</button>
                        @endif
                    @endforeach
                </div>
                <div class="col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" id="m8SearchInput" class="form-control border-start-0" placeholder="Cari template MoU, MoA, IA, Adendum...">
                    </div>
                </div>
            </div>

            <div class="row g-3" id="m8TemplatesGrid">
                @forelse ($tplCollection as $tpl)
                    @php
                        $typeBadgeCls = match (true) {
                            str_contains($tpl->doc_type, 'MoU') => 'badge-doc-mou',
                            str_contains($tpl->doc_type, 'MoA') => 'badge-doc-moa',
                            str_contains($tpl->doc_type, 'IA') => 'badge-doc-ia',
                            default => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                        };
                        $hasCustom = $tpl->hasUploadedFile();
                    @endphp
                    <div class="col-md-6 col-xl-4 m8-tpl-col" data-type="{{ $tpl->doc_type }}" data-search="{{ mb_strtolower($tpl->title . ' ' . $tpl->doc_type . ' ' . $tpl->scope_tier . ' ' . $tpl->description) }}">
                        <div class="card border shadow-sm h-100 mb-0">
                            <div class="card-body p-3 d-flex flex-column justify-content-between small">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <span class="badge {{ $typeBadgeCls }} px-2 py-1">{{ $tpl->doc_type }}</span>
                                        <span class="badge {{ $tpl->scope_tier === 'Internasional' ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-light text-secondary border' }}" style="font-size: 0.7rem;">
                                            {{ $tpl->scope_tier }}
                                        </span>
                                    </div>
                                    <h6 class="fw-bold text-dark mb-1" style="font-size: 0.88rem; line-height: 1.38;">{{ $tpl->title }}</h6>
                                    <p class="text-muted mb-2" style="font-size: 0.76rem; line-height: 1.45;">{{ $tpl->description ?: 'Format resmi naskah kerja sama Universitas Parna Raya.' }}</p>
                                </div>

                                <div class="pt-2 border-top mt-2">
                                    <div class="d-flex justify-content-between align-items-center text-muted mb-2" style="font-size: 0.71rem;">
                                        <span><i class="bi bi-tag me-1"></i>{{ $tpl->version }} &bull; {{ $hasCustom ? 'File Kustom' : 'DOCX Otomatis' }}</span>
                                        <span><i class="bi bi-download me-1"></i>{{ $tpl->download_count }}x diunduh</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <a href="{{ route('simkerma.templates.download', $tpl->id) }}" class="btn btn-primary btn-sm fw-semibold flex-grow-1" style="font-size: 0.76rem;">
                                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Template
                                        </a>
                                        @if ($canDeleteTemplates)
                                            <form method="POST" action="{{ route('simkerma.templates.delete') }}" class="m-0" onsubmit="return confirm('Hapus template \'{{ addslashes($tpl->title) }}\'?');">
                                                @csrf
                                                <input type="hidden" name="template_id" value="{{ $tpl->id }}">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Template">
                                                    <i class="bi bi-trash3"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="alert alert-light border text-center small mb-0">Belum ada template tersimpan.</div>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- TAB 2: PANDUAN ALUR KERJA SAMA & HIERARKI NASKAH -->
        <div class="tab-pane fade p-3 p-md-4" id="m8-tab-sop-pane" role="tabpanel">
            <h6 class="fw-bold text-uppercase text-dark mb-3" style="font-size: 0.84rem;">
                A. Standar Operasional Pengajuan &amp; Pengesahan (Alur Internal Kampus)
            </h6>
            <div class="row g-3 mb-4 small">
                <div class="col-md-6 col-xl-3">
                    <div class="p-3 border rounded bg-light h-100">
                        <span class="badge bg-primary mb-2">Langkah 1 &bull; Inisiasi</span>
                        <div class="fw-bold text-dark mb-1">Siapkan Mitra &amp; Draf Baku</div>
                        <p class="text-muted mb-0" style="font-size: 0.76rem;">Pastikan profil lembaga mitra terdaftar di <strong>Menu 02</strong>, lalu unduh template resmi sesuai kebutuhan (MoU/MoA/IA) dari Bank Template.</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="p-3 border rounded bg-light h-100">
                        <span class="badge bg-info text-dark mb-2">Langkah 2 &bull; Telaah Legal</span>
                        <div class="fw-bold text-dark mb-1">Pengajuan &amp; Verifikasi (Menu 04)</div>
                        <p class="text-muted mb-0" style="font-size: 0.76rem;">Unit Pengusul mengajukan naskah di <strong>Menu 04</strong> hingga melewati tahap <em>Pemeriksaan Legal</em> dan <em>Terverifikasi Siap Tanda Tangan</em>.</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="p-3 border rounded bg-light h-100">
                        <span class="badge bg-success mb-2">Langkah 3 &bull; Aktivasi</span>
                        <div class="fw-bold text-dark mb-1">Tanda Tangan &amp; Meterai Rp10.000</div>
                        <p class="text-muted mb-0" style="font-size: 0.76rem;">Cetak naskah resmi sesuai format terverifikasi, lakukan penandatanganan basah bermeterai Rp10.000, lalu unggah scan PDF sah ke sistem hingga status <strong>Aktif Berlaku</strong>.</p>
                    </div>
                </div>
                <div class="col-md-6 col-xl-3">
                    <div class="p-3 border rounded bg-light h-100">
                        <span class="badge bg-warning text-dark mb-2">Langkah 4 &bull; IKU 6 &amp; Evaluasi</span>
                        <div class="fw-bold text-dark mb-1">Realisasi &amp; Laporan (Menu 05–07)</div>
                        <p class="text-muted mb-0" style="font-size: 0.76rem;">Catat setiap kegiatan nyata beserta bukti foto/laporan di <strong>Menu 05</strong>, lakukan penilaian Likert berkala di <strong>Menu 06</strong>, dan ekspor laporan akreditasi di <strong>Menu 07</strong>.</p>
                    </div>
                </div>
            </div>

            <h6 class="fw-bold text-uppercase text-dark mb-2" style="font-size: 0.84rem;">
                B. Panduan Memilih Jenis Naskah (MoU vs MoA vs IA)
            </h6>
            <div class="table-responsive border rounded">
                <table class="table table-wireframe table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Jenis Naskah</th>
                            <th>Tingkatan Pejabat UNIPAR</th>
                            <th>Fungsi &amp; Cakupan Isi</th>
                            <th>Keterkaitan Akreditasi (LKPS / IKU 6)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="badge badge-doc-mou">MoU</span></td>
                            <td><strong>Rektor / Wakil Rektor (BKUI)</strong></td>
                            <td>Payung kesepahaman umum lintas institusi (belum merinci teknis anggaran/jadwal detail).</td>
                            <td>Dasar hukum untuk diturunkan menjadi MoA atau IA.</td>
                        </tr>
                        <tr>
                            <td><span class="badge badge-doc-moa">MoA / PKS</span></td>
                            <td><strong>Dekan Fakultas / Pimpinan Unit</strong></td>
                            <td>Perjanjian operasional yang merinci ruang lingkup, hak &amp; kewajiban, PIC, dan jangka waktu.</td>
                            <td>Dokumen rujukan utama pelaporan kinerja Fakultas/UPPS.</td>
                        </tr>
                        <tr>
                            <td><span class="badge badge-doc-ia">IA</span></td>
                            <td><strong>Ketua Program Studi / Unit Pelaksana</strong></td>
                            <td>Dokumen pelaksanaan langsung aktivitas teknis (Magang, Dosen Tamu, Riset, PkM).</td>
                            <td><strong>Bukti langsung capaian IKU 6 &amp; Tabel 1 LKPS Program Studi.</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if ($canUploadTemplates)
<!-- MODAL UNGGAH TEMPLATE BARU -->
<div class="modal fade" id="modalUploadTemplate" tabindex="-1" aria-labelledby="modalUploadTemplateLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('simkerma.templates.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header bg-dark text-white py-3">
                    <h6 class="modal-title text-white fw-bold mb-0" id="modalUploadTemplateLabel">
                        <i class="bi bi-file-earmark-plus text-warning me-1"></i> Tambah Template Naskah Resmi
                    </h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 small">
                    <div class="mb-3">
                        <label class="form-label fw-bold">Judul Template <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control form-control-sm" required placeholder="Contoh: Template MoA Riset Fakultas Ilmu Komputer">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold">Jenis Naskah <span class="text-danger">*</span></label>
                            <select name="doc_type" class="form-select form-select-sm" required>
                                @foreach (\App\Models\DocumentTemplate::TEMPLATE_TYPES as $tp)
                                    <option value="{{ $tp }}">{{ $tp }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Cakupan Wilayah <span class="text-danger">*</span></label>
                            <select name="scope_tier" class="form-select form-select-sm" required>
                                @foreach (\App\Models\DocumentTemplate::SCOPE_TIERS as $sc)
                                    <option value="{{ $sc }}">{{ $sc }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Versi Dokumen</label>
                        <input type="text" name="version" class="form-control form-control-sm" value="v1.0 Resmi BKUI">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Unggah File Template (.docx / .pdf)</label>
                        <input type="file" name="template_file" class="form-control form-control-sm" accept=".docx,.doc,.pdf">
                        <div class="text-muted mt-1" style="font-size: 0.7rem;">Opsional: jika kosong, sistem otomatis menghasilkan file Word (.docx) standar BKUI UNIPAR.</div>
                    </div>
                    <div>
                        <label class="form-label fw-bold">Keterangan Penggunaan</label>
                        <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Jelaskan kapan unit/prodi menggunakan template ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Template
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const typeBtns = document.querySelectorAll('#m8TypeFilterBar .m8-type-btn');
    const searchInput = document.getElementById('m8SearchInput');
    const cards = Array.from(document.querySelectorAll('#m8TemplatesGrid .m8-tpl-col'));
    let activeType = 'ALL';

    function filterTemplates() {
        const q = searchInput ? searchInput.value.toLowerCase().trim() : '';
        cards.forEach(function(c) {
            const tp = c.getAttribute('data-type') || '';
            const hay = c.getAttribute('data-search') || '';
            const ok = (activeType === 'ALL' || tp === activeType) && (!q || hay.includes(q));
            c.style.display = ok ? '' : 'none';
        });
    }

    typeBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            typeBtns.forEach(b => { b.classList.remove('active', 'btn-dark'); b.classList.add('btn-outline-secondary'); });
            btn.classList.add('active', 'btn-dark');
            btn.classList.remove('btn-outline-secondary');
            activeType = btn.getAttribute('data-type') || 'ALL';
            filterTemplates();
        });
    });

    if (searchInput) searchInput.addEventListener('input', filterTemplates);
});
</script>
@endpush
