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
