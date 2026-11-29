<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah metadata butir Sarjana dan pisahkan bukti API dari bukti PIC.
     */
    public function up(): void
    {
        if (Schema::hasTable('indikator')) {
            Schema::table('indikator', function (Blueprint $table): void {
                foreach (['kode_butir', 'kategori_automasi', 'mode_skoring'] as $column) {
                    if (! Schema::hasColumn('indikator', $column)) {
                        $table->string($column)->nullable();
                    }
                }

                if (! Schema::hasColumn('indikator', 'urutan_butir')) {
                    $table->unsignedSmallInteger('urutan_butir')->nullable();
                }

                foreach (['elemen_penilaian', 'syarat_unggul', 'deskripsi_4', 'deskripsi_3', 'deskripsi_2', 'deskripsi_1'] as $column) {
                    if (! Schema::hasColumn('indikator', $column)) {
                        $table->text($column)->nullable();
                    }
                }

                foreach (['sumber_data', 'endpoint', 'transformasi'] as $column) {
                    if (! Schema::hasColumn('indikator', $column)) {
                        $table->json($column)->nullable();
                    }
                }

                $table->index(['kode_butir', 'kategori_automasi'], 'indikator_butir_automasi_index');
            });
        }

        if (! Schema::hasTable('project_indicator_evidence')) {
            return;
        }

        Schema::table('project_indicator_evidence', function (Blueprint $table): void {
            foreach (['sumber', 'endpoint', 'response_digest', 'idempotency_key'] as $column) {
                if (! Schema::hasColumn('project_indicator_evidence', $column)) {
                    $table->string($column)->nullable();
                }
            }

            foreach (['request_params', 'api_snapshot'] as $column) {
                if (! Schema::hasColumn('project_indicator_evidence', $column)) {
                    $table->json($column)->nullable();
                }
            }

            foreach (['generated_at', 'refreshed_at'] as $column) {
                if (! Schema::hasColumn('project_indicator_evidence', $column)) {
                    $table->timestamp($column)->nullable();
                }
            }

            if (! Schema::hasColumn('project_indicator_evidence', 'is_immutable')) {
                $table->boolean('is_immutable')->default(false);
            }
        });

        // Baris lama adalah bukti PIC; beri nilai eksplisit sebelum unique baru diterapkan.
        DB::table('project_indicator_evidence')->whereNull('sumber')->update(['sumber' => 'pic']);

        foreach (Schema::getIndexes('project_indicator_evidence') as $index) {
            $name = (string) ($index['name'] ?? '');
            $columns = array_map('strval', $index['columns'] ?? []);

            if ($name !== '' && $name !== 'PRIMARY' && $columns === ['id_project', 'id_indikator']) {
                Schema::table('project_indicator_evidence', function (Blueprint $table) use ($name): void {
                    $table->dropUnique($name);
                });
            }
        }

        Schema::table('project_indicator_evidence', function (Blueprint $table): void {
            foreach (Schema::getIndexes('project_indicator_evidence') as $index) {
                if (array_map('strval', $index['columns'] ?? []) === ['id_project', 'id_indikator', 'sumber']) {
                    return;
                }
            }

            $table->unique(['id_project', 'id_indikator', 'sumber'], 'project_evidence_project_indicator_source_unique');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('project_indicator_evidence')) {
            Schema::table('project_indicator_evidence', function (Blueprint $table): void {
                foreach (['sumber', 'endpoint', 'request_params', 'api_snapshot', 'response_digest', 'idempotency_key', 'generated_at', 'refreshed_at', 'is_immutable'] as $column) {
                    if (Schema::hasColumn('project_indicator_evidence', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('indikator')) {
            Schema::table('indikator', function (Blueprint $table): void {
                foreach (['kode_butir', 'urutan_butir', 'elemen_penilaian', 'syarat_unggul', 'deskripsi_4', 'deskripsi_3', 'deskripsi_2', 'deskripsi_1', 'kategori_automasi', 'sumber_data', 'endpoint', 'transformasi', 'mode_skoring'] as $column) {
                    if (Schema::hasColumn('indikator', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
