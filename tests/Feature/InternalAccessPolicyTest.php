<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class InternalAccessPolicyTest extends TestCase
{
    use DatabaseTransactions;

    public function test_external_guest_sees_public_home_stats_and_is_blocked_from_internal_portal(): void
    {
        $resHome = $this->get('/');
        $resHome->assertStatus(200);
        $resHome->assertSee('Visi');
        $resHome->assertSee('Statistik Dokumen Kerja Sama');
        $resHome->assertSee('Daftar Dokumen Kerja Sama Universitas Parna Raya');

        $this->get('/simkerma?menu=1')->assertRedirect('/login');
        $this->get('/simkerma?menu=4')->assertRedirect('/login');
        $this->get('/verify/REG-TEST-01')->assertRedirect('/login');
    }

    public function test_non_admin_roles_can_view_and_submit_drafts_only_while_admin_operates_all(): void
    {
        $unitUser = User::factory()->create(['role' => 'UNIT']);
        $legalUser = User::factory()->create(['role' => 'LEGAL']);
        $leaderUser = User::factory()->create(['role' => 'LEADER']);

        // Non-admin bisa melihat Menu 1..5
        $this->actingAs($unitUser)->get('/simkerma?menu=1')->assertStatus(200);
        // Menu 9 diblokir untuk non-admin
        $this->actingAs($unitUser)->get('/simkerma?menu=9')->assertRedirect('/simkerma?menu=1');

        // UNIT bisa mengajukan draf baru (storeJalur1 -> DRAFT)
        $resSubmitNew = $this->actingAs($unitUser)->post(route('simkerma.store-jalur1'), [
            'doc_type' => 'MoU',
            'partner_name' => 'PT Uji Internal Eksklusif',
            'unit_main' => 'Fakultas Ilmu Komputer',
            'title' => 'Pengujian Pengajuan Draf Role Non-Admin',
        ]);
        $resSubmitNew->assertStatus(302);
        $doc = Document::where('partner_name', 'PT Uji Internal Eksklusif')->first();
        $this->assertNotNull($doc);
        $this->assertEquals('DRAFT', $doc->status);

        // UNIT bisa SUBMIT draf (DRAFT -> REVIEW)
        $this->actingAs($unitUser)->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'SUBMIT',
            'notes' => 'Diajukan ke pemeriksaan Legal',
        ]);
        $doc->refresh();
        $this->assertEquals('REVIEW', $doc->status);

        // UNIT TIDAK bisa memverifikasi (VERIFY) -> hanya Tim Legal / Pimpinan / Admin
        $resUnitVerify = $this->actingAs($unitUser)->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'VERIFY',
        ]);
        $resUnitVerify->assertSessionHas('flash.type', 'danger');
        $doc->refresh();
        $this->assertEquals('REVIEW', $doc->status);

        // LEGAL bisa mengembalikan ke Draf (RETURN_TO_DRAFT) dengan alasan tertulis -> lalu UNIT bisa revisi/edit
        $this->actingAs($legalUser)->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'RETURN_TO_DRAFT',
            'notes' => 'Mohon lengkapi klausul hak dan kewajiban di pasal 3.',
        ]);
        $doc->refresh();
        $this->assertEquals('DRAFT', $doc->status);

        $this->actingAs($unitUser)->post(route('simkerma.update-document'), [
            'doc_id' => $doc->doc_id,
            'title' => 'Pengujian Pengajuan Draf Role Non-Admin (Revisi)',
            'unit' => $doc->unit,
            'partner_name' => $doc->partner_name,
        ]);
        $doc->refresh();
        $this->assertEquals('Pengujian Pengajuan Draf Role Non-Admin (Revisi)', $doc->title);

        $this->actingAs($unitUser)->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'SUBMIT',
            'notes' => 'Diajukan kembali setelah revisi',
        ]);

        // LEGAL bisa VERIFY (REVIEW -> VERIFIED), tetapi TIDAK bisa ACTIVATE
        $this->actingAs($legalUser)->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'VERIFY',
        ]);
        $doc->refresh();
        $this->assertEquals('VERIFIED', $doc->status);

        $this->actingAs($legalUser)->post(route('simkerma.transition'), [
            'doc_id' => $doc->doc_id,
            'event' => 'ACTIVATE',
        ])->assertSessionHas('flash.type', 'danger');
        $doc->refresh();
        $this->assertEquals('VERIFIED', $doc->status);

        // UNIT tidak bisa menambah mitra di Menu 2 atau membuka role switcher ke ADMIN
        $this->actingAs($unitUser)->post(route('simkerma.store-partner'), [
            'name' => 'PT Ilegal Non Admin',
            'category' => 'DUDI / Swasta',
        ])->assertSessionHas('flash.type', 'danger');
        $this->assertNull(Partner::where('name', 'PT Ilegal Non Admin')->first());

        $this->actingAs($leaderUser)->post(route('simkerma.change-role'), ['role' => 'MASTER'])
            ->assertSessionHas('flash.type', 'danger');
        $this->assertEquals('LEADER', session('active_role'));
    }
}
