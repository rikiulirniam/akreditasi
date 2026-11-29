<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aspek bernomor pada setiap butir untuk rumus kelengkapan dan Syarat Unggul.
     */
    public function up(): void
    {
        if (Schema::hasTable('indikator_aspek')) {
            return;
        }

        Schema::create('indikator_aspek', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_indikator')->constrained('indikator')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor_aspek');
            $table->text('teks_aspek');
            $table->string('mode_pemenuhan')->default('wajib');
            $table->decimal('bobot_aspek', 6, 2)->default(1.00);
            $table->string('field_api')->nullable();
            $table->timestamps();

            $table->unique(['id_indikator', 'nomor_aspek'], 'indikator_aspek_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indikator_aspek');
    }
};
