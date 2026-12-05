<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20); // units | installations | replacements
            $table->string('filename', 255);
            $table->unsignedInteger('rows_total')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->string('status', 10)->default('active'); // active | undone
            $table->timestamp('undone_at')->nullable();
            $table->foreignUuid('undone_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
        });

        // Penanda baris hasil import, agar bisa dibatalkan
        foreach (['units', 'installations', 'replacements'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignUuid('import_batch_id')->nullable()->constrained('import_batches')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['units', 'installations', 'replacements'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('import_batch_id');
            });
        }

        Schema::dropIfExists('import_batches');
    }
};
