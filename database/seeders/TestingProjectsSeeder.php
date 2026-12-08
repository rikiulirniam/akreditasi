<?php

namespace Database\Seeders;

use App\Models\Indikator;
use App\Models\Instrumen;
use App\Models\ProjectAkreditasi;
use App\Models\Rubrik;
use App\Models\SelfAssessment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menyiapkan dua project terpisah untuk QA manual.
 *
 * Project penilaian memiliki beberapa skor contoh agar seluruh alur pemilihan
 * rubrik dapat diuji. Project pengisian manual sengaja tidak diberi narasi,
 * evidence, atau self-assessment lokal; data otomatis dapat di-attach melalui
 * endpoint auto-evidence setelah login dengan token API.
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

        $this->seedAssessmentFixture($projectPenilaian, $instrument);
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

    private function seedAssessmentFixture(ProjectAkreditasi $project, Instrumen $instrument): void
    {
        $indicators = Indikator::query()
            ->whereHas('subkriteria.kriteria', fn ($query) => $query->where('id_instrumen', $instrument->id))
            ->orderBy('urutan_butir')
            ->orderBy('id')
            ->limit(4)
            ->get();

        foreach ($indicators->values() as $index => $indicator) {
            $score = [4, 3, 2, 1][$index] ?? 4;
            $rubrik = Rubrik::query()
                ->where('id_indikator', $indicator->id)
                ->where('skor', $score)
                ->first();

            if ($rubrik === null) {
                continue;
            }

            SelfAssessment::updateOrCreate(
                [
                    'id_project' => $project->id,
                    'id_indikator' => $indicator->id,
                ],
                [
                    'id_rubrik' => $rubrik->id,
                    'skor_terbobot' => round((float) $indicator->bobot * $score, 2),
                    'catatan_reviewer' => 'Data uji: alasan skor '.$score.' untuk verifikasi panel penilaian.',
                    'tanggal_penilaian' => now(),
                    'reviewer_id' => null,
                ],
            );
        }
    }
}
