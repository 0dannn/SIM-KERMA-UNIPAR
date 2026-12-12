<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampusUnit extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public const UNIT_LEVELS = [
        'Universitas / Biro',
        'Fakultas',
        'Program Studi',
        'Lembaga / Unit',
    ];

    /**
     * Memastikan daftar unit standar UNIPAR serta unit eksisting di dokumen selalu tersedia.
     */
    public static function ensureDefaultsPopulated(): void
    {
        if (self::count() > 0) {
            return;
        }

        $defaults = [
            ['code' => 'BKUI', 'name' => 'Biro Kerja Sama & Urusan Internasional (BKUI)', 'level' => 'Universitas / Biro'],
            ['code' => 'LPPM', 'name' => 'Lembaga Penelitian dan Pengabdian kepada Masyarakat (LPPM)', 'level' => 'Lembaga / Unit'],
            ['code' => 'FIK', 'name' => 'Fakultas Ilmu Komputer', 'level' => 'Fakultas'],
            ['code' => 'FEB', 'name' => 'Fakultas Ekonomi dan Bisnis', 'level' => 'Fakultas'],
            ['code' => 'TIF', 'name' => 'Program Studi Teknik Informatika', 'level' => 'Program Studi'],
            ['code' => 'SI', 'name' => 'Program Studi Sistem Informasi', 'level' => 'Program Studi'],
            ['code' => 'SK', 'name' => 'Program Studi Sistem Komputer', 'level' => 'Program Studi'],
            ['code' => 'BD', 'name' => 'Program Studi Bisnis Digital', 'level' => 'Program Studi'],
            ['code' => 'KWU', 'name' => 'Program Studi Kewirausahaan', 'level' => 'Program Studi'],
            ['code' => 'HB', 'name' => 'Program Studi Hukum Bisnis', 'level' => 'Program Studi'],
            ['code' => 'MI', 'name' => 'Program Studi Manajemen Informatika', 'level' => 'Program Studi'],
        ];

        foreach ($defaults as $row) {
            self::firstOrCreate(['name' => $row['name']], $row + ['is_active' => true]);
        }

        // Serap unit yang sudah terlanjur dipakai pada dokumen eksisting
        $docUnits = Document::query()->pluck('unit')->filter(fn($u) => trim((string) $u) !== '' && $u !== '-')->unique();
        foreach ($docUnits as $unitName) {
            $level = match (true) {
                stripos($unitName, 'fakultas') !== false => 'Fakultas',
                stripos($unitName, 'biro') !== false || stripos($unitName, 'rektorat') !== false => 'Universitas / Biro',
                stripos($unitName, 'lembaga') !== false => 'Lembaga / Unit',
                default => 'Program Studi',
            };
            self::firstOrCreate(['name' => trim($unitName)], [
                'level' => $level,
                'is_active' => true,
            ]);
        }
    }
}
