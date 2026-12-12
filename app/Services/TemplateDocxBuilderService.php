<?php

namespace App\Services;

use App\Models\DocumentTemplate;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Pembangun File Template Resmi Microsoft Word (.docx) untuk Menu 8.
 * Menghasilkan berkas OpenXML sah menggunakan ZipArchive tanpa ketergantungan library eksternal.
 */
class TemplateDocxBuilderService
{
    public function buildDocxBinary(DocumentTemplate $template, array $settings = []): string
    {
        $inst = $settings['institution_name'] ?? 'UNIVERSITAS PARNA RAYA (UNIPAR)';
        $bureau = $settings['bureau_name'] ?? 'Biro Kerja Sama & Urusan Internasional (BKUI)';
        $email = $settings['bureau_email'] ?? 'kerjasama@unipar.ac.id';

        $paragraphs = $this->resolveTemplateParagraphs($template, $inst, $bureau, $email);

        $bodyXml = '';
        foreach ($paragraphs as [$text, $bold, $sizeHalfPt, $align]) {
            $esc = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $pPr = $align ? '<w:pPr><w:jc w:val="' . $align . '"/><w:spacing w:after="120"/></w:pPr>' : '<w:pPr><w:spacing w:after="100"/></w:pPr>';
            $rPr = '<w:rPr>' . ($bold ? '<w:b/>' : '') . '<w:sz w:val="' . $sizeHalfPt . '"/></w:rPr>';
            $bodyXml .= '<w:p>' . $pPr . '<w:r>' . $rPr . '<w:t xml:space="preserve">' . $esc . '</w:t></w:r></w:p>';
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $bodyXml . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/></w:sectPr></w:body></w:document>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $tmpFile = tempnam(sys_get_temp_dir(), 'tpldocx_');
        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip DOCX sementara.');
        }
        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('word/document.xml', $documentXml);
        $zip->close();

        $binary = file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary ?: '';
    }

    private function resolveTemplateParagraphs(DocumentTemplate $tpl, string $inst, string $bureau, string $email): array
    {
        $isIntl = stripos((string) $tpl->scope_tier, 'internasional') !== false;
        if ($isIntl) {
            return [
                [strtoupper($inst), true, 28, 'center'],
                [$bureau . ' • Email: ' . $email, false, 20, 'center'],
                ['------------------------------------------------------------------------', false, 20, 'center'],
                ['MEMORANDUM OF UNDERSTANDING', true, 26, 'center'],
                ['BETWEEN', true, 22, 'center'],
                [strtoupper($inst) . ' AND [PARTNER INSTITUTION NAME]', true, 22, 'center'],
                ['Reference Number: [..../UNIPAR/MOU/2026] | Partner Ref: [................]', false, 20, 'center'],
                ['', false, 20, 'left'],
                ['This Memorandum of Understanding ("MoU") is made and entered into on [Date] by and between:', false, 22, 'both'],
                ['1. ' . $inst . ', represented by [Rector Name / Authorized Official], hereinafter referred to as the "FIRST PARTY".', false, 22, 'both'],
                ['2. [PARTNER INSTITUTION NAME], situated at [Partner Address], represented by [Partner Leader & Title], hereinafter referred to as the "SECOND PARTY".', false, 22, 'both'],
                ['ARTICLE 1 — PURPOSE AND SCOPE', true, 22, 'left'],
                ['The Parties agree to establish academic, research, student mobility, faculty exchange, and community service cooperation in accordance with applicable institutional regulations.', false, 22, 'both'],
                ['ARTICLE 2 — IMPLEMENTATION & DURATION', true, 22, 'left'],
                ['Specific collaborative activities shall be stipulated in separate Memorandum of Agreement (MoA) or Implementation Arrangements (IA). This MoU shall remain valid for [5 (five)] years from the date of signing.', false, 22, 'both'],
                ['', false, 22, 'left'],
                ['FIRST PARTY (' . $inst . ')              SECOND PARTY ([PARTNER NAME])', true, 22, 'center'],
                ['', false, 22, 'left'],
                ['( _____________________________ )              ( _____________________________ )', false, 22, 'center'],
                ['Rector / Authorized Representative              Head / Authorized Representative', false, 20, 'center'],
            ];
        }

        $docHead = match (true) {
            str_contains($tpl->doc_type, 'MoA') => 'PERJANJIAN KERJA SAMA (MEMORANDUM OF AGREEMENT)',
            str_contains($tpl->doc_type, 'IA') => 'RENCANA PELAKSANAAN KEGIATAN (IMPLEMENTATION ARRANGEMENT)',
            str_contains($tpl->doc_type, 'Adendum') => 'ADENDUM PERJANJIAN KERJA SAMA',
            default => 'NOTA KESEPAHAMAN (MEMORANDUM OF UNDERSTANDING)',
        };

        return [
            [strtoupper($inst), true, 28, 'center'],
            [$bureau . ' • Jl. Sam Ratulangi 1 No. 2-3 Manado • ' . $email, false, 18, 'center'],
            ['========================================================================', false, 18, 'center'],
            [$docHead, true, 26, 'center'],
            ['ANTARA ' . strtoupper($inst) . ' DENGAN [NAMA MITRA KERJA SAMA]', true, 22, 'center'],
            ['Nomor Pihak Kesatu: [..../UNIPAR/..../2026]   |   Nomor Pihak Kedua: [................]', false, 20, 'center'],
            ['', false, 20, 'left'],
            ['Pada hari ini [Hari], tanggal [Tanggal] bulan [Bulan] tahun [Tahun], bertempat di [Kota], kami yang bertanda tangan di bawah ini:', false, 22, 'both'],
            ['1. [Nama & Jabatan Pihak UNIPAR], dalam hal ini bertindak untuk dan atas nama ' . $inst . ', berkedudukan di Manado, selanjutnya disebut PIHAK KESATU.', false, 22, 'both'],
            ['2. [Nama & Jabatan Pimpinan Mitra], dalam hal ini bertindak untuk dan atas nama [Nama Lembaga Mitra], berkedudukan di [Alamat Mitra], selanjutnya disebut PIHAK KEDUA.', false, 22, 'both'],
            ['PASAL 1 — MAKSUD DAN TUJUAN', true, 22, 'left'],
            ['Kerja sama ini bertujuan menyinergikan sumber daya kelembagaan dalam pelaksanaan Tridharma Perguruan Tinggi (Pendidikan/MBKM, Penelitian Kolaboratif, dan Pengabdian kepada Masyarakat) sesuai IKU 6.', false, 22, 'both'],
            ['PASAL 2 — RUANG LINGKUP KEGIATAN', true, 22, 'left'],
            ['a. Program Magang Mahasiswa / Praktik Kerja Lapangan (MBKM);', false, 22, 'left'],
            ['b. Praktisi Mengajar / Dosen Tamu dan Penyelarasan Kurikulum;', false, 22, 'left'],
            ['c. Penelitian Bersama, Pengabdian Masyarakat (PkM), serta Publikasi Ilmiah.', false, 22, 'left'],
            ['PASAL 3 — JANGKA WAKTU & ADENDUM', true, 22, 'left'],
            ['Naskah ini berlaku selama [....] tahun sejak ditandatangani, dan dapat diperpanjang atau diubah melalui Adendum berdasarkan kesepakatan PARA PIHAK.', false, 22, 'both'],
            ['', false, 22, 'left'],
            ['PIHAK KESATU                                 PIHAK KEDUA', true, 22, 'center'],
            ['', false, 22, 'left'],
            ['( _____________________________ )              ( _____________________________ )', false, 22, 'center'],
            ['NIP / NIDN: .....................              Jabatan: .........................', false, 20, 'center'],
        ];
    }

    public static function cleanDownloadName(DocumentTemplate $tpl): string
    {
        return Str::slug($tpl->doc_type . '_' . $tpl->title, '_') . '.docx';
    }
}
