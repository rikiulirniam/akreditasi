<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\ProjectAkreditasi;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Database\Seeders\TestingProjectsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestingProjectsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_membuat_project_penilaian_dan_project_pengisian_manual_terpisah(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);
        $this->seed(TestingProjectsSeeder::class);

        $penilaian = ProjectAkreditasi::query()
            ->where('nama_project', TestingProjectsSeeder::PROJECT_PENILAIAN)
            ->firstOrFail();
        $manual = ProjectAkreditasi::query()
            ->where('nama_project', TestingProjectsSeeder::PROJECT_PENGISIAN_MANUAL)
            ->firstOrFail();

        $this->assertNotSame($penilaian->id, $manual->id);
        $this->assertSame(0, $penilaian->selfAssessments()->whereNotNull('skor_terbobot')->count());
        $this->assertSame(82, $penilaian->mappingTim()->where('role', 'PIC')->count());
        $this->assertSame(82, $penilaian->indikatorEvidences()->where('sumber', 'pic')->count());
        $this->assertSame(0, $manual->selfAssessments()->count());
        $this->assertSame(0, $manual->indikatorEvidences()->count());
        $this->assertSame(82, Indikator::query()->whereNotNull('kode_butir')->count());
    }

    public function test_seeder_idempotent(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);
        $this->seed(TestingProjectsSeeder::class);
        $this->seed(TestingProjectsSeeder::class);

        $this->assertSame(1, ProjectAkreditasi::query()->where('nama_project', TestingProjectsSeeder::PROJECT_PENILAIAN)->count());
        $this->assertSame(1, ProjectAkreditasi::query()->where('nama_project', TestingProjectsSeeder::PROJECT_PENGISIAN_MANUAL)->count());
    }
}
