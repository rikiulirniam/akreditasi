<?php

use App\Models\TemplateNarasiIndikator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Backfill template level indikator dari template subkriteria lama.
     *
     * Migrasi ini sengaja additif: data lama tidak dihapus dan kolom lama tidak
     * diubah. Indikator yang sudah punya template tidak akan ditimpa.
     */
    public function up(): void
    {
        if (! Schema::hasTable('template_narasi_indikator')
            || ! Schema::hasTable('template_narasi_subkriteria')
            || ! Schema::hasTable('indikator')) {
            return;
        }

        $legacyTemplates = DB::table('template_narasi_subkriteria')
            ->where('is_active', true)
            ->orderBy('prioritas')
            ->orderBy('id')
            ->get([
                'id',
                'id_subkriteria',
                'kategori_data',
                'nama_template',
                'template_tersedia',
                'template_tidak_tersedia',
                'sumber_data',
                'field_mapping',
                'prioritas',
            ]);

        $processedSubkriteria = [];

        foreach ($legacyTemplates as $legacy) {
            $idSubkriteria = $legacy->id_subkriteria;
            if ($idSubkriteria === null || isset($processedSubkriteria[$idSubkriteria])) {
                continue;
            }
            $processedSubkriteria[$idSubkriteria] = true;

            $indikatorIds = DB::table('indikator')
                ->where('id_subkriteria', $idSubkriteria)
                ->pluck('id');

            foreach ($indikatorIds as $idIndikator) {
                $sudahPunyaTemplate = DB::table('template_narasi_indikator')
                    ->where('id_indikator', $idIndikator)
                    ->exists();
                if ($sudahPunyaTemplate) {
                    continue;
                }

                TemplateNarasiIndikator::create([
                    'id_indikator' => (int) $idIndikator,
                    'kategori_data' => $legacy->kategori_data,
                    'nama_template' => $legacy->nama_template,
                    'template_tersedia' => $legacy->template_tersedia,
                    'template_tidak_tersedia' => $legacy->template_tidak_tersedia,
                    'template_kalimat_otomatis' => $legacy->template_tersedia,
                    'field_mapping' => $this->decodeJson($legacy->field_mapping),
                    'sumber_data' => $this->decodeJson($legacy->sumber_data),
                    'prioritas' => (int) ($legacy->prioritas ?? 100),
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Backfill tidak dibatalkan dengan menghapus data yang sudah dibuat.
     */
    public function down(): void
    {
        // Sengaja kosong: migration additif dipertahankan agar tidak ada data template yang hilang.
    }

    /**
     * @return array<int, mixed>|null
     */
    private function decodeJson(mixed $value): ?array
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : null;
    }
};
