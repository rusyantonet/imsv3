<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('replacements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete();
            // nullable + nullOnDelete: riwayat tetap ada walau unit/device dihapus
            // (unit_no dan device_name disimpan sebagai salinan)
            $table->foreignUuid('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('unit_no', 100);
            $table->foreignUuid('device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('device_name', 100);
            $table->date('replaced_at');
            $table->string('old_sn', 200)->default('');
            $table->string('new_sn', 200)->default('');
            $table->string('reason', 30)->default('');
            $table->text('note')->nullable();
            $table->string('photo', 100)->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'replaced_at']);
        });

        Schema::create('guides', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 200);
            $table->mediumText('body');
            $table->json('roles')->nullable(); // daftar peran pembaca; kosong = semua peran
            $table->boolean('is_public')->default(false); // tampil di halaman login
            $table->boolean('active')->default(true);
            $table->integer('sort')->default(0);
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guides');
        Schema::dropIfExists('replacements');
    }
};
