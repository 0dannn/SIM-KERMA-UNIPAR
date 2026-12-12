<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentTemplate extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'download_count' => 'integer',
        'is_active' => 'boolean',
    ];

    public const TEMPLATE_TYPES = ['MoU', 'MoA / PKS', 'IA', 'Adendum', 'Panduan'];
    public const SCOPE_TIERS = ['Dalam Negeri', 'Internasional', 'Umum'];

    /**
     * Menyediakan daftar template resmi baku secara otomatis saat tabel masih kosong.
     */
    public static function ensureDefaultsPopulated(): void
    {
        if (self::count() > 0) {
            return;
        }

        $defaults = [
            [
                'title' => 'Template Baku Nota Kesepahaman (MoU) Dalam Negeri UNIPAR',
                'doc_type' => 'MoU',
                'scope_tier' => 'Dalam Negeri',
                'version' => 'v1.0 Resmi BKUI',
                'description' => 'Format standar payung kerja sama tingkat universitas dengan perguruan tinggi, instansi pemerintah, atau DUDI dalam negeri (Bahasa Indonesia).',
                'uploaded_by' => 'BKUI UNIPAR',
            ],
            [
                'title' => 'Standard Memorandum of Understanding (MoU) International Template',
                'doc_type' => 'MoU',
                'scope_tier' => 'Internasional',
                'version' => 'v1.0 EN-BKUI',
                'description' => 'Naskah standar berbahasa Inggris untuk kemitraan dengan universitas maupun lembaga luar negeri.',
                'uploaded_by' => 'BKUI UNIPAR',
            ],
            [
                'title' => 'Template Perjanjian Kerja Sama (MoA / PKS) Tingkat Fakultas & UPPS',
                'doc_type' => 'MoA / PKS',
                'scope_tier' => 'Dalam Negeri',
                'version' => 'v1.0 Resmi BKUI',
                'description' => 'Naskah turunan operasional dari MoU yang mengatur hak, kewajiban, ruang lingkup Tridharma, dan jangka waktu pelaksanaan fakultas.',
                'uploaded_by' => 'Tim Legal UNIPAR',
            ],
            [
                'title' => 'Template Implementation Arrangement (IA) Program Studi & Unit (IKU 6)',
                'doc_type' => 'IA',
                'scope_tier' => 'Dalam Negeri',
                'version' => 'v1.0 IKU-6',
                'description' => 'Dokumen teknis pelaksanaan kegiatan langsung (Magang MBKM, Praktisi Mengajar, Riset Bersama, PkM) sebagai bukti sahih borang akreditasi LKPS.',
                'uploaded_by' => 'BKUI UNIPAR',
            ],
            [
                'title' => 'Template Naskah Adendum / Perpanjangan Masa Berlaku Kerja Sama',
                'doc_type' => 'Adendum',
                'scope_tier' => 'Umum',
                'version' => 'v1.0 Adendum',
                'description' => 'Format resmi perubahan pasal atau perpanjangan jangka waktu kerja sama yang masih berjalan atau akan diperbarui melalui Menu 04.',
                'uploaded_by' => 'Tim Legal UNIPAR',
            ],
        ];

        foreach ($defaults as $row) {
            self::create($row + ['is_active' => true]);
        }
    }

    /**
     * Memeriksa keberadaan fisik file template kustom yang diunggah admin.
     */
    public function hasUploadedFile(): bool
    {
        $path = trim((string) $this->file_path);
        return $path !== '' && file_exists(public_path($path)) && is_file(public_path($path));
    }
}
