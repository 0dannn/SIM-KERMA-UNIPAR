<?php

namespace App\Services;

use App\Exceptions\IllegalTransitionException;
use App\Models\Document;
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
                'roles' => ['UNIT', 'ADMIN', 'MASTER'],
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
                'roles' => ['LEADER', 'LEGAL', 'ADMIN', 'MASTER'],
                'label' => 'Setujui & Verifikasi Kelayakan Draf (Persetujuan Pimpinan / Legal)',
                'icon' => 'bi-patch-check-fill',
                'btn' => 'btn-info text-white'
            ],
            'RETURN_TO_DRAFT' => [
                'to' => 'DRAFT',
                'roles' => ['LEADER', 'LEGAL', 'ADMIN', 'MASTER'],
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
                'roles' => ['LEADER', 'LEGAL', 'ADMIN', 'MASTER'],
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
                'roles' => ['UNIT', 'LEADER', 'LEGAL', 'ADMIN', 'MASTER'],
                'label' => 'Inisiasi Draf Adendum / Perpanjangan (Kembali ke Draf)',
                'icon' => 'bi-arrow-repeat',
                'btn' => 'btn-primary'
            ]
        ],
        'WARNING' => [
            'RENEW' => [
                'to' => 'DRAFT',
                'roles' => ['UNIT', 'LEADER', 'LEGAL', 'ADMIN', 'MASTER'],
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
                'roles' => ['UNIT', 'LEADER', 'LEGAL', 'ADMIN', 'MASTER'],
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
            'EXPIRE' => 'Tandai Kedaluwarsa',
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
                // Pastikan dokumen memiliki referensi berkas draf naskah resmi
                if (empty($document->draft_file) && empty($document->docx_path)) {
                    $document->draft_file = 'draft_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '.pdf';
                }
            }

            // Jika masuk status ACTIVE: validasi kelengkapan data pengesahan (Nomor Naskah Mitra, Tanggal Mulai, Masa Berlaku)
            if ($newStatus === 'ACTIVE') {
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
                if (empty($finalValidity)) {
                    throw new IllegalTransitionException(
                        "Dokumen belum dapat diaktifkan: Masa Berlaku dokumen wajib ditetapkan sebelum pengesahan."
                    );
                }

                $document->partner_doc_number = $finalPartnerDocNum;
                $document->start_date = $finalStartDate;
                $document->validity = $finalValidity;
                if (!empty($additionalData['end_date'])) {
                    $document->end_date = $additionalData['end_date'];
                } elseif (empty($document->end_date)) {
                    try {
                        preg_match('/(\d+)/', (string)$finalValidity, $vm);
                        $vYears = isset($vm[1]) ? (int)$vm[1] : 1;
                        $document->end_date = \Carbon\Carbon::parse($finalStartDate)->addYears($vYears)->format('Y-m-d');
                    } catch (\Throwable $e) {}
                }

                if (empty($document->date_approved)) {
                    $document->date_approved = now()->toDateString();
                }
                if (empty($document->date_signed) || !empty($additionalData['date_signed'])) {
                    $document->date_signed = $additionalData['date_signed'] ?? now()->toDateString();
                }
                if (empty($document->signed_file)) {
                    $document->signed_file = 'uploads/documents/signed_scan_' . strtolower(str_replace([' ', '/', '-'], '_', $document->doc_id)) . '.pdf';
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
