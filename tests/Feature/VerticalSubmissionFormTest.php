<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Document;
use App\Models\AuditTrail;
use App\Models\Partner;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use FPDF;
use setasign\Fpdi\Fpdi;

class VerticalSubmissionFormTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Test pengajuan draf baru Jalur 1 dengan 10 field lengkap (menurun ke bawah).
     */
    public function test_jalur1_submission_with_all_10_fields(): void
    {
        $payload = [
            'title' => 'Perjanjian Kerja Sama Riset Kecerdasan Buatan & IoT Agrikultur',
            'doc_type' => 'MoA / PKS',
            'parent_mou' => '-',
            'unit' => 'Fakultas Ilmu Komputer',
            'first_party_signer' => 'Prof. Dr. Ir. Rektor UNIPAR',
            'partner_name' => 'PT Solusi Cerdas Nusantara',
            'category' => 'DUDI / Swasta',
            'second_party_signer' => 'Budi Santoso, M.Kom. (Direktur Eksekutif)',
            'partner_doc_number' => '077/SCN/DIR/XI/2026',
            'scope' => 'Pengembangan ekosistem smart farming berbasis IoT dan pelatihan magang industri mahasiswa MBKM',
            'start_date' => '2026-11-01',
            'end_date' => '2028-11-01',
            'validity' => '2 Tahun',
            'warning_threshold' => 'H-90 Hari (3 Bulan)',
            'pic_first_party' => 'Dr. Alan Turing, M.Kom. (0812-1111-2222 / alan@unipar.ac.id)',
            'pic_second_party' => 'Siti Rahmawati, S.Kom. (0813-3333-4444 / partner@solusicerdas.co.id)',
            'nominal_value' => 'Rp 150.000.000 (Hibah Riset & Magang)',
            'description' => 'Kerja sama strategis 2 tahun untuk hilirisasi teknologi kecerdasan buatan dan pemenuhan IKU 6 UNIPAR',
        ];

        $response = $this->post(route('simkerma.store-jalur1'), $payload);

        $response->assertStatus(302);

        // Ambil dokumen yang baru dibuat
        $doc = Document::where('partner_name', 'PT Solusi Cerdas Nusantara')->first();
        $this->assertNotNull($doc, 'Dokumen harus tersimpan di basis data.');

        // Verifikasi ke-10 field tersimpan dengan tepat
        $this->assertEquals('Perjanjian Kerja Sama Riset Kecerdasan Buatan & IoT Agrikultur', $doc->title);
        $this->assertEquals('MoA / PKS', $doc->doc_type);
        $this->assertEquals('Fakultas Ilmu Komputer', $doc->unit);
        $this->assertEquals('Prof. Dr. Ir. Rektor UNIPAR', $doc->first_party_signer);
        $this->assertEquals('PT Solusi Cerdas Nusantara', $doc->partner_name);
        $this->assertEquals('DUDI / Swasta', $doc->partner_category);
        $this->assertEquals('Budi Santoso, M.Kom. (Direktur Eksekutif)', $doc->second_party_signer);
        $this->assertEquals('077/SCN/DIR/XI/2026', $doc->partner_doc_number);
        $this->assertEquals('Pengembangan ekosistem smart farming berbasis IoT dan pelatihan magang industri mahasiswa MBKM', $doc->scope);
        $this->assertEquals('2026-11-01', $doc->start_date->format('Y-m-d'));
        $this->assertEquals('2028-11-01', $doc->end_date->format('Y-m-d'));
        $this->assertEquals('2 Tahun', $doc->validity);
        $this->assertEquals('Dr. Alan Turing, M.Kom. (0812-1111-2222 / alan@unipar.ac.id)', $doc->pic_first_party);
        $this->assertEquals('Siti Rahmawati, S.Kom. (0813-3333-4444 / partner@solusicerdas.co.id)', $doc->pic_second_party);
        $this->assertEquals('Rp 150.000.000 (Hibah Riset & Magang)', $doc->nominal_value);
        $this->assertEquals('Kerja sama strategis 2 tahun untuk hilirisasi teknologi kecerdasan buatan dan pemenuhan IKU 6 UNIPAR', $doc->description);
        $this->assertEquals('DRAFT', $doc->status);

        // Verifikasi halaman verifikasi QR Code menampilkan field-field baru
        $verifyResponse = $this->get(route('simkerma.verify', ['reg_id' => $doc->reg_id]));
        $verifyResponse->assertStatus(200);
        $verifyResponse->assertSee('Perjanjian Kerja Sama Riset Kecerdasan Buatan &amp; IoT Agrikultur', false);
        $verifyResponse->assertSee('PT Solusi Cerdas Nusantara');
        $verifyResponse->assertSee('Budi Santoso, M.Kom.');
        $verifyResponse->assertSee('Prof. Dr. Ir. Rektor UNIPAR');
        $verifyResponse->assertSee('Rp 150.000.000');
        $verifyResponse->assertSee('Dr. Alan Turing');
        $verifyResponse->assertSee('Siti Rahmawati');

        // Verifikasi tabel Menu 4 memuat judul kerja sama dan mitra
        $menuResponse = $this->get('/?menu=4');
        $menuResponse->assertStatus(200);
        $menuResponse->assertSee('PT Solusi Cerdas Nusantara');
        $menuResponse->assertSee('Perjanjian Kerja Sama Riset Kecerdasan Buatan &amp; IoT Agrikultur', false);
        $menuResponse->assertSee('Rp 150.000.000');
    }

    /**
     * Test pengajuan draf baru Jalur 2 (Paket Terpadu PKM) dengan 10 field lengkap.
     */
    public function test_jalur2_submission_with_all_fields(): void
    {
        $payload = [
            'title' => 'Program Kolaborasi PKM Desa Binaan Pesisir Manado',
            'topic' => 'Pemberdayaan Nelayan Pesisir Melalui Teknologi Solar Dryer',
            'unit_main' => 'Fakultas Ilmu Komputer',
            'unit_collab' => 'Fakultas Ekonomi dan Bisnis',
            'first_party_signer' => 'Dekan Fakultas Ilmu Komputer',
            'partner_name' => 'Koperasi Nelayan Bahari Manado',
            'category' => 'Lembaga Keagamaan / Komunitas',
            'second_party_signer' => 'Ketua Koperasi Nelayan Bahari',
            'partner_doc_number' => '012/KNB/PKM/2026',
            'start_date' => '2026-11-01',
            'end_date' => '2027-11-01',
            'duration' => '1 Tahun',
            'pic_first_party' => 'Ketua Tim Dosen Pengabdi (0811-2233-4455)',
            'pic_second_party' => 'Sekretaris Koperasi (0812-9988-7766)',
            'students_data' => '10 Mahasiswa Prodi TI & Akuntansi',
            'nominal_value' => 'Rp 30.000.000',
            'description' => 'Paket Terpadu 1 Pintu untuk percepatan PKM Kolaboratif Multidisiplin',
        ];

        $response = $this->post(route('simkerma.store-jalur2'), $payload);
        $response->assertStatus(302);

        $doc = Document::where('partner_name', 'Koperasi Nelayan Bahari Manado')->first();
        $this->assertNotNull($doc);
        $this->assertEquals('Program Kolaborasi PKM Desa Binaan Pesisir Manado', $doc->title);
        $this->assertEquals('Rp 30.000.000', $doc->nominal_value);
        $this->assertEquals('Dekan Fakultas Ilmu Komputer', $doc->first_party_signer);
        $this->assertEquals('Ketua Koperasi Nelayan Bahari', $doc->second_party_signer);
    }

    /**
     * Test pembuatan gambar QR Code PNG resmi & endpoint unduhan publik /verify/{reg_id}/qr.png.
     */
    public function test_qr_code_png_generation_and_public_download_endpoint(): void
    {
        $payload = [
            'title' => 'Pengujian Unduhan QR Code Verifikasi Publik',
            'doc_type' => 'MoU',
            'parent_mou' => '-',
            'unit' => 'Program Studi Teknik Informatika',
            'partner_name' => 'PT Mitra Pengujian QR PNG',
            'category' => 'DUDI / Swasta',
            'scope' => 'Uji coba pembuatan & unduhan QR Code PNG verifikasi',
            'validity' => '1 Tahun',
        ];

        $response = $this->post(route('simkerma.store-jalur1'), $payload);
        $response->assertStatus(302);

        $doc = Document::where('partner_name', 'PT Mitra Pengujian QR PNG')->first();
        $this->assertNotNull($doc);
        $this->assertEquals('A4', $doc->paper_size);

        $qrService = app(\App\Services\DocxQrStampService::class);
        $pngBinary = $qrService->generateQrCodePng(route('simkerma.verify', ['reg_id' => $doc->reg_id]), 320, $doc->reg_id);
        $this->assertStringStartsWith("\x89PNG\r\n\x1a\n", $pngBinary);

        $downloadResponse = $this->get(route('simkerma.verify.qr', ['reg_id' => $doc->reg_id]));
        $downloadResponse->assertStatus(200);
        $downloadResponse->assertHeader('Content-Type', 'image/png');
    }

    /**
     * Test pengajuan MoA / PKS dengan parent_mou kosong (null) tidak boleh menyebabkan error database.
     */
    public function test_moa_submission_with_empty_parent_mou_defaults_safely(): void
    {
        $payload = [
            'title' => 'Kerja Sama MoA Tanpa Dokumen Induk (Mandiri)',
            'partner_name' => 'PT Mitra Tanpa Induk',
            'doc_type' => 'MoA / PKS',
            'paper_size' => 'A4',
            'parent_mou' => '', // string kosong yang dikonversi middleware ke null
            'scope' => 'Pelaksanaan kegiatan magang mandiri',
            'start_date' => '2026-11-03',
            'end_date' => '2027-11-03',
        ];

        $response = $this->post(route('simkerma.store-jalur1'), $payload);
        $response->assertStatus(302);

        $doc = Document::where('partner_name', 'PT Mitra Tanpa Induk')->first();
        $this->assertNotNull($doc, 'Dokumen harus berhasil dibuat tanpa error Integrity constraint violation.');
        $this->assertEquals('-', $doc->parent_mou, 'parent_mou harus default ke tanda strip -');
        $this->assertEquals('MoA / PKS', $doc->doc_type);
        $this->assertEquals('A4', $doc->paper_size);
    }

    /**
     * Test naskah draf PDF yang diunggah user tetap utuh apa adanya saat SUBMIT (tanpa modifikasi/stempel otomatis)
     * dan pengajuan dengan unggahan PDF baru tetap tersimpan bersih.
     */
    public function test_user_uploaded_pdf_is_preserved_without_auto_stamp_on_submit(): void
    {
        // 1. Buat berkas PDF draf asli buatan user sebanyak 2 halaman
        $fpdf = new FPDF('P', 'mm', 'A4');
        $fpdf->AddPage();
        $fpdf->SetFont('Arial', 'B', 16);
        $fpdf->Cell(0, 10, 'Naskah Asli Pengusul Halaman 1', 0, 1);
        $fpdf->AddPage();
        $fpdf->SetFont('Arial', '', 12);
        $fpdf->Cell(0, 10, 'Naskah Asli Pengusul Halaman 2 (Halaman Terakhir)', 0, 1);
        $originalPdfContent = $fpdf->Output('S');

        $uploadedPdf = UploadedFile::fake()->createWithContent('naskah_asli_pengusul.pdf', $originalPdfContent);

        $payload = [
            'title' => 'Kerja Sama Draf Asli PDF Pengusul',
            'doc_type' => 'MoU',
            'parent_mou' => '-',
            'unit' => 'Program Studi Teknik Informatika',
            'partner_name' => 'PT Pengusul Asli Digital',
            'category' => 'DUDI / Swasta',
            'scope' => 'Uji coba simpan naskah PDF asli pengusul tanpa stempel otomatis',
            'validity' => '1 Tahun',
            'draft_file' => $uploadedPdf,
        ];

        $response = $this->post(route('simkerma.store-jalur1'), $payload);
        $response->assertStatus(302);

        $doc = Document::where('partner_name', 'PT Pengusul Asli Digital')->first();
        $this->assertNotNull($doc);
        $this->assertEquals('DRAFT', $doc->status);
        $initialDraftPath = $doc->draft_file;
        $this->assertFileExists(public_path($initialDraftPath));

        // 2. Transisikan dari DRAFT ke REVIEW via SUBMIT tanpa unggah file baru -> berkas asli tetap terjaga utuh
        $transitionResponse = $this->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'SUBMIT',
            'notes' => 'Pengajuan naskah draf PDF asli untuk telaah legal pimpinan.',
        ]);
        $transitionResponse->assertStatus(302);

        $doc->refresh();
        $this->assertEquals('REVIEW', $doc->status);
        $this->assertEquals($initialDraftPath, $doc->draft_file);
        $this->assertEquals($originalPdfContent, file_get_contents(public_path($doc->draft_file)));

        $fpdi = new Fpdi();
        $this->assertEquals(2, $fpdi->setSourceFile(public_path($doc->draft_file)));
    }

    /**
     * Test pengajuan SUBMIT dengan unggahan berkas PDF pengganti (misal ukuran F4) tersimpan apa adanya.
     */
    public function test_submit_with_replacement_pdf_stores_file_directly(): void
    {
        $createRes = $this->post(route('simkerma.store-jalur1'), [
            'title' => 'Kerja Sama Penggantian Draf Saat Submit',
            'doc_type' => 'MoU',
            'parent_mou' => '-',
            'unit' => 'Program Studi Sistem Informasi',
            'partner_name' => 'PT Folio Mandiri Sejahtera',
            'category' => 'DUDI / Swasta',
            'scope' => 'Pengujian unggah berkas draf pengganti saat SUBMIT',
            'validity' => '1 Tahun',
        ]);
        $createRes->assertStatus(302);

        $doc = Document::where('partner_name', 'PT Folio Mandiri Sejahtera')->first();
        $this->assertNotNull($doc);

        $fpdf = new FPDF('P', 'mm', [215, 330]);
        $fpdf->AddPage();
        $fpdf->SetFont('Arial', 'B', 14);
        $fpdf->Cell(0, 10, 'Naskah Kertas F4 Pengusul', 0, 1);
        $replacementContent = $fpdf->Output('S');
        $replacementPdf = UploadedFile::fake()->createWithContent('naskah_pengganti.pdf', $replacementContent);

        $transitionResponse = $this->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'SUBMIT',
            'draft_file' => $replacementPdf,
            'notes' => 'Pengajuan naskah dengan unggahan PDF baru.',
        ]);
        $transitionResponse->assertStatus(302);

        $doc->refresh();
        $this->assertEquals('REVIEW', $doc->status);
        $this->assertFileExists(public_path($doc->draft_file));
        $this->assertEquals($replacementContent, file_get_contents(public_path($doc->draft_file)));

        $fpdi = new Fpdi();
        $this->assertEquals(1, $fpdi->setSourceFile(public_path($doc->draft_file)));
        $tpl = $fpdi->importPage(1);
        $size = $fpdi->getTemplateSize($tpl);
        $this->assertEquals(215, round($size['width']));
        $this->assertEquals(330, round($size['height']));
    }

    /**
     * Test pengajuan draf MoU Jalur 1 saat field masa berlaku (validity) dan tanggal dikosongkan.
     */
    public function test_jalur1_submission_with_empty_validity_and_dates(): void
    {
        $payload = [
            'doc_type' => 'MoU',
            'parent_mou' => '-',
            'title' => 'KERJA SAMA PELATIHAN & PENEMPATAN KERJA',
            'unit' => 'Rektorat',
            'first_party_signer' => 'Frany Manopo',
            'partner_name' => 'PT.Tradepro Penasihat Berjangka',
            'category' => 'DUDI / Swasta',
            'partner_doc_number' => '012/TPB-LT/XI/2026',
            'scope' => ['Pendidikan', 'Penelitian', 'Pengabdian kepada Masyarakat', 'Pengembangan SDM'],
            'start_date' => '',
            'end_date' => '',
            'validity_years' => '',
            'validity' => '',
            'second_party_signer' => '',
            'pic_first_party' => '',
            'pic_second_party' => '',
            'description' => '',
        ];

        $response = $this->post(route('simkerma.store-jalur1'), $payload);
        $response->assertStatus(302);

        $doc = Document::where('partner_name', 'PT.Tradepro Penasihat Berjangka')->first();
        $this->assertNotNull($doc, 'Dokumen harus tersimpan di basis data tanpa error validity cannot be null.');
        $this->assertEquals('KERJA SAMA PELATIHAN & PENEMPATAN KERJA', $doc->title);
        $this->assertEquals('MoU', $doc->doc_type);
        $this->assertEquals('Rektorat', $doc->unit);
        $this->assertEquals('Frany Manopo', $doc->first_party_signer);
        $this->assertEquals('DUDI / Swasta', $doc->partner_category);
        $this->assertNull($doc->validity, 'Masa berlaku harus bernilai null jika dikosongkan pada fase draf.');
        $this->assertNull($doc->start_date);
        $this->assertNull($doc->end_date);
        $this->assertEquals('DRAFT', $doc->status);
    }
}
