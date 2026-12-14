<!-- MODAL GALERI & KELOLA MULTI-BUKTI PELAKSANAAN KEGIATAN -->
<div class="modal fade" id="modalActivityEvidenceGallery" tabindex="-1" aria-labelledby="modalActivityEvidenceGalleryLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white py-3">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-folder2-open text-warning fs-5 flex-shrink-0"></i>
                    <div class="min-w-0">
                        <h6 class="modal-title text-white fw-bold mb-0 text-truncate" id="modalActivityEvidenceGalleryLabel">Galeri &amp; Berkas Bukti Kegiatan</h6>
                        <div class="small text-white-50 text-truncate" id="evGalleryContext" style="font-size: 0.74rem;">Memuat detail kegiatan...</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Filter Kategori Bukti -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-1" id="evGalleryFilterBar">
                        <button type="button" class="partner-sector-chip active" data-ev-cat="ALL">Semua (<span id="evCntALL">0</span>)</button>
                        <button type="button" class="partner-sector-chip" data-ev-cat="LAPORAN">Laporan (<span id="evCntLAPORAN">0</span>)</button>
                        <button type="button" class="partner-sector-chip" data-ev-cat="FOTO">Foto (<span id="evCntFOTO">0</span>)</button>
                        <button type="button" class="partner-sector-chip" data-ev-cat="SERTIFIKAT">Sertifikat (<span id="evCntSERTIFIKAT">0</span>)</button>
                        <button type="button" class="partner-sector-chip" data-ev-cat="PUBLIKASI">Publikasi (<span id="evCntPUBLIKASI">0</span>)</button>
                        <button type="button" class="partner-sector-chip" data-ev-cat="LAINNYA">Lainnya (<span id="evCntLAINNYA">0</span>)</button>
                    </div>
                    <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 0.72rem;" id="evGalleryTotalBadge">0 Berkas</span>
                </div>

                <!-- Daftar Berkas Bukti -->
                <div id="evGalleryItemsWrap" class="d-flex flex-column gap-2 mb-3"></div>

                @if (!empty($canManageMenu5))
                    <!-- Form Tambah Banyak Bukti Sekaligus (Mode Append - Tidak Menimpa File Lama) -->
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fw-bold text-dark mb-2 d-flex align-items-center gap-2" style="font-size: 0.8rem;">
                            <i class="bi bi-cloud-arrow-up-fill text-primary"></i>
                            <span>Tambah / Unggah Banyak Bukti Sekaligus</span>
                            <span class="badge bg-success-subtle text-success border border-success-subtle fw-normal ms-1" style="font-size: 0.68rem;">Tidak menimpa berkas lama</span>
                        </div>
                        <form action="{{ route('simkerma.upload-activity-evidences') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="activity_id" id="evGalleryUploadActId">
                            @if (!empty($redirectToDetail))
                                <input type="hidden" name="redirect_to_detail" value="1">
                            @endif
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Kategori Bukti</label>
                                    <select name="evidence_category" class="form-select form-select-sm" required>
                                        <option value="FOTO">Foto Dokumentasi</option>
                                        <option value="LAPORAN">Laporan Pelaksanaan</option>
                                        <option value="SERTIFIKAT">Sertifikat Peserta / Mitra</option>
                                        <option value="PUBLIKASI">Publikasi / Berita / Artikel</option>
                                        <option value="LAINNYA">Bukti Pendukung Lainnya</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <label class="form-label fw-semibold text-dark mb-1" style="font-size: 0.75rem;">Pilih Satu atau Banyak File (Maks. 15 MB/file)</label>
                                    <input type="file" name="evidence_uploads[]" class="form-control form-control-sm" multiple required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.webp,.zip">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                                        <i class="bi bi-upload me-1"></i>Unggah Berkas
                                    </button>
                                </div>
                                <div class="col-12">
                                    <input type="text" name="evidence_title" class="form-control form-control-sm" placeholder="Keterangan singkat berkas (opsional, misal: Foto Hari Ke-1 &amp; Sertifikat Narasumber)">
                                </div>
                            </div>
                        </form>
                    </div>
                @endif
            </div>
            <div class="modal-footer bg-light py-2 px-4 border-top">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Form Tersembunyi untuk Hapus Satu Berkas Bukti -->
<form id="deleteSingleActivityEvidenceForm" method="POST" action="{{ route('simkerma.delete-activity-evidence') }}" class="d-none">
    @csrf
    <input type="hidden" name="activity_id" id="delEvActId">
    <input type="hidden" name="evidence_id" id="delEvId">
    <input type="hidden" name="legacy_field" id="delEvLegacyField">
    @if (!empty($redirectToDetail))
        <input type="hidden" name="redirect_to_detail" value="1">
    @endif
</form>

<script>
window._evGalleryState = { activityId: null, evidences: [], filter: 'ALL', canDelete: {{ (!empty($canManageMenu5) && in_array($activeRole ?? '', ['MASTER', 'ADMIN', 'UNIT'], true)) ? 'true' : 'false' }} };

function escapeEvHtml(str) {
    return String(str || '').replace(/[&<>"']/g, function(m) {
        return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
    });
}

function renderEvidenceGalleryItems() {
    var st = window._evGalleryState;
    var wrap = document.getElementById('evGalleryItemsWrap');
    if (!wrap) return;

    var counts = { ALL: st.evidences.length, LAPORAN: 0, FOTO: 0, SERTIFIKAT: 0, PUBLIKASI: 0, LAINNYA: 0 };
    st.evidences.forEach(function(item) {
        if (counts.hasOwnProperty(item.category)) counts[item.category]++;
    });
    Object.keys(counts).forEach(function(k) {
        var el = document.getElementById('evCnt' + k);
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
            ? '<a href="' + escapeEvHtml(item.url) + '" target="_blank" class="flex-shrink-0"><img src="' + escapeEvHtml(item.url) + '" alt="' + escapeEvHtml(item.name) + '" style="width:46px;height:46px;object-fit:cover;border-radius:7px;border:1px solid #cbd5e1;"></a>'
            : '<div class="d-flex align-items-center justify-content-center flex-shrink-0 border rounded-3 bg-light" style="width:46px;height:46px;"><i class="bi ' + (item.ext === 'pdf' ? 'bi-file-earmark-pdf-fill text-danger' : 'bi-file-earmark-text-fill text-primary') + ' fs-5"></i></div>';

        var delBtnHtml = st.canDelete
            ? '<button type="button" class="btn btn-outline-danger btn-sm py-1 px-2" title="Hapus berkas ini" onclick="submitDeleteSingleEvidence(' + Number(st.activityId) + ', ' + (item.id ? Number(item.id) : 'null') + ', ' + (item.legacy_field ? ("'" + escapeEvHtml(item.legacy_field) + "'") : 'null') + ', \'' + escapeEvHtml(item.name) + '\')"><i class="bi bi-trash3"></i></button>'
            : '';

        return '<div class="d-flex align-items-center justify-content-between gap-2 p-2 px-3 border rounded-3 bg-white">'
            + '<div class="d-flex align-items-center gap-2 min-w-0">'
            + thumbHtml
            + '<div class="min-w-0">'
            + '<div class="fw-semibold text-dark text-truncate" style="font-size:0.81rem;" title="' + escapeEvHtml(item.name) + '">' + escapeEvHtml(item.name) + '</div>'
            + '<div class="d-flex flex-wrap align-items-center gap-1 mt-1" style="font-size:0.72rem;">'
            + '<span class="badge ' + catBadgeCls(item.category) + ' py-0 px-2">' + escapeEvHtml(item.category_label) + '</span>'
            + '<span class="text-muted">' + escapeEvHtml(item.size_label) + '</span>'
            + '<span class="text-muted">&bull; ' + escapeEvHtml(item.uploaded_at) + '</span>'
            + '</div></div></div>'
            + '<div class="d-flex align-items-center gap-1 flex-shrink-0">'
            + '<a href="' + escapeEvHtml(item.url) + '" target="_blank" class="btn btn-light border btn-sm py-1 px-2 fw-semibold" style="font-size:0.74rem;"><i class="bi bi-box-arrow-up-right me-1"></i>Buka</a>'
            + delBtnHtml
            + '</div></div>';
    }).join('');
}

function submitDeleteSingleEvidence(actId, evId, legacyField, fileName) {
    if (!confirm('Hapus berkas bukti "' + fileName + '"?')) return;
    document.getElementById('delEvActId').value = actId || '';
    document.getElementById('delEvId').value = evId || '';
    document.getElementById('delEvLegacyField').value = legacyField || '';
    document.getElementById('deleteSingleActivityEvidenceForm').submit();
}

function openActivityEvidenceModal(btn) {
    var raw = btn.getAttribute('data-activity');
    if (!raw) return;
    var data = JSON.parse(raw);

    window._evGalleryState.activityId = data.id || null;
    window._evGalleryState.evidences = Array.isArray(data.evidences) ? data.evidences : [];
    window._evGalleryState.filter = 'ALL';

    document.getElementById('modalActivityEvidenceGalleryLabel').textContent = 'Bukti: ' + (data.activity_name || 'Kegiatan');
    document.getElementById('evGalleryContext').textContent = (data.doc_context || '') + ' • ' + window._evGalleryState.evidences.length + ' berkas terarsip';
    document.getElementById('evGalleryTotalBadge').textContent = window._evGalleryState.evidences.length + ' Berkas';
    var upActEl = document.getElementById('evGalleryUploadActId');
    if (upActEl) upActEl.value = data.id || '';

    document.querySelectorAll('#evGalleryFilterBar [data-ev-cat]').forEach(function(b) {
        b.classList.toggle('active', b.getAttribute('data-ev-cat') === 'ALL');
    });

    renderEvidenceGalleryItems();

    var modalEl = document.getElementById('modalActivityEvidenceGallery');
    if (modalEl && window.bootstrap && bootstrap.Modal) {
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#evGalleryFilterBar [data-ev-cat]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('#evGalleryFilterBar [data-ev-cat]').forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            window._evGalleryState.filter = this.getAttribute('data-ev-cat') || 'ALL';
            renderEvidenceGalleryItems();
        });
    });
});
</script>
