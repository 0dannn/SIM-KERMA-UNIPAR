<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Buat tabel terstruktur untuk evaluasi kemitraan (WF-06) berbasis Skala Likert 5 Poin.
     */
    public function up(): void
    {
        Schema::create('document_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained('documents')->onDelete('cascade');
            $table->unsignedTinyInteger('score_realization'); // 1..5 Ketercapaian Kegiatan vs Target
            $table->unsignedTinyInteger('score_benefit');     // 1..5 Manfaat Tridharma & IKU 6
            $table->unsignedTinyInteger('score_partner');     // 1..5 Komitmen & Responsivitas Mitra
            $table->decimal('average_score', 3, 2);           // Rata-rata 1.00 .. 5.00
            $table->string('grade_label', 60);                // Sangat Baik / Baik / Cukup / Kurang / Sangat Kurang
            $table->text('constraints_notes')->nullable();    // Catatan Kendala Lapangan
            $table->text('follow_up_plan')->nullable();       // Rencana Tindak Lanjut (Corrective Action)
            $table->string('recommendation', 191);            // Keputusan Rekomendasi Akhir
            $table->string('evaluator_name', 191);
            $table->string('evaluator_role', 60);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_evaluations');
    }
};
