<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Activity extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    /**
     * Taksonomi bentuk kegiatan kerja sama selaras IKU 6 (Kepmendikbudristek 210/M/2023).
     */
    public const IKU6_CATEGORIES = [
        'Magang Mahasiswa / MBKM',
        'Praktisi Mengajar / Dosen Tamu',
        'Pengembangan Kurikulum Bersama',
        'Pembelajaran Berbasis Proyek (PBL)',
        'Riset / Penelitian Kolaboratif',
        'Pengabdian kepada Masyarakat (PkM)',
        'Penempatan Kerja Lulusan',
        'Pelatihan & Sertifikasi Kompetensi',
        'Kegiatan Tridharma Lainnya',
    ];

    /**
     * Relasi ke Dokumen Kerja Sama Rujukan (Many-to-One)
     */
    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Daftar multi-bukti pelaksanaan kegiatan (Laporan, Foto, Sertifikat, Publikasi).
     */
    public function evidences(): HasMany
    {
        return $this->hasMany(ActivityEvidence::class)->orderByDesc('id');
    }

    /**
     * Konsolidasi seluruh berkas bukti valid milik kegiatan ini (multi-bukti + kolom historis).
     */
    public function allEvidencesList(): array
    {
        $items = [];
        $seenPaths = [];

        $evList = $this->relationLoaded('evidences') ? $this->evidences : $this->evidences()->get();
        foreach ($evList as $ev) {
            $path = trim((string) $ev->file_path);
            if ($path === '' || $path === 'laporan_kegiatan.pdf') {
                continue;
            }
            $full = public_path($path);
            if (!file_exists($full) || !is_file($full)) {
                continue;
            }
            $seenPaths[] = $path;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $items[] = [
                'id' => $ev->id,
                'category' => $ev->category ?: 'LAINNYA',
                'category_label' => $ev->category_label,
                'name' => $ev->original_name ?: ($ev->title ?: basename($path)),
                'path' => $path,
                'url' => asset($path),
                'ext' => $ext,
                'is_image' => $ev->isImage(),
                'size_label' => $ev->formattedSize(),
                'uploaded_by' => $ev->uploaded_by ?: '-',
                'uploaded_at' => $ev->created_at ? $ev->created_at->format('d M Y H:i') : '-',
                'legacy_field' => null,
            ];
        }

        $appendLegacy = function (?string $rawPath, string $category, string $legacyField) use (&$items, &$seenPaths) {
            $path = trim((string) $rawPath);
            if ($path === '' || $path === 'laporan_kegiatan.pdf' || in_array($path, $seenPaths, true)) {
                return;
            }
            $full = public_path($path);
            if (!file_exists($full) || !is_file($full)) {
                return;
            }
            $seenPaths[] = $path;
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            $bytes = @filesize($full) ?: 0;
            $sizeLabel = $bytes > 0
                ? ($bytes >= 1048576 ? number_format($bytes / 1048576, 2) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB')
                : '-';

            $items[] = [
                'id' => null,
                'category' => $category,
                'category_label' => ActivityEvidence::CATEGORIES[$category] ?? $category,
                'name' => basename($path),
                'path' => $path,
                'url' => asset($path),
                'ext' => $ext,
                'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
                'size_label' => $sizeLabel,
                'uploaded_by' => 'Arsip Sistem',
                'uploaded_at' => $this->created_at ? $this->created_at->format('d M Y') : '-',
                'legacy_field' => $legacyField,
            ];
        };

        $appendLegacy($this->evidence_file, 'LAPORAN', 'evidence_file');
        $appendLegacy($this->evidence_photos, 'FOTO', 'evidence_photos');

        return $items;
    }

    /**
     * Periksa keberadaan fisik berkas laporan agar link 404 / file dummy tidak ditampilkan.
     */
    public function hasValidEvidenceFile(): bool
    {
        $path = trim((string) $this->evidence_file);
        if ($path !== '' && $path !== 'laporan_kegiatan.pdf') {
            $fullPath = public_path($path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                return true;
            }
        }
        $evList = $this->relationLoaded('evidences') ? $this->evidences : $this->evidences()->get();
        return $evList->contains(fn($e) => in_array($e->category, ['LAPORAN', 'PUBLIKASI', 'SERTIFIKAT'], true) && file_exists(public_path((string) $e->file_path)));
    }

    /**
     * Periksa keberadaan fisik berkas dokumentasi / foto / sertifikat.
     */
    public function hasValidPhotoFile(): bool
    {
        $path = trim((string) $this->evidence_photos);
        if ($path !== '') {
            $fullPath = public_path($path);
            if (file_exists($fullPath) && is_file($fullPath)) {
                return true;
            }
        }
        $evList = $this->relationLoaded('evidences') ? $this->evidences : $this->evidences()->get();
        return $evList->contains(fn($e) => in_array($e->category, ['FOTO', 'LAINNYA'], true) && file_exists(public_path((string) $e->file_path)));
    }

    /**
     * Metadata badge status pelaksanaan dengan kontras tinggi (WCAG AA).
     */
    public function getStatusMetaAttribute(): array
    {
        return match ($this->execution_status) {
            'SEDANG_BERJALAN' => [
                'label' => 'Berjalan',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'icon' => 'bi-play-circle-fill',
            ],
            'SELESAI' => [
                'label' => 'Selesai',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon' => 'bi-check-circle-fill',
            ],
            'BELUM_DIMULAI' => [
                'label' => 'Belum Dimulai',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                'icon' => 'bi-clock-fill',
            ],
            'TERTUNDA', 'TERKENDALA' => [
                'label' => 'Tertunda',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'icon' => 'bi-pause-circle-fill',
            ],
            default => [
                'label' => (string) ($this->execution_status ?: '-'),
                'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                'icon' => 'bi-circle',
            ],
        };
    }

    /**
     * Apakah jadwal kegiatan melewati batas selesai namun statusnya belum SELESAI.
     */
    public function isOverdue(): bool
    {
        if ($this->execution_status === 'SELESAI' || empty($this->schedule_end)) {
            return false;
        }
        try {
            return Carbon::parse($this->schedule_end)->endOfDay()->lt(now());
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Format tanggal jadwal untuk tampilan rapi (mendukung YYYY-MM-DD maupun teks lama).
     */
    public static function formatScheduleDate(?string $raw): string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '-';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            try {
                return Carbon::parse($val)->translatedFormat('d M Y');
            } catch (\Throwable $e) {
                return $val;
            }
        }
        return $val;
    }

    /**
     * Konversi nilai jadwal ke format YYYY-MM-DD untuk prefill input[type=date].
     */
    public static function toDateInputValue(?string $raw): string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return '';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            return $val;
        }
        try {
            return Carbon::parse($val)->format('Y-m-d');
        } catch (\Throwable $e) {
            return '';
        }
    }
}
