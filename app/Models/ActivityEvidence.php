<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityEvidence extends Model
{
    use HasFactory;

    protected $table = 'activity_evidences';

    protected $guarded = ['id'];

    /**
     * Kategori resmi bukti kegiatan (selaras spesifikasi Menu 5).
     */
    public const CATEGORIES = [
        'LAPORAN' => 'Laporan',
        'FOTO' => 'Foto Dokumentasi',
        'SERTIFIKAT' => 'Sertifikat',
        'PUBLIKASI' => 'Publikasi / Berita',
        'LAINNYA' => 'Bukti Lainnya',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function isImage(): bool
    {
        $ext = strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
    }

    public function formattedSize(): string
    {
        $bytes = (int) ($this->file_size ?? 0);
        if ($bytes <= 0) {
            return '-';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        return max(1, (int) round($bytes / 1024)) . ' KB';
    }
}
