<?php

namespace Database\Seeders;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\MappingTimAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

/**
 * Menyiapkan bukti PIC demo untuk alur narasi/evidence multi-bukti.
 *
 * Seeder ini sengaja hanya menambah baris PIC yang belum ada. Project,
 * indikator, dan id_user diambil dari data yang sudah ada; tautan memakai
 * URL Google Drive contoh karena isi berkas bukan keperluan aplikasi.
 */
class DemoIndicatorEvidenceSeeder extends Seeder
{
    private const LINKS_PER_INDICATOR = 3;

    public function run(): void
    {
        if (! Schema::hasTable('project_indicator_evidence')) {
            return;
        }

        $project = $this->demoProject();

        if ($project === null) {
            return;
        }

        $indicators = $this->demoIndicators($project);

        if ($indicators->isEmpty()) {
            return;
        }

        $picUserIds = $this->picUserIds($project, $indicators->modelKeys());

        foreach ($indicators as $indicator) {
            $this->ensureLinks($project, $indicator, $picUserIds[(int) $indicator->id] ?? null);
        }
    }

    /**
     * Project demo utama adalah id 4 bila tersedia. Untuk lingkungan lain
     * (termasuk test), fallback ke project yang benar-benar punya penugasan.
     */
    private function demoProject(): ?ProjectAkreditasi
    {
        $preferredId = (int) config('app.demo_evidence_project_id', 4);
        $preferred = ProjectAkreditasi::query()->find($preferredId);

        if ($preferred !== null) {
            return $preferred;
        }

        return ProjectAkreditasi::query()
            ->whereHas('mappingTim', fn ($query) => $query->assignedRoles())
            ->orderBy('id')
            ->first()
            ?? ProjectAkreditasi::query()->orderBy('id')->first();
    }

    /**
     * Seluruh indikator milik instrumen project demo. Tidak ada batas jumlah:
     * demo harus memperlihatkan bukti untuk semua butir, bukan sebagian saja.
     *
     * @return Collection<int, Indikator>
     */
    private function demoIndicators(ProjectAkreditasi $project)
    {
        $instrument = Instrumen::query()
            ->where('id_versi_instrumen', $project->id_versi_instrumen)
            ->where('id_jenjang', $project->id_jenjang)
            ->where('id_jenis_instrumen', $project->id_jenis_instrumen)
            ->first();

        if ($instrument === null) {
            return new Collection;
        }

        return Indikator::query()
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->orderByRaw('COALESCE(urutan_butir, 9999)')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<int, int>  $indicatorIds
     * @return array<int, int>
     */
    private function picUserIds(ProjectAkreditasi $project, array $indicatorIds): array
    {
        if ($indicatorIds === []) {
            return [];
        }

        return MappingTimAkreditasi::query()
            ->forProject($project->id)
            ->assignedRoles()
            ->whereIn('id_indikator', $indicatorIds)
            ->orderByRaw("CASE WHEN UPPER(role) = 'PIC' THEN 0 ELSE 1 END")
            ->get(['id_indikator', 'id_user', 'role'])
            ->groupBy('id_indikator')
            ->map(fn ($rows) => (int) ($rows->first()->id_user ?? 0))
            ->all();
    }

    private function ensureLinks(ProjectAkreditasi $project, Indikator $indicator, ?int $userId): void
    {
        $existing = ProjectIndicatorEvidence::query()
            ->where('id_project', $project->id)
            ->where('id_indikator', $indicator->id)
            ->where(function ($query): void {
                $query->where('sumber', ProjectIndicatorEvidence::SUMBER_PIC)
                    ->orWhereNull('sumber');
            })
            ->get();

        $missing = self::LINKS_PER_INDICATOR - $existing->count();

        if ($missing <= 0) {
            return;
        }

        $knownLinks = $existing->pluck('link_evidence')
            ->filter(fn ($link): bool => is_string($link) && $link !== '')
            ->all();
        $urutan = (int) ($existing->max('urutan') ?? 0);
        $kodeButir = (string) ($indicator->kode_butir ?: 'butir-'.$indicator->id);
        $slug = sprintf('demo-%d-%d', $project->id, $indicator->id);
        $added = 0;

        for ($index = 1; $index <= self::LINKS_PER_INDICATOR && $added < $missing; $index++) {
            $link = sprintf('https://drive.google.com/drive/folders/%s-bukti-%d', $slug, $index);

            if (in_array($link, $knownLinks, true)) {
                continue;
            }

            ProjectIndicatorEvidence::firstOrCreate(
                [
                    'id_project' => $project->id,
                    'id_indikator' => $indicator->id,
                    'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
                    'link_evidence' => $link,
                ],
                [
                    'judul' => sprintf('Bukti demo %d - %s', $index, $kodeButir),
                    'urutan' => ++$urutan,
                    'id_user' => $userId !== null && $userId > 0 ? $userId : null,
                    'idempotency_key' => sprintf('demo-pic:%d:%d:%d', $project->id, $indicator->id, $index),
                    'is_immutable' => false,
                ],
            );

            $knownLinks[] = $link;
            $added++;
        }
    }
}
