<!-- SHARED MODAL: UPDATE PROGRES, REALISASI & BUKTI KEGIATAN -->
<div class="modal fade" id="modalEditActivity" tabindex="-1" aria-labelledby="modalEditActivityLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <form action="{{ route('simkerma.update-activity') }}" method="POST" enctype="multipart/form-data" class="d-flex flex-column overflow-hidden flex-grow-1" style="min-height: 0;">
                @csrf
                <input type="hidden" name="activity_id" id="editActId">
                @if (!empty($redirectToDetail))
                    <input type="hidden" name="redirect_to_detail" value="1">
                @endif
                <div class="modal-header bg-primary text-white py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-pencil-square text-white fs-5"></i>
                        <div>
                            <h6 class="modal-title text-white fw-bold mb-0 text-uppercase" id="modalEditActivityLabel">Perbarui Progres &amp; Bukti Kegiatan</h6>
                            <div class="small text-white-50" id="editActDocContext" style="font-size: 0.74rem;">Memuat informasi dokumen...</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 small">
                        <div class="col-12">
                            <div class="act-modal-section">1. Identitas &amp; Status Pelaksanaan</div>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-dark">Nama Kegiatan Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" name="activity_name" id="editActName" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark">Status Pelaksanaan <span class="text-danger">*</span></label>
                            <select name="execution_status" id="editActStatus" class="form-select form-select-sm" required>
                                <option value="BELUM_DIMULAI">Belum Dimulai</option>
                                <option value="SEDANG_BERJALAN">Sedang Berjalan</option>
                                <option value="SELESAI">Selesai / Terarsip</option>
                                <option value="TERTUNDA">Tertunda</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Bentuk Kegiatan (IKU 6)</label>
                            <select name="activity_category" id="editActCategory" class="form-select form-select-sm">
                                <option value="">-- Pilih Bentuk Kegiatan --</option>
                                @foreach (\App\Models\Activity::IKU6_CATEGORIES as $catOpt)
                                    <option value="{{ $catOpt }}">{{ $catOpt }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark">Unit / PIC Pelaksana Lapangan</label>
                            <input type="text" name="pic_unit" id="editActPicUnit" class="form-control form-control-sm" placeholder="Contoh: Prodi Teknik Informatika">
                        </div>

                        <div class="col-12">
                            <div class="act-modal-section">2. Jadwal, Target &amp; Realisasi Lapangan</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold text-dark">Jadwal Mulai</label>
                            <input type="date" name="schedule_start" id="editActStart" class="form-control form-control-sm">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold text-dark">Jadwal Selesai</label>
                            <input type="date" name="schedule_end" id="editActEnd" class="form-control form-control-sm">
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label fw-bold text-dark">Target Kuantitatif</label>
                            <input type="text" name="target_qty" id="editActTarget" class="form-control form-control-sm" placeholder="Contoh: 20 Mahasiswa">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold text-dark">Realisasi Lapangan</label>
                            <input type="text" name="realized_qty" id="editActRealized" class="form-control form-control-sm" placeholder="Contoh: 18 Mahasiswa (90%)">
                        </div>

                        <div class="col-12">
                            <div class="act-modal-section">3. Pihak Terlibat, Luaran IKU 6 &amp; Bukti Pelaksanaan</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark">Pihak / Peserta Terlibat</label>
                            <textarea name="parties_involved" id="editActParties" class="form-control form-control-sm" rows="2"></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark d-flex flex-wrap justify-content-between align-items-center gap-1">
                                <span>Luaran &amp; Manfaat Riil (IKU 6)</span>
                                <span class="d-flex flex-wrap gap-1 fw-normal">
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.68rem;" onclick="appendEditOutput('Laporan Pelaksanaan &amp; Sertifikat Peserta')">+ Laporan &amp; Sertifikat</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.68rem;" onclick="appendEditOutput('Dokumen Penyelarasan Kurikulum &amp; RPS')">+ Kurikulum / RPS</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.68rem;" onclick="appendEditOutput('Publikasi Riset / Prototype Bersama')">+ Riset / Prototype</button>
                                </span>
                            </label>
                            <textarea name="outputs" id="editActOutputs" class="form-control form-control-sm" rows="2" placeholder="Contoh: Laporan Magang, 2 Sertifikat Kompetensi, 1 Prototype Sistem Informasi"></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark">Anggaran / Kontribusi Mitra</label>
                            <input type="text" name="budget_info" id="editActBudget" class="form-control form-control-sm" placeholder="Contoh: Dana Hibah Rp 25.000.000 (atau '-' jika non-dana)">
                        </div>

                        <div class="col-sm-6">
                            <label class="form-label fw-bold text-dark">Unggah / Perbarui Laporan (PDF/Word)</label>
                            <input type="file" name="evidence_file_upload" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                            <div class="text-muted mt-1" id="editActCurrentEv" style="font-size: 0.72rem;"></div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-bold text-dark">Tambah Dokumentasi / Sertifikat (Multi-File)</label>
                            <input type="file" name="evidence_photos_upload[]" class="form-control form-control-sm" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.zip">
                            <div class="text-muted mt-1" id="editActCurrentPh" style="font-size: 0.72rem;"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold text-dark">Catatan / Kendala Pelaksanaan</label>
                            <textarea name="notes" id="editActNotes" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light py-2 px-4 border-top">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3">
                        <i class="bi bi-check-circle me-1"></i> Simpan Perubahan Progres
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function appendEditOutput(text) {
    var el = document.getElementById('editActOutputs');
    if (!el) return;
    var cur = el.value.trim();
    el.value = (cur && cur !== '-') ? (cur + '; ' + text) : text;
}

function openEditActivityModal(btn) {
    var raw = btn.getAttribute('data-activity');
    if (!raw) return;
    var data = JSON.parse(raw);
    var cleanDash = function(v) { return (v && String(v).trim() !== '-') ? String(v) : ''; };

    document.getElementById('editActId').value = data.id || '';
    document.getElementById('editActDocContext').textContent = data.doc_context || '';
    document.getElementById('editActName').value = data.activity_name || '';
    document.getElementById('editActStatus').value = data.execution_status || 'SEDANG_BERJALAN';
    document.getElementById('editActCategory').value = data.activity_category || '';
    document.getElementById('editActPicUnit').value = data.pic_unit || '';
    document.getElementById('editActStart').value = data.schedule_start_input || '';
    document.getElementById('editActEnd').value = data.schedule_end_input || '';
    document.getElementById('editActTarget').value = cleanDash(data.target_qty);
    document.getElementById('editActRealized').value = cleanDash(data.realized_qty);
    document.getElementById('editActParties').value = cleanDash(data.parties_involved);
    document.getElementById('editActOutputs').value = cleanDash(data.outputs);
    document.getElementById('editActBudget').value = cleanDash(data.budget_info);
    document.getElementById('editActNotes').value = data.notes || '';

    var evList = Array.isArray(data.evidences) ? data.evidences : [];
    var evEl = document.getElementById('editActCurrentEv');
    if (evEl) {
        evEl.innerHTML = '';
        if (data.has_evidence) {
            var evSpan = document.createElement('span');
            evSpan.className = 'text-success';
            evSpan.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>';
            evSpan.appendChild(document.createTextNode('Berkas saat ini tersedia: ' + (data.evidence_name || 'Laporan') + ' (unggah baru akan ditambahkan ke arsip)'));
            evEl.appendChild(evSpan);
        } else {
            evEl.innerHTML = '<span class="text-muted">Belum ada laporan diunggah.</span>';
        }
    }
    var phEl = document.getElementById('editActCurrentPh');
    if (phEl) {
        phEl.innerHTML = '';
        if (data.has_photo || evList.length > 0) {
            var phSpan = document.createElement('span');
            phSpan.className = 'text-success';
            phSpan.innerHTML = '<i class="bi bi-images me-1"></i>';
            var msg = evList.length > 0
                ? (evList.length + ' berkas bukti tersimpan (file baru ditambahkan tanpa menimpa file lama)')
                : ('Dokumentasi tersedia: ' + (data.photo_name || 'Foto/Sertifikat'));
            phSpan.appendChild(document.createTextNode(msg));
            phEl.appendChild(phSpan);
        } else {
            phEl.innerHTML = '<span class="text-muted">Belum ada dokumentasi diunggah.</span>';
        }
    }

    var modalEl = document.getElementById('modalEditActivity');
    if (modalEl && window.bootstrap && bootstrap.Modal) {
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }
}
</script>
