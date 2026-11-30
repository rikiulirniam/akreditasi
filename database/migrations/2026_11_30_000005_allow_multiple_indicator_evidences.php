<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Satu indikator boleh punya banyak bukti PIC. Bukti API tetap satu baris
     * dan immutable; tidak ada baris lama yang dihapus migrasi ini.
     */
    public function up(): void
    {
        $table = 'project_indicator_evidence';

        if (! Schema::hasTable($table)) {
            return;
        }

        $name = $table;

        Schema::table($name, function (Blueprint $table) use ($name): void {
            if (! Schema::hasColumn($name, 'judul')) {
                $table->string('judul')->nullable();
            }
            if (! Schema::hasColumn($name, 'urutan')) {
                $table->unsignedSmallInteger('urutan')->nullable()->default(0);
            }
            if (! Schema::hasColumn($name, 'id_user')) {
                $table->unsignedBigInteger('id_user')->nullable();
            }
        });

        // Index mandiri dipastikan lebih dulu agar penghapusan unique tidak
        // memutus index foreign key pada MySQL.
        if (! $this->hasIndexColumns($name, ['id_project'])) {
            Schema::table($name, function (Blueprint $table): void {
                $table->index('id_project', 'project_indicator_evidence_id_project_index');
            });
        }
        if (! $this->hasIndexColumns($name, ['id_indikator'])) {
            Schema::table($name, function (Blueprint $table): void {
                $table->index('id_indikator', 'project_indicator_evidence_id_indikator_index');
            });
        }

        foreach ($this->indexesOf($name) as $index) {
            $indexName = (string) ($index['name'] ?? '');
            $columns = array_map('strval', $index['columns'] ?? []);

            if ($indexName === '' || strtoupper($indexName) === 'PRIMARY') {
                continue;
            }
            if (! (bool) ($index['unique'] ?? false)) {
                continue;
            }
            if ($columns === ['id_project', 'id_indikator', 'sumber']
                || strtolower($indexName) === 'project_evidence_project_indicator_source_unique') {
                Schema::table($name, function (Blueprint $table) use ($indexName): void {
                    $table->dropUnique($indexName);
                });
            }
        }

        if (! $this->hasIndexColumns($name, ['id_project', 'id_indikator', 'sumber'], false)) {
            Schema::table($name, function (Blueprint $table): void {
                $table->index(['id_project', 'id_indikator', 'sumber'], 'project_evidence_project_indicator_source_index');
            });
        }
    }

    /**
     * Perubahan additif sengaja tidak dibatalkan agar tidak ada bukti yang hilang.
     */
    public function down(): void
    {
        // Sengaja kosong.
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
};
