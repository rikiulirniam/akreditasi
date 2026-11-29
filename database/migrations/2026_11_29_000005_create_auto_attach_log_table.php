<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit ringan untuk auto-attach bukti API saat quick-create dan retry.
     */
    public function up(): void
    {
        if (Schema::hasTable('auto_attach_log')) {
            return;
        }

        Schema::create('auto_attach_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_project')->constrained('project_akreditasi')->cascadeOnDelete();
            $table->foreignId('id_indikator')->nullable()->constrained('indikator')->nullOnDelete();
            $table->string('status');
            $table->text('error')->nullable();
            $table->string('response_digest')->nullable();
            $table->unsignedSmallInteger('attempts')->default(1);
            $table->timestamps();

            $table->index(['id_project', 'status'], 'auto_attach_log_project_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auto_attach_log');
    }
};
