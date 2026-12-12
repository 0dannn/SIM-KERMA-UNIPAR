<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $guarded = ['id'];

    /**
     * Daftar konfigurasi baku sistem internal SIM-KERMA UNIPAR.
     */
    public static function defaults(): array
    {
        return [
            'institution_name' => [
                'value' => 'Universitas Parna Raya (UNIPAR)',
                'label' => 'Nama Resmi Institusi',
                'group' => 'identitas',
            ],
            'bureau_name' => [
                'value' => 'Biro Kerja Sama & Urusan Internasional (BKUI)',
                'label' => 'Nama Biro / Pengelola Kerja Sama',
                'group' => 'identitas',
            ],
            'bureau_email' => [
                'value' => 'kerjasama@unipar.ac.id',
                'label' => 'Email Resmi Kemitraan Internal',
                'group' => 'identitas',
            ],
            'doc_number_prefix' => [
                'value' => 'UNIPAR',
                'label' => 'Kode Awalan Identitas Naskah',
                'group' => 'tata_kelola',
            ],
            'warning_days_threshold' => [
                'value' => '90',
                'label' => 'Ambang Peringatan Masa Berlaku (Hari / H-N)',
                'group' => 'tata_kelola',
            ],
            'default_print_signatory' => [
                'value' => 'BOTH',
                'label' => 'Pejabat Pengesah Default Cetak PDF (Menu 07)',
                'group' => 'pelaporan',
            ],
        ];
    }

    public static function getAllKeyed(): array
    {
        $base = [];
        foreach (self::defaults() as $k => $meta) {
            $base[$k] = $meta['value'];
        }
        try {
            $rows = self::query()->pluck('value', 'key')->all();
            foreach ($rows as $k => $v) {
                $base[$k] = $v;
            }
        } catch (\Throwable $e) {
            // Tabel belum dimigrasi: kembalikan default aman
        }
        return $base;
    }

    public static function getValue(string $key, ?string $fallback = null): ?string
    {
        $all = self::getAllKeyed();
        return $all[$key] ?? $fallback;
    }

    public static function setValue(string $key, ?string $value): void
    {
        $def = self::defaults()[$key] ?? null;
        self::updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'label' => $def['label'] ?? $key,
                'group' => $def['group'] ?? 'general',
            ]
        );
    }
}
