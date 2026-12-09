<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan periode evaluasi, skor & umpan balik kepuasan mitra, serta bukti dokumen Monev (Menu 6).
     */
    public function up(): void
    {
        Schema::table('document_evaluations', function (Blueprint $table) {
            if (!Schema::hasColumn('document_evaluations', 'evaluation_period')) {
                $table->string('evaluation_period', 100)->nullable()->after('document_id');
            }
            if (!Schema::hasColumn('document_evaluations', 'partner_satisfaction_score')) {
                $table->unsignedTinyInteger('partner_satisfaction_score')->nullable()->after('grade_label');
            }
            if (!Schema::hasColumn('document_evaluations', 'partner_feedback_notes')) {
                $table->text('partner_feedback_notes')->nullable()->after('partner_satisfaction_score');
            }
            if (!Schema::hasColumn('document_evaluations', 'evidence_file')) {
                $table->string('evidence_file', 255)->nullable()->after('follow_up_plan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('document_evaluations', function (Blueprint $table) {
            foreach (['evidence_file', 'partner_feedback_notes', 'partner_satisfaction_score', 'evaluation_period'] as $col) {
                if (Schema::hasColumn('document_evaluations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
