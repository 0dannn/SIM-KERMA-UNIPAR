<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah klasifikasi Bentuk Kegiatan IKU 6 dan Unit/PIC Pelaksana
     * pada tabel activities (nullable agar kompatibel dengan data historis).
     */
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('activity_category')->nullable()->after('activity_name');
            $table->string('pic_unit')->nullable()->after('activity_category');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['activity_category', 'pic_unit']);
        });
    }
};
