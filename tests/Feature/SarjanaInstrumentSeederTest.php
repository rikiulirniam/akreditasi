<?php

namespace Tests\Feature;

use App\Models\Indikator;
use App\Models\IndikatorAspek;
use App\Models\Instrumen;
use App\Models\Jenjang;
use App\Models\TemplateNarasiIndikator;
use Database\Seeders\SarjanaLamInfokomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SarjanaInstrumentSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_menjamin_82_butir_dan_total_bobot_400(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $butir = Indikator::query()->whereNotNull('kode_butir')->get();
        $this->assertCount(82, $butir);
        $this->assertEqualsWithDelta(400.0, (float) DB::table('indikator')->whereNotNull('kode_butir')->sum('bobot'), 0.001);

        $this->assertEqualsWithDelta(3.0, (float) $butir->firstWhere('kode_butir', '3.1.C')->bobot, 0.001);
        $this->assertEqualsWithDelta(3.0, (float) $butir->firstWhere('kode_butir', '4.5.C')->bobot, 0.001);

        $groups = $butir->groupBy('kategori_automasi');
        $this->assertCount(13, $groups->get('skor_otomatis', collect()));
        $this->assertCount(4, $groups->get('data_otomatis_skor_manual', collect()));
        $this->assertCount(65, $groups->get('manual', collect()));

        $this->assertEqualsWithDelta(97.0, (float) $groups->get('skor_otomatis')->sum(fn (Indikator $item): float => (float) $item->bobot), 0.001);
        $this->assertEqualsWithDelta(22.0, (float) $groups->get('data_otomatis_skor_manual')->sum(fn (Indikator $item): float => (float) $item->bobot), 0.001);
        $this->assertEqualsWithDelta(281.0, (float) $groups->get('manual')->sum(fn (Indikator $item): float => (float) $item->bobot), 0.001);
    }

    public function test_setiap_butir_memiliki_aspek_dan_template_narasi(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);

        $ids = Indikator::query()->whereNotNull('kode_butir')->pluck('id');
        $this->assertSame(82, IndikatorAspek::query()->whereIn('id_indikator', $ids)->distinct('id_indikator')->count('id_indikator'));
        $this->assertSame(82, TemplateNarasiIndikator::query()->whereIn('id_indikator', $ids)->count());
    }

    public function test_seeder_idempotent_dan_menyiapkan_instrumen_sarjana(): void
    {
        $this->seed(SarjanaLamInfokomSeeder::class);
        $this->seed(SarjanaLamInfokomSeeder::class);

        $jenjang = Jenjang::query()->where('nama_jenjang', 'Sarjana')->firstOrFail();
        $this->assertTrue(Instrumen::query()->where('id_jenjang', $jenjang->id)->exists());
        $this->assertSame(82, Indikator::query()->whereNotNull('kode_butir')->count());
        $this->assertSame(82, TemplateNarasiIndikator::query()->count());
    }
}
