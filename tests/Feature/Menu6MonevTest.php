<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\AuditTrail;
use App\Models\Document;
use App\Models\DocumentEvaluation;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;

class Menu6MonevTest extends TestCase
{
    use DatabaseTransactions;

    private function createDocWithStatus(string $docId, string $status): Document
    {
        return Document::create([
            'doc_id' => $docId,
            'reg_id' => 'REG-' . $docId,
            'doc_number' => '099/UNIPAR/MoU/2026',
            'partner_doc_number' => '-',
            'track' => 'Jalur 1: Kemitraan Bertahap',
            'title' => 'Pengujian Menu 6 Monev ' . $docId,
            'unit' => 'Fakultas Ilmu Komputer',
            'partner_name' => 'PT Mitra Uji Menu 6',
            'partner_category' => 'DUDI / Swasta',
            'doc_type' => 'MoU',
            'paper_size' => 'A4',
            'parent_mou' => '-',
            'scope' => 'Magang dan Riset',
            'validity' => '2 Tahun',
            'status' => $status,
            'start_date' => now()->subYear()->format('Y-m-d'),
            'end_date' => now()->addMonths(2)->format('Y-m-d'),
        ]);
    }

    private function makeUser(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_unit_role_is_blocked_from_storing_updating_or_sending_reminders(): void
    {
        $doc = $this->createDocWithStatus('UNIPAR-2026-901', 'WARNING');
        $unitUser = $this->makeUser('UNIT');

        $evalRes = $this->actingAs($unitUser)
            ->post(route('simkerma.store-evaluation'), [
                'document_id' => $doc->id,
                'score_realization' => 5,
                'score_benefit' => 5,
                'score_partner' => 5,
                'recommendation' => 'Perpanjangan (Inisiasi Adendum)',
            ]);
        $evalRes->assertRedirect(route('simkerma.index', ['menu' => 6]));
        $evalRes->assertSessionHas('flash.type', 'danger');
        $this->assertEquals(0, DocumentEvaluation::where('document_id', $doc->id)->count());

        $remRes = $this->actingAs($unitUser)
            ->post(route('simkerma.send-reminder'), [
                'document_id' => $doc->id,
                'custom_message' => 'Tes pengingat',
            ]);
        $remRes->assertRedirect(route('simkerma.index', ['menu' => 6]));
        $remRes->assertSessionHas('flash.type', 'danger');
        $this->assertEquals(0, AuditTrail::where('document_id', $doc->id)->where('event', 'SEND_REMINDER')->count());
    }

    public function test_unactivated_draft_document_cannot_be_evaluated(): void
    {
        $draftDoc = $this->createDocWithStatus('UNIPAR-2026-902', 'DRAFT');

        $adminUser = $this->makeUser('ADMIN');

        $res = $this->actingAs($adminUser)
            ->post(route('simkerma.store-evaluation'), [
                'document_id' => $draftDoc->id,
                'score_realization' => 3,
                'score_benefit' => 3,
                'score_partner' => 3,
                'recommendation' => 'Pembinaan & Konfirmasi Komitmen Mitra',
            ]);
        $res->assertRedirect(route('simkerma.index', ['menu' => 6]));
        $res->assertSessionHas('flash.type', 'warning');
        $this->assertEquals(0, DocumentEvaluation::where('document_id', $draftDoc->id)->count());
    }

    public function test_admin_can_store_update_export_evaluation_and_send_reminder(): void
    {
        $doc = $this->createDocWithStatus('UNIPAR-2026-903', 'WARNING');
        $evidence = UploadedFile::fake()->create('berita_acara_monev.pdf', 120, 'application/pdf');
        $adminUser = $this->makeUser('ADMIN');

        // 1. Store evaluation
        $storeRes = $this->actingAs($adminUser)
            ->post(route('simkerma.store-evaluation'), [
                'document_id' => $doc->id,
                'evaluation_period' => 'Evaluasi Akhir Masa Berlaku (2026)',
                'score_realization' => 2,
                'score_benefit' => 3,
                'score_partner' => 4,
                'partner_satisfaction_score' => 5,
                'partner_feedback_notes' => 'Koordinasi kampus cepat tanggap.',
                'constraints_notes' => 'Jadwal magang sempat mundur 1 bulan.',
                'follow_up_plan' => 'Rapat evaluasi kuartal berikutnya.',
                'recommendation' => 'Pembinaan & Konfirmasi Komitmen Mitra',
                'evidence_file' => $evidence,
            ]);
        $storeRes->assertRedirect(route('simkerma.index', ['menu' => 6]));
        $storeRes->assertSessionHas('flash.type', 'success');

        $eval = DocumentEvaluation::where('document_id', $doc->id)->first();
        $this->assertNotNull($eval);
        $this->assertEquals('Evaluasi Akhir Masa Berlaku (2026)', $eval->evaluation_period);
        $this->assertEquals(3.0, (float) $eval->average_score);
        $this->assertEquals('Cukup', $eval->grade_label);
        $this->assertEquals(5, $eval->partner_satisfaction_score);
        $this->assertTrue($eval->hasValidEvidenceFile());

        // 2. Update evaluation
        $updateRes = $this->actingAs($adminUser)
            ->post(route('simkerma.update-evaluation'), [
                'evaluation_id' => $eval->id,
                'evaluation_period' => 'Evaluasi Berkala / Insidental',
                'score_realization' => 4,
                'score_benefit' => 5,
                'score_partner' => 4,
                'partner_satisfaction_score' => 4,
                'constraints_notes' => 'Sudah diselesaikan bersama PIC.',
                'follow_up_plan' => 'Siapkan perpanjangan Adendum MoU.',
                'recommendation' => 'Perpanjangan (Inisiasi Adendum)',
            ]);
        $updateRes->assertRedirect(route('simkerma.index', ['menu' => 6]));
        $updateRes->assertSessionHas('flash.type', 'success');

        $eval->refresh();
        $this->assertEquals('Evaluasi Berkala / Insidental', $eval->evaluation_period);
        $this->assertEquals(4.33, (float) $eval->average_score);
        $this->assertEquals('Sangat Baik', $eval->grade_label);
        $this->assertEquals(4, $eval->partner_satisfaction_score);
        $this->assertEquals(1, AuditTrail::where('document_id', $doc->id)->where('event', 'EVALUATION_UPDATED')->count());

        // 3. Export CSV
        $csvRes = $this->get(route('simkerma.export-evaluations'));
        $csvRes->assertStatus(200);
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('UNIPAR-2026-903', $csvContent);
        $this->assertStringContainsString('Sangat Baik', $csvContent);

        // 4. Send reminder
        $remRes = $this->withSession(['active_role' => 'ADMIN'])
            ->post(route('simkerma.send-reminder'), [
                'document_id' => $doc->id,
                'reminder_channel' => 'WhatsApp / Kontak PIC Mitra + Notifikasi Unit',
                'custom_message' => 'Mohon tindak lanjut dokumen sebelum jatuh tempo.',
            ]);
        $remRes->assertRedirect(route('simkerma.index', ['menu' => 6]));
        $remRes->assertSessionHas('flash.type', 'success');
        $this->assertEquals(1, AuditTrail::where('document_id', $doc->id)->where('event', 'SEND_REMINDER')->count());

        // Cleanup uploaded fake file
        if ($eval->evidence_file && file_exists(public_path($eval->evidence_file))) {
            @unlink(public_path($eval->evidence_file));
        }
    }

    public function test_reminder_falls_back_to_internal_unit_when_partner_contact_is_incomplete(): void
    {
        $partner = Partner::create([
            'name' => 'Mitra Uji Kontak Kosong',
            'category' => 'DUDI / Swasta',
            'scope_coverage' => 'Dalam Negeri (Nasional/Lokal)',
            'phone' => '(0431) 862504',
            'email' => null,
            'pic_name' => 'Pejabat Uji',
            'pic_contact' => null,
            'status_verification' => 'Perlu Pembaruan',
        ]);

        $doc = Document::create([
            'doc_id' => 'UNIPAR-2026-904',
            'reg_id' => 'REG-UNIPAR-2026-904',
            'doc_number' => '100/UNIPAR/MoU/2026',
            'partner_doc_number' => '-',
            'track' => 'Jalur 1: Kemitraan Bertahap',
            'title' => 'Pengujian Pengingat Kontak Tidak Lengkap',
            'unit' => 'Fakultas Ilmu Komputer',
            'partner_name' => $partner->name,
            'partner_category' => $partner->category,
            'doc_type' => 'MoU',
            'parent_mou' => '-',
            'scope' => 'Pengabdian Masyarakat',
            'validity' => '2 Tahun',
            'status' => 'WARNING',
            'start_date' => now()->subYear()->format('Y-m-d'),
            'end_date' => now()->addMonths(1)->format('Y-m-d'),
        ]);

        // Memilih saluran WhatsApp walau pic_contact kosong harus dialihkan aman ke Notifikasi Sistem & Unit Pelaksana
        $adminUser = $this->makeUser('ADMIN');
        $res = $this->actingAs($adminUser)
            ->post(route('simkerma.send-reminder'), [
                'document_id' => $doc->id,
                'reminder_channel' => 'WhatsApp / Kontak PIC Mitra + Notifikasi Unit',
                'custom_message' => 'Mohon tindak lanjut dokumen.',
            ]);

        $res->assertRedirect(route('simkerma.index', ['menu' => 6]));
        $res->assertSessionHas('flash.type', 'success');

        $audit = AuditTrail::where('document_id', $doc->id)->where('event', 'SEND_REMINDER')->first();
        $this->assertNotNull($audit);
        $this->assertStringContainsString('[Notifikasi Sistem & Unit Pelaksana]', $audit->notes);
        $this->assertStringContainsString('nomor WA/HP PIC mitra belum tersedia', $audit->notes);
    }
}
