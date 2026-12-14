<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\ActivityEvidence;
use App\Models\Document;
use App\Models\DocumentAttachment;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class Menu5MultiEvidenceTest extends TestCase
{
    use DatabaseTransactions;

    private function createActiveDoc(string $docId = 'UNIPAR-2026-M5T'): Document
    {
        return Document::create([
            'doc_id' => $docId,
            'reg_id' => 'REG-' . $docId,
            'doc_number' => '101/UNIPAR/MoA/2026',
            'partner_doc_number' => '-',
            'track' => 'Jalur 1: Kemitraan Bertahap',
            'title' => 'Kerja Sama Uji Multi Bukti Menu 5',
            'unit' => 'Fakultas Ilmu Komputer',
            'partner_name' => 'PT Mitra Multi Bukti',
            'partner_category' => 'DUDI / Swasta',
            'doc_type' => 'MoA',
            'paper_size' => 'A4',
            'parent_mou' => '-',
            'scope' => 'Penelitian dan Pengabdian',
            'validity' => '2 Tahun',
            'status' => 'ACTIVE',
            'start_date' => now()->subMonth()->format('Y-m-d'),
            'end_date' => now()->addYear()->format('Y-m-d'),
        ]);
    }

    private function cleanupUploadedPaths(array $paths): void
    {
        foreach ($paths as $relPath) {
            if (!$relPath) {
                continue;
            }
            $full = public_path($relPath);
            if (is_file($full)) {
                @unlink($full);
            }
        }
    }

    public function test_store_append_and_delete_single_activity_evidence_preserves_existing_files(): void
    {
        $doc = $this->createActiveDoc('UNIPAR-2026-M5T1');
        $adminUser = User::factory()->create(['role' => 'ADMIN']);
        $createdPaths = [];

        try {
            $resStore = $this->actingAs($adminUser)
                ->post(route('simkerma.store-activity'), [
                    'document_id' => $doc->id,
                    'activity_name' => 'Workshop Multi Bukti',
                    'activity_category' => 'Pelatihan & Sertifikasi Kompetensi',
                    'pic_unit' => 'Fakultas Ilmu Komputer',
                    'execution_status' => 'SEDANG_BERJALAN',
                    'evidence_file_upload' => UploadedFile::fake()->create('laporan_utama.pdf', 120, 'application/pdf'),
                    'evidence_photos_upload' => [
                        UploadedFile::fake()->image('foto_sesi_1.jpg'),
                        UploadedFile::fake()->image('foto_sesi_2.png'),
                    ],
                ]);

            $resStore->assertStatus(302);
            $resStore->assertSessionHas('flash.type', 'success');

            $activity = Activity::with('evidences')->where('document_id', $doc->id)->firstOrFail();
            $createdPaths = array_merge($createdPaths, $activity->evidences->pluck('file_path')->all());

            $this->assertCount(3, $activity->evidences, 'Harus menyimpan 1 laporan + 2 foto awal tanpa menimpa.');
            $this->assertEquals(1, $activity->evidences->where('category', 'LAPORAN')->count());
            $this->assertEquals(2, $activity->evidences->where('category', 'FOTO')->count());
            $this->assertEquals(3, DocumentAttachment::where('document_id', $doc->id)->count());

            // Append 2 sertifikat tambahan tanpa menimpa 3 file sebelumnya
            $resAppend = $this->actingAs($adminUser)
                ->post(route('simkerma.upload-activity-evidences'), [
                    'activity_id' => $activity->id,
                    'evidence_category' => 'SERTIFIKAT',
                    'evidence_title' => 'Sertifikat Peserta & Narasumber',
                    'evidence_uploads' => [
                        UploadedFile::fake()->create('sertifikat_narasumber.pdf', 80, 'application/pdf'),
                        UploadedFile::fake()->create('sertifikat_peserta.pdf', 95, 'application/pdf'),
                    ],
                ]);

            $resAppend->assertStatus(302);
            $resAppend->assertSessionHas('flash.type', 'success');

            $activity->refresh();
            $activity->load('evidences');
            $createdPaths = array_merge($createdPaths, $activity->evidences->pluck('file_path')->all());

            $this->assertCount(5, $activity->evidences, 'Mode append wajib mempertahankan 3 file lama + 2 file baru.');
            $this->assertCount(5, $activity->allEvidencesList());

            // Hapus 1 file tertentu, 4 lainnya tetap aman
            $targetDelete = $activity->evidences->where('category', 'SERTIFIKAT')->first();
            $this->assertNotNull($targetDelete);

            $resDel = $this->actingAs($adminUser)
                ->post(route('simkerma.delete-activity-evidence'), [
                    'activity_id' => $activity->id,
                    'evidence_id' => $targetDelete->id,
                ]);

            $resDel->assertStatus(302);
            $resDel->assertSessionHas('flash.type', 'warning');

            $activity->refresh();
            $activity->load('evidences');
            $this->assertCount(4, $activity->evidences);
            $this->assertDatabaseMissing('activity_evidences', ['id' => $targetDelete->id]);

            // Verifikasi sinkronisasi dataset Menu 7 (ReportAnalyticsService)
            $reportService = app(\App\Services\ReportAnalyticsService::class);
            $menu7 = $reportService->buildMenu7Dataset(collect([$doc->fresh()]), collect([$activity]), collect());
            $m7Act = collect($menu7['activities'])->firstWhere('id', $activity->id);
            $this->assertNotNull($m7Act);
            $this->assertEquals(4, $m7Act['evidence_count']);
            $this->assertCount(4, $m7Act['evidences']);
            $this->assertStringContainsString('4 Berkas', $m7Act['evidence_summary']);
            $this->assertStringContainsString('Sertifikat', $m7Act['evidence_summary']);
            $this->assertEquals(4, $menu7['summary']['evidence_files_count']);
        } finally {
            $this->cleanupUploadedPaths(array_unique($createdPaths));
        }
    }

    public function test_non_admin_role_cannot_upload_or_delete_activity_evidence(): void
    {
        $doc = $this->createActiveDoc('UNIPAR-2026-M5T2');
        $unitUser = User::factory()->create(['role' => 'UNIT']);
        $activity = Activity::create([
            'document_id' => $doc->id,
            'activity_name' => 'Kegiatan Terproteksi',
            'execution_status' => 'BELUM_DIMULAI',
        ]);

        $resUp = $this->actingAs($unitUser)
            ->post(route('simkerma.upload-activity-evidences'), [
                'activity_id' => $activity->id,
                'evidence_category' => 'FOTO',
                'evidence_uploads' => [UploadedFile::fake()->image('unauthorized.png')],
            ]);

        $resUp->assertStatus(302);
        $resUp->assertSessionHas('flash.type', 'danger');
        $this->assertEquals(0, ActivityEvidence::where('activity_id', $activity->id)->count());

        $ev = ActivityEvidence::create([
            'activity_id' => $activity->id,
            'category' => 'FOTO',
            'file_path' => 'uploads/activities/photos/protected.png',
            'original_name' => 'protected.png',
        ]);

        $resDel = $this->actingAs($unitUser)
            ->post(route('simkerma.delete-activity-evidence'), [
                'activity_id' => $activity->id,
                'evidence_id' => $ev->id,
            ]);

        $resDel->assertStatus(302);
        $resDel->assertSessionHas('flash.type', 'danger');
        $this->assertDatabaseHas('activity_evidences', ['id' => $ev->id]);
    }
}
