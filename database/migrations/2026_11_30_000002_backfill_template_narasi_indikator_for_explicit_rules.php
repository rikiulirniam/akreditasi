<?php

use App\Models\Indikator;
use App\Models\TemplateNarasiIndikator;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 13 butir dengan rule perhitungan eksplisit harus punya template narasi yang
     * bisa di-resolve. Template lama memakai kategori generik `skor_otomatis`,
     * sementara resolver mencari kategori semantik (dosen, pkm, publikasi, ...).
     *
     * Migrasi ini additif: baris lama tidak ditimpa atau dihapus. Bila sudah ada
     * baris pada kategori yang diharapkan, hanya status aktifnya yang dipulihkan.
     *
     * @var array<int, string>
     */
    private const KODE_EKSPLISIT = [
        '2.2.A',
        '3.2.A',
        '3.2.B',
        '3.2.C',
        '4.2.A',
        '4.2.B',
        '4.2.C',
        '6.2',
        'Suplemen 1',
        'Suplemen 2',
        'Suplemen 3',
        'Suplemen 4',
        'Suplemen 5',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('indikator')
            || ! Schema::hasTable('template_narasi_indikator')
            || ! Schema::hasColumn('indikator', 'kode_butir')) {
            return;
        }

        $narrationService = app(NarrationIndikatorService::class);

        foreach (Indikator::query()
            ->whereIn('kode_butir', self::KODE_EKSPLISIT)
            ->orderBy('urutan_butir')
            ->get() as $indikator) {
            $kategori = $narrationService->kategoriDataFor(
                $indikator,
                strtolower((string) ($indikator->kategori_automasi ?? '')),
            );

            $existing = DB::table('template_narasi_indikator')
                ->where('id_indikator', $indikator->id)
                ->where('kategori_data', $kategori)
                ->first(['id', 'is_active']);

            if ($existing !== null) {
                if (! (bool) $existing->is_active) {
                    DB::table('template_narasi_indikator')
                        ->where('id', $existing->id)
                        ->update(['is_active' => true]);
                }

                continue;
            }

            $sumber = DB::table('template_narasi_indikator')
                ->where('id_indikator', $indikator->id)
                ->orderByDesc('is_active')
                ->orderBy('prioritas')
                ->first();

            $kode = (string) $indikator->kode_butir;
            $fieldMapping = $sumber !== null
                ? $this->decodeJson($sumber->field_mapping ?? null)
                : array_values((array) data_get($indikator->transformasi ?? [], 'field_api', []));
            $fieldMapping = is_array($fieldMapping) ? array_values(array_filter($fieldMapping, static fn ($field): bool => is_string($field) && $field !== '')) : [];
            $aspekMapping = $sumber !== null
                ? $this->decodeJson($sumber->aspek_mapping ?? null)
                : $this->aspekMapping((int) $indikator->id);
            $sumberData = $sumber !== null
                ? $this->decodeJson($sumber->sumber_data ?? null)
                : array_values((array) ($indikator->sumber_data ?? []));
            $endpoint = $sumber !== null
                ? $this->decodeJson($sumber->endpoint ?? null)
                : array_values((array) ($indikator->endpoint ?? []));

            TemplateNarasiIndikator::create([
                'id_indikator' => (int) $indikator->id,
                'kategori_data' => $kategori,
                'nama_template' => (string) ($sumber->nama_template ?? ('Template butir '.$kode)),
                'template_tersedia' => (string) ($sumber->template_tersedia ?? ('Aspek butir '.$kode.': {daftar_aspek}. Syarat Unggul: {syarat_unggul}.')),
                'template_tidak_tersedia' => (string) ($sumber->template_tidak_tersedia ?? ('Data butir '.$kode.' belum tersedia dari API; gunakan bukti manual dan isi narasi PIC.')),
                'template_kalimat_otomatis' => (string) ($sumber->template_kalimat_otomatis ?: $this->templateKalimat($kode, $fieldMapping)),
                'field_mapping' => $fieldMapping,
                'aspek_mapping' => is_array($aspekMapping) ? $aspekMapping : [],
                'sumber_data' => is_array($sumberData) ? $sumberData : [],
                'endpoint' => is_array($endpoint) ? $endpoint : [],
                'prioritas' => (int) ($sumber->prioritas ?? $indikator->urutan_butir ?? 100),
                'is_active' => true,
            ]);
        }
    }

    /**
     * Backfill additif sengaja tidak dibatalkan agar tidak ada data yang hilang.
     */
    public function down(): void
    {
        // Sengaja kosong.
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

    /**
     * @param  array<int, mixed>  $fieldMapping
     */
    private function templateKalimat(string $kode, array $fieldMapping): string
    {
        if ($fieldMapping !== []) {
            $placeholders = array_map(
                static fn (mixed $field): string => '{'.(string) $field.'}',
                array_slice($fieldMapping, 0, 3),
            );

            return 'Terpenuhi. Data butir '.$kode.': '.implode(', ', $placeholders).'.';
        }

        return 'Terpenuhi. Aspek butir '.$kode.' terpenuhi: {daftar_aspek}. Syarat Unggul: {syarat_unggul}.';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function aspekMapping(int $idIndikator): array
    {
        if (! Schema::hasTable('indikator_aspek')) {
            return [];
        }

        return DB::table('indikator_aspek')
            ->where('id_indikator', $idIndikator)
            ->orderBy('nomor_aspek')
            ->get()
            ->map(static fn ($aspek): array => [
                'nomor' => (int) $aspek->nomor_aspek,
                'field_api' => $aspek->field_api,
                'teks_aspek' => (string) $aspek->teks_aspek,
                'bobot_aspek' => (float) $aspek->bobot_aspek,
                'mode_pemenuhan' => (string) $aspek->mode_pemenuhan,
            ])
            ->all();
    }
};
