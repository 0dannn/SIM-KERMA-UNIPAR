<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('campus_units')) {
            Schema::create('campus_units', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->nullable();
                $table->string('name')->unique();
                $table->string('level', 60)->default('Program Studi');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('document_templates')) {
            Schema::create('document_templates', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('doc_type', 40)->default('MoU');
                $table->string('scope_tier', 40)->default('Dalam Negeri');
                $table->string('version', 40)->default('v1.0 Resmi');
                $table->text('description')->nullable();
                $table->string('file_path')->nullable();
                $table->string('original_name')->nullable();
                $table->unsignedInteger('download_count')->default(0);
                $table->string('uploaded_by', 80)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->string('label')->nullable();
                $table->string('group', 60)->default('general');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('document_templates');
        Schema::dropIfExists('campus_units');
    }
};
