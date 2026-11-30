<?php

use App\Models\Indikator;
use App\Models\NarasiIndikator;
use App\Models\TemplateNarasiIndikator;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan setiap butir instrumen punya template narasi aktif, bukan hanya
     * 13 butir dengan rule eksplisit. Template dibuat dari metadata instrumen
     * (field_api, aspek, syarat unggul), tanpa angka rekaan.
     *
     * Migrasi ini juga regenerate kalimat otomatis lama yang masih menyimpan
     * teks "belum dikonfigurasi". Narasi PIC dan data user lain tidak disentuh.
     */
    public function up(): void
    {
        if (! Schema::hasTable('indikator') || ! Schema::hasTable('template_narasi_indikator')) {
            return;
        }

        $narrationService = app(NarrationIndikatorService::class);

        foreach (Indikator::query()->orderBy('urutan_butir')->get() as $indikator) {
            $kategori = $narrationService->kategoriDataFor(
                $indikator,
                strtolower((string) ($indikator->kategori_automasi ?? '')),
            );

            if ($this->hasActiveTemplate((int) $indikator->id, $kategori)) {
                continue;
            }

            $kode = $this->kodeButir($indikator);
            $aspekMapping = $this->aspekMapping((int) $indikator->id);
            $fieldMapping = $this->fieldMapping($indikator, $aspekMapping);

            TemplateNarasiIndikator::create([
                'id_indikator' => (int) $indikator->id,
                'kategori_data' => $kategori,
                'nama_template' => 'Template butir '.$kode,
                'template_tersedia' => 'Aspek butir '.$kode.': {daftar_aspek}. Syarat Unggul: {syarat_unggul}.',
                'template_tidak_tersedia' => 'Data butir '.$kode.' belum tersedia dari API; gunakan bukti manual dan isi narasi PIC.',
                'template_kalimat_otomatis' => $this->templateKalimat($kode, $fieldMapping),
                'field_mapping' => $fieldMapping,
                'aspek_mapping' => $aspekMapping,
                'sumber_data' => is_array($indikator->sumber_data) ? array_values($indikator->sumber_data) : [],
                'endpoint' => is_array($indikator->endpoint) ? array_values($indikator->endpoint) : [],
                'prioritas' => (int) ($indikator->urutan_butir ?? 100),
                'is_active' => true,
            ]);
        }

        $this->repairFrozenFallbackSentences($narrationService);
    }

    /**
     * Backfill additif sengaja tidak dibatalkan agar tidak ada template yang hilang.
     */
    public function down(): void
    {
        // Sengaja kosong.
    }

    private function hasActiveTemplate(int $idIndikator, string $kategori): bool
    {
        return DB::table('template_narasi_indikator')
            ->where('id_indikator', $idIndikator)
            ->where('is_active', true)
            ->where(function ($query) use ($kategori): void {
                $query->where('kategori_data', $kategori)
                    ->orWhereNull('kategori_data');
            })
            ->exists();
    }

    private function kodeButir(Indikator $indikator): string
    {
        return trim((string) ($indikator->kode_butir ?? $indikator->kode_indikator ?? ''));
    }

    /**
     * @param  array<int, array<string, mixed>>  $aspekMapping
     * @return array<int, string>
     */
    private function fieldMapping(Indikator $indikator, array $aspekMapping): array
    {
        $transformasi = is_array($indikator->transformasi) ? $indikator->transformasi : [];
        $fields = $transformasi['field_api'] ?? [];

        if (! is_array($fields)) {
            $fields = is_string($fields) && trim($fields) !== ''
                ? (preg_split('/[;,\n]+/', $fields) ?: [])
                : [];
        }

        $fields = array_values(array_filter(
            array_map(static fn (mixed $field): string => trim((string) $field), $fields),
            static fn (string $field): bool => $field !== '' && $field !== '-',
        ));

        if ($fields === []) {
            $fields = array_values(array_filter(
                array_map(static fn (array $aspek): string => trim((string) ($aspek['field_api'] ?? '')), $aspekMapping),
                static fn (string $field): bool => $field !== '' && $field !== '-',
            ));
        }

        return $fields;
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

    /**
     * @param  array<int, string>  $fieldMapping
     */
    private function templateKalimat(string $kode, array $fieldMapping): string
    {
        if ($fieldMapping !== []) {
            $placeholders = array_map(
                fn (string $field): string => '{'.$this->normalizeField($field).'}',
                array_slice($fieldMapping, 0, 3),
            );

            return 'Terpenuhi. Data butir '.$kode.': '.implode(', ', $placeholders).'.';
        }

        return 'Terpenuhi. Aspek butir '.$kode.' terpenuhi: {daftar_aspek}. Syarat Unggul: {syarat_unggul}.';
    }

    private function normalizeField(string $field): string
    {
        $field = trim($field);
        if (str_contains($field, ' (')) {
            $field = trim(explode(' (', $field, 2)[0]);
        }
        if (str_contains($field, '/')) {
            $field = trim(explode('/', $field, 2)[0]);
        }

        return $field;
    }

    private function repairFrozenFallbackSentences(NarrationIndikatorService $narrationService): void
    {
        if (! Schema::hasTable('narasi_indikator')) {
            return;
        }

        NarasiIndikator::query()
            ->with('indikator.aspeks')
            ->where(function ($query): void {
                $query->where('kalimat_otomatis', 'like', '%belum dikonfigurasi%')
                    ->orWhere('kalimat_otomatis', 'like', '%Template narasi untuk butir%');
            })
            ->each(function (NarasiIndikator $narasi) use ($narrationService): void {
                $indikator = $narasi->indikator;
                if ($indikator === null) {
                    return;
                }

                $kategori = $narrationService->kategoriDataFor(
                    $indikator,
                    strtolower((string) ($indikator->kategori_automasi ?? '')),
                );
                $template = TemplateNarasiIndikator::resolveFor($indikator, $kategori);
                $snapshot = (array) ($narasi->data_snapshot ?? []);
                $evaluasi = $narrationService->evaluate($indikator, $snapshot, $indikator->aspeks);
                $rendered = $narrationService->renderKalimat($indikator, $template, $snapshot, $evaluasi, $kategori);

                $kalimat = trim((string) $rendered['kalimat_otomatis']);
                if ($kalimat === '' || stripos($kalimat, 'belum dikonfigurasi') !== false) {
                    $kalimat = (string) ($template?->template_tidak_tersedia
                        ?: 'Data butir '.$this->kodeButir($indikator).' belum tersedia dari API; narasi PIC dapat diisi manual.');
                }

                $narasi->forceFill([
                    'kalimat_otomatis' => $kalimat,
                    'status_kalimat' => $rendered['status_kalimat'],
                    'generated_at' => now(),
                ])->save();
            });
    }
};
