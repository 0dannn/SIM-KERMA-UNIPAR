<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentEvaluation extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'score_realization' => 'integer',
        'score_benefit' => 'integer',
        'score_partner' => 'integer',
        'average_score' => 'float',
        'partner_satisfaction_score' => 'integer',
    ];

    public const LIKERT_LABELS = [
        1 => 'Sangat Kurang',
        2 => 'Kurang',
        3 => 'Cukup',
        4 => 'Baik',
        5 => 'Sangat Baik',
    ];

    public const RECOMMENDATIONS = [
        'Perpanjangan (Inisiasi Adendum)',
        'Revisi Klausul / Turunkan MoA-IA',
        'Pembinaan & Konfirmasi Komitmen Mitra',
        'Penghentian (Terminasi Kerja Sama)',
    ];

    public const EVALUATOR_ROLES = ['MASTER', 'ADMIN', 'LEADER', 'LEGAL'];

    /**
     * Daftar pilihan periode evaluasi kerja sama (dapat dipilih di form Monev).
     */
    public static function evaluationPeriodOptions(): array
    {
        $yr = (int) date('Y');
        $prevYr = $yr - 1;
        $prev2Yr = $yr - 2;
        $nextYr = $yr + 1;

        return [
            "Evaluasi Akhir Masa Berlaku ({$yr})",
            "Semester Ganjil {$yr}/{$nextYr}",
            "Semester Genap {$prevYr}/{$yr}",
            "Evaluasi Tahunan {$yr}",
            "Evaluasi Tahunan {$prevYr}",
            "Evaluasi Tahunan {$prev2Yr}",
            "Evaluasi Berkala / Insidental",
        ];
    }

    /**
     * Cek apakah dokumen bukti Monev / kuesioner mitra benar-benar tersedia di disk.
     */
    public function hasValidEvidenceFile(): bool
    {
        $path = trim((string) $this->evidence_file);
        if ($path === '') {
            return false;
        }
        $fullPath = public_path($path);
        return file_exists($fullPath) && is_file($fullPath);
    }

    /**
     * Metadata badge tingkat kepuasan mitra (opsional).
     */
    public function getPartnerSatisfactionMetaAttribute(): array
    {
        if (empty($this->partner_satisfaction_score)) {
            return [
                'label' => 'Belum Ada Survei Mitra',
                'badge_class' => 'bg-light text-muted border',
            ];
        }
        $s = (int) $this->partner_satisfaction_score;
        return match (true) {
            $s >= 5 => ['label' => "{$s}/5 Sangat Puas", 'badge_class' => 'bg-success-subtle text-success border border-success-subtle'],
            $s === 4 => ['label' => "{$s}/5 Puas", 'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle'],
            $s === 3 => ['label' => "{$s}/5 Cukup Puas", 'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            default => ['label' => "{$s}/5 Kurang Puas", 'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle'],
        };
    }

    /**
     * Dokumen kerja sama yang dievaluasi.
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Konversi skor rata-rata Likert (1.00-5.00) ke predikat mutu & kelas badge WCAG AA.
     */
    public static function resolveGradeMeta(float $avg): array
    {
        if ($avg >= 4.20) {
            return [
                'label' => 'Sangat Baik',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
            ];
        }
        if ($avg >= 3.40) {
            return [
                'label' => 'Baik',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
            ];
        }
        if ($avg >= 2.60) {
            return [
                'label' => 'Cukup',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            ];
        }
        if ($avg >= 1.80) {
            return [
                'label' => 'Kurang',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
            ];
        }
        return [
            'label' => 'Sangat Kurang',
            'badge_class' => 'bg-dark text-white',
        ];
    }

    /**
     * Kelas badge berdasarkan predikat atau average_score.
     */
    public function getGradeBadgeClassAttribute(): string
    {
        return self::resolveGradeMeta((float) $this->average_score)['badge_class'];
    }

    /**
     * Metadata tampilan & aksi tindak lanjut berdasarkan rekomendasi akhir.
     */
    public function getRecommendationMetaAttribute(): array
    {
        $rec = (string) $this->recommendation;
        if (str_contains($rec, 'Perpanjangan')) {
            return [
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'bi-arrow-repeat',
                'action' => 'renew',
            ];
        }
        if (str_contains($rec, 'Revisi') || str_contains($rec, 'MoA')) {
            return [
                'badge_class' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                'icon' => 'bi-diagram-3',
                'action' => 'detail',
            ];
        }
        if (str_contains($rec, 'Pembinaan') || str_contains($rec, 'Komitmen')) {
            return [
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon' => 'bi-calendar-plus',
                'action' => 'activity',
            ];
        }
        return [
            'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
            'icon' => 'bi-x-octagon',
            'action' => 'terminate',
        ];
    }
}
