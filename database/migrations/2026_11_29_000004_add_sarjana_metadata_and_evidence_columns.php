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
            });

            // Migrasi bisa diulang setelah gagal di tengah jalan, jadi index dijaga.
            if (! $this->hasIndexName('indikator', 'indikator_butir_automasi_index')) {
                Schema::table('indikator', function (Blueprint $table): void {
                    $table->index(['kode_butir', 'kategori_automasi'], 'indikator_butir_automasi_index');
                });
            }
        }

        $evidenceTable = 'project_indicator_evidence';

        if (! Schema::hasTable($evidenceTable)) {
            return;
        }

        Schema::table($evidenceTable, function (Blueprint $table) use ($evidenceTable): void {
            foreach (['sumber', 'endpoint', 'response_digest', 'idempotency_key'] as $column) {
                if (! Schema::hasColumn($evidenceTable, $column)) {
                    $table->string($column)->nullable();
                }
            }

            foreach (['request_params', 'api_snapshot'] as $column) {
                if (! Schema::hasColumn($evidenceTable, $column)) {
                    $table->json($column)->nullable();
                }
            }

            foreach (['generated_at', 'refreshed_at'] as $column) {
                if (! Schema::hasColumn($evidenceTable, $column)) {
                    $table->timestamp($column)->nullable();
                }
            }

            if (! Schema::hasColumn($evidenceTable, 'is_immutable')) {
                $table->boolean('is_immutable')->default(false);
            }
        });

        // Baris lama adalah bukti PIC; beri nilai eksplisit sebelum unique baru diterapkan.
        DB::table($evidenceTable)->whereNull('sumber')->update(['sumber' => 'pic']);

        // FK id_project memakai unique lama. Tambah index mandiri lebih dulu agar MySQL
        // tidak menolak penghapusan unique yang dipakai constraint (error 1553).
        if (! $this->hasIndexColumns($evidenceTable, ['id_project'])) {
            Schema::table($evidenceTable, function (Blueprint $table): void {
                $table->index('id_project', 'project_indicator_evidence_id_project_index');
            });
        }

        foreach ($this->indexesOf($evidenceTable) as $index) {
            $name = (string) ($index['name'] ?? '');
            $columns = array_map('strval', $index['columns'] ?? []);

            if ($name !== '' && strtoupper($name) !== 'PRIMARY'
                && (bool) ($index['unique'] ?? false)
                && $columns === ['id_project', 'id_indikator']) {
                Schema::table($evidenceTable, function (Blueprint $table) use ($name): void {
                    $table->dropUnique($name);
                });
            }
        }

        if (! $this->hasIndexColumns($evidenceTable, ['id_project', 'id_indikator', 'sumber'], true)) {
            Schema::table($evidenceTable, function (Blueprint $table): void {
                $table->unique(['id_project', 'id_indikator', 'sumber'], 'project_evidence_project_indicator_source_unique');
            });
        }
    }

    public function down(): void
    {
        $evidenceTable = 'project_indicator_evidence';

        if (Schema::hasTable($evidenceTable)) {
            foreach ($this->indexesOf($evidenceTable) as $index) {
                $name = (string) ($index['name'] ?? '');
                $columns = array_map('strval', $index['columns'] ?? []);

                if ($name !== '' && (bool) ($index['unique'] ?? false)
                    && $columns === ['id_project', 'id_indikator', 'sumber']) {
                    Schema::table($evidenceTable, function (Blueprint $table) use ($name): void {
                        $table->dropUnique($name);
                    });
                }
            }

            if (! $this->hasIndexColumns($evidenceTable, ['id_project', 'id_indikator'], true)) {
                Schema::table($evidenceTable, function (Blueprint $table): void {
                    $table->unique(['id_project', 'id_indikator'], 'project_indicator_evidence_id_project_id_indikator_unique');
                });
            }

            if ($this->hasIndexName($evidenceTable, 'project_indicator_evidence_id_project_index')) {
                Schema::table($evidenceTable, function (Blueprint $table): void {
                    $table->dropIndex('project_indicator_evidence_id_project_index');
                });
            }

            Schema::table($evidenceTable, function (Blueprint $table) use ($evidenceTable): void {
                foreach (['sumber', 'endpoint', 'request_params', 'api_snapshot', 'response_digest', 'idempotency_key', 'generated_at', 'refreshed_at', 'is_immutable'] as $column) {
                    if (Schema::hasColumn($evidenceTable, $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('indikator')) {
            if ($this->hasIndexName('indikator', 'indikator_butir_automasi_index')) {
                Schema::table('indikator', function (Blueprint $table): void {
                    $table->dropIndex('indikator_butir_automasi_index');
                });
            }

            Schema::table('indikator', function (Blueprint $table): void {
                foreach (['kode_butir', 'urutan_butir', 'elemen_penilaian', 'syarat_unggul', 'deskripsi_4', 'deskripsi_3', 'deskripsi_2', 'deskripsi_1', 'kategori_automasi', 'sumber_data', 'endpoint', 'transformasi', 'mode_skoring'] as $column) {
                    if (Schema::hasColumn('indikator', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function indexesOf(string $table): array
    {
        return Schema::hasTable($table) ? Schema::getIndexes($table) : [];
    }

    /**
     * @param  array<int, string>  $columns
     */
    private function hasIndexColumns(string $table, array $columns, ?bool $unique = null): bool
    {
        foreach ($this->indexesOf($table) as $index) {
            if (array_map('strval', $index['columns'] ?? []) !== $columns) {
                continue;
            }

            if ($unique !== null && (bool) ($index['unique'] ?? false) !== $unique) {
                continue;
            }

            return true;
        }

        return false;
    }

    private function hasIndexName(string $table, string $name): bool
    {
        foreach ($this->indexesOf($table) as $index) {
            if (strtolower((string) ($index['name'] ?? '')) === strtolower($name)) {
                return true;
            }
        }

        return false;
    }
};
