<?php

namespace App\Services;

use App\Exceptions\IllegalTransitionException;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\AuditTrail;
use App\Models\AppNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Service Utama FSM Engine (Finite State Machine) Laravel 11
 * Model Ramping 6-Status Sesuai Konteks Organisasi Universitas Parna Raya (UNIPAR)
 * 
 * Mengendalikan siklus hidup dokumen kerja sama (MoU, MoA, IA, Dokumen Lampau/Legacy),
 * menegakkan Anti-Bypass Guard, Role-Based Access Control (RBAC),
 * serta pencatatan jejak audit relasional permanen di MySQL.
 */
class FSMWorkflowEngineService
{
    /**
     * Matriks Transisi Status Formal FSM: 7 Status Diskret & 11 Aturan Transisi
     * Menyimpan target status, wewenang peran, label tombol, ikon, dan styling.
     */
    protected array $matrix = [
        'DRAFT' => [
            'SUBMIT' => [
                'to' => 'REVIEW',
                'roles' => ['UNIT', 'LEGAL', 'LEADER', 'ADMIN', 'MASTER'],
                'label' => 'Ajukan Naskah ke Meja Pemeriksaan (SUBMIT)',
                'icon' => 'bi-send-fill',
                'btn' => 'btn-dark'
            ],
            'CANCEL' => [
                'to' => 'CANCELLED',
                'roles' => ['UNIT', 'ADMIN', 'MASTER'],
                'label' => 'Batalkan Pengusulan Naskah (CANCEL)',
                'icon' => 'bi-x-octagon',
                'btn' => 'btn-outline-danger'
            ]
        ],
        'REVIEW' => [
            'VERIFY' => [
                'to' => 'VERIFIED',
                'roles' => ['LEGAL', 'LEADER', 'ADMIN', 'MASTER'],
                'label' => 'Setujui & Verifikasi Kelayakan Draf (Tim Legal / Pimpinan)',
                'icon' => 'bi-patch-check-fill',
                'btn' => 'btn-info text-white'
            ],
            'RETURN_TO_DRAFT' => [
                'to' => 'DRAFT',
                'roles' => ['LEGAL', 'LEADER', 'ADMIN', 'MASTER'],
                'label' => 'Kembalikan ke Pengusul (Ditolak / Perlu Perbaikan)',
                'icon' => 'bi-arrow-return-left',
                'btn' => 'btn-warning text-dark'
            ]
        ],
        'VERIFIED' => [
            'ACTIVATE' => [
                'to' => 'ACTIVE',
                'roles' => ['LEADER', 'ADMIN', 'MASTER'],
                'label' => 'Sahkan Naskah & Aktifkan (Teken Basah + Scan)',
                'icon' => 'bi-patch-check-fill',
                'btn' => 'btn-success'
            ],
            'RETURN_TO_DRAFT' => [
                'to' => 'DRAFT',
                'roles' => ['LEGAL', 'LEADER', 'ADMIN', 'MASTER'],
                'label' => 'Batalkan Verifikasi & Kembalikan ke Draf',
                'icon' => 'bi-outline-warning text-dark',
                'btn' => 'btn-outline-warning text-dark'
            ]
        ],
        'ACTIVE' => [
            'TRIGGER_WARNING' => [
                'to' => 'WARNING',
                'roles' => ['SYSTEM', 'ADMIN', 'MASTER'],
                'label' => 'Picu Peringatan Dini Masa Berlaku (H-90)',
                'icon' => 'bi-bell-fill',
                'btn' => 'btn-warning text-dark'
            ],
            'RENEW' => [
                'to' => 'DRAFT',
                'roles' => ['UNIT', 'ADMIN', 'MASTER'],
                'label' => 'Inisiasi Draf Adendum / Perpanjangan (Kembali ke Draf)',
                'icon' => 'bi-arrow-repeat',
                'btn' => 'btn-primary'
            ]
        ],
        'WARNING' => [
            'RENEW' => [
                'to' => 'DRAFT',
                'roles' => ['UNIT', 'ADMIN', 'MASTER'],
                'label' => 'Inisiasi Draf Adendum (Kembali ke Draf)',
                'icon' => 'bi-arrow-repeat',
                'btn' => 'btn-primary'
            ],
            'EXPIRE' => [
                'to' => 'EXPIRED',
                'roles' => ['SYSTEM', 'ADMIN', 'MASTER'],
                'label' => 'Catat Naskah Telah Kedaluwarsa',
                'icon' => 'bi-clock-history',
                'btn' => 'btn-danger'
            ]
        ],
        'EXPIRED' => [
            'RENEW' => [
                'to' => 'DRAFT',
                'roles' => ['UNIT', 'ADMIN', 'MASTER'],
                'label' => 'Inisiasi Draf Reaktivasi (Kembali ke Draf)',
                'icon' => 'bi-arrow-repeat',
                'btn' => 'btn-dark'
            ]
        ],
        'CANCELLED' => []
    ];

    /**
     * Dapatkan seluruh matriks transisi FSM (untuk keperluan visualisasi tabel/UI)
     */
    public function getFullMatrix(): array
    {
        return $this->matrix;
    }

    /**
     * Dapatkan daftar event yang tersedia untuk status saat ini
     */
    public function getAvailableEvents(string $currentStatus): array
    {
        return $this->matrix[$currentStatus] ?? [];
    }

    /**
     * Pemetaan nama status menjadi istilah Indonesia yang mudah dipahami pengguna.
     */
    public static function getStatusLabel(?string $status): string
    {
        return match ($status) {
            'DRAFT' => 'Draf Usulan',
            'REVIEW', 'LEGAL_REVIEW' => 'Pemeriksaan Legal',
            'VERIFIED', 'APPROVED' => 'Siap Tanda Tangan',
            'ACTIVE' => 'Aktif Berlaku',
            'WARNING', 'WARNING_EXPIRY' => 'Akan Berakhir',
            'EXPIRED' => 'Kedaluwarsa',
            'CANCELLED' => 'Dibatalkan',
            default => (string)($status ?: '-'),
        };
    }

    /**
     * Pemetaan nama peran sistem menjadi nama unit/jabatan yang ramah pengguna.
     */
    public static function getRoleLabel(?string $role): string
    {
        return match ($role) {
            'UNIT' => 'Unit Pengusul',
            'LEGAL' => 'Tim Legal',
            'LEADER' => 'Pimpinan Rektorat',
            'SYSTEM' => 'Penjadwal Otomatis Sistem',
            'ADMIN', 'MASTER' => 'Administrator',
            default => (string)($role ?: 'Pengguna'),
        };
    }

    /**
     * Pemetaan kode aksi transisi ke deskripsi singkat Bahasa Indonesia.
     */
    public static function getEventLabel(?string $event): string
    {
        return match ($event) {
            'SUBMIT' => 'Ajukan ke Pemeriksaan Legal',
            'CANCEL' => 'Batalkan Pengajuan',
            'VERIFY' => 'Setujui & Siapkan Tanda Tangan',
            'RETURN_TO_DRAFT' => 'Kembalikan ke Draf Usulan',
            'ACTIVATE' => 'Sahkan & Aktifkan Naskah',
            'TRIGGER_WARNING' => 'Tandai Peringatan Masa Berlaku',
            'RENEW' => 'Inisiasi Perpanjangan / Adendum',
            'CANCEL_ADDENDUM' => 'Batalkan Adendum & Pulihkan Status',
            'EXPIRE' => 'Tandai Kedaluwarsa',
            'EVALUATION_RECORDED' => 'Pencatatan Evaluasi Kinerja',
            'EVALUATION_UPDATED' => 'Pembaruan Evaluasi Kinerja',
            'SEND_REMINDER' => 'Pengiriman Pengingat Masa Berlaku',
            'RECORD_ACTIVITY' => 'Pencatatan Kegiatan Pelaksanaan',
            'UPDATE_ACTIVITY' => 'Pembaruan Progres Kegiatan',
            'DELETE_ACTIVITY' => 'Penghapusan Catatan Kegiatan',
            default => (string)($event ?: '-'),
        };
    }

    /**
     * Eksekusi Transisi Status FSM Formal
     *
     * @throws IllegalTransitionException
     */
    public function transition(Document $document, string $event, string $actorRole, string $actorName, ?string $notes = null, array $additionalData = []): Document
    {
        $currentStatus = $document->status;
        $curLabel = self::getStatusLabel($currentStatus);
        $evLabel = self::getEventLabel($event);

        // 1. Validasi Keabsahan Urutan Tahap (Anti-Bypass Alur Status)
        if (!isset($this->matrix[$currentStatus][$event])) {
            throw new IllegalTransitionException(
                "Tahap tidak sesuai urutan: Dokumen yang berstatus {$curLabel} belum dapat diproses untuk tindakan \"{$evLabel}\". Ikuti tahapan pengajuan secara berurutan."
            );
        }

        $conf = $this->matrix[$currentStatus][$event];
        $newStatus = $conf['to'];
        $allowedRoles = $conf['roles'];

        // 1b. Lindungi dokumen dalam siklus Adendum dari pembatalan permanen (CANCELLED)
        if ($event === 'CANCEL' && $document->isInAddendumCycle()) {
            throw new IllegalTransitionException(
                "Tindakan ditolak: Dokumen {$document->doc_id} sedang dalam siklus Adendum dari kontrak aktif. Gunakan aksi \"Batalkan Adendum (Pulihkan ke Aktif)\" agar perjanjian induk tetap berlaku."
            );
        }

        // 2. Validasi Hak Akses Peran
        if ($actorRole !== 'MASTER' && $actorRole !== 'ADMIN' && !in_array($actorRole, $allowedRoles, true)) {
            $allowedNames = array_values(array_unique(array_map([self::class, 'getRoleLabel'], $allowedRoles)));
            $allowedStr = implode(', ', $allowedNames);
            $actorLabel = self::getRoleLabel($actorRole);
            throw new IllegalTransitionException(
                "Akses dibatasi: Akun dengan peran {$actorLabel} tidak memiliki izin untuk tindakan \"{$evLabel}\". Tindakan ini hanya dapat dilakukan oleh {$allowedStr}."
            );
        }

        // 3. Eksekusi Perubahan Status & Pencatatan Audit Trail Relasional (Database Transaction)
        return DB::transaction(function () use ($document, $event, $currentStatus, $newStatus, $actorRole, $actorName, $notes, $additionalData) {
            if ($event === 'RENEW') {
                $document->active_snapshot = [
                    'previous_status' => $currentStatus,
                    'addendum_type' => $additionalData['addendum_type'] ?? ($currentStatus === 'EXPIRED' ? 'Reaktivasi & Perpanjangan' : 'Perpanjangan / Adendum Naskah'),
                    'addendum_aspects' => !empty($additionalData['addendum_aspects']) && is_array($additionalData['addendum_aspects']) ? array_values($additionalData['addendum_aspects']) : [],
                    'addendum_reason' => trim((string) $notes) !== '' ? trim((string) $notes) : null,
                    'proposed_validity' => $additionalData['validity'] ?? $document->validity,
                    'proposed_duration_years' => isset($additionalData['duration_years']) ? (int) $additionalData['duration_years'] : null,
                    'proposed_end_date' => $additionalData['proposed_end_date'] ?? null,
                    'old_doc_number' => $document->doc_number,
                    'old_partner_doc_number' => $document->partner_doc_number,
                    'old_validity' => $document->validity,
                    'old_start_date' => $document->start_date ? Carbon::parse($document->start_date)->format('Y-m-d') : null,
                    'old_end_date' => $document->end_date ? Carbon::parse($document->end_date)->format('Y-m-d') : null,
                    'old_date_approved' => $document->date_approved ? Carbon::parse($document->date_approved)->format('Y-m-d') : null,
                    'old_date_signed' => $document->date_signed ? Carbon::parse($document->date_signed)->format('Y-m-d') : null,
                    'old_signed_file' => $document->signed_file,
                    'old_draft_file' => $additionalData['old_draft_file'] ?? $document->draft_file,
                    'old_docx_path' => $additionalData['old_docx_path'] ?? $document->docx_path,
                    'initiated_by' => $actorName,
                    'initiated_at' => now()->format('Y-m-d H:i:s') . ' WITA',
                ];

                if (!empty($additionalData['proposed_end_date'])) {
                    $document->end_date = $additionalData['proposed_end_date'];
                }
            }

            $document->status = $newStatus;

            // Simpan nomor pihak pertama (UNIPAR) jika diperbarui / perpanjangan
            if (!empty($additionalData['doc_number'])) {
                $document->doc_number = $additionalData['doc_number'];
            }

            // Simpan nomor pihak kedua (mitra) jika dikirimkan
            if (!empty($additionalData['partner_doc_number'])) {
                $document->partner_doc_number = $additionalData['partner_doc_number'];
            }

            // Simpan berkas scan PDF jika diunggah baru
            if (!empty($additionalData['signed_file'])) {
                $document->signed_file = $additionalData['signed_file'];
            }

            // Simpan masa berlaku baru jika dikirimkan (misal perpanjangan adendum)
            if (!empty($additionalData['validity'])) {
                $document->validity = $additionalData['validity'];
            }

            // Jika masuk status VERIFIED: set tanggal persetujuan/verifikasi & bekukan teks naskah
            if ($newStatus === 'VERIFIED') {
                if (empty($document->date_approved)) {
                    $document->date_approved = now()->toDateString();
                }
            }

            // Jika masuk status ACTIVE: validasi kelengkapan data pengesahan (Nomor Naskah Mitra, Tanggal Mulai, Masa Berlaku)
            if ($newStatus === 'ACTIVE') {
                $existingSnapshot = is_array($document->active_snapshot) ? $document->active_snapshot : null;

                $finalPartnerDocNum = !empty($additionalData['partner_doc_number']) ? $additionalData['partner_doc_number'] : $document->partner_doc_number;
                if (empty($finalPartnerDocNum)) {
                    throw new IllegalTransitionException(
                        "Dokumen belum dapat diaktifkan: Nomor Naskah Mitra (Pihak II) wajib diisi terlebih dahulu sebelum pengesahan."
                    );
                }

                $finalStartDate = !empty($additionalData['start_date']) ? $additionalData['start_date'] : $document->start_date;
                if (empty($finalStartDate)) {
                    throw new IllegalTransitionException(
                        "Dokumen belum dapat diaktifkan: Tanggal Mulai berlaku dokumen wajib ditetapkan sebelum pengesahan."
                    );
                }

                $finalValidity = !empty($additionalData['validity']) ? $additionalData['validity'] : $document->validity;
                $finalEndDate = !empty($additionalData['end_date'])
                    ? $additionalData['end_date']
                    : (!empty($existingSnapshot['proposed_end_date']) ? $existingSnapshot['proposed_end_date'] : $document->end_date);

                if (empty($finalEndDate) && !empty($finalValidity)) {
                    $finalEndDate = self::calculateEndDateFromValidity(
                        (string) $finalStartDate,
                        (string) $finalValidity,
                        isset($existingSnapshot['proposed_duration_years']) ? (int) $existingSnapshot['proposed_duration_years'] : null
                    );
                }

                if (empty($finalEndDate)) {
                    throw new IllegalTransitionException(
                        "Dokumen belum dapat diaktifkan: Tanggal Berakhir berlaku dokumen wajib ditetapkan sebelum pengesahan."
                    );
                }

                try {
                    if (Carbon::parse($finalEndDate)->lt(Carbon::parse($finalStartDate))) {
                        throw new IllegalTransitionException(
                            "Tanggal Berakhir tidak boleh lebih awal dari Tanggal Mulai berlaku dokumen."
                        );
                    }
                } catch (IllegalTransitionException $e) {
                    throw $e;
                } catch (\Throwable $e) {
                    throw new IllegalTransitionException("Format Tanggal Mulai atau Tanggal Berakhir tidak valid.");
                }

                // Hitung Masa Berlaku otomatis dari selisih tanggal agar selalu sinkron & bebas bug input teks
                if (empty($additionalData['validity']) && (!empty($additionalData['end_date']) || empty($finalValidity))) {
                    $finalValidity = self::formatValidityFromDates((string) $finalStartDate, (string) $finalEndDate) ?: $finalValidity;
                }

                $document->partner_doc_number = $finalPartnerDocNum;
                $document->start_date = $finalStartDate;
                $document->end_date = $finalEndDate;
                $document->validity = $finalValidity;

                if (empty($document->date_approved)) {
                    $document->date_approved = now()->toDateString();
                }
                if (empty($document->date_signed) || !empty($additionalData['date_signed'])) {
                    $document->date_signed = $additionalData['date_signed'] ?? now()->toDateString();
                }

                // Wajibkan berkas scan PDF sah nyata (diunggah saat aktivasi atau sudah tersedia di arsip fisik)
                $hasSignedFile = !empty($additionalData['signed_file']);
                if (!$hasSignedFile && !empty($document->signed_file)) {
                    $sPath = str_starts_with($document->signed_file, 'uploads/')
                        ? public_path($document->signed_file)
                        : public_path('uploads/documents/' . $document->signed_file);
                    $hasSignedFile = file_exists($sPath) && is_file($sPath);
                }
                if (!$hasSignedFile) {
                    throw new IllegalTransitionException(
                        "Dokumen belum dapat diaktifkan: Berkas scan PDF naskah asli yang telah ditandatangani basah dan bermeterai wajib diunggah terlebih dahulu."
                    );
                }

                // Jika baru selesai siklus Adendum: arsipkan scan sah periode lama ke lampiran & tambah penghitung Adendum
                if ($existingSnapshot !== null) {
                    $oldSignedFile = $existingSnapshot['old_signed_file'] ?? null;
                    if (!empty($oldSignedFile) && $oldSignedFile !== $document->signed_file) {
                        $alreadyArchived = DocumentAttachment::where('document_id', $document->id)
                            ->where('file_path', $oldSignedFile)
                            ->exists();
                        if (!$alreadyArchived) {
                            $fullOldPath = str_starts_with($oldSignedFile, 'uploads/')
                                ? public_path($oldSignedFile)
                                : public_path('uploads/documents/' . $oldSignedFile);
                            $oldSize = (file_exists($fullOldPath) && is_file($fullOldPath)) ? filesize($fullOldPath) : null;
                            DocumentAttachment::create([
                                'document_id' => $document->id,
                                'category' => 'DOKUMEN_PENDUKUNG',
                                'title' => 'Arsip Naskah Sah Periode Sebelumnya (Pra-Adendum ' . now()->format('d/m/Y') . ')',
                                'file_path' => str_starts_with($oldSignedFile, 'uploads/') ? $oldSignedFile : 'uploads/documents/' . $oldSignedFile,
                                'original_name' => basename($oldSignedFile),
                                'mime_type' => 'application/pdf',
                                'file_size' => $oldSize,
                                'uploaded_by' => $actorName,
                            ]);
                        }
                    }
                    $document->addendum_count = (int) ($document->addendum_count ?? 0) + 1;
                    $document->active_snapshot = null;
                }
            }

            $document->save();

            // Susun catatan audit trail otomatis yang informatif
            $auditNote = $notes;
            if (!$auditNote) {
                if ($newStatus === 'ACTIVE') {
                    $auditNote = 'Naskah sah bertanda tangan basah & bermeterai aktif. Nomor Pihak I (UNIPAR): ' . ($document->doc_number ?: $document->doc_id) . (!empty($document->partner_doc_number) ? ', Nomor Pihak II (Mitra): ' . $document->partner_doc_number : '');
                } elseif ($newStatus === 'VERIFIED') {
                    $auditNote = 'Naskah disetujui pimpinan & lolos telaah Tim Legal. Data pokok perjanjian dikunci dan siap dicetak untuk proses penandatanganan fisik.';
                } elseif ($newStatus === 'REVIEW') {
                    $auditNote = 'Naskah diajukan ke meja pemeriksaan Tim Legal & Pimpinan.';
                } elseif ($newStatus === 'DRAFT' && $event === 'RETURN_TO_DRAFT') {
                    $auditNote = 'Naskah dikembalikan ke tahap Draf Usulan untuk perbaikan redaksi atau klausul.';
                } elseif ($newStatus === 'DRAFT' && $event === 'RENEW') {
                    $auditNote = ($currentStatus === 'WARNING')
                        ? 'Inisiasi draf adendum perpanjangan masa aktif (dokumen kembali ke tahap Draf Usulan untuk penyusunan dan penelaahan klausul baru).'
                        : (($currentStatus === 'ACTIVE')
                            ? 'Inisiasi draf adendum perpanjangan dini (dokumen kembali ke tahap Draf Usulan untuk penyusunan klausul perpanjangan).'
                            : 'Inisiasi draf reaktivasi pemulihan naskah kedaluwarsa (dokumen kembali ke tahap Draf Usulan untuk penelaahan ulang).');
                } elseif ($newStatus === 'CANCELLED') {
                    $auditNote = 'Pengusulan naskah dibatalkan secara permanen oleh pengusul';
                } elseif ($newStatus === 'WARNING') {
                    $auditNote = 'Peringatan dini masa berlaku H-90 terpicu otomatis oleh sistem';
                } elseif ($newStatus === 'EXPIRED') {
                    $auditNote = 'Masa berlaku naskah telah berakhir secara alami';
                } else {
                    $auditNote = 'Transisi status dieksekusi oleh pejabat berwenang';
                }
            }

            // Catat ke tabel audit_trails permanen
            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => $actorName,
                'role' => $actorRole,
                'event' => $event,
                'from_status' => $currentStatus,
                'to_status' => $newStatus,
                'notes' => $auditNote,
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);

            return $document;
        });
    }

    /**
     * Safe Exit: Batalkan proses Adendum/Reaktivasi dan pulihkan naskah ke status semula dari snapshot.
     *
     * @throws IllegalTransitionException
     */
    public function cancelAddendum(Document $document, string $actorRole, string $actorName, ?string $reason = null): Document
    {
        if (!$document->hasActiveSnapshot()) {
            throw new IllegalTransitionException(
                "Dokumen {$document->doc_id} tidak memiliki snapshot siklus Adendum yang dapat dipulihkan."
            );
        }

        $allowedRoles = ['ADMIN', 'MASTER'];
        if (!in_array($actorRole, $allowedRoles, true)) {
            $actorLabel = self::getRoleLabel($actorRole);
            throw new IllegalTransitionException(
                "Akses dibatasi: Akun dengan peran {$actorLabel} tidak memiliki izin untuk membatalkan siklus Adendum."
            );
        }

        return DB::transaction(function () use ($document, $actorRole, $actorName, $reason) {
            $snap = $document->active_snapshot;
            $fromStatus = $document->status;
            $restoredStatus = $snap['previous_status'];

            $document->status = $restoredStatus;
            $document->doc_number = $snap['old_doc_number'] ?? $document->doc_number;
            $document->partner_doc_number = $snap['old_partner_doc_number'] ?? $document->partner_doc_number;
            $document->validity = $snap['old_validity'] ?? $document->validity;
            $document->start_date = $snap['old_start_date'] ?? null;
            $document->end_date = $snap['old_end_date'] ?? null;
            $document->date_approved = $snap['old_date_approved'] ?? null;
            $document->date_signed = $snap['old_date_signed'] ?? null;
            $document->signed_file = $snap['old_signed_file'] ?? null;
            $document->draft_file = $snap['old_draft_file'] ?? $document->draft_file;
            $document->docx_path = $snap['old_docx_path'] ?? $document->docx_path;
            $document->active_snapshot = null;
            $document->save();

            $auditNote = trim((string) $reason) !== ''
                ? trim((string) $reason)
                : 'Siklus Adendum dibatalkan; dokumen dipulihkan ke status ' . self::getStatusLabel($restoredStatus) . ' sesuai kontrak sebelumnya.';

            AuditTrail::create([
                'document_id' => $document->id,
                'actor' => $actorName,
                'role' => $actorRole,
                'event' => 'CANCEL_ADDENDUM',
                'from_status' => $fromStatus,
                'to_status' => $restoredStatus,
                'notes' => $auditNote,
                'timestamp_wita' => now()->format('Y-m-d H:i:s') . ' WITA',
            ]);

            return $document;
        });
    }

    /**
     * Format masa berlaku yang akurat dari rentang tanggal mulai dan berakhir (mis. "3 Tahun", "6 Bulan").
     */
    public static function formatValidityFromDates(string $startDate, string $endDate): ?string
    {
        try {
            $start = Carbon::parse($startDate)->startOfDay();
            $end = Carbon::parse($endDate)->startOfDay();
            if ($end->lt($start)) {
                return null;
            }
            $diff = $start->diff($end);
            if ($diff->y >= 1 && $diff->m === 0 && $diff->d === 0) {
                return $diff->y . ' Tahun';
            }
            if ($diff->y >= 1 && $diff->m > 0) {
                return $diff->y . ' Tahun ' . $diff->m . ' Bulan';
            }
            if ($diff->y >= 1) {
                return $diff->y . ' Tahun';
            }
            $totalMonths = ($diff->y * 12) + $diff->m;
            if ($totalMonths >= 1) {
                return $totalMonths . ' Bulan';
            }
            $days = max(1, (int) $start->diffInDays($end));
            return $days . ' Hari';
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Hitung tanggal berakhir dengan aman tanpa keliru mem-parse angka tahun kalender (mis. 2029).
     */
    public static function calculateEndDateFromValidity(string $startDate, ?string $validityText, ?int $explicitYears = null): ?string
    {
        try {
            $start = Carbon::parse($startDate);
            if ($explicitYears !== null && $explicitYears > 0 && $explicitYears < 100) {
                return $start->copy()->addYears($explicitYears)->format('Y-m-d');
            }
            $txt = (string) $validityText;
            if (preg_match('/(\d+)\s*tahun/i', $txt, $ym) && (int) $ym[1] > 0 && (int) $ym[1] < 100) {
                return $start->copy()->addYears((int) $ym[1])->format('Y-m-d');
            }
            if (preg_match('/(\d+)\s*bulan/i', $txt, $bm) && (int) $bm[1] > 0 && (int) $bm[1] < 1200) {
                return $start->copy()->addMonths((int) $bm[1])->format('Y-m-d');
            }
            if (preg_match('/^\s*(\d{1,2})\s*$/', $txt, $dm) && (int) $dm[1] > 0) {
                return $start->copy()->addYears((int) $dm[1])->format('Y-m-d');
            }
            return $start->copy()->addYears(1)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Ekstrak jumlah hari ambang batas peringatan (mis. "H-90 Hari (3 Bulan)" -> 90).
     */
    public static function parseWarningThresholdDays(?string $threshold): int
    {
        $raw = (string) $threshold;
        if (preg_match('/H-\s*(\d+)/i', $raw, $m)) {
            $days = (int) $m[1];
        } elseif (preg_match('/(\d+)\s*Bulan/i', $raw, $m)) {
            $days = ((int) $m[1]) * 30;
        } elseif (preg_match('/(\d+)/', $raw, $m)) {
            $days = (int) $m[1];
        } else {
            $days = 90;
        }

        return max(1, min($days, 365));
    }

    /**
     * Sinkronisasi otomatis status WARNING (saat menyentuh ambang H-N) dan EXPIRED (melewati end_date).
     */
    public function syncExpirationStatuses(?Carbon $asOfDate = null): array
    {
        $today = ($asOfDate ?: now())->copy()->startOfDay();
        $summary = [
            'checked' => 0,
            'to_warning' => 0,
            'to_expired' => 0,
            'warned_docs' => [],
            'expired_docs' => [],
        ];

        $candidates = Document::whereIn('status', ['ACTIVE', 'WARNING'])
            ->whereNotNull('end_date')
            ->get();

        $summary['checked'] = $candidates->count();

        foreach ($candidates as $doc) {
            $endDate = $doc->end_date->copy()->startOfDay();
            $thresholdDays = self::parseWarningThresholdDays($doc->warning_threshold);
            $warningTriggerDate = $endDate->copy()->subDays($thresholdDays);

            if ($today->gt($endDate)) {
                if ($doc->status === 'ACTIVE') {
                    $this->transition(
                        $doc,
                        'TRIGGER_WARNING',
                        'SYSTEM',
                        'Penjadwal Otomatis Sistem',
                        "Ambang peringatan H-{$thresholdDays} terlewati saat sinkronisasi masa berlaku (berakhir {$endDate->format('d M Y')})."
                    );
                }

                $this->transition(
                    $doc,
                    'EXPIRE',
                    'SYSTEM',
                    'Penjadwal Otomatis Sistem',
                    "Masa berlaku dokumen berakhir pada {$endDate->format('d M Y')} dan diperbarui otomatis menjadi Kedaluwarsa."
                );

                $this->createExpiryNotification(
                    $doc,
                    'Masa Berlaku Berakhir',
                    "Dokumen {$doc->doc_type} ({$doc->doc_id}) dengan {$doc->partner_name} telah melewati masa berlaku ({$endDate->format('d M Y')}).",
                    'danger',
                    'bi-clock-history'
                );

                $summary['to_expired']++;
                $summary['expired_docs'][] = $doc->doc_id;
            } elseif ($doc->status === 'ACTIVE' && $today->gte($warningTriggerDate)) {
                $this->transition(
                    $doc,
                    'TRIGGER_WARNING',
                    'SYSTEM',
                    'Penjadwal Otomatis Sistem',
                    "Peringatan dini H-{$thresholdDays} terpicu otomatis (berakhir pada {$endDate->format('d M Y')})."
                );

                $this->createExpiryNotification(
                    $doc,
                    'Peringatan Masa Berlaku',
                    "Dokumen {$doc->doc_type} ({$doc->doc_id}) dengan {$doc->partner_name} memasuki masa peringatan H-{$thresholdDays} (berakhir {$endDate->format('d M Y')}).",
                    'warning',
                    'bi-exclamation-triangle-fill'
                );

                $summary['to_warning']++;
                $summary['warned_docs'][] = $doc->doc_id;
            }
        }

        return $summary;
    }

    /**
     * Buat notifikasi sistem tanpa duplikasi untuk status peringatan/kedaluwarsa yang sama.
     */
    protected function createExpiryNotification(Document $doc, string $title, string $message, string $type, string $icon): void
    {
        $existsUnread = AppNotification::where('doc_id', $doc->doc_id)
            ->where('title', $title)
            ->where('is_read', false)
            ->exists();

        if ($existsUnread) {
            return;
        }

        AppNotification::create([
            'document_id' => $doc->id,
            'doc_id' => $doc->doc_id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'icon' => $icon,
            'link' => route('simkerma.index', ['menu' => 3, 'view' => 'detail', 'doc' => $doc->doc_id]),
            'target_role' => 'ALL',
            'is_read' => false,
        ]);
    }
}
