<?php

use App\Models\Indikator;
use App\Models\NarasiIndikator;
use App\Models\TemplateNarasiIndikator;
use App\Services\Akreditasi\AutoEvidenceAttachService;
use App\Services\Narration\NarrationIndikatorService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Perbaiki kalimat otomatis yang dibekukan sebagai "tidak tersedia" padahal
     * snapshot butir sudah berisi angka dari API nyata. Sumber wajib lama ikut
     * menunggu endpoint yang tidak dipakai butir, sehingga available=false.
     *
     * Migrasi ini hanya memakai data yang sudah tersimpan: tidak memanggil API,
     * tidak mengarang angka, dan tidak menyentuh narasi PIC/catatan user.
     */
    public function up(): void
    {
        if (! Schema::hasTable('narasi_indikator') || ! Schema::hasTable('template_narasi_indikator')) {
            return;
        }

        $autoEvidence = app(AutoEvidenceAttachService::class);
        $narration = app(NarrationIndikatorService::class);

        NarasiIndikator::query()
            ->with('indikator.aspeks')
            ->where(function ($query): void {
                $query->whereIn('status_kalimat', ['tidak_tersedia', 'belum_dibuat'])
                    ->orWhere('kalimat_otomatis', 'like', '%belum tersedia dari API%');
            })
            ->get()
            ->each(function (NarasiIndikator $narasi) use ($autoEvidence, $narration): void {
                $indikator = $narasi->indikator;
                if ($indikator === null || $this->isManual($indikator)) {
                    return;
                }

                $kategoriAutomasi = strtolower((string) ($indikator->kategori_automasi ?? ''));
                $kategori = $narration->kategoriDataFor($indikator, $kategoriAutomasi);
                $template = TemplateNarasiIndikator::resolveFor($indikator, $kategori);
                $snapshot = $autoEvidence->reevaluateSnapshotAvailability(
                    $indikator,
                    (array) ($narasi->data_snapshot ?? []),
                );

                if ($template === null
                    || ! (bool) data_get($snapshot, 'available', false)
                    || (bool) data_get($snapshot, 'is_simulation', false)) {
                    return;
                }

                $evaluasi = $narration->evaluate($indikator, $snapshot, $indikator->aspeks);
                $rendered = $narration->renderKalimat($indikator, $template, $snapshot, $evaluasi, $kategori);
                $kalimat = trim((string) $rendered['kalimat_otomatis']);

                if ($rendered['status_kalimat'] !== 'otomatis'
                    || $kalimat === ''
                    || str_contains($kalimat, '{')
                    || str_contains($kalimat, '[belum tersedia]')) {
                    return;
                }

                $fingerprintSource = [
                    'project' => $narasi->id_project,
                    'indikator' => $indikator->id,
                    'digest' => data_get($snapshot, 'response_digest'),
                    'sources' => data_get($snapshot, 'sources', []),
                    'data' => data_get($snapshot, 'data', []),
                ];

                $narasi->forceFill([
                    'kalimat_otomatis' => $kalimat,
                    'status_kalimat' => 'otomatis',
                    'data_snapshot' => $snapshot,
                    'source_fingerprint' => 'sha256:'.hash('sha256', (string) json_encode($fingerprintSource, JSON_UNESCAPED_SLASHES)),
                    'generated_at' => now(),
                ])->save();
            });
    }

    /**
     * Perbaikan additif sengaja tidak dibatalkan agar tidak ada narasi yang hilang.
     */
    public function down(): void
    {
        // Sengaja kosong.
    }

    private function isManual(Indikator $indikator): bool
    {
        $kategori = strtolower((string) ($indikator->kategori_automasi ?? ''));

        return str_contains($kategori, 'manual') && ! str_contains($kategori, 'otomatis');
    }
};
