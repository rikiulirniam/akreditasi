<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Template narasi tetap per indikator (menggantikan level subkriteria untuk Sarjana).
     */
    public function up(): void
    {
        if (Schema::hasTable('template_narasi_indikator')) {
            return;
        }

        Schema::create('template_narasi_indikator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_indikator')->constrained('indikator')->cascadeOnDelete();
            $table->string('kategori_data')->nullable();
            $table->string('nama_template');
            $table->longText('template_tersedia')->nullable();
            $table->longText('template_tidak_tersedia')->nullable();
            $table->longText('template_kalimat_otomatis')->nullable();
            $table->json('field_mapping')->nullable();
            $table->json('aspek_mapping')->nullable();
            $table->json('sumber_data')->nullable();
            $table->json('endpoint')->nullable();
            $table->unsignedInteger('prioritas')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['id_indikator', 'kategori_data'], 'template_narasi_indikator_unique');
            $table->index(['kategori_data', 'is_active', 'prioritas'], 'template_narasi_indikator_lookup_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('template_narasi_indikator');
    }
};
