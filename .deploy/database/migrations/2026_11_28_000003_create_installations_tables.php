<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('unit_id')->constrained()->cascadeOnDelete();
            $table->string('unit_no', 100); // salinan nomor unit saat dicatat
            $table->date('installed_at');
            $table->text('remarks')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'unit_id']); // satu unit = satu data (upsert)
            $table->index(['project_id', 'installed_at']);
        });

        // status, SN, dan foto tiap device pada satu instalasi
        Schema::create('installation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('installation_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('device_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // installed | pending
            $table->string('serial_number', 200)->nullable();
            $table->string('photo', 100)->nullable(); // "loc_..." = lokal, selain itu ID Google Drive
            $table->timestamps();

            $table->unique(['installation_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installation_items');
        Schema::dropIfExists('installations');
    }
};
