<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'date_approved' => 'date',
        'date_signed' => 'date',
        'start_date' => 'date',
        'end_date' => 'date',
        'active_snapshot' => 'array',
        'addendum_count' => 'integer',
    ];

    /**
     * Relasi ke Audit Trail (One-to-Many)
     */
    public function auditTrails(): HasMany
    {
        return $this->hasMany(AuditTrail::class)->orderBy('id', 'desc');
    }

    /**
     * Relasi ke Pelaksanaan Kegiatan Kemitraan (One-to-Many)
     */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->orderBy('id', 'desc');
    }

    /**
     * Relasi ke Lampiran Multi-Berkas (Proposal, Rencana Kegiatan, Dokumen Pendukung, Laporan)
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(DocumentAttachment::class)->orderBy('id', 'desc');
    }

    /**
     * Relasi ke Riwayat Evaluasi Kemitraan (Menu 6 - One-to-Many)
     */
    public function evaluations(): HasMany
    {
        return $this->hasMany(DocumentEvaluation::class)->orderBy('id', 'desc');
    }

    /**
     * Evaluasi terbaru dokumen untuk tampilan ringkas.
     */
    public function latestEvaluation(): HasOne
    {
        return $this->hasOne(DocumentEvaluation::class)->latestOfMany();
    }

    /**
     * Relasi ke Master Data Mitra (BelongsTo)
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_name', 'name');
    }

    /**
     * Relasi ke Pengguna Pengusul (Creator)
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relasi ke Dokumen Turunan (Child Documents / Hierarki IKU 6)
     * Mencakup child yang menginduk via doc_number ATAU doc_id
     */
    public function children()
    {
        return $this->hasMany(Document::class, 'parent_mou', 'doc_number')
            ->orWhere(function ($query) {
                $query->where('parent_mou', $this->doc_id)
                      ->where('id', '!=', $this->id);
            });
    }

    /**
     * Apakah dokumen memiliki snapshot prapembaruan (sedang dalam siklus RENEW/Adendum).
     */
    public function hasActiveSnapshot(): bool
    {
        return in_array($this->status, ['DRAFT', 'REVIEW', 'VERIFIED'], true)
            && is_array($this->active_snapshot)
            && !empty($this->active_snapshot['previous_status']);
    }

    /**
     * Apakah dokumen sedang berada dalam siklus Adendum dari status ACTIVE/WARNING.
     */
    public function isInAddendumCycle(): bool
    {
        return $this->hasActiveSnapshot()
            && in_array($this->active_snapshot['previous_status'] ?? '', ['ACTIVE', 'WARNING'], true);
    }

    /**
     * Apakah kontrak induk masih memiliki payung hukum aktif selama siklus adendum berlangsung.
     */
    public function hasActiveParentCoverage(): bool
    {
        if (in_array($this->status, ['ACTIVE', 'WARNING'], true)) {
            return true;
        }
        if (!$this->isInAddendumCycle()) {
            return false;
        }
        $oldEnd = $this->active_snapshot['old_end_date'] ?? null;
        if (empty($oldEnd)) {
            return true;
        }
        try {
            return \Carbon\Carbon::parse($oldEnd)->endOfDay()->gte(now());
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * Label ringkas siklus Adendum untuk badge UI lintas halaman.
     */
    public function getAddendumBadgeLabelAttribute(): ?string
    {
        $count = (int) ($this->addendum_count ?? 0);
        if ($this->isInAddendumCycle()) {
            return 'Adendum ke-' . ($count + 1);
        }
        if ($count > 0) {
            return 'Adendum ' . $count . 'x';
        }
        return null;
    }

    /**
     * Metadata badge visual pembeda tingkat dokumen (MoU, MoA/PKS, IA).
     */
    public function getDocTypeBadgeMetaAttribute(): array
    {
        $docTypeUpper = strtoupper((string) $this->doc_type);

        return match (true) {
            str_contains($docTypeUpper, 'MOU') => [
                'class' => 'badge-doc-mou',
                'icon' => 'bi-award-fill',
                'tooltip' => 'MoU — Nota Kesepahaman (Payung Institusi)',
            ],
            str_contains($docTypeUpper, 'MOA') || str_contains($docTypeUpper, 'PKS') => [
                'class' => 'badge-doc-moa',
                'icon' => 'bi-file-earmark-ruled',
                'tooltip' => 'MoA / PKS — Perjanjian Kerja Sama (Turunan Unit/Fakultas)',
            ],
            str_contains($docTypeUpper, 'IA') => [
                'class' => 'badge-doc-ia',
                'icon' => 'bi-lightning-charge-fill',
                'tooltip' => 'IA — Implementation Arrangement (Pelaksanaan Kegiatan)',
            ],
            default => [
                'class' => 'bg-light text-dark border',
                'icon' => 'bi-file-earmark-text',
                'tooltip' => (string) $this->doc_type,
            ],
        };
    }

    /**
     * Normalisasi nama unit agar pencocokan unit akun vs dokumen (mis. "Program Studi S1 Teknik Informatika" vs "Program Studi Teknik Informatika") tetap akurat.
     */
    public static function normalizeUnitName(?string $unit): string
    {
        $text = strtolower(trim((string) $unit));
        if ($text === '') {
            return '';
        }
        $text = preg_replace('/\b(s1|s2|s3|d3|d4|prodi)\b/i', ' ', $text);
        $text = preg_replace('/\s+/', ' ', (string) $text);
        return trim((string) $text);
    }

    /**
     * Cek apakah dokumen termasuk milik pengguna/unit pengusul tersebut.
     */
    public function belongsToUnitUser(?User $user): bool
    {
        if (!$user) {
            return true;
        }
        if ($this->created_by && (int) $this->created_by === (int) $user->id) {
            return true;
        }
        $uNorm = self::normalizeUnitName($user->unit);
        $docNorm = self::normalizeUnitName($this->unit);
        if ($uNorm !== '' && $docNorm !== '') {
            return $uNorm === $docNorm || str_contains($docNorm, $uNorm) || str_contains($uNorm, $docNorm);
        }
        return false;
    }

    /**
     * Apakah dokumen berstatus DRAFT hasil pengembalian/revisi (RETURN_TO_DRAFT).
     */
    public function isRevisionReturned(): bool
    {
        if ($this->status !== 'DRAFT') {
            return false;
        }
        $latest = $this->relationLoaded('auditTrails')
            ? $this->auditTrails->sortByDesc('id')->first()
            : $this->auditTrails()->latest('id')->first();
        return $latest && $latest->event === 'RETURN_TO_DRAFT';
    }

    /**
     * Filter daftar dokumen untuk sub-menu "Tindak Lanjut" sesuai peran aktif.
     */
    public static function filterFollowUpForRole(\Illuminate\Support\Collection $documents, string $role, ?User $user = null): \Illuminate\Support\Collection
    {
        $role = strtoupper(trim($role));

        if (in_array($role, ['MASTER', 'ADMIN'], true)) {
            $prio = ['DRAFT' => 1, 'REVIEW' => 2, 'LEGAL_REVIEW' => 2, 'VERIFIED' => 3, 'APPROVED' => 3, 'WARNING' => 4, 'WARNING_EXPIRY' => 4, 'EXPIRED' => 5];
            return $documents
                ->filter(fn($d) => isset($prio[$d->status]))
                ->sortBy(fn($d) => ($prio[$d->status] ?? 9) * 10 + ($d->status === 'DRAFT' && $d->isRevisionReturned() ? 0 : 1))
                ->values();
        }

        if ($role === 'UNIT') {
            $prio = ['DRAFT' => 1, 'WARNING' => 2, 'WARNING_EXPIRY' => 2, 'EXPIRED' => 3, 'CANCELLED' => 4];
            return $documents
                ->filter(fn($d) => isset($prio[$d->status]) && $d->belongsToUnitUser($user))
                ->sortBy(fn($d) => ($prio[$d->status] ?? 9) * 10 + ($d->status === 'DRAFT' && $d->isRevisionReturned() ? 0 : 1))
                ->values();
        }

        if ($role === 'LEGAL') {
            return $documents
                ->filter(fn($d) => in_array($d->status, ['REVIEW', 'LEGAL_REVIEW'], true))
                ->values();
        }

        if ($role === 'LEADER') {
            $prio = ['VERIFIED' => 1, 'APPROVED' => 1, 'REVIEW' => 2, 'LEGAL_REVIEW' => 2];
            return $documents
                ->filter(fn($d) => isset($prio[$d->status]))
                ->sortBy(fn($d) => $prio[$d->status] ?? 9)
                ->values();
        }

        return collect();
    }

    /**
     * Filter daftar dokumen untuk sub-menu "Kerja Sama" (seluruh usulan lintas role yang sudah diajukan & berstatus aktif).
     */
    public static function filterCooperationAllSubmitted(\Illuminate\Support\Collection $documents): \Illuminate\Support\Collection
    {
        return $documents
            ->filter(fn($d) => $d->status !== 'DRAFT' || $d->isInAddendumCycle())
            ->values();
    }
}
