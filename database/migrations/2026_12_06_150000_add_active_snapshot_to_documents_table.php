<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah penyimpanan snapshot kontrak aktif selama siklus adendum
     * dan penghitung jumlah adendum sah yang pernah disahkan.
     */
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->json('active_snapshot')->nullable()->after('notes');
            $table->unsignedInteger('addendum_count')->default(0)->after('active_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['active_snapshot', 'addendum_count']);
        });
    }
};
