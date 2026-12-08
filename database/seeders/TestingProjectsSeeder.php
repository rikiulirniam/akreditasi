<?php

namespace Database\Seeders;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\MappingTimAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use App\Models\SelfAssessment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyiapkan dua project terpisah untuk QA manual.
 *
 * Project penilaian memiliki PIC dan tautan bukti untuk setiap butir sehingga
 * tinggal dinilai. Project pengisian manual sengaja tidak diberi narasi PIC,
 * evidence PIC, atau penilaian; data API dapat di-attach melalui endpoint.
 */
class TestingProjectsSeeder extends Seeder
{
    public const PROJECT_PENILAIAN = 'TEST - Penilaian Sarjana LAM-INFOKOM 2026';

    public const PROJECT_PENGISIAN_MANUAL = 'TEST - Pengisian Manual Sarjana LAM-INFOKOM 2026';

    public function run(): void
    {
        $instrument = $this->sarjanaInstrument();

        if ($instrument === null) {
            return;
        }

        $idProdi = Schema::hasTable('prodi')
            ? (int) (DB::table('prodi')->value('id') ?? 202)
            : 202;

        $projectPenilaian = ProjectAkreditasi::firstOrCreate(
            ['nama_project' => self::PROJECT_PENILAIAN],
            $this->projectAttributes($instrument, $idProdi),
        );

        ProjectAkreditasi::firstOrCreate(
            ['nama_project' => self::PROJECT_PENGISIAN_MANUAL],
            $this->projectAttributes($instrument, $idProdi),
        );

        $this->seedAssessmentFixture($projectPenilaian, $instrument, $idProdi);
    }

    private function sarjanaInstrument(): ?Instrumen
    {
        $jenjangId = DB::table('jenjang')
            ->where('nama_jenjang', 'Sarjana')
            ->value('id');

        if ($jenjangId === null) {
            return null;
        }

        return Instrumen::query()
            ->where('id_jenjang', $jenjangId)
            ->whereHas('versiInstrumen', fn ($query) => $query->where('nomor_versi', '2.1'))
            ->whereHas('jenisInstrumen', fn ($query) => $query->where('nama_jenis', 'like', '%Terakreditasi Unggul%'))
            ->first();
    }

    /**
     * @return array<string, int|string>
     */
    private function projectAttributes(Instrumen $instrument, int $idProdi): array
    {
        return [
            'id_prodi' => $idProdi,
            'id_versi_instrumen' => $instrument->id_versi_instrumen,
            'id_jenjang' => $instrument->id_jenjang,
            'id_jenis_instrumen' => $instrument->id_jenis_instrumen,
            'tahun_target_submit' => 2026,
            'status_project' => 'In Progress',
        ];
    }

    private function seedAssessmentFixture(ProjectAkreditasi $project, Instrumen $instrument, int $idProdi): void
    {
        $indicators = Indikator::query()
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->orderBy('urutan_butir')
            ->orderBy('id')
            ->get();

        foreach ($indicators->values() as $index => $indicator) {
            MappingTimAkreditasi::updateOrCreate(
                [
                    'id_project' => $project->id,
                    'id_indikator' => $indicator->id,
                    'role' => 'PIC',
                ],
                [
                    'id_user' => $idProdi,
                ],
            );

            $slug = sprintf('test-penilaian-%d-%d', $project->id, $indicator->id);
            ProjectIndicatorEvidence::firstOrCreate(
                [
                    'id_project' => $project->id,
                    'id_indikator' => $indicator->id,
                    'sumber' => ProjectIndicatorEvidence::SUMBER_PIC,
                    'link_evidence' => 'https://example.com/evidence/'.$slug,
                ],
                [
                    'judul' => 'Bukti uji - '.($indicator->kode_butir ?: $indicator->kode_indikator),
                    'urutan' => 1,
                    'id_user' => $idProdi,
                    'idempotency_key' => 'test-penilaian:'.$project->id.':'.$indicator->id,
                    'is_immutable' => false,
                ],
            );
        }

        // Bersihkan hanya fixture skor dari versi seeder sebelumnya.
        SelfAssessment::query()
            ->where('id_project', $project->id)
            ->where('catatan_reviewer', 'like', 'Data uji: alasan skor %')
            ->update([
                'id_rubrik' => null,
                'skor_terbobot' => null,
                'catatan_reviewer' => null,
                'tanggal_penilaian' => null,
            ]);
    }
}
