<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Narasi per indikator: kalimat otomatis beku, terpisah dari narasi PIC yang dapat diedit.
     */
    public function up(): void
    {
        if (Schema::hasTable('narasi_indikator')) {
            return;
        }

        Schema::create('narasi_indikator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_project')->constrained('project_akreditasi')->cascadeOnDelete();
            $table->foreignId('id_indikator')->constrained('indikator')->cascadeOnDelete();
            $table->longText('kalimat_otomatis')->nullable();
            $table->longText('narasi_pic')->nullable();
            $table->json('data_snapshot')->nullable();
            $table->string('source_fingerprint')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->string('status_kalimat')->default('belum_dibuat');
            $table->string('disunting_oleh')->nullable();
            $table->text('catatan_revisi')->nullable();
            $table->timestamps();

            $table->unique(['id_project', 'id_indikator'], 'narasi_indikator_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('narasi_indikator');
    }
};
