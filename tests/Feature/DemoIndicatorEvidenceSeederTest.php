<?php

namespace Tests\Feature;

use App\Models\MappingTimAkreditasi;
use App\Models\ProjectAkreditasi;
use App\Models\ProjectIndicatorEvidence;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoIndicatorEvidenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoIndicatorEvidenceSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_menyiapkan_tiga_bukti_pic_per_indikator_dan_idempoten(): void
    {
        $this->seed(DatabaseSeeder::class);

        $project = $this->demoProject();
        $rows = ProjectIndicatorEvidence::query()
            ->where('id_project', $project->id)
            ->pic()
            ->get();

        $this->assertTrue($rows->isNotEmpty());
        $this->assertTrue($rows->every(
            fn (ProjectIndicatorEvidence $evidence): bool => str_starts_with((string) $evidence->link_evidence, 'https://drive.google.com/'),
        ));
        $this->assertSame(0, ProjectIndicatorEvidence::query()->auto()->count());

        foreach ($rows->groupBy('id_indikator') as $indicatorId => $indicatorRows) {
            $this->assertGreaterThanOrEqual(3, $indicatorRows->count(), 'Indikator '.$indicatorId);
            $this->assertSame(
                [1, 2, 3],
                $indicatorRows->pluck('urutan')->sort()->values()->all(),
            );

            $assignment = MappingTimAkreditasi::query()
                ->forProject($project->id)
                ->forIndikator((int) $indicatorId)
                ->assignedRoles()
                ->get();

            if ($assignment->isNotEmpty()) {
                $pic = $assignment->firstWhere('role', 'PIC') ?? $assignment->first();
                $this->assertSame((int) $pic->id_user, (int) $indicatorRows->first()->id_user);
            }
        }

        $before = $rows->pluck('id')->sort()->values()->all();
        $this->seed(DemoIndicatorEvidenceSeeder::class);

        $this->assertSame(
            $before,
            ProjectIndicatorEvidence::query()->where('id_project', $project->id)->pic()->pluck('id')->sort()->values()->all(),
        );
    }

    public function test_seeder_tidak_menimpa_atau_menghapus_bukti_yang_sudah_diisi_user(): void
    {
        $this->seed(DatabaseSeeder::class);

        $project = $this->demoProject();
        $custom = ProjectIndicatorEvidence::query()
            ->where('id_project', $project->id)
            ->pic()
            ->firstOrFail();

        $custom->update([
            'link_evidence' => 'https://drive.google.com/drive/folders/bukti-user-custom',
            'judul' => 'Bukti user yang tidak boleh berubah',
            'urutan' => 99,
        ]);

        $before = ProjectIndicatorEvidence::query()
            ->where('id_project', $project->id)
            ->pic()
            ->pluck('id')
            ->sort()
            ->values()
            ->all();

        $this->seed(DemoIndicatorEvidenceSeeder::class);

        $this->assertSame(
            $before,
            ProjectIndicatorEvidence::query()->where('id_project', $project->id)->pic()->pluck('id')->sort()->values()->all(),
        );
        $this->assertDatabaseHas('project_indicator_evidence', [
            'id' => $custom->id,
            'link_evidence' => 'https://drive.google.com/drive/folders/bukti-user-custom',
            'judul' => 'Bukti user yang tidak boleh berubah',
            'urutan' => 99,
        ]);
    }

    private function demoProject(): ProjectAkreditasi
    {
        return ProjectAkreditasi::query()
            ->whereHas('mappingTim', fn ($query) => $query->assignedRoles())
            ->orderBy('id')
            ->firstOrFail();
    }
}
